<?php

namespace App\Models\Procurement;

use CodeIgniter\Model;
use RuntimeException;

class PpmpModel extends Model
{
    protected $table            = 'ppmps';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;

    protected $allowedFields = [
        'ppmp_no',
        'fiscal_year',
        'plan_type',
        'version',
        'parent_ppmp_id',
        'office_id',
        'market_scoping_ref',
        'market_scoping_file',
        'status',
        'prepared_by_name',
        'prepared_date',
        'submitted_by_name',
        'submitted_date',
        'verified_by_name',
        'verified_date',
        'approved_by_name',
        'approved_date',
        'remarks',
        'created_by',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $validationRules = [
        'fiscal_year'        => 'required|integer|greater_than_equal_to[2024]|less_than_equal_to[2100]',
        'plan_type'          => 'required|in_list[indicative,final]',
        'office_id'          => 'required|is_natural_no_zero',
        'market_scoping_ref' => 'permit_empty|max_length[150]',
        'status'             => 'permit_empty|in_list[draft,submitted,budget_verified,approved,consolidated]',
        'prepared_by_name'   => 'permit_empty|max_length[150]',
    ];

    /**
     * Generates a unique PPMP number: e.g. PPMP-2026-MTO-001 or PPMP-2026-MTO-001-v2.
     */
    public function generatePpmpNo(int $fiscalYear, int $officeId, int $version = 1, ?string $basePpmpNo = null): string
    {
        if ($version > 1 && $basePpmpNo !== null && $basePpmpNo !== '') {
            $stripped = preg_replace('/-v\d+$/i', '', $basePpmpNo) ?? $basePpmpNo;
            $candidate = $stripped . '-v' . $version;
            while ($this->where('ppmp_no', $candidate)->countAllResults() > 0) {
                $version++;
                $candidate = $stripped . '-v' . $version;
            }
            return $candidate;
        }

        $office = $this->db->table('offices')->where('id', $officeId)->get()->getRowArray();
        $code = strtoupper(trim((string) ($office['office_code'] ?? '')));
        if ($code === '') {
            $words = preg_split('/\s+/', trim((string) ($office['office_name'] ?? 'OFF'))) ?: ['OFF'];
            $code = '';
            foreach ($words as $word) {
                if (strlen($word) > 2 || count($words) <= 2) {
                    $code .= strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $word) ?? '', 0, 1));
                }
            }
            $code = $code !== '' ? substr($code, 0, 8) : ('OFF' . $officeId);
        }

        $settingsModel = new ProcurementSettingsModel($this->db ?? null);
        $settings = $settingsModel->getAll();
        $prefixTag = strtoupper(preg_replace('/[^A-Za-z0-9]/', '', (string) ($settings['ppmp_no_prefix'] ?? 'PPMP')) ?: 'PPMP');
        $seqDigits = max(2, min(6, (int) ($settings['ppmp_seq_digits'] ?? 3)));

        $prefix = sprintf('%s-%d-%s-', $prefixTag, $fiscalYear, $code);
        $count = $this->like('ppmp_no', $prefix, 'after')
            ->where('version', 1)
            ->countAllResults();

        $seq = $count + 1;
        do {
            $candidate = sprintf('%s%0' . $seqDigits . 'd', $prefix, $seq);
            $exists = $this->where('ppmp_no', $candidate)->countAllResults() > 0;
            $seq++;
        } while ($exists);

        return $candidate;
    }

    /**
     * Transactionally saves a PPMP header and replaces/syncs its 12-column line items.
     */
    public function saveWithItems(array $headerData, array $itemsData, ?int $ppmpId = null): int
    {
        if ($itemsData === []) {
            throw new RuntimeException('At least one PPMP line item is required.');
        }

        $itemModel = new PpmpItemModel();

        $this->db->transStart();

        if ($ppmpId === null) {
            if (empty($headerData['ppmp_no'])) {
                $headerData['ppmp_no'] = $this->generatePpmpNo(
                    (int) $headerData['fiscal_year'],
                    (int) $headerData['office_id']
                );
            }
            $headerData['version'] = (int) ($headerData['version'] ?? 1);
            $headerData['status']  = $headerData['status'] ?? 'draft';

            if (! $this->insert($headerData)) {
                $this->db->transRollback();
                throw new RuntimeException(implode(' ', $this->errors()));
            }
            $ppmpId = (int) $this->getInsertID();
        } else {
            if (! $this->update($ppmpId, $headerData)) {
                $this->db->transRollback();
                throw new RuntimeException(implode(' ', $this->errors()));
            }
            $itemModel->where('ppmp_id', $ppmpId)->delete();
        }

        $order = 1;
        $preparedItems = [];
        foreach ($itemsData as $row) {
            $row['ppmp_id']             = $ppmpId;
            $row['item_order']          = $order++;
            $row['pre_proc_conference'] = ! empty($row['pre_proc_conference']) ? 1 : 0;
            $row['estimated_budget']    = number_format((float) ($row['estimated_budget'] ?? 0), 2, '.', '');

            if (! $itemModel->validate($row)) {
                $this->db->transRollback();
                throw new RuntimeException('Line item #' . ($order - 1) . ': ' . implode(' ', $itemModel->errors()));
            }

            $preparedItems[] = $row;
        }

        if ($itemModel->insertBatch($preparedItems, null, 100) === false) {
            $this->db->transRollback();
            throw new RuntimeException('Failed to save PPMP line items. Please review the submitted rows and try again.');
        }

        $this->db->transComplete();

        if ($this->db->transStatus() === false) {
            throw new RuntimeException('Failed to save PPMP and line items due to a database transaction error.');
        }

        return $ppmpId;
    }

    /**
     * Fetches a PPMP with office metadata, resolved department head, line items, and total budget.
     */
    public function findWithOffice(int $id): ?array
    {
        $builder = $this->db->table('ppmps p')
            ->select('p.*, o.office_code, o.office_name, o.department_head_name, o.department_head_emp_number')
            ->join('offices o', 'o.id = p.office_id', 'left')
            ->where('p.id', $id);

        if ($this->db->tableExists('hr_employees')) {
            $builder->select("TRIM(CONCAT(COALESCE(e.first_name, ''), ' ', COALESCE(e.last_name, ''))) AS hr_head_name", false)
                ->join('hr_employees e', 'e.emp_number = o.department_head_emp_number', 'left');
        }

        $ppmp = $builder->get()->getRowArray();
        if ($ppmp === null) {
            return null;
        }

        if (empty($ppmp['department_head_name']) && ! empty($ppmp['hr_head_name'])) {
            $ppmp['department_head_name'] = $ppmp['hr_head_name'];
        }

        $items = (new PpmpItemModel())
            ->select('ppmp_items.*, ms.scoping_code, ms.scoping_title, ms.doc_type AS scoping_doc_type, ms.attachment_file AS scoping_attachment_file')
            ->join('ppmp_market_scopings ms', 'ms.id = ppmp_items.market_scoping_id', 'left')
            ->where('ppmp_items.ppmp_id', $id)
            ->orderBy('ppmp_items.item_order', 'ASC')
            ->orderBy('ppmp_items.id', 'ASC')
            ->findAll();

        $totalBudget = 0.0;
        foreach ($items as $item) {
            $totalBudget += (float) ($item['estimated_budget'] ?? 0);
        }

        $ppmp['items']        = $items;
        $ppmp['total_budget'] = $totalBudget;

        return $ppmp;
    }

    /**
     * Clones an approved PPMP into a new draft revision (v2, v3, ...) for Supplemental Budgets or realignments.
     */
    public function cloneRevision(int $sourcePpmpId, string $preparedByName, int $actorId, string $remarks = ''): int
    {
        $source = $this->findWithOffice($sourcePpmpId);
        if ($source === null) {
            throw new RuntimeException('Source PPMP record not found.');
        }

        if (! in_array($source['status'], ['approved', 'consolidated'], true)) {
            throw new RuntimeException('Only approved or consolidated PPMPs can be cloned for revision.');
        }

        $nextVersion = ((int) $source['version']) + 1;
        $newPpmpNo   = $this->generatePpmpNo(
            (int) $source['fiscal_year'],
            (int) $source['office_id'],
            $nextVersion,
            (string) $source['ppmp_no']
        );

        $headerData = [
            'ppmp_no'            => $newPpmpNo,
            'fiscal_year'        => $source['fiscal_year'],
            'plan_type'          => $source['plan_type'],
            'version'            => $nextVersion,
            'parent_ppmp_id'     => $source['id'],
            'office_id'          => $source['office_id'],
            'market_scoping_ref' => $source['market_scoping_ref'],
            'market_scoping_file'=> $source['market_scoping_file'],
            'status'             => 'draft',
            'prepared_by_name'   => $preparedByName,
            'prepared_date'      => date('Y-m-d'),
            'remarks'            => $remarks !== '' ? $remarks : ('Revision v' . $nextVersion . ' cloned from ' . $source['ppmp_no']),
            'created_by'         => $actorId > 0 ? $actorId : null,
        ];

        $itemsData = [];
        foreach ($source['items'] as $item) {
            unset($item['id'], $item['ppmp_id'], $item['created_at'], $item['updated_at']);
            $itemsData[] = $item;
        }

        return $this->saveWithItems($headerData, $itemsData, null);
    }

    /**
     * Aggregates all approved/consolidated Final PPMP items for a given fiscal year,
     * grouped by project_type, procurement_mode, and source_of_funds.
     */
    public function getAppConsolidationData(int $fiscalYear): array
    {
        $grouped = $this->db->table('ppmp_items i')
            ->select('i.project_type, i.procurement_mode, i.source_of_funds, COUNT(i.id) AS item_count, SUM(i.estimated_budget) AS total_budget')
            ->join('ppmps p', 'p.id = i.ppmp_id')
            ->where('p.fiscal_year', $fiscalYear)
            ->where('p.plan_type', 'final')
            ->whereIn('p.status', ['approved', 'consolidated'])
            ->groupBy(['i.project_type', 'i.procurement_mode', 'i.source_of_funds'])
            ->orderBy('i.project_type', 'ASC')
            ->orderBy('i.procurement_mode', 'ASC')
            ->orderBy('i.source_of_funds', 'ASC')
            ->get()
            ->getResultArray();

        $plans = $this->db->table('ppmps p')
            ->select('p.*, o.office_code, o.office_name, COUNT(i.id) AS item_count, COALESCE(SUM(i.estimated_budget), 0) AS total_budget')
            ->join('offices o', 'o.id = p.office_id', 'left')
            ->join('ppmp_items i', 'i.ppmp_id = p.id', 'left')
            ->where('p.fiscal_year', $fiscalYear)
            ->where('p.plan_type', 'final')
            ->whereIn('p.status', ['approved', 'consolidated'])
            ->groupBy('p.id')
            ->orderBy('o.office_name', 'ASC')
            ->get()
            ->getResultArray();

        $grandTotal = 0.0;
        foreach ($grouped as $row) {
            $grandTotal += (float) ($row['total_budget'] ?? 0);
        }

        return [
            'fiscal_year' => $fiscalYear,
            'grouped'     => $grouped,
            'plans'       => $plans,
            'grand_total' => $grandTotal,
        ];
    }

    /**
     * Returns filtered PPMP list with office info, item count, and total budget.
     */
    public function getFilteredList(array $filters = []): array
    {
        $builder = $this->db->table('ppmps p')
            ->select('p.*, o.office_code, o.office_name, COUNT(i.id) AS item_count, COALESCE(SUM(i.estimated_budget), 0) AS total_budget')
            ->join('offices o', 'o.id = p.office_id', 'left')
            ->join('ppmp_items i', 'i.ppmp_id = p.id', 'left')
            ->groupBy('p.id')
            ->orderBy('p.fiscal_year', 'DESC')
            ->orderBy('p.id', 'DESC');

        if (! empty($filters['fiscal_year'])) {
            $builder->where('p.fiscal_year', (int) $filters['fiscal_year']);
        }
        if (! empty($filters['office_id'])) {
            $builder->where('p.office_id', (int) $filters['office_id']);
        }
        if (! empty($filters['plan_type'])) {
            $builder->where('p.plan_type', (string) $filters['plan_type']);
        }
        if (! empty($filters['status'])) {
            $builder->where('p.status', (string) $filters['status']);
        }

        return $builder->get()->getResultArray();
    }
}
