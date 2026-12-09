<?php

namespace App\Models\Legislative;

use App\Exceptions\Legislative\LegislativeException;
use App\Exceptions\Legislative\StateLockException;
use CodeIgniter\Model;

class AuditLogModel extends Model
{
    protected $table          = 'leg_audit_logs';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useTimestamps  = false;
    protected $allowCallbacks = false;
    protected $allowedFields  = [
        'measure_id',
        'from_status',
        'to_status',
        'acted_by',
        'context_json',
        'ip_address',
        'created_at',
    ];

    /**
     * @param array<string, mixed> $context
     */
    public function record(
        int $measureId,
        string $fromStatus,
        string $toStatus,
        int $actedBy,
        array $context = [],
        string $ipAddress = '127.0.0.1'
    ): bool|int|string {
        return $this->insert([
            'measure_id'   => $measureId,
            'from_status'  => $fromStatus,
            'to_status'    => $toStatus,
            'acted_by'     => $actedBy,
            'context_json' => json_encode($context, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
            'ip_address'   => $ipAddress,
            'created_at'   => date('Y-m-d H:i:s'),
        ]);
    }

    public function update($id = null, $row = null): bool
    {
        throw new StateLockException(
            LegislativeException::LEG_LOCK_016,
            'leg_audit_logs is strictly append-only; updates are prohibited.'
        );
    }

    public function delete($id = null, bool $purge = false)
    {
        throw new StateLockException(
            LegislativeException::LEG_LOCK_016,
            'leg_audit_logs is strictly append-only; deletions are prohibited.'
        );
    }
}
