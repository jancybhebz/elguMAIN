<?php

namespace App\Filters;

use App\Models\ApplicationModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class RoleFilter implements FilterInterface
{
    /**
     * Enforces role-based access control for the NGPA PPMP & APP module.
     *
     * Supports role slugs: end_user, dept_head, budget_officer, treasurer, bac_secretariat, hope, accountant, gso.
     * Administrator (role_id = 1 or role_name = 'administrator') always has access.
     *
     * @param RequestInterface $request
     * @param array|null       $arguments Allowed role slugs
     *
     * @return RequestInterface|ResponseInterface|string|void
     */
    public function before(RequestInterface $request, $arguments = null)
    {
        $session = session();
        $roleIds = ApplicationModel::resolveSessionRoleIds();

        if (! $session->get('isLoggedIn') || $roleIds === []) {
            return $this->denied();
        }

        // Administrator role (ID 1) retains full module access
        if (in_array(1, $roleIds, true)) {
            return;
        }

        if (in_array('administrator', $this->resolveUserRoleSlugs($roleIds), true)) {
            return;
        }

        if ($this->hasProcurementModulePermission($roleIds, $request)) {
            return;
        }

        // Preserve legacy role-based access only until the centralized
        // procurement permission tables are installed.
        if (! $this->procurementPermissionsAvailable()) {
            $allowedRoles = array_values(array_filter(array_map(
                static fn ($arg) => self::normalizeRole((string) $arg),
                is_array($arguments) ? $arguments : []
            )));

            foreach ($this->resolveUserRoleSlugs($roleIds) as $roleSlug) {
                if (in_array($roleSlug, $allowedRoles, true)) {
                    return;
                }
            }
        }

        return $this->denied();
    }

    private function hasProcurementModulePermission(array $roleIds, RequestInterface $request): bool
    {
        try {
            $db = db_connect();
            if (! $this->procurementPermissionsAvailable()) {
                return false;
            }

            $codes = array_column(
                $db->table('procurement_role_permissions rp')
                    ->select('p.permission_code')
                    ->join('procurement_permissions p', 'p.id = rp.permission_id')
                    ->whereIn('rp.role_id', $roleIds)
                    ->get()
                    ->getResultArray(),
                'permission_code'
            );

            if ($codes === []) {
                return false;
            }

            $path = trim($request->getUri()->getPath(), '/');
            if (str_contains($path, 'procurement/suppliers')) {
                if (preg_match('~procurement/suppliers/(?:store|\d+/update|\d+/toggle-blacklist)~', $path) === 1) {
                    return in_array('suppliers.manage', $codes, true);
                }

                return in_array('suppliers.view', $codes, true) || in_array('suppliers.manage', $codes, true);
            }
            if (str_contains($path, 'procurement/awards')) {
                if (str_contains($path, 'export-pdf')) {
                    return in_array('noa.export', $codes, true) || in_array('noa.view', $codes, true);
                }
                if (str_contains($path, '/conform')) {
                    return in_array('noa.conform', $codes, true) || in_array('noa.manage', $codes, true);
                }
                if (preg_match('~procurement/awards/(?:create|store|\d+/edit|\d+/update|\d+/cancel)~', $path) === 1) {
                    return in_array('noa.manage', $codes, true);
                }

                return in_array('noa.view', $codes, true) || in_array('noa.manage', $codes, true);
            }
            if (str_contains($path, 'procurement/po')) {
                if (str_contains($path, 'export-pdf')) {
                    return in_array('po.export', $codes, true) || in_array('po.view', $codes, true);
                }
                if (str_contains($path, '/certify-funds')) {
                    return in_array('po.funds_certify', $codes, true);
                }
                if (str_contains($path, '/approve')) {
                    return in_array('po.approve', $codes, true);
                }
                if (str_contains($path, '/conform') || preg_match('~procurement/po/(?:create|store|\d+/edit|\d+/update|\d+/cancel)~', $path) === 1) {
                    return in_array('po.manage', $codes, true);
                }

                return in_array('po.view', $codes, true) || in_array('po.manage', $codes, true);
            }
            if (str_contains($path, 'procurement/ntp')) {
                if (str_contains($path, 'export-pdf')) {
                    return in_array('ntp.export', $codes, true) || in_array('ntp.view', $codes, true);
                }
                if (preg_match('~procurement/ntp/(?:create|store|\d+/edit|\d+/update|\d+/receipt)~', $path) === 1) {
                    return in_array('ntp.manage', $codes, true);
                }

                return in_array('ntp.view', $codes, true) || in_array('ntp.manage', $codes, true);
            }
            if (str_contains($path, 'procurement/pr')) {
                if (str_contains($path, '/submit')) {
                    return in_array('pr.submit', $codes, true) || in_array('pr.manage', $codes, true);
                }
                if (str_contains($path, '/transition')) {
                    return in_array('pr.submit', $codes, true)
                        || in_array('pr.budget_certify', $codes, true)
                        || in_array('pr.cash_verify', $codes, true)
                        || in_array('pr.approve', $codes, true)
                        || in_array('pr.return', $codes, true);
                }
                if (str_contains($path, 'export-excel') || str_contains($path, 'export-pdf')) {
                    return in_array('pr.export', $codes, true);
                }
                if (preg_match('~procurement/pr/(?:create|store|\d+/edit|\d+/update)~', $path) === 1) {
                    return in_array('pr.manage', $codes, true);
                }

                return in_array('pr.view', $codes, true) || in_array('pr.manage', $codes, true);
            }
            if (str_contains($path, 'procurement/preferences')) {
                return in_array('preferences.manage', $codes, true);
            }
            if (str_contains($path, 'procurement/app/consolidate')) {
                return in_array('app.manage', $codes, true);
            }
            if (str_contains($path, 'procurement/app')) {
                return in_array('app.view', $codes, true) || in_array('app.manage', $codes, true);
            }
            if (str_contains($path, 'verify-budget')) {
                return in_array('ppmp.budget_verify', $codes, true);
            }
            if (str_contains($path, '/approve')) {
                return in_array('ppmp.approve', $codes, true);
            }
            if (str_contains($path, '/return')) {
                return in_array('ppmp.return', $codes, true);
            }
            if (str_contains($path, 'clone-revision')) {
                return in_array('ppmp.revise', $codes, true);
            }
            if (str_contains($path, '/submit')) {
                return in_array('ppmp.submit', $codes, true);
            }
            if (str_contains($path, 'export-excel') || str_contains($path, 'export-pdf') || str_contains($path, 'batch-export-excel')) {
                return in_array('ppmp.export', $codes, true);
            }
            if (preg_match('~procurement/ppmp/(?:create|store|\d+/edit|\d+/update|import-preview|market-scoping/create)~', $path) === 1) {
                return in_array('ppmp.manage', $codes, true);
            }

            return in_array('ppmp.view', $codes, true) || in_array('ppmp.manage', $codes, true);
        } catch (\Throwable) {
            return false;
        }
    }

    private function procurementPermissionsAvailable(): bool
    {
        try {
            $db = db_connect();
            return $db->tableExists('procurement_role_permissions') && $db->tableExists('procurement_permissions');
        } catch (\Throwable) {
            return false;
        }
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }

    public static function normalizeRole(string $roleName): string
    {
        $normalized = strtolower(trim($roleName));
        $normalized = preg_replace('/[^a-z0-9]+/', '_', $normalized) ?? '';
        $normalized = trim($normalized, '_');

        $aliases = [
            'admin'                   => 'administrator',
            'super_administrator'     => 'administrator',
            'system_administrator'    => 'administrator',
            'developer'               => 'administrator',
            'enduser'                 => 'end_user',
            'employee'                => 'end_user',
            'department_employee'     => 'end_user',
            'department_head'         => 'dept_head',
            'depthead'                => 'dept_head',
            'lgu_budget_officer'      => 'budget_officer',
            'budget'                  => 'budget_officer',
            'municipal_treasurer'     => 'treasurer',
            'city_treasurer'          => 'treasurer',
            'lgu_treasurer'           => 'treasurer',
            'bac'                     => 'bac_secretariat',
            'bac_sec'                 => 'bac_secretariat',
            'head_of_procuring_entity'=> 'hope',
            'local_chief_executive'   => 'hope',
            'mayor'                   => 'hope',
            'municipal_mayor'         => 'hope',
            'governor'                => 'hope',
            'municipal_accountant'    => 'accountant',
            'lgu_accountant'          => 'accountant',
            'city_accountant'         => 'accountant',
            'general_services_officer'=> 'gso',
            'general_services'        => 'gso',
            'gso_officer'             => 'gso',
        ];

        return $aliases[$normalized] ?? $normalized;
    }

    /**
     * @param list<int> $roleIds
     * @return list<string>
     */
    private function resolveUserRoleSlugs(array $roleIds): array
    {
        if ($roleIds === []) {
            return [];
        }

        try {
            $rows = db_connect()->table('user_role')
                ->select('role_name')
                ->whereIn('id', $roleIds)
                ->get()
                ->getResultArray();

            $slugs = [];
            foreach ($rows as $row) {
                $slug = self::normalizeRole((string) ($row['role_name'] ?? ''));
                if ($slug !== '') {
                    $slugs[] = $slug;
                }
            }

            return $slugs;
        } catch (\Throwable) {
            return [];
        }
    }

    private function denied(): ResponseInterface
    {
        return service('response')
            ->setStatusCode(403)
            ->setBody(view('pages/commons/forbidden'));
    }
}
