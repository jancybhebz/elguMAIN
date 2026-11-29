<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class TreasuryPermission implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (! filter_var(env('TREASURY_ENABLED', true), FILTER_VALIDATE_BOOLEAN)) return service('response')->setStatusCode(404)->setBody('Treasury and Finance is unavailable.');
        $role = (int) session()->get('role'); $code = (string) ($arguments[0] ?? '');
        if ($role < 1 || $code === '') return $this->denied();
        try { $allowed = db_connect()->table('treasury_role_permissions rp')->join('treasury_permissions p','p.id=rp.permission_id')->where('rp.role_id',$role)->where('p.permission_code',$code)->countAllResults() > 0; }
        catch (\Throwable) { $allowed = false; }
        return $allowed ? null : $this->denied();
    }
    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null) {}
    private function denied() { return service('response')->setStatusCode(403)->setBody(view('pages/commons/forbidden')); }
}
