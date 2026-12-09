<?php

namespace App\Libraries\Freepbx;

use App\Config\TtsConfig;
use App\Libraries\Tts\KokoroLocalAdapter;
use App\Libraries\Tts\PiperCliAdapter;
use App\Libraries\Tts\TextChunkerService;
use App\Models\PbxSettingModel;
use App\Models\PbxTtsPromptModel;
use App\Models\Tts\TtsGenerationModel;
use Config\Services;

class TtsSynthesizerService
{
    private PbxSettingModel $settings;
    private PbxTtsPromptModel $prompts;

    private const LGU_ACRONYMS = [
        'MDRRMO', 'BPLO', 'MSWDO', 'MHO', 'MISO', 'ARTA', 'BFP', 'PNP', 'DILG', 'DSWD', 'SB', 'LGU', 'RHU',
    ];

    private const LOCAL_LEXICON = [
        'Paete'      => 'Pah-eh-teh',
        'Quinale'    => 'Kee-nah-leh',
        'Maytoong'   => 'May-toh-ong',
        'Bagumbayan' => 'Bah-goom-bah-yahn',
        'Bangkusay'  => 'Bahng-koo-sai',
        'Ibaba'      => 'Ee-bah-bah',
        'Ilaya'      => 'Ee-lah-yah',
        'Ermita'     => 'Ehr-mee-tah',
    ];

    public function __construct(?PbxSettingModel $settings = null, ?PbxTtsPromptModel $prompts = null)
    {
        $this->settings = $settings ?? new PbxSettingModel();
        $this->prompts  = $prompts ?? new PbxTtsPromptModel();
    }

    /**
     * Compiles raw script into W3C SSML (<speak>) applying Philippine telephony pronunciation rules.
     */
    public function compileSsml(string $rawScript, float $speakingRate = 0.95): string
    {
        $ratePct = max(50, min(150, (int) round($speakingRate * 100))) . '%';
        $text = htmlspecialchars(trim($rawScript), ENT_XML1 | ENT_COMPAT, 'UTF-8');

        // 1. Philippine phone numbers & ARTA tracking IDs -> say-as digits
        $text = preg_replace_callback(
            '/(\+?639\d{9}|09\d{2}[\-\s]?\d{3}[\-\s]?\d{4}|\(0\d{1,2}\)\s*\d{3}[\-\s]?\d{4}|ARTA-\d{4,}|\b\d{4,}-\d{2,}\b)/i',
            static function (array $m): string {
                $clean = preg_replace('/[^\dA-Za-z]/', '', $m[0]) ?? $m[0];
                return '<say-as interpret-as="digits">' . $clean . '</say-as>';
            },
            $text
        ) ?? $text;

        // 2. LGU acronyms -> say-as characters
        $acronymPattern = '/\b(' . implode('|', self::LGU_ACRONYMS) . ')\b/';
        $text = preg_replace(
            $acronymPattern,
            '<say-as interpret-as="characters">$1</say-as>',
            $text
        ) ?? $text;

        // 3. Local Paete place names -> <sub> alias
        foreach (self::LOCAL_LEXICON as $word => $alias) {
            $text = preg_replace(
                '/\b' . preg_quote($word, '/') . '\b/i',
                '<sub alias="' . $alias . '">' . $word . '</sub>',
                $text
            ) ?? $text;
        }

        // 4. IVR option pauses ("Press 1", "Pindutin ang 1", etc.)
        $text = preg_replace(
            '/(Press\s+\d|Pindutin\s+ang\s+\d)/i',
            '<break time="450ms"/>$1',
            $text
        ) ?? $text;

        // 5. Sentence pauses
        $text = preg_replace('/([.!?])\s+/', '$1 <break time="350ms"/>', $text) ?? $text;

        return sprintf(
            "<speak>\n  <break time=\"500ms\"/>\n  <prosody rate=\"%s\">%s</prosody>\n  <break time=\"500ms\"/>\n</speak>",
            $ratePct,
            $text
        );
    }

    /**
     * Computes deterministic SHA-256 hash for caching/staleness detection.
     */
    public function computeTextHash(string $compiledSsml, string $language, string $voice, float $rate): string
    {
        $engine = (string) $this->settings->getValue('tts_engine', 'voice_studio');
        return hash('sha256', implode('|', [$engine, $language, $voice, number_format($rate, 2), $compiledSsml]));
    }

