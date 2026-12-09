<?php

namespace App\Services\Budget;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\RichText\RichText;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Parses a multi-office budget proposal workbook and resolves its references.
 * No database writes are performed here; the controller commits a validated preview.
 */
class ProposalExcelImportService
{
    private const MAX_WORKSHEETS = 12;
    private const MAX_ROWS_PER_SHEET = 5000;
    private const MAX_ROWS = 5000;

    /**
     * @return array{rows: list<array<string, mixed>>, errors: list<string>, warnings: list<string>, summary: array<string, mixed>}
     */
    public function parseWorkbook(string $filePath, int $fiscalYearId): array
    {
        @set_time_limit(120);
        $db = db_connect();
        $offices = $db->table('offices')
            ->select('id, office_name, department_code, department_abbreviation')
            ->where('status', 'active')
            ->get()->getResultArray();
        $accounts = $db->table('budget_account_codes')
            ->select('id, uacs_object_code, account_title, expense_class, is_active, is_20df_prohibited')
            ->where('is_active', 1)
            ->get()->getResultArray();
        $aips = $db->table('budget_aip_items')
            ->select('id, department_id, aip_reference_code, ppa_description, expected_output, funding_source, aip_total_amount')
            ->where('fiscal_year_id', $fiscalYearId)
            ->get()->getResultArray();

        $officeLookup = $this->uniqueLookup($offices, ['department_code', 'department_abbreviation'], 'office code');
        $accountLookup = $this->uniqueLookup($accounts, ['uacs_object_code'], 'UACS account code');
        $aipLookup = [];
        $ambiguousAips = [];
        foreach ($aips as $aip) {
            $key = (int) $aip['department_id'] . '|' . $this->normalizeCode((string) $aip['aip_reference_code']);
            if (isset($aipLookup[$key])) {
                $ambiguousAips[$key] = true;
            } else {
                $aipLookup[$key] = $aip;
            }
        }

        if (! in_array(IOFactory::identify($filePath), ['Xlsx', 'Xls'], true)) {
            throw new \InvalidArgumentException('The uploaded file is not a supported Excel workbook.');
        }
        $reader = IOFactory::createReaderForFile($filePath);
        if (method_exists($reader, 'setReadDataOnly')) {
            $reader->setReadDataOnly(true);
        }
        if (method_exists($reader, 'listWorksheetNames') && method_exists($reader, 'setLoadSheetsOnly')) {
            $sheetNames = $reader->listWorksheetNames($filePath);
            if (count($sheetNames) > self::MAX_WORKSHEETS) {
                throw new \InvalidArgumentException('The workbook may contain no more than 12 worksheets.');
            }
            $reader->setLoadSheetsOnly($sheetNames);
        }
        $book = $reader->load($filePath);
        $rows = [];
        $errors = [];
        $warnings = [];
        $seen = [];
        $mfoDetailsByKey = [];
        $totalAmount = 0.0;

        foreach ($book->getWorksheetIterator() as $sheet) {
            $header = $this->findHeader($sheet);
            if ($header === null) {
                if ($sheet->getHighestDataRow() > 1) {
                    $errors[] = sprintf('%s: Could not find headers for Office Code, UACS Account Code, Proposed Amount, AIP Reference Code, MFO Code, MFO Description, Performance Indicator, and Budget Year Target.', $sheet->getTitle());
                }
                continue;
            }

            [$headerRow, $columns] = $header;
            $highestRow = $sheet->getHighestDataRow();
            if ($highestRow - $headerRow > self::MAX_ROWS_PER_SHEET) {
                $errors[] = sprintf('%s: Workbook sheet exceeds the 5,000 row limit.', $sheet->getTitle());
                continue;
            }

            for ($rowNumber = $headerRow + 1; $rowNumber <= $highestRow; $rowNumber++) {
                $officeCode = $this->cellText($sheet, $columns['office_code'], $rowNumber);
                $uacsCode = $this->cellText($sheet, $columns['uacs_code'], $rowNumber);
                $amountRaw = $this->cellValue($sheet, $columns['proposed_amount'], $rowNumber);
                $aipCode = $this->cellText($sheet, $columns['aip_reference_code'], $rowNumber);
                $mfoCode = $this->cellText($sheet, $columns['mfo_code'], $rowNumber);
                $mfoDescription = $this->cellText($sheet, $columns['mfo_description'], $rowNumber);
                $performanceIndicator = $this->cellText($sheet, $columns['performance_indicator'], $rowNumber);
                $budgetYearTarget = $this->cellText($sheet, $columns['budget_year_target'], $rowNumber);

                if ($officeCode === '' && $uacsCode === '' && ($amountRaw === null || $amountRaw === '')) {
                    continue;
                }

                $rowLabel = sprintf('%s row %d', $sheet->getTitle(), $rowNumber);
                $officeKey = $this->normalizeOfficeCode($officeCode);
                $uacsKey = $this->normalizeCode($uacsCode);
                $office = $officeLookup[$officeKey] ?? null;
                $account = $accountLookup[$uacsKey] ?? null;
                if ($office === null) {
                    $errors[] = sprintf('%s: Unknown or ambiguous office code "%s".', $rowLabel, $officeCode);
                    continue;
                }
                if ($account === null) {
                    $errors[] = sprintf('%s: Unknown or ambiguous or inactive UACS account code "%s".', $rowLabel, $uacsCode);
                    continue;
                }
                if ($aipCode === '' || $mfoCode === '') {
                    $errors[] = sprintf('%s: AIP Reference Code and MFO Code are required.', $rowLabel);
                    continue;
                }

                $aipKey = (int) $office['id'] . '|' . $this->normalizeCode($aipCode);
                $aip = isset($ambiguousAips[$aipKey]) ? null : ($aipLookup[$aipKey] ?? null);
                if ($aip === null) {
                    $errors[] = sprintf('%s: AIP Reference Code "%s" was not found for %s in this fiscal year.', $rowLabel, $aipCode, $office['office_name']);
                    continue;
                }
                $amount = $this->parseAmount($amountRaw);
                if ($amount === null || $amount <= 0 || $amount > 9999999999999.99) {
                    $errors[] = sprintf('%s: Proposed Amount must be a positive number with no more than two decimal places.', $rowLabel);
                    continue;
                }

                $mfoKey = (int) $office['id'] . '|' . $this->normalizeCode($aipCode) . '|' . $this->normalizeCode($mfoCode);
                $hasMfoDetails = $mfoDescription !== '' && $performanceIndicator !== '' && $budgetYearTarget !== '';
                if (! $hasMfoDetails) {
                    $errors[] = sprintf('%s: MFO Description, Performance Indicator, and Budget Year Target are required so the importer can create missing MFO targets.', $rowLabel);
                    continue;
                }
                if (mb_strlen($mfoCode) > 50 || mb_strlen($budgetYearTarget) > 150) {
                    $errors[] = sprintf('%s: MFO Code must be 50 characters or fewer and Budget Year Target must be 150 characters or fewer.', $rowLabel);
                    continue;
                }

                $duplicateKey = (int) $office['id'] . '|' . (int) $account['id'];
                $mfoDetails = [$mfoDescription, $performanceIndicator, $budgetYearTarget];
                if (isset($mfoDetailsByKey[$mfoKey]) && $mfoDetailsByKey[$mfoKey] !== $mfoDetails) {
                    $errors[] = sprintf('%s: MFO Code "%s" has conflicting descriptions or targets within the workbook.', $rowLabel, $mfoCode);
                    continue;
                }
                $mfoDetailsByKey[$mfoKey] = $mfoDetails;
                if (isset($seen[$duplicateKey])) {
                    $existingRow = $rows[$seen[$duplicateKey]];
                    if ((int) $existingRow['aip_item_id'] !== (int) $aip['id'] || $existingRow['mfo_key'] !== $mfoKey) {
                        $errors[] = sprintf('%s: Duplicate office/UACS rows must use the same AIP Reference Code and MFO Code.', $rowLabel);
                        continue;
                    }
                    $warnings[] = sprintf('%s: Duplicate office/UACS row; amount will be added to the first row.', $rowLabel);
                    $combinedAmount = round($rows[$seen[$duplicateKey]]['proposed_amount'] + $amount, 2);
                    if ($combinedAmount > 9999999999999.99) {
                        $errors[] = sprintf('%s: Combined duplicate amount exceeds the maximum supported amount.', $rowLabel);
                        continue;
                    }
                    $rows[$seen[$duplicateKey]]['proposed_amount'] = $combinedAmount;
                } else {
                    $seen[$duplicateKey] = count($rows);
                    $rows[] = [
                        'office_id' => (int) $office['id'],
                        'office_code' => $officeCode,
                        'office_name' => $office['office_name'],
                        'uacs_account_code' => $uacsCode,
                        'account_code_id' => (int) $account['id'],
                        'account_title' => $account['account_title'],
                        'expense_class' => $account['expense_class'],
                        'proposed_amount' => $amount,
                        'aip_item_id' => (int) $aip['id'],
                        'aip_reference_code' => (string) $aip['aip_reference_code'],
                        'aip_funding_source' => (string) $aip['funding_source'],
                        'aip_total_amount' => (float) $aip['aip_total_amount'],
                        'mfo_key' => $mfoKey,
                        'mfo_code' => $mfoCode,
                        'mfo_description' => $mfoDescription,
                        'performance_indicator' => $performanceIndicator,
                        'budget_year_target' => $budgetYearTarget,
                        'sheet_name' => $sheet->getTitle(),
                        'excel_row' => $rowNumber,
                    ];
                }
                $totalAmount += $amount;
                if (count($rows) > self::MAX_ROWS) {
                    $errors[] = 'The workbook exceeds the 5,000 distinct office/UACS row limit.';
                    break 2;
                }
            }
        }
        $book->disconnectWorksheets();
        unset($book);

        return [
            'rows' => $rows,
            'errors' => $errors,
            'warnings' => $warnings,
            'summary' => [
                'total_rows' => count($rows),
                'department_count' => count(array_unique(array_column($rows, 'office_id'))),
                'total_amount' => round($totalAmount, 2),
                'sheets' => array_values(array_unique(array_column($rows, 'sheet_name'))),
            ],
        ];
    }

