<?php

namespace App\Libraries\Tts;

use App\Config\TtsConfig;
use RuntimeException;

class AudioStitcherService
{
    private TtsConfig $config;
    private AudioPostProcessor $postProcessor;

    public function __construct(?TtsConfig $config = null, ?AudioPostProcessor $postProcessor = null)
    {
        $this->config        = $config ?? new TtsConfig();
        $this->postProcessor = $postProcessor ?? new AudioPostProcessor($this->config);
    }

    /**
     * Stitches ordered chunk WAVs with exact-duration silent spacers via FFmpeg concat demuxer,
     * then applies pitch shift, tail padding, optional -16 LUFS loudnorm, and final transcoding.
     *
     * @param list<array{chunk_file_path: string, pause_after_ms: int}> $chunks
     * @return array{
     *   file_relative_path: string,
     *   file_absolute_path: string,
     *   file_size_bytes: int,
     *   duration_seconds: float
     * }
     */
    public function stitchAndMaster(
        array $chunks,
        string $uuid,
        string $tmpDir,
        string $format = 'mp3_128',
        float $pitchShift = 0.0,
        int $tailPaddingMs = 250,
        bool $loudnorm = true
    ): array {
        if ($chunks === []) {
            throw new RuntimeException('Cannot stitch empty chunk list.');
        }

        if (! is_dir($tmpDir)) {
            @mkdir($tmpDir, 0775, true);
        }

        $firstChunk = $chunks[0]['chunk_file_path'] ?? '';
        if ($firstChunk === '' || ! is_file($firstChunk)) {
            throw new RuntimeException('First chunk WAV missing: ' . $firstChunk);
        }

        $probe      = $this->postProcessor->probeAudio($firstChunk);
        $sampleRate = $probe['sample_rate'] > 0 ? $probe['sample_rate'] : 24000;
        $channels   = $probe['channels'] > 0 ? $probe['channels'] : 1;

        $concatLines   = [];
        $silenceCache  = [];
        $totalChunks   = count($chunks);

        foreach ($chunks as $idx => $chunk) {
            $wavPath = (string) ($chunk['chunk_file_path'] ?? '');
            if ($wavPath === '' || ! is_file($wavPath)) {
                throw new RuntimeException("Chunk #{$idx} WAV missing at {$wavPath}");
            }

            $concatLines[] = "file '" . $this->escapeConcatPath($wavPath) . "'";

            $pauseMs = (int) ($chunk['pause_after_ms'] ?? 0);
            if ($pauseMs > 0 && $idx < $totalChunks - 1) {
                if (! isset($silenceCache[$pauseMs])) {
                    $silenceWav = $tmpDir . DIRECTORY_SEPARATOR . "silence_{$pauseMs}ms.wav";
                    $this->postProcessor->generateSilenceWav($silenceWav, $pauseMs, $sampleRate, $channels);
                    $silenceCache[$pauseMs] = $silenceWav;
                }
                $concatLines[] = "file '" . $this->escapeConcatPath($silenceCache[$pauseMs]) . "'";
            }
        }

        $listFile = $tmpDir . DIRECTORY_SEPARATOR . 'concat_list.txt';
        file_put_contents($listFile, implode("\n", $concatLines) . "\n");

        $mergedWav = $tmpDir . DIRECTORY_SEPARATOR . 'merged.wav';
        $this->postProcessor->concatWavFiles($listFile, $mergedWav);

        $target = $this->postProcessor->resolveOutputTarget($uuid, $format);
        $this->postProcessor->masterWavToTarget($mergedWav, $target['absolute'], $format, $pitchShift, $tailPaddingMs, $loudnorm);

        $finalProbe = $this->postProcessor->probeAudio($target['absolute']);
        $size       = is_file($target['absolute']) ? (int) filesize($target['absolute']) : 0;

        return [
            'file_relative_path' => $target['relative'],
            'file_absolute_path' => $target['absolute'],
            'file_size_bytes'    => $size,
            'duration_seconds'   => round($finalProbe['duration'], 2),
        ];
    }

    private function escapeConcatPath(string $path): string
    {
        $normalized = str_replace('\\', '/', $path);
        return str_replace("'", "'\\''", $normalized);
    }
}
