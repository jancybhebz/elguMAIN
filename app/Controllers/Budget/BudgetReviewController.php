<?php

namespace App\Controllers\Budget;

use App\Services\Budget\LbpConsolidationService;
use App\Services\Budget\LifecycleWorkflowService;

class BudgetReviewController extends BaseBudgetController
{
    public function index()
    {
        $fy = $this->resolveFiscalYear();
        $fyId = (int) ($fy['id'] ?? 0);
        $lineItems = $fyId > 0 ? (new LbpConsolidationService())->getLbpForm2($fyId, null, false) : [];

        $daysElapsed = 0;
        if (! empty($fy['sp_submitted_date'])) {
            $daysElapsed = (int) floor((time() - strtotime($fy['sp_submitted_date'])) / 86400);
        }

        $data = $this->baseViewData('Sangguniang Panlalawigan Review', $fy);
        $data += [
            'lineItems'     => $lineItems,
            'daysElapsed'   => max(0, $daysElapsed),
            'daysRemaining' => max(0, 90 - max(0, $daysElapsed)),
        ];

        return view('budget/review/index', $data);
    }

    public function recordSpAction()
    {
        $fy = $this->resolveFiscalYear();
        $disallowed = (array) ($this->request->getPost('disallowed_ids') ?? []);

        try {
            (new LifecycleWorkflowService())->recordSpAction(
                (int) $fy['id'],
                (string) $this->request->getPost('sp_action_status'),
                array_map('intval', $disallowed),
                $this->getCurrentUserId()
            );
            return redirect()->to(base_url('budget/review'))->with('success', 'SP Review action recorded.');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }
}
