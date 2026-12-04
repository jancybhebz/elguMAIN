<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class PublicMarketPermission implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (! filter_var(env('PUBLIC_MARKET_ENABLED', true), FILTER_VALIDATE_BOOLEAN)) {
            return service('response')->setStatusCode(404)->setBody('Public Market module is unavailable.');
        }
        $roleId = (int) session()->get('role');
        $permission = (string) ($arguments[0] ?? '');
        $permissions = array_values(array_filter(array_map('trim', explode('|', $permission)), static fn ($item) => $item !== ''));
        if ($roleId < 1 || $permissions === []) return $this->denied();
        try {
            $allowed = db_connect()->table('market_role_permissions rp')
                ->join('market_permissions p', 'p.id = rp.permission_id')
                ->where('rp.role_id', $roleId)->whereIn('p.permission_code', $permissions)->countAllResults() > 0;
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
