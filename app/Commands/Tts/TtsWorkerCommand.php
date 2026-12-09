<?php

namespace App\Commands\Tts;

use App\Config\TtsConfig;
use App\Libraries\Tts\AudioStitcherService;
use App\Libraries\Tts\KokoroLocalAdapter;
use App\Libraries\Tts\PiperCliAdapter;
use App\Models\Tts\TtsAuditLogModel;
use App\Models\Tts\TtsGenerationModel;
use App\Models\Tts\TtsJobChunkModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Config\Database;

class TtsWorkerCommand extends BaseCommand
{
    protected $group       = 'TTS';
    protected $name        = 'tts:work';
    protected $description = 'Processes queued TTS synthesis jobs sequentially using SELECT ... FOR UPDATE SKIP LOCKED.';
    protected $usage       = 'tts:work [--sleep 2] [--max-jobs 50]';
    protected $options     = [
        '--sleep'    => 'Seconds to sleep when queue is empty (default: 2).',
        '--max-jobs' => 'Maximum jobs to process before clean exit for supervisor respawn (default: 50).',
    ];

    public function run(array $params)
    {
        $sleepSec = max(1, (int) ($params['sleep'] ?? CLI::getOption('sleep') ?? 2));
        $maxJobs  = max(1, (int) ($params['max-jobs'] ?? CLI::getOption('max-jobs') ?? 50));

        $processed = 0;
        $config    = new TtsConfig();
        $genModel  = new TtsGenerationModel();
        $chunkModel = new TtsJobChunkModel();
        $auditModel = new TtsAuditLogModel();
        $stitcher  = new AudioStitcherService($config);

        CLI::write("TTS Worker started (sleep={$sleepSec}s, max-jobs={$maxJobs}).", 'green');

        while ($processed < $maxJobs) {
            $this->updateHeartbeat($processed);
            $this->recoverStaleJobs();

            $job = $this->claimNextJob();
            if ($job === null) {
                sleep($sleepSec);
                continue;
            }

            $processed++;
            $genId = (int) $job['id'];
            $uuid  = (string) $job['uuid'];
            CLI::write("[{$processed}/{$maxJobs}] Claimed job {$uuid} ({$job['total_chunks']} chunks)...", 'yellow');

            $tmpDir = $config->getTmpPath() . DIRECTORY_SEPARATOR . $uuid;
            if (! is_dir($tmpDir)) {
                @mkdir($tmpDir, 0775, true);
            }

            $metaParams = json_decode((string) ($job['error_message'] ?? '{}'), true);
            if (! is_array($metaParams)) {
                $metaParams = [];
            }
            $speechRate    = (float) ($metaParams['speech_rate'] ?? 1.0);
            $pitchShift    = (float) ($metaParams['pitch_shift'] ?? 0.0);
            $tailPaddingMs = (int) ($metaParams['tail_padding_ms'] ?? 250);
            $loudnorm      = (bool) ($metaParams['loudnorm'] ?? true);

            $adapter = $job['engine_driver'] === 'piper'
                ? new PiperCliAdapter($config)
                : new KokoroLocalAdapter($config, new PiperCliAdapter($config));

            $chunks       = $chunkModel->getByGeneration($genId);
            $failedReason = null;
            $completedCnt = 0;

            foreach ($chunks as $chunk) {
                // Check cancellation mid-job
                $latest = $genModel->find($genId);
                if ($latest === null || $latest['status'] === 'cancelled') {
                    $failedReason = 'Cancelled by user.';
                    break;
                }

                $chunkId  = (int) $chunk['id'];
                $chunkIdx = (int) $chunk['chunk_index'];
                $wavPath  = $tmpDir . DIRECTORY_SEPARATOR . sprintf('chunk_%04d.wav', $chunkIdx);

                // Crash resumption: skip chunks already completed with existing WAV
                if ($chunk['status'] === 'completed' && ! empty($chunk['chunk_file_path']) && is_file((string) $chunk['chunk_file_path'])) {
                    $completedCnt++;
                    continue;
                }

                $chunkModel->update($chunkId, ['status' => 'processing', 'updated_at' => date('Y-m-d H:i:s')]);

                $attempts = (int) $chunk['attempt_count'];
                $success  = false;
                $lastErr  = 'Unknown error';

                while ($attempts < 3 && ! $success) {
                    $attempts++;
                    $res = $adapter->synthesize((string) $chunk['chunk_text'], (string) $job['voice_code'], $speechRate, $wavPath);
                    if ($res['success'] && is_file($wavPath)) {
                        $success = true;
                        break;
                    }
                    $lastErr = (string) ($res['error'] ?? 'Synthesis error');
                    sleep(1);
                }

                if (! $success) {
                    $chunkModel->update($chunkId, [
                        'status'        => 'failed',
                        'attempt_count' => $attempts,
                        'updated_at'    => date('Y-m-d H:i:s'),
                    ]);
                    $failedReason = "Chunk #{$chunkIdx} failed after {$attempts} attempts: {$lastErr}";
                    break;
                }

                $chunkModel->update($chunkId, [
                    'status'          => 'completed',
                    'attempt_count'   => $attempts,
                    'chunk_file_path' => $wavPath,
                    'updated_at'      => date('Y-m-d H:i:s'),
                ]);
                $completedCnt++;
                $genModel->update($genId, [
                    'completed_chunks' => $completedCnt,
                    'worker_locked_at' => date('Y-m-d H:i:s'),
                ]);
            }

            if ($failedReason !== null) {
                $latest = $genModel->find($genId);
                if ($latest !== null && $latest['status'] !== 'cancelled') {
                    $genModel->update($genId, [
                        'status'        => 'failed',
                        'error_message' => $failedReason,
                    ]);
                }
                $auditModel->recordEvent($uuid, 'worker.job_failed', null, 'cli_worker', 'tts_generations', $genId, ['error' => $failedReason]);
                $this->rrmdir($tmpDir);
                CLI::error("Job {$uuid} failed: {$failedReason}");
                continue;
            }

            try {
                $freshChunks = $chunkModel->getByGeneration($genId);
                $mastered    = $stitcher->stitchAndMaster(
                    $freshChunks,
                    $uuid,
                    $tmpDir,
                    (string) $job['file_format'],
                    $pitchShift,
                    $tailPaddingMs,
                    $loudnorm
                );

                $genModel->update($genId, [
                    'status'             => 'completed',
                    'completed_chunks'   => count($freshChunks),
                    'file_relative_path' => $mastered['file_relative_path'],
                    'file_size_bytes'    => $mastered['file_size_bytes'],
                    'duration_seconds'   => $mastered['duration_seconds'],
                    'error_message'      => null,
                ]);

                $auditModel->recordEvent(
                    $uuid,
                    'worker.job_completed',
                    null,
                    'cli_worker',
                    'tts_generations',
                    $genId,
                    ['duration' => $mastered['duration_seconds'], 'bytes' => $mastered['file_size_bytes']]
                );

                CLI::write("Job {$uuid} completed ({$mastered['duration_seconds']}s).", 'green');
            } catch (\Throwable $e) {
                $genModel->update($genId, [
                    'status'        => 'failed',
                    'error_message' => 'Stitching failed: ' . $e->getMessage(),
                ]);
                $auditModel->recordEvent($uuid, 'worker.stitch_failed', null, 'cli_worker', 'tts_generations', $genId, ['error' => $e->getMessage()]);
                CLI::error("Job {$uuid} stitch failed: " . $e->getMessage());
            }

            $this->rrmdir($tmpDir);
        }

        CLI::write("TTS Worker reached max-jobs ({$maxJobs}). Exiting cleanly for respawn.", 'cyan');
    }

