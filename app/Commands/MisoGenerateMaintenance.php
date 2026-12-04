<?php

namespace App\Commands;

use App\Services\Miso\MisoMaintenanceService;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;

class MisoGenerateMaintenance extends BaseCommand
{
    protected $group = 'MISO';
    protected $name = 'miso:generate-pm';
    protected $description = 'Generate due preventive maintenance work orders from active MISO maintenance plans.';

    public function run(array $params)
    {
        $count = (new MisoMaintenanceService())->generateDueWorkOrders();
        CLI::write("Generated {$count} MISO preventive maintenance work order(s).", 'green');
    }
}
