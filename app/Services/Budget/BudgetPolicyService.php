<?php

namespace App\Services\Budget;

use App\Models\ApplicationModel;

class BudgetPolicyService
{
    public const ROLE_ADMIN          = 'administrator';
    public const ROLE_MAYOR          = 'mayor';
    public const ROLE_BUDGET_OFFICER = 'budget_officer';
    public const ROLE_TREASURER      = 'treasurer';
    public const ROLE_ACCOUNTANT     = 'accountant';
    public const ROLE_MPDC           = 'mpdc';
    public const ROLE_DEPT_HEAD      = 'dept_head';
    public const ROLE_SB_USER        = 'sb_user';

    /**
     * Matrix of [resource][action] => list of allowed role slugs.
     *
     * @var array<string, array<string, list<string>>>
     */
    private const MATRIX = [
        'dashboard' => [
            'R' => [self::ROLE_MAYOR, self::ROLE_BUDGET_OFFICER, self::ROLE_TREASURER, self::ROLE_ACCOUNTANT, self::ROLE_MPDC, self::ROLE_DEPT_HEAD, self::ROLE_SB_USER],
        ],
        'fiscal_year' => [
            'C' => [self::ROLE_BUDGET_OFFICER],
            'R' => [self::ROLE_MAYOR, self::ROLE_BUDGET_OFFICER, self::ROLE_TREASURER, self::ROLE_ACCOUNTANT, self::ROLE_MPDC, self::ROLE_DEPT_HEAD, self::ROLE_SB_USER],
            'U' => [self::ROLE_BUDGET_OFFICER],
        ],
        'uacs' => [
            'C' => [self::ROLE_BUDGET_OFFICER, self::ROLE_ACCOUNTANT],
            'R' => [self::ROLE_MAYOR, self::ROLE_BUDGET_OFFICER, self::ROLE_TREASURER, self::ROLE_ACCOUNTANT, self::ROLE_MPDC, self::ROLE_DEPT_HEAD, self::ROLE_SB_USER],
            'U' => [self::ROLE_BUDGET_OFFICER, self::ROLE_ACCOUNTANT],
        ],
        'lbp1' => [
            'C' => [self::ROLE_TREASURER],
            'R' => [self::ROLE_MAYOR, self::ROLE_BUDGET_OFFICER, self::ROLE_TREASURER, self::ROLE_ACCOUNTANT, self::ROLE_MPDC, self::ROLE_SB_USER],
            'U' => [self::ROLE_TREASURER],
            'A' => [self::ROLE_TREASURER, self::ROLE_ACCOUNTANT],
        ],
        'lbp2' => [
            'C' => [self::ROLE_DEPT_HEAD, self::ROLE_BUDGET_OFFICER],
            'R' => [self::ROLE_MAYOR, self::ROLE_BUDGET_OFFICER, self::ROLE_TREASURER, self::ROLE_ACCOUNTANT, self::ROLE_MPDC, self::ROLE_DEPT_HEAD, self::ROLE_SB_USER],
            'U' => [self::ROLE_DEPT_HEAD, self::ROLE_BUDGET_OFFICER],
            'A' => [self::ROLE_BUDGET_OFFICER, self::ROLE_TREASURER, self::ROLE_ACCOUNTANT, self::ROLE_MPDC],
        ],
        'lbp2a' => [
            'C' => [self::ROLE_BUDGET_OFFICER, self::ROLE_MPDC],
            'R' => [self::ROLE_MAYOR, self::ROLE_BUDGET_OFFICER, self::ROLE_TREASURER, self::ROLE_ACCOUNTANT, self::ROLE_MPDC, self::ROLE_SB_USER],
            'U' => [self::ROLE_BUDGET_OFFICER, self::ROLE_TREASURER, self::ROLE_ACCOUNTANT, self::ROLE_MPDC],
            'A' => [self::ROLE_MAYOR, self::ROLE_BUDGET_OFFICER],
        ],
        'lbp3' => [
            'C' => [self::ROLE_BUDGET_OFFICER],
            'R' => [self::ROLE_MAYOR, self::ROLE_BUDGET_OFFICER, self::ROLE_TREASURER, self::ROLE_ACCOUNTANT, self::ROLE_MPDC, self::ROLE_DEPT_HEAD, self::ROLE_SB_USER],
            'U' => [self::ROLE_BUDGET_OFFICER, self::ROLE_DEPT_HEAD],
            'D' => [self::ROLE_BUDGET_OFFICER],
            'A' => [self::ROLE_MAYOR],
        ],
        'lbp4' => [
            'C' => [self::ROLE_DEPT_HEAD, self::ROLE_BUDGET_OFFICER],
            'R' => [self::ROLE_MAYOR, self::ROLE_BUDGET_OFFICER, self::ROLE_MPDC, self::ROLE_DEPT_HEAD, self::ROLE_SB_USER],
            'U' => [self::ROLE_DEPT_HEAD, self::ROLE_BUDGET_OFFICER, self::ROLE_MPDC],
            'A' => [self::ROLE_MPDC],
        ],
        'lbp5' => [
            'C' => [self::ROLE_BUDGET_OFFICER, self::ROLE_ACCOUNTANT],
            'R' => [self::ROLE_MAYOR, self::ROLE_BUDGET_OFFICER, self::ROLE_TREASURER, self::ROLE_ACCOUNTANT, self::ROLE_SB_USER],
            'U' => [self::ROLE_BUDGET_OFFICER, self::ROLE_TREASURER, self::ROLE_ACCOUNTANT],
            'A' => [self::ROLE_MAYOR, self::ROLE_BUDGET_OFFICER, self::ROLE_ACCOUNTANT],
        ],
        'executive_transmit' => [
            'C' => [self::ROLE_BUDGET_OFFICER],
            'R' => [self::ROLE_MAYOR, self::ROLE_BUDGET_OFFICER, self::ROLE_SB_USER],
            'U' => [self::ROLE_BUDGET_OFFICER],
            'A' => [self::ROLE_MAYOR],
        ],
        'sb_authorization' => [
            'C' => [self::ROLE_SB_USER],
            'R' => [self::ROLE_MAYOR, self::ROLE_BUDGET_OFFICER, self::ROLE_TREASURER, self::ROLE_ACCOUNTANT, self::ROLE_MPDC, self::ROLE_DEPT_HEAD, self::ROLE_SB_USER],
            'U' => [self::ROLE_SB_USER],
            'A' => [self::ROLE_SB_USER, self::ROLE_MAYOR],
        ],
        'sp_review' => [
            'C' => [self::ROLE_BUDGET_OFFICER],
            'R' => [self::ROLE_MAYOR, self::ROLE_BUDGET_OFFICER, self::ROLE_TREASURER, self::ROLE_ACCOUNTANT, self::ROLE_MPDC, self::ROLE_DEPT_HEAD, self::ROLE_SB_USER],
            'U' => [self::ROLE_BUDGET_OFFICER],
            'A' => [self::ROLE_BUDGET_OFFICER],
        ],
        'aro' => [
            'C' => [self::ROLE_BUDGET_OFFICER],
            'R' => [self::ROLE_MAYOR, self::ROLE_BUDGET_OFFICER, self::ROLE_TREASURER, self::ROLE_ACCOUNTANT, self::ROLE_DEPT_HEAD],
            'U' => [self::ROLE_BUDGET_OFFICER],
            'A' => [self::ROLE_MAYOR, self::ROLE_BUDGET_OFFICER],
        ],
        'realignment' => [
            'C' => [self::ROLE_BUDGET_OFFICER, self::ROLE_DEPT_HEAD],
            'R' => [self::ROLE_MAYOR, self::ROLE_BUDGET_OFFICER, self::ROLE_TREASURER, self::ROLE_ACCOUNTANT, self::ROLE_DEPT_HEAD, self::ROLE_SB_USER],
            'U' => [self::ROLE_BUDGET_OFFICER],
            'A' => [self::ROLE_MAYOR, self::ROLE_BUDGET_OFFICER, self::ROLE_SB_USER],
        ],
        'cafoa_box_a' => [
            'C' => [self::ROLE_DEPT_HEAD, self::ROLE_BUDGET_OFFICER, self::ROLE_MAYOR, self::ROLE_SB_USER],
            'R' => [self::ROLE_MAYOR, self::ROLE_BUDGET_OFFICER, self::ROLE_ACCOUNTANT, self::ROLE_DEPT_HEAD, self::ROLE_SB_USER],
            'U' => [self::ROLE_DEPT_HEAD],
            'A' => [self::ROLE_DEPT_HEAD, self::ROLE_MAYOR, self::ROLE_SB_USER],
        ],
        'cafoa_box_b' => [
            'R' => [self::ROLE_MAYOR, self::ROLE_BUDGET_OFFICER, self::ROLE_ACCOUNTANT, self::ROLE_DEPT_HEAD],
            'A' => [self::ROLE_BUDGET_OFFICER],
        ],
        'cafoa_box_c' => [
            'R' => [self::ROLE_MAYOR, self::ROLE_BUDGET_OFFICER, self::ROLE_ACCOUNTANT],
            'A' => [self::ROLE_ACCOUNTANT],
        ],
        'disbursement' => [
            'C' => [self::ROLE_ACCOUNTANT],
            'R' => [self::ROLE_MAYOR, self::ROLE_BUDGET_OFFICER, self::ROLE_TREASURER, self::ROLE_ACCOUNTANT, self::ROLE_MPDC, self::ROLE_DEPT_HEAD, self::ROLE_SB_USER],
            'U' => [self::ROLE_ACCOUNTANT, self::ROLE_TREASURER],
            'A' => [self::ROLE_ACCOUNTANT],
        ],
        'saaodb' => [
            'C' => [self::ROLE_BUDGET_OFFICER, self::ROLE_ACCOUNTANT],
            'R' => [self::ROLE_MAYOR, self::ROLE_BUDGET_OFFICER, self::ROLE_TREASURER, self::ROLE_ACCOUNTANT, self::ROLE_MPDC, self::ROLE_DEPT_HEAD, self::ROLE_SB_USER],
            'U' => [self::ROLE_BUDGET_OFFICER, self::ROLE_ACCOUNTANT],
            'A' => [self::ROLE_BUDGET_OFFICER, self::ROLE_ACCOUNTANT],
        ],
    ];

