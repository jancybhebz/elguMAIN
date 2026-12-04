<?php

namespace App\Models\Legislative;

use CodeIgniter\Model;

class ReferralModel extends Model
{
    protected $table         = 'legis_referrals';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'measure_id',
        'committee_id',
        'is_lead',
        'referred_date',
        'report_no',
        'report_status',
        'report_file_path',
        'minutes_file_path',
        'recommendations',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function getByMeasure(int $measureId): array
    {
        return $this->db->table('legis_referrals r')
            ->select('r.*, c.name AS committee_name, u.fullname AS chair_name')
            ->join('legis_committees c', 'c.id = r.committee_id', 'left')
            ->join('users u', 'u.id = c.chairperson_id', 'left')
            ->where('r.measure_id', $measureId)
            ->orderBy('r.is_lead', 'DESC')
            ->orderBy('r.id', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getPendingForDashboard(?int $chairUserId = null): array
    {
        $builder = $this->db->table('legis_referrals r')
            ->select('r.*, m.tracking_no, m.title AS measure_title, m.type AS measure_type, m.status AS measure_status, c.name AS committee_name, c.chairperson_id, u.fullname AS chair_name')
            ->join('legis_measures m', 'm.id = r.measure_id', 'inner')
            ->join('legis_committees c', 'c.id = r.committee_id', 'inner')
            ->join('users u', 'u.id = c.chairperson_id', 'left')
            ->orderBy('r.referred_date', 'DESC');

        if ($chairUserId !== null && $chairUserId > 0) {
            $builder->where('c.chairperson_id', $chairUserId);
        }

        return $builder->get()->getResultArray();
    }
}
