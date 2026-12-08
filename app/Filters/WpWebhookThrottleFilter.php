<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Services;
use Config\WordpressIntegration;

/**
 * Stateless rate-limiting filter for inbound WordPress webhooks.
 * Does not initialize or touch PHP sessions.
 */
class WpWebhookThrottleFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $cfg       = config(WordpressIntegration::class);
        $throttler = Services::throttler();
        $ipKey     = 'wp_webhook_' . md5((string) $request->getIPAddress());

        if ($throttler->check($ipKey, $cfg->webhookRateLimitPerMinute, MINUTE) === false) {
            return Services::response()
                ->setStatusCode(429)
                ->setHeader('Retry-After', '60')
                ->setJSON([
                    'success'    => false,
                    'error_code' => 'RATE_LIMITED',
                    'message'    => 'Too many webhook requests.',
                ]);
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
