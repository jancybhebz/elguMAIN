<?php

namespace App\Controllers;

use App\Models\ApplicationModel;
use App\Services\DashboardService;
use App\Services\ExecutiveDashboardService;
use App\Services\Tdms\OperationsPlatformService;
use App\Services\TransactionDocumentService;

class ExecutiveDashboardController extends BaseController
{
    private ExecutiveDashboardService $exec;

    public function __construct()
    {
        $this->exec = new ExecutiveDashboardService();
    }

    public function index()
    {
        $userId = (int) $this->session->get('userID');
        $officeId = (int) ($this->data['user']['office_id'] ?? 0);
        $roleIds = ApplicationModel::resolveSessionRoleIds();
        $mode = $this->exec->resolveAccessMode($roleIds, $this->request->getGet('mode'));

        $filters = [
            'date_from'             => (string) $this->request->getGet('date_from'),
            'date_to'               => (string) $this->request->getGet('date_to'),
            'office_id'             => (string) $this->request->getGet('office_id'),
            'request_type'          => (string) $this->request->getGet('request_type'),
            'service_category'      => (string) $this->request->getGet('service_category'),
            'status'                => (string) $this->request->getGet('status'),
            'priority'              => (string) $this->request->getGet('priority'),
            'assigned_user_id'      => (string) $this->request->getGet('assigned_user_id'),
            'client_classification' => (string) $this->request->getGet('client_classification'),
        ];

        $tdms = new TransactionDocumentService();
        $dashboardService = new DashboardService();
        $user = is_array($this->data['user'] ?? null) ? $this->data['user'] : null;
        $menuCategories = is_array($this->data['MenuCategory'] ?? null) ? $this->data['MenuCategory'] : [];
        $summary = $dashboardService->getSummaryForUser($user, $menuCategories);

        return view('executive_dashboard/index', array_merge($this->data, [
            'title'              => 'Executive & Operations Dashboard',
            'metrics'            => $this->exec->getMetrics($filters, $userId, $officeId, $mode),
            'filters'            => $filters,
            'mode'               => $mode,
            'offices'            => $this->ApplicationModel->getOffices(true),
            'requestTypes'       => $tdms->requestTypes(true),
            'users'              => (new OperationsPlatformService())->listUsers(),
            'firstName'          => $dashboardService->extractFirstName($user),
            'dashboardKpis'      => $summary['kpis'],
            'recentTransactions' => $summary['recentTransactions'],
            'quickActions'       => $summary['quickActions'],
            'defaultLocation'    => DashboardService::DEFAULT_LOCATION_LABEL,
        ]));
    }

    public function data()
    {
        $userId = (int) $this->session->get('userID');
        $officeId = (int) ($this->data['user']['office_id'] ?? 0);
        $roleIds = ApplicationModel::resolveSessionRoleIds();
        $mode = $this->exec->resolveAccessMode($roleIds, $this->request->getGet('mode'));
        return $this->response->setJSON($this->exec->getMetrics($this->request->getGet(), $userId, $officeId, $mode));
    }
}
