<?php

namespace App\Models\Wordpress;

use CodeIgniter\Model;

class WpSyncMapModel extends Model
{
    protected $table            = 'wp_integration_mappings';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'lgu_module',
        'lgu_record_id',
        'wp_post_id',
        'wp_post_type',
        'wp_permalink',
        'wp_post_status',
        'primary_media_id',
        'supporting_media_json',
        'last_payload_hash',
        'last_media_hash',
        'sync_state',
        'retry_count',
        'next_retry_at',
        'last_synced_at',
    ];

    /**
     * @return array<string, mixed>|null
     */
    public function findByLguRecord(string $module, int $recordId): ?array
    {
        $row = $this->where('lgu_module', $module)
            ->where('lgu_record_id', $recordId)
            ->first();

        return is_array($row) ? $row : null;
    }

    /**
     * @return array<string, mixed>|null
     */
    public function findByWpPostId(int $wpPostId): ?array
    {
        $row = $this->where('wp_post_id', $wpPostId)->first();
        return is_array($row) ? $row : null;
    }

    /**
     * Ensures a mapping row exists and marks it PENDING for queue dispatch.
     *
     * @return array<string, mixed>
     */
    public function upsertPending(string $module, int $recordId, string $wpPostType): array
    {
        $existing = $this->findByLguRecord($module, $recordId);
        $now      = gmdate('Y-m-d H:i:s');

        if ($existing !== null) {
            $this->update((int) $existing['id'], [
                'wp_post_type'  => $wpPostType,
                'sync_state'    => 'PENDING',
                'next_retry_at' => $now,
            ]);

            return $this->find((int) $existing['id']);
        }

        $id = $this->insert([
            'lgu_module'    => $module,
            'lgu_record_id' => $recordId,
            'wp_post_type'  => $wpPostType,
            'sync_state'    => 'PENDING',
            'retry_count'   => 0,
            'next_retry_at' => $now,
        ], true);

        return $this->find((int) $id);
    }

    public function hasHashChanged(array $mapping, string $payloadHash, string $mediaHash): bool
    {
        return ($mapping['last_payload_hash'] ?? null) !== $payloadHash
            || ($mapping['last_media_hash'] ?? null) !== $mediaHash;
    }

    /**
     * Marks a mapping as SYNCED with updated WordPress metadata and hashes.
     *
     * @param array<string, mixed> $meta
     */
    public function markSynced(int $mappingId, array $meta): bool
    {
        $now = gmdate('Y-m-d H:i:s');
        $supportingJson = $meta['supporting_media_json'] ?? null;
        if (is_array($supportingJson)) {
            $supportingJson = json_encode($supportingJson, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        }

        return $this->update($mappingId, [
            'wp_post_id'            => $meta['wp_post_id'] ?? null,
            'wp_permalink'          => $meta['wp_permalink'] ?? null,
            'wp_post_status'        => $meta['wp_post_status'] ?? 'publish',
            'primary_media_id'      => $meta['primary_media_id'] ?? null,
            'supporting_media_json' => $supportingJson,
            'last_payload_hash'     => $meta['last_payload_hash'] ?? null,
            'last_media_hash'       => $meta['last_media_hash'] ?? null,
            'sync_state'            => 'SYNCED',
            'retry_count'           => 0,
            'next_retry_at'         => null,
            'last_synced_at'        => $now,
        ]);
    }

    public function markRetryable(int $mappingId, int $retryCount, string $nextRetryAtUtc): bool
    {
        return $this->update($mappingId, [
            'sync_state'    => 'FAILED_RETRYABLE',
            'retry_count'   => $retryCount,
            'next_retry_at' => $nextRetryAtUtc,
        ]);
    }

    public function markValidationFailed(int $mappingId): bool
    {
        return $this->update($mappingId, [
            'sync_state'    => 'FAILED_VALIDATION',
            'next_retry_at' => null,
        ]);
    }

    public function markArchived(int $mappingId): bool
    {
        return $this->update($mappingId, [
            'sync_state'     => 'ARCHIVED',
            'wp_post_status' => 'trash',
            'next_retry_at'  => null,
            'last_synced_at' => gmdate('Y-m-d H:i:s'),
        ]);
    }

    /**
     * Polls due PENDING and FAILED_RETRYABLE records in FIFO order.
     *
     * @return list<array<string, mixed>>
     */
    public function pollDueQueue(int $batchSize = 20): array
    {
        $now = gmdate('Y-m-d H:i:s');

        return $this->groupStart()
                ->where('sync_state', 'PENDING')
                ->orWhere('sync_state', 'FAILED_RETRYABLE')
            ->groupEnd()
            ->groupStart()
                ->where('next_retry_at IS NULL', null, false)
                ->orWhere('next_retry_at <=', $now)
            ->groupEnd()
            ->orderBy('created_at', 'ASC')
            ->orderBy('id', 'ASC')
            ->findAll(max(1, $batchSize));
    }

    /**
     * Returns aggregate counts by sync_state for the System Preferences KPI header.
     *
     * @return array<string, int>
     */
    public function getStats(): array
    {
        $stats = [
            'total'             => 0,
            'SYNCED'            => 0,
            'PENDING'           => 0,
            'FAILED_RETRYABLE'  => 0,
            'FAILED_VALIDATION' => 0,
            'ARCHIVED'          => 0,
        ];

        $rows = $this->select('sync_state, COUNT(*) AS cnt')
            ->groupBy('sync_state')
            ->findAll();

        foreach ($rows as $row) {
            $state = (string) ($row['sync_state'] ?? '');
            $count = (int) ($row['cnt'] ?? 0);
            if (array_key_exists($state, $stats)) {
                $stats[$state] = $count;
            }
            $stats['total'] += $count;
        }

        return $stats;
    }

    /**
     * Returns unresolved failed mappings for daily digest alerts.
     *
     * @return list<array<string, mixed>>
     */
    public function getFailedMappings(int $limit = 100): array
    {
        return $this->whereIn('sync_state', ['FAILED_RETRYABLE', 'FAILED_VALIDATION'])
            ->orderBy('updated_at', 'DESC')
            ->findAll($limit);
    }
}
