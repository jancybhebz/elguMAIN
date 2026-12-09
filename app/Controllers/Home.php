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
        $role             = $user['role_ids'] ?? (session()->get('roles') ?? (int) ($user['role'] ?? session()->get('role') ?? 0));
        $moduleGroups     = $dashboardService->buildAllowedModuleGroups($menuCategories, $role);
        $accessible       = [];
        foreach ($moduleGroups as $group) {
            foreach ($group['modules'] as $module) {
                $slug = strtolower(trim((string) ($module['slug'] ?? '')));
                if ($slug !== '') {
                    $accessible[$slug] = true;
                }
            }
        }

        $totalModules = 0;
        $statusSummary = [
            'operational'    => 0,
            'partial'        => 0,
            'in_development' => 0,
            'not_deployed'   => 0,
        ];
        foreach ($moduleGroups as $group) {
            $totalModules += count($group['modules']);
            foreach ($group['modules'] as $module) {
                $code = $module['status']['code'] ?? 'not_deployed';
                if (isset($statusSummary[$code])) {
                    $statusSummary[$code]++;
                }
            }
        }

        $data = array_merge($this->data, [
            'title'              => 'Module Workspace',
            'firstName'          => $dashboardService->extractFirstName($user),
            'moduleGroups'       => $moduleGroups,
            'totalModules'       => $totalModules,
            'statusSummary'      => $statusSummary,
            'hasExecutiveAccess' => isset($accessible['executive-dashboard']),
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
