<?php

namespace App\Commands;

use App\Libraries\Wordpress\SyncDispatcher;
use App\Models\Wordpress\WpConfigModel;
use App\Models\Wordpress\WpSyncMapModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Config\Database;

class WpSyncWorker extends BaseCommand
{
    protected $group       = 'WordPress';
    protected $name        = 'wp:sync-worker';
    protected $description = 'Processes due WordPress integration queue items in FIFO batches with a non-blocking mutex lock.';

    public function run(array $params)
    {
        $db       = Database::connect();
        $lockName = 'lgu_wp_sync_worker';

        $lockRow = $db->query('SELECT GET_LOCK(?, 0) AS acquired', [$lockName])->getRowArray();
        if ((int) ($lockRow['acquired'] ?? 0) !== 1) {
            CLI::write('Another wp:sync-worker instance is already running. Exiting.', 'yellow');
            return;
        }

        try {
            $configModel = new WpConfigModel();
            if (! $configModel->isGlobalSyncEnabled()) {
                CLI::write('WordPress integration is globally disabled.', 'yellow');
                return;
            }

            if ($configModel->isCircuitBreakerTripped()) {
                CLI::error('Circuit breaker is tripped. Reset it in System Preferences > WordPress before resuming.');
                return;
            }

            $batchSize  = max(1, (int) $configModel->get('worker_batch_size', 20));
            $mapModel   = new WpSyncMapModel();
            $dispatcher = new SyncDispatcher($configModel, $mapModel);

            $dueRows = $mapModel->pollDueQueue($batchSize);
            if ($dueRows === []) {
                CLI::write('No due WordPress sync items in queue.', 'green');
                return;
            }

            $synced = 0;
            $failed = 0;
            foreach ($dueRows as $mapping) {
                $ok = $dispatcher->dispatchMapping($mapping, [], false, 'cli:wp:sync-worker');
                if ($ok) {
                    $synced++;
                } else {
                    $failed++;
                }

                if ($configModel->isCircuitBreakerTripped()) {
                    CLI::error('Circuit breaker tripped during batch; stopping early.');
                    break;
                }
            }

            CLI::write("WordPress sync batch complete: {$synced} synced, {$failed} failed.", $failed > 0 ? 'yellow' : 'green');
        } finally {
            $db->query('SELECT RELEASE_LOCK(?)', [$lockName]);
        }
    }
}