    /**
     * Synthesizes a TTS prompt record into writable/pbx_tts_cache/<slug>.wav (16-bit PCM mono 8000 Hz).
     *
     * @return array{ok: bool, cache_path: ?string, ssml: string, message: string}
     */
    public function synthesizePrompt(int $promptId): array
    {
        $prompt = $this->prompts->find($promptId);
        if ($prompt === null) {
            return ['ok' => false, 'cache_path' => null, 'ssml' => '', 'message' => 'TTS prompt not found.'];
        }

        $rate     = (float) ($prompt['speaking_rate'] ?? 0.95);
        $language = (string) ($prompt['language_code'] ?? $this->settings->getValue('tts_default_language', 'fil-PH'));
        $voice    = (string) ($prompt['voice_id'] ?: $this->settings->getValue('tts_default_voice', 'af_heart'));
        $ssml     = $this->compileSsml((string) $prompt['raw_script'], $rate);
        $hash     = $this->computeTextHash($ssml, $language, $voice, $rate);

        $cacheDir = WRITEPATH . 'pbx_tts_cache' . DIRECTORY_SEPARATOR;
        if (! is_dir($cacheDir)) {
            @mkdir($cacheDir, 0775, true);
        }

        $slug = preg_replace('/[^a-z0-9_\-]/i', '_', (string) $prompt['prompt_slug']) ?: ('prompt_' . $promptId);
        $targetWav = $cacheDir . $slug . '.wav';
        $relativeCache = 'writable/pbx_tts_cache/' . $slug . '.wav';

        $engine = (string) $this->settings->getValue('tts_engine', 'voice_studio');

        try {
            $rawAudio = $this->invokeEngine($engine, $ssml, (string) $prompt['raw_script'], $language, $voice, $rate, $targetWav);
            if ($rawAudio['ok']) {
                $this->prompts->update($promptId, [
                    'compiled_ssml'    => $ssml,
                    'text_hash'        => $hash,
                    'local_cache_path' => $relativeCache,
                    'deploy_status'    => 'synthesized',
                    'last_error'       => null,
                ]);
                return ['ok' => true, 'cache_path' => $relativeCache, 'ssml' => $ssml, 'message' => $rawAudio['message']];
            }

            $this->prompts->update($promptId, [
                'compiled_ssml' => $ssml,
                'text_hash'     => $hash,
                'deploy_status' => 'failed',
                'last_error'    => substr($rawAudio['message'], 0, 250),
            ]);
            return ['ok' => false, 'cache_path' => null, 'ssml' => $ssml, 'message' => $rawAudio['message']];
        } catch (\Throwable $e) {
            log_message('error', '[PBX_TTS] Synthesis exception: ' . $e->getMessage());
            $this->prompts->update($promptId, [
                'compiled_ssml' => $ssml,
                'text_hash'     => $hash,
                'deploy_status' => 'failed',
                'last_error'    => substr($e->getMessage(), 0, 250),
            ]);
            return ['ok' => false, 'cache_path' => null, 'ssml' => $ssml, 'message' => $e->getMessage()];
        }
    }

    /**
     * Imports a completed audio file from Voice Synthesis Studio into writable/pbx_tts_cache/<slug>.wav.
     *
     * @return array{ok: bool, cache_path: ?string, message: string}
     */
    public function importFromStudioGeneration(int $promptId, int $generationId): array
    {
        $prompt = $this->prompts->find($promptId);
        if ($prompt === null) {
            return ['ok' => false, 'cache_path' => null, 'message' => 'PBX TTS prompt not found.'];
        }

        if (! class_exists(TtsGenerationModel::class) || ! class_exists(TtsConfig::class)) {
            return ['ok' => false, 'cache_path' => null, 'message' => 'Voice Synthesis Studio models are not available.'];
        }

        $gen = (new TtsGenerationModel())->find($generationId);
        if ($gen === null || empty($gen['file_relative_path'])) {
            return ['ok' => false, 'cache_path' => null, 'message' => 'Voice Synthesis Studio generation not found or incomplete.'];
        }

        $studioCfg = new TtsConfig();
        $srcPath = $studioCfg->getStoragePath() . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, (string) $gen['file_relative_path']);
        if (! is_file($srcPath)) {
            return ['ok' => false, 'cache_path' => null, 'message' => 'Source audio file missing in Voice Synthesis Studio storage.'];
        }

        $cacheDir = WRITEPATH . 'pbx_tts_cache' . DIRECTORY_SEPARATOR;
        if (! is_dir($cacheDir)) {
            @mkdir($cacheDir, 0775, true);
        }

        $slug = preg_replace('/[^a-z0-9_\-]/i', '_', (string) $prompt['prompt_slug']) ?: ('prompt_' . $promptId);
        $targetWav = $cacheDir . $slug . '.wav';
        $relativeCache = 'writable/pbx_tts_cache/' . $slug . '.wav';

