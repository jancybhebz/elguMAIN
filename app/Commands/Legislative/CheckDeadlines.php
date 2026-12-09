<?php

namespace App\Commands\Legislative;

use App\Services\Legislative\WorkflowEngineService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class CheckDeadlines extends BaseCommand
{
    protected $group       = 'Legislative';
    protected $name        = 'legislative:check-deadlines';
    protected $description = 'Checks RA 7160 Mayor (Day 7/11), SP (Day 25/31), and 21-day posting SLA deadlines.';
    protected $usage       = 'legislative:check-deadlines [--dry-run]';
    protected $options     = [
        '--dry-run' => 'Preview SLA warnings and auto-transitions without mutating the database.',
    ];

    public function run(array $params)
    {
        $dryRun = CLI::getOption('dry-run') !== null || in_array('--dry-run', $params, true);

        CLI::write('RA 7160 Legislative SLA Check' . ($dryRun ? ' [DRY RUN]' : ''), 'yellow');

        $report = (new WorkflowEngineService())->processSlaDeadlines($dryRun);

        CLI::write('Mayor Day 7+ Warnings: ' . count($report['mayor_day7_warnings']), 'cyan');
        CLI::write('Mayor Day 11+ Lapsed Into Law: ' . count($report['mayor_day11_lapsed']), 'green');
        CLI::write('SP Day 25+ Warnings: ' . count($report['sp_day25_warnings']), 'cyan');
        CLI::write('SP Day 31+ Valid By Lapse: ' . count($report['sp_day31_lapsed']), 'green');
        CLI::write('Posting 21-Day Milestones Ready: ' . count($report['posting_ready']), 'green');
    }
}
