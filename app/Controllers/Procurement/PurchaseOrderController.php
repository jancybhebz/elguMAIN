<?php

namespace App\Controllers\Procurement;

use App\Models\Procurement\NoticeOfAwardModel;
use App\Models\Procurement\ProcurementSettingsModel;
use App\Models\Procurement\PurchaseOrderModel;
use Throwable;

class PurchaseOrderController extends BaseProcurementController
{
    private PurchaseOrderModel $poModel;
    private NoticeOfAwardModel $noaModel;

    public function __construct()
    {
        $this->poModel  = new PurchaseOrderModel();
        $this->noaModel = new NoticeOfAwardModel();
    }

    public function index()
    {
        $filters = [
            'status'    => $this->request->getGet('status') ?: '',
            'office_id' => $this->request->getGet('office_id') ?: '',
            'search'    => $this->request->getGet('search') ?: '',
        ];

        $orders  = $this->poModel->getFilteredList($filters);
        $offices = db_connect()->table('offices')
            ->where('status', 'active')
            ->orderBy('office_name', 'ASC')
            ->get()
            ->getResultArray();

        return view('procurement/po/index', array_merge($this->data, [
            'title'                  => 'COA Purchase Orders (PO)',
            'orders'                 => $orders,
            'offices'                => $offices,
            'filters'                => $filters,
            'procurementPermissions' => $this->currentProcurementPermissions(),
            'userRoles'              => $this->currentUserRoleSlugs(),
        ]));
    }

    public function create()
    {
        $preselectedNoaId = (int) ($this->request->getGet('noa_id') ?? 0);
        $settings         = (new ProcurementSettingsModel())->getAll();

        return view('procurement/po/form', array_merge($this->data, [
            'title'         => 'Create COA Purchase Order (PO)',
            'mode'          => 'create',
            'conformedNoas' => $this->getConformedNoas(),
            'po'            => [
                'id'                => null,
                'po_no'             => 'Auto-generated on save',
                'po_date'           => date('Y-m-d'),
                'noa_id'            => $preselectedNoaId > 0 ? $preselectedNoaId : '',
                'procurement_mode'  => '',
                'place_of_delivery' => trim((string) ($settings['lgu_header_name'] ?? 'Municipal Hall / GSO Warehouse')),
                'date_of_delivery'  => '',
                'delivery_term'     => 'Within 15 calendar days from receipt of NTP',
                'payment_term'      => 'Full payment upon complete delivery and acceptance',
                'obr_no'            => '',
                'items'             => [],
            ],
        ]));
    }

    /**
     * JSON endpoint returning Conformed NOA details + linked PR line items.
     */
    public function getNoaDetails(int $noaId)
    {
        $noa = $this->noaModel->findWithDetails($noaId);
        if ($noa === null) {
            return $this->response->setStatusCode(404)->setJSON([
                'ok'      => false,
                'message' => 'Notice of Award not found.',
            ]);
        }

        $prItems = db_connect()->table('purchase_request_items')
            ->where('pr_id', (int) $noa['pr_id'])
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $items = [];
        foreach ($prItems as $row) {
            $items[] = [
                'pr_item_id'        => (int) $row['id'],
                'stock_property_no' => (string) ($row['stock_property_no'] ?? ''),
                'unit'              => (string) $row['unit'],
                'item_description'  => (string) $row['item_description'],
                'quantity'          => (float) $row['quantity'],
                'max_quantity'      => (float) $row['quantity'],
                'unit_cost'         => (float) $row['unit_cost'],
                'max_unit_cost'     => (float) $row['unit_cost'],
            ];
        }

        return $this->response->setJSON([
            'ok'  => true,
            'noa' => [
                'id'              => (int) $noa['id'],
                'noa_no'          => (string) $noa['noa_no'],
                'pr_no'           => (string) ($noa['pr_no'] ?? ''),
                'supplier_name'   => (string) ($noa['supplier_name'] ?? ''),
                'office_name'     => trim(($noa['office_code'] ? $noa['office_code'] . ' - ' : '') . ($noa['office_name'] ?? '')),
                'procurement_mode'=> (string) $noa['procurement_mode'],
                'contract_amount' => (float) $noa['contract_amount'],
                'obr_no'          => (string) ($noa['obr_no'] ?? ''),
            ],
            'items' => $items,
        ]);
    }

