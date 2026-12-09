<?php

namespace App\Libraries\Tts;

use App\Config\TtsConfig;
use RuntimeException;

class AudioPostProcessor
{
    private TtsConfig $config;

    public function __construct(?TtsConfig $config = null)
    {
        $this->config = $config ?? new TtsConfig();
    }

    /**
     * Masters a single raw WAV file and writes the final output to writable/tts_audio/YYYY/MM/{uuid}.{ext}.
     *
     * @return array{
     *   file_relative_path: string,
     *   file_absolute_path: string,
     *   file_size_bytes: int,
     *   duration_seconds: float
     * }
     */
    public function processSingle(
        string $rawWavPath,
        string $uuid,
        string $format = 'mp3_128',
        float $pitchShift = 0.0,
        int $tailPaddingMs = 250,
        bool $loudnorm = true
    ): array {
        if (! is_file($rawWavPath)) {
            throw new RuntimeException('Source WAV file does not exist: ' . $rawWavPath);
        }

        $target = $this->resolveOutputTarget($uuid, $format);
        $this->masterWavToTarget($rawWavPath, $target['absolute'], $format, $pitchShift, $tailPaddingMs, $loudnorm);

        $probe = $this->probeAudio($target['absolute']);
        $size  = is_file($target['absolute']) ? (int) filesize($target['absolute']) : 0;

        return [
            'file_relative_path' => $target['relative'],
            'file_absolute_path' => $target['absolute'],
            'file_size_bytes'    => $size,
            'duration_seconds'   => round($probe['duration'], 2),
        ];
    }

    /**
     * Generates an exact-duration silent WAV spacer matching sample rate & channel count.
     */
    public function generateSilenceWav(string $outputPath, int $durationMs, int $sampleRate = 24000, int $channels = 1): void
    {
        $ffmpeg = $this->getFfmpegBinary();
        $sec    = number_format(max(10, $durationMs) / 1000.0, 3, '.', '');
        $layout = $channels === 2 ? 'stereo' : 'mono';

        $dir = dirname($outputPath);
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        $cmd = escapeshellarg($ffmpeg)
            . ' -nostdin -hide_banner -y -f lavfi -i ' . escapeshellarg("anullsrc=r={$sampleRate}:cl={$layout}")
            . ' -t ' . escapeshellarg($sec)
            . ' -c:a pcm_s16le ' . escapeshellarg($outputPath);

        $this->runProcess($cmd, 'Failed to generate silence WAV spacer');
    }

    /**
     * Concatenates WAV files listed in $concatListFile via FFmpeg's concat demuxer (-c copy).
     */
    public function concatWavFiles(string $concatListFile, string $mergedWavPath): void
    {
        $ffmpeg = $this->getFfmpegBinary();
        $cmd    = escapeshellarg($ffmpeg)
            . ' -nostdin -hide_banner -y -f concat -safe 0 -i ' . escapeshellarg($concatListFile)
            . ' -c copy ' . escapeshellarg($mergedWavPath);

        $this->runProcess($cmd, 'Failed to concatenate WAV chunks');
    }

    /**
     * Applies pitch shift, tail padding, optional -16 LUFS loudnorm, and final transcoding.
     */
    public function masterWavToTarget(
        string $inputWavPath,
        string $outputPath,
        string $format = 'mp3_128',
        float $pitchShift = 0.0,
        int $tailPaddingMs = 250,
        bool $loudnorm = true
    ): void {
        $ffmpeg = $this->getFfmpegBinary();
        $probe  = $this->probeAudio($inputWavPath);
        $sr     = $probe['sample_rate'] > 0 ? $probe['sample_rate'] : 24000;

        $filters = [];

        if (abs($pitchShift) >= 0.1) {
            $clampedPitch = max(-4.0, min(4.0, $pitchShift));
            $factor       = pow(2.0, $clampedPitch / 12.0);
            $newRate      = (int) round($sr * $factor);
            $atempo       = round(1.0 / $factor, 4);
            $filters[]    = "asetrate={$newRate},aresample={$sr},atempo={$atempo}";
        }

        if ($tailPaddingMs > 0) {
            $padSec    = number_format(min(1000, $tailPaddingMs) / 1000.0, 3, '.', '');
            $filters[] = "apad=pad_dur={$padSec}";
        }

        if ($loudnorm) {
            $filters[] = 'loudnorm=I=-16:TP=-1.5:LRA=11';
        }

        $codecArgs = match ($format) {
            'mp3_192' => '-c:a libmp3lame -b:a 192k -ar 24000 -ac 1',
            'wav_24k' => '-c:a pcm_s16le -ar 24000 -ac 1',
            default   => '-c:a libmp3lame -b:a 128k -ar 24000 -ac 1',
        };

        $filterArg = $filters !== [] ? (' -af ' . escapeshellarg(implode(',', $filters))) : '';

        $cmd = escapeshellarg($ffmpeg)
            . ' -nostdin -hide_banner -y -i ' . escapeshellarg($inputWavPath)
            . $filterArg
            . ' ' . $codecArgs
            . ' ' . escapeshellarg($outputPath);

        $this->runProcess($cmd, 'FFmpeg audio mastering failed');
    }

