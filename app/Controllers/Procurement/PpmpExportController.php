<?php

namespace App\Controllers\Procurement;

use App\Controllers\BaseController;
use App\Models\Procurement\PpmpModel;
use App\Models\Procurement\ProcurementSettingsModel;
use Dompdf\Dompdf;
use Dompdf\Options;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class PpmpExportController extends BaseController
{
    private PpmpModel $ppmpModel;

    public function __construct()
    {
        $this->ppmpModel = new PpmpModel();
    }

    public function exportExcel(int $id)
    {
        $ppmp = $this->ppmpModel->findWithOffice($id);
        if ($ppmp === null) {
            return $this->response->setStatusCode(404)->setBody('PPMP record not found.');
        }

        $templatePath = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . 'templates' . DIRECTORY_SEPARATOR . 'NGPA_PPMP_Template.xlsx';

        if (is_file($templatePath)) {
            $spreadsheet = IOFactory::load($templatePath);
            $sheet       = $spreadsheet->getActiveSheet();
            $sheet->setCellValue('B3', (string) ($ppmp['office_name'] ?? ''));
            $sheet->setCellValue('B4', 'FY ' . $ppmp['fiscal_year'] . ' (' . strtoupper((string) $ppmp['plan_type']) . ')');
            $sheet->setCellValue('J3', (string) $ppmp['ppmp_no']);
            $sheet->setCellValue('J4', (string) ($ppmp['market_scoping_ref'] ?? ''));
            $startRow = 8;
        } else {
            $spreadsheet = new Spreadsheet();
            $sheet       = $spreadsheet->getActiveSheet();
            $sheet->setTitle('NGPA PPMP');
            $sheet->getPageSetup()
                ->setOrientation(PageSetup::ORIENTATION_LANDSCAPE)
                ->setPaperSize(PageSetup::PAPERSIZE_LEGAL)
                ->setFitToWidth(1)
                ->setFitToHeight(0);

            $settings = (new ProcurementSettingsModel())->getAll();
            $lguName  = trim((string) ($settings['lgu_header_name'] ?? '')) ?: (string) ($this->data['SystemPreferences']['application_name'] ?? 'Municipal Government');

            $sheet->mergeCells('A1:L1')->setCellValue('A1', strtoupper($lguName));
            $sheet->mergeCells('A2:L2')->setCellValue('A2', 'PROJECT PROCUREMENT MANAGEMENT PLAN (PPMP) — FY ' . $ppmp['fiscal_year']);
            $sheet->mergeCells('A3:L3')->setCellValue('A3', 'Compliant with R.A. No. 12009 (NGPA) & GPPB Resolution No. 03-2025');

            $sheet->getStyle('A1:A2')->getFont()->setBold(true)->setSize(12);
            $sheet->getStyle('A3')->getFont()->setItalic(true)->setSize(9);
            $sheet->getStyle('A1:A3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            $sheet->setCellValue('A5', 'End-User / Office:')->setCellValue('B5', (string) ($ppmp['office_name'] ?? ''));
            $sheet->setCellValue('G5', 'PPMP No.:')->setCellValue('H5', (string) $ppmp['ppmp_no']);
            $sheet->setCellValue('A6', 'Plan Type:')->setCellValue('B6', strtoupper((string) $ppmp['plan_type']) . ' (v' . (int) $ppmp['version'] . ')');
            $sheet->setCellValue('G6', 'Market Scoping Ref.:')->setCellValue('H6', (string) ($ppmp['market_scoping_ref'] ?? 'N/A'));
            $sheet->getStyle('A5:A6')->getFont()->setBold(true);
            $sheet->getStyle('G5:G6')->getFont()->setBold(true);

            $headers = [
                'A' => '1. General Description & Objective',
                'B' => '2. Type of Project',
                'C' => '3. Quantity & Size',
                'D' => '4. Recommended Mode of Procurement',
                'E' => '5. Pre-Proc Conf. (Yes/No)',
                'F' => '6. Start of Procurement (MM/YYYY)',
                'G' => '7. End of Procurement (MM/YYYY)',
                'H' => '8. Expected Delivery / Impl. (MM/YYYY)',
                'I' => '9. Source of Funds',
                'J' => '10. Estimated Budget (PhP)',
                'K' => '11. Attached Supporting Documents',
                'L' => '12. Remarks',
            ];

            foreach ($headers as $col => $label) {
                $sheet->setCellValue($col . '8', $label);
            }

            $sheet->getStyle('A8:L8')->applyFromArray([
                'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 9],
                'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F4E78']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
                'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ]);
            $sheet->getRowDimension(8)->setRowHeight(32);

            $widths = ['A' => 32, 'B' => 16, 'C' => 18, 'D' => 24, 'E' => 12, 'F' => 14, 'G' => 14, 'H' => 15, 'I' => 20, 'J' => 18, 'K' => 24, 'L' => 22];
            foreach ($widths as $col => $w) {
                $sheet->getColumnDimension($col)->setWidth($w);
            }

            $startRow = 9;
        }

        $rowNum = $startRow;
        foreach ($ppmp['items'] as $item) {
            $sheet->setCellValue('A' . $rowNum, (string) $item['project_description']);
            $sheet->setCellValue('B' . $rowNum, (string) $item['project_type']);
            $sheet->setCellValue('C' . $rowNum, (string) $item['quantity_size']);
            $sheet->setCellValue('D' . $rowNum, (string) $item['procurement_mode']);
            $sheet->setCellValue('E' . $rowNum, ! empty($item['pre_proc_conference']) ? 'Yes' : 'No');
            $sheet->setCellValue('F' . $rowNum, (string) $item['start_procurement']);
            $sheet->setCellValue('G' . $rowNum, (string) $item['end_procurement']);
            $sheet->setCellValue('H' . $rowNum, (string) $item['delivery_period']);
            $sheet->setCellValue('I' . $rowNum, (string) $item['source_of_funds']);
            $sheet->setCellValue('J' . $rowNum, (float) $item['estimated_budget']);
            $sheet->setCellValue('K' . $rowNum, (string) ($item['supporting_docs'] ?? ''));
            $sheet->setCellValue('L' . $rowNum, (string) ($item['remarks'] ?? ''));

            $sheet->getStyle('J' . $rowNum)->getNumberFormat()->setFormatCode('"₱"#,##0.00');
            $sheet->getStyle('A' . $rowNum . ':L' . $rowNum)->applyFromArray([
                'alignment' => ['vertical' => Alignment::VERTICAL_TOP, 'wrapText' => true],
                'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ]);
            $sheet->getStyle('E' . $rowNum . ':H' . $rowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $rowNum++;
        }

        $lastDataRow = max($startRow, $rowNum - 1);
        $totalRow    = $rowNum;
        $sheet->mergeCells('A' . $totalRow . ':I' . $totalRow)->setCellValue('A' . $totalRow, 'TOTAL ESTIMATED BUDGET (PhP)');
        $sheet->setCellValue('J' . $totalRow, '=SUM(J' . $startRow . ':J' . $lastDataRow . ')');
        $sheet->getStyle('J' . $totalRow)->getNumberFormat()->setFormatCode('"₱"#,##0.00');
        $sheet->getStyle('A' . $totalRow . ':L' . $totalRow)->applyFromArray([
            'font'    => ['bold' => true],
            'fill'    => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E9ECEF']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);
        $sheet->getStyle('A' . $totalRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        // Signatory Block
        $sigRow = $totalRow + 3;
        $sheet->setCellValue('A' . $sigRow, 'Prepared by (End-User):');
        $sheet->setCellValue('D' . $sigRow, 'Submitted by (Department Head):');
        $sheet->setCellValue('G' . $sigRow, 'Verified by (Budget Officer):');
        $sheet->setCellValue('J' . $sigRow, 'Approved by (HoPE):');

        $settings = (new ProcurementSettingsModel())->getAll();
        $verifiedFallback = trim((string) ($settings['default_budget_officer_name'] ?? '')) ?: '_________________________';
        $hopeFallback     = trim((string) ($settings['default_hope_name'] ?? '')) ?: '_________________________';

        $sheet->setCellValue('A' . ($sigRow + 2), (string) ($ppmp['prepared_by_name'] ?: '_________________________'));
        $sheet->setCellValue('D' . ($sigRow + 2), (string) ($ppmp['submitted_by_name'] ?: ($ppmp['department_head_name'] ?: '_________________________')));
        $sheet->setCellValue('G' . ($sigRow + 2), (string) ($ppmp['verified_by_name'] ?: $verifiedFallback));
        $sheet->setCellValue('J' . ($sigRow + 2), (string) ($ppmp['approved_by_name'] ?: $hopeFallback));
        $sheet->getStyle('A' . ($sigRow + 2) . ':L' . ($sigRow + 2))->getFont()->setBold(true);

        $writer   = new Xlsx($spreadsheet);
        $filename = preg_replace('/[^A-Za-z0-9\-_]/', '_', (string) $ppmp['ppmp_no']) . '.xlsx';

        ob_start();
        $writer->save('php://output');
        $binary = (string) ob_get_clean();

        return $this->response
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setBody($binary);
    }

    public function exportPdf(int $id)
    {
        $ppmp = $this->ppmpModel->findWithOffice($id);
        if ($ppmp === null) {
            return $this->response->setStatusCode(404)->setBody('PPMP record not found.');
        }

        $settings = (new ProcurementSettingsModel())->getAll();
        $lguName  = trim((string) ($settings['lgu_header_name'] ?? '')) ?: (string) ($this->data['SystemPreferences']['application_name'] ?? 'Municipal Government of Paete');

        $html = view('procurement/ppmp/print_ngpa', [
            'ppmp'     => $ppmp,
            'lgu'      => $lguName,
            'settings' => $settings,
        ]);

        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $paperSize   = in_array($settings['pdf_paper_size'] ?? 'legal', ['legal', 'a4', 'letter'], true) ? $settings['pdf_paper_size'] : 'legal';
        $orientation = in_array($settings['pdf_orientation'] ?? 'landscape', ['landscape', 'portrait'], true) ? $settings['pdf_orientation'] : 'landscape';

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper($paperSize, $orientation);
        $dompdf->render();

        $filename = preg_replace('/[^A-Za-z0-9\-_]/', '_', (string) $ppmp['ppmp_no']) . '.pdf';

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . $filename . '"')
            ->setBody($dompdf->output());
    }
}
