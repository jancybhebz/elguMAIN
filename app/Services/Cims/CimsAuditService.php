<?php

namespace App\Services\Cims;

use CodeIgniter\Database\BaseConnection;

class CimsAuditService
{
    public function __construct(private ?BaseConnection $db = null)
    {
        $this->db ??= db_connect();
    }

    public function record(?int $actorId, string $action, string $subjectType, ?int $subjectId, array $metadata = []): void
    {
        $this->db->table('cims_audit_logs')->insert([
            'actor_id' => $actorId,
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'metadata_json' => $metadata === [] ? null : json_encode($metadata, JSON_THROW_ON_ERROR),
            'correlation_id' => service('request')->getHeaderLine('X-Request-ID') ?: null,
            'created_at' => gmdate('Y-m-d H:i:s'),
        ]);
    }
}
