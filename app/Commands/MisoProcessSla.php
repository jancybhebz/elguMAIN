<?php

namespace App\Commands;

use App\Services\Miso\MisoSlaService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class MisoProcessSla extends BaseCommand
{
    protected $group = 'MISO';
    protected $name = 'miso:process-sla';
    protected $description = 'Evaluate active MISO ticket SLAs, send 75%/90% warnings, and escalate breaches.';

    public function run(array $params)
    {
        $summary = (new MisoSlaService())->evaluateAllActiveSlas();
        CLI::write(sprintf(
            'MISO SLA evaluation complete: evaluated=%d, warned_75=%d, warned_90=%d, breached=%d',
            $summary['evaluated'],
            $summary['warned_75'],
            $summary['warned_90'],
            $summary['breached']
        ), 'green');
    }
}
