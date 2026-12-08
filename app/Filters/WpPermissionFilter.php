<?php

namespace App\Filters;

use App\Models\ApplicationModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class WpPermissionFilter implements FilterInterface
{
    public const VALID_PERMISSIONS = [
        'syspref.wordpress.view',
        'syspref.wordpress.manage_connection',
        'syspref.wordpress.manage_mappings',
        'syspref.wordpress.trigger_sync',
    ];

    public function before(RequestInterface $request, $arguments = null)
    {
        $required = array_values(array_filter(array_map('trim', (array) ($arguments ?? []))));
        if ($required === []) {
            return $this->denied($request);
        }

        $roleIds = ApplicationModel::resolveSessionRoleIds();
        if ($roleIds === []) {
            return $this->denied($request);
        }

        // Primary System Administrator (role_id = 1) retains full System Preferences access.
        if (in_array(1, $roleIds, true)) {
            return null;
        }

        // Check session-cached permissions if populated by authentication/RBAC layer.
        $sessionPerms = session()->get('permissions');
        if (is_array($sessionPerms)) {
            foreach ($required as $perm) {
                if (in_array($perm, $sessionPerms, true)) {
                    return null;
                }
            }
        }

        return $this->denied($request);
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }

    private function denied(RequestInterface $request): ResponseInterface
    {
        if ($request->isAJAX() || str_contains($request->getHeaderLine('Accept'), 'application/json')) {
            return service('response')->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => 'You do not have permission to perform this WordPress integration action.',
            ]);
        }

        return service('response')->setStatusCode(403)->setBody(view('pages/commons/forbidden'));
    }
}
