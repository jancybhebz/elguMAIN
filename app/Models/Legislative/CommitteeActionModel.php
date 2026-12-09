<?php

namespace App\Models\Legislative;

use CodeIgniter\Model;

class CommitteeActionModel extends Model
{
    protected $table          = 'leg_committee_actions';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'report_no',
        'measure_id',
        'committee_id',
        'referral_date',
        'hearing_date',
        'hearing_venue',
        'recommendation',
        'report_file',
        'remarks',
        'submitted_by',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function getByMeasure(int $measureId): array
    {
        return $this->select('leg_committee_actions.*, c.code AS committee_code, c.name AS committee_name, c.chair_user_id')
            ->join('leg_committees c', 'c.id = leg_committee_actions.committee_id', 'left')
            ->where('leg_committee_actions.measure_id', $measureId)
            ->orderBy('leg_committee_actions.id', 'DESC')
            ->findAll();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function getUpcomingPublicHearings(): array
    {
        return $this->select('leg_committee_actions.*, m.docket_no, m.title AS measure_title, m.type AS measure_type, c.name AS committee_name')
            ->join('leg_measures m', 'm.id = leg_committee_actions.measure_id', 'inner')
            ->join('leg_committees c', 'c.id = leg_committee_actions.committee_id', 'inner')
            ->where('leg_committee_actions.hearing_date >=', date('Y-m-d'))
            ->where('m.deleted_at IS NULL', null, false)
            ->orderBy('leg_committee_actions.hearing_date', 'ASC')
            ->findAll();
    }
}
