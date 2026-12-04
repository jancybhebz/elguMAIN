<?php

namespace App\Services\Miso;

use CodeIgniter\Database\BaseConnection;

class MisoAuditService
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Record an immutable audit event without storing secrets or credentials.
     */
    public function log(?int $actorId, string $action, string $targetType, ?int $targetId = null, array $oldValues = [], array $newValues = [], ?string $ipAddress = null): void
    {
        if (! $this->db->tableExists('miso_audit_logs')) {
            return;
        }

        $sanitizedOld = $this->redact($oldValues);
        $sanitizedNew = $this->redact($newValues);

        $this->db->table('miso_audit_logs')->insert([
            'actor_id' => $actorId && $actorId > 0 ? $actorId : null,
            'action' => mb_substr($action, 0, 80),
            'target_type' => mb_substr($targetType, 0, 50),
            'target_id' => $targetId && $targetId > 0 ? $targetId : null,
            'old_values_json' => $sanitizedOld !== [] ? json_encode($sanitizedOld, JSON_UNESCAPED_UNICODE) : null,
            'new_values_json' => $sanitizedNew !== [] ? json_encode($sanitizedNew, JSON_UNESCAPED_UNICODE) : null,
            'ip_address' => $ipAddress ? mb_substr($ipAddress, 0, 45) : null,
            'created_at' => gmdate('Y-m-d H:i:s'),
        ]);
    }

    private function redact(array $data): array
    {
        $blocked = ['password', 'token', 'secret', 'client_secret', 'csrf_test_name', 'authorization'];
        $out = [];
        foreach ($data as $k => $v) {
            if (in_array(strtolower((string) $k), $blocked, true)) {
                $out[$k] = '[REDACTED]';
            } elseif (is_array($v)) {
                $out[$k] = $this->redact($v);
            } else {
                $out[$k] = $v;
            }
        }
        return $out;
    }
}
