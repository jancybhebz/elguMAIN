<?php

namespace App\Models\Legislative;

use CodeIgniter\Model;

class AuthorModel extends Model
{
    protected $table          = 'leg_authors';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useTimestamps  = false;
    protected $allowedFields  = [
        'measure_id',
        'user_id',
        'role',
        'created_at',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function getByMeasure(int $measureId): array
    {
        return $this->select('leg_authors.*, u.fullname, u.username')
            ->join('users u', 'u.id = leg_authors.user_id', 'left')
            ->where('leg_authors.measure_id', $measureId)
            ->orderBy("FIELD(leg_authors.role, 'Principal', 'Executive_Endorsement', 'Co-Author')", '', false)
            ->findAll();
    }

    public function hasPrincipalOrExecutiveAuthor(int $measureId): bool
    {
        return $this->where('measure_id', $measureId)
            ->whereIn('role', ['Principal', 'Executive_Endorsement'])
            ->countAllResults() > 0;
    }
}