    /**
     * Probes sample_rate, channels, and duration using FFprobe.
     *
     * @return array{sample_rate: int, channels: int, duration: float}
     */
    public function probeAudio(string $filePath): array
    {
        $ffprobe = $this->config->getFfprobeBinPath();
        $cmd     = escapeshellarg($ffprobe)
            . ' -v error -show_entries stream=sample_rate,channels -show_entries format=duration -of json '
            . escapeshellarg($filePath);

        $result = $this->execRaw($cmd);
        if ($result['exit_code'] === 0) {
            $json = json_decode($result['stdout'], true);
            if (is_array($json)) {
                $stream = $json['streams'][0] ?? [];
                $format = $json['format'] ?? [];
                return [
                    'sample_rate' => (int) ($stream['sample_rate'] ?? 24000),
                    'channels'    => (int) ($stream['channels'] ?? 1),
                    'duration'    => (float) ($format['duration'] ?? 0.0),
                ];
            }
        }

        return [
            'sample_rate' => 24000,
            'channels'    => 1,
            'duration'    => 0.0,
        ];
    }

    /**
     * @return array{relative: string, absolute: string}
     */
    public function resolveOutputTarget(string $uuid, string $format): array
    {
        $ext     = $format === 'wav_24k' ? 'wav' : 'mp3';
        $ym      = date('Y') . '/' . date('m');
        $relPath = $ym . '/' . $uuid . '.' . $ext;

        $baseDir = $this->config->getStoragePath();
        $this->ensureProtectedStorageDir($baseDir);

        $monthDir = $baseDir . DIRECTORY_SEPARATOR . date('Y') . DIRECTORY_SEPARATOR . date('m');
        if (! is_dir($monthDir)) {
            @mkdir($monthDir, 0775, true);
        }

        return [
            'relative' => $relPath,
            'absolute' => $monthDir . DIRECTORY_SEPARATOR . $uuid . '.' . $ext,
        ];
    }

    public function ensureProtectedStorageDir(string $baseDir): void
    {
        if (! is_dir($baseDir)) {
            @mkdir($baseDir, 0775, true);
        }

        $htaccess = $baseDir . DIRECTORY_SEPARATOR . '.htaccess';
        if (! is_file($htaccess)) {
            @file_put_contents($htaccess, "<IfModule mod_authz_core.c>\n    Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n    Deny from all\n</IfModule>\n");
        }
    }

    public function healthCheck(): array
    {
        $ffmpeg = $this->getFfmpegBinary();
        $start  = hrtime(true);
        $res    = $this->execRaw(escapeshellarg($ffmpeg) . ' -version');
        $lat    = round((hrtime(true) - $start) / 1_000_000, 2);

        return [
            'ok'         => $res['exit_code'] === 0,
            'engine'     => 'ffmpeg',
            'latency_ms' => $lat,
            'detail'     => $res['exit_code'] === 0
                ? strtok($res['stdout'], "\n")
                : ('FFmpeg unavailable: ' . trim($res['stderr'])),
        ];
    }

    public function getFfmpegBinary(): string
    {
        return (string) $this->config->getSetting('tts_ffmpeg_bin_path', $this->config->ffmpegBinPath);
    }

    private function runProcess(string $cmd, string $errorPrefix): void
    {
        $res = $this->execRaw($cmd);
        if ($res['exit_code'] !== 0) {
            throw new RuntimeException($errorPrefix . ' (exit ' . $res['exit_code'] . '): ' . trim($res['stderr'] ?: $res['stdout']));
        }
    }

    /**
     * @return array{exit_code: int, stdout: string, stderr: string}
     */
    private function execRaw(string $cmd, int $timeoutSec = 120): array
    {
        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        $proc = @proc_open($cmd, $descriptors, $pipes);
        if (! is_resource($proc)) {
            return ['exit_code' => 127, 'stdout' => '', 'stderr' => 'Unable to execute process'];
        }

        fclose($pipes[0]);
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);

        $stdout   = '';
        $stderr   = '';
        $timedOut = false;
        $start    = microtime(true);
        $open     = [1 => $pipes[1], 2 => $pipes[2]];

        while ($open !== []) {
            if ((microtime(true) - $start) > $timeoutSec) {
                $timedOut = true;
                @proc_terminate($proc);
                break;
            }

            $read   = array_values($open);
            $write  = null;
            $except = null;
            $ready  = @stream_select($read, $write, $except, 1);

            if ($ready === false) {
                break;
            }

            foreach ($read as $pipe) {
                $chunk = fread($pipe, 8192);
                if ($chunk !== false && $chunk !== '') {
                    if ($pipe === $pipes[1]) {
                        $stdout .= $chunk;
                    } else {
                        $stderr .= $chunk;
                    }
                }
                if (feof($pipe)) {
                    $key = array_search($pipe, $open, true);
                    if ($key !== false) {
                        unset($open[$key]);
                    }
                }
            }
        }

        // Drain any trailing buffered bytes before closing pipes
        if (! $timedOut) {
            if (is_resource($pipes[1])) {
                $stdout .= (string) stream_get_contents($pipes[1]);
            }
            if (is_resource($pipes[2])) {
                $stderr .= (string) stream_get_contents($pipes[2]);
            }
        }

        fclose($pipes[1]);
        fclose($pipes[2]);

        $exitCode = proc_close($proc);
        if ($timedOut) {
            return [
                'exit_code' => 124,
                'stdout'    => $stdout,
                'stderr'    => trim($stderr . "\nProcess timed out after {$timeoutSec}s."),
            ];
        }

        return [
            'exit_code' => $exitCode,
            'stdout'    => $stdout,
            'stderr'    => $stderr,
        ];
    }
}