        $this->transcodeToAsteriskWav($srcPath, $targetWav);
        if (! is_file($targetWav)) {
            return ['ok' => false, 'cache_path' => null, 'message' => 'Failed converting Voice Studio audio to Asterisk 8kHz WAV.'];
        }

        $this->prompts->update($promptId, [
            'local_cache_path' => $relativeCache,
            'deploy_status'    => 'synthesized',
            'last_error'       => null,
        ]);

        return [
            'ok'         => true,
            'cache_path' => $relativeCache,
            'message'    => 'Imported Voice Synthesis Studio audio (' . ($gen['voice_code'] ?? 'studio') . ') and prepared 8kHz WAV.',
        ];
    }

    /**
     * @return array{ok: bool, message: string}
     */
    private function invokeEngine(
        string $engine,
        string $ssml,
        string $plainText,
        string $language,
        string $voice,
        float $rate,
        string $targetWav
    ): array {
        $endpoint  = trim((string) $this->settings->getValue('tts_api_endpoint', ''));
        $apiKey    = (string) $this->settings->getValue('tts_api_key', '');
        $timeout   = max(4, (int) $this->settings->getValue('http_timeout', 4));
        $verifySsl = (bool) $this->settings->getValue('verify_ssl', false);

        // 1. Voice Synthesis Studio (Kokoro Local + Piper CLI failover)
        if ($engine === 'voice_studio' && class_exists(TtsConfig::class) && class_exists(KokoroLocalAdapter::class)) {
            $studioCfg = new TtsConfig();
            $normalizedText = $plainText;
            if (class_exists(TextChunkerService::class)) {
                $userId = (int) (session()->get('userID') ?? 0);
                $norm = (new TextChunkerService())->normalizeText($plainText, $userId > 0 ? $userId : null);
                $normalizedText = (string) ($norm['normalized_text'] ?? $plainText);
            }

            $piper = new PiperCliAdapter($studioCfg);
            $kokoro = new KokoroLocalAdapter($studioCfg, $piper);
            $rawStudioWav = $targetWav . '.studio.wav';
            $studioVoice = $voice !== '' ? $voice : 'af_heart';

            $res = $kokoro->synthesize($normalizedText, $studioVoice, $rate, $rawStudioWav);
            if (! empty($res['success']) && is_file($rawStudioWav)) {
                $this->transcodeToAsteriskWav($rawStudioWav, $targetWav);
                if (is_file($rawStudioWav) && $rawStudioWav !== $targetWav) {
                    @unlink($rawStudioWav);
                }
                $usedEngine = (string) ($res['engine'] ?? 'kokoro');
                return ['ok' => true, 'message' => "Synthesized via Voice Synthesis Studio ({$usedEngine}) and transcoded to 8kHz PCM WAV."];
            }

            return ['ok' => false, 'message' => 'Voice Synthesis Studio failed: ' . (string) ($res['error'] ?? 'Engine unavailable.')];
        }

        if ($engine === 'google_cloud' && $apiKey !== '') {
            $url = $endpoint !== '' ? $endpoint : 'https://texttospeech.googleapis.com/v1/text:synthesize?key=' . urlencode($apiKey);
            $client = Services::curlrequest(['timeout' => $timeout, 'verify' => $verifySsl, 'http_errors' => false]);
            $res = $client->post($url, [
                'json' => [
                    'input'       => ['ssml' => $ssml],
                    'voice'       => ['languageCode' => $language, 'name' => $voice],
                    'audioConfig' => ['audioEncoding' => 'LINEAR16', 'sampleRateHertz' => 8000, 'speakingRate' => $rate],
                ],
            ]);
            $body = json_decode((string) $res->getBody(), true);
            if ($res->getStatusCode() === 200 && ! empty($body['audioContent'])) {
                file_put_contents($targetWav, base64_decode((string) $body['audioContent']));
                return ['ok' => true, 'message' => 'Synthesized via Google Cloud TTS (8kHz LINEAR16 WAV).'];
            }
            return ['ok' => false, 'message' => 'Google TTS error: HTTP ' . $res->getStatusCode()];
        }

        if ($engine === 'azure_speech' && $apiKey !== '' && $endpoint !== '') {
            $client = Services::curlrequest(['timeout' => $timeout, 'verify' => $verifySsl, 'http_errors' => false]);
            $res = $client->post($endpoint, [
                'headers' => [
                    'Ocp-Apim-Subscription-Key' => $apiKey,
                    'Content-Type'              => 'application/ssml+xml',
                    'X-Microsoft-OutputFormat'  => 'riff-8khz-16bit-mono-pcm',
                ],
                'body' => $ssml,
            ]);
            if ($res->getStatusCode() === 200) {
                file_put_contents($targetWav, (string) $res->getBody());
                return ['ok' => true, 'message' => 'Synthesized via Azure Speech (8kHz PCM WAV).'];
            }
            return ['ok' => false, 'message' => 'Azure Speech error: HTTP ' . $res->getStatusCode()];
        }

        if ($engine === 'elevenlabs' && $apiKey !== '') {
            $voiceId = $voice !== '' ? $voice : '21m00Tcm4TlvDq8ikWAM';
            $url = $endpoint !== '' ? $endpoint : "https://api.elevenlabs.io/v1/text-to-speech/{$voiceId}";
            $client = Services::curlrequest(['timeout' => $timeout, 'verify' => $verifySsl, 'http_errors' => false]);
            $res = $client->post($url, [
                'headers' => [
                    'xi-api-key'   => $apiKey,
                    'Content-Type' => 'application/json',
                    'Accept'       => 'audio/mpeg',
                ],
                'json' => ['text' => $plainText],
            ]);
            if ($res->getStatusCode() === 200) {
                $mp3 = $targetWav . '.mp3';
                file_put_contents($mp3, (string) $res->getBody());
                $this->transcodeToAsteriskWav($mp3, $targetWav);
                @unlink($mp3);
                return ['ok' => true, 'message' => 'Synthesized via ElevenLabs and transcoded to 8kHz PCM WAV.'];
            }
            return ['ok' => false, 'message' => 'ElevenLabs error: HTTP ' . $res->getStatusCode()];
        }

        // local_piper HTTP sidecar or Voice Studio Piper fallback
        if ($engine === 'local_piper' && $endpoint !== '') {
            $client = Services::curlrequest(['timeout' => $timeout, 'verify' => $verifySsl, 'http_errors' => false]);
            $res = $client->post($endpoint, ['json' => ['text' => $plainText, 'ssml' => $ssml, 'voice' => $voice]]);
            if ($res->getStatusCode() === 200) {
                $raw = $targetWav . '.raw.wav';
                file_put_contents($raw, (string) $res->getBody());
                $this->transcodeToAsteriskWav($raw, $targetWav);
                if ($raw !== $targetWav && file_exists($raw)) {
                    @unlink($raw);
                }
                return ['ok' => true, 'message' => 'Synthesized via local Piper endpoint (8kHz PCM WAV).'];
            }
            return ['ok' => false, 'message' => 'Local Piper endpoint error: HTTP ' . $res->getStatusCode()];
        }

        // Fallback preview placeholder WAV (valid 16-bit PCM mono 8kHz header) when no external TTS engine/key is configured
        $this->writePlaceholderWav($targetWav, 2);
        return [
            'ok'      => true,
            'message' => 'Compiled SSML and generated local 8kHz PCM preview WAV (select Voice Synthesis Studio or configure TTS API key for spoken audio).',
        ];
    }

    private function transcodeToAsteriskWav(string $sourcePath, string $targetWav): void
    {
        $ffmpeg = 'ffmpeg';
        if (class_exists(TtsConfig::class)) {
            $cfgBin = trim((string) (new TtsConfig())->getSetting('tts_ffmpeg_bin_path', 'ffmpeg'));
            if ($cfgBin !== '' && (is_file($cfgBin) || $cfgBin === 'ffmpeg')) {
                $ffmpeg = $cfgBin;
            }
        }

        $cmd = sprintf(
            '%s -y -i %s -ar 8000 -ac 1 -sample_fmt s16 %s 2>&1',
            escapeshellarg($ffmpeg),
            escapeshellarg($sourcePath),
            escapeshellarg($targetWav)
        );
        @exec($cmd, $out, $code);
        if ($code !== 0 || ! file_exists($targetWav)) {
            @copy($sourcePath, $targetWav);
        }
    }

    private function writePlaceholderWav(string $targetWav, int $seconds): void
    {
        $sampleRate = 8000;
        $numSamples = $sampleRate * $seconds;
        $dataSize = $numSamples * 2;
        $header = pack(
            'A4VA4A4VvvVVvvA4V',
            'RIFF',
            36 + $dataSize,
            'WAVE',
            'fmt ',
            16,
            1, // PCM
            1, // mono
            $sampleRate,
            $sampleRate * 2,
            2,
            16,
            'data',
            $dataSize
        );
        file_put_contents($targetWav, $header . str_repeat("\0", $dataSize));
    }
}
