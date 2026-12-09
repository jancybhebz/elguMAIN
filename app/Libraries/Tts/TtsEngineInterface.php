<?php

namespace App\Libraries\Tts;

interface TtsEngineInterface
{
    /**
     * Synthesizes text into an uncompressed WAV file at $outputWavPath.
     *
     * @return array{
     *   success: bool,
     *   output_path: string,
     *   engine: string,
     *   voice_code: string,
     *   failover?: bool,
     *   error?: string
     * }
     */
    public function synthesize(string $text, string $voiceCode, float $rate, string $outputWavPath): array;

    /**
     * Lists available voice identifiers and labels for this engine.
     *
     * @return list<array{code: string, label: string, language: string}>
     */
    public function listVoices(): array;

    /**
     * Probes local engine availability and returns diagnostic telemetry.
     *
     * @return array{ok: bool, engine: string, latency_ms: float, detail: string}
     */
    public function healthCheck(): array;
}
