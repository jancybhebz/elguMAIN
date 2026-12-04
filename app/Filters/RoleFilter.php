<?php

namespace App\Filters;

use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

class RoleFilter implements FilterInterface
{
    /**
     * Enforces role-based access control for the NGPA PPMP & APP module.
     *
     * Supports role slugs: end_user, dept_head, budget_officer, bac_secretariat, hope.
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
        $roleId = (int) $session->get('role');

        if (! $session->get('isLoggedIn') || $roleId < 1) {
            return $this->denied();
        }

        // Administrator role (ID 1) retains full module access
        if ($roleId === 1) {
            return;
        }

        $allowedRoles = array_values(array_filter(array_map(
            static fn ($arg) => self::normalizeRole((string) $arg),
            is_array($arguments) ? $arguments : []
        )));

        if ($allowedRoles === []) {
            return;
        }

        $roleSlug = $this->resolveUserRoleSlug($roleId);
        if ($roleSlug === 'administrator' || in_array($roleSlug, $allowedRoles, true)) {
            return;
        }

        return $this->denied();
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
            'enduser'                 => 'end_user',
            'department_head'         => 'dept_head',
            'depthead'                => 'dept_head',
            'lgu_budget_officer'      => 'budget_officer',
            'budget'                  => 'budget_officer',
            'bac'                     => 'bac_secretariat',
            'bac_sec'                 => 'bac_secretariat',
            'head_of_procuring_entity'=> 'hope',
            'local_chief_executive'   => 'hope',
            'mayor'                   => 'hope',
            'governor'                => 'hope',
        ];

        return $aliases[$normalized] ?? $normalized;
    }

    private function resolveUserRoleSlug(int $roleId): string
    {
        try {
            $row = db_connect()->table('user_role')
                ->select('role_name')
                ->where('id', $roleId)
                ->get()
                ->getRowArray();

            return self::normalizeRole((string) ($row['role_name'] ?? ''));
        } catch (\Throwable) {
            return '';
        }
    }

    private function denied(): ResponseInterface
    {
        return service('response')
            ->setStatusCode(403)
            ->setBody(view('pages/commons/forbidden'));
    }
}
