<?php

namespace App\Models\Budget;

use CodeIgniter\Model;
use RuntimeException;

class AipItemModel extends Model
{
    protected $table          = 'budget_aip_items';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'fiscal_year_id',
        'department_id',
        'implementing_office_label',
        'aip_reference_code',
        'sector_code',
        'ppa_description',
        'expected_output',
        'start_date',
        'completion_date',
        'funding_source',
        'funding_source_label',
        'ppa_type',
        'parent_aip_id',
        'aip_ps_ceiling',
        'aip_mooe_ceiling',
        'aip_co_ceiling',
        'aip_total_amount',
        'is_gad_tagged',
        'gad_attributed_amount',
        'is_climate_change_tagged',
        'cc_adaptation_amount',
        'cc_mitigation_amount',
        'cc_typology_code',
        'sb_aip_resolution_no',
    ];

    public function getForFiscalYear(int $fiscalYearId, ?int $departmentId = null): array
    {
        $builder = $this->select('budget_aip_items.*, offices.office_name, offices.department_abbreviation')
            ->join('offices', 'offices.id = budget_aip_items.department_id', 'left')
            ->where('budget_aip_items.fiscal_year_id', $fiscalYearId);

        if ($departmentId !== null && $departmentId > 0) {
            $builder->where('budget_aip_items.department_id', $departmentId);
        }

        return $builder->orderBy('budget_aip_items.aip_reference_code', 'ASC')->findAll();
    }

    /**
     * Transactionally imports parsed AIP rows for a fiscal year.
     *
     * @param list<array<string, mixed>> $rows
     * @return array{inserted: int, updated: int, skipped: int}
     */
    public function upsertImportedItems(int $fiscalYearId, array $rows, string $mode = 'upsert'): array
    {
        $requiredImportColumns = [
            'expected_output',
            'start_date',
            'completion_date',
            'implementing_office_label',
            'funding_source_label',
            'cc_adaptation_amount',
            'cc_mitigation_amount',
        ];
        $availableColumns = array_map('strtolower', $this->db->getFieldNames($this->table));
        $missingColumns = array_values(array_diff($requiredImportColumns, $availableColumns));
        if ($missingColumns !== []) {
            throw new RuntimeException(
                'The AIP import database migration is missing required columns. Run migration 2026-12-09-000006_AddAipImportFieldsToBudgetAipItems.'
            );
        }

        $inserted = 0;
        $updated = 0;
        $skipped = 0;

        $existingRows = $this->where('fiscal_year_id', $fiscalYearId)->findAll();
        $existingByCode = [];
        foreach ($existingRows as $existing) {
            $codeKey = strtoupper(trim((string) ($existing['aip_reference_code'] ?? '')));
            if ($codeKey !== '' && ! isset($existingByCode[$codeKey])) {
                $existingByCode[$codeKey] = (int) $existing['id'];
            }
        }

        $now = date('Y-m-d H:i:s');
        $toInsert = [];
        $db = $this->db;
        $db->transStart();

        foreach ($rows as $row) {
            $code = trim((string) ($row['aip_reference_code'] ?? ''));
            $desc = trim((string) ($row['ppa_description'] ?? ''));
            $deptId = (int) ($row['department_id'] ?? 0);

            if ($code === '' || $desc === '' || $deptId <= 0) {
                $skipped++;
                continue;
            }

            $ps = round((float) ($row['aip_ps_ceiling'] ?? 0), 2);
            $mooe = round((float) ($row['aip_mooe_ceiling'] ?? 0), 2);
            $co = round((float) ($row['aip_co_ceiling'] ?? 0), 2);
            $total = round((float) ($row['aip_total_amount'] ?? ($ps + $mooe + $co)), 2);

            $sector = (string) ($row['sector_code'] ?? '1000');
            if (! in_array($sector, ['1000', '3000', '8000', '9000'], true)) {
                $sector = '1000';
            }

            $fundingSource = (string) ($row['funding_source'] ?? 'GF');
            if (! in_array($fundingSource, ['GF', '20_DF', 'LDRRMF', 'SEF', 'TF'], true)) {
                $fundingSource = 'GF';
            }

            $ppaType = strtoupper((string) ($row['ppa_type'] ?? 'ACTIVITY'));
            if (! in_array($ppaType, ['PROGRAM', 'PROJECT', 'ACTIVITY'], true)) {
                $ppaType = 'ACTIVITY';
            }

            $ccAdapt = round((float) ($row['cc_adaptation_amount'] ?? 0), 2);
            $ccMitig = round((float) ($row['cc_mitigation_amount'] ?? 0), 2);
            $ccCode = trim((string) ($row['cc_typology_code'] ?? ''));
            $isCc = (! empty($row['is_climate_change_tagged']) || $ccAdapt > 0 || $ccMitig > 0 || $ccCode !== '') ? 1 : 0;

            $isGad = ! empty($row['is_gad_tagged']) ? 1 : 0;
            $gadAmount = round((float) ($row['gad_attributed_amount'] ?? ($isGad === 1 ? $total : 0)), 2);

            $payload = [
                'fiscal_year_id'            => $fiscalYearId,
                'department_id'             => $deptId,
                'implementing_office_label' => ($row['implementing_office_label'] ?? null) ?: null,
                'aip_reference_code'        => mb_substr($code, 0, 50),
                'sector_code'               => $sector,
                'ppa_description'           => $desc,
                'expected_output'           => ($row['expected_output'] ?? null) ?: null,
                'start_date'                => ($row['start_date'] ?? null) ?: null,
                'completion_date'           => ($row['completion_date'] ?? null) ?: null,
                'funding_source'            => $fundingSource,
                'funding_source_label'      => ($row['funding_source_label'] ?? null) ?: null,
                'ppa_type'                  => $ppaType,
                'aip_ps_ceiling'            => $ps,
                'aip_mooe_ceiling'          => $mooe,
                'aip_co_ceiling'            => $co,
                'aip_total_amount'          => $total,
                'is_gad_tagged'             => $isGad,
                'gad_attributed_amount'     => $gadAmount,
                'is_climate_change_tagged'  => $isCc,
                'cc_adaptation_amount'      => $ccAdapt,
                'cc_mitigation_amount'      => $ccMitig,
                'cc_typology_code'          => $ccCode !== '' ? mb_substr($ccCode, 0, 50) : null,
                'sb_aip_resolution_no'      => ($row['sb_aip_resolution_no'] ?? null) ?: null,
                'updated_at'                => $now,
            ];

            $codeKey = strtoupper($payload['aip_reference_code']);
            if ($mode !== 'insert_all' && isset($existingByCode[$codeKey])) {
                if ($mode === 'skip') {
                    $skipped++;
                    continue;
                }
                $db->table($this->table)->where('id', $existingByCode[$codeKey])->update($payload);
                $updated++;
                continue;
            }

            $payload['created_at'] = $now;
            $toInsert[] = $payload;
            $existingByCode[$codeKey] = -1; // mark seen within batch
            $inserted++;
        }

        if ($toInsert !== []) {
            foreach (array_chunk($toInsert, 200) as $chunk) {
                $db->table($this->table)->insertBatch($chunk);
            }
        }

        $db->transComplete();

        if (! $db->transStatus()) {
            $error = $db->error();
            log_message('error', 'AIP import batch transaction failed: {message}', [
                'message' => (string) ($error['message'] ?? 'Database transaction failed.'),
            ]);
            throw new RuntimeException('The database did not save this AIP batch. Check the AIP import migration and server logs, then retry.');
        }

        return [
            'inserted' => $inserted,
            'updated'  => $updated,
            'skipped'  => $skipped,
        ];
    }
}
