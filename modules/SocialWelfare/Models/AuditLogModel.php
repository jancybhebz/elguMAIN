<?php

namespace Modules\SocialWelfare\Models;

use CodeIgniter\Model;

class AuditLogModel extends Model
{
    protected $table = 'sw_audit_logs';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'actor_id',
        'entity_type',
        'entity_id',
        'action',
        'old_values',
        'new_values',
        'ip_address',
        'created_at',
    ];

    public function record(
        ?int $actorId,
        string $entityType,
        int $entityId,
        string $action,
        ?array $oldValues = null,
        ?array $newValues = null,
        ?string $ipAddress = null
    ): void {
        $this->insert([
            'actor_id' => $actorId,
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'action' => $action,
            'old_values' => $oldValues !== null ? json_encode($oldValues) : null,
            'new_values' => $newValues !== null ? json_encode($newValues) : null,
            'ip_address' => $ipAddress,
            'created_at' => gmdate('Y-m-d H:i:s'),
        ]);
    }
}
