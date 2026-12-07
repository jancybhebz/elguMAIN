<?php

namespace App\Controllers\Procurement;

use App\Controllers\BaseController;
use App\Filters\RoleFilter;
use App\Models\ApplicationModel;
use App\Models\Procurement\ProcurementSettingsModel;
use App\Models\Procurement\PurchaseRequestItemModel;
use App\Models\Procurement\PurchaseRequestModel;
use Throwable;

class PurchaseRequestController extends BaseController
{
    private PurchaseRequestModel $prModel;
    private PurchaseRequestItemModel $prItemModel;

    public function __construct()
    {
        $this->prModel     = new PurchaseRequestModel();
        $this->prItemModel = new PurchaseRequestItemModel();
    }

    public function index()
    {
        $filters = [
            'fiscal_year' => $this->request->getGet('fiscal_year') ?: '',
            'office_id'   => $this->request->getGet('office_id') ?: '',
            'ppmp_no'     => $this->request->getGet('ppmp_no') ?: '',
            'status'      => $this->request->getGet('status') ?: '',
        ];

        $prs     = $this->prModel->getFilteredList($filters);
        $offices = db_connect()->table('offices')
            ->where('status', 'active')
            ->orderBy('office_name', 'ASC')
            ->get()
            ->getResultArray();

        $totalEstimated = 0.0;
        $statusCounts = [
            'draft'            => 0,
            'submitted'        => 0,
            'budget_certified' => 0,
            'cash_verified'    => 0,
            'approved'         => 0,
            'returned'         => 0,
            'cancelled'        => 0,
            'po_issued'        => 0,
        ];

        foreach ($prs as $row) {
            if (! in_array((string) ($row['status'] ?? ''), ['cancelled', 'returned'], true)) {
                $totalEstimated += (float) ($row['total_estimated_cost'] ?? 0);
            }
            $st = (string) ($row['status'] ?? 'draft');
            if (isset($statusCounts[$st])) {
                $statusCounts[$st]++;
            }
        }

        return view('procurement/pr/index', array_merge($this->data, [
            'title'                  => 'Purchase Requests (PR)',
            'prs'                    => $prs,
            'offices'                => $offices,
            'filters'                => $filters,
            'totalEstimated'         => $totalEstimated,
            'statusCounts'           => $statusCounts,
            'procurementPermissions' => $this->currentProcurementPermissions(),
            'userRoles'              => $this->currentUserRoleSlugs(),
        ]));
    }

    public function create()
    {
        $offices      = db_connect()->table('offices')->where('status', 'active')->orderBy('office_name', 'ASC')->get()->getResultArray();
        $approvedPpmps = $this->getApprovedPpmps();
        $settings     = (new ProcurementSettingsModel())->getAll();
        $userOfficeId = (int) ($this->data['user']['office_id'] ?? 0);
        $preselectedPpmpId = (int) ($this->request->getGet('ppmp_id') ?? 0);

        return view('procurement/pr/form', array_merge($this->data, [
            'title'         => 'New Purchase Request (PR)',
            'mode'          => 'create',
            'approvedPpmps' => $approvedPpmps,
            'offices'       => $offices,
            'fundSources'   => $settings['fund_sources'] ?? PpmpController::FUND_SOURCES,
            'pr'            => [
                'id'                       => null,
                'pr_no'                    => 'Auto-generated on save',
                'pr_date'                  => date('Y-m-d'),
                'fiscal_year'              => (int) date('Y'),
                'office_id'                => $userOfficeId > 0 ? $userOfficeId : ($offices[0]['id'] ?? ''),
                'section'                  => '',
                'ppmp_id'                  => $preselectedPpmpId > 0 ? $preselectedPpmpId : '',
                'sai_no'                   => '',
                'sai_date'                 => '',
                'obr_no'                   => '',
                'source_of_funds'          => 'General Fund',
                'purpose'                  => '',
                'requested_by_name'        => (string) ($this->data['user']['fullname'] ?? $this->session->get('fullname') ?? ''),
                'requested_by_designation' => '',
                'remarks'                  => '',
                'items'                    => [],
            ],
        ]));
    }

