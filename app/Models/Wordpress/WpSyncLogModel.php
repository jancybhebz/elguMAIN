<?php

namespace App\Models\Wordpress;

use CodeIgniter\Model;

class WpSyncLogModel extends Model
{
    protected $table            = 'wp_integration_logs';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useTimestamps    = false;
    protected $allowedFields    = [
        'mapping_id',
        'direction',
        'event_type',
        'lgu_module',
        'lgu_record_id',
        'endpoint_url',
        'http_method',
        'http_status',
        'error_code',
        'request_nonce',
        'request_summary_json',
        'response_body_json',
        'duration_ms',
        'triggered_by',
        'created_at',
    ];

    /**
     * Keys whose values must always be redacted before persisting logs.
     *
     * @var list<string>
     */
    private const REDACT_KEYS = [
        'secret',
        'hmac_secret',
        'password',
        'wp_app_password',
        'authorization',
        'x-lgu-signature',
        'token',
        'api_key',
    ];

    /**
     * Records an outbound CI4 -> WordPress API call with secret redaction.
     *
     * @param array<string, mixed> $entry
     */
    public function recordOutbound(array $entry): int
    {
        $entry['direction'] = 'OUTBOUND_CI4_TO_WP';
        return $this->insertRedacted($entry);
    }

    /**
     * Records an inbound WordPress -> CI4 webhook callback with secret redaction.
     *
     * @param array<string, mixed> $entry
     */
    public function recordInbound(array $entry): int
    {
        $entry['direction'] = 'INBOUND_WP_TO_CI4';
        return $this->insertRedacted($entry);
    }

    /**
     * Prunes log rows older than the configured retention period (in days).
     */
    public function pruneOlderThanDays(int $days): int
    {
        $days = max(1, $days);
        $cutoff = gmdate('Y-m-d H:i:s', time() - ($days * 86400));

        $this->where('created_at <', $cutoff)->delete();
        return (int) $this->db->affectedRows();
    }

    /**
     * Returns paginated/filtered logs for the System Preferences Sync Logs tab.
     *
     * @param array<string, mixed> $filters
     * @return list<array<string, mixed>>
     */
    public function searchLogs(array $filters = [], int $limit = 50, int $offset = 0): array
    {
        $builder = $this->orderBy('id', 'DESC');

        if (! empty($filters['lgu_module'])) {
            $builder->where('lgu_module', (string) $filters['lgu_module']);
        }
        if (! empty($filters['direction'])) {
            $builder->where('direction', (string) $filters['direction']);
        }
        if (! empty($filters['http_status'])) {
            $status = (string) $filters['http_status'];
            if ($status === '2xx') {
                $builder->where('http_status >=', 200)->where('http_status <', 300);
            } elseif ($status === '4xx') {
                $builder->where('http_status >=', 400)->where('http_status <', 500);
            } elseif ($status === '5xx') {
                $builder->where('http_status >=', 500);
            } elseif (is_numeric($status)) {
                $builder->where('http_status', (int) $status);
            }
        }
        if (! empty($filters['event_type'])) {
            $builder->like('event_type', (string) $filters['event_type']);
        }

        return $builder->findAll($limit, $offset);
    }

    /**
     * @param array<string, mixed> $entry
     */
    private function insertRedacted(array $entry): int
    {
        $summary  = $entry['request_summary_json'] ?? null;
        $response = $entry['response_body_json'] ?? null;

        if (is_array($summary)) {
            $summary = json_encode($this->redactRecursive($summary), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        } elseif (is_string($summary)) {
            $decoded = json_decode($summary, true);
            if (is_array($decoded)) {
                $summary = json_encode($this->redactRecursive($decoded), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            }
        }

        if (is_array($response)) {
            $response = json_encode($this->redactRecursive($response), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        } elseif (is_string($response)) {
            $decoded = json_decode($response, true);
            if (is_array($decoded)) {
                $response = json_encode($this->redactRecursive($decoded), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
            } elseif (strlen($response) > 32768) {
                $response = substr($response, 0, 32768) . '...[TRUNCATED]';
            }
        }

        $data = [
            'mapping_id'           => $entry['mapping_id'] ?? null,
            'direction'            => $entry['direction'],
            'event_type'           => (string) ($entry['event_type'] ?? 'unknown'),
            'lgu_module'           => $entry['lgu_module'] ?? null,
            'lgu_record_id'        => $entry['lgu_record_id'] ?? null,
            'endpoint_url'         => $entry['endpoint_url'] ?? null,
            'http_method'          => $entry['http_method'] ?? null,
            'http_status'          => $entry['http_status'] ?? null,
            'error_code'           => $entry['error_code'] ?? null,
            'request_nonce'        => $entry['request_nonce'] ?? null,
            'request_summary_json' => $summary,
            'response_body_json'   => $response,
            'duration_ms'          => $entry['duration_ms'] ?? null,
            'triggered_by'         => $entry['triggered_by'] ?? null,
            'created_at'           => $entry['created_at'] ?? gmdate('Y-m-d H:i:s'),
        ];

        $this->insert($data);
        return (int) $this->getInsertID();
    }

    /**
     * @param array<mixed> $data
     * @return array<mixed>
     */
    private function redactRecursive(array $data): array
    {
        foreach ($data as $k => $v) {
            $lower = strtolower((string) $k);
            $shouldRedact = false;
            foreach (self::REDACT_KEYS as $needle) {
                if (str_contains($lower, $needle)) {
                    $shouldRedact = true;
                    break;
                }
            }

            if ($shouldRedact) {
                $data[$k] = '[REDACTED]';
            } elseif (is_array($v)) {
                $data[$k] = $this->redactRecursive($v);
            }
        }

        return $data;
    }
}
