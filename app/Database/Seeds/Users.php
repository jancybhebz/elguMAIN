<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class Users extends Seeder
{
    public function run()
    {
        $adminPassword = (string) env('INITIAL_ADMIN_PASSWORD');
        if (strlen($adminPassword) < 12 || strlen($adminPassword) > 72) throw new \RuntimeException('Set INITIAL_ADMIN_PASSWORD to a unique password between 12 and 72 bytes before seeding.');
        $adminEmail = (string) (env('INITIAL_ADMIN_EMAIL') ?: 'admin@paete.gov.ph');
        if (filter_var($adminEmail, FILTER_VALIDATE_EMAIL) === false) throw new \RuntimeException('INITIAL_ADMIN_EMAIL must be a valid email address.');

        $this->db->transBegin();
        try {
            $categories = [
                'Common Page' => $this->category('Common Page'),
                'Settings' => $this->category('Settings'),
                'Waterworks' => $this->category('Waterworks'),
            ];
            $menus = [
                'dashboard' => $this->menu($categories['Common Page'], 'Dashboard', 'dashboard', 'home'),
                'users' => $this->menu($categories['Settings'], 'Users', 'users', 'user'),
                'menu-management' => $this->menu($categories['Settings'], 'Menu Management', 'menu-management', 'command'),
                'system-preferences' => $this->menu($categories['Settings'], 'System Preferences', 'system-preferences', 'sliders'),
                'template-designer' => $this->menu($categories['Settings'], 'Template Designer', 'template-designer', 'file-text'),
                'waterworks' => $this->menu($categories['Waterworks'], 'Waterworks', 'waterworks', 'droplet'),
            ];

            if ($this->db->table('user_role')->where('id', 1)->countAllResults() === 0) {
                $this->db->table('user_role')->insert(['id' => 1, 'role_name' => 'Developer']);
            }
            if ($this->db->table('users')->where('username', $adminEmail)->countAllResults() === 0) {
                $this->db->table('users')->insert([
                    'fullname' => 'System Administrator', 'username' => $adminEmail,
                    'password' => password_hash($adminPassword, PASSWORD_DEFAULT), 'role' => 1,
                    'created_at' => gmdate('Y-m-d H:i:s'), 'updated_at' => gmdate('Y-m-d H:i:s'),
                ]);
            }

            foreach ($categories as $categoryId) $this->grant(['role_id' => 1, 'menu_category_id' => $categoryId]);
            foreach ($menus as $menuId) $this->grant(['role_id' => 1, 'menu_id' => $menuId]);

            if ($this->db->tableExists('waterworks_permissions')) {
                foreach ($this->db->table('waterworks_permissions')->get()->getResultArray() as $permission) {
                    if ($this->db->table('waterworks_role_permissions')->where(['role_id' => 1, 'permission_id' => $permission['id']])->countAllResults() === 0) {
                        $this->db->table('waterworks_role_permissions')->insert(['role_id' => 1, 'permission_id' => $permission['id'], 'created_at' => gmdate('Y-m-d H:i:s')]);
                    }
                }
            }
            if (! $this->db->transStatus()) throw new \RuntimeException('The initial user seed failed; no changes were committed.');
            $this->db->transCommit();
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    private function category(string $name): int
    {
        $row = $this->db->table('user_menu_category')->where('menu_category', $name)->get()->getRowArray();
        if ($row !== null) return (int) $row['id'];
        $this->db->table('user_menu_category')->insert(['menu_category' => $name]);
        return (int) $this->db->insertID();
    }

    private function menu(int $categoryId, string $title, string $url, string $icon): int
    {
        $row = $this->db->table('user_menu')->where('url', $url)->get()->getRowArray();
        if ($row !== null) return (int) $row['id'];
        $this->db->table('user_menu')->insert(['menu_category' => $categoryId, 'title' => $title, 'url' => $url, 'icon' => $icon, 'parent' => 0]);
        return (int) $this->db->insertID();
    }

    private function grant(array $where): void
    {
        if ($this->db->table('user_access')->where($where)->countAllResults() === 0) $this->db->table('user_access')->insert(array_merge(['role_id' => 1], $where));
    }
}
