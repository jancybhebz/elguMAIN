<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class ConsolidateAndMapRolesPermissions extends Migration
{
    /**
     * Canonical role name => legacy/duplicate role names (matched case-insensitively).
     *
     * @var array<string, list<string>>
     */
    private const ROLE_MERGE_MAP = [
        'Municipal Mayor'      => ['MAYOR', 'hope'],
        'Municipal Vice Mayor' => ['VICE_MAYOR', 'Presiding Officer'],
        'SB Member'            => ['COUNCILOR', 'Councilor'],
        'SB Secretary'         => ['SB_SECRETARY'],
        'Committee Staff'      => ['COMMITTEE_STAFF'],
        'SP Liaison'           => ['SP_LIAISON'],
        'Department Head'      => ['dept_head', 'Department Head / Approver'],
        'Budget Officer'       => ['budget_officer'],
        'Municipal Treasurer'  => ['treasurer'],
        'Municipal Accountant' => ['accountant'],
        'Employee'             => ['Department Employee', 'end_user'],
        'BAC Secretariat'      => ['bac_secretariat'],
        'GSO'                  => ['gso'],
    ];

    /**
     * Admin role names to consolidate into primary role_id = 1.
     *
     * @var list<string>
     */
    private const ADMIN_DUPLICATE_ROLES = [
        'Super Administrator',
        'System Administrator',
    ];

    /**
     * All role-permission pivot tables in the database.
     *
     * @var list<string>
     */
    private const ROLE_PERMISSION_TABLES = [
        'cims_role_permissions',
        'hr_system_role_permissions',
        'business_role_permissions',
        'market_role_permissions',
        'fleet_role_permissions',
        'treasury_role_permissions',
        'tdms_role_permissions',
        'waterworks_role_permissions',
        'ims_role_permissions',
        'miso_role_permissions',
        'procurement_role_permissions',
        'sw_role_permissions',
        'legis_role_permissions',
    ];

    /**
     * Module permission table pairs (active modules; IMS deprecated/merged into MISO).
     *
     * @var array<string, array{permissions: string, grants: string, menu_urls: list<string>}>
     */
    private const MODULE_CATALOG = [
        'cims' => [
            'permissions' => 'cims_permissions',
            'grants'      => 'cims_role_permissions',
            'menu_urls'   => ['cims'],
        ],
        'hr_system' => [
            'permissions' => 'hr_system_permissions',
            'grants'      => 'hr_system_role_permissions',
            'menu_urls'   => ['hr-system'],
        ],
        'business' => [
            'permissions' => 'business_permissions',
            'grants'      => 'business_role_permissions',
            'menu_urls'   => ['business-permits'],
        ],
        'market' => [
            'permissions' => 'market_permissions',
            'grants'      => 'market_role_permissions',
            'menu_urls'   => ['public-market'],
        ],
        'fleet' => [
            'permissions' => 'fleet_permissions',
            'grants'      => 'fleet_role_permissions',
            'menu_urls'   => ['fleet'],
        ],
        'treasury' => [
            'permissions' => 'treasury_permissions',
            'grants'      => 'treasury_role_permissions',
            'menu_urls'   => ['treasury'],
        ],
        'tdms' => [
            'permissions' => 'tdms_permissions',
            'grants'      => 'tdms_role_permissions',
            'menu_urls'   => ['transaction-documents'],
        ],
        'waterworks' => [
            'permissions' => 'waterworks_permissions',
            'grants'      => 'waterworks_role_permissions',
            'menu_urls'   => ['waterworks'],
        ],
        'miso' => [
            'permissions' => 'miso_permissions',
            'grants'      => 'miso_role_permissions',
            'menu_urls'   => ['miso/dashboard', 'miso/my-dashboard'],
        ],
        'procurement' => [
            'permissions' => 'procurement_permissions',
            'grants'      => 'procurement_role_permissions',
            'menu_urls'   => ['procurement'],
        ],
        'social_welfare' => [
            'permissions' => 'sw_permissions',
            'grants'      => 'sw_role_permissions',
            'menu_urls'   => ['social-welfare'],
        ],
        'legislative' => [
            'permissions' => 'legis_permissions',
            'grants'      => 'legis_role_permissions',
            'menu_urls'   => ['legislative'],
        ],
    ];

    public function up()
    {
        if (! $this->db->tableExists('user_role')) {
            return;
        }

        $this->db->transBegin();

        try {
            // 1. Consolidate Super Administrator / System Administrator into role_id = 1 (if role 1 exists)
            if ($this->db->table('user_role')->where('id', 1)->countAllResults() === 1) {
                $this->mergeRolesByName(1, self::ADMIN_DUPLICATE_ROLES);
            }

            // 2. Ensure canonical roles exist and merge duplicates into them
            foreach (self::ROLE_MERGE_MAP as $canonicalName => $duplicates) {
                $canonicalId = $this->ensureCanonicalRole($canonicalName, $duplicates);
                $this->mergeRolesByName($canonicalId, $duplicates, $canonicalId);
            }

            // 3. Ensure remaining standard LGU roles exist
            foreach ([
                'Executive',
                'Assistant Department Head',
                'Records Officer',
                'Transaction Officer',
                'Document Controller',
                'Approver',
                'Reviewer',
                'Encoder',
                'Auditor',
                'Read-Only User',
                'MPDC',
                'MISO Supervisor',
                'MISO Technician',
            ] as $roleName) {
                $this->ensureCanonicalRole($roleName, []);
            }

            // 4. Map modules to canonical roles
            $this->mapModulePermissionsAndMenus();

            // 5. Seed default ops_role_scopes where missing
            $this->seedDefaultRoleScopes();

            if (! $this->db->transStatus()) {
                throw new \RuntimeException('Role consolidation and mapping failed.');
            }
            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function down()
    {
        // Consolidation removes duplicate role rows; down() is intentionally a no-op to preserve data integrity.
    }

    /**
     * Find or create a canonical role. If only a single legacy duplicate exists, rename it in-place.
     *
     * @param list<string> $duplicates
     */
    private function ensureCanonicalRole(string $canonicalName, array $duplicates): int
    {
        $existing = $this->findRoleByNameInsensitive($canonicalName);
        if ($existing !== null) {
            return (int) $existing['id'];
        }

        foreach ($duplicates as $dupName) {
            $dup = $this->findRoleByNameInsensitive($dupName);
            if ($dup !== null) {
                $this->db->table('user_role')
                    ->where('id', (int) $dup['id'])
                    ->update(['role_name' => $canonicalName]);
                return (int) $dup['id'];
            }
        }

        $this->db->table('user_role')->insert(['role_name' => $canonicalName]);
        return (int) $this->db->insertID();
    }

    /**
     * @param list<string> $duplicateNames
     */
    private function mergeRolesByName(int $targetRoleId, array $duplicateNames, int $excludeId = 0): void
    {
        foreach ($duplicateNames as $dupName) {
            $dup = $this->findRoleByNameInsensitive($dupName);
            if ($dup === null) {
                continue;
            }
            $dupId = (int) $dup['id'];
            if ($dupId === $targetRoleId || ($excludeId > 0 && $dupId === $excludeId) || $dupId === 1) {
                continue;
            }
            $this->reassignAndDeleteRole($dupId, $targetRoleId);
        }
    }

    private function findRoleByNameInsensitive(string $roleName): ?array
    {
        $target = strtolower(trim($roleName));
        $rows = $this->db->table('user_role')->select('id, role_name')->orderBy('id', 'ASC')->get()->getResultArray();
        foreach ($rows as $row) {
            if (strtolower(trim((string) ($row['role_name'] ?? ''))) === $target) {
                return $row;
            }
        }
        return null;
    }

    private function reassignAndDeleteRole(int $fromRoleId, int $toRoleId): void
    {
        if ($this->db->tableExists('users') && $this->db->fieldExists('role', 'users')) {
            $this->db->table('users')->where('role', $fromRoleId)->update(['role' => $toRoleId]);
        }

        if ($this->db->tableExists('user_roles')) {
            $rows = $this->db->table('user_roles')->where('role_id', $fromRoleId)->get()->getResultArray();
            foreach ($rows as $row) {
                $exists = $this->db->table('user_roles')
                    ->where(['user_id' => $row['user_id'], 'role_id' => $toRoleId])
                    ->countAllResults() > 0;
                if (! $exists) {
                    $this->db->table('user_roles')->insert([
                        'user_id'    => $row['user_id'],
                        'role_id'    => $toRoleId,
                        'created_at' => $row['created_at'] ?? gmdate('Y-m-d H:i:s'),
                    ]);
                }
            }
            $this->db->table('user_roles')->where('role_id', $fromRoleId)->delete();
        }

        if ($this->db->tableExists('user_access')) {
            $rows = $this->db->table('user_access')->where('role_id', $fromRoleId)->get()->getResultArray();
            foreach ($rows as $row) {
                $criteria = [
                    'role_id'          => $toRoleId,
                    'menu_category_id' => $row['menu_category_id'] ?? null,
                    'menu_id'          => $row['menu_id'] ?? null,
                    'submenu_id'       => $row['submenu_id'] ?? null,
                ];
                if ($this->db->table('user_access')->where($criteria)->countAllResults() === 0) {
                    $this->db->table('user_access')->insert($criteria);
                }
            }
            $this->db->table('user_access')->where('role_id', $fromRoleId)->delete();
        }

        if ($this->db->tableExists('ops_role_scopes')) {
            $rows = $this->db->table('ops_role_scopes')->where('role_id', $fromRoleId)->get()->getResultArray();
            foreach ($rows as $row) {
                $exists = $this->db->table('ops_role_scopes')
                    ->where(['role_id' => $toRoleId, 'module_key' => $row['module_key']])
                    ->countAllResults() > 0;
                if (! $exists) {
                    $this->db->table('ops_role_scopes')->insert([
                        'role_id'                     => $toRoleId,
                        'module_key'                  => $row['module_key'],
                        'scope_type'                  => $row['scope_type'],
                        'selected_department_ids_json'=> $row['selected_department_ids_json'] ?? null,
                        'updated_at'                  => $row['updated_at'] ?? gmdate('Y-m-d H:i:s'),
                    ]);
                }
            }
            $this->db->table('ops_role_scopes')->where('role_id', $fromRoleId)->delete();
        }

        foreach (self::ROLE_PERMISSION_TABLES as $table) {
            if (! $this->db->tableExists($table)) {
                continue;
            }
            $rows = $this->db->table($table)->where('role_id', $fromRoleId)->get()->getResultArray();
            $hasCreatedAt = $this->db->fieldExists('created_at', $table);
            foreach ($rows as $row) {
                $exists = $this->db->table($table)
                    ->where(['role_id' => $toRoleId, 'permission_id' => $row['permission_id']])
                    ->countAllResults() > 0;
                if (! $exists) {
                    $insert = ['role_id' => $toRoleId, 'permission_id' => $row['permission_id']];
                    if ($hasCreatedAt) {
                        $insert['created_at'] = $row['created_at'] ?? gmdate('Y-m-d H:i:s');
                    }
                    $this->db->table($table)->insert($insert);
                }
            }
            $this->db->table($table)->where('role_id', $fromRoleId)->delete();
        }

        if ($this->db->tableExists('tdms_transactions') && $this->db->fieldExists('assigned_role_id', 'tdms_transactions')) {
            $this->db->table('tdms_transactions')->where('assigned_role_id', $fromRoleId)->update(['assigned_role_id' => $toRoleId]);
        }
        if ($this->db->tableExists('tdms_workflow_steps') && $this->db->fieldExists('role_id', 'tdms_workflow_steps')) {
            $this->db->table('tdms_workflow_steps')->where('role_id', $fromRoleId)->update(['role_id' => $toRoleId]);
        }
        if ($this->db->tableExists('miso_escalation_rules') && $this->db->fieldExists('escalate_to_role_id', 'miso_escalation_rules')) {
            $this->db->table('miso_escalation_rules')->where('escalate_to_role_id', $fromRoleId)->update(['escalate_to_role_id' => $toRoleId]);
        }
        if ($this->db->tableExists('miso_approval_requests') && $this->db->fieldExists('required_role_id', 'miso_approval_requests')) {
            $this->db->table('miso_approval_requests')->where('required_role_id', $fromRoleId)->update(['required_role_id' => $toRoleId]);
        }

        $this->db->table('user_role')->where('id', $fromRoleId)->delete();
    }

    private function mapModulePermissionsAndMenus(): void
    {
        $roleIds = [];
        foreach ($this->db->table('user_role')->select('id, role_name')->get()->getResultArray() as $row) {
            $roleIds[(string) $row['role_name']] = (int) $row['id'];
        }

        $matrix = $this->moduleRoleMatrix();
        $now = gmdate('Y-m-d H:i:s');

        foreach (self::MODULE_CATALOG as $moduleKey => $meta) {
            if (! $this->db->tableExists($meta['permissions']) || ! $this->db->tableExists($meta['grants'])) {
                continue;
            }

            $permRows = $this->db->table($meta['permissions'])->select('id, permission_code')->get()->getResultArray();
            $codeToId = [];
            foreach ($permRows as $p) {
                $codeToId[(string) $p['permission_code']] = (int) $p['id'];
            }
            if ($codeToId === []) {
                continue;
            }

            // Ensure primary admin (role 1) has all permissions
            if ($this->db->table('user_role')->where('id', 1)->countAllResults() === 1) {
                $this->grantPermissions($meta['grants'], 1, array_values($codeToId), $now);
            }

            $roleMap = $matrix[$moduleKey] ?? [];
            foreach ($roleMap as $roleName => $patterns) {
                $roleId = $roleIds[$roleName] ?? 0;
                if ($roleId <= 0) {
                    continue;
                }
                $matchedIds = $this->matchPermissionIds($codeToId, $patterns);
                if ($matchedIds !== []) {
                    $this->grantPermissions($meta['grants'], $roleId, $matchedIds, $now);
                    $this->grantMenuAccessForUrls($roleId, $meta['menu_urls']);
                }
            }
        }
    }

    /**
     * @param array<string, int> $codeToId
     * @param list<string>       $patterns Exact permission codes or '*' / 'prefix.*' / '*.suffix'
     * @return list<int>
     */
    private function matchPermissionIds(array $codeToId, array $patterns): array
    {
        $ids = [];
        foreach ($patterns as $pattern) {
            if ($pattern === '*') {
                return array_values($codeToId);
            }
            foreach ($codeToId as $code => $id) {
                if ($pattern === $code) {
                    $ids[] = $id;
                } elseif (str_starts_with($pattern, '*.') && str_ends_with($code, substr($pattern, 1))) {
                    $ids[] = $id;
                } elseif (str_ends_with($pattern, '.*') && str_starts_with($code, substr($pattern, 0, -1))) {
                    $ids[] = $id;
                }
            }
        }
        return array_values(array_unique($ids));
    }

    /**
     * @param list<int> $permissionIds
     */
    private function grantPermissions(string $grantsTable, int $roleId, array $permissionIds, string $now): void
    {
        $hasCreatedAt = $this->db->fieldExists('created_at', $grantsTable);
        foreach ($permissionIds as $permId) {
            if ($this->db->table($grantsTable)->where(['role_id' => $roleId, 'permission_id' => $permId])->countAllResults() === 0) {
                $row = ['role_id' => $roleId, 'permission_id' => $permId];
                if ($hasCreatedAt) {
                    $row['created_at'] = $now;
                }
                $this->db->table($grantsTable)->insert($row);
            }
        }
    }

    /**
     * @param list<string> $urls
     */
    private function grantMenuAccessForUrls(int $roleId, array $urls): void
    {
        if (! $this->db->tableExists('user_menu') || ! $this->db->tableExists('user_access')) {
            return;
        }
        foreach ($urls as $url) {
            $menu = $this->db->table('user_menu')->where('url', $url)->get()->getRowArray();
            if ($menu === null) {
                continue;
            }
            $menuId = (int) $menu['id'];
            $catId = (int) ($menu['menu_category'] ?? 0);
            if ($catId > 0 && $this->db->table('user_access')->where(['role_id' => $roleId, 'menu_category_id' => $catId])->countAllResults() === 0) {
                $this->db->table('user_access')->insert(['role_id' => $roleId, 'menu_category_id' => $catId]);
            }
            if ($this->db->table('user_access')->where(['role_id' => $roleId, 'menu_id' => $menuId])->countAllResults() === 0) {
                $this->db->table('user_access')->insert(['role_id' => $roleId, 'menu_id' => $menuId]);
            }
        }
    }

    private function seedDefaultRoleScopes(): void
    {
        if (! $this->db->tableExists('ops_role_scopes')) {
            return;
        }

        $defaults = [
            'Executive'                 => 'executive',
            'Municipal Mayor'           => 'executive',
            'Municipal Vice Mayor'      => 'executive',
            'Auditor'                   => 'all',
            'Read-Only User'            => 'department',
            'Department Head'           => 'department',
            'Assistant Department Head' => 'department',
            'Records Officer'           => 'all',
            'Document Controller'       => 'all',
            'Transaction Officer'       => 'department',
            'Approver'                  => 'department',
            'Reviewer'                  => 'department',
            'Encoder'                   => 'department',
            'Employee'                  => 'own',
        ];

        $now = gmdate('Y-m-d H:i:s');
        foreach ($defaults as $roleName => $scopeType) {
            $role = $this->findRoleByNameInsensitive($roleName);
            if ($role === null) {
                continue;
            }
            $roleId = (int) $role['id'];
            foreach (['tdms', 'documents', 'transactions', 'executive'] as $moduleKey) {
                $exists = $this->db->table('ops_role_scopes')
                    ->where(['role_id' => $roleId, 'module_key' => $moduleKey])
                    ->countAllResults() > 0;
                if (! $exists) {
                    $this->db->table('ops_role_scopes')->insert([
                        'role_id'    => $roleId,
                        'module_key' => $moduleKey,
                        'scope_type' => $scopeType,
                        'updated_at' => $now,
                    ]);
                }
            }
        }
    }

    /**
     * Module => [Role Name => list of permission code patterns].
     * Read-Only User and Auditor are restricted to non-confidential view/report/audit permissions.
     *
     * @return array<string, array<string, list<string>>>
     */
    private function moduleRoleMatrix(): array
    {
        return [
            'cims' => [
                'Executive'        => ['*.view'],
                'Municipal Mayor'  => ['*.view', 'cims.certificates.approve'],
                'Department Head'  => ['*.view', '*.manage', 'cims.certificates.approve', 'cims.certificates.issue'],
                'Records Officer'  => ['*.view', '*.manage', 'cims.certificates.issue', 'cims.certificates.activate', 'cims.gis.manage'],
                'Document Controller' => ['*.view', '*.manage'],
                'Approver'         => ['*.view', 'cims.certificates.approve', 'cims.portal.links.review', 'cims.portal.requests.review'],
                'Reviewer'         => ['*.view', 'cims.portal.links.review', 'cims.portal.requests.review'],
                'Encoder'          => ['*.view', 'cims.certificates.view', 'cims.certificates.manage', 'cims.appointments.view', 'cims.appointments.manage', 'cims.gis.view', 'cims.gis.manage'],
                'Auditor'          => ['cims.certificates.view', 'cims.appointments.view', 'cims.gis.view', 'cims.reports.view'],
                'Read-Only User'   => ['cims.certificates.view', 'cims.appointments.view', 'cims.gis.view'],
            ],
            'hr_system' => [
                'Executive'                 => ['dashboard.view', 'employees.view', 'requests.view', 'attendance.view', 'reports.view'],
                'Municipal Mayor'           => ['dashboard.view', 'employees.view', 'requests.view', 'requests.manage', 'reports.view'],
                'Department Head'           => ['dashboard.view', 'employees.view', 'employees.manage', 'requests.view', 'requests.manage', 'attendance.view', 'attendance.manage', 'reports.view'],
                'Assistant Department Head' => ['dashboard.view', 'employees.view', 'requests.view', 'requests.manage', 'attendance.view', 'reports.view'],
                'Approver'                  => ['dashboard.view', 'requests.view', 'requests.manage'],
                'Reviewer'                  => ['dashboard.view', 'employees.view', 'requests.view', 'attendance.view'],
                'Encoder'                   => ['dashboard.view', 'employees.view', 'employees.manage', 'attendance.view', 'attendance.manage'],
                'Employee'                  => ['dashboard.view', 'requests.view'],
                'Auditor'                   => ['dashboard.view', 'employees.view', 'requests.view', 'payroll.view', 'attendance.view', 'reports.view'],
                'Read-Only User'            => ['dashboard.view', 'employees.view', 'attendance.view'],
            ],
            'business' => [
                'Executive'           => ['dashboard.view', '*.view'],
                'Municipal Mayor'     => ['dashboard.view', '*.view'],
                'Department Head'     => ['dashboard.view', '*.view', 'establishments.manage', 'templates.manage'],
                'Municipal Treasurer' => ['dashboard.view', '*.view'],
                'Approver'            => ['dashboard.view', '*.view'],
                'Reviewer'            => ['dashboard.view', '*.view'],
                'Encoder'             => ['dashboard.view', '*.view', 'establishments.manage'],
                'Auditor'             => ['dashboard.view', '*.view'],
                'Read-Only User'      => ['dashboard.view', 'compliance.view', 'issuances.view'],
            ],
            'market' => [
                'Executive'           => ['dashboard.view'],
                'Municipal Mayor'     => ['dashboard.view'],
                'Department Head'     => ['dashboard.view', 'stalls.manage', 'tenants.manage', 'assignments.manage', 'documents.manage', 'settings.manage'],
                'Municipal Treasurer' => ['dashboard.view', 'settings.manage'],
                'Approver'            => ['dashboard.view', 'assignments.manage'],
                'Reviewer'            => ['dashboard.view', 'documents.manage'],
                'Encoder'             => ['dashboard.view', 'stalls.manage', 'tenants.manage', 'assignments.manage', 'documents.manage'],
                'Auditor'             => ['dashboard.view'],
                'Read-Only User'      => ['dashboard.view'],
            ],
            'fleet' => [
                'Executive'       => ['dashboard.view', 'fuel.view', 'incidents.view'],
                'Municipal Mayor' => ['dashboard.view', 'fuel.view', 'incidents.view'],
                'GSO'             => ['dashboard.view', 'assignments.manage', 'fuel.view', 'incidents.view'],
                'Department Head' => ['dashboard.view', 'assignments.manage', 'fuel.view', 'incidents.view'],
                'Approver'        => ['dashboard.view', 'assignments.manage'],
                'Reviewer'        => ['dashboard.view', 'fuel.view', 'incidents.view'],
                'Encoder'         => ['dashboard.view', 'assignments.manage', 'fuel.view', 'incidents.view'],
                'Employee'        => ['dashboard.view'],
                'Auditor'         => ['dashboard.view', 'fuel.view', 'incidents.view'],
                'Read-Only User'  => ['dashboard.view', 'fuel.view', 'incidents.view'],
            ],
            'treasury' => [
                'Executive'            => ['dashboard.view', 'collections.view', 'rptas.view', 'finance.view', 'reports.view'],
                'Municipal Mayor'      => ['dashboard.view', 'collections.view', 'rptas.view', 'finance.view', 'reports.view'],
                'Municipal Treasurer'  => ['dashboard.view', 'collections.view', 'collections.manage', 'shifts.manage', 'rptas.view', 'rptas.manage', 'finance.view', 'finance.manage', 'reports.view', 'settings.manage'],
                'Municipal Accountant' => ['dashboard.view', 'collections.view', 'rptas.view', 'finance.view', 'finance.manage', 'reports.view'],
                'Budget Officer'       => ['dashboard.view', 'collections.view', 'finance.view', 'reports.view'],
                'Encoder'              => ['dashboard.view', 'collections.view', 'collections.manage', 'shifts.manage', 'rptas.view'],
                'Auditor'              => ['dashboard.view', 'collections.view', 'rptas.view', 'finance.view', 'reports.view'],
                'Read-Only User'       => ['dashboard.view', 'collections.view', 'rptas.view'],
            ],
            'tdms' => [
                'Executive'                 => ['dashboard.view', 'dashboard.executive', 'transactions.view', 'documents.view', 'reports.view', 'transactions.confidential.view', 'documents.confidential.view'],
                'Municipal Mayor'           => ['dashboard.view', 'dashboard.executive', 'transactions.view', 'transactions.approve', 'transactions.reject', 'documents.view', 'documents.approve', 'documents.reject', 'reports.view', 'transactions.confidential.view', 'documents.confidential.view'],
                'Municipal Vice Mayor'      => ['dashboard.view', 'dashboard.executive', 'transactions.view', 'documents.view', 'reports.view'],
                'Department Head'           => ['dashboard.view', 'dashboard.department', 'transactions.view', 'transactions.manage', 'transactions.create', 'transactions.edit', 'transactions.approve', 'transactions.reject', 'transactions.assign', 'transactions.reassign', 'transactions.route', 'transactions.release', 'transactions.print', 'transactions.export', 'documents.view', 'documents.manage', 'documents.create', 'documents.edit', 'documents.approve', 'documents.reject', 'documents.assign', 'documents.route', 'documents.release', 'documents.download', 'documents.print', 'documents.export', 'reports.view'],
                'Assistant Department Head' => ['dashboard.view', 'dashboard.department', 'transactions.view', 'transactions.manage', 'transactions.create', 'transactions.edit', 'transactions.assign', 'transactions.route', 'transactions.print', 'documents.view', 'documents.manage', 'documents.create', 'documents.edit', 'documents.route', 'documents.download', 'documents.print', 'reports.view'],
                'Records Officer'           => ['dashboard.view', 'dashboard.records', 'transactions.view', 'transactions.manage', 'transactions.create', 'transactions.edit', 'transactions.route', 'transactions.release', 'transactions.archive', 'transactions.restore', 'transactions.print', 'transactions.export', 'documents.view', 'documents.manage', 'documents.create', 'documents.edit', 'documents.assign', 'documents.route', 'documents.release', 'documents.archive', 'documents.restore', 'documents.download', 'documents.print', 'documents.export', 'workflow.manage', 'reports.view'],
                'Transaction Officer'       => ['dashboard.view', 'dashboard.monitoring', 'transactions.view', 'transactions.manage', 'transactions.create', 'transactions.edit', 'transactions.assign', 'transactions.reassign', 'transactions.route', 'transactions.release', 'transactions.print', 'transactions.export', 'documents.view', 'documents.download', 'documents.print', 'reports.view'],
                'Document Controller'       => ['dashboard.view', 'dashboard.records', 'documents.view', 'documents.manage', 'documents.create', 'documents.edit', 'documents.assign', 'documents.route', 'documents.release', 'documents.archive', 'documents.restore', 'documents.download', 'documents.print', 'documents.export', 'workflow.manage'],
                'Approver'                  => ['dashboard.view', 'transactions.view', 'transactions.approve', 'transactions.reject', 'documents.view', 'documents.approve', 'documents.reject', 'documents.download'],
                'Reviewer'                  => ['dashboard.view', 'transactions.view', 'transactions.route', 'documents.view', 'documents.route', 'documents.download'],
                'Encoder'                   => ['dashboard.view', 'transactions.view', 'transactions.create', 'transactions.edit', 'transactions.print', 'documents.view', 'documents.create', 'documents.edit', 'documents.download', 'documents.print'],
                'Employee'                  => ['dashboard.view', 'transactions.view', 'transactions.create', 'documents.view', 'documents.download'],
                'Auditor'                   => ['dashboard.view', 'dashboard.monitoring', 'transactions.view', 'transactions.export', 'documents.view', 'documents.download', 'documents.export', 'reports.view', 'audit.view'],
                'Read-Only User'            => ['dashboard.view', 'transactions.view', 'documents.view'],
            ],
            'waterworks' => [
                'Executive'           => ['dashboard.view'],
                'Municipal Mayor'     => ['dashboard.view', 'links.review'],
                'Department Head'     => ['dashboard.view', 'customers.manage', 'requests.submit', 'requests.review.waterworks', 'requests.complete', 'billing.manage', 'rates.manage', 'links.review'],
                'Municipal Treasurer' => ['dashboard.view', 'billing.manage', 'rates.manage'],
                'Approver'            => ['dashboard.view', 'requests.review.waterworks', 'links.review'],
                'Reviewer'            => ['dashboard.view', 'requests.review.waterworks', 'links.review'],
                'Encoder'             => ['dashboard.view', 'customers.manage', 'requests.submit', 'requests.complete', 'billing.manage'],
                'Auditor'             => ['dashboard.view'],
                'Read-Only User'      => ['dashboard.view'],
            ],
            'miso' => [
                'MISO Supervisor' => [
                    'miso.dashboard.view', 'miso.portal.view', 'miso.ticket.create', 'miso.ticket.view_own',
                    'miso.ticket.view_office', 'miso.ticket.view_all', 'miso.ticket.edit', 'miso.ticket.assign',
                    'miso.ticket.change_priority', 'miso.ticket.resolve', 'miso.ticket.acknowledge',
                    'miso.ticket.close', 'miso.ticket.reopen', 'miso.ticket.cancel', 'miso.ticket.escalate',
                    'miso.approval.review', 'miso.sla.manage', 'miso.asset.manage', 'miso.parts.manage',
                    'miso.maintenance.manage', 'miso.network.manage', 'miso.knowledge.manage',
                    'miso.reports.view_all', 'miso.audit.view',
                ],
                'MISO Technician' => [
                    'miso.dashboard.view', 'miso.portal.view', 'miso.ticket.create', 'miso.ticket.view_own',
                    'miso.ticket.view_all', 'miso.ticket.edit', 'miso.ticket.resolve', 'miso.parts.manage',
                    'miso.maintenance.manage', 'miso.network.manage', 'miso.asset.manage', 'miso.reports.view_all',
                ],
                'Department Head' => [
                    'miso.portal.view', 'miso.ticket.create', 'miso.ticket.view_own', 'miso.ticket.view_office',
                    'miso.ticket.acknowledge', 'miso.ticket.reopen', 'miso.approval.review',
                ],
                'Employee' => [
                    'miso.portal.view', 'miso.ticket.create', 'miso.ticket.view_own',
                    'miso.ticket.acknowledge', 'miso.ticket.reopen',
                ],
                'Executive' => ['miso.dashboard.view', 'miso.reports.view_all'],
                'Auditor'   => ['miso.dashboard.view', 'miso.ticket.view_all', 'miso.reports.view_all', 'miso.audit.view'],
            ],
            'procurement' => [
                'Employee'             => ['ppmp.view', 'ppmp.manage', 'ppmp.submit', 'ppmp.revise', 'ppmp.export', 'pr.view', 'pr.manage', 'pr.export', 'suppliers.view', 'noa.view', 'po.view', 'ntp.view'],
                'Department Head'      => ['ppmp.view', 'ppmp.manage', 'ppmp.submit', 'ppmp.revise', 'ppmp.export', 'pr.view', 'pr.manage', 'pr.submit', 'pr.export', 'suppliers.view', 'noa.view', 'po.view', 'ntp.view'],
                'Budget Officer'       => ['ppmp.view', 'ppmp.budget_verify', 'ppmp.return', 'ppmp.export', 'app.view', 'preferences.manage', 'pr.view', 'pr.budget_certify', 'pr.return', 'pr.export', 'suppliers.view', 'noa.view', 'noa.export', 'po.view', 'po.export', 'ntp.view', 'ntp.export'],
                'Municipal Treasurer'  => ['pr.view', 'pr.cash_verify', 'pr.return', 'pr.export', 'suppliers.view', 'noa.view', 'po.view', 'ntp.view'],
                'Municipal Accountant' => ['suppliers.view', 'noa.view', 'po.view', 'po.funds_certify', 'po.export', 'ntp.view'],
                'BAC Secretariat'      => ['ppmp.view', 'ppmp.return', 'ppmp.revise', 'ppmp.export', 'app.view', 'app.manage', 'preferences.manage', 'pr.view', 'pr.export', 'suppliers.view', 'suppliers.manage', 'noa.view', 'noa.manage', 'noa.conform', 'noa.export', 'po.view', 'po.manage', 'po.export', 'ntp.view', 'ntp.manage', 'ntp.export'],
                'GSO'                  => ['suppliers.view', 'suppliers.manage', 'noa.view', 'noa.export', 'po.view', 'po.manage', 'po.export', 'ntp.view', 'ntp.manage', 'ntp.export'],
                'Municipal Mayor'      => ['ppmp.view', 'ppmp.approve', 'ppmp.return', 'ppmp.export', 'app.view', 'app.manage', 'preferences.manage', 'pr.view', 'pr.approve', 'pr.return', 'pr.export', 'suppliers.view', 'noa.view', 'noa.manage', 'noa.export', 'po.view', 'po.approve', 'po.export', 'ntp.view', 'ntp.manage', 'ntp.export'],
                'MPDC'                 => ['ppmp.view', 'ppmp.export', 'app.view'],
                'Auditor'              => ['*.view', '*.export'],
                'Read-Only User'       => ['*.view'],
            ],
            'social_welfare' => [
                'Executive'           => ['sw.dashboard.view', 'sw.beneficiaries.view', 'sw.assistance.view', 'sw.cases.view_all', 'sw.reports.view'],
                'Municipal Mayor'     => ['sw.dashboard.view', 'sw.beneficiaries.view', 'sw.assistance.view', 'sw.assistance.approve', 'sw.cases.view_all', 'sw.reports.view'],
                'Department Head'     => ['sw.dashboard.view', 'sw.beneficiaries.view', 'sw.beneficiaries.manage', 'sw.documents.view', 'sw.documents.manage', 'sw.assistance.view', 'sw.assistance.assess', 'sw.assistance.approve', 'sw.assistance.override_cooldown', 'sw.funds.manage', 'sw.cases.view', 'sw.cases.view_all', 'sw.cases.manage', 'sw.reports.view', 'sw.signatories.manage'],
                'Approver'            => ['sw.dashboard.view', 'sw.beneficiaries.view', 'sw.assistance.view', 'sw.assistance.approve'],
                'Reviewer'            => ['sw.dashboard.view', 'sw.beneficiaries.view', 'sw.assistance.view', 'sw.assistance.assess', 'sw.cases.view', 'sw.cases.manage'],
                'Encoder'             => ['sw.dashboard.view', 'sw.beneficiaries.view', 'sw.beneficiaries.manage', 'sw.assistance.view', 'sw.assistance.intake'],
                'Municipal Treasurer' => ['sw.dashboard.view', 'sw.assistance.view', 'sw.assistance.disburse', 'sw.funds.manage', 'sw.reports.view'],
                'Auditor'             => ['sw.dashboard.view', 'sw.beneficiaries.view', 'sw.assistance.view', 'sw.reports.view'],
                'Read-Only User'      => ['sw.dashboard.view', 'sw.assistance.view'],
            ],
            'legislative' => [
                'SB Secretary'         => ['*'],
                'Municipal Vice Mayor' => ['legis.dashboard.view', 'legis.measures.view', 'legis.committees.view', 'legis.sessions.view', 'legis.sessions.manage', 'legis.voting.cast', 'legis.voting.manage'],
                'SB Member'            => ['legis.dashboard.view', 'legis.measures.view', 'legis.measures.manage', 'legis.committees.view', 'legis.committees.manage', 'legis.sessions.view', 'legis.voting.cast'],
                'Committee Staff'      => ['legis.dashboard.view', 'legis.measures.view', 'legis.committees.view', 'legis.committees.manage', 'legis.sessions.view'],
                'SP Liaison'           => ['legis.dashboard.view', 'legis.measures.view', 'legis.executive.act'],
                'Municipal Mayor'      => ['legis.dashboard.view', 'legis.measures.view', 'legis.executive.act'],
                'Auditor'              => ['legis.dashboard.view', 'legis.measures.view', 'legis.committees.view', 'legis.sessions.view'],
                'Read-Only User'       => ['legis.dashboard.view', 'legis.measures.view', 'legis.committees.view', 'legis.sessions.view'],
            ],
        ];
    }
}
