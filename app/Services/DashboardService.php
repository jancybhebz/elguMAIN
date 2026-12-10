<?php

namespace App\Services;

use App\Models\CimsRegistryModel;
use App\Services\Fleet\FleetService;
use App\Services\Ims\ImsService;
use App\Services\Waterworks\WaterworksService;
use Config\Database;
use Config\Services;
use Throwable;

class DashboardService
{
    public const DEFAULT_LATITUDE = 14.3653;
    public const DEFAULT_LONGITUDE = 121.4847;
    public const DEFAULT_LOCATION_LABEL = 'Paete, Laguna';

    /**
     * Extract a friendly first name from the authenticated user's profile.
     */
    public function extractFirstName(?array $user): string
    {
        if (! is_array($user)) {
            return 'User';
        }

        $fullname = trim((string) ($user['fullname'] ?? ''));
        if ($fullname !== '') {
            $parts = preg_split('/\s+/u', $fullname, -1, PREG_SPLIT_NO_EMPTY);
            if (is_array($parts) && $parts !== []) {
                return $parts[0];
            }
        }

        $username = trim((string) ($user['username'] ?? ''));
        if ($username !== '') {
            if (str_contains($username, '@')) {
                $local = trim((string) strstr($username, '@', true));
                if ($local !== '') {
                    return $local;
                }
            }

            return $username;
        }

        return 'User';
    }

    /**
     * Resolve role IDs from a user payload or raw role value.
     *
     * @param array|int $role
     *
     * @return list<int>
     */
    private function normalizeRoleIds(array|int $role): array
    {
        $raw = is_array($role) ? $role : [$role];

        return array_values(array_unique(array_filter(
            array_map('intval', $raw),
            static fn (int $id): bool => $id > 0
        )));
    }

    /**
     * Collect accessible top-level module slugs for the user's role(s).
     *
     * @param array|int $role
     *
     * @return array<string, true>
     */
    public function getAccessibleModules(array $menuCategories, array|int $role, ?callable $menuFetcher = null): array
    {
        $roleIds = $this->normalizeRoleIds($role);
        if ($roleIds === []) {
            return [];
        }

        if ($menuFetcher === null) {
            helper('menu');
            $menuFetcher = static fn (int $categoryId, array $roles): array => function_exists('getMenu') ? getMenu($categoryId, $roles) : [];
        }

        $modules = [];
        foreach ($menuCategories as $category) {
            $categoryId = (int) ($category['menuCategoryID'] ?? $category['id'] ?? 0);
            if ($categoryId <= 0) {
                continue;
            }

            foreach ($menuFetcher($categoryId, $roleIds) as $menu) {
                $url = trim((string) ($menu['url'] ?? ''), '/');
                if ($url === '' || $url === '#') {
                    continue;
                }

                $firstSegment = strtolower(explode('/', $url)[0]);
                $modules[$firstSegment] = true;
            }
        }

        return $modules;
    }

