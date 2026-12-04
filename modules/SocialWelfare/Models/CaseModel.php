<?php

namespace Modules\SocialWelfare\Models;

use CodeIgniter\Model;

class CaseModel extends Model
{
    protected $table = 'sw_cases';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
    protected $allowedFields = [
        'case_no',
        'beneficiary_id',
        'social_worker_id',
        'category',
        'risk_level',
        'status',
        'intake_summary',
        'opened_at',
        'closed_at',
        'created_by',
    ];

    public function generateCaseNumber(): string
    {
        $prefix = 'CASE-' . date('Y') . '-';
        $last = $this->db->table($this->table)
            ->select('case_no')
            ->like('case_no', $prefix, 'after')
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();

        $seq = 1;
        if ($last !== null && preg_match('/(\d+)$/', (string) $last['case_no'], $m) === 1) {
            $seq = ((int) $m[1]) + 1;
        }
        return $prefix . str_pad((string) $seq, 5, '0', STR_PAD_LEFT);
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getVisibleCases(int $userId, bool $canViewAll): array
    {
        $builder = $this->db->table($this->table . ' c')
            ->select('c.*, b.first_name, b.last_name, cb.name AS barangay_name, u.fullname AS social_worker_name')
            ->join('sw_beneficiaries b', 'b.id = c.beneficiary_id')
            ->join('cims_barangays cb', 'cb.id = b.barangay_id', 'left')
            ->join('users u', 'u.id = c.social_worker_id', 'left')
            ->orderBy('c.id', 'DESC');

        if (! $canViewAll) {
            $builder->where('c.social_worker_id', $userId);
        }

        return $builder->get()->getResultArray();
    }
}
