<?php

namespace App\Controllers\Procurement;

use App\Models\Procurement\NoticeOfAwardModel;
use App\Models\Procurement\ProcurementSettingsModel;
use App\Models\Procurement\SupplierModel;
use Throwable;

class AwardController extends BaseProcurementController
{
    private NoticeOfAwardModel $noaModel;
    private SupplierModel $supplierModel;

    public function __construct()
    {
        $this->noaModel      = new NoticeOfAwardModel();
        $this->supplierModel = new SupplierModel();
    }

    public function index()
    {
        $filters = [
            'status' => $this->request->getGet('status') ?: '',
            'search' => $this->request->getGet('search') ?: '',
        ];

        $awards = $this->noaModel->getFilteredList($filters);

        return view('procurement/awards/index', array_merge($this->data, [
            'title'                  => 'Notice of Award (NOA)',
            'awards'                 => $awards,
            'filters'                => $filters,
            'procurementPermissions' => $this->currentProcurementPermissions(),
            'userRoles'              => $this->currentUserRoleSlugs(),
        ]));
    }

    public function create()
    {
        $settings = (new ProcurementSettingsModel())->getAll();
        $preselectedPrId = (int) ($this->request->getGet('pr_id') ?? 0);

        return view('procurement/awards/form', array_merge($this->data, [
            'title'            => 'Issue Notice of Award (NOA)',
            'mode'             => 'create',
            'approvedPrs'      => $this->getEligibleApprovedPrs(),
            'suppliers'        => $this->supplierModel->getEligibleSuppliers(),
            'procurementModes' => $settings['procurement_modes'] ?? PpmpController::PROCUREMENT_MODES,
            'noa'              => [
                'id'                            => null,
                'noa_no'                        => 'Auto-generated on save',
                'noa_date'                      => date('Y-m-d'),
                'pr_id'                         => $preselectedPrId > 0 ? $preselectedPrId : '',
                'supplier_id'                   => '',
                'bac_resolution_no'             => '',
                'bac_resolution_date'           => date('Y-m-d'),
                'procurement_mode'              => 'Small Value Procurement',
                'philgeps_ref_no'               => '',
                'contract_amount'               => '',
                'performance_security_required' => 0,
                'performance_security_form'     => '',
                'performance_security_ref'      => '',
                'performance_security_amount'   => '',
                'issued_by_hope_name'           => (string) ($settings['default_hope_name'] ?? ''),
                'status'                        => 'issued',
            ],
        ]));
    }