    /**
     * Build Menu Management–authorized module groups with generated icons, tones, deployment status, and descriptions.
     *
     * @return list<array{
     *   category_id: int,
     *   category_name: string,
     *   modules: list<array{
     *     id: int,
     *     title: string,
     *     url: string,
     *     slug: string,
     *     icon: string,
     *     tone: string,
     *     description: string,
     *     status: array{code: string, label: string, tone: string, detail: string},
     *     submenus: list<array{title: string, url: string}>
     *   }>
     * }>
     */
    public function buildAllowedModuleGroups(
        array $menuCategories,
        array|int $role,
        ?callable $menuFetcher = null,
        ?callable $submenuFetcher = null,
        ?callable $tableExists = null,
        ?callable $routeChecker = null
    ): array {
        $roleIds = $this->normalizeRoleIds($role);
        if ($roleIds === []) {
            return [];
        }

        if ($menuFetcher === null && $submenuFetcher === null) {
            $categoryIds = array_values(array_unique(array_filter(array_map(
                static fn (array $category): int => (int) ($category['menuCategoryID'] ?? $category['id'] ?? 0),
                $menuCategories
            ), static fn (int $id): bool => $id > 0)));

            $menusByCategory = [];
            $submenusByMenu = [];
            $parentMenuIds = [];
            if ($categoryIds !== []) {
                $menuRows = Database::connect()->table('user_menu')
                    ->select('user_menu.id, user_menu.menu_category, user_menu.title, user_menu.url, user_menu.icon, user_menu.parent, user_menu.id AS menu_id')
                    ->join('user_access', 'user_menu.id = user_access.menu_id')
                    ->whereIn('user_menu.menu_category', $categoryIds)
                    ->whereIn('user_access.role_id', $roleIds)
                    ->orderBy('user_menu.id', 'ASC')
                    ->get()
                    ->getResultArray();

                $seenMenus = [];
                foreach ($menuRows as $menu) {
                    $categoryId = (int) ($menu['menu_category'] ?? 0);
                    $menuId = (int) ($menu['menu_id'] ?? $menu['id'] ?? 0);
                    if ($categoryId <= 0 || $menuId <= 0 || isset($seenMenus[$categoryId][$menuId])) {
                        continue;
                    }

                    $seenMenus[$categoryId][$menuId] = true;
                    $menusByCategory[$categoryId][] = $menu;
                    if ((int) ($menu['parent'] ?? 0) === 1) {
                        $parentMenuIds[] = $menuId;
                    }
                }

                $parentMenuIds = array_values(array_unique($parentMenuIds));
                if ($parentMenuIds !== []) {
                    $submenuRows = Database::connect()->table('user_submenu')
                        ->select('user_submenu.id, user_submenu.menu, user_submenu.title, user_submenu.url, user_submenu.id AS submenu_id')
                        ->join('user_access', 'user_submenu.id = user_access.submenu_id')
                        ->whereIn('user_submenu.menu', $parentMenuIds)
                        ->whereIn('user_access.role_id', $roleIds)
                        ->orderBy('user_submenu.id', 'ASC')
                        ->get()
                        ->getResultArray();

                    $seenSubmenus = [];
                    foreach ($submenuRows as $submenu) {
                        $menuId = (int) ($submenu['menu'] ?? 0);
                        $submenuId = (int) ($submenu['submenu_id'] ?? $submenu['id'] ?? 0);
                        if ($menuId <= 0 || $submenuId <= 0 || isset($seenSubmenus[$menuId][$submenuId])) {
                            continue;
                        }

                        $seenSubmenus[$menuId][$submenuId] = true;
                        $submenusByMenu[$menuId][] = $submenu;
                    }
                }
            }

            $menuFetcher = static fn (int $categoryId, array $roles): array => $menusByCategory[$categoryId] ?? [];
            $submenuFetcher = static fn (int $menuId, array $roles): array => $submenusByMenu[$menuId] ?? [];
        } else {
            if ($menuFetcher === null || $submenuFetcher === null) {
                helper('menu');
            }
            $menuFetcher ??= static fn (int $categoryId, array $roles): array => function_exists('getMenu') ? getMenu($categoryId, $roles) : [];
            $submenuFetcher ??= static fn (int $menuId, array $roles): array => function_exists('getSubMenu') ? getSubMenu($menuId, $roles) : [];
        }

        if ($tableExists === null) {
            try {
                $db = Database::connect();
                $tables = array_fill_keys(array_map('strtolower', $db->listTables()), true);
                $prefix = strtolower($db->getPrefix());
                $tableExists = static fn (string $table): bool => isset($tables[$prefix . strtolower($table)]);
            } catch (Throwable) {
                // Keep the per-table fallback in resolveModuleDeploymentStatus().
            }
        }

        if ($routeChecker === null) {
            $routePatterns = null;
            $routeResults = [];
            $routeChecker = function (string $slug, string $url) use (&$routePatterns, &$routeResults): bool {
                $key = strtolower(trim($slug)) . '|' . strtolower(trim($url, '/'));
                if (array_key_exists($key, $routeResults)) {
                    return $routeResults[$key];
                }

                try {
                    $routePatterns ??= Services::routes(true)->getRoutes('get');
                    $routeResults[$key] = $this->routePatternsContain($routePatterns, strtolower(trim($url, '/')), strtolower(trim($slug)));
                } catch (Throwable) {
                    $routeResults[$key] = false;
                }

                return $routeResults[$key];
            };
        }

        $groups = [];
        foreach ($menuCategories as $category) {
            $categoryId = (int) ($category['menuCategoryID'] ?? $category['id'] ?? 0);
            $categoryName = trim((string) ($category['menu_category'] ?? 'General'));
            if ($categoryId <= 0) {
                continue;
            }

            $menus = $menuFetcher($categoryId, $roleIds);
            if ($menus === []) {
                continue;
            }

            $cards = [];
            foreach ($menus as $menu) {
                $menuId = (int) ($menu['menu_id'] ?? $menu['id'] ?? 0);
                $title = trim((string) ($menu['title'] ?? 'Module'));
                $rawUrl = trim((string) ($menu['url'] ?? ''), '/');
                $slug = strtolower(explode('/', $rawUrl)[0] ?? '');

                if ($slug === 'dashboard') {
                    continue;
                }

                $submenus = [];
                if ((int) ($menu['parent'] ?? 0) === 1 && $menuId > 0) {
                    foreach ($submenuFetcher($menuId, $roleIds) as $sub) {
                        $subUrl = trim((string) ($sub['url'] ?? ''), '/');
                        $subTitle = trim((string) ($sub['title'] ?? ''));
                        if ($subTitle === '' || $subUrl === '' || $subUrl === '#') {
                            continue;
                        }
                        $fullSubUrl = $rawUrl !== '' && $rawUrl !== '#' ? $rawUrl . '/' . $subUrl : $subUrl;
                        $submenus[] = [
                            'title' => $subTitle,
                            'url'   => $fullSubUrl,
                        ];
                    }
                }

                $targetUrl = ($rawUrl !== '' && $rawUrl !== '#')
                    ? $rawUrl
                    : ($submenus[0]['url'] ?? '');

                if ($targetUrl === '') {
                    continue;
                }

                $meta = self::resolveModuleMetadata($slug, $title, (string) ($menu['icon'] ?? ''), $categoryName);
                $resolvedSlug = $slug !== '' ? $slug : strtolower(preg_replace('/[^a-z0-9]+/i', '-', $title) ?? 'module');
                $status = $this->resolveModuleDeploymentStatus($resolvedSlug, $targetUrl, $tableExists, $routeChecker);
                $cards[] = [
                    'id'          => $menuId,
                    'title'       => $title,
                    'url'         => $targetUrl,
                    'slug'        => $resolvedSlug,
                    'icon'        => $meta['icon'],
                    'tone'        => $meta['tone'],
                    'description' => $meta['description'],
                    'status'      => $status,
                    'submenus'    => $submenus,
                ];
            }

            if ($cards !== []) {
                $groups[] = [
                    'category_id'   => $categoryId,
                    'category_name' => $categoryName !== '' ? $categoryName : 'Modules',
                    'modules'       => $cards,
                ];
            }
        }

        return $groups;
    }

