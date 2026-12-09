<?php

namespace App\Filters;

use App\Models\ApplicationModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;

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

        // Any WordPress management/sync permission implicitly grants view access.
        if (in_array('syspref.wordpress.view', $required, true)) {
            $required = self::VALID_PERMISSIONS;
        }

        // Check database-backed wp_role_permissions grants.
        try {
            $db = Database::connect();
            if ($db->tableExists('wp_role_permissions') && $db->tableExists('wp_permissions')) {
                $count = $db->table('wp_role_permissions rp')
                    ->join('wp_permissions p', 'p.id = rp.permission_id')
                    ->whereIn('rp.role_id', $roleIds)
                    ->whereIn('p.permission_code', $required)
                    ->countAllResults();

                if ($count > 0) {
                    return null;
                }
            }
        } catch (\Throwable $e) {
            log_message('error', '[WP_RBAC] Permission check failed: ' . $e->getMessage());
        }

        // Fallback: check session-cached permissions if populated by authentication/RBAC layer.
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