    public function store()
    {
        try {
            $payload = $this->extractPayload();
            $uploaded = $this->storeProcurementUpload($this->request->getFile('noa_file'), 'noa');
            if ($uploaded !== null) {
                $payload['noa_file'] = $uploaded;
            }

            $noaId = $this->noaModel->saveAward($payload);

            return redirect()->to(base_url('procurement/awards'))
                ->with('success', 'Notice of Award #' . $noaId . ' issued successfully.');
        } catch (Throwable $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function edit(int $id)
    {
        $noa = $this->noaModel->findWithDetails($id);
        if ($noa === null) {
            return redirect()->to(base_url('procurement/awards'))->with('error', 'Notice of Award not found.');
        }

        if (! in_array((string) $noa['status'], ['issued', 'conformed'], true)) {
            return redirect()->to(base_url('procurement/awards'))
                ->with('error', 'Only Issued or Conformed NOAs can be edited.');
        }

        $settings = (new ProcurementSettingsModel())->getAll();

        return view('procurement/awards/form', array_merge($this->data, [
            'title'            => 'Edit Notice of Award — ' . $noa['noa_no'],
            'mode'             => 'edit',
            'approvedPrs'      => $this->getEligibleApprovedPrs((int) $noa['pr_id']),
            'suppliers'        => $this->supplierModel->getEligibleSuppliers(),
            'procurementModes' => $settings['procurement_modes'] ?? PpmpController::PROCUREMENT_MODES,
            'noa'              => $noa,
        ]));
    }

    public function update(int $id)
    {
        try {
            $noa = $this->noaModel->find($id);
            if ($noa === null) {
                return redirect()->to(base_url('procurement/awards'))->with('error', 'Notice of Award not found.');
            }

            $payload = $this->extractPayload();
            $uploaded = $this->storeProcurementUpload($this->request->getFile('noa_file'), 'noa');
            if ($uploaded !== null) {
                $payload['noa_file'] = $uploaded;
            }

            $this->noaModel->saveAward($payload, $id);

            return redirect()->to(base_url('procurement/awards'))
                ->with('success', 'Notice of Award updated successfully.');
        } catch (Throwable $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function conform(int $id)
    {
        try {
            $conformedBy   = trim((string) $this->request->getPost('conformed_by_name'));
            $conformedDate = (string) ($this->request->getPost('conformed_date') ?: date('Y-m-d'));

            if ($conformedBy === '') {
                return redirect()->back()->with('error', 'Supplier representative name is required for NOA conforme.');
            }

            $perfSec = [
                'performance_security_form'   => $this->request->getPost('performance_security_form'),
                'performance_security_ref'    => $this->request->getPost('performance_security_ref'),
                'performance_security_amount' => $this->request->getPost('performance_security_amount'),
            ];

            $this->noaModel->logConforme($id, $conformedBy, $conformedDate, $perfSec);

            return redirect()->to(base_url('procurement/awards'))
                ->with('success', 'Notice of Award marked as Conformed. Ready for Purchase Order creation.');
        } catch (Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function cancel(int $id)
    {
        $noa = $this->noaModel->find($id);
        if ($noa === null) {
            return redirect()->to(base_url('procurement/awards'))->with('error', 'Notice of Award not found.');
        }
        if ((string) $noa['status'] === 'po_created') {
            return redirect()->to(base_url('procurement/awards'))
                ->with('error', 'Cannot cancel a Notice of Award that already has an active Purchase Order.');
        }

        $this->noaModel->update($id, ['status' => 'cancelled']);

        return redirect()->to(base_url('procurement/awards'))->with('success', 'Notice of Award cancelled.');
    }

    /**
     * @return array<string, mixed>
     */
    private function extractPayload(): array
    {
        $perfReq = (int) ($this->request->getPost('performance_security_required') ? 1 : 0);

        return [
            'noa_date'                      => (string) $this->request->getPost('noa_date'),
            'pr_id'                         => (int) $this->request->getPost('pr_id'),
            'supplier_id'                   => (int) $this->request->getPost('supplier_id'),
            'bac_resolution_no'             => trim((string) $this->request->getPost('bac_resolution_no')),
            'bac_resolution_date'           => (string) $this->request->getPost('bac_resolution_date'),
            'procurement_mode'              => trim((string) $this->request->getPost('procurement_mode')),
            'philgeps_ref_no'               => trim((string) $this->request->getPost('philgeps_ref_no')) ?: null,
            'contract_amount'               => round((float) $this->request->getPost('contract_amount'), 2),
            'performance_security_required' => $perfReq,
            'performance_security_form'     => $perfReq ? (trim((string) $this->request->getPost('performance_security_form')) ?: null) : null,
            'performance_security_ref'      => $perfReq ? (trim((string) $this->request->getPost('performance_security_ref')) ?: null) : null,
            'performance_security_amount'   => $perfReq && $this->request->getPost('performance_security_amount') !== ''
                ? round((float) $this->request->getPost('performance_security_amount'), 2)
                : null,
            'issued_by_hope_name'           => trim((string) $this->request->getPost('issued_by_hope_name')) ?: null,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function getEligibleApprovedPrs(?int $includePrId = null): array
    {
        $db = db_connect();
        $activeNoaPrIds = array_column(
            $db->table('notice_of_awards')
                ->select('pr_id')
                ->where('status !=', 'cancelled')
                ->get()
                ->getResultArray(),
            'pr_id'
        );

        $builder = $db->table('purchase_requests pr')
            ->select('pr.id, pr.pr_no, pr.pr_date, pr.fiscal_year, pr.purpose, pr.total_estimated_cost, o.office_code, o.office_name')
            ->join('offices o', 'o.id = pr.office_id', 'left')
            ->where('pr.deleted_at IS NULL', null, false)
            ->where('pr.status', 'approved');

        $excludeIds = array_values(array_filter(
            array_map('intval', $activeNoaPrIds),
            static fn (int $pid) => $includePrId === null || $pid !== $includePrId
        ));

        if ($excludeIds !== []) {
            $builder->whereNotIn('pr.id', $excludeIds);
        }

        return $builder->orderBy('pr.id', 'DESC')->get()->getResultArray();
    }
}
