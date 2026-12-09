<?php

namespace App\Libraries\Wordpress;

use App\Models\Wordpress\WpConfigModel;
use App\Models\Wordpress\WpSyncLogModel;
use Config\WordpressIntegration;

/**
 * Signed HTTP client for outbound CI4 -> WordPress REST API requests.
 */
class WpApiClient
{
    private WpConfigModel $configModel;
    private WpSyncLogModel $logModel;
    private WordpressIntegration $cfg;

    public function __construct(
        ?WpConfigModel $configModel = null,
        ?WpSyncLogModel $logModel = null
    ) {
        $this->configModel = $configModel ?? new WpConfigModel();
        $this->logModel    = $logModel ?? new WpSyncLogModel();
        $this->cfg         = config(WordpressIntegration::class);
    }

    /**
     * Calls GET /wp-json/lgu-bridge/v1/health.
     *
     * @return array{ok: bool, status: int, data: array<string, mixed>, error: ?string, duration_ms: int}
     */
    public function health(string $triggeredBy = 'system'): array
    {
        return $this->request('GET', '/health', [], [
            'event_type'   => 'health.check',
            'triggered_by' => $triggeredBy,
        ]);
    }

    /**
     * Calls POST /wp-json/lgu-bridge/v1/records/upsert.
     *
     * @param array<string, mixed> $payload
     * @param array<string, mixed> $logContext
     * @return array{ok: bool, status: int, data: array<string, mixed>, error: ?string, duration_ms: int}
     */
    public function upsertRecord(array $payload, array $logContext = []): array
    {
        return $this->request('POST', '/records/upsert', $payload, array_merge([
            'event_type' => 'record.upsert',
        ], $logContext));
    }

    /**
     * Calls POST /wp-json/lgu-bridge/v1/media/sideload with base64 binary + SHA-256.
     *
     * @param array<string, mixed> $mediaPayload
     * @param array<string, mixed> $logContext
     * @return array{ok: bool, status: int, data: array<string, mixed>, error: ?string, duration_ms: int}
     */
    public function sideloadMedia(array $mediaPayload, array $logContext = []): array
    {
        return $this->request('POST', '/media/sideload', $mediaPayload, array_merge([
            'event_type' => 'media.sideload',
        ], $logContext));
    }

    /**
     * Calls POST /wp-json/lgu-bridge/v1/records/archive.
     *
     * @param array<string, mixed> $payload
     * @param array<string, mixed> $logContext
     * @return array{ok: bool, status: int, data: array<string, mixed>, error: ?string, duration_ms: int}
     */
    public function archiveRecord(array $payload, array $logContext = []): array
    {
        return $this->request('POST', '/records/archive', $payload, array_merge([
            'event_type' => 'record.archive',
        ], $logContext));
    }

