<?php

namespace App\Models;

use CodeIgniter\Model;

class ApplicationModel extends Model
{
    private ?bool $menuCategorySortOrderExists = null;
    private ?bool $userRolesTableExists = null;
    private ?bool $usersEmpNumberExists = null;

    private function hasMenuCategorySortOrder(): bool
    {
        if ($this->menuCategorySortOrderExists === null) {
            $this->menuCategorySortOrderExists = $this->db->fieldExists('sort_order', 'user_menu_category');
        }

        return $this->menuCategorySortOrderExists;
    }

    public function hasUserRolesTable(): bool
    {
        if ($this->userRolesTableExists === null) {
            $this->userRolesTableExists = $this->db->tableExists('user_roles');
        }

        return $this->userRolesTableExists;
    }

    public function hasUsersEmpNumberColumn(): bool
    {
        if ($this->usersEmpNumberExists === null) {
            $this->usersEmpNumberExists = $this->db->fieldExists('emp_number', 'users');
        }

        return $this->usersEmpNumberExists;
    }

    /**
     * Normalizes a single role ID or list of role IDs into unique positive integers.
     *
     * @param mixed $roles
     * @return list<int>
     */
    public function normalizeRoleIds($roles): array
    {
        if (! is_array($roles)) {
            $roles = $roles === null || $roles === '' ? [] : [$roles];
        }

        $normalized = [];
        foreach ($roles as $role) {
            $roleId = (int) $role;
            if ($roleId > 0 && ! in_array($roleId, $normalized, true)) {
                $normalized[] = $roleId;
            }
        }

        return $normalized;
    }

    /**
     * Resolves all active role IDs for the current session user.
     *
     * @return list<int>
     */
    public static function resolveSessionRoleIds(): array
    {
        $session = session();
        $userId  = (int) ($session->get('userID') ?? 0);

        if ($userId > 0) {
            try {
                $db = db_connect();
                if ($db->tableExists('user_roles')) {
                    $rows = $db->table('user_roles')
                        ->select('role_id')
                        ->where('user_id', $userId)
                        ->orderBy('id', 'ASC')
                        ->get()
                        ->getResultArray();

                    $roleIds = [];
                    foreach ($rows as $row) {
                        $roleId = (int) ($row['role_id'] ?? 0);
                        if ($roleId > 0 && ! in_array($roleId, $roleIds, true)) {
                            $roleIds[] = $roleId;
                        }
                    }
                    if ($roleIds !== []) {
                        return $roleIds;
                    }
                }
            } catch (\Throwable) {
                // Fall back to session role values below.
            }
        }

        $roleIds = [];
        $sessionRoles = $session->get('roles');
        if (is_array($sessionRoles)) {
            foreach ($sessionRoles as $role) {
                $roleId = (int) $role;
                if ($roleId > 0 && ! in_array($roleId, $roleIds, true)) {
                    $roleIds[] = $roleId;
                }
            }
        }

        $primaryRole = (int) ($session->get('role') ?? 0);
        if ($primaryRole > 0 && ! in_array($primaryRole, $roleIds, true)) {
            $roleIds[] = $primaryRole;
        }

        return $roleIds;
    }

    /**
     * Returns all assigned role IDs for a user.
     *
     * @return list<int>
     */
    public function getUserRoleIds(int $userID, ?int $fallbackRoleId = null): array
    {
        if ($userID <= 0) {
            return $fallbackRoleId !== null && $fallbackRoleId > 0 ? [$fallbackRoleId] : [];
        }

        $roleIds = [];
        if ($this->hasUserRolesTable()) {
            $rows = $this->db->table('user_roles')
                ->select('role_id')
                ->where('user_id', $userID)
                ->orderBy('id', 'ASC')
                ->get()
                ->getResultArray();

            foreach ($rows as $row) {
                $roleId = (int) ($row['role_id'] ?? 0);
                if ($roleId > 0 && ! in_array($roleId, $roleIds, true)) {
                    $roleIds[] = $roleId;
                }
            }
        }

        if ($roleIds === [] && $fallbackRoleId !== null && $fallbackRoleId > 0) {
            $roleIds[] = $fallbackRoleId;
        }

        return $roleIds;
    }

    /**
     * Synchronizes a user's assigned roles in the user_roles pivot table.
     *
     * @param list<int> $roleIds
     */
    private function syncUserRoles(int $userID, array $roleIds): void
    {
        if (! $this->hasUserRolesTable() || $userID <= 0) {
            return;
        }

        $this->db->table('user_roles')->where('user_id', $userID)->delete();
        $now = date('Y-m-d H:i:s');
        foreach ($roleIds as $roleId) {
            $this->db->table('user_roles')->insert([
                'user_id'    => $userID,
                'role_id'    => $roleId,
                'created_at' => $now,
            ]);
        }
    }

