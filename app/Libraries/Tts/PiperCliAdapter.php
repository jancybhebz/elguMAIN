<?php

namespace App\Libraries\Tts;

use App\Config\TtsConfig;

class PiperCliAdapter implements TtsEngineInterface
{
    private TtsConfig $config;

    public function __construct(?TtsConfig $config = null)
    {
        $this->config = $config ?? new TtsConfig();
    }

    public function synthesize(string $text, string $voiceCode, float $rate, string $outputWavPath): array
    {
        $binPath   = (string) $this->config->getSetting('tts_piper_bin_path', $this->config->piperBinPath);
        $modelsDir = rtrim((string) $this->config->getSetting('tts_piper_models_dir', $this->config->piperModelsDir), '/\\');

        if (! $this->isBinaryAvailable($binPath)) {
            return [
                'success'     => false,
                'output_path' => $outputWavPath,
                'engine'      => 'piper',
                'voice_code'  => $voiceCode,
                'error'       => 'Piper binary not found or not executable at: ' . $binPath,
            ];
        }

        $safeVoice = preg_replace('/[^a-zA-Z0-9._-]/', '', $voiceCode) ?: 'en_US-lessac-medium';
        $modelPath = $modelsDir . DIRECTORY_SEPARATOR . $safeVoice . '.onnx';
        if (! is_file($modelPath)) {
            return [
                'success'     => false,
                'output_path' => $outputWavPath,
                'engine'      => 'piper',
                'voice_code'  => $safeVoice,
                'error'       => 'Piper ONNX voice model not found: ' . $modelPath,
            ];
        }

        $dir = dirname($outputWavPath);
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }

        // Piper uses length_scale (inverse of speech rate)
        $lengthScale = round(1.0 / max(0.75, min(1.50, $rate)), 3);

        $cmd = escapeshellarg($binPath)
            . ' --model ' . escapeshellarg($modelPath)
            . ' --length_scale ' . escapeshellarg((string) $lengthScale)
            . ' --output_file ' . escapeshellarg($outputWavPath);

        $descriptors = [
            0 => ['pipe', 'r'],
            1 => ['pipe', 'w'],
            2 => ['pipe', 'w'],
        ];

        $process = @proc_open($cmd, $descriptors, $pipes);
        if (! is_resource($process)) {
            return [
                'success'     => false,
                'output_path' => $outputWavPath,
                'engine'      => 'piper',
                'voice_code'  => $safeVoice,
                'error'       => 'Failed to spawn Piper CLI process.',
            ];
        }

        fwrite($pipes[0], $text . "\n");
        fclose($pipes[0]);

        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);

        $stdout   = '';
        $stderr   = '';
        $timedOut = false;
        $start    = microtime(true);
        $open     = [1 => $pipes[1], 2 => $pipes[2]];

        while ($open !== []) {
            if ((microtime(true) - $start) > 120) {
                $timedOut = true;
                @proc_terminate($process);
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

        $exitCode = proc_close($process);
        if ($timedOut) {
            $exitCode = 124;
            $stderr  .= "\nPiper timed out after 120s.";
        }

        if ($exitCode !== 0 || ! is_file($outputWavPath) || filesize($outputWavPath) <= 44) {
            return [
                'success'     => false,
                'output_path' => $outputWavPath,
                'engine'      => 'piper',
                'voice_code'  => $safeVoice,
                'error'       => 'Piper exited with code ' . $exitCode . ': ' . trim((string) $stderr . ' ' . (string) $stdout),
            ];
        }

        return [
            'success'     => true,
            'output_path' => $outputWavPath,
            'engine'      => 'piper',
            'voice_code'  => $safeVoice,
            'failover'    => false,
        ];
    }

    public function listVoices(): array
    {
        $modelsDir = rtrim((string) $this->config->getSetting('tts_piper_models_dir', $this->config->piperModelsDir), '/\\');
        $voices    = [];

        if (is_dir($modelsDir)) {
            $files = glob($modelsDir . DIRECTORY_SEPARATOR . '*.onnx') ?: [];
            foreach ($files as $file) {
                $code     = basename($file, '.onnx');
                $voices[] = [
                    'code'     => $code,
                    'label'    => $code . ' (Piper ONNX)',
                    'language' => 'en-us',
                ];
            }
        }

        if ($voices === []) {
            $voices[] = [
                'code'     => 'en_US-lessac-medium',
                'label'    => 'en_US-lessac-medium (Piper ONNX)',
                'language' => 'en-us',
            ];
        }

        return $voices;
    }

    public function healthCheck(): array
    {
        $binPath   = (string) $this->config->getSetting('tts_piper_bin_path', $this->config->piperBinPath);
        $modelsDir = (string) $this->config->getSetting('tts_piper_models_dir', $this->config->piperModelsDir);
        $start     = hrtime(true);

        $binOk   = $this->isBinaryAvailable($binPath);
        $dirOk   = is_dir($modelsDir);
        $models  = $dirOk ? (glob(rtrim($modelsDir, '/\\') . DIRECTORY_SEPARATOR . '*.onnx') ?: []) : [];
        $ok      = $binOk && $dirOk && count($models) > 0;
        $latency = round((hrtime(true) - $start) / 1_000_000, 2);

        $detail = match (true) {
            ! $binOk => 'Binary missing or not executable: ' . $binPath,
            ! $dirOk => 'Models directory missing: ' . $modelsDir,
            count($models) === 0 => 'No .onnx models found in ' . $modelsDir,
            default  => count($models) . ' ONNX model(s) ready',
        };

        return [
            'ok'         => $ok,
            'engine'     => 'piper',
            'latency_ms' => $latency,
            'detail'     => $detail,
        ];
    }

    private function isBinaryAvailable(string $path): bool
    {
        if ($path === '' || ! is_file($path)) {
            return false;
        }
        if (DIRECTORY_SEPARATOR === '\\' && str_ends_with(strtolower($path), '.exe')) {
            return true;
        }
        return is_executable($path);
    }
}
