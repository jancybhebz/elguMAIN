<?php

namespace App\Controllers\SystemPreferences;

use App\Controllers\BaseController;
use App\Libraries\Wordpress\SyncDispatcher;
use App\Libraries\Wordpress\WpApiClient;
use App\Models\Wordpress\WpConfigModel;
use App\Models\Wordpress\WpSyncLogModel;
use App\Models\Wordpress\WpSyncMapModel;
use CodeIgniter\HTTP\ResponseInterface;
use Config\WordpressIntegration;

class WordpressSettingsController extends BaseController
{
    private WpConfigModel $configModel;
    private WpSyncMapModel $mapModel;
    private WpSyncLogModel $logModel;
    private WordpressIntegration $wpConfig;

    public function __construct()
    {
        $this->configModel = new WpConfigModel();
        $this->mapModel    = new WpSyncMapModel();
        $this->logModel    = new WpSyncLogModel();
        $this->wpConfig    = config(WordpressIntegration::class);
    }

    public function index(): string
    {
        $settings = $this->configModel->getAll();
        $modules  = [];
        foreach ($this->wpConfig->canonicalModules as $mod) {
            $modules[$mod] = $this->configModel->getModuleConfig($mod);
        }

        $hmacSecret = (string) ($settings['hmac_secret'] ?? '');
        $maskedSecret = $hmacSecret !== ''
            ? str_repeat('•', 24) . substr($hmacSecret, -6)
            : '';

        $data = array_merge($this->data, [
            'title'          => 'WordPress Integration',
            'segment'        => 'system-preferences',
            'subsegment'     => 'wordpress',
            'settings'       => $settings,
            'maskedSecret'   => $maskedSecret,
            'hasSecret'      => $hmacSecret !== '',
            'hasAppPassword' => ! empty($settings['wp_app_password']),
            'modules'        => $modules,
            'stats'          => $this->mapModel->getStats(),
            'logs'           => $this->logModel->searchLogs([], 50, 0),
            'webhookUrl'     => base_url('api/webhooks/wordpress'),
            'apiNamespace'   => $this->wpConfig->apiNamespace,
        ]);

        return view('system_preferences/wordpress/index', $data);
    }

