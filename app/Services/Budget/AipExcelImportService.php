<?php

namespace App\Services\Budget;

use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Reader\IReadFilter;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class AipExcelImportService
{
    private const MAX_WORKSHEET_ROWS = 5000;
    private const MAX_WORKSHEETS = 12;
    private const SHEET_SECTOR_MAP = [
        'GENERAL PUBLIC'   => '1000',
        'SOCIAL'           => '3000',
        'ECONOMIC'         => '8000',
        "OTHER WITH NGA'S" => '9000',
        'OTHER WITH NGAS'  => '9000',
        'OTHER SERVICES'   => '9000',
    ];

    private const IGNORED_SHEETS = [
        'SHEET1',
        'SUMMARY',
    ];

    private const OFFICE_ALIAS_MAP = [
        'MMO'    => 'MO',
        'MO'     => 'MO',
        'LCE'    => 'MO',
        'SBO'    => 'SB',
        'SB'     => 'SB',
        'MADO'   => 'MAO',
        'MAO'    => 'MAGO',
        'MAGO'   => 'MAGO',
        'MCRO'   => 'MCR',
        'MCR'    => 'MCR',
        'MASSO'  => 'MASO',
        'MASO'   => 'MASO',
        'MTOO'   => 'TCAO',
        'TCAO'   => 'TCAO',
        'MSWD'   => 'MSWDO',
        'MSWDO'  => 'MSWDO',
        'MPDC'   => 'MPDO',
        'MPDO'   => 'MPDO',
        'MDRRM'  => 'MDRRMO',
        'MDRRMO' => 'MDRRMO',
        'MYDO'   => 'LYDO',
        'LYDO'   => 'LYDO',
        'ME'     => 'MEO',
        'MEO'    => 'MEO',
        'MTO'    => 'MTO',
        'MACCO'  => 'MACCO',
        'MBO'    => 'MBO',
        'MHO'    => 'MHO',
        'RHU'    => 'MHO',
        'MENRO'  => 'MENRO',
        'BPLO'   => 'BPLO',
        'LEDIPO' => 'LEDIPO',
        'HRMO'   => 'HRMO',
        'GSO'    => 'GSO',
        'MISO'   => 'MISO',
        'PESO'   => 'PESO',
        'MARKET' => 'MARKET',
        'VMO'    => 'VMO',
        'WWS'    => 'WWS',
        'BAC'    => 'BAC',
        'MNAO'   => 'MNAO',
        'MPOC'   => 'MPOC',
        'OSCA'   => 'OSCA',
        'PDAO'   => 'PDAO',
    ];

    /**
     * Parses a multi-sheet AIP Excel workbook into normalized rows ready for preview & import.
     *
     * @param list<array<string, mixed>>|null $offices
     * @return array{
     *     summary: array<string, mixed>,
     *     rows: list<array<string, mixed>>,
     *     warnings: list<string>
     * }
     */
    public function parseWorkbook(
        string $filePath,
        int $fiscalYearId,
        int $fallbackDepartmentId,
        ?array $offices = null
    ): array {
        @set_time_limit(120);
        $offices ??= $this->loadActiveOffices();
        $officeLookup = $this->buildOfficeLookup($offices);

        $reader = IOFactory::createReaderForFile($filePath);
        if (method_exists($reader, 'setReadDataOnly')) {
            // Keep false so PhpSpreadsheet loads <mergeCells>; performance is preserved via
            // setLoadSheetsOnly, IReadFilter (B-O), and cached formula values.
            $reader->setReadDataOnly(false);
        }
        if (method_exists($reader, 'listWorksheetNames') && method_exists($reader, 'setLoadSheetsOnly')) {
            $allNames = $reader->listWorksheetNames($filePath);
            $targetNames = array_values(array_filter(
                $allNames,
                static fn (string $name): bool => ! in_array(strtoupper(trim($name)), self::IGNORED_SHEETS, true)
            ));
            if ($targetNames !== []) {
                if (count($targetNames) > self::MAX_WORKSHEETS) {
                    throw new \InvalidArgumentException('The workbook has too many worksheets. Keep the AIP workbook to 12 sheets or fewer.');
                }
                $reader->setLoadSheetsOnly($targetNames);
            }
        }
        $worksheetInfo = method_exists($reader, 'listWorksheetInfo') ? $reader->listWorksheetInfo($filePath) : [];
        foreach ($worksheetInfo as $info) {
            $name = strtoupper(trim((string) ($info['worksheetName'] ?? '')));
            if (in_array($name, self::IGNORED_SHEETS, true)) {
                continue;
            }
            if ((int) ($info['totalRows'] ?? 0) > self::MAX_WORKSHEET_ROWS) {
                throw new \InvalidArgumentException(sprintf(
                    'Worksheet "%s" exceeds the %s-row import limit. Remove formatted or unused rows and try again.',
                    (string) ($info['worksheetName'] ?? 'Unknown'),
                    number_format(self::MAX_WORKSHEET_ROWS)
                ));
            }
        }
        if (method_exists($reader, 'setReadFilter')) {
            $reader->setReadFilter(new class implements IReadFilter {
                public function readCell(string $columnAddress, int $row, string $worksheetName = ''): bool
                {
                    return $row <= 5000
                        && strlen($columnAddress) === 1
                        && $columnAddress >= 'B'
                        && $columnAddress <= 'O';
                }
            });
        }
        $spreadsheet = $reader->load($filePath);

        $rows = [];
        $warnings = [];
        $sheetsDetected = [];
        $autoCodeSeq = ['1000' => 0, '3000' => 0, '8000' => 0, '9000' => 0];
        $seenCodes = [];

        $autoGeneratedCount = 0;
        $duplicateSuffixedCount = 0;
        $fallbackOfficeCount = 0;
        $mergedCeilingChildren = 0;
        $totalCeiling = 0.0;

        foreach ($spreadsheet->getAllSheets() as $sheet) {
            $sheetTitle = trim($sheet->getTitle());
            $upperTitle = strtoupper($sheetTitle);

            if (in_array($upperTitle, self::IGNORED_SHEETS, true)) {
                continue;
            }

            $defaultSector = self::SHEET_SECTOR_MAP[$upperTitle] ?? null;
            if ($defaultSector === null && str_contains($upperTitle, 'OTHER')) {
                $defaultSector = '9000';
            }

            $highestRow = $sheet->getHighestDataRow();
            if ($highestRow < 2) {
                continue;
            }

            $mergeMap = $this->buildMergeMap($sheet);
            $sheetRowCount = 0;

            for ($r = 1; $r <= $highestRow; $r++) {
                // Skip full-row merged section headers (e.g. B6:O6)
                if ($this->isFullRowSectionMerge($mergeMap, $r)) {
                    continue;
                }

                $rawCode = $this->getMergedTextValue($sheet, $mergeMap, 'B', $r);
                $rawDesc = $this->getMergedTextValue($sheet, $mergeMap, 'C', $r);

                if ($this->isNonPpaRow($rawCode, $rawDesc)) {
                    continue;
                }

                $rawOffice = $this->getMergedTextValue($sheet, $mergeMap, 'D', $r);
                $rawStart  = $this->getMergedDateOrTextValue($sheet, $mergeMap, 'E', $r);
                $rawEnd    = $this->getMergedDateOrTextValue($sheet, $mergeMap, 'F', $r);
                $rawOutput = $this->getMergedTextValue($sheet, $mergeMap, 'G', $r);
                $rawFund   = $this->getMergedTextValue($sheet, $mergeMap, 'H', $r);
                $rawCcCode = $this->getMergedTextValue($sheet, $mergeMap, 'O', $r);

                // Skip rows that have neither code nor description, or only a trailing number
                if ($rawCode === '' && $rawDesc === '') {
                    continue;
                }
                if ($rawDesc === '' && is_numeric(str_replace([',', '*', ' '], '', $rawCode))) {
                    continue;
                }
                // Stop at signatory / footer block at the bottom of the sheet
                if ($this->isSignatoryBlockStart($rawCode, $rawDesc, $rawOffice)) {
                    break;
                }
                if ($this->isFooterOrSignatory($rawCode, $rawDesc, $rawOffice)) {
                    continue;
                }

                $sectorCode = $this->detectSectorCode($rawCode, $defaultSector);
                $rowWarnings = [];

                // Numeric amounts (top row of vertical merge only to avoid double counting)
                [$ps, $psMergedChild, $psWarn]       = $this->readAmountCell($sheet, $mergeMap, 'I', $r);
                [$mooe, $mooeMergedChild, $mooeWarn] = $this->readAmountCell($sheet, $mergeMap, 'J', $r);
                [$co, $coMergedChild, $coWarn]       = $this->readAmountCell($sheet, $mergeMap, 'K', $r);
                [$colTotal, $totMergedChild, $totWarn] = $this->readAmountCell($sheet, $mergeMap, 'L', $r);
                [$ccAdapt, $_, $ccaWarn]             = $this->readAmountCell($sheet, $mergeMap, 'M', $r);
                [$ccMitig, $_, $ccmWarn]             = $this->readAmountCell($sheet, $mergeMap, 'N', $r);

                foreach ([$psWarn, $mooeWarn, $coWarn, $totWarn, $ccaWarn, $ccmWarn] as $w) {
                    if ($w !== null) {
                        $rowWarnings[] = $w;
                    }
                }

                $isMergedCeilingChild = ($psMergedChild || $mooeMergedChild || $coMergedChild || $totMergedChild)
                    && $ps == 0.0 && $mooe == 0.0 && $co == 0.0;
                if ($isMergedCeilingChild) {
                    $mergedCeilingChildren++;
                }

                $computedTotal = round($ps + $mooe + $co, 2);
                if ($computedTotal == 0.0 && $colTotal > 0.0 && ! $isMergedCeilingChild) {
                    $computedTotal = round($colTotal, 2);
                    $mooe = $computedTotal;
                }

                // Missing AIP Reference Code
                $autoGeneratedCode = false;
                $aipCode = $rawCode;
                if ($aipCode === '') {
                    $autoCodeSeq[$sectorCode] = ($autoCodeSeq[$sectorCode] ?? 0) + 1;
                    $aipCode = sprintf('%s-AUTO-%03d', $sectorCode, $autoCodeSeq[$sectorCode]);
                    $autoGeneratedCode = true;
                    $autoGeneratedCount++;
                    $rowWarnings[] = 'Missing AIP code; auto-generated.';
                }

                // Duplicate AIP Reference Code within workbook -> auto-suffix
                $duplicateAutoSuffixed = false;
                $codeKey = strtoupper($aipCode);
                if (isset($seenCodes[$codeKey])) {
                    $seenCodes[$codeKey]++;
                    $aipCode = $aipCode . '-' . $seenCodes[$codeKey];
                    $duplicateAutoSuffixed = true;
                    $duplicateSuffixedCount++;
                    $rowWarnings[] = 'Duplicate AIP code in workbook; auto-suffixed.';
                } else {
                    $seenCodes[$codeKey] = 1;
                }

                // Resolve Department
                [$deptId, $deptName, $usedFallback] = $this->resolveDepartment($rawOffice, $officeLookup, $fallbackDepartmentId);
                if ($usedFallback) {
                    $fallbackOfficeCount++;
                    $rowWarnings[] = $rawOffice !== ''
                        ? sprintf('Office "%s" mapped to fallback department.', $rawOffice)
                        : 'Blank office mapped to fallback department.';
                }

                // Resolve Funding Source + GAD + Climate Change
                [$fundingSource, $isGadTagged] = $this->resolveFundingSource($rawFund);
                $gadAmount = $isGadTagged === 1 ? $computedTotal : 0.0;
                $isCcTagged = ($ccAdapt > 0.0 || $ccMitig > 0.0 || $rawCcCode !== '') ? 1 : 0;

                if ($rowWarnings !== []) {
                    $warnings[] = sprintf('[%s Row %d] %s: %s', $sheetTitle, $r, $aipCode, implode(' ', $rowWarnings));
                }

                $totalCeiling += $computedTotal;
                $sheetRowCount++;

                $rows[] = [
                    'sheet_name'                => $sheetTitle,
                    'excel_row'                 => $r,
                    'fiscal_year_id'            => $fiscalYearId,
                    'department_id'             => $deptId,
                    'department_name'           => $deptName,
                    'implementing_office_label' => $rawOffice,
                    'aip_reference_code'        => $aipCode,
                    'sector_code'               => $sectorCode,
                    'ppa_description'           => $rawDesc !== '' ? $rawDesc : $aipCode,
                    'expected_output'           => $rawOutput,
                    'start_date'                => $rawStart,
                    'completion_date'           => $rawEnd,
                    'funding_source'            => $fundingSource,
                    'funding_source_label'      => $rawFund,
                    'ppa_type'                  => 'ACTIVITY',
                    'aip_ps_ceiling'            => $ps,
                    'aip_mooe_ceiling'          => $mooe,
                    'aip_co_ceiling'            => $co,
                    'aip_total_amount'          => $computedTotal,
                    'is_gad_tagged'             => $isGadTagged,
                    'gad_attributed_amount'     => $gadAmount,
                    'is_climate_change_tagged'  => $isCcTagged,
                    'cc_adaptation_amount'      => $ccAdapt,
                    'cc_mitigation_amount'      => $ccMitig,
                    'cc_typology_code'          => $rawCcCode,
                    'auto_generated_code'       => $autoGeneratedCode,
                    'duplicate_auto_suffixed'   => $duplicateAutoSuffixed,
                    'used_fallback_department'  => $usedFallback,
                    'is_merged_ceiling_child'   => $isMergedCeilingChild,
                    'warnings'                  => $rowWarnings,
                ];
            }

            if ($sheetRowCount > 0) {
                $sheetsDetected[] = $sheetTitle . ' (' . $sheetRowCount . ')';
            }
        }

        return [
            'summary' => [
                'sheets_detected'         => $sheetsDetected,
                'total_rows'              => count($rows),
                'auto_generated_codes'    => $autoGeneratedCount,
                'duplicate_suffixed'      => $duplicateSuffixedCount,
                'fallback_office_rows'    => $fallbackOfficeCount,
                'merged_ceiling_children' => $mergedCeilingChildren,
                'warning_count'           => count($warnings),
                'total_ceiling'           => round($totalCeiling, 2),
            ],
            'rows'     => $rows,
            'warnings' => $warnings,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function loadActiveOffices(): array
    {
        return db_connect()->table('offices')
            ->where('status', 'active')
            ->orderBy('office_name', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * @param list<array<string, mixed>> $offices
     * @return array{by_abbr: array<string, array{id: int, name: string}>, by_id: array<int, string>}
     */
    private function buildOfficeLookup(array $offices): array
    {
        $byAbbr = [];
        $byId = [];
        foreach ($offices as $office) {
            $id = (int) ($office['id'] ?? 0);
            $name = trim((string) ($office['office_name'] ?? ''));
            $abbr = strtoupper(trim((string) ($office['department_abbreviation'] ?? '')));
            if ($id <= 0) {
                continue;
            }
            $byId[$id] = $name;
            if ($abbr !== '') {
                $byAbbr[$abbr] = ['id' => $id, 'name' => $name];
            }
        }

        return ['by_abbr' => $byAbbr, 'by_id' => $byId];
    }

    /**
     * @param array{by_abbr: array<string, array{id: int, name: string}>, by_id: array<int, string>} $lookup
     * @return array{0: int, 1: string, 2: bool}
     */
    public function resolveDepartment(string $rawOffice, array $lookup, int $fallbackDepartmentId): array
    {
        $cleaned = strtoupper(trim($rawOffice));
        if ($cleaned !== '') {
            $tokens = preg_split('/\s*[\/,&]\s*/', $cleaned) ?: [$cleaned];
            foreach ($tokens as $token) {
                $token = trim($token);
                if ($token === '') {
                    continue;
                }
                $canonical = self::OFFICE_ALIAS_MAP[$token] ?? $token;
                if (isset($lookup['by_abbr'][$canonical])) {
                    return [
                        $lookup['by_abbr'][$canonical]['id'],
                        $lookup['by_abbr'][$canonical]['name'],
                        false,
                    ];
                }
            }
        }

        $fallbackName = $lookup['by_id'][$fallbackDepartmentId] ?? 'Fallback Office';
        return [$fallbackDepartmentId, $fallbackName, true];
    }

    /**
     * @return array{0: string, 1: int} [funding_source enum, is_gad_tagged]
     */
    public function resolveFundingSource(string $rawFund): array
    {
        $upper = strtoupper(trim($rawFund));
        $isGad = str_contains($upper, 'GAD') ? 1 : 0;

        if ($upper === '') {
            return ['GF', 0];
        }
        if (str_contains($upper, '20%') || str_contains($upper, '20_DF')) {
            return ['20_DF', $isGad];
        }
        if (str_contains($upper, 'MDRRM') || str_contains($upper, 'LDRRM')) {
            return ['LDRRMF', $isGad];
        }
        if (str_contains($upper, 'SEF')) {
            return ['SEF', $isGad];
        }
        if (str_starts_with($upper, 'GF') || str_starts_with($upper, 'GENERAL FUND') || str_contains($upper, 'MCPC') || str_contains($upper, 'MCFC') || str_contains($upper, 'MYDO') || $isGad === 1) {
            return ['GF', $isGad];
        }
        if (preg_match('/\b(DOH|DSWD|NGA|NGF|DPWH|NHA|DHSUD|DA|NIA|BFAR|PGA)\b/', $upper) === 1) {
            return ['TF', $isGad];
        }

        return ['GF', $isGad];
    }

    /**
     * @return array{0: float, 1: string|null} [sanitized float, optional warning]
     */
    public function sanitizeAmount(mixed $raw): array
    {
        if ($raw === null || $raw === '') {
            return [0.0, null];
        }
        if (is_int($raw) || is_float($raw)) {
            return [round((float) $raw, 2), null];
        }

        $str = trim((string) $raw);
        // Strip asterisk, currency symbols, spaces (including figure spaces)
        $str = preg_replace('/[\s\x{2000}-\x{200F}\*₱$,]/u', '', $str) ?? $str;

        if ($str === '' || $str === '-' || $str === '—' || $str === '--') {
            return [0.0, null];
        }

        $warning = null;
        if (substr_count($str, '.') > 1) {
            // Handle typos like "8,000.000.00" -> "8000000.00"
            $lastDot = strrpos($str, '.');
            $intPart = str_replace('.', '', substr($str, 0, $lastDot));
            $decPart = substr($str, $lastDot + 1);
            $str = $intPart . '.' . $decPart;
            $warning = sprintf('Normalized malformed amount "%s" to %s.', trim((string) $raw), $str);
        }

        if (! is_numeric($str)) {
            return [0.0, sprintf('Non-numeric amount "%s" treated as 0.00.', trim((string) $raw))];
        }

        return [round((float) $str, 2), $warning];
    }

    /**
     * @return array<string, array<int, array{topRow: int, bottomRow: int, leftCol: string, rightCol: string}>>
     */
    private function buildMergeMap(Worksheet $sheet): array
    {
        $map = [];
        foreach ($sheet->getMergeCells() as $range) {
            [$start, $end] = explode(':', $range);
            [$startColStr, $startRow] = Coordinate::coordinateFromString($start);
            [$endColStr, $endRow]     = Coordinate::coordinateFromString($end);

            $startColIdx = Coordinate::columnIndexFromString($startColStr);
            $endColIdx   = Coordinate::columnIndexFromString($endColStr);
            $startRow    = (int) $startRow;
            $endRow      = (int) $endRow;

            for ($c = $startColIdx; $c <= $endColIdx; $c++) {
                $colLetter = Coordinate::stringFromColumnIndex($c);
                for ($r = $startRow; $r <= $endRow; $r++) {
                    $map[$colLetter][$r] = [
                        'topRow'    => $startRow,
                        'bottomRow' => $endRow,
                        'leftCol'   => $startColStr,
                        'rightCol'  => $endColStr,
                    ];
                }
            }
        }

        return $map;
    }

    private function isFullRowSectionMerge(array $mergeMap, int $row): bool
    {
        if (! isset($mergeMap['B'][$row])) {
            return false;
        }
        $meta = $mergeMap['B'][$row];
        return $meta['leftCol'] === 'B'
            && Coordinate::columnIndexFromString($meta['rightCol']) >= Coordinate::columnIndexFromString('O');
    }

    private function getMergedTextValue(Worksheet $sheet, array $mergeMap, string $col, int $row): string
    {
        $targetCol = $mergeMap[$col][$row]['leftCol'] ?? $col;
        $targetRow = $mergeMap[$col][$row]['topRow'] ?? $row;

        $val = $sheet->getCell($targetCol . $targetRow)->getValue();
        if ($val instanceof \PhpOffice\PhpSpreadsheet\RichText\RichText) {
            $val = $val->getPlainText();
        }
        return trim(preg_replace('/\s+/', ' ', (string) $val) ?? '');
    }

    private function getMergedDateOrTextValue(Worksheet $sheet, array $mergeMap, string $col, int $row): string
    {
        $targetCol = $mergeMap[$col][$row]['leftCol'] ?? $col;
        $targetRow = $mergeMap[$col][$row]['topRow'] ?? $row;
        $cell = $sheet->getCell($targetCol . $targetRow);
        $val = $cell->getValue();

        if (is_numeric($val) && ExcelDate::isDateTime($cell)) {
            try {
                return ExcelDate::excelToDateTimeObject((float) $val)->format('F Y');
            } catch (\Throwable) {
                return trim((string) $val);
            }
        }

        return trim((string) $val);
    }

    /**
     * @return array{0: float, 1: bool, 2: string|null} [amount, isMergedChild, warning]
     */
    private function readAmountCell(Worksheet $sheet, array $mergeMap, string $col, int $row): array
    {
        if (isset($mergeMap[$col][$row])) {
            $meta = $mergeMap[$col][$row];
            if ($row > $meta['topRow']) {
                return [0.0, true, null];
            }
            $col = $meta['leftCol'];
            $row = $meta['topRow'];
        }

        $cell = $sheet->getCell($col . $row);
        $raw = $cell->getValue();
        if (is_string($raw) && str_starts_with($raw, '=')) {
            $cached = $cell->getOldCalculatedValue();
            if ($cached !== null && $cached !== '') {
                $raw = $cached;
            } else {
                try {
                    $raw = $cell->getCalculatedValue();
                } catch (\Throwable) {
                    $raw = 0;
                }
            }
        }

        [$amount, $warn] = $this->sanitizeAmount($raw);
        return [$amount, false, $warn];
    }

    private function isNonPpaRow(string $rawCode, string $rawDesc): bool
    {
        $codeUpper = strtoupper($rawCode);
        $descUpper = strtoupper($rawDesc);

        if ($codeUpper === 'AIP REFERENCE CODE' || $descUpper === 'STARTING DATE' || $descUpper === 'PROGRAM / PROJECT / ACTIVITY / DESCRIPTION') {
            return true;
        }
        if (str_starts_with($codeUpper, 'SUB-TOTAL') || str_starts_with($codeUpper, 'SUBTOTAL')) {
            return true;
        }
        if (str_starts_with($codeUpper, 'GRAND TOTAL') || str_starts_with($descUpper, 'GRAND TOTAL') || $codeUpper === 'TOTAL' || $descUpper === 'TOTAL') {
            return true;
        }

        return false;
    }

    private function isSignatoryBlockStart(string $rawCode, string $rawDesc, string $rawOffice): bool
    {
        $combined = strtoupper($rawCode . ' ' . $rawDesc . ' ' . $rawOffice);
        return str_contains($combined, 'PREPARED BY:')
            || str_contains($combined, 'REVIEWED BY:')
            || str_contains($combined, 'ATTESTED BY:');
    }

    private function isFooterOrSignatory(string $rawCode, string $rawDesc, string $rawOffice): bool
    {
        $combined = strtoupper($rawCode . ' ' . $rawDesc . ' ' . $rawOffice);
        return str_contains($combined, 'DATE: ___')
            || str_contains($combined, 'MUNICIPAL BUDGET OFFICER')
            || str_contains($combined, 'MUNICIPAL MAYOR')
            || str_contains($combined, "DEV'T COORDINATOR");
    }

    private function detectSectorCode(string $rawCode, ?string $defaultSector): string
    {
        if (preg_match('/^(1000|3000|8000|9000)\b/', $rawCode, $m) === 1) {
            return $m[1];
        }
        return $defaultSector ?? '1000';
    }
}
