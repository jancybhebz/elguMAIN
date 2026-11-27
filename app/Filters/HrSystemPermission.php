<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class HrSystemPermission implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $roleId = (int) session()->get('role');
        $permission = (string) ($arguments[0] ?? '');
        if ($roleId < 1 || $permission === '') {
            return $this->denied();
        }

        try {
            $allowed = db_connect()->table('hr_system_role_permissions rp')
                ->join('hr_system_permissions p', 'p.id = rp.permission_id')
                ->where('rp.role_id', $roleId)
                ->where('p.permission_code', $permission)
                ->countAllResults() > 0;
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
