<?php

namespace App\Controllers\Budget;

use App\Libraries\Budget\Exports\BudgetPdfExporter;
use App\Models\Budget\DisbursementLinkModel;
use App\Models\Budget\FiscalYearModel;
use App\Models\Budget\ObligationItemModel;
use App\Models\Budget\ObligationModel;
use App\Services\Budget\ObligationExecutionService;

class CafoaController extends BaseBudgetController
{
    public function index()
    {
        $fy = $this->resolveFiscalYear();
        $fyId = (int) ($fy['id'] ?? 0);
        $roles = $this->policy->resolveCurrentUserRoles();
        $scopedDeptId = ($this->policy->getPrimaryRoleSlug($roles) === 'dept_head') ? $this->getCurrentUserOfficeId() : null;

        $db = db_connect();
        $builder = $db->table('budget_obligations ob')
            ->select('ob.*, o.office_name')
            ->join('offices o', 'o.id = ob.department_id', 'left')
            ->where('ob.fiscal_year_id', $fyId);
        if ($scopedDeptId !== null) {
            $builder->where('ob.department_id', $scopedDeptId);
        }
        $obligations = $fyId > 0 ? $builder->orderBy('ob.created_at', 'DESC')->get()->getResultArray() : [];

        $allotments = $fyId > 0
            ? $db->table('budget_allotments a')
                ->select('a.*, ac.uacs_object_code, ac.account_title, o.office_name')
                ->join('budget_line_items li', 'li.id = a.line_item_id')
                ->join('budget_proposals p', 'p.id = li.proposal_id')
                ->join('offices o', 'o.id = p.department_id', 'left')
                ->join('budget_account_codes ac', 'ac.id = li.account_code_id')
                ->where('a.fiscal_year_id', $fyId)
                ->get()
                ->getResultArray()
            : [];

        $data = $this->baseViewData('CAFOA & Obligations', $fy);
        $data += [
            'obligations' => $obligations,
            'allotments'  => $allotments,
            'offices'     => $this->getOffices(),
        ];

        return view('budget/cafoa/index', $data);
    }

    public function show(int $id)
    {
        $ob = (new ObligationModel())->find($id);
        if ($ob === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $fy = (new FiscalYearModel())->find((int) $ob['fiscal_year_id']);
        $items = (new ObligationItemModel())->where('obligation_id', $id)->findAll();
        $dvs = (new DisbursementLinkModel())->where('obligation_id', $id)->orderBy('dv_date', 'DESC')->findAll();

        $data = $this->baseViewData('CAFOA Details', $fy);
        $data += [
            'obligation' => $ob,
            'items'      => $items,
            'dvs'        => $dvs,
        ];

        return view('budget/cafoa/show', $data);
    }

    public function store()
    {
        $fy = $this->resolveFiscalYear();
        $header = [
            'fiscal_year_id' => (int) $fy['id'],
            'fund_cluster'   => (string) ($this->request->getPost('fund_cluster') ?: '100'),
            'department_id'  => (int) $this->request->getPost('department_id'),
            'source_module'  => (string) ($this->request->getPost('source_module') ?: 'STANDALONE'),
            'payee_name'     => (string) $this->request->getPost('payee_name'),
            'payee_tin'      => (string) $this->request->getPost('payee_tin'),
            'payee_address'  => (string) $this->request->getPost('payee_address'),
            'particulars'    => (string) $this->request->getPost('particulars'),
        ];

        $items = [[
            'allotment_id' => (int) $this->request->getPost('allotment_id'),
            'amount'       => (float) $this->request->getPost('amount'),
        ]];

        try {
            $id = (new ObligationExecutionService())->createDraftCafoa($header, $items, $this->getCurrentUserId());
            return redirect()->to(base_url("budget/cafoa/{$id}"))->with('success', 'Draft CAFOA created.');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function signBoxA(int $id)
    {
        try {
            (new ObligationExecutionService())->signBoxA($id, $this->getCurrentUserId());
            return redirect()->to(base_url("budget/cafoa/{$id}"))->with('success', 'Box A signed.');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function certifyBoxB(int $id)
    {
        try {
            $cafoaNo = (new ObligationExecutionService())->certifyBoxB($id, $this->getCurrentUserId(), $this->policy->resolveCurrentUserRoles());
            return redirect()->to(base_url("budget/cafoa/{$id}"))->with('success', "Box B certified. Official CAFOA No.: {$cafoaNo}");
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function verifyBoxC(int $id)
    {
        try {
            (new ObligationExecutionService())->verifyBoxC($id, $this->getCurrentUserId(), $this->policy->resolveCurrentUserRoles());
            return redirect()->to(base_url("budget/cafoa/{$id}"))->with('success', 'Box C verified by Accountant.');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function postDisbursement(int $id)
    {
        try {
            (new ObligationExecutionService())->postDisbursement([
                'obligation_id'                => $id,
                'obligation_item_id'           => (int) $this->request->getPost('obligation_item_id'),
                'dv_number'                    => (string) $this->request->getPost('dv_number'),
                'dv_date'                      => (string) ($this->request->getPost('dv_date') ?: date('Y-m-d')),
                'payment_type'                 => (string) ($this->request->getPost('payment_type') ?: 'FINAL_PAYMENT'),
                'gross_dv_amount'              => (float) $this->request->getPost('gross_dv_amount'),
                'withholding_tax_amount'       => (float) ($this->request->getPost('withholding_tax_amount') ?? 0),
                'other_deductions'             => (float) ($this->request->getPost('other_deductions') ?? 0),
                'check_or_ada_no'              => (string) $this->request->getPost('check_or_ada_no'),
                'payment_date'                 => $this->request->getPost('payment_date') ?: date('Y-m-d'),
                'release_remaining_obligation' => ! empty($this->request->getPost('release_remaining_obligation')),
            ], $this->getCurrentUserId());
            return redirect()->to(base_url("budget/cafoa/{$id}"))->with('success', 'Disbursement Voucher posted.');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function exportPdf(int $id)
    {
        $ob = (new ObligationModel())->find($id);
        if ($ob === null) {
            throw \CodeIgniter\Exceptions\PageNotFoundException::forPageNotFound();
        }
        $fy = (new FiscalYearModel())->find((int) $ob['fiscal_year_id']) ?? [];
        $items = (new ObligationItemModel())->where('obligation_id', $id)->findAll();

        $exporter = new BudgetPdfExporter();
        $html = $exporter->buildCafoaHtml($ob, $items, $fy);
        $ref = $ob['cafoa_no'] ?: $ob['draft_ref_no'];
        $exporter->renderHtmlToPdf($html, "CAFOA_{$ref}.pdf", 'letter', 'portrait', true);
    }
}
