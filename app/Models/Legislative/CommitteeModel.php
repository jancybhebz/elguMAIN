<?php

namespace App\Models\Legislative;

use CodeIgniter\Model;

class CommitteeModel extends Model
{
    protected $table         = 'legis_committees';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'name',
        'chairperson_id',
        'vice_chair_id',
        'members',
        'is_active',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function getAllWithChairs(): array
    {
        return $this->db->table('legis_committees c')
            ->select('c.*, uc.fullname AS chairperson_name, uv.fullname AS vice_chair_name')
            ->join('users uc', 'uc.id = c.chairperson_id', 'left')
            ->join('users uv', 'uv.id = c.vice_chair_id', 'left')
            ->orderBy('c.name', 'ASC')
            ->get()
            ->getResultArray();
    }
}
