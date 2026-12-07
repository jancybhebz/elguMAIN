<?php

namespace App\Controllers\Budget;

use App\Models\Budget\LineItemModel;
use App\Services\Budget\LbpConsolidationService;
use App\Services\Budget\LifecycleWorkflowService;

class BudgetAuthorizationController extends BaseBudgetController
{
    public function index()
    {
        $fy = $this->resolveFiscalYear();
        $fyId = (int) ($fy['id'] ?? 0);

        $lineItems = $fyId > 0 ? (new LbpConsolidationService())->getLbpForm2($fyId, null, false) : [];
        $spaItems = $fyId > 0 ? (new LbpConsolidationService())->getLbpForm2($fyId, null, true) : [];

        $data = $this->baseViewData('Budget Authorization (Sangguniang Bayan)', $fy);
        $data += [
            'lineItems' => array_merge($lineItems, $spaItems),
        ];

        return view('budget/authorization/index', $data);
    }

    public function transmitToSb()
    {
        $fy = $this->resolveFiscalYear();
        try {
            (new LifecycleWorkflowService())->transmitToSb((int) $fy['id'], $this->getCurrentUserId());
            return redirect()->to(base_url('budget/authorization'))->with('success', 'Executive Budget transmitted to Sangguniang Bayan.');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function saveSbApproved()
    {
        $sbValues = $this->request->getPost('sb_approved');
        $lineModel = new LineItemModel();
        if (is_array($sbValues)) {
            foreach ($sbValues as $lineId => $val) {
                $lineModel->update((int) $lineId, ['sb_approved' => round((float) $val, 2)]);
            }
        }

        return redirect()->to(base_url('budget/authorization'))->with('success', 'SB Approved figures updated.');
    }

    public function enactOrdinance()
    {
        $fy = $this->resolveFiscalYear();
        try {
            (new LifecycleWorkflowService())->enactOrdinance(
                (int) $fy['id'],
                (string) $this->request->getPost('ordinance_no'),
                (string) $this->request->getPost('ordinance_date'),
                $this->getCurrentUserId()
            );
            return redirect()->to(base_url('budget/authorization'))->with('success', 'Appropriation Ordinance enacted.');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function transmitToSp()
    {
        $fy = $this->resolveFiscalYear();
        try {
            (new LifecycleWorkflowService())->transmitToSp(
                (int) $fy['id'],
                (string) ($this->request->getPost('sp_submitted_date') ?: date('Y-m-d')),
                $this->getCurrentUserId(),
                ! empty($this->request->getPost('is_veto_override'))
            );
            return redirect()->to(base_url('budget/review'))->with('success', 'Appropriation Ordinance transmitted to Sangguniang Panlalawigan.');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
