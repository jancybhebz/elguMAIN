<?php

namespace App\Commands;

use App\Services\Waterworks\WaterworksService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use DOMDocument;
use DOMElement;
use DOMXPath;
use InvalidArgumentException;
use RuntimeException;
use Throwable;
use ZipArchive;

/** Preview or import Waterworks consumer accounts from the August 2024 workbook. */
class WaterworksWorkbookImport extends BaseCommand
{
    protected $group = 'Waterworks';
    protected $name = 'waterworks:import-workbook';
    protected $description = 'Preview or import Waterworks consumer accounts from a barangay-area XLSX workbook.';
    protected $usage = 'waterworks:import-workbook <workbook.xlsx> [--apply]';

    private const MAIN_NS = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';
    private const REL_NS = 'http://schemas.openxmlformats.org/officeDocument/2006/relationships';
    private const PKG_REL_NS = 'http://schemas.openxmlformats.org/package/2006/relationships';
    private const TARGET_FIELDS = ['first_name', 'last_name', 'civil_status', 'purok', 'barangay', 'barangay_id', 'area_id', 'contact_number', 'connection_type', 'connection_status', 'purchase_option', 'organization_name', 'meter_number'];

    public function run(array $params)
    {
        $path = trim((string) ($params[0] ?? ''));
        $apply = in_array('--apply', $_SERVER['argv'] ?? [], true);
        if ($path === '' || ! is_file($path) || strtolower(pathinfo($path, PATHINFO_EXTENSION)) !== 'xlsx') {
            CLI::error('Provide an existing XLSX workbook path.');
            CLI::write('Preview: php spark waterworks:import-workbook "C:\\path\\Agosto 2024.xlsx"');
            CLI::write('Apply:   php spark waterworks:import-workbook "C:\\path\\Agosto 2024.xlsx" --apply');
            return EXIT_ERROR;
        }

        try {
            $sheets = $this->readWorkbook($path);
            $hash = hash_file('sha256', $path);
            $preview = $this->prepareRows($sheets);
            $this->showPreview($preview, $hash, $apply);
            if (! $apply) {
                CLI::write('Preview only; no database rows were changed.', 'green');
                return EXIT_SUCCESS;
            }
            if ($preview['errors'] !== []) {
                throw new RuntimeException('Import stopped because the preview contains blocking errors.');
            }
            return $this->applyRows($preview, $hash);
        } catch (Throwable $exception) {
            CLI::error('Waterworks workbook import stopped: ' . $exception->getMessage());
            return EXIT_ERROR;
        }
    }

    /** @return array<int, array{title:string, rows:array}> */
    private function readWorkbook(string $path): array
    {
        if (! class_exists(ZipArchive::class)) throw new RuntimeException('XLSX support requires the PHP zip extension.');
        $zip = new ZipArchive();
        if ($zip->open($path) !== true) throw new InvalidArgumentException('The XLSX workbook could not be opened.');
        try {
            $workbook = $this->xml($zip->getFromName('xl/workbook.xml'), 'The workbook metadata is missing or invalid.');
            $relationships = $this->xml($zip->getFromName('xl/_rels/workbook.xml.rels'), 'The workbook relationships are missing or invalid.');
            $relXPath = new DOMXPath($relationships);
            $relXPath->registerNamespace('p', self::PKG_REL_NS);
            $targets = [];
            foreach ($relXPath->query('//p:Relationship') ?: [] as $rel) {
                if ($rel instanceof DOMElement) $targets[$rel->getAttribute('Id')] = $rel->getAttribute('Target');
            }

            $strings = [];
            $shared = $zip->getFromName('xl/sharedStrings.xml');
            if ($shared !== false) {
                $sharedXml = $this->xml($shared, 'The shared strings are invalid.');
                $sharedXPath = new DOMXPath($sharedXml);
                $sharedXPath->registerNamespace('x', self::MAIN_NS);
                foreach ($sharedXPath->query('/x:sst/x:si') ?: [] as $item) {
                    $parts = [];
                    foreach ($sharedXPath->query('.//x:t', $item) ?: [] as $text) $parts[] = $text->textContent;
                    $strings[] = implode('', $parts);
                }
            }

            $xpath = new DOMXPath($workbook);
            $xpath->registerNamespace('x', self::MAIN_NS);
            $xpath->registerNamespace('r', self::REL_NS);
            $result = [];
            foreach ($xpath->query('/x:workbook/x:sheets/x:sheet') ?: [] as $sheet) {
                if (! $sheet instanceof DOMElement) continue;
                $title = trim($sheet->getAttribute('name'));
                if (preg_match('/^(.+?)\s+([1-9][0-9]*)$/u', $title, $match) !== 1) continue;
                $relationshipId = $sheet->getAttributeNS(self::REL_NS, 'id');
                $target = $targets[$relationshipId] ?? '';
                if ($target === '' || str_contains($target, '..')) throw new InvalidArgumentException('A numbered worksheet has an invalid workbook relationship.');
                $entry = str_starts_with($target, '/') ? substr($target, 1) : 'xl/' . ltrim($target, '/');
                $sheetXml = $this->xml($zip->getFromName($entry), 'Worksheet ' . $title . ' is missing or invalid.');
                $result[] = ['title' => $title, 'barangay' => trim($match[1]), 'area' => $match[2], 'rows' => $this->readSheetRows($sheetXml, $strings)];
            }
            if (count($result) !== 26) throw new InvalidArgumentException('Expected exactly 26 numbered barangay-area worksheets; found ' . count($result) . '.');
            return $result;
        } finally {
            $zip->close();
        }
    }

