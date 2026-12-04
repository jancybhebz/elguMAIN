<?php

namespace Modules\SocialWelfare\Models;

use CodeIgniter\Model;

class FundAllocationModel extends Model
{
    protected $table = 'sw_fund_allocations';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
    protected $allowedFields = [
        'fiscal_year',
        'fund_source',
        'allocated_amount',
        'remarks',
        'created_by',
    ];

    /**
     * Real-time fund utilization ledger: allocated vs. obligated (Approved) vs. disbursed.
     *
     * @return list<array<string, mixed>>
     */
    public function getUtilizationLedger(?int $fiscalYear = null): array
    {
        $year = $fiscalYear ?? (int) date('Y');
        $allocations = $this->where('fiscal_year', $year)->orderBy('fund_source', 'ASC')->findAll();

        $requests = $this->db->table('sw_assistance_requests')
            ->select("fund_source,
                SUM(CASE WHEN status = 'Approved' THEN amount_approved ELSE 0 END) AS obligated_amount,
                SUM(CASE WHEN status = 'Disbursed' THEN amount_approved ELSE 0 END) AS disbursed_amount")
            ->where('YEAR(created_at)', $year)
            ->whereIn('status', ['Approved', 'Disbursed'])
            ->groupBy('fund_source')
            ->get()
            ->getResultArray();

        $usageBySource = [];
        foreach ($requests as $r) {
            $key = (string) ($r['fund_source'] ?? '');
            $usageBySource[$key] = [
                'obligated' => (float) ($r['obligated_amount'] ?? 0),
                'disbursed' => (float) ($r['disbursed_amount'] ?? 0),
            ];
        }

        $ledger = [];
        foreach ($allocations as $alloc) {
            $source = (string) $alloc['fund_source'];
            $allocated = (float) $alloc['allocated_amount'];
            $obligated = $usageBySource[$source]['obligated'] ?? 0.0;
            $disbursed = $usageBySource[$source]['disbursed'] ?? 0.0;
            $ledger[] = [
                'id' => (int) $alloc['id'],
                'fiscal_year' => (int) $alloc['fiscal_year'],
                'fund_source' => $source,
                'allocated_amount' => $allocated,
                'obligated_amount' => $obligated,
                'disbursed_amount' => $disbursed,
                'available_balance' => max(0.0, $allocated - $obligated - $disbursed),
                'remarks' => $alloc['remarks'] ?? '',
            ];
        }

        return $ledger;
    }
}
