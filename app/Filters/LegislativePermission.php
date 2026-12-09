<?php

namespace App\Filters;

use App\Models\ApplicationModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

class LegislativePermission implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $roleIds = ApplicationModel::resolveSessionRoleIds();
        $permission = (string) ($arguments[0] ?? '');
        if ($roleIds === [] || $permission === '') {
            return $this->denied($request);
        }

        try {
            $allowed = db_connect()->table('legis_role_permissions rp')
                ->join('legis_permissions p', 'p.id = rp.permission_id')
                ->whereIn('rp.role_id', $roleIds)
                ->where('p.permission_code', $permission)
                ->countAllResults() > 0;
        } catch (Throwable) {
            $allowed = false;
        }

        return $allowed ? null : $this->denied($request);
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }

    private function denied(RequestInterface $request): ResponseInterface
    {
        if (method_exists($request, 'isAJAX') && $request->isAJAX()) {
            return service('response')->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => 'You do not have permission to perform this legislative action.',
            ]);
        }

        return service('response')->setStatusCode(403)->setBody(view('pages/commons/forbidden'));
    }
}