    private function xml(string|false $contents, string $error): DOMDocument
    {
        if ($contents === false) throw new InvalidArgumentException($error);
        $document = new DOMDocument();
        if (! $document->loadXML($contents, LIBXML_NONET | LIBXML_NOBLANKS)) throw new InvalidArgumentException($error);
        return $document;
    }

    /** @return array<int, array{row:int, cells:array<int,string>}> */
    private function readSheetRows(DOMDocument $document, array $strings): array
    {
        $xpath = new DOMXPath($document);
        $xpath->registerNamespace('x', self::MAIN_NS);
        $rows = [];
        foreach ($xpath->query('/x:worksheet/x:sheetData/x:row') ?: [] as $row) {
            if (! $row instanceof DOMElement) continue;
            $cells = [];
            foreach ($xpath->query('./x:c', $row) ?: [] as $cell) {
                if (! $cell instanceof DOMElement || preg_match('/^([A-Z]+)/', $cell->getAttribute('r'), $match) !== 1) continue;
                $column = $this->columnIndex($match[1]);
                if ($cell->getAttribute('t') === 'inlineStr') {
                    $parts = [];
                    foreach ($xpath->query('.//x:is/x:t', $cell) ?: [] as $text) $parts[] = $text->textContent;
                    $cells[$column] = implode('', $parts);
                    continue;
                }
                $valueNode = $xpath->query('./x:v', $cell)->item(0);
                $value = $valueNode?->textContent ?? '';
                if ($cell->getAttribute('t') === 's') $value = $strings[(int) $value] ?? '';
                $cells[$column] = $value;
            }
            $rows[] = ['row' => (int) $row->getAttribute('r'), 'cells' => $cells];
        }
        return $rows;
    }