    public function store()
    {
        try {
            $header = [
                'po_date'           => (string) $this->request->getPost('po_date'),
                'noa_id'            => (int) $this->request->getPost('noa_id'),
                'procurement_mode'  => trim((string) $this->request->getPost('procurement_mode')),
                'place_of_delivery' => trim((string) $this->request->getPost('place_of_delivery')),
                'date_of_delivery'  => trim((string) $this->request->getPost('date_of_delivery')) ?: null,
                'delivery_term'     => trim((string) $this->request->getPost('delivery_term')),
                'payment_term'      => trim((string) $this->request->getPost('payment_term')),
                'obr_no'            => trim((string) $this->request->getPost('obr_no')) ?: null,
            ];

            $items = $this->extractItemsFromPost();
            $poId  = $this->poModel->saveWithItems($header, $items);

            return redirect()->to(base_url('procurement/po/' . $poId))
                ->with('success', 'Purchase Order created as Draft.');
        } catch (Throwable $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function view(int $id)
    {
        $po = $this->poModel->findWithDetails($id);
        if ($po === null) {
            return redirect()->to(base_url('procurement/po'))->with('error', 'Purchase Order not found.');
        }

        return view('procurement/po/view', array_merge($this->data, [
            'title'                  => 'Purchase Order — ' . $po['po_no'],
            'po'                     => $po,
            'procurementPermissions' => $this->currentProcurementPermissions(),
            'userRoles'              => $this->currentUserRoleSlugs(),
        ]));
    }

    public function edit(int $id)
    {
        $po = $this->poModel->findWithDetails($id);
        if ($po === null) {
            return redirect()->to(base_url('procurement/po'))->with('error', 'Purchase Order not found.');
        }
        if ((string) $po['status'] !== 'draft') {
            return redirect()->to(base_url('procurement/po/' . $id))
                ->with('error', 'Only Draft Purchase Orders can be edited.');
        }

        return view('procurement/po/form', array_merge($this->data, [
            'title'         => 'Edit Purchase Order — ' . $po['po_no'],
            'mode'          => 'edit',
            'conformedNoas' => $this->getConformedNoas((int) $po['noa_id']),
            'po'            => $po,
        ]));
    }

    public function update(int $id)
    {
        try {
            $po = $this->poModel->find($id);
            if ($po === null) {
                return redirect()->to(base_url('procurement/po'))->with('error', 'Purchase Order not found.');
            }
            if ((string) $po['status'] !== 'draft') {
                return redirect()->to(base_url('procurement/po/' . $id))
                    ->with('error', 'Only Draft Purchase Orders can be edited.');
            }

            $header = [
                'po_date'           => (string) $this->request->getPost('po_date'),
                'noa_id'            => (int) $po['noa_id'],
                'procurement_mode'  => trim((string) $this->request->getPost('procurement_mode')),
                'place_of_delivery' => trim((string) $this->request->getPost('place_of_delivery')),
                'date_of_delivery'  => trim((string) $this->request->getPost('date_of_delivery')) ?: null,
                'delivery_term'     => trim((string) $this->request->getPost('delivery_term')),
                'payment_term'      => trim((string) $this->request->getPost('payment_term')),
                'obr_no'            => trim((string) $this->request->getPost('obr_no')) ?: null,
            ];

            $items = $this->extractItemsFromPost();
            $this->poModel->saveWithItems($header, $items, $id);

            return redirect()->to(base_url('procurement/po/' . $id))
                ->with('success', 'Purchase Order updated.');
        } catch (Throwable $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function certifyFunds(int $id)
    {
        try {
            $name = trim((string) ($this->request->getPost('accountant_certified_by') ?: ($this->data['user']['fullname'] ?? session()->get('fullname') ?? 'Municipal Accountant')));
            $date = (string) ($this->request->getPost('accountant_certified_date') ?: date('Y-m-d'));
            $obr  = trim((string) $this->request->getPost('obr_no')) ?: null;

            $this->poModel->certifyFunds($id, $name, $date, $obr);

            return redirect()->to(base_url('procurement/po/' . $id))
                ->with('success', 'Purchase Order certified for Funds Availability by Accountant.');
        } catch (Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function approve(int $id)
    {
        try {
            $hopeName = trim((string) ($this->request->getPost('approved_by_hope_name') ?: ($this->data['user']['fullname'] ?? session()->get('fullname') ?? 'Local Chief Executive')));
            $date     = (string) ($this->request->getPost('approved_date') ?: date('Y-m-d'));

            $this->poModel->approveByHope($id, $hopeName, $date);

            return redirect()->to(base_url('procurement/po/' . $id))
                ->with('success', 'Purchase Order approved by HoPE. Linked PR marked as PO Issued.');
        } catch (Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function conform(int $id)
    {
        try {
            $name = trim((string) $this->request->getPost('supplier_conforme_name'));
            $date = (string) ($this->request->getPost('supplier_conforme_date') ?: date('Y-m-d'));

            if ($name === '') {
                return redirect()->back()->with('error', 'Supplier representative name is required.');
            }

            $file = $this->storeProcurementUpload($this->request->getFile('po_signed_file'), 'po');
            $this->poModel->logSupplierConforme($id, $name, $date, $file);

            return redirect()->to(base_url('procurement/po/' . $id))
                ->with('success', 'Supplier Conforme recorded on Purchase Order.');
        } catch (Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function cancel(int $id)
    {
        $po = $this->poModel->find($id);
        if ($po === null) {
            return redirect()->to(base_url('procurement/po'))->with('error', 'Purchase Order not found.');
        }
        if (in_array((string) $po['status'], ['ntp_issued', 'partially_delivered', 'completed'], true)) {
            return redirect()->to(base_url('procurement/po/' . $id))
                ->with('error', 'Cannot cancel a Purchase Order after NTP issuance or delivery.');
        }

        $this->poModel->update($id, ['status' => 'cancelled']);

        return redirect()->to(base_url('procurement/po/' . $id))->with('success', 'Purchase Order cancelled.');
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function extractItemsFromPost(): array
    {
        $items = $this->request->getPost('items');
        if (! is_array($items)) {
            return [];
        }

        $normalized = [];
        foreach ($items as $item) {
            if (! is_array($item)) {
                continue;
            }
            $normalized[] = [
                'pr_item_id'        => (int) ($item['pr_item_id'] ?? 0),
                'stock_property_no' => trim((string) ($item['stock_property_no'] ?? '')) ?: null,
                'unit'              => trim((string) ($item['unit'] ?? '')),
                'item_description'  => trim((string) ($item['item_description'] ?? '')),
                'quantity'          => (float) ($item['quantity'] ?? 0),
                'unit_cost'         => (float) ($item['unit_cost'] ?? 0),
            ];
        }

        return $normalized;
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function getConformedNoas(?int $includeNoaId = null): array
    {
        $builder = db_connect()->table('notice_of_awards n')
            ->select('n.id, n.noa_no, n.contract_amount, n.procurement_mode, pr.pr_no, s.supplier_name, o.office_code')
            ->join('purchase_requests pr', 'pr.id = n.pr_id', 'left')
            ->join('offices o', 'o.id = pr.office_id', 'left')
            ->join('suppliers s', 's.id = n.supplier_id', 'left');

        if ($includeNoaId !== null) {
            $builder->groupStart()
                ->where('n.status', 'conformed')
                ->orWhere('n.id', $includeNoaId)
                ->groupEnd();
        } else {
            $builder->where('n.status', 'conformed');
        }

        return $builder->orderBy('n.id', 'DESC')->get()->getResultArray();
    }
}
