<?php

namespace App\Config;

use CodeIgniter\Config\BaseConfig;

class TtsConfig extends BaseConfig
{
    public const CACHE_KEY = 'tts_global_settings';
    public const CACHE_TTL = 300;

    /**
     * .env overridable properties (prefix: tts.*)
     */
    public string $kokoroEndpoint  = 'http://127.0.0.1:8880';
    public string $piperBinPath    = '/opt/piper/piper';
    public string $piperModelsDir  = '/opt/piper/voices';
    public string $ffmpegBinPath   = '/usr/bin/ffmpeg';
    public string $ffprobeBinPath  = '';
    public string $storageDir      = '';
    public string $allowedBridgeHosts = '';

    /**
     * Fallback defaults when DB settings are not yet seeded.
     *
     * @var array<string, string>
     */
    public array $defaults = [
        'tts_primary_engine'       => 'kokoro',
        'tts_fallback_engine'      => 'piper',
        'tts_auto_failover'        => '1',
        'tts_kokoro_endpoint'      => 'http://127.0.0.1:8880',
        'tts_kokoro_timeout_sec'   => '30',
        'tts_piper_bin_path'       => '/opt/piper/piper',
        'tts_piper_models_dir'     => '/opt/piper/voices',
        'tts_ffmpeg_bin_path'      => '/usr/bin/ffmpeg',
        'tts_default_format'       => 'mp3_128',
        'tts_default_loudnorm'     => '1',
        'tts_sync_threshold_chars' => '400',
        'tts_chunk_target_chars'   => '380',
        'tts_max_request_chars'    => '25000',
        'tts_default_daily_quota'  => '50000',
        'tts_retention_days'       => '90',
    ];

    public function __construct()
    {
        parent::__construct();

        // Apply environment overrides if provided
        $envMap = [
            'tts.kokoroEndpoint'     => 'kokoroEndpoint',
            'tts.piperBinPath'       => 'piperBinPath',
            'tts.piperModelsDir'     => 'piperModelsDir',
            'tts.ffmpegBinPath'      => 'ffmpegBinPath',
            'tts.ffprobeBinPath'     => 'ffprobeBinPath',
            'tts.storageDir'         => 'storageDir',
            'tts.allowedBridgeHosts' => 'allowedBridgeHosts',
        ];

        foreach ($envMap as $envKey => $prop) {
            $val = env($envKey);
            if ($val !== null && $val !== '') {
                $this->{$prop} = (string) $val;
            }
        }

        if ($this->storageDir === '') {
            $this->storageDir = rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . 'tts_audio';
        }
    }

    /**
     * Returns merged settings: defaults -> .env -> DB tts_settings (runtime precedence), cached via CI4 Cache.
     *
     * @return array<string, string>
     */
    public function getRuntimeSettings(): array
    {
        $base = array_merge($this->defaults, [
            'tts_kokoro_endpoint'  => $this->kokoroEndpoint,
            'tts_piper_bin_path'   => $this->piperBinPath,
            'tts_piper_models_dir' => $this->piperModelsDir,
            'tts_ffmpeg_bin_path'  => $this->ffmpegBinPath,
        ]);

        try {
            $cache  = cache();
            $cached = $cache->get(self::CACHE_KEY);
            if (is_array($cached) && $cached !== []) {
                return array_merge($base, $cached);
            }

            $db = \Config\Database::connect();
            if ($db->tableExists('tts_settings')) {
                $rows = $db->table('tts_settings')->select('setting_key, setting_value')->get()->getResultArray();
                $dbSettings = [];
                foreach ($rows as $row) {
                    $key = (string) ($row['setting_key'] ?? '');
                    if ($key !== '') {
                        $dbSettings[$key] = (string) ($row['setting_value'] ?? '');
                    }
                }
                if ($dbSettings !== []) {
                    $cache->save(self::CACHE_KEY, $dbSettings, self::CACHE_TTL);
                    return array_merge($base, $dbSettings);
                }
            }
        } catch (\Throwable $e) {
            log_message('warning', '[TTS] Failed to load runtime settings from DB/Cache: ' . $e->getMessage());
        }

        return $base;
    }

    public function getSetting(string $key, ?string $default = null): ?string
    {
        $settings = $this->getRuntimeSettings();
        return $settings[$key] ?? $default;
    }

    public function invalidateCache(): void
    {
        try {
            cache()->delete(self::CACHE_KEY);
        } catch (\Throwable) {
        }
    }

    public function getStoragePath(): string
    {
        return rtrim(str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $this->storageDir), DIRECTORY_SEPARATOR);
    }

    public function getTmpPath(): string
    {
        return rtrim(WRITEPATH, '/\\') . DIRECTORY_SEPARATOR . 'tts_tmp';
    }

    /**
     * Derives ffprobe binary path from configured ffmpeg path when not explicitly set.
     */
    public function getFfprobeBinPath(): string
    {
        if ($this->ffprobeBinPath !== '') {
            return $this->ffprobeBinPath;
        }

        $ffmpeg = (string) $this->getSetting('tts_ffmpeg_bin_path', $this->ffmpegBinPath);
        if (preg_match('/ffmpeg(\.exe)?$/i', $ffmpeg, $m)) {
            $ext = $m[1] ?? '';
            return preg_replace('/ffmpeg(\.exe)?$/i', 'ffprobe' . $ext, $ffmpeg) ?? 'ffprobe';
        }

        return DIRECTORY_SEPARATOR === '\\' ? 'ffprobe.exe' : 'ffprobe';
    }

    /**
     * @return list<string>
     */
    public function getAllowedBridgeHosts(): array
    {
        $raw = trim($this->allowedBridgeHosts);
        if ($raw === '') {
            return [];
        }

        return array_values(array_filter(array_map(
            static fn (string $h): string => strtolower(trim($h)),
            explode(',', $raw)
        )));
    }
}
