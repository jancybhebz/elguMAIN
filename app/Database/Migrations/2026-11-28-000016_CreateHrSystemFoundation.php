<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateHrSystemFoundation extends Migration
{
    private array $permissions = [
        'dashboard.view' => 'View HR System dashboard',
        'employees.view' => 'View employee records',
        'employees.manage' => 'Manage employee records',
        'requests.view' => 'View HR requests',
        'requests.manage' => 'Manage HR requests',
        'payroll.view' => 'View payroll',
        'payroll.manage' => 'Manage payroll',
        'attendance.view' => 'View attendance',
        'attendance.manage' => 'Manage attendance',
        'reports.view' => 'View HR reports',
        'settings.manage' => 'Manage HR reference data',
        'permissions.manage' => 'Manage HR System permissions',
    ];

    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'unsigned' => true, 'auto_increment' => true],
            'permission_code' => ['type' => 'VARCHAR', 'constraint' => 100],
            'permission_label' => ['type' => 'VARCHAR', 'constraint' => 180],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('permission_code');
        $this->forge->createTable('hr_system_permissions');

        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'role_id' => ['type' => 'INT', 'unsigned' => true],
            'permission_id' => ['type' => 'INT', 'unsigned' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['role_id', 'permission_id']);
        $this->forge->addKey('role_id');
        $this->forge->createTable('hr_system_role_permissions');

        foreach ($this->permissions as $code => $label) {
            $this->db->table('hr_system_permissions')->insert(['permission_code' => $code, 'permission_label' => $label]);
        }

        $category = $this->db->table('user_menu_category')->where('menu_category', 'Human Resources')->get()->getRowArray();
        if ($category === null) {
            $this->db->table('user_menu_category')->insert(['menu_category' => 'Human Resources']);
            $categoryId = (int) $this->db->insertID();
        } else {
            $categoryId = (int) $category['id'];
        }

        $menu = $this->db->table('user_menu')->where('url', 'hr-system')->get()->getRowArray();
        if ($menu === null) {
            $this->db->table('user_menu')->insert([
                'menu_category' => $categoryId, 'title' => 'HR System', 'url' => 'hr-system', 'icon' => 'users', 'parent' => 0,
            ]);
            $menuId = (int) $this->db->insertID();
        } else {
            $menuId = (int) $menu['id'];
        }

        if ($this->db->tableExists('user_role') && $this->db->table('user_role')->where('id', 1)->countAllResults() > 0) {
            $now = date('Y-m-d H:i:s');
            foreach ($this->db->table('hr_system_permissions')->get()->getResultArray() as $permission) {
                $exists = $this->db->table('hr_system_role_permissions')->where([
                    'role_id' => 1, 'permission_id' => $permission['id'],
                ])->countAllResults() > 0;
                if (! $exists) {
                    $this->db->table('hr_system_role_permissions')->insert([
                        'role_id' => 1, 'permission_id' => $permission['id'], 'created_at' => $now,
                    ]);
                }
            }
            if ($this->db->table('user_access')->where(['role_id' => 1, 'menu_id' => $menuId])->countAllResults() === 0) {
                $this->db->table('user_access')->insert(['role_id' => 1, 'menu_id' => $menuId]);
            }
            if ($this->db->table('user_access')->where(['role_id' => 1, 'menu_category_id' => $categoryId])->countAllResults() === 0) {
                $this->db->table('user_access')->insert(['role_id' => 1, 'menu_category_id' => $categoryId]);
            }
        }
    }

    public function down()
    {
        $menu = $this->db->table('user_menu')->where('url', 'hr-system')->get()->getRowArray();
        if ($menu !== null) {
            $this->db->table('user_access')->where('menu_id', $menu['id'])->delete();
            $this->db->table('user_menu')->where('id', $menu['id'])->delete();
        }
        $category = $this->db->table('user_menu_category')->where('menu_category', 'Human Resources')->get()->getRowArray();
        if ($category !== null && $this->db->table('user_menu')->where('menu_category', $category['id'])->countAllResults() === 0) {
            $this->db->table('user_menu_category')->where('id', $category['id'])->delete();
        }
        $this->forge->dropTable('hr_system_role_permissions', true);
        $this->forge->dropTable('hr_system_permissions', true);
    }
}
