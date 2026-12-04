<?php

namespace App\Models;

use CodeIgniter\Model;

class ApplicationModel extends Model
{
    private ?bool $menuCategorySortOrderExists = null;

    private function hasMenuCategorySortOrder(): bool
    {
        if ($this->menuCategorySortOrderExists === null) {
            $this->menuCategorySortOrderExists = $this->db->fieldExists('sort_order', 'user_menu_category');
        }

        return $this->menuCategorySortOrderExists;
    }

    public function getSystemPreferences(): array
    {
        $defaults = [
            'application_name' => 'Municipal Government of Paete',
            'version_number'   => '1.0.0',
            'logo_path'        => null,
            'favicon_path'     => null,
            'footer_text'      => 'Municipal Government of Paete',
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
            ->select('offices.*, COUNT(users.id) AS account_count', false)
            ->join('users', 'users.office_id = offices.id', 'left')
            ->groupBy('offices.id')
            ->orderBy('office_name', 'ASC');
        if ($activeOnly) {
            $builder->where('status', 'active');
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

        return $this->db->table('offices')->insert([
            'office_name'                => trim($data['officeName']),
            'department_head_emp_number' => $departmentHead !== '' ? $departmentHead : null,
            'status'                     => $data['officeStatus'],
            'created_at'                 => date('Y-m-d H:i:s'),
            'updated_at'                 => date('Y-m-d H:i:s'),
        ]);
    }

    public function updateOffice(array $data): bool
    {
        $departmentHead = trim((string) ($data['departmentHead'] ?? ''));

        return $this->db->table('offices')->where('id', $data['officeID'])->update([
            'office_name'                => trim($data['officeName']),
            'department_head_emp_number' => $departmentHead !== '' ? $departmentHead : null,
            'status'                     => $data['officeStatus'],
            'updated_at'                 => date('Y-m-d H:i:s'),
        ]);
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
        if ($username) {
            return $this->db->table('users')
                ->select('users.id AS userID,users.fullname,users.username,users.password,users.role,users.office_id,users.created_at,user_role.role_name,user_role.id AS role_id,offices.office_name')
                ->join('user_role', 'users.role = user_role.id')
                ->join('offices', 'users.office_id = offices.id', 'left')
                ->where(['username' => $username])
                ->get()->getRowArray();
        } elseif ($userID) {
            return $this->db->table('users')
                ->select('users.id AS userID,users.fullname,users.username,users.password,users.role,users.office_id,users.created_at,user_role.role_name,user_role.id AS role_id,offices.office_name')
                ->join('user_role', 'users.role = user_role.id')
                ->join('offices', 'users.office_id = offices.id', 'left')
                ->where(['users.id' => $userID])
                ->get()->getRowArray();
        } else {
            return $this->db->table('users')
                ->select('users.id AS userID,users.fullname,users.username,users.role,users.office_id,users.created_at,user_role.role_name,user_role.id AS role_id,offices.office_name')
                ->join('user_role', 'users.role = user_role.id')
                ->join('offices', 'users.office_id = offices.id', 'left')
                ->get()->getResultArray();
        }
    }

    public function getUserProfile(int $userID): ?array
    {
        return $this->db->table('users')
            ->select('users.id AS userID,users.fullname,users.username,users.role,users.office_id,users.created_at,users.updated_at,users.profile_photo_path,user_role.role_name,offices.office_name')
            ->join('user_role', 'users.role = user_role.id')
            ->join('offices', 'users.office_id = offices.id', 'left')
            ->where('users.id', $userID)
            ->get()->getRowArray();
    }

    public function getUserForSession(string $username): ?array
    {
        return $this->db->table('users')
            ->select('users.id AS userID,users.fullname,users.username,users.role,users.office_id,users.created_at,user_role.role_name,user_role.id AS role_id,offices.office_name')
            ->join('user_role', 'users.role = user_role.id')
            ->join('offices', 'users.office_id = offices.id', 'left')
            ->where('users.username', $username)
            ->get()->getRowArray();
    }

    public function getAccessMenuCategory($role)
    {
        $roleId = (int) $role;
        if ($roleId <= 0) {
            return [];
        }

        $builder = $this->db->table('user_menu_category')
            ->select('user_menu_category.id, user_menu_category.menu_category, user_menu_category.id AS menuCategoryID')
            ->join('user_access', 'user_menu_category.id = user_access.menu_category_id')
            ->where(['user_access.role_id' => $roleId]);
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
     * Retrieves user access menu based on the role.
     *
     * @param int $role The ID of the user role.
     * @return array The access menu for the specified role.
     */
    public function getAccessMenu($role)
    {
        return $this->db->table('user_menu')
            ->join('user_access', 'user_menu.id = user_access.menu_id')
            ->where(['user_access.role_id' => $role])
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
     * @param array $dataUser Contains 'inputFullname', 'inputUsername', 'inputPassword', and 'inputRole'.
     * @return bool True on success, false on failure.
     */
    public function createUser($dataUser)
    {
        $now = date('Y-m-d H:i:s');

        return $this->db->table('users')->insert([
            'fullname'    => $dataUser['inputFullname'],
            'username'    => $dataUser['inputUsername'],
            'password'    => password_hash($dataUser['inputPassword'], PASSWORD_DEFAULT),
            'role'        => $dataUser['inputRole'],
            'office_id'   => $dataUser['inputOffice'],
            'created_at'  => $now,
            'updated_at'  => $now,
        ]);
    }

    /**
     * Updates an existing user.
     *
     * @param array $dataUser Contains 'userID', 'inputFullname', 'inputUsername', 'inputPassword', and 'inputRole'.
     * @return bool True on success, false on failure.
     */
    public function updateUser($dataUser)
    {
        if (! empty($dataUser['inputPassword'])) {
            $password = password_hash($dataUser['inputPassword'], PASSWORD_DEFAULT);
        } else {
            $user = $this->db->table('users')->select('password')->where('id', $dataUser['userID'])->get()->getRowArray();
            if ($user === null) {
                return false;
            }
            $password = $user['password'];
        }
        $update = [
            'fullname'        => $dataUser['inputFullname'],
            'username'         => $dataUser['inputUsername'],
            'password'         => $password,
            'role'             => $dataUser['inputRole'],
            'office_id'        => $dataUser['inputOffice'],
            'updated_at'       => date('Y-m-d H:i:s'),
        ];
        if (array_key_exists('profile_photo_path', $dataUser)) {
            $update['profile_photo_path'] = $dataUser['profile_photo_path'];
        }
        return $this->db->table('users')->update($update, ['id' => $dataUser['userID']]);
    }

    /**
     * Deletes a user by their ID.
     *
     * @param int $userID The ID of the user to delete.
     * @return bool True on success, false on failure.
     */
    public function deleteUser($userID)
    {
        return $this->db->table('users')->delete(['id' => $userID]);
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
        if ((int) $role === 1 || $this->db->table('users')->where('role', $role)->countAllResults() > 0) {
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
        return  $this->db->table('user_access')
            ->where([
                'role_id' => $dataAccess['roleID'],
                'menu_category_id' => $dataAccess['menuCategoryID']
            ])
            ->countAllResults();
    }

    /**
     * Checks if a user has access to a specific menu.
     *
     * @param array $dataAccess Contains 'roleID' and 'menuID'.
     * @return int The count of access records.
     */
    public function checkUserAccess($dataAccess)
    {
        return  $this->db->table('user_access')->where([
            'role_id' => $dataAccess['roleID'],
            'menu_id' => $dataAccess['menuID']
        ])->countAllResults();
    }

    /**
     * Checks if a user has access to a specific submenu.
     *
     * @param array $dataAccess Contains 'roleID' and 'submenuID'.
     * @return int The count of access records.
     */
    public function checkUserSubmenuAccess($dataAccess)
    {
        return  $this->db->table('user_access')->where([
            'role_id'       => $dataAccess['roleID'],
            'submenu_id'    => $dataAccess['submenuID']
        ])->countAllResults();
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
