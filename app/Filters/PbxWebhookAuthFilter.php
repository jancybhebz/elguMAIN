<?php

namespace App\Filters;

use App\Models\PbxSettingModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class PbxWebhookAuthFilter implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $settings = new PbxSettingModel();
        if (! $settings->isMasterEnabled() || ! (bool) $settings->getValue('webhook_enabled', true)) {
            return service('response')->setStatusCode(503)->setJSON([
                'success' => false,
                'message' => 'PBX webhook receiver is disabled.',
            ]);
        }

        $clientIp = $request->getIPAddress();
        $allowedRaw = (string) $settings->getValue('webhook_allowed_ips', '192.168.10.45');
        $allowedIps = array_values(array_filter(array_map('trim', explode(',', $allowedRaw))));

        if ($allowedIps !== [] && ! in_array($clientIp, $allowedIps, true) && ! in_array('*', $allowedIps, true)) {
            log_message('warning', '[PBX_WEBHOOK] Rejected source IP: ' . $clientIp);
            return service('response')->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => 'Source IP not authorized.',
            ]);
        }

        $secret = (string) $settings->getValue('webhook_secret', '');
        if ($secret === '') {
            log_message('warning', '[PBX_WEBHOOK] Rejecting webhook because webhook_secret is not configured.');
            return service('response')->setStatusCode(401)->setJSON([
                'success' => false,
                'message' => 'Webhook secret not configured.',
            ]);
        }

        $provided = trim((string) $request->getHeaderLine('X-PBX-Signature'));
        if (str_starts_with(strtolower($provided), 'sha256=')) {
            $provided = substr($provided, 7);
        }

        $rawBody = (string) $request->getBody();
        $expected = hash_hmac('sha256', $rawBody, $secret);

        if ($provided === '' || ! hash_equals($expected, strtolower($provided))) {
            log_message('warning', '[PBX_WEBHOOK] Invalid HMAC signature from ' . $clientIp);
            return service('response')->setStatusCode(401)->setJSON([
                'success' => false,
                'message' => 'Invalid webhook signature.',
            ]);
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }
}
