<?php

namespace Modules\SocialWelfare\Models;

use CodeIgniter\Model;

class CaseReferralModel extends Model
{
    protected $table = 'sw_case_referrals';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
    protected $allowedFields = [
        'case_id',
        'referral_no',
        'agency_name',
        'agency_address',
        'reason',
        'follow_up_deadline',
        'status',
        'created_by',
    ];

    public function generateReferralNumber(): string
    {
        $prefix = 'REF-' . date('Ym') . '-';
        $last = $this->db->table($this->table)
            ->select('referral_no')
            ->like('referral_no', $prefix, 'after')
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();

        $seq = 1;
        if ($last !== null && preg_match('/(\d+)$/', (string) $last['referral_no'], $m) === 1) {
            $seq = ((int) $m[1]) + 1;
        }
        return $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
    }
}