    private function prepareRows(array $sheets): array
    {
        $db = db_connect();
        $barangays = $db->table('cims_barangays')->where('active', 1)->get()->getResultArray();
        $byName = [];
        foreach ($barangays as $barangay) $byName[$this->normalize((string) $barangay['name'])] = $barangay;
        $rows = [];
        $areasToCreate = [];
        $nameReview = [];
        $errors = [];
        $sheetSummaries = [];
        $rowCount = 0;

        foreach ($sheets as $sheet) {
            $barangay = $byName[$this->normalize($sheet['barangay'])] ?? null;
            if ($barangay === null) {
                $errors[] = 'No active System Preferences barangay matches sheet ' . $sheet['title'] . '.';
                $sheetSummaries[] = ['sheet' => $sheet['title'], 'rows' => 0, 'status' => 'barangay missing'];
                continue;
            }
            $area = $db->table('waterworks_areas')->where(['barangay_id' => $barangay['id'], 'name' => $sheet['area']])->get()->getRowArray();
            $areaId = $area === null ? null : (int) $area['id'];
            if ($area === null) $areasToCreate[] = ['barangay_id' => (int) $barangay['id'], 'barangay' => $barangay['name'], 'name' => $sheet['area']];

            $header = null;
            $sheetCount = 0;
            foreach ($sheet['rows'] as $sheetRow) {
                if ($header === null) {
                    $header = $sheetRow['cells'];
                    if ($this->headerToken($this->cell($header, 0)) !== 'no' || $this->headerToken($this->cell($header, 1)) !== 'name') {
                        $errors[] = 'Sheet ' . $sheet['title'] . ' does not have the expected NO and NAME header row (found "' . $this->cell($header, 0) . '" and "' . $this->cell($header, 1) . '").';
                        break;
                    }
                    continue;
                }
                $cells = $sheetRow['cells'];
                $number = trim($this->cell($cells, 0));
                $surnameOrName = trim($this->cell($cells, 1));
                if ($number === '' && $surnameOrName === '') continue;
                if ($number === '' || $surnameOrName === '') {
                    $errors[] = 'Sheet ' . $sheet['title'] . ' row ' . $sheetRow['row'] . ' has a number or name missing.';
                    continue;
                }
                $splitName = trim($this->cell($header, 2)) === '';
                if ($splitName) {
                    $lastName = $surnameOrName;
                    $firstName = trim($this->cell($cells, 2));
                    $address = trim($this->cell($cells, 3));
                    $originalName = trim($surnameOrName . ' ' . $firstName);
                    if ($firstName === '') {
                        $lastName = 'NAME REVIEW';
                        $firstName = $surnameOrName;
                        $review = true;
                    } else {
                        $review = false;
                    }
                } else {
                    $combinedName = $surnameOrName;
                    $address = trim($this->cell($cells, 2));
                    if (str_contains($combinedName, ',')) {
                        [$lastName, $firstName] = array_map('trim', explode(',', $combinedName, 2));
                        $review = $lastName === '' || $firstName === '';
                        if ($review) {
                            $lastName = 'NAME REVIEW';
                            $firstName = $combinedName;
                        }
                    } else {
                        $lastName = 'NAME REVIEW';
                        $firstName = $combinedName;
                        $review = true;
                    }
                    $originalName = $combinedName;
                }
                if ($lastName === '' || $firstName === '') {
                    $errors[] = 'Sheet ' . $sheet['title'] . ' row ' . $sheetRow['row'] . ' has an incomplete consumer name.';
                    continue;
                }
                if (mb_strlen($lastName) > 255 || mb_strlen($firstName) > 255 || mb_strlen($address) > 255) {
                    $errors[] = 'Sheet ' . $sheet['title'] . ' row ' . $sheetRow['row'] . ' exceeds the Waterworks consumer field length.';
                    continue;
                }
                $account = 'WW-AGO2024-' . $this->slug($sheet['barangay']) . '-' . $sheet['area'] . '-R' . $sheetRow['row'];
                $record = [
                    'account_number' => $account,
                    'first_name' => $firstName,
                    'middle_name' => null,
                    'last_name' => $lastName,
                    'civil_status' => 'Unknown',
                    'purok' => $address ?: $sheet['area'],
                    'barangay' => $barangay['name'],
                    'barangay_id' => (int) $barangay['id'],
                    'area_id' => $areaId,
                    'contact_number' => 'N/A',
                    'connection_type' => 'Residential',
                    'connection_status' => 'active',
                    'purchase_option' => 'Unknown',
                    'organization_name' => null,
                    'meter_number' => null,
                    'source_name' => $originalName,
                    'name_review' => $review,
                    'source_sheet' => $sheet['title'],
                    'source_row' => $sheetRow['row'],
                ];
                if ($review) $nameReview[] = ['account_number' => $account, 'sheet' => $sheet['title'], 'row' => $sheetRow['row'], 'source_name' => $originalName];
                $rows[] = $record;
                $rowCount++;
                $sheetCount++;
            }
            $sheetSummaries[] = ['sheet' => $sheet['title'], 'rows' => $sheetCount, 'status' => 'ready'];
        }

        $existing = [];
        $currentAccounts = [];
        $knownGenerated = $db->table('waterworks_customers')->like('account_number', 'WW-AGO2024-', 'after')->get()->getResultArray();
        foreach ($knownGenerated as $current) $currentAccounts[$current['account_number']] = $current;
        foreach ($rows as $index => $record) {
            $current = $currentAccounts[$record['account_number']] ?? null;
            if ($current === null) continue;
            $same = true;
            foreach (['first_name', 'last_name', 'civil_status', 'purok', 'barangay_id', 'contact_number', 'connection_type', 'connection_status', 'purchase_option'] as $field) {
                if ((string) ($current[$field] ?? '') !== (string) ($record[$field] ?? '')) { $same = false; break; }
            }
            if ($same && $record['area_id'] !== null && (int) ($current['area_id'] ?? 0) !== $record['area_id']) $same = false;
            if ($same) $existing[] = $record['account_number'];
            else $errors[] = 'Generated account number ' . $record['account_number'] . ' already exists with different data.';
            unset($rows[$index]);
        }
        $rows = array_values($rows);
        $createdKeys = [];
        foreach ($areasToCreate as $area) $createdKeys[$area['barangay_id'] . ':' . $area['name']] = $area;
        $areasToCreate = array_values($createdKeys);

        return ['rows' => $rows, 'existing' => $existing, 'areas_to_create' => $areasToCreate, 'name_review' => $nameReview, 'errors' => array_values(array_unique($errors)), 'sheets' => $sheetSummaries, 'row_count' => $rowCount];
    }

