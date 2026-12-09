<?php

namespace App\Commands;

use App\Models\Wordpress\WpConfigModel;
use App\Models\Wordpress\WpSyncLogModel;
use App\Models\Wordpress\WpSyncMapModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class WpSyncDigest extends BaseCommand
{
    protected $group       = 'WordPress';
    protected $name        = 'wp:sync-digest';
    protected $description = 'Prunes old WordPress integration logs and emits daily failure summaries for unresolved items.';

    public function run(array $params)
    {
        $configModel   = new WpConfigModel();
        $logModel      = new WpSyncLogModel();
        $mapModel      = new WpSyncMapModel();
        $retentionDays = max(1, (int) $configModel->get('log_retention_days', 90));

        $pruned = $logModel->pruneOlderThanDays($retentionDays);
        CLI::write("Pruned {$pruned} log entries older than {$retentionDays} days.", 'green');

        $failed = $mapModel->getFailedMappings(100);
        if ($failed === []) {
            CLI::write('No unresolved FAILED_* WordPress mappings.', 'green');
            return;
        }

        $count   = count($failed);
        $summary = [];
        foreach ($failed as $row) {
            $summary[] = sprintf(
                '%s#%s (%s, retries=%d)',
                (string) $row['lgu_module'],
                (string) $row['lgu_record_id'],
                (string) $row['sync_state'],
                (int) $row['retry_count']
            );
        }

        $message = "[WP_SYNC_DIGEST] {$count} unresolved failed WordPress sync mapping(s): " . implode('; ', $summary);
        log_message('warning', $message);
        CLI::write($message, 'yellow');
    }
}