    public static function normalizeRole(string $roleName): string
    {
        $normalized = strtolower(trim($roleName));
        $normalized = preg_replace('/[^a-z0-9]+/', '_', $normalized) ?? '';
        $normalized = trim($normalized, '_');

        $aliases = [
            'developer'                 => self::ROLE_ADMIN,
            'admin'                     => self::ROLE_ADMIN,
            'administrator'             => self::ROLE_ADMIN,
            'super_administrator'       => self::ROLE_ADMIN,
            'system_administrator'      => self::ROLE_ADMIN,
            'miso'                      => self::ROLE_ADMIN,
            'municipal_mayor'           => self::ROLE_MAYOR,
            'mayor'                     => self::ROLE_MAYOR,
            'local_chief_executive'     => self::ROLE_MAYOR,
            'hope'                      => self::ROLE_MAYOR,
            'lgu_budget_officer'        => self::ROLE_BUDGET_OFFICER,
            'municipal_budget_officer'  => self::ROLE_BUDGET_OFFICER,
            'budget_officer'            => self::ROLE_BUDGET_OFFICER,
            'budget'                    => self::ROLE_BUDGET_OFFICER,
            'municipal_treasurer'       => self::ROLE_TREASURER,
            'treasurer'                 => self::ROLE_TREASURER,
            'municipal_accountant'      => self::ROLE_ACCOUNTANT,
            'accountant'                => self::ROLE_ACCOUNTANT,
            'mpdc'                      => self::ROLE_MPDC,
            'planning'                  => self::ROLE_MPDC,
            'department_head'           => self::ROLE_DEPT_HEAD,
            'dept_head'                 => self::ROLE_DEPT_HEAD,
            'depthead'                  => self::ROLE_DEPT_HEAD,
            'office_head'               => self::ROLE_DEPT_HEAD,
            'sb_member'                 => self::ROLE_SB_USER,
            'sb_user'                   => self::ROLE_SB_USER,
            'sangguniang_bayan'         => self::ROLE_SB_USER,
            'vice_mayor'                => self::ROLE_SB_USER,
            'municipal_vice_mayor'      => self::ROLE_SB_USER,
            'councilor'                 => self::ROLE_SB_USER,
            'sb_secretary'              => self::ROLE_SB_USER,
        ];

        return $aliases[$normalized] ?? $normalized;
    }

