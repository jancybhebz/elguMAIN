<?php

namespace App\Controllers\Procurement;

use App\Controllers\BaseController;
use App\Models\Procurement\ProcurementSettingsModel;
use App\Models\Procurement\PurchaseRequestModel;
use Dompdf\Dompdf;
use Dompdf\Options;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\PageSetup;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class PurchaseRequestExportController extends BaseController
{
    private PurchaseRequestModel $prModel;

    public function __construct()
    {
        $this->prModel = new PurchaseRequestModel();
    }

    public function exportPdf(int $id)
    {
        $pr = $this->prModel->findWithDetails($id);
        if ($pr === null) {
            return $this->response->setStatusCode(404)->setBody('Purchase Request not found.');
        }

        $settings = (new ProcurementSettingsModel())->getAll();
        $lguName  = trim((string) ($settings['lgu_header_name'] ?? ''))
            ?: (string) ($this->data['SystemPreferences']['application_name'] ?? 'Municipal Government of Paete');

        $html = view('procurement/pr/print_pr', [
            'pr'       => $pr,
            'lgu'      => $lguName,
            'settings' => $settings,
        ]);

        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('a4', 'portrait');
        $dompdf->render();

        $filename = preg_replace('/[^A-Za-z0-9\-_]/', '_', (string) $pr['pr_no']) . '.pdf';

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . $filename . '"')
            ->setBody($dompdf->output());
    }

    public function exportExcel(int $id)
    {
        $pr = $this->prModel->findWithDetails($id);
        if ($pr === null) {
            return $this->response->setStatusCode(404)->setBody('Purchase Request not found.');
        }

        $settings = (new ProcurementSettingsModel())->getAll();
        $lguName  = trim((string) ($settings['lgu_header_name'] ?? ''))
            ?: (string) ($this->data['SystemPreferences']['application_name'] ?? 'Municipal Government of Paete');

        $spreadsheet = new Spreadsheet();
        $sheet       = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Purchase Request');

        $sheet->getPageSetup()
            ->setOrientation(PageSetup::ORIENTATION_PORTRAIT)
            ->setPaperSize(PageSetup::PAPERSIZE_A4)
            ->setFitToWidth(1)
            ->setFitToHeight(0);

        $sheet->mergeCells('A1:F1')->setCellValue('A1', 'PURCHASE REQUEST');
        $sheet->mergeCells('A2:F2')->setCellValue('A2', strtoupper($lguName));
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(10);
        $sheet->getStyle('A1:A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

        $sheet->setCellValue('A4', 'Entity Name:')->setCellValue('B4', $lguName);
        $sheet->mergeCells('B4:C4');
        $sheet->setCellValue('D4', 'Fund Cluster:')->setCellValue('E4', (string) ($pr['source_of_funds'] ?? ''));
        $sheet->mergeCells('E4:F4');

        $officeLabel = ($pr['office_code'] ? $pr['office_code'] . ' - ' : '') . ($pr['office_name'] ?? '');
        if (! empty($pr['section'])) {
            $officeLabel .= ' / ' . $pr['section'];
        }

        $sheet->setCellValue('A5', 'Office/Section:')->setCellValue('B5', $officeLabel);
        $sheet->setCellValue('C5', 'PR No.:')->setCellValue('D5', (string) $pr['pr_no']);
        $sheet->setCellValue('E5', 'Date:')->setCellValue('F5', (string) $pr['pr_date']);

        $sheet->setCellValue('A6', 'Responsibility Center Code:')->setCellValue('B6', (string) ($pr['office_code'] ?? ''));
        $sheet->setCellValue('C6', 'SAI No.:')->setCellValue('D6', (string) ($pr['sai_no'] ?? ''));
        $sheet->setCellValue('E6', 'Date:')->setCellValue('F6', (string) ($pr['sai_date'] ?? ''));

        $sheet->getStyle('A4:F6')->applyFromArray([
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);
        $sheet->getStyle('A4:A6')->getFont()->setBold(true);
        $sheet->getStyle('C5:C6')->getFont()->setBold(true);
        $sheet->getStyle('D4')->getFont()->setBold(true);
        $sheet->getStyle('E5:E6')->getFont()->setBold(true);

        $headers = [
            'A' => 'Stock / Property No.',
            'B' => 'Unit',
            'C' => 'Item Description',
            'D' => 'Quantity',
            'E' => 'Unit Cost (PhP)',
            'F' => 'Total Cost (PhP)',
        ];

        foreach ($headers as $col => $label) {
            $sheet->setCellValue($col . '8', $label);
        }

        $sheet->getStyle('A8:F8')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 9],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1F4E78']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);
        $sheet->getRowDimension(8)->setRowHeight(26);

        $widths = ['A' => 16, 'B' => 10, 'C' => 38, 'D' => 12, 'E' => 16, 'F' => 18];
        foreach ($widths as $col => $w) {
            $sheet->getColumnDimension($col)->setWidth($w);
        }

        $startRow = 9;
        $rowNum   = $startRow;
        foreach ($pr['items'] as $item) {
            $sheet->setCellValue('A' . $rowNum, (string) ($item['stock_property_no'] ?? ''));
            $sheet->setCellValue('B' . $rowNum, (string) $item['unit']);
            $sheet->setCellValue('C' . $rowNum, (string) $item['item_description']);
            $sheet->setCellValue('D' . $rowNum, (float) $item['quantity']);
            $sheet->setCellValue('E' . $rowNum, (float) $item['unit_cost']);
            $sheet->setCellValue('F' . $rowNum, (float) $item['total_cost']);

            $sheet->getStyle('D' . $rowNum)->getNumberFormat()->setFormatCode('#,##0.00');
            $sheet->getStyle('E' . $rowNum . ':F' . $rowNum)->getNumberFormat()->setFormatCode('"₱"#,##0.00');
            $sheet->getStyle('A' . $rowNum . ':F' . $rowNum)->applyFromArray([
                'alignment' => ['vertical' => Alignment::VERTICAL_TOP, 'wrapText' => true],
                'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
            ]);
            $sheet->getStyle('A' . $rowNum . ':B' . $rowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet->getStyle('D' . $rowNum . ':F' . $rowNum)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
            $rowNum++;
        }

        $lastDataRow = max($startRow, $rowNum - 1);
        $totalRow    = $rowNum;
        $sheet->mergeCells('A' . $totalRow . ':E' . $totalRow)->setCellValue('A' . $totalRow, 'TOTAL ESTIMATED COST (PhP)');
        $sheet->setCellValue('F' . $totalRow, '=SUM(F' . $startRow . ':F' . $lastDataRow . ')');
        $sheet->getStyle('F' . $totalRow)->getNumberFormat()->setFormatCode('"₱"#,##0.00');
        $sheet->getStyle('A' . $totalRow . ':F' . $totalRow)->applyFromArray([
            'font'    => ['bold' => true],
            'fill'    => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E9ECEF']],
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);
        $sheet->getStyle('A' . $totalRow)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);

        $purposeRow = $totalRow + 1;
        $sheet->setCellValue('A' . $purposeRow, 'Purpose:');
        $sheet->mergeCells('B' . $purposeRow . ':F' . $purposeRow)->setCellValue('B' . $purposeRow, (string) $pr['purpose']);
        $sheet->getStyle('A' . $purposeRow)->getFont()->setBold(true);
        $sheet->getStyle('A' . $purposeRow . ':F' . $purposeRow)->applyFromArray([
            'alignment' => ['vertical' => Alignment::VERTICAL_TOP, 'wrapText' => true],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
        ]);

        $sigRow           = $purposeRow + 2;
        $budgetFallback   = trim((string) ($settings['default_budget_officer_name'] ?? '')) ?: '_________________________';
        $hopeFallback     = trim((string) ($settings['default_hope_name'] ?? '')) ?: '_________________________';

        $sheet->mergeCells('A' . $sigRow . ':B' . $sigRow)->setCellValue('A' . $sigRow, 'Requested by:');
        $sheet->setCellValue('C' . $sigRow, 'Allotment Available (Budget Officer):');
        $sheet->mergeCells('D' . $sigRow . ':E' . $sigRow)->setCellValue('D' . $sigRow, 'Cash Available (Treasurer):');
        $sheet->setCellValue('F' . $sigRow, 'Approved by (HoPE):');
        $sheet->getStyle('A' . $sigRow . ':F' . $sigRow)->getFont()->setBold(true);

        $nameRow = $sigRow + 2;
        $sheet->mergeCells('A' . $nameRow . ':B' . $nameRow)->setCellValue('A' . $nameRow, (string) ($pr['requested_by_name'] ?: '_________________________'));
        $sheet->setCellValue('C' . $nameRow, (string) ($pr['budget_certified_by'] ?: $budgetFallback));
        $sheet->mergeCells('D' . $nameRow . ':E' . $nameRow)->setCellValue('D' . $nameRow, (string) ($pr['cash_verified_by'] ?: '_________________________'));
        $sheet->setCellValue('F' . $nameRow, (string) ($pr['approved_by_name'] ?: $hopeFallback));
        $sheet->getStyle('A' . $nameRow . ':F' . $nameRow)->getFont()->setBold(true);

        $writer = new Xlsx($spreadsheet);
        ob_start();
        $writer->save('php://output');
        $binary = (string) ob_get_clean();

        $filename = preg_replace('/[^A-Za-z0-9\-_]/', '_', (string) $pr['pr_no']) . '.xlsx';

        return $this->response
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setBody($binary);
    }
}
