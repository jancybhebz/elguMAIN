<?php

namespace App\Libraries\Budget\Exports;

use App\Services\Budget\LbpConsolidationService;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class BudgetExcelExporter
{
    private const ACCOUNTING_FORMAT = '#,##0.00;(#,##0.00);"-"';

    public function exportLbpWorkbook(int $fiscalYearId, LbpConsolidationService $consolidation): void
    {
        $spreadsheet = new Spreadsheet();
        $spreadsheet->removeSheetByIndex(0);

        $this->addLbp1Sheet($spreadsheet, $consolidation->getLbpForm1($fiscalYearId));
        $this->addLbp2Sheet($spreadsheet, 'LBP-2', 'Programmed Appropriation (Dept)', $consolidation->getLbpForm2($fiscalYearId, null, false));
        $this->addLbp2ASheet($spreadsheet, $consolidation->getLbpForm2($fiscalYearId, null, true));
        $this->addLbp3Sheet($spreadsheet, $consolidation->getLbpForm3($fiscalYearId));
        $this->addLbp3ASheet($spreadsheet, $consolidation->getLbpForm3($fiscalYearId));
        $this->addLbp4Sheet($spreadsheet, $consolidation->getLbpForm4($fiscalYearId));
        $this->addLbp5Sheet($spreadsheet, $consolidation->getLbpForm5($fiscalYearId));
        $this->addLbp6Sheet($spreadsheet, $consolidation->getLbpForm6($fiscalYearId));
        $this->addLbp7Sheet($spreadsheet, $consolidation->getLbpForm7($fiscalYearId));

        $this->streamSpreadsheet($spreadsheet, "LBP_Forms_FY_{$fiscalYearId}.xlsx");
    }

    public function exportSaaodbWorkbook(int $fiscalYearId, array $rows): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('SAAODB');

        $headers = [
            'AIP Code', 'Object of Expenditure', 'UACS Code',
            'Original Appropriations', 'Supplemental/Realignment', 'Adjusted Appropriations',
            'Released Allotments', 'Unreleased Balance', 'Obligations Incurred',
            'Unobligated Allotment', 'Disbursements', 'Unpaid Obligations (AP)', '% Utilization',
        ];
        $sheet->fromArray($headers, null, 'A1');
        $rowIdx = 2;
        foreach ($rows as $r) {
            $sheet->fromArray([
                $r['aip_reference_code'],
                $r['account_title'],
                $r['uacs_object_code'],
                (float) $r['original_appropriations'],
                (float) $r['supplemental_realignment'],
                "=D{$rowIdx}+E{$rowIdx}",
                (float) $r['released_allotments'],
                "=F{$rowIdx}-G{$rowIdx}",
                (float) $r['obligations_incurred'],
                "=G{$rowIdx}-I{$rowIdx}",
                (float) $r['disbursements'],
                "=I{$rowIdx}-K{$rowIdx}",
                "=IF(F{$rowIdx}>0,I{$rowIdx}/F{$rowIdx},0)",
            ], null, "A{$rowIdx}");
            $rowIdx++;
        }

        if ($rowIdx > 2) {
            $last = $rowIdx - 1;
            $sheet->getStyle("D2:L{$last}")->getNumberFormat()->setFormatCode(self::ACCOUNTING_FORMAT);
            $sheet->getStyle("M2:M{$last}")->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_PERCENTAGE_00);
        }

        $this->configureSheetPrint($sheet, 'A2', 'M');
        $this->streamSpreadsheet($spreadsheet, "SAAODB_FY_{$fiscalYearId}.xlsx");
    }

    private function addLbp1Sheet(Spreadsheet $spreadsheet, array $form1): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('LBP-1');
        $sheet->fromArray(['Particulars', 'Account Code', 'Past Year (Actual)', 'Current Sem 1', 'Current Sem 2', 'Current Total', 'Budget Year (Proposed)'], null, 'A1');

        $r = 2;
        foreach ($form1['receipts'] as $rec) {
            $sheet->fromArray([$rec['particulars'], $rec['uacs'], (float) $rec['past_year'], (float) $rec['sem1'], (float) $rec['sem2'], "=D{$r}+E{$r}", (float) $rec['proposed']], null, "A{$r}");
            $r++;
        }
        $last = max(2, $r - 1);
        $sheet->setCellValue("A{$r}", 'TOTAL RECEIPTS');
        $sheet->setCellValue("G{$r}", "=SUM(G2:G{$last})");
        $sheet->getStyle("C2:G{$r}")->getNumberFormat()->setFormatCode(self::ACCOUNTING_FORMAT);
        $this->configureSheetPrint($sheet, 'A2', 'G');
    }

    private function addLbp2Sheet(Spreadsheet $spreadsheet, string $tabName, string $heading, array $rows): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle($tabName);
        $sheet->fromArray(['Object of Expenditure', 'Account Code', 'Past Year', 'Sem 1', 'Sem 2', 'Current Total', 'Proposed', 'LFC Recommended', 'SB Approved'], null, 'A1');
        $r = 2;
        foreach ($rows as $row) {
            $sheet->fromArray([
                $row['account_title'],
                $row['uacs_object_code'],
                (float) $row['past_year_actual'],
                (float) $row['current_year_sem1_actual'],
                (float) $row['current_year_sem2_estimate'],
                "=D{$r}+E{$r}",
                (float) $row['budget_year_proposed'],
                (float) $row['lfc_recommended'],
                (float) $row['sb_approved'],
            ], null, "A{$r}");
            $r++;
        }
        if ($r > 2) {
            $last = $r - 1;
            $sheet->setCellValue("A{$r}", 'TOTAL');
            foreach (['C', 'D', 'E', 'F', 'G', 'H', 'I'] as $col) {
                $sheet->setCellValue("{$col}{$r}", "=SUM({$col}2:{$col}{$last})");
            }
            $sheet->getStyle("C2:I{$r}")->getNumberFormat()->setFormatCode(self::ACCOUNTING_FORMAT);
        }
        $this->configureSheetPrint($sheet, 'A2', 'I');
    }

    private function addLbp2ASheet(Spreadsheet $spreadsheet, array $rows): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('LBP-2A');
        $sheet->fromArray(['AIP Code', 'PPA Description', 'Account Code', 'Past Year', 'Sem 1', 'Sem 2', 'Current Total', 'Proposed'], null, 'A1');
        $r = 2;
        foreach ($rows as $row) {
            $sheet->fromArray([
                $row['aip_reference_code'] ?? '',
                $row['ppa_description'] ?? $row['account_title'],
                $row['uacs_object_code'],
                (float) $row['past_year_actual'],
                (float) $row['current_year_sem1_actual'],
                (float) $row['current_year_sem2_estimate'],
                "=E{$r}+F{$r}",
                (float) $row['budget_year_proposed'],
            ], null, "A{$r}");
            $r++;
        }
        if ($r > 2) {
            $last = $r - 1;
            $sheet->getStyle("D2:H{$last}")->getNumberFormat()->setFormatCode(self::ACCOUNTING_FORMAT);
        }
        $this->configureSheetPrint($sheet, 'A2', 'H');
    }

    private function addLbp3Sheet(Spreadsheet $spreadsheet, array $rows): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('LBP-3');
        $sheet->fromArray(['Item No.', 'Position Title', 'Incumbent', 'Current SG/Step', 'Current Amount', 'Proposed SG/Step', 'Proposed Amount', 'Increase/(Decrease)'], null, 'A1');
        $r = 2;
        foreach ($rows as $row) {
            $sheet->fromArray([
                $row['item_no_new'] ?: ($row['item_no_old'] ?? ''),
                $row['position_title'],
                $row['incumbent_name'] ?: 'Vacant',
                "SG {$row['current_sg']}-{$row['current_step']}",
                (float) $row['current_annual_salary'],
                "SG {$row['proposed_sg']}-{$row['proposed_step']}",
                (float) $row['proposed_annual_salary'],
                "=G{$r}-E{$r}",
            ], null, "A{$r}");
            $r++;
        }
        if ($r > 2) {
            $last = $r - 1;
            $sheet->getStyle("E2:E{$last}")->getNumberFormat()->setFormatCode(self::ACCOUNTING_FORMAT);
            $sheet->getStyle("G2:H{$last}")->getNumberFormat()->setFormatCode(self::ACCOUNTING_FORMAT);
        }
        $this->configureSheetPrint($sheet, 'A2', 'H');
    }

    private function addLbp3ASheet(Spreadsheet $spreadsheet, array $rows): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('LBP-3A');
        $sheet->fromArray(['Item No.', 'Position Title', 'Incumbent', 'Annual Salary', 'PERA', 'RA', 'TA', 'Clothing', 'Mid-Year', 'Year-End', 'Cash Gift', 'PEI', 'GSIS', 'Pag-IBIG/PHIC/ECC', 'Total PS'], null, 'A1');
        $r = 2;
        foreach ($rows as $row) {
            $other = (float) $row['pagibig_share'] + (float) $row['philhealth_share'] + (float) $row['ecc_share'];
            $sheet->fromArray([
                $row['item_no_new'] ?: ($row['item_no_old'] ?? ''),
                $row['position_title'],
                $row['incumbent_name'] ?: 'Vacant',
                (float) $row['proposed_annual_salary'],
                (float) $row['pera'],
                (float) $row['ra'],
                (float) $row['ta'],
                (float) $row['clothing_allowance'],
                (float) $row['mid_year_bonus'],
                (float) $row['year_end_bonus'],
                (float) $row['cash_gift'],
                (float) $row['pei'],
                (float) $row['gsis_share'],
                $other,
                "=SUM(D{$r}:N{$r})",
            ], null, "A{$r}");
            $r++;
        }
        if ($r > 2) {
            $last = $r - 1;
            $sheet->getStyle("D2:O{$last}")->getNumberFormat()->setFormatCode(self::ACCOUNTING_FORMAT);
        }
        $this->configureSheetPrint($sheet, 'A2', 'O');
    }

    private function addLbp4Sheet(Spreadsheet $spreadsheet, array $rows): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('LBP-4');
        $sheet->fromArray(['AIP Code', 'PPA Description', 'MFO', 'Performance Indicator', 'Target', 'PS', 'MOOE', 'CO', 'FE', 'Total'], null, 'A1');
        $r = 2;
        foreach ($rows as $row) {
            $sheet->fromArray([
                $row['aip_reference_code'] ?? '',
                $row['ppa_description'] ?? '',
                $row['mfo_description'] ?? '',
                $row['performance_indicator'] ?? '',
                $row['budget_year_target'] ?? '',
                (float) ($row['ps_amount'] ?? 0),
                (float) ($row['mooe_amount'] ?? 0),
                (float) ($row['co_amount'] ?? 0),
                (float) ($row['fe_amount'] ?? 0),
                "=SUM(F{$r}:I{$r})",
            ], null, "A{$r}");
            $r++;
        }
        if ($r > 2) {
            $last = $r - 1;
            $sheet->getStyle("F2:J{$last}")->getNumberFormat()->setFormatCode(self::ACCOUNTING_FORMAT);
        }
        $this->configureSheetPrint($sheet, 'A2', 'J');
    }

    private function addLbp5Sheet(Spreadsheet $spreadsheet, array $rows): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('LBP-5');
        $sheet->fromArray(['Creditor', 'Date Contracted', 'Term', 'Principal', 'Purpose', 'Prev Principal', 'Prev Interest', 'Prev Total', 'Due Principal', 'Due Interest', 'Due Total', 'Principal Balance'], null, 'A1');
        $r = 2;
        foreach ($rows as $row) {
            $sheet->fromArray([
                $row['creditor'],
                $row['date_contracted'],
                (int) $row['term_years'],
                (float) $row['principal_amount'],
                $row['purpose'],
                (float) $row['prev_paid_principal'],
                (float) $row['prev_paid_interest'],
                "=F{$r}+G{$r}",
                (float) $row['due_principal'],
                (float) $row['due_interest'],
                "=I{$r}+J{$r}",
                (float) $row['remaining_principal_balance'],
            ], null, "A{$r}");
            $r++;
        }
        if ($r > 2) {
            $last = $r - 1;
            $sheet->getStyle("D2:D{$last}")->getNumberFormat()->setFormatCode(self::ACCOUNTING_FORMAT);
            $sheet->getStyle("F2:L{$last}")->getNumberFormat()->setFormatCode(self::ACCOUNTING_FORMAT);
        }
        $this->configureSheetPrint($sheet, 'A2', 'L');
    }

    private function addLbp6Sheet(Spreadsheet $spreadsheet, array $rows): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('LBP-6');
        $sheet->fromArray(['Description', 'Amounts', 'Remarks / Legal Basis'], null, 'A1');
        $r = 2;
        foreach ($rows as $row) {
            $sheet->fromArray([$row['description'], (float) $row['amount'], $row['remarks']], null, "A{$r}");
            $r++;
        }
        if ($r > 2) {
            $last = $r - 1;
            $sheet->getStyle("B2:B{$last}")->getNumberFormat()->setFormatCode(self::ACCOUNTING_FORMAT);
        }
        $this->configureSheetPrint($sheet, 'A2', 'C');
    }

    private function addLbp7Sheet(Spreadsheet $spreadsheet, array $form7): void
    {
        $sheet = $spreadsheet->createSheet();
        $sheet->setTitle('LBP-7');
        $sheet->fromArray(['Sector / Particulars', 'PS', 'MOOE', 'CO', 'FE', 'Total', '% Share'], null, 'A1');
        $r = 2;
        $sectors = $form7['sectors'] ?? [];
        foreach ($sectors as $code => $s) {
            $sheet->fromArray([
                "{$code} - {$s['label']}",
                (float) $s['PS'],
                (float) $s['MOOE'],
                (float) $s['CO'],
                (float) $s['FE'],
                "=SUM(B{$r}:E{$r})",
                (float) ($s['pct_share'] ?? 0) / 100,
            ], null, "A{$r}");
            $r++;
        }
        if ($r > 2) {
            $last = $r - 1;
            $sheet->getStyle("B2:F{$last}")->getNumberFormat()->setFormatCode(self::ACCOUNTING_FORMAT);
            $sheet->getStyle("G2:G{$last}")->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_PERCENTAGE_00);
        }
        $this->configureSheetPrint($sheet, 'A2', 'G');
    }

    private function configureSheetPrint($sheet, string $freezeCell, string $lastCol): void
    {
        $sheet->freezePane($freezeCell);
        $sheet->getStyle("A1:{$lastCol}1")->getFont()->setBold(true);
        $sheet->getStyle("A1:{$lastCol}1")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        foreach (range('A', $lastCol) as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        $sheet->getPageSetup()->setFitToWidth(1)->setFitToHeight(0);
    }

    private function streamSpreadsheet(Spreadsheet $spreadsheet, string $filename): void
    {
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }
}
