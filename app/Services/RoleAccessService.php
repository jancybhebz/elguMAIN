<?php

namespace App\Services;

use App\Filters\RoleFilter;
use App\Models\ApplicationModel;
use App\Models\PbxPermissionModel;
use CodeIgniter\Database\BaseConnection;

class RoleAccessService
{
    /**
     * Canonical registry of modules managed in Users & Roles -> Role Access.
     *
     * type:
     *  - 'catalog'  : standard *_permissions + *_role_permissions tables
     *  - 'key_grant': single grant table storing (role_id, permission_key) strings
     *  - 'menu_only': navigation/page access controlled directly via user_access
     *
     * @var array<string, array{
     *   label: string,
     *   type: string,
     *   permissions?: string,
     *   grants?: string,
     *   menu_urls: list<string>,
     *   base_url: string,
     *   supports_scope: bool
     * }>
     */
    public const MODULE_DEFINITIONS = [
        'workspace' => [
            'label'          => 'Workspace & Internal Communications',
            'type'           => 'menu_only',
            'menu_urls'      => ['dashboard', 'executive-dashboard', 'notifications', 'announcements', 'messages'],
            'base_url'       => '/dashboard',
            'supports_scope' => false,
        ],
        'cims' => [
            'label'          => 'Citizen Information Management System',
            'type'           => 'catalog',
            'permissions'    => 'cims_permissions',
            'grants'         => 'cims_role_permissions',
            'menu_urls'      => ['cims'],
            'base_url'       => '/cims',
            'supports_scope' => true,
        ],
        'hr_system' => [
            'label'          => 'HR System',
            'type'           => 'catalog',
            'permissions'    => 'hr_system_permissions',
            'grants'         => 'hr_system_role_permissions',
            'menu_urls'      => ['hr-system'],
            'base_url'       => '/hr-system',
            'supports_scope' => true,
        ],
        'business' => [
            'label'          => 'Business Permits',
            'type'           => 'catalog',
            'permissions'    => 'business_permissions',
            'grants'         => 'business_role_permissions',
            'menu_urls'      => ['business-permits'],
            'base_url'       => '/business-permits',
            'supports_scope' => true,
        ],
        'market' => [
            'label'          => 'Public Market',
            'type'           => 'catalog',
            'permissions'    => 'market_permissions',
            'grants'         => 'market_role_permissions',
            'menu_urls'      => ['public-market'],
            'base_url'       => '/public-market',
            'supports_scope' => true,
        ],
        'fleet' => [
            'label'          => 'Fleet Management',
            'type'           => 'catalog',
            'permissions'    => 'fleet_permissions',
            'grants'         => 'fleet_role_permissions',
            'menu_urls'      => ['fleet'],
            'base_url'       => '/fleet',
            'supports_scope' => true,
        ],
        'treasury' => [
            'label'          => 'Treasury and Finance',
            'type'           => 'catalog',
            'permissions'    => 'treasury_permissions',
            'grants'         => 'treasury_role_permissions',
            'menu_urls'      => ['treasury'],
            'base_url'       => '/treasury',
            'supports_scope' => true,
        ],
        'budget' => [
            'label'          => 'Municipal Budget Management',
            'type'           => 'catalog',
            'permissions'    => 'budget_permissions',
            'grants'         => 'budget_role_permissions',
            'menu_urls'      => ['budget'],
            'base_url'       => '/budget',
            'supports_scope' => true,
        ],
        'tdms' => [
            'label'          => 'Transaction and Document Management',
            'type'           => 'catalog',
            'permissions'    => 'tdms_permissions',
            'grants'         => 'tdms_role_permissions',
            'menu_urls'      => ['transaction-documents'],
            'base_url'       => '/transaction-documents',
            'supports_scope' => true,
        ],
        'waterworks' => [
            'label'          => 'Waterworks',
            'type'           => 'catalog',
            'permissions'    => 'waterworks_permissions',
            'grants'         => 'waterworks_role_permissions',
            'menu_urls'      => ['waterworks'],
            'base_url'       => '/waterworks',
            'supports_scope' => true,
        ],
        'miso' => [
            'label'          => 'MISO Helpdesk & Ticketing',
            'type'           => 'catalog',
            'permissions'    => 'miso_permissions',
            'grants'         => 'miso_role_permissions',
            'menu_urls'      => ['miso/dashboard', 'miso/my-dashboard'],
            'base_url'       => '/miso/dashboard',
            'supports_scope' => true,
        ],
        'procurement' => [
            'label'          => 'Procurement (PPMP & APP)',
            'type'           => 'catalog',
            'permissions'    => 'procurement_permissions',
            'grants'         => 'procurement_role_permissions',
            'menu_urls'      => ['procurement'],
            'base_url'       => '/procurement',
            'supports_scope' => true,
        ],
        'social_welfare' => [
            'label'          => 'Social Welfare Assistance',
            'type'           => 'catalog',
            'permissions'    => 'sw_permissions',
            'grants'         => 'sw_role_permissions',
            'menu_urls'      => ['social-welfare'],
            'base_url'       => '/social-welfare',
            'supports_scope' => true,
        ],
        'legislative' => [
            'label'          => 'Legislative Information System (SB)',
            'type'           => 'catalog',
            'permissions'    => 'legis_permissions',
            'grants'         => 'legis_role_permissions',
            'menu_urls'      => ['legislative', 'sb-legislative'],
            'base_url'       => '/legislative',
            'supports_scope' => true,
        ],
        'pbx' => [
            'label'          => 'FreePBX Telephony & Broadcast',
            'type'           => 'key_grant',
            'grants'         => 'lgu_pbx_role_permissions',
            'menu_urls'      => [],
            'base_url'       => '/admin/pbx',
            'supports_scope' => false,
        ],
        'wordpress' => [
            'label'          => 'WordPress Portal Integration',
            'type'           => 'catalog',
            'permissions'    => 'wp_permissions',
            'grants'         => 'wp_role_permissions',
            'menu_urls'      => [],
            'base_url'       => '/system-preferences/wordpress',
            'supports_scope' => false,
        ],
        'tts' => [
            'label'          => 'Generative Voice TTS Studio',
            'type'           => 'catalog',
            'permissions'    => 'tts_permissions',
            'grants'         => 'tts_role_permissions',
            'menu_urls'      => ['tts'],
            'base_url'       => '/tts',
            'supports_scope' => false,
        ],
        'system_admin' => [
            'label'          => 'System Administration',
            'type'           => 'menu_only',
            'menu_urls'      => ['users', 'menu-management', 'system-preferences', 'template-designer'],
            'base_url'       => '/system-preferences',
            'supports_scope' => false,
        ],
    ];

