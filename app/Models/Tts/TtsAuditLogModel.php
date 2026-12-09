<?php

namespace App\Models\Tts;

use CodeIgniter\Model;
use RuntimeException;

class TtsAuditLogModel extends Model
{
    protected $table         = 'tts_audit_logs';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'request_uuid',
        'actor_id',
        'actor_type',
        'event_type',
        'target_type',
        'target_id',
        'metadata_json',
        'ip_address',
        'created_at',
    ];

    protected $beforeUpdate = ['blockMutation'];
    protected $beforeDelete = ['blockMutation'];

    /**
     * @throws RuntimeException
     */
    protected function blockMutation(array $data): array
    {
        throw new RuntimeException('tts_audit_logs is append-only; updates and deletes are prohibited.');
    }

    public function update($id = null, $row = null): bool
    {
        throw new RuntimeException('tts_audit_logs is append-only; updates are prohibited.');
    }

    public function delete($id = null, bool $purge = false)
    {
        throw new RuntimeException('tts_audit_logs is append-only; deletes are prohibited.');
    }

    public function purgeDeleted()
    {
        throw new RuntimeException('tts_audit_logs is append-only; purge is prohibited.');
    }

    /**
     * @param array<string, mixed> $metadata
     */
    public function recordEvent(
        string $requestUuid,
        string $eventType,
        ?int $actorId = null,
        string $actorType = 'user',
        ?string $targetType = null,
        ?int $targetId = null,
        array $metadata = [],
        ?string $ipAddress = null
    ): void {
        try {
            $this->insert([
                'request_uuid'  => $requestUuid,
                'actor_id'      => $actorId,
                'actor_type'    => $actorType,
                'event_type'    => $eventType,
                'target_type'   => $targetType,
                'target_id'     => $targetId,
                'metadata_json' => json_encode($metadata, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
                'ip_address'    => $ipAddress,
                'created_at'    => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            log_message('warning', '[TTS_AUDIT] Failed to record audit event ' . $eventType . ': ' . $e->getMessage());
        }
    }
}
