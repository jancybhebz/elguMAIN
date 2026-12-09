<?php

namespace App\Libraries\Freepbx;

use App\Models\PbxSettingModel;
use Config\Freepbx as FreepbxConfig;

class AmiOriginateClient
{
    private PbxSettingModel $settings;
    private FreepbxConfig $config;

    public function __construct(?PbxSettingModel $settings = null)
    {
        $this->settings = $settings ?? new PbxSettingModel();
        $this->config   = config(FreepbxConfig::class);
    }

    /**
     * Probes TCP socket connection and AMI Login/Logoff on port 5038 with latency readout.
     *
     * @return array{ok: bool, latency_ms: int, message: string}
     */
    public function testConnection(): array
    {
        $start = microtime(true);
        $conn = $this->connectAndLogin();
        $latency = (int) round((microtime(true) - $start) * 1000);

        if (! $conn['ok']) {
            return [
                'ok'         => false,
                'latency_ms' => $latency,
                'message'    => $conn['error'],
            ];
        }

        $this->sendAction($conn['socket'], ['Action' => 'Logoff']);
        @fclose($conn['socket']);

        return [
            'ok'         => true,
            'latency_ms' => $latency,
            'message'    => 'AMI TCP socket & login authenticated.',
        ];
    }

    /**
     * Validates a target phone number or local extension against allowed_dial_regex.
     */
    public function isAllowedNumber(string $number): bool
    {
        $clean = preg_replace('/[\s\-\(\)]+/', '', trim($number)) ?? '';
        if ($clean === '') {
            return false;
        }

        $pattern = (string) $this->settings->getValue('allowed_dial_regex', $this->config->allowedDialRegex);
        if ($pattern === '') {
            return true;
        }

        $delimited = '/' . str_replace('/', '\/', $pattern) . '/';
        return @preg_match($delimited, $clean) === 1;
    }

    /**
     * Normalizes a dial string by stripping spaces, dashes, and parentheses.
     */
    public function normalizeDialString(string $number): string
    {
        return preg_replace('/[\s\-\(\)]+/', '', trim($number)) ?? '';
    }

    /**
     * Desk Click-to-Call via AMI Originate (Async: true).
     *
     * @return array{ok: bool, action_id: ?string, message: string}
     */
    public function originateDeskCall(
        string $agentExtension,
        string $targetNumber,
        ?string $refType = null,
        ?int $refId = null,
        ?int $userId = null
    ): array {
        if (! $this->settings->isMasterEnabled()) {
            return ['ok' => false, 'action_id' => null, 'message' => 'FreePBX integration is disabled.'];
        }

        $agentExt = $this->normalizeDialString($agentExtension);
        $target   = $this->normalizeDialString($targetNumber);

        if ($agentExt === '' || ! $this->isAllowedNumber($target)) {
            return ['ok' => false, 'action_id' => null, 'message' => 'Destination number is invalid or blocked by dial safeguard.'];
        }

        $actionId = 'lgu_desk_' . bin2hex(random_bytes(6));
        $vars = array_filter([
            'LGU_REF_TYPE' => $refType,
            'LGU_REF_ID'   => $refId !== null ? (string) $refId : null,
            'LGU_USER_ID'  => $userId !== null ? (string) $userId : null,
        ], static fn ($v) => $v !== null && $v !== '');

        return $this->dispatchOriginate([
            'Action'   => 'Originate',
            'ActionID' => $actionId,
            'Channel'  => "Local/{$agentExt}@from-internal",
            'Context'  => 'from-internal',
            'Exten'    => $target,
            'Priority' => '1',
            'CallerID' => "LGU Desk <{$agentExt}>",
            'Timeout'  => '30000',
            'Async'    => 'true',
        ], $vars);
    }

    /**
     * Outbound TTS Broadcast call via AMI Originate (Async: true).
     *
     * @return array{ok: bool, action_id: ?string, message: string}
     */
    public function originateBroadcastCall(
        string $phoneNumber,
        string $ttsFile,
        int $repeatCount,
        ?string $callbackExt,
        int $recipientId
    ): array {
        if (! $this->settings->isMasterEnabled()) {
            return ['ok' => false, 'action_id' => null, 'message' => 'FreePBX integration is disabled.'];
        }

        $target = $this->normalizeDialString($phoneNumber);
        if (! $this->isAllowedNumber($target)) {
            return ['ok' => false, 'action_id' => null, 'message' => 'Recipient number blocked by allowed_dial_regex.'];
        }

        $actionId = 'lgu_bcast_' . $recipientId . '_' . bin2hex(random_bytes(4));
        $vars = [
            'LGU_TTS_FILE'     => $ttsFile,
            'LGU_TTS_REPEAT'   => (string) max(1, $repeatCount),
            'LGU_CALLBACK_EXT' => (string) ($callbackExt ?? ''),
            'LGU_REF_TYPE'     => 'broadcast_recipient',
            'LGU_REF_ID'       => (string) $recipientId,
        ];

        return $this->dispatchOriginate([
            'Action'   => 'Originate',
            'ActionID' => $actionId,
            'Channel'  => "Local/{$target}@from-internal",
            'Context'  => 'lgu-tts-broadcast',
            'Exten'    => 's',
            'Priority' => '1',
            'Timeout'  => '35000',
            'Async'    => 'true',
        ], $vars);
    }

