<?php

namespace App\Commands;

use App\Services\BusinessComplianceNoticeService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class BploProcessComplianceAlerts extends BaseCommand
{
    protected $group = 'BPLO';
    protected $name = 'bplo:process-compliance-alerts';
    protected $description = 'Send 3-day pre-deadline compliance reminders and flag overdue BPLO notices for escalation.';
    protected $usage = 'bplo:process-compliance-alerts';

    public function run(array $params)
    {
        $result = (new BusinessComplianceNoticeService())->processAutomatedAlerts();
        CLI::write(json_encode($result, JSON_THROW_ON_ERROR), 'green');
    }
}