    /**
     * Resolve actual module deployment status (Operational, Partial, In-Development, Not Deployed)
     * by probing registered application routes and required database tables.
     *
     * @return array{code: string, label: string, tone: string, detail: string}
     */
    public function resolveModuleDeploymentStatus(
        string $slug,
        string $targetUrl,
        ?callable $tableExists = null,
        ?callable $routeChecker = null
    ): array {
        $tableMap = [
            'executive-dashboard'   => ['users', 'offices'],
            'transaction-documents' => ['tdms_transactions', 'tdms_documents', 'tdms_workflow_steps'],
            'cims'                  => ['cims_citizens', 'cims_households', 'cims_barangays'],
            'treasury'              => ['treasury_settings', 'treasury_collections', 'treasury_assessments'],
            'business-permits'      => ['business_establishments', 'business_records', 'business_templates'],
            'waterworks'            => ['waterworks_customers', 'waterworks_transactions', 'waterworks_billing_batches'],
            'public-market'         => ['market_sections', 'market_stalls', 'market_tenants'],
            'hr-system'             => ['hr_system_permissions', 'hr_system_role_permissions', 'hr_system_import_tables'],
            'fleet'                 => ['fleet_numbering_series', 'fleet_print_templates', 'fleet_audit_logs'],
            'ims'                   => ['ims_equipment', 'ims_service_requests', 'ims_supplies'],
            'miso'                  => ['ims_equipment', 'ims_service_requests'],
            'social-welfare'        => ['sw_beneficiaries', 'sw_assistance_requests', 'sw_cases'],
            'legislative'           => ['leg_committees', 'leg_measures', 'leg_sessions'],
            'sb-legislative'        => ['leg_committees', 'leg_measures', 'leg_sessions'],
            'budget'                => ['budget_fiscal_years', 'budget_line_items', 'budget_obligations'],
            'procurement'           => ['ppmps', 'ppmp_items', 'purchase_requests'],
            'menu-management'       => ['user_menu_category', 'user_menu', 'user_submenu'],
            'users'                 => ['users', 'user_role', 'user_access'],
            'roles'                 => ['user_role', 'user_access'],
            'settings'              => ['system_preferences'],
            'system-preferences'    => ['system_preferences'],
            'template-designer'     => ['document_templates'],
            'messages'              => ['users'],
            'notifications'         => ['users'],
        ];

        $normalizedSlug = strtolower(trim($slug));
        $normalizedUrl = strtolower(trim($targetUrl, '/'));

        $routeExists = $routeChecker !== null
            ? (bool) $routeChecker($normalizedSlug, $normalizedUrl)
            : $this->isRouteRegistered($normalizedUrl, $normalizedSlug);

        $expectedTables = $tableMap[$normalizedSlug] ?? null;
        $totalTables = is_array($expectedTables) ? count($expectedTables) : 0;
        $presentTables = 0;
        $dbChecked = false;

        if ($totalTables > 0) {
            if ($tableExists !== null) {
                $dbChecked = true;
                foreach ($expectedTables as $table) {
                    if ($tableExists($table)) {
                        $presentTables++;
                    }
                }
            } else {
                try {
                    $db = Database::connect();
                    $dbChecked = true;
                    foreach ($expectedTables as $table) {
                        if ($db->tableExists($table)) {
                            $presentTables++;
                        }
                    }
                } catch (Throwable) {
                    $dbChecked = false;
                }
            }
        }

        if (! $routeExists && $presentTables === 0) {
            return [
                'code'   => 'not_deployed',
                'label'  => 'Not Deployed',
                'tone'   => 'secondary',
                'detail' => 'No active route or schema tables detected.',
            ];
        }

        if (! $routeExists && $presentTables > 0) {
            return [
                'code'   => 'in_development',
                'label'  => 'In-Development',
                'tone'   => 'info',
                'detail' => 'Schema tables present without an active route.',
            ];
        }

        if ($totalTables === 0 || ! $dbChecked) {
            return [
                'code'   => 'operational',
                'label'  => 'Operational',
                'tone'   => 'success',
                'detail' => 'Route registered and active.',
            ];
        }

        if ($presentTables === $totalTables) {
            return [
                'code'   => 'operational',
                'label'  => 'Operational',
                'tone'   => 'success',
                'detail' => "{$presentTables}/{$totalTables} core tables active.",
            ];
        }

        if ($presentTables > 0) {
            return [
                'code'   => 'partial',
                'label'  => 'Partial',
                'tone'   => 'warning',
                'detail' => "{$presentTables}/{$totalTables} core tables deployed.",
            ];
        }

        return [
            'code'   => 'in_development',
            'label'  => 'In-Development',
            'tone'   => 'info',
            'detail' => 'Route registered; database tables not yet migrated.',
        ];
    }

