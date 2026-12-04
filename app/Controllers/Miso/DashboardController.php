<?php

namespace App\Controllers\Miso;

use App\Services\Miso\MisoReportService;
use App\Services\Miso\MisoTicketService;

class DashboardController extends BaseMisoController
{
    public function index()
    {
        $svc = new MisoTicketService();
        $reports = new MisoReportService();

        return $this->renderMiso('miso/dashboard/admin', 'MISO Service Desk', [
            'summary' => $svc->adminDashboard(),
            'performance' => $reports->performanceSummary(),
            'lookups' => $svc->lookups(),
        ]);
    }

    public function myDashboard()
    {
        $svc = new MisoTicketService();
        $perms = $this->misoPermissions();

        return $this->renderMiso('miso/dashboard/employee', 'My IT Service Requests', [
            'summary' => $svc->employeeDashboard($this->actorId(), $this->actorOfficeId(), $perms),
            'lookups' => $svc->lookups(),
        ]);
    }
}