    /**
     * @param list<array<string, mixed>> $records
     * @param list<string> $fields
     * @return array<string, array<string, mixed>|null>
     */
    private function uniqueLookup(array $records, array $fields, string $label): array
    {
        $lookup = [];
        foreach ($records as $record) {
            foreach ($fields as $field) {
                $value = (string) ($record[$field] ?? '');
                $key = $label === 'office code' ? $this->normalizeOfficeCode($value) : $this->normalizeCode($value);
                if ($key === '') {
                    continue;
                }
                if (array_key_exists($key, $lookup) && (int) ($lookup[$key]['id'] ?? 0) !== (int) $record['id']) {
                    $lookup[$key] = null;
                } elseif (! array_key_exists($key, $lookup)) {
                    $lookup[$key] = $record;
                }
            }
        }
        return $lookup;
    }

    /** @return array{0: int, 1: array<string, string>}|null */
    private function findHeader(Worksheet $sheet): ?array
    {
        $aliases = [
            'office_code' => ['office code', 'office codes', 'department code', 'department codes', 'office', 'department'],
            'uacs_code' => ['uacs account code', 'uacs account codes', 'uacs code', 'object of expenditures', 'object of expenditure', 'uacs object code', 'object of expenditures uacs account codes', 'object of expenditures uacs account code'],
            'proposed_amount' => ['proposed amount', 'amount', 'budget year proposed'],
            'aip_reference_code' => ['aip reference code', 'aip code', 'aip reference'],
            'mfo_code' => ['mfo code', 'mfo target code'],
            'mfo_description' => ['mfo description', 'mfo target description'],
            'performance_indicator' => ['performance indicator', 'indicator'],
            'budget_year_target' => ['budget year target', 'by target', 'budget target'],
        ];
        $required = ['office_code', 'uacs_code', 'proposed_amount', 'aip_reference_code', 'mfo_code', 'mfo_description', 'performance_indicator', 'budget_year_target'];

        $lastColumn = min(Coordinate::columnIndexFromString($sheet->getHighestDataColumn()), Coordinate::columnIndexFromString('AZ'));
        for ($row = 1; $row <= min(15, $sheet->getHighestDataRow()); $row++) {
            $columns = [];
            for ($columnIndex = 1; $columnIndex <= $lastColumn; $columnIndex++) {
                $column = Coordinate::stringFromColumnIndex($columnIndex);
                $cell = $this->normalizeHeader($this->cellText($sheet, $column, $row));
                if ($cell === '') {
                    continue;
                }
                foreach ($aliases as $key => $values) {
                    foreach ($values as $alias) {
                        if ($cell === $this->normalizeHeader($alias)) {
                            $columns[$key] = $column;
                            break 2;
                        }
                    }
                }
            }
            if (count(array_intersect($required, array_keys($columns))) === count($required)) {
                return [$row, $columns];
            }
        }
        return null;
    }