    /**
     * Human-readable labels for FreePBX key-based permissions.
     *
     * @var array<string, string>
     */
    public const PBX_PERMISSION_LABELS = [
        'pbx.settings.view'   => 'View FreePBX connection settings and status',
        'pbx.settings.manage' => 'Configure FreePBX credentials, webhook secrets, and CDR sync',
        'pbx.routing.manage'  => 'Manage department IVR mappings and user SIP extensions',
        'pbx.calls.view_own'  => 'View own extension call logs and screen-pops',
        'pbx.calls.view_office' => 'View department call logs and call threads',
        'pbx.calls.view_all'  => 'View system-wide municipal call logs',
        'pbx.recordings.play' => 'Stream call audio recordings',
        'pbx.calls.originate' => 'Originate click-to-call AMI calls',
        'pbx.tts.manage'      => 'Synthesize and deploy telephony TTS voice prompts',
        'pbx.broadcast.manage'=> 'Create and dispatch emergency/community voice broadcasts',
        'pbx.pii.unmask'      => 'Reveal masked caller PII numbers (RA 10173 audited)',
    ];

    /**
     * Canonical Budget permissions aligned with BudgetPolicyService resources.
     *
     * @var array<string, string>
     */
    public const BUDGET_PERMISSION_LABELS = [
        'budget.dashboard.view'       => 'View Budget Executive Dashboard & Knowledge Hub',
        'budget.info.view'            => 'View & Export Budget Management Guide (/budget/info)',
        'budget.preparation.view'     => 'View Budget Preparation, Proposals, MFOs & Plantilla',
        'budget.preparation.manage'   => 'Create & Update Budget Proposals, Line Items, MFOs & Plantilla',
        'budget.preparation.approve'  => 'LFC / MPDC / Mayor Evaluation & Verification of Proposals',
        'budget.authorization.view'   => 'View SB Budget Authorization & Appropriation Ordinances',
        'budget.authorization.manage' => 'Record SB Deliberations & Draft Appropriation Figures',
        'budget.authorization.approve'=> 'Transmit Executive Budget, Enact Ordinance & Transmit to SP',
        'budget.review.view'          => 'View Sangguniang Panlalawigan (SP) 90-Day Review Status',
        'budget.review.approve'       => 'Record Sangguniang Panlalawigan Review Actions',
        'budget.execution.view'       => 'View Allotments (ARO) & Sec. 336 Realignments',
        'budget.execution.manage'     => 'Release ARO Allotments & Post Sec. 336 Realignments',
        'budget.cafoa.view'           => 'View CAFOA Registry & Obligation Ledgers',
        'budget.cafoa.request'        => 'Create CAFOA & Sign Box A (Requesting Official)',
        'budget.cafoa.certify_budget' => 'Certify CAFOA Box B Existence of Appropriation (Budget Officer)',
        'budget.cafoa.verify_cash'    => 'Verify CAFOA Box C Obligation & Cash Availability (Accountant)',
        'budget.disbursement.manage'  => 'Post Partial/Final DV Disbursements & Liquidations',
        'budget.accountability.view'  => 'View SAAODB Accountability Reports & Utilization',
        'budget.accountability.close' => 'Close Fiscal Year & Export Official SAAODB Workbooks',
        'budget.lbp_forms.view'       => 'View & Export LBP Forms 1–7 (PDF & Excel)',
        'budget.lbp_forms.manage'     => 'Prepare & Certify LBP Form 1 Revenue Estimates',
        'budget.settings.view'        => 'View Fiscal Years, AIP Registry, UACS & Statutory Caps',
        'budget.settings.manage'      => 'Configure Fiscal Years, AIP Items & UACS Account Codes',
    ];

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    /**
     * Build the unified Module + Menu Access permission catalog for a role.
     *
     * @return array<string, array{
     *   key: string,
     *   label: string,
     *   base_url: string,
     *   supports_scope: bool,
     *   granted_count: int,
     *   total_count: int,
     *   navigation_items: list<array{
     *     kind: string,
     *     id: int,
     *     parent_menu_id: int,
     *     category_id: int,
     *     category_name: string,
     *     menu_name: string,
     *     menu_url: string,
     *     granted: bool
     *   }>,
     *   permissions: list<array{
     *     id: int|string,
     *     permission_code: string,
     *     display_label: string,
     *     granted: bool,
     *     menu_name: string,
     *     menu_url: string,
     *     linked_menu_id: int,
     *     linked_submenu_id: int,
     *     is_visibility_action: bool
     *   }>
     * }>
     */
    public function buildRoleCatalog(int $roleId): array
    {
        $navIndex = $this->loadNavigationIndex($roleId);
        $claimedMenuIds = [];
        $catalog = [];

        foreach (self::MODULE_DEFINITIONS as $moduleKey => $definition) {
            $moduleMenus = [];
            foreach ($definition['menu_urls'] as $menuUrl) {
                $norm = strtolower(trim($menuUrl, '/'));
                if (isset($navIndex['menus_by_url'][$norm])) {
                    $menuRow = $navIndex['menus_by_url'][$norm];
                    $moduleMenus[] = $menuRow;
                    $claimedMenuIds[(int) $menuRow['id']] = true;
                }
            }

            $navigationItems = $this->buildNavigationItemsForMenus($moduleMenus, $navIndex);
            $permissions = [];

            if ($definition['type'] === 'catalog') {
                $permTable  = $definition['permissions'] ?? '';
                $grantTable = $definition['grants'] ?? '';
                if (! $this->db->tableExists($permTable) || ! $this->db->tableExists($grantTable)) {
                    if ($navigationItems === []) {
                        continue;
                    }
                } else {
                    $permRows = $this->db->table($permTable)->orderBy('permission_code', 'ASC')->get()->getResultArray();
                    $grantedIds = array_map('intval', array_column(
                        $this->db->table($grantTable)->select('permission_id')->where('role_id', $roleId)->get()->getResultArray(),
                        'permission_id'
                    ));

                    foreach ($permRows as $row) {
                        $code = (string) ($row['permission_code'] ?? '');
                        $displayLabel = (string) ($row['permission_label'] ?? $row['description'] ?? $code);
                        $routeMeta = $this->resolvePermissionRouteMeta($moduleKey, $code, $definition, $moduleMenus, $navIndex);
                        $granted = $roleId === 1 ? true : in_array((int) $row['id'], $grantedIds, true);

                        $permissions[] = [
                            'id'                   => (int) $row['id'],
                            'permission_code'      => $code,
                            'display_label'        => $displayLabel,
                            'granted'              => $granted,
                            'menu_name'            => $routeMeta['menu_name'],
                            'menu_url'             => $routeMeta['menu_url'],
                            'linked_menu_id'       => $routeMeta['linked_menu_id'],
                            'linked_submenu_id'    => $routeMeta['linked_submenu_id'],
                            'is_visibility_action' => $this->isVisibilityPermissionCode($code),
                        ];
                    }
                }
            } elseif ($definition['type'] === 'key_grant') {
                $grantTable = $definition['grants'] ?? '';
                if (! $this->db->tableExists($grantTable)) {
                    continue;
                }
                $grantedKeys = array_map('strval', array_column(
                    $this->db->table($grantTable)->select('permission_key')->where('role_id', $roleId)->get()->getResultArray(),
                    'permission_key'
                ));
                $allKeys = class_exists(PbxPermissionModel::class)
                    ? PbxPermissionModel::ALL_PERMISSIONS
                    : array_keys(self::PBX_PERMISSION_LABELS);

                foreach ($allKeys as $code) {
                    $routeMeta = $this->resolvePermissionRouteMeta($moduleKey, $code, $definition, $moduleMenus, $navIndex);
                    $permissions[] = [
                        'id'                   => $code,
                        'permission_code'      => $code,
                        'display_label'        => self::PBX_PERMISSION_LABELS[$code] ?? $code,
                        'granted'              => $roleId === 1 ? true : in_array($code, $grantedKeys, true),
                        'menu_name'            => $routeMeta['menu_name'],
                        'menu_url'             => $routeMeta['menu_url'],
                        'linked_menu_id'       => $routeMeta['linked_menu_id'],
                        'linked_submenu_id'    => $routeMeta['linked_submenu_id'],
                        'is_visibility_action' => $this->isVisibilityPermissionCode($code),
                    ];
                }
            }

            if ($navigationItems === [] && $permissions === []) {
                continue;
            }

            $grantedCount = count(array_filter($permissions, static fn (array $p): bool => $p['granted']))
                + count(array_filter($navigationItems, static fn (array $n): bool => $n['granted']));
            $totalCount = count($permissions) + count($navigationItems);

            $catalog[$moduleKey] = [
                'key'              => $moduleKey,
                'label'            => $definition['label'],
                'base_url'         => $definition['base_url'],
                'supports_scope'   => $definition['supports_scope'],
                'granted_count'    => $grantedCount,
                'total_count'      => $totalCount,
                'navigation_items' => $navigationItems,
                'permissions'      => $permissions,
            ];
        }

        // Append any custom / unclaimed menus created via Menu Management
        $unclaimedMenus = [];
        foreach ($navIndex['menus_by_id'] as $menuId => $menuRow) {
            if (! isset($claimedMenuIds[$menuId])) {
                $unclaimedMenus[] = $menuRow;
            }
        }
        if ($unclaimedMenus !== []) {
            $customNavItems = $this->buildNavigationItemsForMenus($unclaimedMenus, $navIndex);
            if ($customNavItems !== []) {
                $catalog['custom_menus'] = [
                    'key'              => 'custom_menus',
                    'label'            => 'Custom & Additional Menus',
                    'base_url'         => '/',
                    'supports_scope'   => false,
                    'granted_count'    => count(array_filter($customNavItems, static fn (array $n): bool => $n['granted'])),
                    'total_count'      => count($customNavItems),
                    'navigation_items' => $customNavItems,
                    'permissions'      => [],
                ];
            }
        }

        return $catalog;
    }

