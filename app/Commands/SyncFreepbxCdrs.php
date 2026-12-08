<?php

namespace App\Commands;

use App\Libraries\Freepbx\CdrSyncService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class SyncFreepbxCdrs extends BaseCommand
{
    protected $group       = 'FreePBX';
    protected $name        = 'pbx:sync-cdrs';
    protected $description = 'Synchronizes CDRs from FreePBX GraphQL API into lgu_pbx_call_logs.';
    protected $usage       = 'pbx:sync-cdrs [--from "YYYY-MM-DD HH:MM:SS"]';
    protected $options     = [
        '--from' => 'Optional start timestamp (Asia/Manila) overriding the saved watermark.',
    ];

    public function run(array $params)
    {
        $from = CLI::getOption('from');
        $service = new CdrSyncService();
        $result = $service->sync(is_string($from) ? $from : null);

        if ($result['ok']) {
            CLI::write($result['message'] . " (Missed call events: {$result['missed_events']})", 'green');
            return;
        }

        CLI::error($result['message']);
    }
}
