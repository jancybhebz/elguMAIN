<?php

namespace App\Libraries\Wordpress;

use App\Models\Wordpress\WpConfigModel;
use App\Models\Wordpress\WpSyncLogModel;
use App\Models\Wordpress\WpSyncMapModel;
use Config\WordpressIntegration;

/**
 * Orchestrates event-driven queue ingestion, idempotent hash skipping,
 * exponential backoff retries, and circuit-breaker protection.
 */
class SyncDispatcher
{
    private WpConfigModel $configModel;
    private WpSyncMapModel $mapModel;
    private WpSyncLogModel $logModel;
    private PayloadMapper $mapper;
    private WpApiClient $client;
    private WordpressIntegration $cfg;

    public function __construct(
        ?WpConfigModel $configModel = null,
        ?WpSyncMapModel $mapModel = null,
        ?WpSyncLogModel $logModel = null,
        ?PayloadMapper $mapper = null,
        ?WpApiClient $client = null
    ) {
        $this->configModel = $configModel ?? new WpConfigModel();
        $this->mapModel    = $mapModel ?? new WpSyncMapModel();
        $this->logModel    = $logModel ?? new WpSyncLogModel();
        $this->mapper      = $mapper ?? new PayloadMapper($this->configModel);
        $this->client      = $client ?? new WpApiClient($this->configModel, $this->logModel);
        $this->cfg         = config(WordpressIntegration::class);
    }

    /**
     * Entry point bound to `lgu.wp.*` CI4 domain events at PRIORITY_LOW.
     * Never throws or blocks core LGU CRUD transactions.
     *
     * @param array<string, mixed> $context
     */
    public static function enqueueOrDispatch(string $module, int $recordId, string $action = 'updated', array $context = []): void
    {
        try {
            (new self())->handleEvent($module, $recordId, $action, $context);
        } catch (\Throwable $e) {
            log_message('error', sprintf(
                '[WP_SYNC] Event %s.%s (#%d) failed safely: %s',
                $module,
                $action,
                $recordId,
                $e->getMessage()
            ));
        }
    }

    /**
     * @param array<string, mixed> $context
     */
    public function handleEvent(string $module, int $recordId, string $action, array $context = []): void
    {
        if (! $this->configModel->isGlobalSyncEnabled()) {
            return;
        }

        $moduleCfg = $this->configModel->getModuleConfig($module);
        if (empty($moduleCfg['enabled'])) {
            return;
        }

        $wpPostType = (string) ($moduleCfg['wp_post_type'] ?? 'post');
        $mapping    = $this->mapModel->upsertPending($module, $recordId, $wpPostType);

        if ($action === 'archived') {
            $this->dispatchArchive($mapping, $context['triggered_by'] ?? 'event');
            return;
        }

        $mode = (string) $this->configModel->get('dispatch_mode', 'async_queue');
        if ($mode === 'immediate_non_blocking' && ! $this->configModel->isCircuitBreakerTripped()) {
            $this->dispatchMapping($mapping, $context, false, $context['triggered_by'] ?? 'event');
        }
    }

