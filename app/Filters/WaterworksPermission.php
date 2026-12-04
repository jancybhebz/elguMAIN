<?php

namespace App\Filters;

use App\Models\ApplicationModel;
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
        $roleIds = ApplicationModel::resolveSessionRoleIds();
        $permission = (string) ($arguments[0] ?? '');
        if ($roleIds === [] || $permission === '') return $this->denied();
        try {
            $allowed = db_connect()->table('waterworks_role_permissions rp')
                ->join('waterworks_permissions p', 'p.id = rp.permission_id')
                ->whereIn('rp.role_id', $roleIds)->where('p.permission_code', $permission)->countAllResults() > 0;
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
