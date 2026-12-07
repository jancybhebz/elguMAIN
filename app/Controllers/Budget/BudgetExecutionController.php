<?php

namespace App\Controllers\Budget;

use App\Services\Budget\LbpConsolidationService;
use App\Services\Budget\ObligationExecutionService;

class BudgetExecutionController extends BaseBudgetController
{
    public function index()
    {
        $fy = $this->resolveFiscalYear();
        $fyId = (int) ($fy['id'] ?? 0);

        $db = db_connect();
        $allotments = $fyId > 0
            ? $db->table('budget_allotments a')
                ->select('a.*, ac.uacs_object_code, ac.account_title, ac.expense_class, aip.aip_reference_code, o.office_name')
                ->join('budget_line_items li', 'li.id = a.line_item_id')
                ->join('budget_proposals p', 'p.id = li.proposal_id')
                ->join('offices o', 'o.id = p.department_id', 'left')
                ->join('budget_account_codes ac', 'ac.id = li.account_code_id')
                ->join('budget_aip_items aip', 'aip.id = li.aip_item_id', 'left')
                ->where('a.fiscal_year_id', $fyId)
                ->orderBy('a.released_at', 'DESC')
                ->get()
                ->getResultArray()
            : [];

        $lineItems = $fyId > 0 ? (new LbpConsolidationService())->getLbpForm2($fyId, null, false) : [];
        $adjustments = $fyId > 0
            ? $db->table('budget_adjustments')->where('fiscal_year_id', $fyId)->orderBy('created_at', 'DESC')->get()->getResultArray()
            : [];

        $data = $this->baseViewData('Budget Execution & ARO Releases', $fy);
        $data += [
            'allotments'  => $allotments,
            'lineItems'   => $lineItems,
            'adjustments' => $adjustments,
        ];

        return view('budget/execution/index', $data);
    }

    public function releaseAro()
    {
        $fy = $this->resolveFiscalYear();
        try {
            (new ObligationExecutionService())->releaseAllotment(
                (int) $fy['id'],
                (int) $this->request->getPost('line_item_id'),
                (string) $this->request->getPost('aro_no'),
                (string) ($this->request->getPost('release_type') ?: 'COMPREHENSIVE'),
                (float) $this->request->getPost('released_amount'),
                $this->getCurrentUserId()
            );
            return redirect()->to(base_url('budget/execution'))->with('success', 'Allotment Release Order (ARO) issued.');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function storeRealignment()
    {
        $fy = $this->resolveFiscalYear();
        try {
            (new ObligationExecutionService())->executeRealignment(
                (int) $fy['id'],
                (int) $this->request->getPost('source_line_item_id'),
                (int) $this->request->getPost('target_line_item_id'),
                (float) $this->request->getPost('amount'),
                (string) $this->request->getPost('ordinance_or_authority_no'),
                (string) $this->request->getPost('reason'),
                $this->getCurrentUserId()
            );
            return redirect()->to(base_url('budget/execution'))->with('success', 'Realignment recorded.');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