    /**
     * Hydrates role_ids, role_names, role_names_list, and role_name on user rows.
     *
     * @param list<array<string, mixed>> $users
     * @return list<array<string, mixed>>
     */
    private function attachRolesToUsers(array $users): array
    {
        if ($users === []) {
            return [];
        }

        $userIds = [];
        foreach ($users as $user) {
            $uid = (int) ($user['userID'] ?? $user['id'] ?? 0);
            if ($uid > 0) {
                $userIds[] = $uid;
            }
        }

        $rolesByUser = [];
        if ($userIds !== [] && $this->hasUserRolesTable()) {
            $rows = $this->db->table('user_roles ur')
                ->select('ur.user_id, ur.role_id, r.role_name')
                ->join('user_role r', 'r.id = ur.role_id', 'inner')
                ->whereIn('ur.user_id', array_values(array_unique($userIds)))
                ->orderBy('ur.id', 'ASC')
                ->get()
                ->getResultArray();

            foreach ($rows as $row) {
                $uid    = (int) ($row['user_id'] ?? 0);
                $roleId = (int) ($row['role_id'] ?? 0);
                $name   = (string) ($row['role_name'] ?? '');
                if ($uid > 0 && $roleId > 0) {
                    $rolesByUser[$uid][$roleId] = $name;
                }
            }
        }

        foreach ($users as &$user) {
            $uid         = (int) ($user['userID'] ?? $user['id'] ?? 0);
            $primaryId   = (int) ($user['role'] ?? 0);
            $primaryName = (string) ($user['role_name'] ?? '');

            $assigned = $rolesByUser[$uid] ?? [];
            if ($assigned === [] && $primaryId > 0) {
                $assigned[$primaryId] = $primaryName;
            }

            $roleIds   = array_map('intval', array_keys($assigned));
            $roleNames = array_values(array_filter(array_map('strval', array_values($assigned)), static fn ($n) => $n !== ''));

            $user['role_ids']        = $roleIds;
            $user['role_names_list'] = $roleNames;
            $user['role_names']      = implode(', ', $roleNames);
            if ($user['role_names'] !== '') {
                $user['role_name'] = $user['role_names'];
            }
        }
        unset($user);

        return $users;
    }

    public function getSystemPreferences(): array
    {
        $defaults = [
            'application_name'    => 'Municipal Government of Paete',
            'version_number'      => '1.0.0',
            'logo_path'           => null,
            'favicon_path'        => null,
            'footer_text'         => 'Municipal Government of Paete',
            'lgu_name'            => 'Municipal Government of Paete',
            'municipality_name'   => 'Paete',
            'province'            => 'Laguna',
            'region'              => 'Region IV-A (CALABARZON)',
            'official_address'    => '',
            'contact_information' => '',
            'official_email'      => '',
            'website'             => '',
            'seal_path'           => null,
            'system_abbreviation' => 'eLGU-Paete',
            'default_timezone'    => 'Asia/Manila',
            'date_format'         => 'Y-m-d',
            'time_format'         => 'h:i A',
            'default_language'    => 'en',
            'maintenance_mode'    => 0,
            'maintenance_message' => 'System is currently undergoing scheduled maintenance.',
            'ui_theme_preset'     => 'elgu-default',
            'ui_theme_json'       => null,
            'ui_custom_templates_json' => null,
        ];

        try {
            $preferences = $this->db->table('system_preferences')->where('id', 1)->get()->getRowArray();
        } catch (\Throwable $exception) {
            return $defaults;
        }

        return $preferences === null ? $defaults : array_merge($defaults, $preferences);
    }

    public function updateSystemPreferences(array $preferences): bool
    {
        return $this->db->table('system_preferences')->where('id', 1)->update($preferences);
    }

    public function getOffices(bool $activeOnly = false): array
    {
        $builder = $this->db->table('offices')
            ->select('offices.*, parent.office_name AS parent_office_name, COUNT(DISTINCT users.id) AS account_count', false)
            ->join('offices AS parent', 'parent.id = offices.parent_office_id', 'left')
            ->join('users', 'users.office_id = offices.id', 'left')
            ->groupBy('offices.id')
            ->orderBy('offices.office_name', 'ASC');
        if ($activeOnly) {
            $builder->where('offices.status', 'active');
        }
        return $builder->get()->getResultArray();
    }

    public function getOffice(int $officeID): ?array
    {
        return $this->db->table('offices')->where('id', $officeID)->get()->getRowArray();
    }

    public function createOffice(array $data): bool
    {
        $departmentHead = trim((string) ($data['departmentHead'] ?? ''));
        $responsibilityCenterCode = trim((string) ($data['responsibilityCenterCode'] ?? ''));
        $parentOfficeId = (int) ($data['parentOfficeId'] ?? 0);
        $abbr = strtoupper(trim((string) ($data['departmentAbbreviation'] ?? '')));
        $code = strtoupper(trim((string) ($data['departmentCode'] ?? '')));

        return $this->db->table('offices')->insert([
            'office_name'                => trim((string) $data['officeName']),
            'department_code'            => $code !== '' ? $code : null,
            'department_abbreviation'    => $abbr !== '' ? $abbr : null,
            'parent_office_id'           => $parentOfficeId > 0 ? $parentOfficeId : null,
            'office_classification'      => trim((string) ($data['officeClassification'] ?? '')) ?: null,
            'contact_number'             => trim((string) ($data['contactNumber'] ?? '')) ?: null,
            'email_address'              => trim((string) ($data['emailAddress'] ?? '')) ?: null,
            'physical_location'          => trim((string) ($data['physicalLocation'] ?? '')) ?: null,
            'txn_number_prefix'          => trim((string) ($data['txnNumberPrefix'] ?? '')) ?: ($abbr !== '' ? "TXN-YYYY-{$abbr}-" : null),
            'doc_number_prefix'          => trim((string) ($data['docNumberPrefix'] ?? '')) ?: ($abbr !== '' ? "DOC-YYYY-{$abbr}-" : null),
            'responsibility_center_code' => $responsibilityCenterCode !== '' ? $responsibilityCenterCode : null,
            'department_head_emp_number' => $departmentHead !== '' ? $departmentHead : null,
            'status'                     => $data['officeStatus'] ?? 'active',
            'created_at'                 => date('Y-m-d H:i:s'),
            'updated_at'                 => date('Y-m-d H:i:s'),
        ]);
    }

