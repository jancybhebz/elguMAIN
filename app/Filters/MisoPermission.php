<?php

namespace App\Filters;

use App\Models\ApplicationModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class MisoPermission implements FilterInterface
{
    public function before(RequestInterface $request, $arguments = null)
    {
        $roleIds = ApplicationModel::resolveSessionRoleIds();
        $required = array_values(array_filter(array_map('trim', (array) ($arguments ?? []))));

        if ($roleIds === [] || $required === []) {
            return $this->denied($request);
        }

        try {
            $allowed = db_connect()->table('miso_role_permissions rp')
                ->join('miso_permissions p', 'p.id = rp.permission_id')
                ->whereIn('rp.role_id', $roleIds)
                ->whereIn('p.permission_code', $required)
                ->countAllResults() > 0;
        } catch (\Throwable) {
            $allowed = false;
        }

        return $allowed ? null : $this->denied($request);
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }

    private function denied(RequestInterface $request): ResponseInterface
    {
        $path = ltrim($request->getUri()->getPath(), '/');
        if (str_contains($path, 'miso/api/') || $request->isAJAX()) {
            return service('response')->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => 'You do not have permission to perform this MISO action.',
                'errors' => [],
            ]);
        }

        return service('response')->setStatusCode(403)->setBody(view('pages/commons/forbidden'));
    }
}
