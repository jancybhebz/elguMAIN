<?php

namespace App\Controllers\Procurement;

use App\Models\Procurement\NoticeToProceedModel;
use App\Models\Procurement\ProcurementSettingsModel;
use Throwable;

class NoticeToProceedController extends BaseProcurementController
{
    private NoticeToProceedModel $ntpModel;

    public function __construct()
    {
        $this->ntpModel = new NoticeToProceedModel();
    }

    public function index()
    {
        $filters = [
            'search' => $this->request->getGet('search') ?: '',
        ];

        $ntps = $this->ntpModel->getFilteredList($filters);

        return view('procurement/ntp/index', array_merge($this->data, [
            'title'                  => 'Notice to Proceed (NTP)',
            'ntps'                   => $ntps,
            'filters'                => $filters,
            'procurementPermissions' => $this->currentProcurementPermissions(),
            'userRoles'              => $this->currentUserRoleSlugs(),
        ]));
    }

    public function create()
    {
        $preselectedPoId = (int) ($this->request->getGet('po_id') ?? 0);
        $settings        = (new ProcurementSettingsModel())->getAll();

        return view('procurement/ntp/form', array_merge($this->data, [
            'title'      => 'Issue Notice to Proceed (NTP)',
            'eligiblePos'=> $this->getEligiblePurchaseOrders(),
            'ntp'        => [
                'id'                     => null,
                'ntp_no'                 => 'Auto-generated on save',
                'ntp_date'               => date('Y-m-d'),
                'po_id'                  => $preselectedPoId > 0 ? $preselectedPoId : '',
                'contract_duration_days' => 15,
                'issued_by_hope_name'    => (string) ($settings['default_hope_name'] ?? ''),
                'conformed_by_name'      => '',
                'supplier_receipt_date'  => '',
            ],
        ]));
    }

    public function store()
    {
        try {
            $uploaded = $this->storeProcurementUpload($this->request->getFile('ntp_file'), 'ntp');

            $ntpId = $this->ntpModel->issueNtp([
                'ntp_date'               => (string) $this->request->getPost('ntp_date'),
                'po_id'                  => (int) $this->request->getPost('po_id'),
                'contract_duration_days' => (int) $this->request->getPost('contract_duration_days'),
                'issued_by_hope_name'    => trim((string) $this->request->getPost('issued_by_hope_name')),
                'conformed_by_name'      => trim((string) $this->request->getPost('conformed_by_name')),
                'supplier_receipt_date'  => trim((string) $this->request->getPost('supplier_receipt_date')),
                'ntp_file'               => $uploaded,
            ]);

            return redirect()->to(base_url('procurement/ntp'))
                ->with('success', 'Notice to Proceed #' . $ntpId . ' issued successfully.');
        } catch (Throwable $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function logReceipt(int $id)
    {
        try {
            $conformedBy = trim((string) $this->request->getPost('conformed_by_name'));
            $receiptDate = (string) ($this->request->getPost('supplier_receipt_date') ?: date('Y-m-d'));

            if ($conformedBy === '') {
                return redirect()->back()->with('error', 'Supplier representative name is required.');
            }

            $uploaded = $this->storeProcurementUpload($this->request->getFile('ntp_file'), 'ntp');
            $this->ntpModel->logSupplierReceipt($id, $conformedBy, $receiptDate, $uploaded);

            return redirect()->to(base_url('procurement/ntp'))
                ->with('success', 'Supplier receipt logged and expected completion date computed.');
        } catch (Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function getEligiblePurchaseOrders(): array
    {
        $db = db_connect();
        $usedPoIds = array_column(
            $db->table('notice_to_proceeds')->select('po_id')->get()->getResultArray(),
            'po_id'
        );

        $builder = $db->table('purchase_orders po')
            ->select('po.id, po.po_no, po.po_date, po.total_amount, po.status, s.supplier_name, o.office_code')
            ->join('suppliers s', 's.id = po.supplier_id', 'left')
            ->join('offices o', 'o.id = po.office_id', 'left')
            ->where('po.deleted_at IS NULL', null, false)
            ->whereIn('po.status', ['approved', 'conformed']);

        if ($usedPoIds !== []) {
            $builder->whereNotIn('po.id', array_map('intval', $usedPoIds));
        }

        return $builder->orderBy('po.id', 'DESC')->get()->getResultArray();
    }
}