    public function saveConnection(): ResponseInterface
    {
        $baseUrl  = rtrim(trim((string) $this->request->getPost('wp_base_url')), '/');
        $keyId    = trim((string) $this->request->getPost('hmac_key_id'));
        $timeout  = max(3, min(120, (int) $this->request->getPost('http_timeout_seconds')));
        $appUser  = trim((string) $this->request->getPost('wp_app_username'));
        $appPass  = (string) $this->request->getPost('wp_app_password');
        $userId   = $this->currentUserId();

        if ($baseUrl === '' || ! filter_var($baseUrl, FILTER_VALIDATE_URL)) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => 'Please enter a valid WordPress Base URL (https://...).',
            ]);
        }

        if ($keyId === '') {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => 'HMAC Key ID is required.',
            ]);
        }

        $this->configModel->setSetting('global', 'wp_base_url', $baseUrl, 'string', $userId);
        $this->configModel->setSetting('global', 'hmac_key_id', $keyId, 'string', $userId);
        $this->configModel->setSetting('global', 'http_timeout_seconds', $timeout, 'integer', $userId);
        $this->configModel->setSetting('global', 'wp_app_username', $appUser, 'string', $userId);

        if ($appPass !== '') {
            $this->configModel->setSetting('global', 'wp_app_password', $appPass, 'encrypted', $userId);
        }

        return $this->response->setJSON([
            'success' => true,
            'message' => 'WordPress connection settings saved.',
        ]);
    }

    public function rotateSecret(): ResponseInterface
    {
        $newSecret = bin2hex(random_bytes(32)); // 64-char hex secret
        $userId    = $this->currentUserId();

        $this->configModel->setSetting('global', 'hmac_secret', $newSecret, 'encrypted', $userId);

        return $this->response->setJSON([
            'success'       => true,
            'secret'        => $newSecret,
            'masked_secret' => str_repeat('•', 24) . substr($newSecret, -6),
            'message'       => 'New 64-character HMAC secret generated. Copy it now; it will not be shown again.',
        ]);
    }

    public function toggleGlobalSync(): ResponseInterface
    {
        $enabled = filter_var($this->request->getPost('enabled'), FILTER_VALIDATE_BOOLEAN);
        $this->configModel->setSetting('global', 'global_sync_enabled', $enabled, 'boolean', $this->currentUserId());

        return $this->response->setJSON([
            'success' => true,
            'enabled' => $enabled,
            'message' => $enabled ? 'Global WordPress sync enabled.' : 'Global WordPress sync paused.',
        ]);
    }

    public function resetCircuitBreaker(): ResponseInterface
    {
        $userId = $this->currentUserId();
        $this->configModel->setSetting('global', 'circuit_breaker_tripped', false, 'boolean', $userId);
        $this->configModel->setSetting('global', 'consecutive_failures', 0, 'integer', $userId);

        return $this->response->setJSON([
            'success' => true,
            'message' => 'Circuit breaker reset.',
        ]);
    }

    /**
     * 5-step live connection diagnostics.
     */
    public function testConnection(): ResponseInterface
    {
        $steps    = [];
        $baseUrl  = rtrim((string) $this->configModel->get('wp_base_url', ''), '/');
        $keyId    = (string) $this->configModel->get('hmac_key_id', '');
        $secret   = (string) $this->configModel->get('hmac_secret', '');

        // Step 1: Local config & secret check
        $step1Ok = ($baseUrl !== '' && $keyId !== '' && $secret !== '');
        $steps[] = [
            'step'   => 1,
            'title'  => 'CI4 Configuration & Encrypted Secret Check',
            'status' => $step1Ok ? 'pass' : 'fail',
            'detail' => $step1Ok ? "Base URL: {$baseUrl}, Key ID: {$keyId}" : 'Missing Base URL, HMAC Key ID, or HMAC Secret.',
        ];
        if (! $step1Ok) {
            return $this->response->setJSON(['success' => false, 'steps' => $steps]);
        }

        // Step 2: DNS / Host reachability
        $host    = (string) parse_url($baseUrl, PHP_URL_HOST);
        $resolved = $host !== '' ? gethostbyname($host) : '';
        $step2Ok = ($resolved !== '' && $resolved !== $host) || filter_var($host, FILTER_VALIDATE_IP) !== false || $host === 'localhost';
        $steps[] = [
            'step'   => 2,
            'title'  => 'DNS & Host Resolution',
            'status' => $step2Ok ? 'pass' : 'warn',
            'detail' => $step2Ok ? "Resolved {$host} -> {$resolved}" : "Could not resolve DNS for {$host}.",
        ];

        // Step 3: Live /health HMAC handshake
        $client     = new WpApiClient($this->configModel, $this->logModel);
        $healthResp = $client->health('diagnostics:' . ($this->currentUserId() ?? '0'));
        $step3Ok    = $healthResp['ok'];
        $steps[] = [
            'step'   => 3,
            'title'  => 'Signed REST /health Handshake',
            'status' => $step3Ok ? 'pass' : 'fail',
            'detail' => $step3Ok
                ? "HTTP {$healthResp['status']} in {$healthResp['duration_ms']}ms"
                : ('Failed: ' . ($healthResp['error'] ?? 'HTTP ' . $healthResp['status'])),
        ];

        // Step 4: UTC Clock skew check
        $wpEpoch = (int) ($healthResp['data']['utc_epoch'] ?? 0);
        $skew    = $wpEpoch > 0 ? abs(time() - $wpEpoch) : null;
        $step4Ok = $step3Ok && $skew !== null && $skew <= $this->wpConfig->clockSkewToleranceSeconds;
        $steps[] = [
            'step'   => 4,
            'title'  => 'UTC Clock Skew Verification',
            'status' => $step3Ok ? ($step4Ok ? 'pass' : 'fail') : 'skip',
            'detail' => $skew !== null
                ? "Clock skew: {$skew}s (tolerance ±{$this->wpConfig->clockSkewToleranceSeconds}s)"
                : 'Skipped (health endpoint unreachable).',
        ];

        // Step 5: Plugin CPT & upload limits check
        $cpts    = $healthResp['data']['registered_cpts'] ?? [];
        $step5Ok = $step3Ok && is_array($cpts) && $cpts !== [];
        $steps[] = [
            'step'   => 5,
            'title'  => 'WordPress CPT & Upload Limits Check',
            'status' => $step3Ok ? ($step5Ok ? 'pass' : 'warn') : 'skip',
            'detail' => $step5Ok
                ? 'Active CPTs: ' . implode(', ', $cpts)
                : ($step3Ok ? 'No LGU CPTs reported by WordPress.' : 'Skipped (health endpoint unreachable).'),
        ];

        return $this->response->setJSON([
            'success' => $step1Ok && $step3Ok && $step4Ok,
            'steps'   => $steps,
        ]);
    }

    public function saveModuleMapping(string $module): ResponseInterface
    {
        if (! in_array($module, $this->wpConfig->canonicalModules, true)) {
            return $this->response->setStatusCode(404)->setJSON(['success' => false, 'message' => 'Unknown module.']);
        }

        $current = $this->configModel->getModuleConfig($module);
        $taxJson = (string) $this->request->getPost('taxonomies_json');
        $taxMap  = json_decode($taxJson, true);
        if ($taxJson !== '' && ! is_array($taxMap)) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => 'Taxonomy map must be valid JSON.',
            ]);
        }

        $mimesRaw = (string) $this->request->getPost('allowed_mimes');
        $mimes    = array_values(array_filter(array_map('trim', explode(',', $mimesRaw))));

        $updated = array_merge($current, [
            'enabled'                => filter_var($this->request->getPost('enabled'), FILTER_VALIDATE_BOOLEAN),
            'wp_post_type'           => trim((string) $this->request->getPost('wp_post_type')) ?: ($current['wp_post_type'] ?? 'post'),
            'default_post_status'    => trim((string) $this->request->getPost('default_post_status')) ?: 'publish',
            'allow_auto_terms'       => filter_var($this->request->getPost('allow_auto_terms'), FILTER_VALIDATE_BOOLEAN),
            'in_place_media_replace' => filter_var($this->request->getPost('in_place_media_replace'), FILTER_VALIDATE_BOOLEAN),
            'max_file_size_mb'       => max(1, min(100, (int) $this->request->getPost('max_file_size_mb'))),
            'allowed_mimes'          => $mimes !== [] ? $mimes : ($current['allowed_mimes'] ?? ['application/pdf']),
            'taxonomies'             => is_array($taxMap) ? $taxMap : ($current['taxonomies'] ?? []),
        ]);

        $this->configModel->setSetting('modules', 'module_' . $module, $updated, 'json', $this->currentUserId());

        return $this->response->setJSON([
            'success' => true,
            'message' => "Saved mapping configuration for '{$module}'.",
        ]);
    }

    public function resetModuleMapping(string $module): ResponseInterface
    {
        if (! $this->configModel->resetModuleToDefault($module, $this->currentUserId())) {
            return $this->response->setStatusCode(404)->setJSON(['success' => false, 'message' => 'Unknown module.']);
        }

        return $this->response->setJSON([
            'success' => true,
            'message' => "Reset '{$module}' to canonical seed defaults.",
        ]);
    }

    public function saveQueuePolicy(): ResponseInterface
    {
        $userId         = $this->currentUserId();
        $dispatchMode   = (string) $this->request->getPost('dispatch_mode');
        $batchSize      = max(1, min(200, (int) $this->request->getPost('worker_batch_size')));
        $maxRetries     = max(1, min(15, (int) $this->request->getPost('max_retry_attempts')));
        $cbThreshold    = max(1, min(50, (int) $this->request->getPost('circuit_breaker_threshold')));
        $retentionDays  = max(7, min(365, (int) $this->request->getPost('log_retention_days')));

        if (! in_array($dispatchMode, ['async_queue', 'immediate_non_blocking'], true)) {
            $dispatchMode = 'async_queue';
        }

        $this->configModel->setSetting('global', 'dispatch_mode', $dispatchMode, 'string', $userId);
        $this->configModel->setSetting('global', 'worker_batch_size', $batchSize, 'integer', $userId);
        $this->configModel->setSetting('global', 'max_retry_attempts', $maxRetries, 'integer', $userId);
        $this->configModel->setSetting('global', 'circuit_breaker_threshold', $cbThreshold, 'integer', $userId);
        $this->configModel->setSetting('global', 'log_retention_days', $retentionDays, 'integer', $userId);

        return $this->response->setJSON([
            'success' => true,
            'message' => 'Queue & retry policy updated.',
        ]);
    }

    public function logsJson(): ResponseInterface
    {
        $filters = [
            'lgu_module'  => $this->request->getGet('lgu_module'),
            'direction'   => $this->request->getGet('direction'),
            'http_status' => $this->request->getGet('http_status'),
            'event_type'  => $this->request->getGet('event_type'),
        ];

        $logs = $this->logModel->searchLogs($filters, 100, 0);

        return $this->response->setJSON([
            'success' => true,
            'logs'    => $logs,
        ]);
    }

    public function triggerResync(): ResponseInterface
    {
        $module   = trim((string) $this->request->getPost('lgu_module'));
        $recordId = (int) $this->request->getPost('lgu_record_id');

        if (! in_array($module, $this->wpConfig->canonicalModules, true) || $recordId <= 0) {
            return $this->response->setStatusCode(422)->setJSON([
                'success' => false,
                'message' => 'Valid lgu_module and lgu_record_id are required.',
            ]);
        }

        $moduleCfg  = $this->configModel->getModuleConfig($module);
        $mapping    = $this->mapModel->upsertPending($module, $recordId, (string) ($moduleCfg['wp_post_type'] ?? 'post'));
        $dispatcher = new SyncDispatcher($this->configModel, $this->mapModel, $this->logModel);
        $ok         = $dispatcher->dispatchMapping($mapping, [], true, 'manual:' . ($this->currentUserId() ?? '0'));

        return $this->response->setJSON([
            'success' => $ok,
            'message' => $ok
                ? "Re-synced {$module}#{$recordId} to WordPress."
                : "Re-sync for {$module}#{$recordId} failed; see Sync Logs for details.",
        ]);
    }

    public function triggerBulkResync(): ResponseInterface
    {
        $failed     = $this->mapModel->getFailedMappings(50);
        $dispatcher = new SyncDispatcher($this->configModel, $this->mapModel, $this->logModel);
        $okCount    = 0;
        $failCount  = 0;

        foreach ($failed as $mapping) {
            if ($dispatcher->dispatchMapping($mapping, [], true, 'bulk:' . ($this->currentUserId() ?? '0'))) {
                $okCount++;
            } else {
                $failCount++;
            }
        }

        return $this->response->setJSON([
            'success' => $failCount === 0,
            'message' => "Bulk re-sync complete: {$okCount} succeeded, {$failCount} failed.",
        ]);
    }

    private function currentUserId(): ?int
    {
        $id = (int) ($this->session->get('userID') ?? 0);
        return $id > 0 ? $id : null;
    }
}
