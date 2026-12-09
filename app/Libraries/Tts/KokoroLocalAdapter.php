<?php

namespace App\Libraries\Tts;

use App\Config\TtsConfig;

class KokoroLocalAdapter implements TtsEngineInterface
{
    private TtsConfig $config;
    private ?PiperCliAdapter $fallbackAdapter;

    public function __construct(?TtsConfig $config = null, ?PiperCliAdapter $fallbackAdapter = null)
    {
        $this->config          = $config ?? new TtsConfig();
        $this->fallbackAdapter = $fallbackAdapter;
    }

    public function synthesize(string $text, string $voiceCode, float $rate, string $outputWavPath): array
    {
        $endpoint   = rtrim((string) $this->config->getSetting('tts_kokoro_endpoint', $this->config->kokoroEndpoint), '/');
        $timeoutSec = max(5, (int) $this->config->getSetting('tts_kokoro_timeout_sec', '30'));
        $autoFail   = (string) $this->config->getSetting('tts_auto_failover', '1') === '1';

        $dir = dirname($outputWavPath);
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $payload = json_encode([
            'model'           => 'kokoro',
            'input'           => $text,
            'voice'           => $voiceCode,
            'response_format' => 'wav',
            'speed'           => round(max(0.75, min(1.50, $rate)), 2),
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $ch = curl_init($endpoint . '/v1/audio/speech');
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_POSTFIELDS     => $payload,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 3,
            CURLOPT_TIMEOUT        => $timeoutSec,
            CURLOPT_HTTPHEADER     => [
                'Content-Type: application/json',
                'Accept: audio/wav',
            ],
        ]);

        $body     = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr  = curl_error($ch);
        curl_close($ch);

        if ($body !== false && $httpCode >= 200 && $httpCode < 300 && strlen($body) > 44) {
            if (@file_put_contents($outputWavPath, $body) !== false) {
                return [
                    'success'     => true,
                    'output_path' => $outputWavPath,
                    'engine'      => 'kokoro',
                    'voice_code'  => $voiceCode,
                    'failover'    => false,
                ];
            }
        }

        $errorMsg = $curlErr !== '' ? $curlErr : ('HTTP ' . $httpCode . ' from Kokoro endpoint');
        log_message('warning', '[TTS_KOKORO] Synthesis failed: ' . $errorMsg);

        if ($autoFail) {
            $piper       = $this->fallbackAdapter ?? new PiperCliAdapter($this->config);
            $piperVoices = $piper->listVoices();
            $fallbackVoice = $piperVoices[0]['code'] ?? 'en_US-lessac-medium';

            $fallbackResult = $piper->synthesize($text, $fallbackVoice, $rate, $outputWavPath);
            if ($fallbackResult['success']) {
                $fallbackResult['failover'] = true;
                return $fallbackResult;
            }

            return [
                'success'     => false,
                'output_path' => $outputWavPath,
                'engine'      => 'piper',
                'voice_code'  => $fallbackVoice,
                'failover'    => true,
                'error'       => 'Kokoro failed (' . $errorMsg . ') and Piper fallback failed (' . ($fallbackResult['error'] ?? 'unknown') . ').',
            ];
        }

        return [
            'success'     => false,
            'output_path' => $outputWavPath,
            'engine'      => 'kokoro',
            'voice_code'  => $voiceCode,
            'failover'    => false,
            'error'       => $errorMsg,
        ];
    }

    public function listVoices(): array
    {
        $endpoint = rtrim((string) $this->config->getSetting('tts_kokoro_endpoint', $this->config->kokoroEndpoint), '/');

        $ch = curl_init($endpoint . '/v1/audio/voices');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 2,
            CURLOPT_TIMEOUT        => 4,
            CURLOPT_HTTPHEADER     => ['Accept: application/json'],
        ]);
        $body     = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if (is_string($body) && $httpCode >= 200 && $httpCode < 300) {
            $decoded = json_decode($body, true);
            $voices  = $decoded['voices'] ?? $decoded['data'] ?? $decoded;
            if (is_array($voices) && $voices !== []) {
                $list = [];
                foreach ($voices as $v) {
                    $code = is_string($v) ? $v : (string) ($v['id'] ?? $v['name'] ?? '');
                    if ($code !== '') {
                        $list[] = [
                            'code'     => $code,
                            'label'    => ucwords(str_replace(['_', '-'], ' ', $code)),
                            'language' => str_starts_with($code, 'b') ? 'en-gb' : 'en-us',
                        ];
                    }
                }
                if ($list !== []) {
                    return $list;
                }
            }
        }

        return [
            ['code' => 'af_heart',   'label' => 'Heart (Female US)',   'language' => 'en-us'],
            ['code' => 'af_bella',   'label' => 'Bella (Female US)',   'language' => 'en-us'],
            ['code' => 'af_sarah',   'label' => 'Sarah (Female US)',   'language' => 'en-us'],
            ['code' => 'am_michael', 'label' => 'Michael (Male US)',   'language' => 'en-us'],
            ['code' => 'am_adam',    'label' => 'Adam (Male US)',      'language' => 'en-us'],
            ['code' => 'bf_emma',    'label' => 'Emma (Female UK)',    'language' => 'en-gb'],
            ['code' => 'bm_george',  'label' => 'George (Male UK)',    'language' => 'en-gb'],
        ];
    }

    public function healthCheck(): array
    {
        $endpoint = rtrim((string) $this->config->getSetting('tts_kokoro_endpoint', $this->config->kokoroEndpoint), '/');
        $start    = hrtime(true);

        $ch = curl_init($endpoint . '/v1/audio/voices');
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT => 2,
            CURLOPT_TIMEOUT        => 4,
        ]);
        $body     = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err      = curl_error($ch);
        curl_close($ch);

        $latencyMs = round((hrtime(true) - $start) / 1_000_000, 2);
        $ok        = ($body !== false && $httpCode >= 200 && $httpCode < 400);

        return [
            'ok'         => $ok,
            'engine'     => 'kokoro',
            'latency_ms' => $latencyMs,
            'detail'     => $ok ? ('Online at ' . $endpoint) : ($err !== '' ? $err : 'HTTP ' . $httpCode),
        ];
    }
}
