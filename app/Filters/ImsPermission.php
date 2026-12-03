<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class ImsPermission implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $role = (int) session()->get('role');
        $permission = (string) ($arguments[0] ?? '');
        if ($role < 1 || $permission === '') {
            return $this->denied();
        }

        try {
            $allowed = db_connect()->table('ims_role_permissions rp')
                ->join('ims_permissions p', 'p.id = rp.permission_id')
                ->where('rp.role_id', $role)
                ->where('p.permission_code', $permission)
                ->countAllResults() > 0;
        } catch (\Throwable) {
            $allowed = false;
        }

        return $allowed ? null : $this->denied();
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }

    private function denied()
    {
        return service('response')->setStatusCode(403)->setBody(view('pages/commons/forbidden'));
    }
}