    private function showPreview(array $preview, string $hash, bool $apply): void
    {
        CLI::write('Waterworks XLSX import ' . ($apply ? 'apply' : 'preview'), 'yellow');
        CLI::write('Source SHA-256: ' . $hash);
        CLI::write('Numbered sheets: ' . count($preview['sheets']));
        CLI::write('Consumer rows: ' . $preview['row_count']);
        CLI::write('New accounts: ' . count($preview['rows']) . '; already imported: ' . count($preview['existing']));
        CLI::write('Areas to create: ' . count($preview['areas_to_create']));
        foreach ($preview['areas_to_create'] as $area) CLI::write('  ' . $area['barangay'] . ' / ' . $area['name']);
        CLI::write('Names needing review: ' . count($preview['name_review']));
        foreach ($preview['name_review'] as $name) CLI::write('  ' . $name['account_number'] . ' | ' . $name['source_name']);
        foreach ($preview['errors'] as $error) CLI::error('BLOCKED: ' . $error);
        foreach ($preview['sheets'] as $sheet) CLI::write(sprintf('%-24s %4d rows | %s', $sheet['sheet'], $sheet['rows'], $sheet['status']));
        CLI::write('Account defaults: civil status Unknown; contact N/A; Residential; purchase option Unknown; Active. Meter number and August billing are excluded.');
    }

    private function applyRows(array $preview, string $hash): int
    {
        $db = db_connect();
        $db->transBegin();
        $inserted = 0;
        $areasCreated = [];
        try {
            foreach ($preview['areas_to_create'] as $area) {
                $existing = $db->table('waterworks_areas')->where(['barangay_id' => $area['barangay_id'], 'name' => $area['name']])->get()->getRowArray();
                if ($existing === null) {
                    $db->table('waterworks_areas')->insert(['barangay_id' => $area['barangay_id'], 'name' => $area['name'], 'created_at' => gmdate('Y-m-d H:i:s')]);
                    $area['id'] = (int) $db->insertID();
                    $areasCreated[] = $area;
                } else {
                    $area['id'] = (int) $existing['id'];
                }
                foreach ($preview['rows'] as &$record) {
                    if ((int) $record['barangay_id'] === (int) $area['barangay_id'] && str_ends_with($record['source_sheet'], ' ' . $area['name'])) $record['area_id'] = (int) $area['id'];
                }
                unset($record);
            }
            foreach ($preview['rows'] as $record) {
                unset($record['source_name'], $record['name_review'], $record['source_sheet'], $record['source_row']);
                $record['created_at'] = gmdate('Y-m-d H:i:s');
                if ($db->table('waterworks_customers')->where('account_number', $record['account_number'])->countAllResults() > 0) {
                    throw new RuntimeException('Account number ' . $record['account_number'] . ' appeared after preview; the batch was rolled back.');
                }
                $db->table('waterworks_customers')->insert($record);
                $inserted++;
            }
            if (! $db->transStatus()) throw new RuntimeException('A database error occurred while inserting Waterworks consumer accounts.');
            $summary = [
                'source' => 'Agosto 2024 XLSX', 'source_hash' => $hash,
                'numbered_sheets' => count($preview['sheets']), 'consumer_rows' => $preview['row_count'],
                'inserted' => $inserted, 'already_imported' => count($preview['existing']),
                'areas_created' => array_map(static fn ($area) => ['barangay' => $area['barangay'], 'area' => $area['name']], $areasCreated),
                'names_needing_review' => $preview['name_review'],
                'billing_rows_imported' => 0,
            ];
            (new WaterworksService($db))->recordImport($hash, $summary, null);
            if (! $db->transStatus()) throw new RuntimeException('Could not record the Waterworks import run.');
            $db->transCommit();
            CLI::write('Import committed: ' . $inserted . ' consumer accounts; ' . count($areasCreated) . ' areas created; ' . count($preview['existing']) . ' accounts already present.', 'green');
            CLI::write('Name review rows: ' . count($preview['name_review']) . '.');
            return EXIT_SUCCESS;
        } catch (Throwable $exception) {
            $db->transRollback();
            throw $exception;
        }
    }

    private function cell(array $cells, int $column): string { return trim((string) ($cells[$column] ?? '')); }
    private function headerToken(string $value): string { return strtolower((string) preg_replace('/[^a-z0-9]+/i', '', trim($value))); }
    private function columnIndex(string $letters): int { $number = 0; foreach (str_split($letters) as $letter) $number = $number * 26 + ord($letter) - 64; return $number - 1; }
    private function normalize(string $value): string { return mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $value))); }
    private function slug(string $value): string { return strtoupper(trim((string) preg_replace('/[^A-Z0-9]+/i', '-', $value), '-')); }
}
