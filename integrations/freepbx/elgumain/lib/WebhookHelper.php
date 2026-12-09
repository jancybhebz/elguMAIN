<?php

declare(strict_types=1);

namespace FreePBX\modules\Elgumain;

/**
 * Shared webhook signing, payload formatting, and HTTP delivery helpers
 * compatible with elguMAIN's PbxWebhookAuthFilter and CallEventDispatcher.
 */
class WebhookHelper
{
    /**
     * Computes the X-PBX-Signature header value expected by elguMAIN.
     */
    public static function signPayload(string $rawBody, string $secret): string
    {
        return 'sha256=' . hash_hmac('sha256', $rawBody, $secret);
    }

    /**
     * Builds a normalized webhook payload from an AMI event + tracked channel state.
     *
     * @param array<string, string> $event
     * @param array<string, string> $channelState
     * @return array<string, mixed>
     */
    public static function buildEventPayload(array $event, array $channelState = []): array
    {
        $rawEvent = (string) ($event['Event'] ?? '');
        $uniqueid = (string) ($event['Uniqueid'] ?? $channelState['Uniqueid'] ?? '');
        $linkedid = (string) ($event['Linkedid'] ?? $channelState['Linkedid'] ?? $uniqueid);

        $callerNum  = (string) ($event['CallerIDNum'] ?? $channelState['CallerIDNum'] ?? '');
        $callerName = (string) ($event['CallerIDName'] ?? $channelState['CallerIDName'] ?? '');
        $destNum    = (string) ($event['DestCallerIDNum'] ?? $event['Exten'] ?? $channelState['Exten'] ?? '');
        $destExt    = (string) ($event['DestExten'] ?? $event['Exten'] ?? $channelState['DestExtension'] ?? $destNum);

        $payload = [
            'Event'           => $rawEvent,
            'Uniqueid'        => $uniqueid,
            'Linkedid'        => $linkedid !== '' ? $linkedid : $uniqueid,
            'CallerIDNum'     => $callerNum,
            'CallerIDName'    => $callerName,
            'DestCallerIDNum' => $destNum,
            'DestExtension'   => $destExt,
            'Exten'           => (string) ($event['Exten'] ?? $channelState['Exten'] ?? $destNum),
            'Channel'         => (string) ($event['Channel'] ?? $channelState['Channel'] ?? ''),
            'timestamp'       => date('Y-m-d H:i:s'),
        ];

        foreach (['LGU_REF_TYPE', 'LGU_REF_ID', 'LGU_USER_ID'] as $varKey) {
            $val = $event[$varKey] ?? $channelState[$varKey] ?? null;
            if ($val !== null && $val !== '') {
                $payload[$varKey] = $val;
            }
        }

        if (strcasecmp($rawEvent, 'Hangup') === 0) {
            $causeTxt = (string) ($event['Cause-txt'] ?? '');
            $cause    = (string) ($event['Cause'] ?? '');
            if ($causeTxt !== '') {
                $payload['disposition'] = self::mapHangupDisposition($cause, $causeTxt, ! empty($channelState['answered']));
            }
            if (! empty($channelState['answered_at'])) {
                $payload['billsec'] = max(0, time() - (int) $channelState['answered_at']);
            }
            if (! empty($channelState['started_at'])) {
                $payload['duration_sec'] = max(0, time() - (int) $channelState['started_at']);
            }
        }

        return $payload;
    }

    private static function mapHangupDisposition(string $cause, string $causeTxt, bool $wasAnswered): string
    {
        if ($wasAnswered) {
            return 'ANSWERED';
        }
        $lower = strtolower($causeTxt);
        if (str_contains($lower, 'busy') || $cause === '17') {
            return 'BUSY';
        }
        if (str_contains($lower, 'no answer') || str_contains($lower, 'no user responding') || $cause === '19') {
            return 'NO ANSWER';
        }
        if (str_contains($lower, 'normal clearing') || $cause === '16') {
            return 'NO ANSWER';
        }
        return 'FAILED';
    }

    /**
     * Sends a signed JSON POST to elguMAIN /api/pbx/webhook.
     *
     * @param array<string, mixed> $payload
     * @return array{ok: bool, http_status: int, body: string, error: string}
     */
    public static function postWebhook(
        string $url,
        string $secret,
        array $payload,
        bool $verifySsl = false,
        int $timeout = 4
    ): array {
        $url = trim($url);
        if ($url === '' || $secret === '') {
            return [
                'ok'          => false,
                'http_status' => 0,
                'body'        => '',
                'error'       => 'Webhook URL or secret is not configured.',
            ];
        }

        $rawBody = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        if ($rawBody === false) {
            return [
                'ok'          => false,
                'http_status' => 0,
                'body'        => '',
                'error'       => 'Failed to JSON-encode webhook payload.',
            ];
        }

        $signature = self::signPayload($rawBody, $secret);
        $ch = curl_init($url);
        if ($ch === false) {
            return [
                'ok'          => false,
                'http_status' => 0,
                'body'        => '',
                'error'       => 'Unable to initialize cURL.',
            ];
        }

        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $rawBody,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => max(1, $timeout),
            CURLOPT_CONNECTTIMEOUT => max(1, $timeout),
            CURLOPT_SSL_VERIFYPEER => $verifySsl,
            CURLOPT_SSL_VERIFYHOST => $verifySsl ? 2 : 0,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Accept: application/json',
                'X-PBX-Signature: ' . $signature,
                'User-Agent: FreePBX17-elguMAIN/1.0',
            ],
        ]);

        $responseBody = curl_exec($ch);
        $curlErr      = curl_error($ch);
        $httpCode     = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($responseBody === false) {
            return [
                'ok'          => false,
                'http_status' => $httpCode,
                'body'        => '',
                'error'       => $curlErr !== '' ? $curlErr : 'cURL request failed.',
            ];
        }

        $ok = $httpCode >= 200 && $httpCode < 300;
        return [
            'ok'          => $ok,
            'http_status' => $httpCode,
            'body'        => (string) $responseBody,
            'error'       => $ok ? '' : ('HTTP ' . $httpCode . ': ' . substr((string) $responseBody, 0, 180)),
        ];
    }
}