    /**
     * @return list<string>
     */
    public function resolveCurrentUserRoles(): array
    {
        $roleIds = ApplicationModel::resolveSessionRoleIds();
        if ($roleIds === []) {
            return [];
        }
        if (in_array(1, $roleIds, true)) {
            return [self::ROLE_ADMIN];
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
            return array_values(array_unique($slugs));
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * Evaluates RBAC + dynamic stage locks + department ownership.
     *
     * @param array<string, mixed> $context Keys: roles, user_office_id, department_id, proposal_status, fiscal_year_locked, fiscal_year_stage
     */
    public function can(string $resource, string $action, array $context = []): bool
    {
        $roles = $context['roles'] ?? $this->resolveCurrentUserRoles();
        if ($roles === []) {
            return false;
        }

        // Closed fiscal year locks all write operations
        if (! empty($context['fiscal_year_locked']) && $action !== 'R') {
            return false;
        }

        $isAdmin = in_array(self::ROLE_ADMIN, $roles, true);

        if (! $isAdmin) {
            if (! array_key_exists('roles', $context) && $this->budgetPermissionCatalogAvailable()) {
                if (! $this->sessionRolesHaveBudgetPermission($resource, $action)) {
                    return false;
                }
            } else {
                $allowed = self::MATRIX[$resource][$action] ?? [];
                if (array_intersect($roles, $allowed) === []) {
                    return false;
                }
            }
        }

        // Dynamic Stage Lock: Dept Head loses edit access once Submitted_To_LFC+
        if (
            ! $isAdmin
            && in_array(self::ROLE_DEPT_HEAD, $roles, true)
            && ! in_array(self::ROLE_BUDGET_OFFICER, $roles, true)
        ) {
            if (isset($context['department_id'], $context['user_office_id'])
                && (int) $context['department_id'] !== (int) $context['user_office_id']
            ) {
                return false;
            }

            $propStatus = (string) ($context['proposal_status'] ?? 'Draft');
            if (in_array($resource, ['lbp2', 'lbp4'], true) && in_array($action, ['C', 'U', 'D'], true) && $propStatus !== 'Draft') {
                return false;
            }
        }

        // Dynamic Stage Lock: Once Executive_Approved, LFC roles are read-only on proposed columns
        if (
            ! $isAdmin
            && in_array($resource, ['lbp2', 'lbp4'], true)
            && in_array($action, ['C', 'U', 'D'], true)
        ) {
            $propStatus = (string) ($context['proposal_status'] ?? 'Draft');
            if (in_array($propStatus, ['Executive_Approved', 'SB_Enacted', 'SP_Operative'], true)) {
                return false;
            }
        }

        return true;
    }

    /**
     * Segregation of Duties for CAFOA Box B certification.
     */
    public function canCertifyBoxB(int $userId, array $obligation, array $roles = []): bool
    {
        $hasExplicitRoles = $roles !== [];
        $roles = $roles ?: $this->resolveCurrentUserRoles();
        $isAdmin = in_array(self::ROLE_ADMIN, $roles, true);

        if (! $isAdmin) {
            if (! $hasExplicitRoles && $this->budgetPermissionCatalogAvailable()) {
                if (! $this->sessionRolesHaveBudgetPermission('cafoa_box_b', 'A')) {
                    return false;
                }
            } elseif (! in_array(self::ROLE_BUDGET_OFFICER, $roles, true)) {
                return false;
            }
        }

        $initiatorId = (int) ($obligation['box_a_signed_by'] ?? 0);
        if ($initiatorId > 0 && $initiatorId === $userId) {
            return false;
        }

        return ($obligation['status'] ?? '') === 'BoxA_Signed';
    }

    /**
     * Segregation of Duties for CAFOA Box C verification.
     */
    public function canVerifyBoxC(int $userId, array $obligation, array $roles = []): bool
    {
        $hasExplicitRoles = $roles !== [];
        $roles = $roles ?: $this->resolveCurrentUserRoles();
        $isAdmin = in_array(self::ROLE_ADMIN, $roles, true);

        if (! $isAdmin) {
            if (! $hasExplicitRoles && $this->budgetPermissionCatalogAvailable()) {
                if (! $this->sessionRolesHaveBudgetPermission('cafoa_box_c', 'A')) {
                    return false;
                }
            } elseif (! in_array(self::ROLE_ACCOUNTANT, $roles, true)) {
                return false;
            }
        }

        $certifierId = (int) ($obligation['box_b_certified_by'] ?? 0);
        if ($certifierId > 0 && $certifierId === $userId && ! $isAdmin) {
            return false;
        }

        return ($obligation['status'] ?? '') === 'BoxB_Certified';
    }

    private function budgetPermissionCatalogAvailable(): bool
    {
        try {
            $db = db_connect();
            return $db->tableExists('budget_permissions') && $db->tableExists('budget_role_permissions');
        } catch (\Throwable) {
            return false;
        }
    }

    private function sessionRolesHaveBudgetPermission(string $resource, string $action): bool
    {
        $roleIds = ApplicationModel::resolveSessionRoleIds();
        if ($roleIds === []) {
            return false;
        }
        if (in_array(1, $roleIds, true)) {
            return true;
        }

        $acceptableCodes = self::mapResourceActionToPermissionCodes($resource, strtoupper($action));
        if ($acceptableCodes === []) {
            return false;
        }

        try {
            return db_connect()->table('budget_role_permissions rp')
                ->join('budget_permissions p', 'p.id = rp.permission_id')
                ->whereIn('rp.role_id', $roleIds)
                ->whereIn('p.permission_code', $acceptableCodes)
                ->countAllResults() > 0;
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * @return list<string>
     */
    public static function mapResourceActionToPermissionCodes(string $resource, string $action): array
    {
        return match ($resource) {
            'dashboard' => ['budget.dashboard.view', 'budget.info.view'],
            'lbp1'      => $action === 'R'
                ? ['budget.lbp_forms.view', 'budget.lbp_forms.manage']
                : ['budget.lbp_forms.manage'],
            'lbp2', 'lbp2a', 'lbp3', 'lbp4', 'lbp5' => match ($action) {
                'R'     => ['budget.preparation.view', 'budget.preparation.manage', 'budget.preparation.approve'],
                'A'     => ['budget.preparation.approve'],
                default => ['budget.preparation.manage'],
            },
            'executive_transmit', 'sb_authorization' => match ($action) {
                'R'     => ['budget.authorization.view', 'budget.authorization.manage', 'budget.authorization.approve'],
                'A'     => ['budget.authorization.approve'],
                default => ['budget.authorization.manage'],
            },
            'sp_review' => $action === 'R'
                ? ['budget.review.view', 'budget.review.approve']
                : ['budget.review.approve'],
            'aro', 'realignment' => $action === 'R'
                ? ['budget.execution.view', 'budget.execution.manage']
                : ['budget.execution.manage'],
            'cafoa_box_a' => $action === 'R'
                ? ['budget.cafoa.view', 'budget.cafoa.request']
                : ['budget.cafoa.request'],
            'cafoa_box_b' => $action === 'R'
                ? ['budget.cafoa.view', 'budget.cafoa.certify_budget']
                : ['budget.cafoa.certify_budget'],
            'cafoa_box_c' => $action === 'R'
                ? ['budget.cafoa.view', 'budget.cafoa.verify_cash']
                : ['budget.cafoa.verify_cash'],
            'disbursement' => $action === 'R'
                ? ['budget.cafoa.view', 'budget.disbursement.manage']
                : ['budget.disbursement.manage'],
            'saaodb' => $action === 'R'
                ? ['budget.accountability.view', 'budget.accountability.close']
                : ['budget.accountability.close'],
            'fiscal_year', 'uacs' => $action === 'R'
                ? ['budget.settings.view', 'budget.settings.manage']
                : ['budget.settings.manage'],
            default => [],
        };
    }

    public function getPrimaryRoleSlug(array $roles = []): string
    {
        $roles = $roles ?: $this->resolveCurrentUserRoles();
        $priority = [
            self::ROLE_ADMIN,
            self::ROLE_MAYOR,
            self::ROLE_BUDGET_OFFICER,
            self::ROLE_TREASURER,
            self::ROLE_ACCOUNTANT,
            self::ROLE_MPDC,
            self::ROLE_SB_USER,
            self::ROLE_DEPT_HEAD,
        ];
        foreach ($priority as $p) {
            if (in_array($p, $roles, true)) {
                return $p;
            }
        }
        return $roles[0] ?? 'guest';
    }
}
