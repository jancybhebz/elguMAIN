<?php

namespace App\Filters;

use App\Models\Wordpress\WpConfigModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;
use Config\WordpressIntegration;

/**
 * Stateless HMAC-SHA256, timestamp drift, and nonce replay filter for inbound
 * WordPress webhooks. Never touches PHP sessions.
 */
class WpWebhookAuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $configModel = new WpConfigModel();
        if (! $configModel->isGlobalSyncEnabled()) {
            return $this->jsonError(503, 'SYNC_DISABLED', 'WordPress integration is globally disabled.');
        }

        $expectedKeyId = (string) $configModel->get('hmac_key_id', '');
        $secret        = (string) $configModel->get('hmac_secret', '');

        if ($expectedKeyId === '' || $secret === '') {
            return $this->jsonError(401, 'HMAC_NOT_CONFIGURED', 'HMAC credentials are not configured.');
        }

        $keyId         = trim((string) $request->getHeaderLine('X-LGU-Key-Id'));
        $timestampRaw  = trim((string) $request->getHeaderLine('X-LGU-Timestamp'));
        $nonce         = trim((string) $request->getHeaderLine('X-LGU-Nonce'));
        $contentSha256 = strtolower(trim((string) $request->getHeaderLine('X-LGU-Content-SHA256')));
        $signature     = trim((string) $request->getHeaderLine('X-LGU-Signature'));

        if ($keyId === '' || $timestampRaw === '' || $nonce === '' || $contentSha256 === '' || $signature === '') {
            return $this->jsonError(401, 'MISSING_AUTH_HEADERS', 'Required HMAC authentication headers are missing.');
        }

        if (! hash_equals($expectedKeyId, $keyId)) {
            return $this->jsonError(401, 'INVALID_KEY_ID', 'Unknown HMAC Key ID.');
        }

        if (! ctype_digit($timestampRaw)) {
            return $this->jsonError(401, 'INVALID_TIMESTAMP', 'Timestamp must be UTC Unix epoch seconds.');
        }

        $cfg       = config(WordpressIntegration::class);
        $timestamp = (int) $timestampRaw;
        $nowUtc    = time();
        if (abs($nowUtc - $timestamp) > $cfg->clockSkewToleranceSeconds) {
            return $this->jsonError(401, 'TIMESTAMP_EXPIRED', 'Request timestamp outside allowed clock-skew window.');
        }

        // Nonce replay check (600s cache TTL)
        $cache    = Services::cache();
        $nonceKey = 'wp_webhook_nonce_' . sha1($keyId . '|' . $nonce);
        if ($cache->get($nonceKey) !== null) {
            return $this->jsonError(409, 'NONCE_REPLAY', 'Duplicate request nonce detected.');
        }

        $rawBody          = (string) $request->getBody();
        $computedBodyHash = hash('sha256', $rawBody);
        if (! hash_equals($computedBodyHash, $contentSha256)) {
            return $this->jsonError(401, 'CONTENT_HASH_MISMATCH', 'Payload SHA-256 digest mismatch.');
        }

        $method = strtoupper($request->getMethod());
        $uri    = $request->getUri();
        $path   = '/' . ltrim($uri->getPath(), '/');
        $query  = $uri->getQuery();
        $uriWithQuery = $query !== '' ? $path . '?' . $query : $path;

        $canonical = implode("\n", [
            $method,
            $uriWithQuery,
            $keyId,
            (string) $timestamp,
            $nonce,
            $computedBodyHash,
        ]);

        $expectedSig = 'sha256=' . hash_hmac('sha256', $canonical, $secret);
        if (! hash_equals($expectedSig, strtolower($signature))) {
            log_message('warning', '[WP_WEBHOOK] Invalid HMAC signature from ' . $request->getIPAddress());
            return $this->jsonError(401, 'INVALID_SIGNATURE', 'HMAC signature verification failed.');
        }

        // Mark nonce as consumed for 600 seconds
        $cache->save($nonceKey, 1, $cfg->nonceTtlSeconds);

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }

    private function jsonError(int $status, string $code, string $message): ResponseInterface
    {
        return Services::response()->setStatusCode($status)->setJSON([
            'success'    => false,
            'error_code' => $code,
            'message'    => $message,
        ]);
    }
}
