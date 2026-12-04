<?php

namespace App\Models\Legislative;

use CodeIgniter\Model;

class AuditLogModel extends Model
{
    protected $table         = 'legis_audit_logs';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'measure_id',
        'user_id',
        'action',
        'old_status',
        'new_status',
        'remarks',
        'created_at',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function getByMeasure(int $measureId): array
    {
        return $this->db->table('legis_audit_logs l')
            ->select('l.*, u.fullname AS actor_name')
            ->join('users u', 'u.id = l.user_id', 'left')
            ->where('l.measure_id', $measureId)
            ->orderBy('l.id', 'DESC')
            ->get()
            ->getResultArray();
    }
}
