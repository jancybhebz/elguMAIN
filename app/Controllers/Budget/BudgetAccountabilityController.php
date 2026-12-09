<?php

namespace App\Controllers\Budget;

use App\Libraries\Budget\Exports\BudgetExcelExporter;
use App\Libraries\Budget\Exports\BudgetPdfExporter;
use App\Services\Budget\LbpConsolidationService;
use App\Services\Budget\LifecycleWorkflowService;

class BudgetAccountabilityController extends BaseBudgetController
{
    public function index()
    {
        $fy = $this->resolveFiscalYear();
        $fyId = (int) ($fy['id'] ?? 0);
        $saaodb = $fyId > 0 ? (new LbpConsolidationService())->getSaaodb($fyId) : [];

        $data = $this->baseViewData('Budget Accountability & SAAODB', $fy);
        $data += [
            'saaodb' => $saaodb,
        ];

        return view('budget/accountability/index', $data);
    }

    public function closeFiscalYear()
    {
        $fy = $this->resolveFiscalYear();
        try {
            (new LifecycleWorkflowService())->closeFiscalYear((int) $fy['id'], $this->getCurrentUserId());
            return redirect()->to(base_url('budget/accountability'))->with('success', 'Year-End Closing completed and unpaid CAFOAs flagged as Continuing AP.');
        } catch (\Throwable $e) {
            return redirect()->back()->with('error', $e->getMessage());
        }
    }

    public function exportSaaodbPdf()
    {
        $fy = $this->resolveFiscalYear();
        $rows = (new LbpConsolidationService())->getSaaodb((int) $fy['id']);
        $exporter = new BudgetPdfExporter();
        $html = $exporter->buildSaaodbHtml($rows, $fy ?? []);
        $exporter->renderHtmlToPdf($html, 'SAAODB_FY_' . ($fy['fiscal_year'] ?? '') . '.pdf', 'legal', 'landscape', true);
    }

    public function exportSaaodbExcel()
    {
        $fy = $this->resolveFiscalYear();
        $rows = (new LbpConsolidationService())->getSaaodb((int) $fy['id']);
        (new BudgetExcelExporter())->exportSaaodbWorkbook((int) $fy['id'], $rows);
    }
}