    public function updateOffice(array $data): bool
    {
        $departmentHead = trim((string) ($data['departmentHead'] ?? ''));
        $responsibilityCenterCode = trim((string) ($data['responsibilityCenterCode'] ?? ''));
        $parentOfficeId = (int) ($data['parentOfficeId'] ?? 0);
        $officeId = (int) $data['officeID'];
        if ($parentOfficeId === $officeId) {
            $parentOfficeId = 0;
        }
        $abbr = strtoupper(trim((string) ($data['departmentAbbreviation'] ?? '')));
        $code = strtoupper(trim((string) ($data['departmentCode'] ?? '')));

        return $this->db->table('offices')->where('id', $officeId)->update([
            'office_name'                => trim((string) $data['officeName']),
            'department_code'            => $code !== '' ? $code : null,
            'department_abbreviation'    => $abbr !== '' ? $abbr : null,
            'parent_office_id'           => $parentOfficeId > 0 ? $parentOfficeId : null,
            'office_classification'      => trim((string) ($data['officeClassification'] ?? '')) ?: null,
            'contact_number'             => trim((string) ($data['contactNumber'] ?? '')) ?: null,
            'email_address'              => trim((string) ($data['emailAddress'] ?? '')) ?: null,
            'physical_location'          => trim((string) ($data['physicalLocation'] ?? '')) ?: null,
            'txn_number_prefix'          => trim((string) ($data['txnNumberPrefix'] ?? '')) ?: null,
            'doc_number_prefix'          => trim((string) ($data['docNumberPrefix'] ?? '')) ?: null,
            'responsibility_center_code' => $responsibilityCenterCode !== '' ? $responsibilityCenterCode : null,
            'department_head_emp_number' => $departmentHead !== '' ? $departmentHead : null,
            'status'                     => $data['officeStatus'] ?? 'active',
            'updated_at'                 => date('Y-m-d H:i:s'),
        ]);
    }