    /**
     * Dispatches a single mapping row (used by CLI worker and manual re-sync).
     *
     * @param array<string, mixed> $mapping
     * @param array<string, mixed> $context
     */
    public function dispatchMapping(
        array $mapping,
        array $context = [],
        bool $force = false,
        string $triggeredBy = 'worker'
    ): bool {
        $mappingId = (int) $mapping['id'];
        $module    = (string) $mapping['lgu_module'];
        $recordId  = (int) $mapping['lgu_record_id'];

        if (! $this->configModel->isGlobalSyncEnabled()) {
            return false;
        }

        if ($this->configModel->isCircuitBreakerTripped() && ! $force) {
            return false;
        }

        try {
            $mapped = $this->mapper->map($module, $recordId, $context);
        } catch (\InvalidArgumentException $e) {
            $this->mapModel->markValidationFailed($mappingId);
            $this->logModel->recordOutbound([
                'mapping_id'    => $mappingId,
                'event_type'    => 'validation.failed',
                'lgu_module'    => $module,
                'lgu_record_id' => $recordId,
                'error_code'    => 'LOCAL_VALIDATION_ERROR',
                'response_body_json' => ['message' => $e->getMessage()],
                'triggered_by'  => $triggeredBy,
            ]);
            return false;
        } catch (\Throwable $e) {
            $this->scheduleRetry($mapping, $e->getMessage(), false);
            return false;
        }

        // Idempotent hash skip
        if (! $force && ($mapping['sync_state'] ?? '') === 'SYNCED'
            && ! $this->mapModel->hasHashChanged($mapping, $mapped['payload_hash'], $mapped['media_hash'])) {
            return true;
        }

        $moduleCfg           = $this->configModel->getModuleConfig($module);
        $inPlaceReplace      = (bool) ($moduleCfg['in_place_media_replace'] ?? true);
        $primaryMediaId      = ! empty($mapping['primary_media_id']) ? (int) $mapping['primary_media_id'] : null;
        $supportingMediaIds  = [];

        // Sideload media first if any attachments exist
        foreach ($mapped['media'] as $mediaItem) {
            $sideloadPayload = [
                'lgu_module'    => $module,
                'lgu_record_id' => $recordId,
                'file_name'     => $mediaItem['file_name'],
                'mime_type'     => $mediaItem['mime_type'],
                'sha256'        => $mediaItem['sha256'],
                'content_base64'=> $mediaItem['content_base64'],
                'title'         => $mapped['payload']['title'] . ' - ' . $mediaItem['file_name'],
            ];

            if ($mediaItem['role'] === 'primary' && $inPlaceReplace && $primaryMediaId !== null) {
                $sideloadPayload['replace_media_id'] = $primaryMediaId;
            }

            $mediaResp = $this->client->sideloadMedia($sideloadPayload, [
                'mapping_id'    => $mappingId,
                'lgu_module'    => $module,
                'lgu_record_id' => $recordId,
                'triggered_by'  => $triggeredBy,
            ]);

            if (! $mediaResp['ok']) {
                return $this->handleHttpFailure($mapping, $mediaResp);
            }

            $attachmentId = (int) ($mediaResp['data']['attachment_id'] ?? 0);
            if ($attachmentId > 0) {
                if ($mediaItem['role'] === 'primary') {
                    $primaryMediaId = $attachmentId;
                } else {
                    $supportingMediaIds[] = $attachmentId;
                }
            }
        }

        $upsertPayload = $mapped['payload'];
        if (! empty($mapping['wp_post_id'])) {
            $upsertPayload['wp_post_id'] = (int) $mapping['wp_post_id'];
        }
        if ($primaryMediaId !== null) {
            $upsertPayload['primary_media_id'] = $primaryMediaId;
            $upsertPayload['meta']['_lgu_primary_media_id'] = (string) $primaryMediaId;
        }
        if ($supportingMediaIds !== []) {
            $upsertPayload['supporting_media_ids'] = $supportingMediaIds;
        }

        $upsertResp = $this->client->upsertRecord($upsertPayload, [
            'mapping_id'    => $mappingId,
            'lgu_module'    => $module,
            'lgu_record_id' => $recordId,
            'triggered_by'  => $triggeredBy,
        ]);

        if (! $upsertResp['ok']) {
            return $this->handleHttpFailure($mapping, $upsertResp);
        }

        // Success: reset consecutive failure counter
        $this->configModel->setSetting('global', 'consecutive_failures', 0, 'integer');
        $this->configModel->setSetting('global', 'circuit_breaker_tripped', false, 'boolean');

        $this->mapModel->markSynced($mappingId, [
            'wp_post_id'            => $upsertResp['data']['wp_post_id'] ?? ($mapping['wp_post_id'] ?? null),
            'wp_permalink'          => $upsertResp['data']['permalink'] ?? ($mapping['wp_permalink'] ?? null),
            'wp_post_status'        => $upsertResp['data']['post_status'] ?? $upsertPayload['post_status'],
            'primary_media_id'      => $primaryMediaId,
            'supporting_media_json' => $supportingMediaIds,
            'last_payload_hash'     => $mapped['payload_hash'],
            'last_media_hash'       => $mapped['media_hash'],
        ]);

        return true;
    }