    private function cellText(Worksheet $sheet, string $column, int $row): string
    {
        $value = $this->cellValue($sheet, $column, $row);
        if ($value instanceof RichText) {
            $value = $value->getPlainText();
        }
        return trim(preg_replace('/\s+/u', ' ', (string) $value) ?? '');
    }

    private function cellValue(Worksheet $sheet, string $column, int $row): mixed
    {
        $cell = $sheet->getCell($column . $row);
        $value = $cell->getValue();
        if (is_string($value) && str_starts_with($value, '=')) {
            $cached = $cell->getOldCalculatedValue();
            $value = $cached !== null ? $cached : $cell->getCalculatedValue();
        }
        return $value;
    }

    private function normalizeHeader(string $value): string
    {
        return strtolower(trim(preg_replace('/[^a-z0-9]+/i', ' ', $value) ?? ''));
    }

    private function normalizeOfficeCode(string $value): string
    {
        return strtoupper(preg_replace('/\s+/', '', trim($value)) ?? '');
    }

    private function normalizeCode(string $value): string
    {
        return strtoupper(preg_replace('/[^A-Z0-9]/i', '', trim($value)) ?? '');
    }

    private function parseAmount(mixed $value): ?float
    {
        if (is_int($value) || is_float($value)) {
            $amount = (float) $value;
        } else {
            $text = trim((string) $value);
            $text = str_replace([',', '₱', '$', ' '], '', $text);
            if ($text === '' || ! is_numeric($text)) {
                return null;
            }
            $amount = (float) $text;
        }
        if (! is_finite($amount) || round($amount, 2) !== $amount) {
            return null;
        }
        return round($amount, 2);
    }
}