    /**
     * @param array<string, string> $headers
     * @param array<string, string> $variables
     * @return array{ok: bool, action_id: ?string, message: string}
     */
    private function dispatchOriginate(array $headers, array $variables): array
    {
        $conn = $this->connectAndLogin();
        if (! $conn['ok']) {
            return ['ok' => false, 'action_id' => null, 'message' => $conn['error']];
        }

        try {
            $resp = $this->sendAction($conn['socket'], $headers, $variables);
            $this->sendAction($conn['socket'], ['Action' => 'Logoff']);
            @fclose($conn['socket']);

            $success = stripos($resp, 'Response: Success') !== false;
            return [
                'ok'        => $success,
                'action_id' => $headers['ActionID'] ?? null,
                'message'   => $success ? 'AMI Originate queued.' : trim($resp),
            ];
        } catch (\Throwable $e) {
            @fclose($conn['socket']);
            log_message('error', '[PBX] AMI Originate error: ' . $e->getMessage());
            return ['ok' => false, 'action_id' => null, 'message' => $e->getMessage()];
        }
    }

    /**
     * @return array{ok: bool, socket: resource|null, error: string}
     */
    private function connectAndLogin(): array
    {
        $host   = trim((string) $this->settings->getValue('ami_host', $this->config->amiHost));
        $port   = (int) $this->settings->getValue('ami_port', $this->config->amiPort);
        $user   = trim((string) $this->settings->getValue('ami_user', $this->config->amiUser));
        $secret = (string) $this->settings->getValue('ami_secret', '');

        if ($host === '' || $port <= 0 || $user === '' || $secret === '') {
            return ['ok' => false, 'socket' => null, 'error' => 'Missing AMI host, port, user, or secret.'];
        }

        $errno = 0;
        $errstr = '';
        $socket = @fsockopen($host, $port, $errno, $errstr, $this->config->amiTimeout);
        if (! is_resource($socket)) {
            $msg = "AMI TCP connect failed ({$host}:{$port}): [{$errno}] {$errstr}";
            log_message('warning', '[PBX] ' . $msg);
            return ['ok' => false, 'socket' => null, 'error' => $msg];
        }

        stream_set_timeout($socket, $this->config->amiTimeout);
        // Read AMI banner
        @fgets($socket, 1024);

        $loginResp = $this->sendAction($socket, [
            'Action'   => 'Login',
            'Username' => $user,
            'Secret'   => $secret,
            'Events'   => 'off',
        ]);

        if (stripos($loginResp, 'Response: Success') === false) {
            @fclose($socket);
            $msg = 'AMI authentication failed.';
            log_message('warning', '[PBX] ' . $msg);
            return ['ok' => false, 'socket' => null, 'error' => $msg];
        }

        return ['ok' => true, 'socket' => $socket, 'error' => ''];
    }

    /**
     * @param resource $socket
     * @param array<string, string> $headers
     * @param array<string, string> $variables
     */
    private function sendAction($socket, array $headers, array $variables = []): string
    {
        $payload = '';
        foreach ($headers as $k => $v) {
            $cleanVal = str_replace(["\r", "\n"], '', $v);
            $payload .= "{$k}: {$cleanVal}\r\n";
        }
        foreach ($variables as $vk => $vv) {
            $cleanVar = str_replace(["\r", "\n"], '', $vv);
            $payload .= "Variable: {$vk}={$cleanVar}\r\n";
        }
        $payload .= "\r\n";

        @fwrite($socket, $payload);

        $response = '';
        while (! feof($socket)) {
            $line = @fgets($socket, 2048);
            if ($line === false) {
                break;
            }
            $response .= $line;
            if ($line === "\r\n" || $line === "\n") {
                break;
            }
        }

        return $response;
    }
}
