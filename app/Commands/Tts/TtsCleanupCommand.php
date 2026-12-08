<?php

namespace App\Commands\Tts;

use App\Config\TtsConfig;
use App\Models\Tts\TtsAuditLogModel;
use App\Models\Tts\TtsGenerationModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class TtsCleanupCommand extends BaseCommand
{
    protected $group       = 'TTS';
    protected $name        = 'tts:cleanup';
    protected $description = 'Purges orphaned TTS temp directories (>6h) and expired audio binaries per retention policy while preserving audit logs.';
    protected $usage       = 'tts:cleanup [--dry-run]';
    protected $options     = [
        '--dry-run' => 'Preview items to be deleted without modifying files or database records.',
    ];

    public function run(array $params)
    {
        $dryRun        = array_key_exists('dry-run', $params) || CLI::getOption('dry-run') !== null;
        $config        = new TtsConfig();
        $retentionDays = max(1, (int) $config->getSetting('tts_retention_days', '90'));

        CLI::write('TTS Cleanup started' . ($dryRun ? ' [DRY RUN]' : '') . " (retention={$retentionDays} days).", 'cyan');

        // 1. Purge orphaned temp directories older than 6 hours
        $tmpRoot     = $config->getTmpPath();
        $tmpCutoff   = time() - (6 * 3600);
        $purgedTmp   = 0;

        if (is_dir($tmpRoot)) {
            foreach (scandir($tmpRoot) ?: [] as $entry) {
                if ($entry === '.' || $entry === '..') {
                    continue;
                }
                $fullPath = $tmpRoot . DIRECTORY_SEPARATOR . $entry;
                $mtime    = @filemtime($fullPath) ?: time();
                if ($mtime < $tmpCutoff) {
                    $purgedTmp++;
                    CLI::write("  [TMP] Expired: {$fullPath}");
                    if (! $dryRun) {
                        if (is_dir($fullPath)) {
                            $this->rrmdir($fullPath);
                        } else {
                            @unlink($fullPath);
                        }
                    }
                }
            }
        }

        // 2. Prune expired audio binaries & soft-delete expired generations (preserving tts_audit_logs)
        $cutoffDate  = date('Y-m-d H:i:s', time() - ($retentionDays * 86400));
        $genModel    = new TtsGenerationModel();
        $storageRoot = $config->getStoragePath();

        $expired = $genModel
            ->where('created_at <', $cutoffDate)
            ->findAll();

        $prunedAudio = 0;
        foreach ($expired as $row) {
            $rel = (string) ($row['file_relative_path'] ?? '');
            if ($rel !== '') {
                $abs = $storageRoot . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
                if (is_file($abs)) {
                    $prunedAudio++;
                    CLI::write("  [AUDIO] Expired ({$row['uuid']}): {$abs}");
                    if (! $dryRun) {
                        @unlink($abs);
                    }
                }
            }
            if (! $dryRun) {
                $genModel->delete((int) $row['id']);
            }
        }

        if (! $dryRun) {
            (new TtsAuditLogModel())->recordEvent(
                'cleanup-' . date('YmdHis'),
                'cron.cleanup_completed',
                null,
                'cron_cleanup',
                'tts_generations',
                null,
                [
                    'retention_days' => $retentionDays,
                    'purged_tmp'     => $purgedTmp,
                    'pruned_audio'   => $prunedAudio,
                ]
            );
        }

        CLI::write("Cleanup complete: {$purgedTmp} temp item(s), {$prunedAudio} audio file(s). Audit logs preserved.", 'green');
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
