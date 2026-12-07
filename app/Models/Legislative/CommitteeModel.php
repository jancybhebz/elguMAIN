<?php

namespace App\Models\Legislative;

use CodeIgniter\Model;

class CommitteeModel extends Model
{
    protected $table          = 'leg_committees';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'code',
        'name',
        'chair_user_id',
        'vice_chair_user_id',
        'is_mandatory',
        'is_active',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function getActiveWithChairs(): array
    {
        return $this->select('leg_committees.*, c.fullname AS chair_name, vc.fullname AS vice_chair_name')
            ->join('users c', 'c.id = leg_committees.chair_user_id', 'left')
            ->join('users vc', 'vc.id = leg_committees.vice_chair_user_id', 'left')
            ->where('leg_committees.is_active', 1)
            ->orderBy('leg_committees.is_mandatory', 'DESC')
            ->orderBy('leg_committees.name', 'ASC')
            ->findAll();
    }

    public function isChair(int $committeeId, int $userId): bool
    {
        return $this->where('id', $committeeId)
            ->where('chair_user_id', $userId)
            ->countAllResults() > 0;
    }
}
