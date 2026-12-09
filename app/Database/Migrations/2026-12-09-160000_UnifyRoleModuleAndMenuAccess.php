<?php

namespace App\Database\Migrations;

use App\Services\RoleAccessService;
use CodeIgniter\Database\Migration;

class UnifyRoleModuleAndMenuAccess extends Migration
{
    public function up()
    {
        $options = $this->db->DBDriver === 'MySQLi'
            ? ['ENGINE' => 'InnoDB', 'CHARACTER SET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']
            : [];

        // 1. Create budget_permissions & budget_role_permissions additively
        if (! $this->db->tableExists('budget_permissions')) {
            $this->forge->addField([
                'id'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'permission_code'  => ['type' => 'VARCHAR', 'constraint' => 100],
                'permission_label' => ['type' => 'VARCHAR', 'constraint' => 220],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('permission_code', 'uq_budget_permissions_code');
            $this->forge->createTable('budget_permissions', true, $options);
        }

        if (! $this->db->tableExists('budget_role_permissions')) {
            $this->forge->addField([
                'role_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'permission_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'created_at'    => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey(['role_id', 'permission_id'], true);
            $this->forge->createTable('budget_role_permissions', true, $options);
        }

        $now = gmdate('Y-m-d H:i:s');
        $budgetCodeToId = [];
        foreach (RoleAccessService::BUDGET_PERMISSION_LABELS as $code => $label) {
            $existing = $this->db->table('budget_permissions')->where('permission_code', $code)->get()->getRowArray();
            if ($existing === null) {
                $this->db->table('budget_permissions')->insert([
                    'permission_code'  => $code,
                    'permission_label' => $label,
                ]);
                $budgetCodeToId[$code] = (int) $this->db->insertID();
            } else {
                $budgetCodeToId[$code] = (int) $existing['id'];
            }
        }

        if (! $this->db->tableExists('user_role')) {
            return;
        }

        $rolesByName = [];
        $allRoles = $this->db->table('user_role')->select('id, role_name')->get()->getResultArray();
        foreach ($allRoles as $r) {
            $rolesByName[strtolower(trim((string) ($r['role_name'] ?? '')))] = (int) $r['id'];
        }

        // Grant all Budget permissions to primary admin (role 1)
        if ($this->db->table('user_role')->where('id', 1)->countAllResults() === 1) {
            $this->grantCatalogIds('budget_role_permissions', 1, array_values($budgetCodeToId), $now);
        }

        // 2. Map Budget permissions to canonical LGU roles (aligned with BudgetPolicyService::MATRIX)
        $budgetRoleMap = [
            'budget officer'       => array_keys($budgetCodeToId),
            'municipal mayor'      => [
                'budget.dashboard.view', 'budget.info.view', 'budget.preparation.view', 'budget.preparation.approve',
                'budget.authorization.view', 'budget.authorization.approve', 'budget.review.view',
                'budget.execution.view', 'budget.execution.manage', 'budget.cafoa.view', 'budget.cafoa.request',
                'budget.accountability.view', 'budget.lbp_forms.view', 'budget.settings.view',
            ],
            'municipal treasurer'  => [
                'budget.dashboard.view', 'budget.info.view', 'budget.preparation.view', 'budget.preparation.approve',
                'budget.authorization.view', 'budget.review.view', 'budget.execution.view',
                'budget.cafoa.view', 'budget.disbursement.manage', 'budget.accountability.view',
                'budget.lbp_forms.view', 'budget.lbp_forms.manage', 'budget.settings.view',
            ],
            'municipal accountant' => [
                'budget.dashboard.view', 'budget.info.view', 'budget.preparation.view', 'budget.preparation.manage',
                'budget.preparation.approve', 'budget.authorization.view', 'budget.review.view', 'budget.execution.view',
                'budget.cafoa.view', 'budget.cafoa.verify_cash', 'budget.disbursement.manage',
                'budget.accountability.view', 'budget.accountability.close', 'budget.lbp_forms.view',
                'budget.lbp_forms.manage', 'budget.settings.view', 'budget.settings.manage',
            ],
            'mpdc'                 => [
                'budget.dashboard.view', 'budget.info.view', 'budget.preparation.view', 'budget.preparation.manage',
                'budget.preparation.approve', 'budget.authorization.view', 'budget.review.view',
                'budget.cafoa.view', 'budget.accountability.view', 'budget.lbp_forms.view', 'budget.settings.view',
            ],
            'department head'      => [
                'budget.dashboard.view', 'budget.info.view', 'budget.preparation.view', 'budget.preparation.manage',
                'budget.authorization.view', 'budget.review.view', 'budget.execution.view', 'budget.execution.manage',
                'budget.cafoa.view', 'budget.cafoa.request', 'budget.accountability.view', 'budget.settings.view',
            ],
            'sb member'            => [
                'budget.dashboard.view', 'budget.info.view', 'budget.preparation.view',
                'budget.authorization.view', 'budget.authorization.manage', 'budget.authorization.approve',
                'budget.review.view', 'budget.execution.view', 'budget.cafoa.view', 'budget.cafoa.request',
                'budget.accountability.view', 'budget.lbp_forms.view', 'budget.settings.view',
            ],
            'municipal vice mayor' => [
                'budget.dashboard.view', 'budget.info.view', 'budget.preparation.view',
                'budget.authorization.view', 'budget.authorization.manage', 'budget.authorization.approve',
                'budget.review.view', 'budget.execution.view', 'budget.cafoa.view', 'budget.cafoa.request',
                'budget.accountability.view', 'budget.lbp_forms.view', 'budget.settings.view',
            ],
            'sb secretary'         => [
                'budget.dashboard.view', 'budget.info.view', 'budget.preparation.view',
                'budget.authorization.view', 'budget.authorization.manage', 'budget.review.view',
                'budget.accountability.view', 'budget.lbp_forms.view',
            ],
            'executive'            => [
                'budget.dashboard.view', 'budget.info.view', 'budget.preparation.view', 'budget.authorization.view',
                'budget.review.view', 'budget.execution.view', 'budget.cafoa.view', 'budget.accountability.view',
                'budget.lbp_forms.view', 'budget.settings.view',
            ],
            'auditor'              => [
                'budget.dashboard.view', 'budget.info.view', 'budget.preparation.view', 'budget.authorization.view',
                'budget.review.view', 'budget.execution.view', 'budget.cafoa.view', 'budget.accountability.view',
                'budget.lbp_forms.view', 'budget.settings.view',
            ],
            'read-only user'       => [
                'budget.dashboard.view', 'budget.info.view', 'budget.accountability.view', 'budget.lbp_forms.view',
            ],
        ];

        foreach ($budgetRoleMap as $lowerName => $codes) {
            $rid = $rolesByName[$lowerName] ?? 0;
            if ($rid > 0) {
                $ids = array_values(array_filter(array_map(static fn (string $c): ?int => $budgetCodeToId[$c] ?? null, $codes)));
                $this->grantCatalogIds('budget_role_permissions', $rid, $ids, $now);
            }
        }

        // 3. Map TTS, WordPress, and FreePBX permissions to canonical roles if tables exist
        $this->mapCatalogByCodes('tts_permissions', 'tts_role_permissions', $rolesByName, [
            'miso supervisor' => ['*'],
            'miso technician' => ['tts.studio.access', 'tts.synthesize.sync', 'tts.synthesize.queue', 'tts.presets.personal', 'tts.presets.shared', 'tts.lexicon.personal', 'tts.lexicon.global', 'tts.audio.download'],
            'records officer' => ['tts.studio.access', 'tts.synthesize.sync', 'tts.synthesize.queue', 'tts.presets.personal', 'tts.lexicon.personal', 'tts.audio.download'],
            'executive'       => ['tts.studio.access', 'tts.audio.download', 'tts.audit.view'],
            'auditor'         => ['tts.studio.access', 'tts.audit.view'],
        ], $now);

        $this->mapCatalogByCodes('wp_permissions', 'wp_role_permissions', $rolesByName, [
            'miso supervisor' => ['syspref.wordpress.view', 'syspref.wordpress.manage_connection', 'syspref.wordpress.manage_mappings', 'syspref.wordpress.trigger_sync'],
            'records officer' => ['syspref.wordpress.view', 'syspref.wordpress.trigger_sync'],
            'executive'       => ['syspref.wordpress.view'],
            'auditor'         => ['syspref.wordpress.view'],
        ], $now);

        if ($this->db->tableExists('lgu_pbx_role_permissions')) {
            $pbxRoleMap = [
                'miso supervisor' => [
                    'pbx.settings.view', 'pbx.settings.manage', 'pbx.routing.manage', 'pbx.calls.view_own',
                    'pbx.calls.view_office', 'pbx.calls.view_all', 'pbx.recordings.play', 'pbx.calls.originate',
                    'pbx.tts.manage', 'pbx.broadcast.manage',
                ],
                'miso technician' => ['pbx.settings.view', 'pbx.routing.manage', 'pbx.calls.view_own', 'pbx.calls.view_all', 'pbx.calls.originate', 'pbx.tts.manage'],
                'executive'       => ['pbx.calls.view_all', 'pbx.broadcast.manage'],
                'municipal mayor' => ['pbx.calls.view_all', 'pbx.broadcast.manage'],
                'department head' => ['pbx.calls.view_own', 'pbx.calls.view_office', 'pbx.calls.originate'],
                'employee'        => ['pbx.calls.view_own', 'pbx.calls.originate'],
            ];
            $hasCreated = $this->db->fieldExists('created_at', 'lgu_pbx_role_permissions');
            $hasUpdated = $this->db->fieldExists('updated_at', 'lgu_pbx_role_permissions');
            foreach ($pbxRoleMap as $lowerName => $keys) {
                $rid = $rolesByName[$lowerName] ?? 0;
                if ($rid <= 0) {
                    continue;
                }
                foreach ($keys as $permKey) {
                    $exists = $this->db->table('lgu_pbx_role_permissions')
                        ->where(['role_id' => $rid, 'permission_key' => $permKey])
                        ->countAllResults() > 0;
                    if (! $exists) {
                        $row = ['role_id' => $rid, 'permission_key' => $permKey];
                        if ($hasCreated) {
                            $row['created_at'] = $now;
                        }
                        if ($hasUpdated) {
                            $row['updated_at'] = $now;
                        }
                        $this->db->table('lgu_pbx_role_permissions')->insert($row);
                    }
                }
            }
        }

        // 4. Synchronize user_access menus, submenus, and categories for all roles from their granted permissions
        if ($this->db->tableExists('user_access') && $this->db->tableExists('user_menu')) {
            $service = new RoleAccessService($this->db);
            foreach ($allRoles as $roleRow) {
                $rid = (int) ($roleRow['id'] ?? 0);
                if ($rid <= 0) {
                    continue;
                }

                // Clean up mismatched MISO Helpdesk menu grant if role lacks miso.dashboard.view
                if ($rid !== 1 && $this->db->tableExists('miso_permissions') && $this->db->tableExists('miso_role_permissions')) {
                    $hasMisoAdmin = $this->db->table('miso_role_permissions rp')
                        ->join('miso_permissions p', 'p.id = rp.permission_id')
                        ->where('rp.role_id', $rid)
                        ->where('p.permission_code', 'miso.dashboard.view')
                        ->countAllResults() > 0;
                    if (! $hasMisoAdmin) {
                        $misoAdminMenu = $this->db->table('user_menu')->where('url', 'miso/dashboard')->get()->getRowArray();
                        if ($misoAdminMenu !== null) {
                            $this->db->table('user_access')->where(['role_id' => $rid, 'menu_id' => (int) $misoAdminMenu['id']])->delete();
                        }
                    }
                }

                $catalog = $service->buildRoleCatalog($rid);
                $menuIds = [];
                $submenuIds = [];

                foreach ($catalog as $moduleData) {
                    foreach ($moduleData['navigation_items'] as $nav) {
                        if ($nav['granted']) {
                            if ($nav['kind'] === 'menu') {
                                $menuIds[$nav['id']] = true;
                            } elseif ($nav['kind'] === 'submenu') {
                                $submenuIds[$nav['id']] = true;
                            }
                        }
                    }
                    foreach ($moduleData['permissions'] as $perm) {
                        if ($perm['granted']) {
                            if ($perm['linked_menu_id'] > 0) {
                                $menuIds[$perm['linked_menu_id']] = true;
                            }
                            if ($perm['linked_submenu_id'] > 0) {
                                $submenuIds[$perm['linked_submenu_id']] = true;
                            }
                        }
                    }
                }

                $dashboardMenu = $this->db->table('user_menu')->where('url', 'dashboard')->get()->getRowArray();
                if ($dashboardMenu !== null) {
                    $menuIds[(int) $dashboardMenu['id']] = true;
                }

                foreach (array_keys($submenuIds) as $sid) {
                    $sub = $this->db->table('user_submenu')->where('id', $sid)->get()->getRowArray();
                    if ($sub !== null && (int) ($sub['menu'] ?? 0) > 0) {
                        $menuIds[(int) $sub['menu']] = true;
                    }
                    $this->ensureUserAccess($rid, 'submenu_id', $sid);
                }

                foreach (array_keys($menuIds) as $mid) {
                    $this->ensureUserAccess($rid, 'menu_id', $mid);
                    $mRow = $this->db->table('user_menu')->where('id', $mid)->get()->getRowArray();
                    $catId = (int) ($mRow['menu_category'] ?? 0);
                    if ($catId > 0) {
                        $this->ensureUserAccess($rid, 'menu_category_id', $catId);
                    }
                }
            }
        }
    }

    public function down()
    {
        $this->forge->dropTable('budget_role_permissions', true);
        $this->forge->dropTable('budget_permissions', true);
    }

    /**
     * @param list<int> $permIds
     */
    private function grantCatalogIds(string $grantTable, int $roleId, array $permIds, string $now): void
    {
        $hasCreatedAt = $this->db->fieldExists('created_at', $grantTable);
        foreach ($permIds as $pid) {
            if ($this->db->table($grantTable)->where(['role_id' => $roleId, 'permission_id' => $pid])->countAllResults() === 0) {
                $row = ['role_id' => $roleId, 'permission_id' => $pid];
                if ($hasCreatedAt) {
                    $row['created_at'] = $now;
                }
                $this->db->table($grantTable)->insert($row);
            }
        }
    }

    /**
     * @param array<string, int>          $rolesByName
     * @param array<string, list<string>> $roleCodeMap
     */
    private function mapCatalogByCodes(string $permTable, string $grantTable, array $rolesByName, array $roleCodeMap, string $now): void
    {
        if (! $this->db->tableExists($permTable) || ! $this->db->tableExists($grantTable)) {
            return;
        }
        $codeToId = [];
        foreach ($this->db->table($permTable)->select('id, permission_code')->get()->getResultArray() as $row) {
            $codeToId[(string) $row['permission_code']] = (int) $row['id'];
        }
        if ($codeToId === []) {
            return;
        }
        foreach ($roleCodeMap as $lowerName => $codes) {
            $rid = $rolesByName[$lowerName] ?? 0;
            if ($rid <= 0) {
                continue;
            }
            $ids = $codes === ['*']
                ? array_values($codeToId)
                : array_values(array_filter(array_map(static fn (string $c): ?int => $codeToId[$c] ?? null, $codes)));
            $this->grantCatalogIds($grantTable, $rid, $ids, $now);
        }
    }

    private function ensureUserAccess(int $roleId, string $column, int $targetId): void
    {
        if ($targetId <= 0) {
            return;
        }
        $exists = $this->db->table('user_access')
            ->where(['role_id' => $roleId, $column => $targetId])
            ->countAllResults() > 0;
        if (! $exists) {
            $row = [
                'role_id'          => $roleId,
                'menu_category_id' => null,
                'menu_id'          => null,
                'submenu_id'       => null,
            ];
            $row[$column] = $targetId;
            $this->db->table('user_access')->insert($row);
        }
    }
}
