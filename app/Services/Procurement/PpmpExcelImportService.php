<?php

namespace App\Services\Procurement;

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class PpmpExcelImportService
{
    /**
     * Parses an uploaded .xlsx, .xls, or .csv PPMP workbook and extracts
     * 12-column NGPA line items + header metadata.
     */
    public function parseWorkbook(string $filePath, ?int $sheetIndex = null, array $defaults = []): array
    {
        $spreadsheet = IOFactory::load($filePath);
        $sheetCount  = $spreadsheet->getSheetCount();
        $sheets      = [];
        $bestIndex   = 0;
        $bestScore   = -1;

        for ($i = 0; $i < $sheetCount; $i++) {
            $ws    = $spreadsheet->getSheet($i);
            $title = $ws->getTitle();
            $score = $this->scoreNgpaSheet($ws);
            $sheets[] = [
                'index' => $i,
                'title' => $title,
                'score' => $score,
            ];
            if ($score > $bestScore) {
                $bestScore = $score;
                $bestIndex = $i;
            }
        }

        $selectedIndex = ($sheetIndex !== null && $sheetIndex >= 0 && $sheetIndex < $sheetCount)
            ? $sheetIndex
            : $bestIndex;

        $worksheet = $spreadsheet->getSheet($selectedIndex);
        $rows      = $worksheet->toArray(null, true, true, false);

        $headerRowIdx = $this->detectHeaderRow($rows);
        $metadata     = $this->extractMetadata($rows, $headerRowIdx);

        $fiscalYear = (int) ($metadata['fiscal_year'] ?: ($defaults['fiscal_year'] ?? date('Y')));
        $defStart   = trim((string) ($defaults['start_procurement'] ?? ('01/' . $fiscalYear)));
        $defEnd     = trim((string) ($defaults['end_procurement'] ?? ('03/' . $fiscalYear)));
        $defDeliv   = trim((string) ($defaults['delivery_period'] ?? ('04/' . $fiscalYear)));

        $items      = [];
        $totalBudget = 0.0;
        $startIdx   = $headerRowIdx >= 0 ? ($headerRowIdx + 1) : 0;

        for ($r = $startIdx, $max = count($rows); $r < $max; $r++) {
            $row = $rows[$r];
            if (! is_array($row)) {
                continue;
            }

            $col1 = $this->cleanCell($row[0] ?? '');
            $col2 = $this->cleanCell($row[1] ?? '');
            $col9 = $this->cleanCell($row[8] ?? '');
            $col10Raw = $row[9] ?? '';

            // Stop at summary / signatory footer rows
            $joined = strtoupper(implode(' ', array_slice(array_map([$this, 'cleanCell'], $row), 0, 12)));
            if (str_contains($joined, 'TOTAL BUDGET') || str_contains($joined, 'TOTAL ESTIMATED BUDGET') || str_contains($joined, 'PREPARED BY:')) {
                break;
            }

            // Skip instructional description row ("Refers to the type of procurement...")
            if ($this->isInstructionRow($col1, $col2, $col9)) {
                continue;
            }

            $budget = $this->parseAmount($col10Raw);
            if ($col1 === '' && $budget <= 0) {
                continue;
            }
            if ($col1 === '') {
                continue;
            }

            $startDate = $this->normalizeMonthYear($row[5] ?? '', $defStart);
            $endDate   = $this->normalizeMonthYear($row[6] ?? '', $defEnd);
            $delivDate = $this->normalizeMonthYear($row[7] ?? '', $defDeliv);

            $sourceOfFunds = $this->cleanCell($row[8] ?? '');
            if ($sourceOfFunds === '') {
                $sourceOfFunds = 'General Fund';
            }
            $sourceOfFunds = mb_substr($sourceOfFunds, 0, 150);

            $item = [
                'project_description' => $col1,
                'project_type'        => $this->normalizeProjectType($col2),
                'quantity_size'       => $this->cleanCell($row[2] ?? '') ?: '1 lot',
                'procurement_mode'    => $this->normalizeProcurementMode($this->cleanCell($row[3] ?? '')),
                'pre_proc_conference' => $this->normalizeYesNo($row[4] ?? ''),
                'start_procurement'   => $startDate,
                'end_procurement'     => $endDate,
                'delivery_period'     => $delivDate,
                'source_of_funds'     => $sourceOfFunds,
                'estimated_budget'    => round($budget, 2),
                'supporting_docs'     => mb_substr($this->cleanCell($row[10] ?? ''), 0, 255),
                'remarks'             => $this->cleanCell($row[11] ?? ''),
            ];

            $totalBudget += $item['estimated_budget'];
            $items[]      = $item;
        }

        return [
            'sheets'         => $sheets,
            'selected_sheet' => $selectedIndex,
            'metadata'       => $metadata,
            'items'          => $items,
            'total_budget'   => round($totalBudget, 2),
        ];
    }

    private function scoreNgpaSheet(Worksheet $ws): int
    {
        $rows  = $ws->toArray(null, true, true, false);
        $score = 0;
        $headerIdx = $this->detectHeaderRow($rows);
        if ($headerIdx >= 0) {
            $score += 50;
            // Count non-empty rows after header
            for ($i = $headerIdx + 1, $max = count($rows); $i < $max; $i++) {
                $c0 = $this->cleanCell($rows[$i][0] ?? '');
                $c9 = $this->parseAmount($rows[$i][9] ?? 0);
                if ($c0 !== '' && ! $this->isInstructionRow($c0, $this->cleanCell($rows[$i][1] ?? ''), '') && $c9 > 0) {
                    $score += 5;
                }
            }
        }
        return $score;
    }

    private function detectHeaderRow(array $rows): int
    {
        foreach ($rows as $idx => $row) {
            if (! is_array($row)) {
                continue;
            }
            $c1 = strtolower($this->cleanCell($row[0] ?? ''));
            $c2 = strtolower($this->cleanCell($row[1] ?? ''));
            $c3 = strtolower($this->cleanCell($row[2] ?? ''));

            if (($c2 === 'column 2' && $c3 === 'column 3')
                || (str_contains($c1, 'general description') && str_contains($c2, 'type of the project'))) {
                return (int) $idx;
            }
        }
        return -1;
    }

    private function extractMetadata(array $rows, int $headerRowIdx): array
    {
        $meta = [
            'fiscal_year'      => '',
            'end_user_unit'    => '',
            'prepared_by_name' => '',
            'submitted_by_name'=> '',
        ];

        $limit = $headerRowIdx > 0 ? $headerRowIdx : min(20, count($rows));
        for ($i = 0; $i < $limit; $i++) {
            $line = $this->cleanCell(implode(' ', array_map(static fn ($v) => (string) $v, $rows[$i] ?? [])));
            if (preg_match('/Fiscal\s*Year\s*[:\-]?\s*(\d{4})/i', $line, $m)) {
                $meta['fiscal_year'] = $m[1];
            }
            if (preg_match('/End-User\s*(?:or\s*Implementing)?\s*Unit\s*[:\-]?\s*(.+)$/i', $line, $m)) {
                $meta['end_user_unit'] = trim($m[1]);
            }
        }

        // Look for Prepared by / Submitted by footer
        for ($i = max(0, $headerRowIdx); $i < count($rows); $i++) {
            $row = $rows[$i] ?? [];
            foreach ($row as $colIdx => $cell) {
                $val = strtolower($this->cleanCell($cell));
                if (str_contains($val, 'prepared by')) {
                    for ($k = $i + 1; $k <= min($i + 3, count($rows) - 1); $k++) {
                        $cand = $this->cleanCell($rows[$k][$colIdx] ?? '');
                        if ($cand !== '' && ! str_contains(strtolower($cand), 'signature') && ! str_contains($cand, '___')) {
                            $meta['prepared_by_name'] = $cand;
                            break;
                        }
                    }
                }
                if (str_contains($val, 'submitted by')) {
                    for ($k = $i + 1; $k <= min($i + 3, count($rows) - 1); $k++) {
                        $cand = $this->cleanCell($rows[$k][$colIdx] ?? '');
                        if ($cand !== '' && ! str_contains(strtolower($cand), 'signature') && ! str_contains($cand, '___')) {
                            $meta['submitted_by_name'] = $cand;
                            break;
                        }
                    }
                }
            }
        }

        return $meta;
    }

    private function isInstructionRow(string $col1, string $col2, string $col9): bool
    {
        $lower1 = strtolower($col1);
        $lower9 = strtolower($col9);
        return str_starts_with($lower1, 'refers to the type of procurement')
            || str_starts_with($lower9, 'the fund source for the payment')
            || str_starts_with($lower1, 'column 1');
    }

    private function normalizeProjectType(string $val): string
    {
        $v = strtolower(trim($val));
        if (str_contains($v, 'infra') || str_contains($v, 'work') || str_contains($v, 'civil')) {
            return 'Infrastructure';
        }
        if (str_contains($v, 'consult') || $v === 'services' || $v === 'service') {
            return 'Consulting Services';
        }
        return 'Goods';
    }

    private function normalizeProcurementMode(string $val): string
    {
        $v = strtolower(trim($val));
        if ($v === '') {
            return 'Competitive Bidding';
        }
        if (str_contains($v, 'small value') || str_contains($v, 'smaill value') || str_contains($v, 'svp') || str_contains($v, '53.9')) {
            return 'Small Value Procurement';
        }
        if (str_contains($v, 'competitive bidding') || str_contains($v, 'public bidding')) {
            return 'Competitive Bidding';
        }
        if (str_contains($v, 'direct acquisition')) {
            return 'Direct Acquisition';
        }
        if (str_contains($v, 'direct contracting')) {
            return 'Direct Contracting';
        }
        if (str_contains($v, 'repeat order')) {
            return 'Repeat Order';
        }
        if (str_contains($v, 'agency-to-agency') || str_contains($v, 'agency to agency') || str_contains($v, '53.5')) {
            return 'Negotiated Procurement - Agency-to-Agency';
        }
        if (str_contains($v, 'emergency') || str_contains($v, '53.2')) {
            return 'Negotiated Procurement - Emergency Cases';
        }
        if (str_contains($v, 'two failed') || str_contains($v, '53.1')) {
            return 'Negotiated Procurement - Two Failed Biddings';
        }
        if (str_contains($v, 'limited source')) {
            return 'Limited Source Bidding';
        }
        return mb_substr($val, 0, 100);
    }

    private function normalizeYesNo($val): int
    {
        $v = strtolower(trim((string) $val));
        return in_array($v, ['yes', 'y', '1', 'true'], true) ? 1 : 0;
    }

    private function normalizeMonthYear($val, string $fallback): string
    {
        if (is_numeric($val) && (float) $val > 25569) {
            try {
                return ExcelDate::excelToDateTimeObject((float) $val)->format('m/Y');
            } catch (\Throwable) {
                return $fallback;
            }
        }
        $s = trim((string) $val);
        if (preg_match('/^(0[1-9]|1[0-2])\/(\d{4})$/', $s)) {
            return $s;
        }
        if (preg_match('/^(\d{1,2})\/(\d{1,2})\/(\d{4})$/', $s, $m)) {
            $month = str_pad($m[2], 2, '0', STR_PAD_LEFT);
            if ((int) $month >= 1 && (int) $month <= 12) {
                return $month . '/' . $m[3];
            }
        }
        if (preg_match('/^(\d{4})-(\d{2})/', $s, $m)) {
            return $m[2] . '/' . $m[1];
        }
        return $fallback;
    }

    private function parseAmount($val): float
    {
        if (is_numeric($val)) {
            return (float) $val;
        }
        $clean = str_replace([',', '₱', 'PhP', 'PHP', 'php', ' '], '', (string) $val);
        return is_numeric($clean) ? (float) $clean : 0.0;
    }

    private function cleanCell($val): string
    {
        $s = preg_replace('/\s+/u', ' ', trim((string) $val)) ?? '';
        return $s;
    }
}