    private function claimNextJob(): ?array
    {
        $db = Database::connect();
        $db->transStart();

        $sql = "SELECT * FROM tts_generations
                WHERE status = 'queued' AND deleted_at IS NULL
                ORDER BY id ASC
                LIMIT 1
                FOR UPDATE SKIP LOCKED";

        $row = $db->query($sql)->getRowArray();
        if (! is_array($row)) {
            $db->transComplete();
            return null;
        }

        $db->table('tts_generations')
            ->where('id', (int) $row['id'])
            ->update([
                'status'           => 'processing',
                'worker_locked_at' => date('Y-m-d H:i:s'),
                'updated_at'       => date('Y-m-d H:i:s'),
            ]);

        $db->transComplete();

        return $db->transStatus() ? $row : null;
    }

    private function recoverStaleJobs(int $staleAfterSeconds = 300): void
    {
        $db     = Database::connect();
        $cutoff = date('Y-m-d H:i:s', time() - $staleAfterSeconds);

        $staleRows = $db->table('tts_generations')
            ->where('status', 'processing')
            ->where('deleted_at', null)
            ->where('worker_locked_at <', $cutoff)
            ->get()
            ->getResultArray();

        if ($staleRows === []) {
            return;
        }

        $now        = date('Y-m-d H:i:s');
        $auditModel = new TtsAuditLogModel();

        foreach ($staleRows as $row) {
            $genId = (int) $row['id'];
            $uuid  = (string) $row['uuid'];

            $db->table('tts_job_chunks')
                ->where('generation_id', $genId)
                ->where('status', 'processing')
                ->update([
                    'status'     => 'pending',
                    'updated_at' => $now,
                ]);

            $db->table('tts_generations')
                ->where('id', $genId)
                ->where('status', 'processing')
                ->update([
                    'status'           => 'queued',
                    'worker_locked_at' => null,
                    'updated_at'       => $now,
                ]);

            $auditModel->recordEvent(
                $uuid,
                'worker.stale_job_recovered',
                null,
                'cli_worker',
                'tts_generations',
                $genId,
                ['stale_locked_at' => $row['worker_locked_at'] ?? null]
            );

            CLI::write("Recovered stale processing job {$uuid} back to queue.", 'yellow');
        }
    }

    private function updateHeartbeat(int $processed): void
    {
        try {
            cache()->save('tts_worker_heartbeat', [
                'timestamp' => time(),
                'pid'       => getmypid(),
                'processed' => $processed,
            ], 300);
        } catch (\Throwable) {
        }
    }

    private function rrmdir(string $dir): void
    {
        if (! is_dir($dir)) {
            return;
        }
        $items = scandir($dir) ?: [];
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . DIRECTORY_SEPARATOR . $item;
            if (is_dir($path)) {
                $this->rrmdir($path);
            } else {
                @unlink($path);
            }
        }
        @rmdir($dir);
    }
}