    /**
     * Save module action grants, data scopes, and synchronized menu access atomically.
     *
     * @param array<string, mixed> $postedModules  module_permissions[moduleKey][]
     * @param array<string, mixed> $postedMenuAccess menu_access[menus][] and menu_access[submenus][]
     * @param array<string, mixed> $postedScopes   role_scopes[moduleKey][scope_type|department_ids]
     */
    public function saveRoleAccess(
        int $roleId,
        array $postedModules,
        array $postedMenuAccess = [],
        array $postedScopes = [],
        ?ApplicationModel $appModel = null
    ): void {
        $navIndex = $this->loadNavigationIndex($roleId);
        $explicitMenus = array_values(array_unique(array_filter(
            array_map('intval', is_array($postedMenuAccess['menus'] ?? null) ? $postedMenuAccess['menus'] : []),
            static fn (int $id): bool => $id > 0
        )));
        $explicitSubmenus = array_values(array_unique(array_filter(
            array_map('intval', is_array($postedMenuAccess['submenus'] ?? null) ? $postedMenuAccess['submenus'] : []),
            static fn (int $id): bool => $id > 0
        )));

        $requiredMenuIds = [];
        $requiredSubmenuIds = [];
        $now = gmdate('Y-m-d H:i:s');

        $this->db->transBegin();

        try {
            foreach (self::MODULE_DEFINITIONS as $moduleKey => $definition) {
                $moduleMenus = [];
                foreach ($definition['menu_urls'] as $menuUrl) {
                    $norm = strtolower(trim($menuUrl, '/'));
                    if (isset($navIndex['menus_by_url'][$norm])) {
                        $moduleMenus[] = $navIndex['menus_by_url'][$norm];
                    }
                }

                if ($definition['type'] === 'catalog') {
                    $permTable  = $definition['permissions'] ?? '';
                    $grantTable = $definition['grants'] ?? '';
                    if (! $this->db->tableExists($permTable) || ! $this->db->tableExists($grantTable)) {
                        continue;
                    }

                    $permissions = $this->db->table($permTable)->get()->getResultArray();
                    $validIds = array_map('intval', array_column($permissions, 'id'));
                    $rawSelected = is_array($postedModules[$moduleKey] ?? null) ? $postedModules[$moduleKey] : [];
                    $selected = array_values(array_unique(array_intersect(array_map('intval', $rawSelected), $validIds)));

                    // Administrator role 1 retains full grants on catalog modules
                    if ($roleId === 1) {
                        $selected = $validIds;
                    }

                    // Implicit .manage -> .view rule
                    $codeToId = [];
                    $idToCode = [];
                    foreach ($permissions as $perm) {
                        $pid  = (int) $perm['id'];
                        $code = (string) ($perm['permission_code'] ?? '');
                        $codeToId[$code] = $pid;
                        $idToCode[$pid]  = $code;
                    }

                    foreach ($selected as $pid) {
                        $code = $idToCode[$pid] ?? '';
                        if (str_ends_with($code, '.manage')) {
                            $viewCode = substr($code, 0, -strlen('.manage')) . '.view';
                            if (isset($codeToId[$viewCode])) {
                                $selected[] = $codeToId[$viewCode];
                            }
                        }
                    }
                    $selected = array_values(array_unique($selected));

                    $this->db->table($grantTable)->where('role_id', $roleId)->delete();
                    $hasCreatedAt = $this->db->fieldExists('created_at', $grantTable);
                    foreach ($selected as $permissionId) {
                        $grant = ['role_id' => $roleId, 'permission_id' => $permissionId];
                        if ($hasCreatedAt) {
                            $grant['created_at'] = $now;
                        }
                        $this->db->table($grantTable)->insert($grant);

                        $code = $idToCode[$permissionId] ?? '';
                        $meta = $this->resolvePermissionRouteMeta($moduleKey, $code, $definition, $moduleMenus, $navIndex);
                        if ($meta['linked_menu_id'] > 0) {
                            $requiredMenuIds[$meta['linked_menu_id']] = true;
                        }
                        if ($meta['linked_submenu_id'] > 0) {
                            $requiredSubmenuIds[$meta['linked_submenu_id']] = true;
                        }
                    }
                } elseif ($definition['type'] === 'key_grant') {
                    $grantTable = $definition['grants'] ?? '';
                    if (! $this->db->tableExists($grantTable)) {
                        continue;
                    }

                    $allKeys = class_exists(PbxPermissionModel::class)
                        ? PbxPermissionModel::ALL_PERMISSIONS
                        : array_keys(self::PBX_PERMISSION_LABELS);
                    $rawSelected = is_array($postedModules[$moduleKey] ?? null) ? array_map('strval', $postedModules[$moduleKey]) : [];
                    $selectedKeys = $roleId === 1
                        ? $allKeys
                        : array_values(array_unique(array_intersect($rawSelected, $allKeys)));

                    // Implicit .manage -> .view for pbx.settings.manage
                    if (in_array('pbx.settings.manage', $selectedKeys, true) && in_array('pbx.settings.view', $allKeys, true)) {
                        $selectedKeys[] = 'pbx.settings.view';
                        $selectedKeys = array_values(array_unique($selectedKeys));
                    }

                    $this->db->table($grantTable)->where('role_id', $roleId)->delete();
                    $hasCreatedAt = $this->db->fieldExists('created_at', $grantTable);
                    $hasUpdatedAt = $this->db->fieldExists('updated_at', $grantTable);
                    foreach ($selectedKeys as $permKey) {
                        $row = ['role_id' => $roleId, 'permission_key' => $permKey];
                        if ($hasCreatedAt) {
                            $row['created_at'] = $now;
                        }
                        if ($hasUpdatedAt) {
                            $row['updated_at'] = $now;
                        }
                        $this->db->table($grantTable)->insert($row);
                    }
                }
            }

            // Persist ops_role_scopes
            if ($postedScopes !== []) {
                $model = $appModel ?? new ApplicationModel($this->db);
                foreach ($postedScopes as $modKey => $scopeConfig) {
                    if (is_array($scopeConfig)) {
                        $model->saveRoleScope(
                            $roleId,
                            (string) $modKey,
                            (string) ($scopeConfig['scope_type'] ?? 'department'),
                            (array) ($scopeConfig['department_ids'] ?? [])
                        );
                    }
                }
            }

            // Synchronize user_access (categories, menus, submenus)
            if ($this->db->tableExists('user_access')) {
                $finalSubmenuIds = [];
                foreach ($explicitSubmenus as $subId) {
                    if (isset($navIndex['submenus_by_id'][$subId])) {
                        $finalSubmenuIds[$subId] = true;
                    }
                }
                foreach (array_keys($requiredSubmenuIds) as $subId) {
                    if (isset($navIndex['submenus_by_id'][$subId])) {
                        $finalSubmenuIds[$subId] = true;
                    }
                }

                $finalMenuIds = [];
                foreach ($explicitMenus as $menuId) {
                    if (isset($navIndex['menus_by_id'][$menuId])) {
                        $finalMenuIds[$menuId] = true;
                    }
                }
                foreach (array_keys($requiredMenuIds) as $menuId) {
                    if (isset($navIndex['menus_by_id'][$menuId])) {
                        $finalMenuIds[$menuId] = true;
                    }
                }
                // Any granted submenu requires its parent menu
                foreach (array_keys($finalSubmenuIds) as $subId) {
                    $parentMenuId = (int) ($navIndex['submenus_by_id'][$subId]['menu'] ?? 0);
                    if ($parentMenuId > 0 && isset($navIndex['menus_by_id'][$parentMenuId])) {
                        $finalMenuIds[$parentMenuId] = true;
                    }
                }

                // Safeguard primary administrator (role 1) from losing core navigation
                if ($roleId === 1) {
                    foreach (array_keys($navIndex['menus_by_id']) as $menuId) {
                        $finalMenuIds[$menuId] = true;
                    }
                    foreach (array_keys($navIndex['submenus_by_id']) as $subId) {
                        $finalSubmenuIds[$subId] = true;
                    }
                } else {
                    // Always keep /dashboard accessible if the role has at least one module/menu grant
                    if (($finalMenuIds !== [] || $requiredMenuIds !== []) && isset($navIndex['menus_by_url']['dashboard'])) {
                        $finalMenuIds[(int) $navIndex['menus_by_url']['dashboard']['id']] = true;
                    }
                }

                // Derive required menu categories automatically from granted menus
                $finalCategoryIds = [];
                foreach (array_keys($finalMenuIds) as $menuId) {
                    $catId = (int) ($navIndex['menus_by_id'][$menuId]['menu_category'] ?? 0);
                    if ($catId > 0) {
                        $finalCategoryIds[$catId] = true;
                    }
                }

                $this->db->table('user_access')->where('role_id', $roleId)->delete();
                foreach (array_keys($finalCategoryIds) as $catId) {
                    $this->db->table('user_access')->insert([
                        'role_id'          => $roleId,
                        'menu_category_id' => $catId,
                        'menu_id'          => null,
                        'submenu_id'       => null,
                    ]);
                }
                foreach (array_keys($finalMenuIds) as $menuId) {
                    $this->db->table('user_access')->insert([
                        'role_id'          => $roleId,
                        'menu_category_id' => null,
                        'menu_id'          => $menuId,
                        'submenu_id'       => null,
                    ]);
                }
                foreach (array_keys($finalSubmenuIds) as $subId) {
                    $this->db->table('user_access')->insert([
                        'role_id'          => $roleId,
                        'menu_category_id' => null,
                        'menu_id'          => null,
                        'submenu_id'       => $subId,
                    ]);
                }
            }

            if (! $this->db->transStatus()) {
                throw new \RuntimeException('Unified role and menu permissions could not be saved.');
            }

            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    /**
     * Returns mapped human-readable module labels for every role in $roles.
     *
     * @param list<array<string, mixed>> $roles
     * @return array<int, list<string>>
     */
    public function getAssignedModulesByRole(array $roles): array
    {
        $roleIds = array_values(array_filter(array_map(static fn (array $r): int => (int) ($r['id'] ?? 0), $roles)));
        $modulesByRole = array_fill_keys($roleIds, []);
        if ($roleIds === []) {
            return [];
        }

        $adminRoleIds = [];
        $roleNamesById = [];
        foreach ($roles as $role) {
            $rid = (int) ($role['id'] ?? 0);
            $rname = (string) ($role['role_name'] ?? '');
            $roleNamesById[$rid] = $rname;
            if ($rid === 1 || RoleFilter::normalizeRole($rname) === 'administrator') {
                $adminRoleIds[] = $rid;
            }
        }
        $nonAdminRoleIds = array_values(array_diff($roleIds, $adminRoleIds));

        $menusByUrl = [];
        $accessMenusByRole = [];
        if ($this->db->tableExists('user_menu') && $this->db->tableExists('user_access')) {
            foreach ($this->db->table('user_menu')->select('id, title, url')->get()->getResultArray() as $m) {
                $menusByUrl[strtolower(trim((string) ($m['url'] ?? ''), '/'))] = $m;
            }
            $accessRows = $this->db->table('user_access')
                ->select('role_id, menu_id')
                ->whereIn('role_id', $roleIds)
                ->where('menu_id IS NOT NULL', null, false)
                ->get()
                ->getResultArray();
            foreach ($accessRows as $ar) {
                $accessMenusByRole[(int) $ar['role_id']][(int) $ar['menu_id']] = true;
            }
        }

        foreach (self::MODULE_DEFINITIONS as $moduleKey => $definition) {
            // Skip generic workspace from cluttering role badges unless it's the only access; keep executive/operational modules clear
            if ($moduleKey === 'workspace') {
                continue;
            }

            $label = $definition['label'];

            if ($definition['type'] === 'catalog') {
                $permTable  = $definition['permissions'] ?? '';
                $grantTable = $definition['grants'] ?? '';
                if ($this->db->tableExists($permTable) && $this->db->tableExists($grantTable)) {
                    foreach ($adminRoleIds as $rid) {
                        $modulesByRole[$rid][] = $label;
                    }
                    if ($nonAdminRoleIds !== []) {
                        $rows = $this->db->table($grantTable . ' rp')
                            ->select('rp.role_id')
                            ->join($permTable . ' perms', 'perms.id = rp.permission_id')
                            ->whereIn('rp.role_id', $nonAdminRoleIds)
                            ->groupBy('rp.role_id')
                            ->get()
                            ->getResultArray();
                        foreach ($rows as $row) {
                            $rid = (int) $row['role_id'];
                            if (isset($modulesByRole[$rid])) {
                                $modulesByRole[$rid][] = $label;
                            }
                        }
                    }
                    continue;
                }

                // Fallback for Budget before budget_permissions migration runs
                if ($moduleKey === 'budget') {
                    foreach ($adminRoleIds as $rid) {
                        $modulesByRole[$rid][] = $label;
                    }
                    $budgetMenuId = (int) ($menusByUrl['budget']['id'] ?? 0);
                    foreach ($nonAdminRoleIds as $rid) {
                        $budgetSlug = \App\Services\Budget\BudgetPolicyService::normalizeRole($roleNamesById[$rid] ?? '');
                        $inBudgetMatrix = in_array($budgetSlug, ['mayor', 'budget_officer', 'treasurer', 'accountant', 'mpdc', 'dept_head', 'sb_user'], true);
                        $hasBudgetMenu = $budgetMenuId > 0 && isset($accessMenusByRole[$rid][$budgetMenuId]);
                        if ($inBudgetMatrix || $hasBudgetMenu) {
                            $modulesByRole[$rid][] = $label;
                        }
                    }
                }
            } elseif ($definition['type'] === 'key_grant') {
                $grantTable = $definition['grants'] ?? '';
                if (! $this->db->tableExists($grantTable)) {
                    continue;
                }
                foreach ($adminRoleIds as $rid) {
                    $modulesByRole[$rid][] = $label;
                }
                if ($nonAdminRoleIds !== []) {
                    $rows = $this->db->table($grantTable)
                        ->select('role_id')
                        ->whereIn('role_id', $nonAdminRoleIds)
                        ->groupBy('role_id')
                        ->get()
                        ->getResultArray();
                    foreach ($rows as $row) {
                        $rid = (int) $row['role_id'];
                        if (isset($modulesByRole[$rid])) {
                            $modulesByRole[$rid][] = $label;
                        }
                    }
                }
            } elseif ($definition['type'] === 'menu_only' && $moduleKey === 'system_admin') {
                foreach ($adminRoleIds as $rid) {
                    $modulesByRole[$rid][] = $label;
                }
                foreach ($nonAdminRoleIds as $rid) {
                    foreach ($definition['menu_urls'] as $url) {
                        $mid = (int) ($menusByUrl[$url]['id'] ?? 0);
                        if ($mid > 0 && isset($accessMenusByRole[$rid][$mid])) {
                            $modulesByRole[$rid][] = $label;
                            break;
                        }
                    }
                }
            }
        }

        foreach ($modulesByRole as $rid => $list) {
            $modulesByRole[$rid] = array_values(array_unique($list));
        }

        return $modulesByRole;
    }

    /**
     * Resolve Menu Name, canonical URL, and linked menu/submenu IDs for an action permission.
     *
     * @param array<string, mixed>       $definition
     * @param list<array<string, mixed>> $moduleMenus
     * @param array<string, mixed>       $navIndex
     * @return array{menu_name: string, menu_url: string, linked_menu_id: int, linked_submenu_id: int}
     */
    private function resolvePermissionRouteMeta(
        string $moduleKey,
        string $code,
        array $definition,
        array $moduleMenus,
        array $navIndex
    ): array {
        $primaryMenu = $moduleMenus[0] ?? null;
        $primaryMenuId = (int) ($primaryMenu['id'] ?? 0);
        $primaryMenuTitle = (string) ($primaryMenu['title'] ?? $definition['label']);
        $primaryMenuUrl = '/' . ltrim((string) ($primaryMenu['url'] ?? $definition['base_url']), '/');

        // Special handling for MISO dual menus (miso/dashboard vs miso/my-dashboard)
        if ($moduleKey === 'miso') {
            $portalCodes = ['miso.portal.view', 'miso.ticket.view_own', 'miso.ticket.create', 'miso.ticket.acknowledge', 'miso.ticket.reopen'];
            if (in_array($code, $portalCodes, true)) {
                $myMenu = $navIndex['menus_by_url']['miso/my-dashboard'] ?? null;
                return [
                    'menu_name'         => (string) ($myMenu['title'] ?? 'My IT Requests'),
                    'menu_url'          => '/miso/my-dashboard',
                    'linked_menu_id'    => (int) ($myMenu['id'] ?? 0),
                    'linked_submenu_id' => 0,
                ];
            }
            $hdMenu = $navIndex['menus_by_url']['miso/dashboard'] ?? $primaryMenu;
            $hdId = (int) ($hdMenu['id'] ?? 0);
            $hdTitle = (string) ($hdMenu['title'] ?? 'MISO Helpdesk');
            [$section, $path] = match (true) {
                str_starts_with($code, 'miso.dashboard.') => ['Command Center', '/miso/dashboard'],
                str_starts_with($code, 'miso.approval.')  => ['Approvals', '/miso/approvals'],
                str_starts_with($code, 'miso.asset.'), str_starts_with($code, 'miso.parts.') => ['IT Assets & Parts', '/miso/assets'],
                str_starts_with($code, 'miso.maintenance.'), str_starts_with($code, 'miso.network.') => ['Maintenance & Network', '/miso/maintenance'],
                str_starts_with($code, 'miso.knowledge.') => ['Knowledge Base', '/miso/knowledge'],
                str_starts_with($code, 'miso.reports.')   => ['Reports', '/miso/reports'],
                str_starts_with($code, 'miso.settings.'), str_starts_with($code, 'miso.sla.'), str_starts_with($code, 'miso.audit.') => ['Settings', '/miso/settings'],
                default                                   => ['Tickets', '/miso/tickets'],
            };

            return [
                'menu_name'         => $hdTitle . ' → ' . $section,
                'menu_url'          => $path,
                'linked_menu_id'    => $hdId,
                'linked_submenu_id' => 0,
            ];
        }

        [$subSlug, $fallbackSection, $fallbackPath] = $this->mapPermissionSubroute($moduleKey, $code, $primaryMenuUrl);

        if ($primaryMenuId > 0 && $subSlug !== '' && isset($navIndex['submenus_by_menu'][$primaryMenuId][$subSlug])) {
            $subRow = $navIndex['submenus_by_menu'][$primaryMenuId][$subSlug];
            $baseSlug = trim((string) ($primaryMenu['url'] ?? ''), '/');
            return [
                'menu_name'         => $primaryMenuTitle . ' → ' . (string) $subRow['title'],
                'menu_url'          => '/' . ($baseSlug !== '' ? $baseSlug . '/' : '') . trim((string) $subRow['url'], '/'),
                'linked_menu_id'    => $primaryMenuId,
                'linked_submenu_id' => (int) $subRow['id'],
            ];
        }

        $menuLabel = $fallbackSection !== '' && $fallbackSection !== $primaryMenuTitle
            ? $primaryMenuTitle . ' → ' . $fallbackSection
            : $primaryMenuTitle;

        return [
            'menu_name'         => $menuLabel,
            'menu_url'          => $fallbackPath !== '' ? $fallbackPath : $primaryMenuUrl,
            'linked_menu_id'    => $primaryMenuId,
            'linked_submenu_id' => 0,
        ];
    }

    /**
     * Map (moduleKey, permissionCode) to [submenuSlug, sectionTitle, routePath].
     *
     * @return array{0: string, 1: string, 2: string}
     */
    private function mapPermissionSubroute(string $moduleKey, string $code, string $baseUrl): array
    {
        return match ($moduleKey) {
            'cims' => match (true) {
                str_starts_with($code, 'cims.dashboard.')            => ['dashboard', 'Dashboard', '/cims/dashboard'],
                str_starts_with($code, 'cims.citizens.'), str_starts_with($code, 'cims.exports.'), str_starts_with($code, 'cims.identification.'), str_starts_with($code, 'cims.qr.') => ['citizens', 'Citizen Registry', '/cims/citizens'],
                str_starts_with($code, 'cims.households.')           => ['households', 'Households', '/cims/households'],
                str_starts_with($code, 'cims.verification.')         => ['verification', 'Verification Queue', '/cims/verification'],
                str_starts_with($code, 'cims.documents.')            => ['documents', 'Supporting Documents', '/cims/documents'],
                str_starts_with($code, 'cims.identity.duplicates.')  => ['duplicates', 'Duplicate Review', '/cims/duplicates'],
                str_starts_with($code, 'cims.identity.merge.')       => ['merges', 'Merge Review', '/cims/merges'],
                str_starts_with($code, 'cims.relationships.')        => ['relationship-review', 'Relationship Review', '/cims/relationship-review'],
                str_starts_with($code, 'cims.certificates.')         => ['certificates', 'Certificates', '/cims/certificates'],
                str_starts_with($code, 'cims.appointments.')         => ['appointments', 'Appointments', '/cims/appointments'],
                str_starts_with($code, 'cims.notifications.')        => ['notifications', 'Notifications', '/cims/notifications'],
                str_starts_with($code, 'cims.portal.links.')         => ['portal-links', 'Portal Links', '/cims/portal-links'],
                str_starts_with($code, 'cims.portal.requests.')      => ['portal-requests', 'Portal Requests', '/cims/portal-requests'],
                str_starts_with($code, 'cims.imports.')              => ['imports', 'Citizen Imports', '/cims/imports'],
                str_starts_with($code, 'cims.cbms.')                 => ['cbms', 'CBMS Rounds', '/cims/cbms'],
                str_starts_with($code, 'cims.gis.')                  => ['mapping', 'Household Mapping', '/cims/mapping'],
                str_starts_with($code, 'cims.reports.')              => ['reports', 'Reports', '/cims/reports'],
                str_starts_with($code, 'cims.classifications.'), str_starts_with($code, 'cims.permissions.'), str_starts_with($code, 'cims.audit.') => ['cims-preferences', 'Preferences', '/cims/preferences'],
                default                                              => ['dashboard', 'Registry', '/cims'],
            },
            'procurement' => match (true) {
                str_starts_with($code, 'ppmp.')        => ['ppmp', 'PPMP Registry', '/procurement/ppmp'],
                str_starts_with($code, 'app.')         => ['app', 'APP Consolidation', '/procurement/app'],
                str_starts_with($code, 'pr.')          => ['pr', 'Purchase Requests (PR)', '/procurement/pr'],
                str_starts_with($code, 'suppliers.')   => ['suppliers', 'Suppliers Registry', '/procurement/suppliers'],
                str_starts_with($code, 'noa.')         => ['awards', 'Notice of Award (NOA)', '/procurement/awards'],
                str_starts_with($code, 'po.')          => ['po', 'Purchase Orders (PO)', '/procurement/po'],
                str_starts_with($code, 'ntp.')         => ['ntp', 'Notice to Proceed (NTP)', '/procurement/ntp'],
                str_starts_with($code, 'preferences.') => ['preferences', 'PPMP & APP Preferences', '/procurement/preferences'],
                default                                => ['', 'Procurement', '/procurement'],
            },
            'budget' => match (true) {
                str_starts_with($code, 'budget.dashboard.')      => ['overview', 'Executive Dashboard', '/budget/overview'],
                str_starts_with($code, 'budget.info.')           => ['info', 'Budget Guide', '/budget/info'],
                str_starts_with($code, 'budget.preparation.')    => ['preparation', 'Budget Preparation', '/budget/preparation'],
                str_starts_with($code, 'budget.authorization.')  => ['authorization', 'Authorization (SB)', '/budget/authorization'],
                str_starts_with($code, 'budget.review.')         => ['review', 'SP Review', '/budget/review'],
                str_starts_with($code, 'budget.execution.')      => ['execution', 'Execution & ARO', '/budget/execution'],
                str_starts_with($code, 'budget.cafoa.'), str_starts_with($code, 'budget.disbursement.') => ['cafoa', 'CAFOA & Obligations', '/budget/cafoa'],
                str_starts_with($code, 'budget.accountability.') => ['accountability', 'SAAODB & Accountability', '/budget/accountability'],
                str_starts_with($code, 'budget.lbp_forms.')      => ['lbp-forms', 'LBP Forms 1-7', '/budget/lbp-forms'],
                str_starts_with($code, 'budget.settings.')       => ['settings', 'Budget Settings', '/budget/settings'],
                default                                          => ['overview', 'Budget Management', '/budget'],
            },
            'tts' => match (true) {
                str_starts_with($code, 'tts.lexicon.')  => ['tts-lexicon', 'Pronunciation Lexicon', '/tts/tts-lexicon'],
                str_starts_with($code, 'tts.settings.') => ['tts-settings', 'TTS Engine & Quota Settings', '/tts/tts-settings'],
                default                                 => ['voice-studio', 'Synthesis Studio', '/tts/voice-studio'],
            },
            'waterworks' => match (true) {
                str_starts_with($code, 'dashboard.')       => ['dashboard', 'Dashboard', '/waterworks/dashboard'],
                str_starts_with($code, 'customers.')       => ['customers', 'Consumers', '/waterworks/customers'],
                $code === 'requests.complete'              => ['work-orders', 'Work Orders', '/waterworks/work-orders'],
                str_starts_with($code, 'requests.')        => ['requests', 'Service Requests', '/waterworks/requests'],
                str_starts_with($code, 'billing.'), str_starts_with($code, 'payments.') => ['ledger', 'Billing & Ledger', '/waterworks/ledger'],
                str_starts_with($code, 'rates.')           => ['rates', 'Tariffs & Areas', '/waterworks/rates'],
                str_starts_with($code, 'imports.')         => ['imports', 'Data Imports', '/waterworks/imports'],
                str_starts_with($code, 'links.')           => ['links', 'Citizen Links', '/waterworks/links'],
                str_starts_with($code, 'permissions.')     => ['permissions', 'Permissions', '/waterworks/permissions'],
                default                                    => ['', 'Waterworks', '/waterworks'],
            },
            'business' => match (true) {
                str_starts_with($code, 'dashboard.')      => ['dashboard', 'Dashboard', '/business-permits/dashboard'],
                str_starts_with($code, 'establishments.') => ['establishments', 'Establishments', '/business-permits/establishments'],
                str_starts_with($code, 'imports.')        => ['imports', 'Batch Imports', '/business-permits/imports'],
                str_starts_with($code, 'inspections.')    => ['inspections', 'Inspections', '/business-permits/inspections'],
                str_starts_with($code, 'compliance.')     => ['compliance', 'Compliance Monitor', '/business-permits/compliance-monitoring'],
                str_starts_with($code, 'cases.')          => ['cases', 'Cases', '/business-permits/cases'],
                str_starts_with($code, 'notices.'), str_starts_with($code, 'enforcement.') => ['notices', 'Notices & Enforcement', '/business-permits/compliance-notices'],
                str_starts_with($code, 'issuances.')      => ['issuances', 'Issuances', '/business-permits/issuances'],
                str_starts_with($code, 'templates.')      => ['templates', 'Business Templates', '/business-permits/templates'],
                default                                   => ['', 'Business Permits', '/business-permits'],
            },
            'market' => match (true) {
                str_starts_with($code, 'dashboard.')   => ['dashboard', 'Dashboard', '/public-market/dashboard'],
                str_starts_with($code, 'stalls.')      => ['stalls', 'Sections & Stalls', '/public-market/stalls'],
                str_starts_with($code, 'tenants.')     => ['tenants', 'Tenants', '/public-market/tenants'],
                str_starts_with($code, 'assignments.'), str_starts_with($code, 'documents.') => ['assignments', 'Stall Assignments & Leases', '/public-market/assignments'],
                str_starts_with($code, 'settings.')    => ['settings', 'Market Settings', '/public-market/settings'],
                str_starts_with($code, 'permissions.') => ['permissions', 'Permissions', '/public-market/permissions'],
                default                                => ['', 'Public Market', '/public-market'],
            },
            'hr_system' => match (true) {
                str_starts_with($code, 'employees.') => ['employees', 'Employee Directory', '/hr-system/employees'],
                str_starts_with($code, 'requests.')  => ['requests', 'Work Authority Requests', '/hr-system/requests'],
                str_starts_with($code, 'settings.')  => ['reference-data', 'Reference Data', '/hr-system/reference-data'],
                default                              => ['', 'HR Dashboard', '/hr-system'],
            },
            'fleet' => match (true) {
                str_starts_with($code, 'vehicles.')    => ['vehicles', 'Vehicles', '/fleet#vehicles'],
                str_starts_with($code, 'drivers.')     => ['drivers', 'Drivers', '/fleet#drivers'],
                str_starts_with($code, 'assignments.') => ['assignments', 'Assignments', '/fleet#assignments'],
                str_starts_with($code, 'trips.')       => ['trips', 'Trip Tickets', '/fleet#trips'],
                str_starts_with($code, 'fuel.')        => ['fuel', 'Fuel Requests & Issuance', '/fleet#fuel'],
                str_starts_with($code, 'maintenance.') => ['maintenance', 'Maintenance', '/fleet#maintenance'],
                str_starts_with($code, 'documents.')   => ['documents', 'Vehicle Documents', '/fleet#documents'],
                str_starts_with($code, 'incidents.')   => ['incidents', 'Incident Reports', '/fleet#incidents'],
                str_starts_with($code, 'costs.'), str_starts_with($code, 'reports.') => ['reports', 'Cost Ledger & Reports', '/fleet#reports'],
                str_starts_with($code, 'settings.')    => ['settings', 'Fleet Settings', '/fleet#settings'],
                str_starts_with($code, 'permissions.') => ['permissions', 'Permissions', '/fleet/permissions'],
                default                                => ['', 'Fleet Dashboard', '/fleet'],
            },
            'treasury' => match (true) {
                str_starts_with($code, 'dashboard.')   => ['dashboard', 'Dashboard', '/treasury/dashboard'],
                str_starts_with($code, 'collections.'), str_starts_with($code, 'shifts.') => ['cashier', 'Cashier & Collections', '/treasury/cashier'],
                str_starts_with($code, 'rptas.')       => ['rptas', 'Properties & RPTAS', '/treasury/rptas'],
                str_starts_with($code, 'finance.')     => ['finance', 'Payables & Deposits', '/treasury/finance'],
                str_starts_with($code, 'reports.')     => ['reports', 'Revenue Reports', '/treasury/reports'],
                str_starts_with($code, 'settings.')    => ['', 'Treasury Preferences', '/system-preferences#treasury-finance-panel'],
                str_starts_with($code, 'permissions.') => ['permissions', 'Permissions', '/treasury/permissions'],
                default                                => ['', 'Treasury & Finance', '/treasury'],
            },
            'tdms' => match (true) {
                $code === 'dashboard.executive'         => ['', 'Executive Dashboard', '/executive-dashboard'],
                str_starts_with($code, 'dashboard.')    => ['', 'TDMS Dashboard', '/transaction-documents'],
                str_starts_with($code, 'transactions.') => ['transactions', 'Transactions', '/transaction-documents/transactions'],
                str_starts_with($code, 'documents.')    => ['documents', 'Document Archive', '/transaction-documents/documents'],
                str_starts_with($code, 'workflow.')     => ['workflow', 'Routing Workflow', '/transaction-documents/workflow'],
                str_starts_with($code, 'reports.')      => ['reports', 'Reports & Exports', '/transaction-documents/transactions'],
                str_starts_with($code, 'audit.')        => ['audit', 'Audit Log', '/transaction-documents/audit'],
                str_starts_with($code, 'settings.')     => ['', 'TDMS Preferences', '/system-preferences#tdms-settings'],
                str_starts_with($code, 'permissions.')  => ['permissions', 'Permissions', '/transaction-documents/permissions'],
                default                                 => ['', 'Transaction & Documents', '/transaction-documents'],
            },
            'social_welfare' => match (true) {
                str_starts_with($code, 'sw.dashboard.')     => ['dashboard', 'Dashboard', '/social-welfare/dashboard'],
                str_starts_with($code, 'sw.beneficiaries.'), str_starts_with($code, 'sw.documents.') => ['beneficiaries', 'Beneficiaries & Vault', '/social-welfare/beneficiaries'],
                str_starts_with($code, 'sw.assistance.'), str_starts_with($code, 'sw.funds.') => ['assistance', 'AICS Assistance & Funds', '/social-welfare/assistance'],
                str_starts_with($code, 'sw.cases.')         => ['cases', 'Case Management', '/social-welfare/cases'],
                str_starts_with($code, 'sw.reports.')       => ['reports', 'Compliance Reports', '/social-welfare/reports'],
                str_starts_with($code, 'sw.signatories.')   => ['signatories', 'Signatories', '/social-welfare/signatories'],
                str_starts_with($code, 'sw.permissions.')   => ['permissions', 'Permissions', '/social-welfare/permissions'],
                default                                     => ['', 'Social Welfare', '/social-welfare'],
            },
            'legislative' => match (true) {
                str_starts_with($code, 'legis.dashboard.')   => ['dashboard', 'Dashboard', '/legislative/dashboard'],
                str_starts_with($code, 'legis.measures.'), str_starts_with($code, 'legis.executive.') => ['measures', 'Ordinances & Resolutions', '/legislative/measures'],
                str_starts_with($code, 'legis.committees.')  => ['committees', 'Committees & Referrals', '/legislative/committees'],
                str_starts_with($code, 'legis.sessions.'), str_starts_with($code, 'legis.voting.') => ['sessions', 'SB Sessions & Roll-Call', '/legislative/sessions'],
                str_starts_with($code, 'legis.settings.')    => ['preferences', 'Preferences', '/legislative/preferences'],
                str_starts_with($code, 'legis.permissions.') => ['permissions', 'Permissions', '/legislative/permissions'],
                default                                      => ['', 'Legislative (LIS)', '/legislative'],
            },
            'pbx' => match (true) {
                str_starts_with($code, 'pbx.calls.'), str_starts_with($code, 'pbx.recordings.'), str_starts_with($code, 'pbx.pii.') => ['', 'Call Logs & Recordings', '/admin/pbx/call-logs'],
                str_starts_with($code, 'pbx.broadcast.') => ['', 'Voice Broadcasts', '/admin/pbx/broadcasts'],
                default                                  => ['', 'FreePBX Settings & TTS', '/system-preferences#freepbx-integration'],
            },
            'wordpress' => ['', 'WordPress Portal Settings', '/system-preferences/wordpress'],
            default     => ['', '', $baseUrl],
        };
    }

    private function isVisibilityPermissionCode(string $code): bool
    {
        return str_ends_with($code, '.view')
            || str_contains($code, '.view_')
            || str_ends_with($code, '.access');
    }

    /**
     * @param list<array<string, mixed>> $menus
     * @param array<string, mixed>       $navIndex
     * @return list<array{
     *   kind: string,
     *   id: int,
     *   parent_menu_id: int,
     *   category_id: int,
     *   category_name: string,
     *   menu_name: string,
     *   menu_url: string,
     *   granted: bool
     * }>
     */
    private function buildNavigationItemsForMenus(array $menus, array $navIndex): array
    {
        $items = [];
        $isPrimaryAdmin = $navIndex['role_id'] === 1;

        foreach ($menus as $menu) {
            $menuId  = (int) $menu['id'];
            $catId   = (int) ($menu['menu_category'] ?? 0);
            $catName = (string) ($navIndex['categories'][$catId] ?? 'General');
            $rawUrl  = trim((string) ($menu['url'] ?? ''), '/');
            $menuTitle = (string) ($menu['title'] ?? $rawUrl);

            $items[] = [
                'kind'           => 'menu',
                'id'             => $menuId,
                'parent_menu_id' => 0,
                'category_id'    => $catId,
                'category_name'  => $catName,
                'menu_name'      => $menuTitle,
                'menu_url'       => '/' . $rawUrl,
                'granted'        => $isPrimaryAdmin ? true : isset($navIndex['granted_menus'][$menuId]),
            ];

            $subs = $navIndex['submenus_by_menu'][$menuId] ?? [];
            foreach ($subs as $sub) {
                $subId  = (int) $sub['id'];
                $subUrl = trim((string) ($sub['url'] ?? ''), '/');
                $fullUrl = '/' . ($rawUrl !== '' ? $rawUrl . '/' : '') . $subUrl;
                $items[] = [
                    'kind'           => 'submenu',
                    'id'             => $subId,
                    'parent_menu_id' => $menuId,
                    'category_id'    => $catId,
                    'category_name'  => $catName,
                    'menu_name'      => $menuTitle . ' → ' . (string) ($sub['title'] ?? $subUrl),
                    'menu_url'       => $fullUrl,
                    'granted'        => $isPrimaryAdmin ? true : isset($navIndex['granted_submenus'][$subId]),
                ];
            }
        }

        return $items;
    }

    /**
     * @return array{
     *   role_id: int,
     *   categories: array<int, string>,
     *   menus_by_id: array<int, array<string, mixed>>,
     *   menus_by_url: array<string, array<string, mixed>>,
     *   submenus_by_id: array<int, array<string, mixed>>,
     *   submenus_by_menu: array<int, array<string, array<string, mixed>>>,
     *   granted_menus: array<int, true>,
     *   granted_submenus: array<int, true>
     * }
     */
    private function loadNavigationIndex(int $roleId): array
    {
        $index = [
            'role_id'          => $roleId,
            'categories'       => [],
            'menus_by_id'      => [],
            'menus_by_url'     => [],
            'submenus_by_id'   => [],
            'submenus_by_menu' => [],
            'granted_menus'    => [],
            'granted_submenus' => [],
        ];

        if ($this->db->tableExists('user_menu_category')) {
            $builder = $this->db->table('user_menu_category');
            if ($this->db->fieldExists('sort_order', 'user_menu_category')) {
                $builder->orderBy('sort_order', 'ASC');
            }
            foreach ($builder->orderBy('id', 'ASC')->get()->getResultArray() as $cat) {
                $index['categories'][(int) $cat['id']] = (string) ($cat['menu_category'] ?? '');
            }
        }

        if ($this->db->tableExists('user_menu')) {
            foreach ($this->db->table('user_menu')->orderBy('id', 'ASC')->get()->getResultArray() as $menu) {
                $mid = (int) $menu['id'];
                $url = strtolower(trim((string) ($menu['url'] ?? ''), '/'));
                $index['menus_by_id'][$mid] = $menu;
                if ($url !== '') {
                    $index['menus_by_url'][$url] = $menu;
                }
            }
        }

        if ($this->db->tableExists('user_submenu')) {
            foreach ($this->db->table('user_submenu')->orderBy('id', 'ASC')->get()->getResultArray() as $sub) {
                $sid = (int) $sub['id'];
                $mid = (int) ($sub['menu'] ?? 0);
                $slug = strtolower(trim((string) ($sub['url'] ?? ''), '/'));
                $index['submenus_by_id'][$sid] = $sub;
                if ($mid > 0 && $slug !== '') {
                    $index['submenus_by_menu'][$mid][$slug] = $sub;
                }
            }
        }

        if ($this->db->tableExists('user_access')) {
            $rows = $this->db->table('user_access')
                ->select('menu_id, submenu_id')
                ->where('role_id', $roleId)
                ->get()
                ->getResultArray();
            foreach ($rows as $row) {
                if (! empty($row['menu_id'])) {
                    $index['granted_menus'][(int) $row['menu_id']] = true;
                }
                if (! empty($row['submenu_id'])) {
                    $index['granted_submenus'][(int) $row['submenu_id']] = true;
                }
            }
        }

        return $index;
    }
}