    private function isRouteRegistered(string $targetUrl, string $slug): bool
    {
        try {
            $routes = Services::routes(true);
            $defined = $routes->getRoutes('get');
            return $this->routePatternsContain($defined, strtolower(trim($targetUrl, '/')), strtolower(trim($slug)));
        } catch (Throwable) {
            return false;
        }

    }

    private function routePatternsContain(array $defined, string $targetUrl, string $slug): bool
    {
        $candidates = array_filter(array_unique([$targetUrl, $slug]));

        foreach ($defined as $pattern => $handler) {
            $cleanPattern = strtolower(trim((string) $pattern, '/'));
            foreach ($candidates as $candidate) {
                if (
                    $cleanPattern === $candidate
                    || str_starts_with($cleanPattern, $candidate . '/')
                    || str_starts_with($candidate, rtrim(preg_replace('/\([^)]*\)/', '', $cleanPattern) ?? '', '/'))
                ) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Generate a curated Feather icon, Bootstrap tone, and description for a Menu Management module.
     *
     * @return array{icon: string, tone: string, description: string}
     */
    public static function resolveModuleMetadata(string $slug, string $title, string $rawIcon = '', string $categoryName = ''): array
    {
        $catalog = [
            'executive-dashboard' => [
                'icon'        => 'bar-chart-2',
                'tone'        => 'primary',
                'description' => 'Executive KPIs, department workload analytics, SLA tracking, and real-time operational feeds.',
            ],
            'transaction-documents' => [
                'icon'        => 'file-text',
                'tone'        => 'primary',
                'description' => 'Track citizen requests, incoming and outgoing documents, routing, and SLA compliance.',
            ],
            'cims' => [
                'icon'        => 'users',
                'tone'        => 'info',
                'description' => 'Manage the Citizen Information Management System, household registries, and resident records.',
            ],
            'treasury' => [
                'icon'        => 'dollar-sign',
                'tone'        => 'success',
                'description' => 'Monitor municipal collections, official receipts, assessments, and treasury reports.',
            ],
            'business-permits' => [
                'icon'        => 'briefcase',
                'tone'        => 'primary',
                'description' => 'Process business permit applications, renewals, clearances, and compliance monitoring.',
            ],
            'waterworks' => [
                'icon'        => 'droplet',
                'tone'        => 'info',
                'description' => 'Administer water service accounts, meter readings, billing, and field service requests.',
            ],
            'public-market' => [
                'icon'        => 'shopping-bag',
                'tone'        => 'warning',
                'description' => 'Oversee public market stalls, vendor leases, occupancy status, and rental collections.',
            ],
            'hr-system' => [
                'icon'        => 'user-check',
                'tone'        => 'success',
                'description' => 'Handle employee records, attendance, leave management, and human resource workflows.',
            ],
            'fleet' => [
                'icon'        => 'truck',
                'tone'        => 'secondary',
                'description' => 'Schedule municipal vehicles, manage trip tickets, fuel logs, and preventive maintenance.',
            ],
            'ims' => [
                'icon'        => 'monitor',
                'tone'        => 'dark',
                'description' => 'Track IT service requests, hardware inventory, network incidents, and technical support.',
            ],
            'miso' => [
                'icon'        => 'cpu',
                'tone'        => 'dark',
                'description' => 'Access MISO helpdesk tickets, knowledge base, and information systems operations.',
            ],
            'social-welfare' => [
                'icon'        => 'heart',
                'tone'        => 'danger',
                'description' => 'Coordinate social welfare assistance programs, beneficiary profiles, and aid distribution.',
            ],
            'legislative' => [
                'icon'        => 'book-open',
                'tone'        => 'primary',
                'description' => 'Manage ordinances, resolutions, Sangguniang Bayan agendas, and legislative archives.',
            ],
            'budget' => [
                'icon'        => 'pie-chart',
                'tone'        => 'success',
                'description' => 'Review municipal appropriations, allotments, obligations, and budget utilization.',
            ],
            'menu-management' => [
                'icon'        => 'sliders',
                'tone'        => 'secondary',
                'description' => 'Configure menu categories, module navigation items, submenus, and role access permissions.',
            ],
            'users' => [
                'icon'        => 'user',
                'tone'        => 'secondary',
                'description' => 'Manage system user accounts, role assignments, office designations, and account status.',
            ],
            'roles' => [
                'icon'        => 'shield',
                'tone'        => 'secondary',
                'description' => 'Define user roles and configure granular module and submenu access permissions.',
            ],
            'settings' => [
                'icon'        => 'settings',
                'tone'        => 'secondary',
                'description' => 'Configure system preferences, branding, municipal offices, and platform administration.',
            ],
        ];

        $normalizedSlug = strtolower(trim($slug));
        if (isset($catalog[$normalizedSlug])) {
            return $catalog[$normalizedSlug];
        }

        $normalizedTitle = strtolower(trim($title));
        foreach ($catalog as $key => $entry) {
            if (str_contains($normalizedTitle, str_replace('-', ' ', $key))) {
                return $entry;
            }
        }

        if (! function_exists('normalizeFeatherIcon')) {
            helper('menu');
        }
        $icon = function_exists('normalizeFeatherIcon') ? normalizeFeatherIcon($rawIcon, 'grid') : 'grid';
        $tones = ['primary', 'info', 'success', 'warning', 'secondary'];
        $tone = $tones[abs(crc32($normalizedSlug !== '' ? $normalizedSlug : $normalizedTitle)) % count($tones)];
        $categoryContext = $categoryName !== '' ? " under {$categoryName}" : '';

        return [
            'icon'        => $icon,
            'tone'        => $tone,
            'description' => "Access {$title} tools, records, and operational workflows{$categoryContext}.",
        ];
    }

    /**
     * Build role-aware KPI cards, recent transactions, and quick actions for the main dashboard.
     */
    public function getSummaryForUser(?array $user, array $menuCategories): array
    {
        $role    = $user['role_ids'] ?? (int) ($user['role'] ?? $user['role_id'] ?? 0);
        $modules = $this->getAccessibleModules($menuCategories, $role);

        $kpis               = [];
        $recentTransactions = [];
        $quickActions       = [];

        if (isset($modules['transaction-documents'])) {
            try {
                $tdms = (new TransactionDocumentService())->dashboard();
                $open = (int) ($tdms['open'] ?? 0);
                $overdue = (int) ($tdms['overdue'] ?? 0);
                $kpis[] = [
                    'module'   => 'transaction-documents',
                    'title'    => 'Open Transactions',
                    'value'    => number_format($open),
                    'subtitle' => $overdue > 0 ? number_format($overdue) . ' past SLA' : 'All within SLA',
                    'icon'     => 'file-text',
                    'tone'     => $overdue > 0 ? 'warning' : 'primary',
                    'url'      => 'transaction-documents',
                ];
                $recentTransactions = array_slice((array) ($tdms['recent'] ?? []), 0, 6);
                $quickActions[] = ['label' => 'Transaction & Documents', 'icon' => 'file-text', 'url' => 'transaction-documents'];
            } catch (Throwable) {
                // Ignore if module tables are unavailable
            }
        }

        if (isset($modules['cims'])) {
            try {
                $cims = (new CimsRegistryModel())->dashboardStats();
                $activeCitizens = (int) ($cims['citizens']['active'] ?? 0);
                $households = (int) ($cims['households'] ?? 0);
                $kpis[] = [
                    'module'   => 'cims',
                    'title'    => 'Registered Citizens',
                    'value'    => number_format($activeCitizens),
                    'subtitle' => number_format($households) . ' active households',
                    'icon'     => 'users',
                    'tone'     => 'info',
                    'url'      => 'cims',
                ];
                $quickActions[] = ['label' => 'CIMS Registry', 'icon' => 'users', 'url' => 'cims'];
            } catch (Throwable) {
            }
        }

        if (isset($modules['treasury'])) {
            try {
                $treasury = (new TreasuryService())->dashboard();
                $today = (float) ($treasury['today'] ?? 0);
                $month = (float) ($treasury['month'] ?? 0);
                $kpis[] = [
                    'module'   => 'treasury',
                    'title'    => 'Collections Today',
                    'value'    => '₱' . number_format($today, 2),
                    'subtitle' => '₱' . number_format($month, 2) . ' this month',
                    'icon'     => 'dollar-sign',
                    'tone'     => 'success',
                    'url'      => 'treasury',
                ];
                $quickActions[] = ['label' => 'Treasury & Finance', 'icon' => 'dollar-sign', 'url' => 'treasury'];
            } catch (Throwable) {
            }
        }

        if (isset($modules['business-permits'])) {
            try {
                $bp = (new BusinessPermitService())->dashboard();
                $activePermits = (int) ($bp['active_permits'] ?? 0);
                $openCases = (int) ($bp['open_cases'] ?? 0);
                $kpis[] = [
                    'module'   => 'business-permits',
                    'title'    => 'Active Business Permits',
                    'value'    => number_format($activePermits),
                    'subtitle' => number_format($openCases) . ' open cases',
                    'icon'     => 'briefcase',
                    'tone'     => 'primary',
                    'url'      => 'business-permits',
                ];
                $quickActions[] = ['label' => 'Business Permits', 'icon' => 'briefcase', 'url' => 'business-permits'];
            } catch (Throwable) {
            }
        }

        if (isset($modules['waterworks'])) {
            try {
                $ww = (new WaterworksService())->dashboard();
                $activeAccounts = (int) ($ww['active'] ?? 0);
                $openRequests = (int) ($ww['open_requests'] ?? 0);
                $kpis[] = [
                    'module'   => 'waterworks',
                    'title'    => 'Waterworks Accounts',
                    'value'    => number_format($activeAccounts),
                    'subtitle' => number_format($openRequests) . ' open service requests',
                    'icon'     => 'droplet',
                    'tone'     => 'info',
                    'url'      => 'waterworks',
                ];
                $quickActions[] = ['label' => 'Waterworks', 'icon' => 'droplet', 'url' => 'waterworks'];
            } catch (Throwable) {
            }
        }

        if (isset($modules['ims'])) {
            try {
                $ims = (new ImsService())->dashboard();
                $openRequests = (int) ($ims['open_requests'] ?? $ims['openRequests'] ?? 0);
                $overdueRequests = (int) ($ims['overdue_requests'] ?? $ims['overdueRequests'] ?? 0);
                $kpis[] = [
                    'module'   => 'ims',
                    'title'    => 'Open IT Requests',
                    'value'    => number_format($openRequests),
                    'subtitle' => $overdueRequests > 0 ? number_format($overdueRequests) . ' overdue' : 'On schedule',
                    'icon'     => 'monitor',
                    'tone'     => $overdueRequests > 0 ? 'danger' : 'secondary',
                    'url'      => 'ims',
                ];
                $quickActions[] = ['label' => 'IMS Workspace', 'icon' => 'monitor', 'url' => 'ims'];
            } catch (Throwable) {
            }
        }

        if (isset($modules['public-market'])) {
            try {
                $pm = (new PublicMarketService())->dashboard();
                $occupied = (int) ($pm['occupied'] ?? 0);
                $stalls = (int) ($pm['stalls'] ?? 0);
                $kpis[] = [
                    'module'   => 'public-market',
                    'title'    => 'Occupied Market Stalls',
                    'value'    => number_format($occupied) . ' / ' . number_format($stalls),
                    'subtitle' => number_format((int) ($pm['expiring'] ?? 0)) . ' leases expiring soon',
                    'icon'     => 'shopping-bag',
                    'tone'     => 'primary',
                    'url'      => 'public-market',
                ];
                $quickActions[] = ['label' => 'Public Market', 'icon' => 'shopping-bag', 'url' => 'public-market'];
            } catch (Throwable) {
            }
        }

        if (isset($modules['fleet'])) {
            try {
                $fleet = (new FleetService())->get_dashboard_summary();
                $activeTrips = (int) ($fleet['active_trip_tickets'] ?? 0);
                $activeVehicles = (int) ($fleet['active_vehicles'] ?? 0);
                $kpis[] = [
                    'module'   => 'fleet',
                    'title'    => 'Active Trip Tickets',
                    'value'    => number_format($activeTrips),
                    'subtitle' => number_format($activeVehicles) . ' active vehicles',
                    'icon'     => 'truck',
                    'tone'     => 'secondary',
                    'url'      => 'fleet',
                ];
                $quickActions[] = ['label' => 'Fleet Management', 'icon' => 'truck', 'url' => 'fleet'];
            } catch (Throwable) {
            }
        }

        return [
            'kpis'               => $kpis,
            'recentTransactions' => $recentTransactions,
            'quickActions'       => array_slice($quickActions, 0, 8),
        ];
    }

    /**
     * Fetch current weather via Open-Meteo with 10-minute caching and safe fallback.
     */
    public function getWeather(?float $lat = null, ?float $lon = null): array
    {
        $isCustomLocation = $this->isValidCoordinates($lat, $lon);
        $targetLat = $isCustomLocation ? (float) $lat : self::DEFAULT_LATITUDE;
        $targetLon = $isCustomLocation ? (float) $lon : self::DEFAULT_LONGITUDE;
        $locationLabel = $isCustomLocation ? 'Your Current Location' : self::DEFAULT_LOCATION_LABEL;

        $cacheKey = sprintf('dashboard_weather_%s_%s', number_format($targetLat, 2, '.', ''), number_format($targetLon, 2, '.', ''));
        $cache = Services::cache();
        $cached = $cache->get($cacheKey);
        if (is_array($cached)) {
            $cached['locationLabel']    = $locationLabel;
            $cached['isCustomLocation'] = $isCustomLocation;

            return $cached;
        }

        try {
            $client = Services::curlrequest(['timeout' => 5]);
            $response = $client->get('https://api.open-meteo.com/v1/forecast', [
                'query' => [
                    'latitude'  => number_format($targetLat, 4, '.', ''),
                    'longitude' => number_format($targetLon, 4, '.', ''),
                    'current'   => 'temperature_2m,relative_humidity_2m,weather_code,wind_speed_10m',
                    'timezone'  => 'auto',
                ],
                'http_errors' => false,
            ]);

            if ($response->getStatusCode() !== 200) {
                return $this->unavailableWeather($locationLabel, $isCustomLocation);
            }

            $payload = json_decode((string) $response->getBody(), true);
            $current = is_array($payload['current'] ?? null) ? $payload['current'] : null;
            if (! is_array($current) || ! isset($current['temperature_2m'])) {
                return $this->unavailableWeather($locationLabel, $isCustomLocation);
            }

            $wmo = self::mapWmoWeatherCode((int) ($current['weather_code'] ?? -1));
            $result = [
                'available'        => true,
                'temperature'      => round((float) $current['temperature_2m'], 1),
                'unit'             => '°C',
                'condition'        => $wmo['label'],
                'icon'             => $wmo['icon'],
                'humidity'         => isset($current['relative_humidity_2m']) ? (int) $current['relative_humidity_2m'] : null,
                'windSpeed'        => isset($current['wind_speed_10m']) ? round((float) $current['wind_speed_10m'], 1) : null,
                'locationLabel'    => $locationLabel,
                'isCustomLocation' => $isCustomLocation,
                'updatedAt'        => (string) ($current['time'] ?? date('H:i')),
            ];

            $cache->save($cacheKey, $result, 600);

            return $result;
        } catch (Throwable) {
            return $this->unavailableWeather($locationLabel, $isCustomLocation);
        }
    }

    public function isValidCoordinates(?float $lat, ?float $lon): bool
    {
        if ($lat === null || $lon === null) {
            return false;
        }

        if (is_nan($lat) || is_nan($lon)) {
            return false;
        }

        return $lat >= -90.0 && $lat <= 90.0 && $lon >= -180.0 && $lon <= 180.0;
    }

    /**
     * Map Open-Meteo WMO weather interpretation codes to human labels and Feather icons.
     *
     * @return array{label: string, icon: string}
     */
    public static function mapWmoWeatherCode(int $code): array
    {
        return match (true) {
            $code === 0 => ['label' => 'Clear sky', 'icon' => 'sun'],
            in_array($code, [1, 2], true) => ['label' => 'Partly cloudy', 'icon' => 'cloud'],
            $code === 3 => ['label' => 'Overcast', 'icon' => 'cloud'],
            in_array($code, [45, 48], true) => ['label' => 'Foggy', 'icon' => 'cloud'],
            in_array($code, [51, 53, 55, 56, 57], true) => ['label' => 'Drizzle', 'icon' => 'cloud-drizzle'],
            in_array($code, [61, 63, 65, 66, 67, 80, 81, 82], true) => ['label' => 'Rainy', 'icon' => 'cloud-rain'],
            in_array($code, [71, 73, 75, 77, 85, 86], true) => ['label' => 'Snow', 'icon' => 'cloud-snow'],
            in_array($code, [95, 96, 99], true) => ['label' => 'Thunderstorm', 'icon' => 'cloud-lightning'],
            default => ['label' => 'Weather update', 'icon' => 'cloud'],
        };
    }

    private function unavailableWeather(string $locationLabel, bool $isCustomLocation): array
    {
        return [
            'available'        => false,
            'temperature'      => null,
            'unit'             => '°C',
            'condition'        => 'Weather unavailable',
            'icon'             => 'cloud-off',
            'humidity'         => null,
            'windSpeed'        => null,
            'locationLabel'    => $locationLabel,
            'isCustomLocation' => $isCustomLocation,
            'updatedAt'        => date('H:i'),
        ];
    }
}
