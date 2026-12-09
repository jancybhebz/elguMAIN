<?php

namespace App\Controllers\Budget;

use App\Libraries\Budget\Exports\BudgetExcelExporter;
use App\Libraries\Budget\Exports\BudgetPdfExporter;
use App\Services\Budget\LbpConsolidationService;

class LbpFormsController extends BaseBudgetController
{
    public function index()
    {
        $fy = $this->resolveFiscalYear();
        $activeForm = strtoupper((string) ($this->request->getGet('form') ?? '1'));
        $fyId = (int) ($fy['id'] ?? 0);
        $consolidation = new LbpConsolidationService();
        $formData = $this->loadFormData($activeForm, $fyId, $consolidation);

        $data = $this->baseViewData('LBP Forms 1-7', $fy);
        $data += [
            'activeForm' => $activeForm,
            'formData'   => $formData,
        ];

        return view('budget/lbp_forms/index', $data);
    }

    public function exportPdf(string $formCode)
    {
        $formCode = strtoupper($formCode);
        $fy = $this->resolveFiscalYear();
        $fyId = (int) ($fy['id'] ?? 0);
        $consolidation = new LbpConsolidationService();
        $formData = $this->loadFormData($formCode, $fyId, $consolidation);
        $formData['fiscal_year'] = $fy;

        $isCertified = in_array($fy['current_stage'] ?? 'Preparation', ['Execution', 'Accountability', 'Closed'], true);
        $orientation = ($formCode === '6') ? 'portrait' : 'landscape';

        $exporter = new BudgetPdfExporter();
        $html = $exporter->buildLbpFormHtml($formCode, $formData, $isCertified);
        $exporter->renderHtmlToPdf($html, "LBP_Form_{$formCode}_FY_" . ($fy['fiscal_year'] ?? '') . '.pdf', 'legal', $orientation, true);
    }

    public function exportExcel()
    {
        $fy = $this->resolveFiscalYear();
        (new BudgetExcelExporter())->exportLbpWorkbook((int) $fy['id'], new LbpConsolidationService());
    }

    private function loadFormData(string $formCode, int $fyId, LbpConsolidationService $svc): array
    {
        if ($fyId <= 0) {
            return ['rows' => []];
        }

        return match ($formCode) {
            '1'  => $svc->getLbpForm1($fyId),
            '2'  => ['rows' => $svc->getLbpForm2($fyId, null, false)],
            '2A' => ['rows' => $svc->getLbpForm2($fyId, null, true)],
            '3', '3A' => ['rows' => $svc->getLbpForm3($fyId)],
            '4'  => ['rows' => $svc->getLbpForm4($fyId)],
            '5'  => ['rows' => $svc->getLbpForm5($fyId)],
            '6'  => ['rows' => $svc->getLbpForm6($fyId)],
            '7'  => $svc->getLbpForm7($fyId),
            default => ['rows' => []],
        };
    }
}