    public function getOfficeServices(int $officeID): array
    {
        if (! $this->db->tableExists('office_services')) {
            return [];
        }
        return $this->db->table('office_services')
            ->where('office_id', $officeID)
            ->orderBy('service_name', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function saveOfficeService(array $data): bool
    {
        if (! $this->db->tableExists('office_services')) {
            return false;
        }
        $id = (int) ($data['id'] ?? 0);
        $now = date('Y-m-d H:i:s');
        $payload = [
            'office_id'        => (int) $data['office_id'],
            'service_name'     => trim((string) $data['service_name']),
            'service_code'     => trim((string) ($data['service_code'] ?? '')) ?: null,
            'default_sla_days' => max(1, (int) ($data['default_sla_days'] ?? 5)),
            'active'           => (int) ($data['active'] ?? 1) === 1 ? 1 : 0,
            'updated_at'       => $now,
        ];
        if ($id > 0) {
            return $this->db->table('office_services')->where('id', $id)->update($payload);
        }
        $payload['created_at'] = $now;
        return $this->db->table('office_services')->insert($payload);
    }

    public function deleteOfficeService(int $serviceID): bool
    {
        if (! $this->db->tableExists('office_services')) {
            return false;
        }
        return $this->db->table('office_services')->where('id', $serviceID)->delete();
    }

    public function getOfficeUsers(int $officeID): array
    {
        return $this->db->table('users')
            ->select('id, fullname, username, role, office_id')
            ->where('office_id', $officeID)
            ->orderBy('fullname', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function assignOfficeUsers(int $officeID, array $userIds): bool
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $userIds), static fn (int $id): bool => $id > 0)));
        if ($ids === []) {
            return true;
        }
        return $this->db->table('users')->whereIn('id', $ids)->update(['office_id' => $officeID]);
    }

    public function getRoleScopes(int $roleID): array
    {
        if (! $this->db->tableExists('ops_role_scopes')) {
            return [];
        }
        $rows = $this->db->table('ops_role_scopes')->where('role_id', $roleID)->get()->getResultArray();
        $map = [];
        foreach ($rows as $row) {
            $map[$row['module_key']] = [
                'scope_type'              => $row['scope_type'],
                'selected_department_ids' => json_decode((string) ($row['selected_department_ids_json'] ?? '[]'), true) ?: [],
            ];
        }
        return $map;
    }

    public function saveRoleScope(int $roleID, string $moduleKey, string $scopeType, array $selectedDepartmentIds = []): bool
    {
        if (! $this->db->tableExists('ops_role_scopes')) {
            return false;
        }
        $allowed = ['own', 'assigned', 'department', 'selected_departments', 'all', 'confidential', 'executive'];
        if (! in_array($scopeType, $allowed, true)) {
            $scopeType = 'department';
        }
        $deptIds = array_values(array_unique(array_filter(array_map('intval', $selectedDepartmentIds), static fn (int $id): bool => $id > 0)));
        $now = date('Y-m-d H:i:s');
        $existing = $this->db->table('ops_role_scopes')->where(['role_id' => $roleID, 'module_key' => $moduleKey])->get()->getRowArray();
        $payload = [
            'scope_type'                   => $scopeType,
            'selected_department_ids_json' => json_encode($deptIds),
            'updated_at'                   => $now,
        ];
        if ($existing !== null) {
            return $this->db->table('ops_role_scopes')->where('id', $existing['id'])->update($payload);
        }
        return $this->db->table('ops_role_scopes')->insert(array_merge($payload, [
            'role_id'    => $roleID,
            'module_key' => $moduleKey,
        ]));
    }

    /**
     * Resolve effective permission scope across all assigned roles for a user & module.
     *
     * @return array{scope_type: string, department_ids: int[]}
     */
    public function resolveUserScope(array $roleIds, string $moduleKey): array
    {
        if (in_array(1, $roleIds, true)) {
            return ['scope_type' => 'all', 'department_ids' => []];
        }
        if ($roleIds === [] || ! $this->db->tableExists('ops_role_scopes')) {
            return ['scope_type' => 'department', 'department_ids' => []];
        }
        $rows = $this->db->table('ops_role_scopes')
            ->whereIn('role_id', $roleIds)
            ->where('module_key', $moduleKey)
            ->get()
            ->getResultArray();
        if ($rows === []) {
            return ['scope_type' => 'department', 'department_ids' => []];
        }
        $rank = ['own' => 1, 'assigned' => 2, 'department' => 3, 'selected_departments' => 4, 'confidential' => 5, 'executive' => 6, 'all' => 7];
        $best = 'own';
        $deptIds = [];
        foreach ($rows as $row) {
            $type = (string) ($row['scope_type'] ?? 'department');
            if (($rank[$type] ?? 0) > ($rank[$best] ?? 0)) {
                $best = $type;
            }
            $decoded = json_decode((string) ($row['selected_department_ids_json'] ?? '[]'), true);
            if (is_array($decoded)) {
                $deptIds = array_merge($deptIds, array_map('intval', $decoded));
            }
        }
        return ['scope_type' => $best, 'department_ids' => array_values(array_unique(array_filter($deptIds)))];
    }

    public function officeHasUsers(int $officeID): bool
    {
        return $this->db->table('users')->where('office_id', $officeID)->countAllResults() > 0;
    }

    public function deleteOffice(int $officeID): bool
    {
        if ($this->officeHasUsers($officeID)) {
            return false;
        }
        return $this->db->table('offices')->where('id', $officeID)->delete();
    }

    public function getBarangays(bool $activeOnly = false): array
    {
        $builder = $this->db->table('cims_barangays')->orderBy('name', 'ASC');
        if ($activeOnly) {
            $builder->where('active', 1);
        }
        return $builder->get()->getResultArray();
    }

    public function getBarangay(int $barangayID): ?array
    {
        return $this->db->table('cims_barangays')->where('id', $barangayID)->get()->getRowArray();
    }

    public function barangayExists(string $name, ?string $code, int $exceptID = 0): bool
    {
        $builder = $this->db->table('cims_barangays')->groupStart()->where('name', trim($name));
        if ($code !== null && $code !== '') {
            $builder->orWhere('official_code', trim($code));
        }
        $builder->groupEnd();
        if ($exceptID > 0) {
            $builder->where('id !=', $exceptID);
        }
        return $builder->countAllResults() > 0;
    }

    public function createBarangay(array $data): bool
    {
        return $this->db->table('cims_barangays')->insert([
            'official_code' => trim((string) ($data['barangayCode'] ?? '')) ?: null,
            'name' => trim($data['barangayName']), 'active' => $data['barangayStatus'] === 'active' ? 1 : 0,
            'created_at' => gmdate('Y-m-d H:i:s'),
        ]);
    }

    public function updateBarangay(array $data): bool
    {
        return $this->db->table('cims_barangays')->where('id', $data['barangayID'])->update([
            'official_code' => trim((string) ($data['barangayCode'] ?? '')) ?: null,
            'name' => trim($data['barangayName']), 'active' => $data['barangayStatus'] === 'active' ? 1 : 0,
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ]);
    }

    public function deleteBarangay(int $barangayID): bool
    {
        $used = $this->db->table('cims_addresses')->where('barangay_id', $barangayID)->countAllResults() > 0;
        if ($used) {
            return $this->db->table('cims_barangays')->where('id', $barangayID)->update([
                'active' => 0, 'updated_at' => gmdate('Y-m-d H:i:s'),
            ]);
        }
        return $this->db->table('cims_barangays')->where('id', $barangayID)->delete();
    }

    public function getMenuCategory($menuCategoryID = false)
    {
        if ($menuCategoryID) {
            return $this->db->table('user_menu_category')->where(['id' => $menuCategoryID['id']])->get()->getRowArray();
        }

        $builder = $this->db->table('user_menu_category');
        if ($this->hasMenuCategorySortOrder()) {
            $builder->orderBy('sort_order', 'ASC');
        }

        return $builder->orderBy('id', 'ASC')->get()->getResultArray();
    }
    public function getMenu($menuID = false)
    {
        if ($menuID) {
            return $this->db->table('user_menu')
                ->select('*,user_menu_category.menu_category AS category,user_menu.menu_category AS menu_category_id,user_menu.id AS menu_id')
                ->join('user_menu_category', 'user_menu.menu_category = user_menu_category.id')
                ->where(['user_menu.id' => $menuID['menu_id']])
                ->get()->getRowArray();
        }
        return $this->db->table('user_menu')
            ->select('*,user_menu_category.menu_category AS category,user_menu.menu_category AS menu_category_id,user_menu.id AS menu_id')
            ->join('user_menu_category', 'user_menu.menu_category = user_menu_category.id')
            ->get()->getResultArray();
    }

    public function getSubmenu()
    {
        return $this->db->table('user_submenu')->select('*, user_menu.title AS menu_title, user_submenu.menu AS menu_id, user_submenu.id AS submenu_id, user_submenu.title AS submenu_title, user_submenu.url AS submenu_url')
            ->join('user_menu', 'user_submenu.menu = user_menu.id')
            ->join('user_menu_category', 'user_menu.menu_category = user_menu_category.id')
            ->get()->getResultArray();
    }

    public function createMenuCategory($dataMenuCategory)
    {
        $this->db->transBegin();
        $insertData = ['menu_category' => $dataMenuCategory['inputMenuCategory']];
        if ($this->hasMenuCategorySortOrder()) {
            $maxRow = $this->db->table('user_menu_category')->selectMax('sort_order')->get()->getRowArray();
            $insertData['sort_order'] = ((int) ($maxRow['sort_order'] ?? 0)) + 1;
        }
        $this->db->table('user_menu_category')->insert($insertData);
        $menuCategoryID = $this->db->insertID();
        $this->db->table('user_access')->insert(['role_id' => 1, 'menu_category_id' => $menuCategoryID]);
        if ($this->db->transStatus() === FALSE) {
            $this->db->transRollback();
            return false;
        } else {
            $this->db->transCommit();
            return true;
        }
    }

    /**
     * Persists a new navigation sort_order for menu categories.
     *
     * @param list<int|string> $orderedCategoryIds
     */
    public function reorderMenuCategories(array $orderedCategoryIds): bool
    {
        if (! $this->hasMenuCategorySortOrder()) {
            return false;
        }

        $normalizedIds = [];
        foreach ($orderedCategoryIds as $rawId) {
            $id = (int) $rawId;
            if ($id > 0 && ! in_array($id, $normalizedIds, true)) {
                $normalizedIds[] = $id;
            }
        }

        if ($normalizedIds === []) {
            return false;
        }

        $existingRows = $this->db->table('user_menu_category')
            ->select('id')
            ->orderBy('sort_order', 'ASC')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $existingIds = array_map(static fn (array $row): int => (int) $row['id'], $existingRows);
        foreach ($normalizedIds as $id) {
            if (! in_array($id, $existingIds, true)) {
                return false;
            }
        }

        $finalOrder = $normalizedIds;
        foreach ($existingIds as $existingId) {
            if (! in_array($existingId, $finalOrder, true)) {
                $finalOrder[] = $existingId;
            }
        }

        $this->db->transBegin();
        $position = 1;
        foreach ($finalOrder as $categoryId) {
            $this->db->table('user_menu_category')
                ->where('id', $categoryId)
                ->update(['sort_order' => $position++]);
        }

        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            return false;
        }

        $this->db->transCommit();
        return true;
    }

    public function updateMenuCategory($dataMenuCategory)
    {
        return $this->db->table('user_menu_category')->update(
            ['menu_category' => $dataMenuCategory['inputMenuCategory']],
            ['id' => $dataMenuCategory['menuCategoryID']]
        );
    }

    public function createMenu($dataMenu)
    {
        $this->db->transBegin();
        $this->db->table('user_menu')->insert([
            'menu_category' => $dataMenu['inputMenuCategory2'],
            'title'         => $dataMenu['inputMenuTitle'],
            'url'           => $dataMenu['inputMenuURL'],
            'icon'          => $dataMenu['inputMenuIcon'],
            'parent'        => 0
        ]);
        $menuID = $this->db->insertID();
        $this->db->table('user_access')->insert(['role_id' => 1, 'menu_id' => $menuID]);
        if ($this->db->transStatus() === FALSE) {
            $this->db->transRollback();
            return false;
        } else {
            $this->db->transCommit();
            return true;
        }
    }

    public function updateMenu($dataMenu)
    {
        return $this->db->table('user_menu')->update([
            'menu_category' => $dataMenu['inputMenuCategory2'],
            'title'         => $dataMenu['inputMenuTitle'],
            'icon'          => $dataMenu['inputMenuIcon'],
        ], ['id' => $dataMenu['menuID']]);
    }

    public function createSubMenu($dataSubmenu)
    {
        $this->db->transBegin();
        $this->db->table('user_submenu')->insert([
            'menu'            => $dataSubmenu['inputMenu'],
            'title'           => $dataSubmenu['inputSubmenuTitle'],
            'url'             => $dataSubmenu['inputSubmenuURL']
        ]);
        $submenuID = $this->db->insertID();
        $this->db->table('user_access')->insert(['role_id' => 1, 'submenu_id' => $submenuID]);
        $this->db->table('user_menu')->update(['parent' => 1], ['id' => $dataSubmenu['inputMenu']]);
        if ($this->db->transStatus() === FALSE) {
            $this->db->transRollback();
            return false;
        } else {
            $this->db->transCommit();
            return true;
        }
    }

    public function updateSubMenu($dataSubmenu)
    {
        $this->db->transBegin();
        $this->db->table('user_submenu')->update([
            'menu'  => $dataSubmenu['inputMenu'],
            'title' => $dataSubmenu['inputSubmenuTitle'],
            'url'   => $dataSubmenu['inputSubmenuURL'],
        ], ['id' => $dataSubmenu['submenuID']]);
        $this->db->table('user_menu')->update(['parent' => 1], ['id' => $dataSubmenu['inputMenu']]);
        if ($this->db->transStatus() === false) {
            $this->db->transRollback();
            return false;
        }
        $this->db->transCommit();
        return true;
    }

    public function getMenuByUrl($menuUrl)
    {
        return $this->db->table('user_menu')->where(['url' => $menuUrl])->get()->getRowArray();
    }

    public function getSubmenuByUrl(int $menuID, string $submenuUrl): ?array
    {
        $row = $this->db->table('user_submenu')
            ->where(['menu' => $menuID, 'url' => $submenuUrl])
            ->get()->getRowArray();

        return $row === null ? null : $row;
    }

    public function getUser($username = false, $userID = false)
    {
        $empNumberSelect = $this->hasUsersEmpNumberColumn() ? ',users.emp_number' : '';
        $builder = $this->db->table('users')
            ->select('users.id AS userID,users.fullname' . $empNumberSelect . ',users.username,users.password,users.role,users.office_id,users.created_at,user_role.role_name,user_role.id AS role_id,offices.office_name')
            ->join('user_role', 'users.role = user_role.id', 'left')
            ->join('offices', 'users.office_id = offices.id', 'left');

        if ($username) {
            $row = $builder->where(['username' => $username])->get()->getRowArray();
            return $row === null ? null : $this->attachRolesToUsers([$row])[0];
        } elseif ($userID) {
            $row = $builder->where(['users.id' => $userID])->get()->getRowArray();
            return $row === null ? null : $this->attachRolesToUsers([$row])[0];
        }

        $rows = $builder->get()->getResultArray();
        return $this->attachRolesToUsers($rows);
    }

    public function getUserProfile(int $userID): ?array
    {
        $empNumberSelect = $this->hasUsersEmpNumberColumn() ? ',users.emp_number' : '';
        $row = $this->db->table('users')
            ->select('users.id AS userID,users.fullname' . $empNumberSelect . ',users.username,users.role,users.office_id,users.created_at,users.updated_at,users.profile_photo_path,user_role.role_name,offices.office_name')
            ->join('user_role', 'users.role = user_role.id', 'left')
            ->join('offices', 'users.office_id = offices.id', 'left')
            ->where('users.id', $userID)
            ->get()->getRowArray();

        return $row === null ? null : $this->attachRolesToUsers([$row])[0];
    }

    public function getUserForSession(string $username): ?array
    {
        $empNumberSelect = $this->hasUsersEmpNumberColumn() ? ',users.emp_number' : '';
        $row = $this->db->table('users')
            ->select('users.id AS userID,users.fullname' . $empNumberSelect . ',users.username,users.role,users.office_id,users.created_at,user_role.role_name,user_role.id AS role_id,offices.office_name')
            ->join('user_role', 'users.role = user_role.id', 'left')
            ->join('offices', 'users.office_id = offices.id', 'left')
            ->where('users.username', $username)
            ->get()->getRowArray();

        return $row === null ? null : $this->attachRolesToUsers([$row])[0];
    }

    public function getAccessMenuCategory($role)
    {
        $roleIds = $this->normalizeRoleIds($role);
        if ($roleIds === []) {
            return [];
        }

        $builder = $this->db->table('user_menu_category')
            ->select('user_menu_category.id, user_menu_category.menu_category, user_menu_category.id AS menuCategoryID')
            ->join('user_access', 'user_menu_category.id = user_access.menu_category_id')
            ->whereIn('user_access.role_id', $roleIds);
        if ($this->hasMenuCategorySortOrder()) {
            $builder->orderBy('user_menu_category.sort_order', 'ASC');
        }
        $rows = $builder->orderBy('user_menu_category.id', 'ASC')
            ->get()->getResultArray();

        $categories = [];
        $seen       = [];
        foreach ($rows as $row) {
            $id = (int) ($row['id'] ?? 0);
            if ($id > 0 && ! isset($seen[$id])) {
                $seen[$id]    = true;
                $categories[] = $row;
            }
        }

        return $categories;
    }

    /**
     * Retrieves user access menu based on the role(s).
     *
     * @param int|list<int> $role The ID(s) of the user role.
     * @return array The access menu for the specified role(s).
     */
    public function getAccessMenu($role)
    {
        $roleIds = $this->normalizeRoleIds($role);
        if ($roleIds === []) {
            return [];
        }

        return $this->db->table('user_menu')
            ->join('user_access', 'user_menu.id = user_access.menu_id')
            ->whereIn('user_access.role_id', $roleIds)
            ->get()->getResultArray();
    }

    public function getRoleAccessMap(int $roleID): array
    {
        $map = ['categories' => [], 'menus' => [], 'submenus' => []];
        $rows = $this->db->table('user_access')
            ->select('menu_category_id,menu_id,submenu_id')
            ->where('role_id', $roleID)
            ->get()->getResultArray();

        foreach ($rows as $row) {
            foreach (['menu_category_id' => 'categories', 'menu_id' => 'menus', 'submenu_id' => 'submenus'] as $column => $key) {
                if ($row[$column] !== null && (int) $row[$column] > 0) {
                    $map[$key][(int) $row[$column]] = true;
                }
            }
        }

        foreach ($map as $key => $values) {
            $map[$key] = array_map('intval', array_keys($values));
        }

        return $map;
    }

    /**
     * Retrieves user roles.
     *
     * @param int|bool $role The ID of the role to retrieve, or false to retrieve all roles.
     * @return array The user role(s).
     */
    public function getUserRole($role = false)
    {
        if ($role) {
            return $this->db->table('user_role')->where(['id' => $role])->get()->getRowArray();
        }
        return $this->db->table('user_role')->get()->getResultArray();
    }

    /**
     * Creates a new user.
     *
     * @param array $dataUser Contains 'inputFullname', 'inputUsername', 'inputPassword', and 'inputRoles' (or 'inputRole').
     * @return bool True on success, false on failure.
     */
    public function createUser($dataUser)
    {
        $roleIds = $this->normalizeRoleIds($dataUser['inputRoles'] ?? ($dataUser['inputRole'] ?? []));
        if ($roleIds === []) {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        $insert = [
            'fullname'   => $dataUser['inputFullname'],
            'username'   => $dataUser['inputUsername'],
            'password'   => password_hash($dataUser['inputPassword'], PASSWORD_DEFAULT),
            'role'       => $roleIds[0],
            'office_id'  => $dataUser['inputOffice'],
            'created_at' => $now,
            'updated_at' => $now,
        ];
        if ($this->hasUsersEmpNumberColumn()) {
            $empNumber = trim((string) ($dataUser['inputEmpNumber'] ?? ($dataUser['emp_number'] ?? '')));
            $insert['emp_number'] = $empNumber !== '' ? $empNumber : null;
        }

        $this->db->transBegin();

        $this->db->table('users')->insert($insert);

        $userId = (int) $this->db->insertID();
        if ($userId > 0) {
            $this->syncUserRoles($userId, $roleIds);
        }

        if (! $this->db->transStatus()) {
            $this->db->transRollback();
            return false;
        }

        return $this->db->transCommit();
    }

    /**
     * Updates an existing user.
     *
     * @param array $dataUser Contains 'userID', 'inputFullname', 'inputUsername', 'inputPassword', and 'inputRoles' (or 'inputRole').
     * @return bool True on success, false on failure.
     */
    public function updateUser($dataUser)
    {
        $userId  = (int) ($dataUser['userID'] ?? 0);
        $roleIds = $this->normalizeRoleIds($dataUser['inputRoles'] ?? ($dataUser['inputRole'] ?? []));
        if ($userId <= 0 || $roleIds === []) {
            return false;
        }

        if (! empty($dataUser['inputPassword'])) {
            $password = password_hash($dataUser['inputPassword'], PASSWORD_DEFAULT);
        } else {
            $user = $this->db->table('users')->select('password')->where('id', $userId)->get()->getRowArray();
            if ($user === null) {
                return false;
            }
            $password = $user['password'];
        }
        $update = [
            'fullname'   => $dataUser['inputFullname'],
            'username'   => $dataUser['inputUsername'],
            'password'   => $password,
            'role'       => $roleIds[0],
            'office_id'  => $dataUser['inputOffice'],
            'updated_at' => date('Y-m-d H:i:s'),
        ];
        if (array_key_exists('profile_photo_path', $dataUser)) {
            $update['profile_photo_path'] = $dataUser['profile_photo_path'];
        }
        if ($this->hasUsersEmpNumberColumn() && (array_key_exists('inputEmpNumber', $dataUser) || array_key_exists('emp_number', $dataUser))) {
            $empNumber = trim((string) ($dataUser['inputEmpNumber'] ?? ($dataUser['emp_number'] ?? '')));
            $update['emp_number'] = $empNumber !== '' ? $empNumber : null;
        }

        $this->db->transBegin();
        $this->db->table('users')->update($update, ['id' => $userId]);
        $this->syncUserRoles($userId, $roleIds);

        if (! $this->db->transStatus()) {
            $this->db->transRollback();
            return false;
        }

        return $this->db->transCommit();
    }

    /**
     * Deletes a user by their ID.
     *
     * @param int $userID The ID of the user to delete.
     * @return bool True on success, false on failure.
     */
    public function deleteUser($userID)
    {
        $this->db->transBegin();
        if ($this->hasUserRolesTable()) {
            $this->db->table('user_roles')->delete(['user_id' => (int) $userID]);
        }
        $this->db->table('users')->delete(['id' => (int) $userID]);

        if (! $this->db->transStatus()) {
            $this->db->transRollback();
            return false;
        }

        return $this->db->transCommit();
    }

    /**
     * Creates a new user role.
     *
     * @param array $dataRole Contains 'inputRoleName'.
     * @return bool True on success, false on failure.
     */
    public function createRole($dataRole)
    {
        return $this->db->table('user_role')->insert(['role_name' => $dataRole['inputRoleName']]);
    }

    /**
     * Updates an existing user role.
     *
     * @param array $dataRole Contains 'roleID' and 'inputRoleName'.
     * @return bool True on success, false on failure.
     */
    public function updateRole($dataRole)
    {
        return $this->db->table('user_role')->update(['role_name' => $dataRole['inputRoleName']], ['id' => $dataRole['roleID']]);
    }

    /**
     * Deletes a user role.
     *
     * @param int $role The ID of the role to delete.
     * @return bool True on success, false on failure.
     */
    public function deleteRole($role)
    {
        $roleId = (int) $role;
        $assignedInUsers = $this->db->table('users')->where('role', $roleId)->countAllResults() > 0;
        $assignedInPivot = $this->hasUserRolesTable()
            && $this->db->table('user_roles')->where('role_id', $roleId)->countAllResults() > 0;
        if ($roleId === 1 || $assignedInUsers || $assignedInPivot) {
            return false;
        }

        $this->db->transBegin();
        $this->db->table('user_access')->delete(['role_id' => $role]);
        $this->db->table('user_role')->delete(['id' => $role]);
        if (! $this->db->transStatus()) {
            $this->db->transRollback();
            return false;
        }

        return $this->db->transCommit();
    }

    /**
     * Checks if a user has access to a specific menu category.
     *
     * @param array $dataAccess Contains 'roleID' and 'menuCategoryID'.
     * @return int The count of access records.
     */
    public function checkUserMenuCategoryAccess($dataAccess)
    {
        $roleIds = $this->normalizeRoleIds($dataAccess['roleIDs'] ?? ($dataAccess['roleID'] ?? []));
        if ($roleIds === []) {
            return 0;
        }

        return $this->db->table('user_access')
            ->whereIn('role_id', $roleIds)
            ->where('menu_category_id', $dataAccess['menuCategoryID'])
            ->countAllResults();
    }

    /**
     * Checks if a user has access to a specific menu.
     *
     * @param array $dataAccess Contains 'roleID' (int|int[]) and 'menuID'.
     * @return int The count of access records.
     */
    public function checkUserAccess($dataAccess)
    {
        $roleIds = $this->normalizeRoleIds($dataAccess['roleIDs'] ?? ($dataAccess['roleID'] ?? []));
        if ($roleIds === []) {
            return 0;
        }

        return $this->db->table('user_access')
            ->whereIn('role_id', $roleIds)
            ->where('menu_id', $dataAccess['menuID'])
            ->countAllResults();
    }

    /**
     * Checks if a user has access to a specific submenu.
     *
     * @param array $dataAccess Contains 'roleID' (int|int[]) and 'submenuID'.
     * @return int The count of access records.
     */
    public function checkUserSubmenuAccess($dataAccess)
    {
        $roleIds = $this->normalizeRoleIds($dataAccess['roleIDs'] ?? ($dataAccess['roleID'] ?? []));
        if ($roleIds === []) {
            return 0;
        }

        return $this->db->table('user_access')
            ->whereIn('role_id', $roleIds)
            ->where('submenu_id', $dataAccess['submenuID'])
            ->countAllResults();
    }

    /**
     * Inserts a new menu category permission for a user role.
     *
     * @param array $dataAccess Contains 'roleID' and 'menuCategoryID'.
     * @return bool True on success, false on failure.
     */
    public function insertMenuCategoryPermission($dataAccess)
    {
        return $this->db->table('user_access')->insert(['role_id' => $dataAccess['roleID'], 'menu_category_id' => $dataAccess['menuCategoryID']]);
    }

    /**
     * Deletes a menu category permission for a user role.
     *
     * @param array $dataAccess Contains 'roleID' and 'menuCategoryID'.
     * @return bool True on success, false on failure.
     */
    public function deleteMenuCategoryPermission($dataAccess)
    {
        return $this->db->table('user_access')->delete(['role_id' => $dataAccess['roleID'], 'menu_category_id' => $dataAccess['menuCategoryID']]);
    }

    /**
     * Inserts a new menu permission for a user role.
     *
     * @param array $dataAccess Contains 'roleID' and 'menuID'.
     * @return bool True on success, false on failure.
     */
    public function insertMenuPermission($dataAccess)
    {
        return $this->db->table('user_access')->insert(['role_id' => $dataAccess['roleID'], 'menu_id' => $dataAccess['menuID']]);
    }

    /**
     * Deletes a menu permission for a user role.
     *
     * @param array $dataAccess Contains 'roleID' and 'menuID'.
     * @return bool True on success, false on failure.
     */
    public function deleteMenuPermission($dataAccess)
    {
        return $this->db->table('user_access')->delete(['role_id' => $dataAccess['roleID'], 'menu_id' => $dataAccess['menuID']]);
    }

    /**
     * Inserts a new submenu permission for a user role.
     *
     * @param array $dataAccess Contains 'roleID' and 'submenuID'.
     * @return bool True on success, false on failure.
     */
    public function insertSubmenuPermission($dataAccess)
    {
        return $this->db->table('user_access')->insert(['role_id' => $dataAccess['roleID'], 'submenu_id' => $dataAccess['submenuID']]);
    }

    /**
     * Deletes a submenu permission for a user role.
     *
     * @param array $dataAccess Contains 'roleID' and 'submenuID'.
     * @return bool True on success, false on failure.
     */
    public function deleteSubmenuPermission($dataAccess)
    {
        return $this->db->table('user_access')->delete(['role_id' => $dataAccess['roleID'], 'submenu_id' => $dataAccess['submenuID']]);
    }
}
