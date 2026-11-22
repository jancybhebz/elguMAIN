<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class WaterworksPermission implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (! filter_var(env('WATERWORKS_ENABLED', true), FILTER_VALIDATE_BOOLEAN)) {
            return service('response')->setStatusCode(404)->setBody('Waterworks module is unavailable.');
        }
        $roleId = (int) session()->get('role');
        $permission = (string) ($arguments[0] ?? '');
        if ($roleId < 1 || $permission === '') return $this->denied();
        try {
            $allowed = db_connect()->table('waterworks_role_permissions rp')
                ->join('waterworks_permissions p', 'p.id = rp.permission_id')
                ->where('rp.role_id', $roleId)->where('p.permission_code', $permission)->countAllResults() > 0;
        } catch (\Throwable) {
            $allowed = false;
        }
        return $allowed ? null : $this->denied();
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null) {}

    private function denied()
    {
        return service('response')->setStatusCode(403)->setBody(view('pages/commons/forbidden'));
    }
}