    /**
     * JSON endpoint returning approved/consolidated PPMP line items with remaining ABC balance.
     */
    public function getApprovedPpmpItems(int $ppmpId)
    {
        $ppmp = db_connect()->table('ppmps p')
            ->select('p.id, p.ppmp_no, p.fiscal_year, p.plan_type, p.office_id, p.status, o.office_name, o.office_code')
            ->join('offices o', 'o.id = p.office_id', 'left')
            ->where('p.id', $ppmpId)
            ->get()
            ->getRowArray();

        if ($ppmp === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'ok'      => false,
                'message' => 'PPMP record not found.',
            ]);
        }

        if (! in_array((string) $ppmp['status'], ['approved', 'consolidated'], true)) {
            return $this->response->setStatusCode(422)->setJSON([
                'ok'      => false,
                'message' => 'Selected PPMP must be Approved or Consolidated.',
            ]);
        }

        $excludePrId = (int) ($this->request->getGet('exclude_pr_id') ?? 0);
        $excludePrId = $excludePrId > 0 ? $excludePrId : null;

        $items = db_connect()->table('ppmp_items')
            ->where('ppmp_id', $ppmpId)
            ->orderBy('item_order', 'ASC')
            ->get()
            ->getResultArray();

        $payloadItems = [];
        foreach ($items as $item) {
            $itemId = (int) $item['id'];
            $remaining = $this->prItemModel->getRemainingPpmpItemBalance($itemId, $excludePrId);
            $payloadItems[] = [
                'id'                  => $itemId,
                'item_order'          => (int) $item['item_order'],
                'project_description' => (string) $item['project_description'],
                'project_type'        => (string) $item['project_type'],
                'quantity_size'       => (string) $item['quantity_size'],
                'procurement_mode'    => (string) $item['procurement_mode'],
                'source_of_funds'     => (string) $item['source_of_funds'],
                'estimated_budget'    => round((float) $item['estimated_budget'], 2),
                'remaining_balance'   => $remaining,
            ];
        }

        return $this->response->setJSON([
            'ok'    => true,
            'ppmp'  => $ppmp,
            'items' => $payloadItems,
        ]);
    }

    public function store()
    {
        try {
            $header = $this->extractHeaderFromPost();
            $userId = (int) $this->session->get('userID');
            $header['created_by']     = $userId > 0 ? $userId : null;
            $header['requested_date'] = $header['pr_date'];
            $header['status']         = 'draft';

            $items = $this->extractItemsFromPost();
            $id = $this->prModel->saveWithItems($header, $items, null);
            if (! $id) {
                throw new \RuntimeException('Failed to save Purchase Request.');
            }

            $this->session->setFlashdata('notif_success', 'Purchase Request saved as draft successfully.');
            return redirect()->to(base_url('procurement/pr/' . $id));
        } catch (Throwable $e) {
            $this->session->setFlashdata('notif_error', $e->getMessage());
            return redirect()->back()->withInput();
        }
    }

    public function show(int $id)
    {
        $pr = $this->prModel->findWithDetails($id);
        if ($pr === null) {
            return $this->response->setStatusCode(404)->setBody('Purchase Request not found.');
        }

        $roles = $this->currentUserRoleSlugs();
        $allowedTransitions = [];
        foreach (['submitted', 'budget_certified', 'cash_verified', 'approved', 'returned', 'cancelled'] as $target) {
            $allowedTransitions[$target] = $this->canAnyRoleTransition($pr, $target, $roles);
        }

        return view('procurement/pr/view', array_merge($this->data, [
            'title'                  => 'PR ' . $pr['pr_no'],
            'pr'                     => $pr,
            'procurementPermissions' => $this->currentProcurementPermissions(),
            'userRoles'              => $roles,
            'allowedTransitions'     => $allowedTransitions,
        ]));
    }

    public function edit(int $id)
    {
        $pr = $this->prModel->findWithDetails($id);
        if ($pr === null) {
            return $this->response->setStatusCode(404)->setBody('Purchase Request not found.');
        }

        if (! in_array((string) $pr['status'], ['draft', 'returned'], true)) {
            $this->session->setFlashdata('notif_error', 'Only Draft or Returned Purchase Requests can be edited.');
            return redirect()->to(base_url('procurement/pr/' . $id));
        }

        $offices       = db_connect()->table('offices')->where('status', 'active')->orderBy('office_name', 'ASC')->get()->getResultArray();
        $approvedPpmps = $this->getApprovedPpmps();
        $settings      = (new ProcurementSettingsModel())->getAll();

        return view('procurement/pr/form', array_merge($this->data, [
            'title'         => 'Edit PR ' . $pr['pr_no'],
            'mode'          => 'edit',
            'pr'            => $pr,
            'offices'       => $offices,
            'approvedPpmps' => $approvedPpmps,
            'fundSources'   => $settings['fund_sources'] ?? PpmpController::FUND_SOURCES,
        ]));
    }

    public function update(int $id)
    {
        $pr = $this->prModel->find($id);
        if ($pr === null) {
            return $this->response->setStatusCode(404)->setBody('Purchase Request not found.');
        }

        if (! in_array((string) $pr['status'], ['draft', 'returned'], true)) {
            $this->session->setFlashdata('notif_error', 'Only Draft or Returned Purchase Requests can be edited.');
            return redirect()->to(base_url('procurement/pr/' . $id));
        }

        try {
            $header = $this->extractHeaderFromPost();
            $items  = $this->extractItemsFromPost();
            $saved  = $this->prModel->saveWithItems($header, $items, $id);
            if (! $saved) {
                throw new \RuntimeException('Failed to update Purchase Request.');
            }

            $this->session->setFlashdata('notif_success', 'Purchase Request updated successfully.');
            return redirect()->to(base_url('procurement/pr/' . $id));
        } catch (Throwable $e) {
            $this->session->setFlashdata('notif_error', $e->getMessage());
            return redirect()->back()->withInput();
        }
    }

    public function transitionStatus(int $id)
    {
        $pr = $this->prModel->find($id);
        if ($pr === null) {
            return $this->response->setStatusCode(404)->setBody('Purchase Request not found.');
        }

        $targetStatus = trim((string) $this->request->getPost('target_status'));
        $roles        = $this->currentUserRoleSlugs();

        if (! $this->canAnyRoleTransition($pr, $targetStatus, $roles)) {
            $check = $this->prModel->canTransitionTo($pr, $targetStatus, $roles[0] ?? '');
            $this->session->setFlashdata('notif_error', $check['reason'] ?: 'You are not authorized for this workflow transition.');
            return redirect()->to(base_url('procurement/pr/' . $id));
        }

        $actorName = trim((string) ($this->request->getPost('signatory_name') ?? ''))
            ?: (string) ($this->data['user']['fullname'] ?? $this->session->get('fullname') ?? 'System User');
        $today   = date('Y-m-d');
        $remarks = trim((string) ($this->request->getPost('remarks') ?? ''));

        $updateData = ['status' => $targetStatus];
        if ($remarks !== '') {
            $updateData['remarks'] = $remarks;
        }

        switch ($targetStatus) {
            case 'submitted':
                $updateData['requested_by_name'] = $actorName;
                $designation = trim((string) ($this->request->getPost('requested_by_designation') ?? ''));
                if ($designation !== '') {
                    $updateData['requested_by_designation'] = $designation;
                }
                $updateData['requested_date'] = $pr['requested_date'] ?: $today;
                break;

            case 'budget_certified':
                $updateData['budget_certified_by']   = $actorName;
                $updateData['budget_certified_date'] = $today;
                $obrNo   = trim((string) ($this->request->getPost('obr_no') ?? ''));
                $saiNo   = trim((string) ($this->request->getPost('sai_no') ?? ''));
                $saiDate = trim((string) ($this->request->getPost('sai_date') ?? ''));
                if ($obrNo !== '') {
                    $updateData['obr_no'] = $obrNo;
                }
                if ($saiNo !== '') {
                    $updateData['sai_no'] = $saiNo;
                }
                if ($saiDate !== '') {
                    $updateData['sai_date'] = $saiDate;
                }
                break;

            case 'cash_verified':
                $updateData['cash_verified_by']   = $actorName;
                $updateData['cash_verified_date'] = $today;
                break;

            case 'approved':
                $updateData['approved_by_name'] = $actorName;
                $updateData['approved_date']    = $today;
                break;
        }

        $this->prModel->update($id, $updateData);

        $this->session->setFlashdata(
            'notif_success',
            'Purchase Request transitioned to "' . ucwords(str_replace('_', ' ', $targetStatus)) . '".'
        );

        return redirect()->to(base_url('procurement/pr/' . $id));
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function getApprovedPpmps(): array
    {
        return db_connect()->table('ppmps p')
            ->select('p.id, p.ppmp_no, p.fiscal_year, p.plan_type, p.office_id, p.status, o.office_name, o.office_code')
            ->join('offices o', 'o.id = p.office_id', 'left')
            ->whereIn('p.status', ['approved', 'consolidated'])
            ->orderBy('p.fiscal_year', 'DESC')
            ->orderBy('p.ppmp_no', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * @return array<string, mixed>
     */
    private function extractHeaderFromPost(): array
    {
        $prDate     = trim((string) $this->request->getPost('pr_date')) ?: date('Y-m-d');
        $fiscalYear = (int) ($this->request->getPost('fiscal_year') ?: date('Y', strtotime($prDate)));

        return [
            'pr_date'                  => $prDate,
            'fiscal_year'              => $fiscalYear,
            'office_id'                => (int) $this->request->getPost('office_id'),
            'section'                  => trim((string) $this->request->getPost('section')) ?: null,
            'ppmp_id'                  => (int) $this->request->getPost('ppmp_id'),
            'sai_no'                   => trim((string) $this->request->getPost('sai_no')) ?: null,
            'sai_date'                 => trim((string) $this->request->getPost('sai_date')) ?: null,
            'obr_no'                   => trim((string) $this->request->getPost('obr_no')) ?: null,
            'source_of_funds'          => trim((string) $this->request->getPost('source_of_funds')),
            'purpose'                  => trim((string) $this->request->getPost('purpose')),
            'requested_by_name'        => trim((string) $this->request->getPost('requested_by_name')) ?: null,
            'requested_by_designation' => trim((string) $this->request->getPost('requested_by_designation')) ?: null,
            'remarks'                  => trim((string) $this->request->getPost('remarks')) ?: null,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function extractItemsFromPost(): array
    {
        $rawItems = $this->request->getPost('items');
        if (! is_array($rawItems)) {
            return [];
        }

        $items = [];
        foreach ($rawItems as $row) {
            if (! is_array($row)) {
                continue;
            }
            $ppmpItemId = (int) ($row['ppmp_item_id'] ?? 0);
            $desc       = trim((string) ($row['item_description'] ?? ''));
            if ($ppmpItemId <= 0 && $desc === '') {
                continue;
            }

            $qty      = round((float) ($row['quantity'] ?? 0), 2);
            $unitCost = round((float) ($row['unit_cost'] ?? 0), 2);
            $items[] = [
                'ppmp_item_id'      => $ppmpItemId,
                'stock_property_no' => trim((string) ($row['stock_property_no'] ?? '')),
                'unit'              => trim((string) ($row['unit'] ?? '')),
                'item_description'  => $desc,
                'quantity'          => $qty,
                'unit_cost'         => $unitCost,
                'total_cost'        => round($qty * $unitCost, 2),
            ];
        }

        return $items;
    }

    /**
     * @param array<string, mixed> $pr
     * @param list<string>         $roles
     */
    private function canAnyRoleTransition(array $pr, string $targetStatus, array $roles): bool
    {
        foreach ($roles as $role) {
            $check = $this->prModel->canTransitionTo($pr, $targetStatus, $role);
            if ($check['allowed']) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return list<string>
     */
    private function currentUserRoleSlugs(): array
    {
        $roleIds = ApplicationModel::resolveSessionRoleIds();
        if ($roleIds === []) {
            return [];
        }

        $slugs = [];
        if (in_array(1, $roleIds, true)) {
            $slugs[] = 'administrator';
        }

        $rows = db_connect()->table('user_role')
            ->select('role_name')
            ->whereIn('id', $roleIds)
            ->get()
            ->getResultArray();

        foreach ($rows as $row) {
            $slug = RoleFilter::normalizeRole((string) ($row['role_name'] ?? ''));
            if ($slug !== '') {
                $slugs[] = $slug;
            }
        }

        return array_values(array_unique($slugs));
    }

    /**
     * @return list<string>
     */
    private function currentProcurementPermissions(): array
    {
        $roleIds = ApplicationModel::resolveSessionRoleIds();
        $db = db_connect();
        if ($roleIds === [] || ! $db->tableExists('procurement_role_permissions') || ! $db->tableExists('procurement_permissions')) {
            return [];
        }

        $roleNames = $db->table('user_role')->select('role_name')->whereIn('id', $roleIds)->get()->getResultArray();
        foreach ($roleNames as $role) {
            if (RoleFilter::normalizeRole((string) ($role['role_name'] ?? '')) === 'administrator') {
                return array_values(array_column(
                    $db->table('procurement_permissions')->select('permission_code')->get()->getResultArray(),
                    'permission_code'
                ));
            }
        }

        return array_values(array_unique(array_column(
            $db->table('procurement_role_permissions rp')
                ->select('p.permission_code')
                ->join('procurement_permissions p', 'p.id = rp.permission_id')
                ->whereIn('rp.role_id', $roleIds)
                ->get()
                ->getResultArray(),
            'permission_code'
        )));
    }
}
