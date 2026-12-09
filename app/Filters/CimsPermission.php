<?php

namespace App\Filters;

use App\Models\ApplicationModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class CimsPermission implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        if (! filter_var(env('CIMS_ENABLED', true), FILTER_VALIDATE_BOOLEAN)) {
            return $this->unavailable($request);
        }
        $permission = $arguments[0] ?? '';
        $roleIds = ApplicationModel::resolveSessionRoleIds();
        if ($permission === '' || $roleIds === []) {
            return $this->denied($request);
        }
        $allowed = db_connect()->table('cims_role_permissions rp')
            ->join('cims_permissions p', 'p.id = rp.permission_id')
            ->whereIn('rp.role_id', $roleIds)->where('p.permission_code', $permission)->countAllResults() > 0;
        if (! $allowed) {
            return $this->denied($request);
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }

    private function denied(RequestInterface $request)
    {
        if (preg_match('~(?:^|/)api/v1/cims(?:/|$)~', trim($request->getUri()->getPath(), '/')) === 1) {
            return service('response')->setStatusCode(403)->setJSON([
                'success' => false,
                'error' => ['code' => 'FORBIDDEN', 'message' => 'You are not authorized to perform this action.'],
            ]);
        }
        return service('response')->setStatusCode(403)->setBody('<!doctype html><html lang="en"><meta charset="utf-8"><title>Forbidden</title><body><h1>Forbidden</h1><p>You are not authorized to perform this action.</p></body></html>');
    }

    private function unavailable(RequestInterface $request)
    {
        if (preg_match('~(?:^|/)api/v1/cims(?:/|$)~', trim($request->getUri()->getPath(), '/')) === 1) {
            return service('response')->setStatusCode(404)->setJSON([
                'success' => false,
                'error' => ['code' => 'MODULE_DISABLED', 'message' => 'CIMS is not enabled.'],
            ]);
        }
        return service('response')->setStatusCode(404)->setBody('<!doctype html><html lang="en"><meta charset="utf-8"><title>Not Found</title><body><h1>Not Found</h1></body></html>');
    }
}
