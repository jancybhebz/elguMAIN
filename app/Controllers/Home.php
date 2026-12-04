<?php

namespace App\Controllers;

use App\Services\DashboardService;
use CodeIgniter\HTTP\ResponseInterface;

class Home extends BaseController
{
    public function index(): string
    {
        $dashboardService = new DashboardService();
        $user             = is_array($this->data['user'] ?? null) ? $this->data['user'] : null;
        $menuCategories   = is_array($this->data['MenuCategory'] ?? null) ? $this->data['MenuCategory'] : [];
        $summary          = $dashboardService->getSummaryForUser($user, $menuCategories);

        $data = array_merge($this->data, [
            'title'              => 'Dashboard Page',
            'firstName'          => $dashboardService->extractFirstName($user),
            'dashboardKpis'      => $summary['kpis'],
            'recentTransactions' => $summary['recentTransactions'],
            'quickActions'       => $summary['quickActions'],
            'defaultLocation'    => DashboardService::DEFAULT_LOCATION_LABEL,
        ]);

        return view('pages/commons/dashboard', $data);
    }

    public function weather(): ResponseInterface
    {
        $latParam = $this->request->getGet('lat');
        $lonParam = $this->request->getGet('lon');

        $lat = is_numeric($latParam) ? (float) $latParam : null;
        $lon = is_numeric($lonParam) ? (float) $lonParam : null;

        $weather = (new DashboardService())->getWeather($lat, $lon);

        return $this->response->setJSON($weather);
    }
}
