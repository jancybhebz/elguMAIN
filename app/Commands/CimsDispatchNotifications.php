<?php

namespace App\Commands;

use App\Services\Cims\CimsNotificationService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class CimsDispatchNotifications extends BaseCommand
{
    protected $group = 'CIMS';
    protected $name = 'cims:notifications:dispatch';
    protected $description = 'Send due CIMS email notifications from the encrypted queue.';
    protected $usage = 'cims:notifications:dispatch [limit]';
    protected $arguments = ['limit' => 'Maximum number of queue items to claim (1–100).'];

    public function run(array $params)
    {
        $limit = isset($params[0]) ? (int) $params[0] : 50;
        $result = (new CimsNotificationService())->dispatchPending($limit);
        CLI::write(json_encode($result, JSON_THROW_ON_ERROR), $result['enabled'] ? 'green' : 'yellow');
    }
}