    /**
     * Executes an HMAC-SHA256 signed HTTP request against the WordPress REST bridge.
     *
     * @param array<string, mixed> $body
     * @param array<string, mixed> $logContext
     * @return array{ok: bool, status: int, data: array<string, mixed>, error: ?string, duration_ms: int}
     */
    public function request(string $method, string $routePath, array $body = [], array $logContext = []): array
    {
        $method   = strtoupper($method);
        $baseUrl  = rtrim((string) $this->configModel->get('wp_base_url', ''), '/');
        $keyId    = (string) $this->configModel->get('hmac_key_id', '');
        $secret   = (string) $this->configModel->get('hmac_secret', '');
        $timeout  = max(3, (int) $this->configModel->get('http_timeout_seconds', 15));

        if ($baseUrl === '' || $keyId === '' || $secret === '') {
            return [
                'ok'          => false,
                'status'      => 0,
                'data'        => [],
                'error'       => 'WordPress base URL, HMAC Key ID, or HMAC Secret is not configured.',
                'duration_ms' => 0,
            ];
        }

        $namespace    = '/' . trim($this->cfg->apiNamespace, '/');
        $routePath    = '/' . ltrim($routePath, '/');
        $endpointUrl  = $baseUrl . $namespace . $routePath;
        $parsedUrl    = parse_url($endpointUrl);
        $uriPath      = $parsedUrl['path'] ?? ($namespace . $routePath);
        $uriWithQuery = isset($parsedUrl['query']) && $parsedUrl['query'] !== ''
            ? $uriPath . '?' . $parsedUrl['query']
            : $uriPath;

        $rawBody = ($method === 'GET' || $body === [])
            ? ''
            : (string) json_encode($body, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

        $timestamp     = (string) time();
        $nonce         = $this->generateUuidV4();
        $contentSha256 = hash('sha256', $rawBody);

        $canonical = implode("\n", [
            $method,
            $uriWithQuery,
            $keyId,
            $timestamp,
            $nonce,
            $contentSha256,
        ]);
        $signature = 'sha256=' . hash_hmac('sha256', $canonical, $secret);

        $headers = [
            'Accept: application/json',
            'Content-Type: application/json',
            'X-LGU-Key-Id: ' . $keyId,
            'X-LGU-Timestamp: ' . $timestamp,
            'X-LGU-Nonce: ' . $nonce,
            'X-LGU-Content-SHA256: ' . $contentSha256,
            'X-LGU-Signature: ' . $signature,
        ];

        $appUser = trim((string) $this->configModel->get('wp_app_username', ''));
        $appPass = (string) $this->configModel->get('wp_app_password', '');
        if ($appUser !== '' && $appPass !== '') {
            $headers[] = 'Authorization: Basic ' . base64_encode($appUser . ':' . $appPass);
        }

        $startTime = microtime(true);
        $ch        = curl_init($endpointUrl);

        curl_setopt_array($ch, [
            CURLOPT_CUSTOMREQUEST  => $method,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_HTTPHEADER     => $headers,
            CURLOPT_TIMEOUT        => $timeout,
            CURLOPT_CONNECTTIMEOUT => min(10, $timeout),
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
        ]);

        if ($method !== 'GET' && $rawBody !== '') {
            curl_setopt($ch, CURLOPT_POSTFIELDS, $rawBody);
        }

        $rawResponse = curl_exec($ch);
        $curlErrNo   = curl_errno($ch);
        $curlError   = curl_error($ch);
        $httpStatus  = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $durationMs = (int) round((microtime(true) - $startTime) * 1000);
        $decoded    = is_string($rawResponse) ? json_decode($rawResponse, true) : null;
        $data       = is_array($decoded) ? $decoded : [];
        $ok         = $curlErrNo === 0 && $httpStatus >= 200 && $httpStatus < 300;
        $errorMsg   = $curlErrNo !== 0
            ? 'cURL error (' . $curlErrNo . '): ' . $curlError
            : ($ok ? null : (string) ($data['message'] ?? ('HTTP ' . $httpStatus)));

        $summary = $body;
        if (isset($summary['content_base64'])) {
            $summary['content_base64'] = '[OMITTED_BINARY_BASE64]';
        }

        $this->logModel->recordOutbound([
            'mapping_id'           => $logContext['mapping_id'] ?? null,
            'event_type'           => $logContext['event_type'] ?? 'http.request',
            'lgu_module'           => $logContext['lgu_module'] ?? null,
            'lgu_record_id'        => $logContext['lgu_record_id'] ?? null,
            'endpoint_url'         => $endpointUrl,
            'http_method'          => $method,
            'http_status'          => $httpStatus > 0 ? $httpStatus : null,
            'error_code'           => $curlErrNo !== 0 ? 'CURL_' . $curlErrNo : ($data['error_code'] ?? ($ok ? null : 'HTTP_' . $httpStatus)),
            'request_nonce'        => $nonce,
            'request_summary_json' => $summary,
            'response_body_json'   => is_string($rawResponse) ? $rawResponse : $errorMsg,
            'duration_ms'          => $durationMs,
            'triggered_by'         => $logContext['triggered_by'] ?? 'system',
        ]);

        return [
            'ok'          => $ok,
            'status'      => $httpStatus,
            'data'        => $data,
            'error'       => $errorMsg,
            'duration_ms' => $durationMs,
        ];
    }

    private function generateUuidV4(): string
    {
        $bytes    = random_bytes(16);
        $bytes[6] = chr((ord($bytes[6]) & 0x0f) | 0x40);
        $bytes[8] = chr((ord($bytes[8]) & 0x3f) | 0x80);

        return vsprintf('%s%s-%s-%s-%s-%s%s%s', str_split(bin2hex($bytes), 4));
    }
}