    /**
     * @param array<string, mixed> $mapping
     */
    public function dispatchArchive(array $mapping, string $triggeredBy = 'worker'): bool
    {
        $mappingId = (int) $mapping['id'];
        if (empty($mapping['wp_post_id'])) {
            $this->mapModel->markArchived($mappingId);
            return true;
        }

        $resp = $this->client->archiveRecord([
            'lgu_module'    => $mapping['lgu_module'],
            'lgu_record_id' => (int) $mapping['lgu_record_id'],
            'wp_post_id'    => (int) $mapping['wp_post_id'],
        ], [
            'mapping_id'    => $mappingId,
            'lgu_module'    => $mapping['lgu_module'],
            'lgu_record_id' => (int) $mapping['lgu_record_id'],
            'triggered_by'  => $triggeredBy,
        ]);

        if ($resp['ok']) {
            $this->mapModel->markArchived($mappingId);
            return true;
        }

        return $this->handleHttpFailure($mapping, $resp);
    }

    /**
     * @param array<string, mixed> $mapping
     * @param array{ok: bool, status: int, data: array<string, mixed>, error: ?string} $resp
     */
    private function handleHttpFailure(array $mapping, array $resp): bool
    {
        $status = (int) $resp['status'];
        // 400 / 422 are non-retryable validation errors
        if (in_array($status, [400, 422], true)) {
            $this->mapModel->markValidationFailed((int) $mapping['id']);
            return false;
        }

        $isNetworkOrAuth = ($status === 0 || $status === 401 || $status === 403 || $status >= 500);
        $this->scheduleRetry($mapping, (string) ($resp['error'] ?? 'HTTP ' . $status), $isNetworkOrAuth);
        return false;
    }

    /**
     * @param array<string, mixed> $mapping
     */
    private function scheduleRetry(array $mapping, string $reason, bool $countsTowardCircuitBreaker): void
    {
        $mappingId  = (int) $mapping['id'];
        $maxRetries = max(1, (int) $this->configModel->get('max_retry_attempts', 5));
        $retryCount = ((int) ($mapping['retry_count'] ?? 0)) + 1;

        if ($retryCount > $maxRetries) {
            $this->mapModel->markValidationFailed($mappingId);
            $this->notifyFailureAlert($mapping, "Max retry ceiling ({$maxRetries}) exceeded: {$reason}");
        } else {
            $schedule = $this->cfg->backoffScheduleSeconds;
            $index    = min($retryCount - 1, count($schedule) - 1);
            $delaySec = $schedule[$index];
            $nextUtc  = gmdate('Y-m-d H:i:s', time() + $delaySec);
            $this->mapModel->markRetryable($mappingId, $retryCount, $nextUtc);
        }

        if ($countsTowardCircuitBreaker) {
            $threshold = max(1, (int) $this->configModel->get('circuit_breaker_threshold', 5));
            $failures  = ((int) $this->configModel->get('consecutive_failures', 0)) + 1;
            $this->configModel->setSetting('global', 'consecutive_failures', $failures, 'integer');

            if ($failures >= $threshold) {
                $this->configModel->setSetting('global', 'circuit_breaker_tripped', true, 'boolean');
                $this->notifyFailureAlert(
                    $mapping,
                    "WordPress integration circuit breaker TRIPPED after {$failures} consecutive network/auth failures."
                );
            }
        }
    }

    /**
     * @param array<string, mixed> $mapping
     */
    private function notifyFailureAlert(array $mapping, string $message): void
    {
        log_message('critical', sprintf(
            '[WP_SYNC_ALERT] module=%s record=%s mapping=%s: %s',
            (string) ($mapping['lgu_module'] ?? ''),
            (string) ($mapping['lgu_record_id'] ?? ''),
            (string) ($mapping['id'] ?? ''),
            $message
        ));
    }
}
