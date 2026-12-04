<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateProcurementPpmpModule extends Migration
{
    public function up()
    {
        // 1. Extend existing offices table if office_code / department_head_name are missing
        if ($this->db->tableExists('offices')) {
            if (! $this->db->fieldExists('office_code', 'offices')) {
                $this->forge->addColumn('offices', [
                    'office_code' => [
                        'type'       => 'VARCHAR',
                        'constraint' => 30,
                        'null'       => true,
                        'after'      => 'id',
                    ],
                ]);
                $this->forge->addUniqueKey('office_code', 'uq_offices_office_code');
                $this->forge->processIndexes('offices');
            }

            if (! $this->db->fieldExists('department_head_name', 'offices')) {
                $this->forge->addColumn('offices', [
                    'department_head_name' => [
                        'type'       => 'VARCHAR',
                        'constraint' => 150,
                        'null'       => true,
                        'after'      => 'office_name',
                    ],
                ]);
            }
        } else {
            $this->forge->addField([
                'id'                   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'office_code'          => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
                'office_name'          => ['type' => 'VARCHAR', 'constraint' => 150],
                'department_head_name' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'status'               => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
                'created_at'           => ['type' => 'DATETIME', 'null' => true],
                'updated_at'           => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('office_code', 'uq_offices_office_code');
            $this->forge->addUniqueKey('office_name', 'uq_offices_name');
            $this->forge->createTable('offices', true, $this->tableOptions());
        }

        // 2. Create ppmps Header Table (RA 12009 / GPPB Res. No. 03-2025)
        $this->forge->addField([
            'id'                  => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'ppmp_no'             => ['type' => 'VARCHAR', 'constraint' => 60],
            'fiscal_year'         => ['type' => 'YEAR'],
            'plan_type'           => ['type' => 'ENUM', 'constraint' => ['indicative', 'final'], 'default' => 'indicative'],
            'version'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 1],
            'parent_ppmp_id'      => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'office_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'market_scoping_ref'  => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'market_scoping_file' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'status'              => ['type' => 'ENUM', 'constraint' => ['draft', 'submitted', 'budget_verified', 'approved', 'consolidated'], 'default' => 'draft'],
            'prepared_by_name'    => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'prepared_date'       => ['type' => 'DATE', 'null' => true],
            'submitted_by_name'   => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'submitted_date'      => ['type' => 'DATE', 'null' => true],
            'verified_by_name'    => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'verified_date'       => ['type' => 'DATE', 'null' => true],
            'approved_by_name'    => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'approved_date'       => ['type' => 'DATE', 'null' => true],
            'remarks'             => ['type' => 'TEXT', 'null' => true],
            'created_by'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('ppmp_no', 'uq_ppmps_ppmp_no');
        $this->forge->addKey(['fiscal_year', 'plan_type', 'status'], false, false, 'idx_ppmps_fy_type_status');
        $this->forge->addKey('office_id', false, false, 'idx_ppmps_office_id');
        $this->forge->addForeignKey('office_id', 'offices', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('parent_ppmp_id', 'ppmps', 'id', 'CASCADE', 'SET NULL');
        $this->forge->addForeignKey('created_by', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('ppmps', true, $this->tableOptions());

        // 3. Create ppmp_items (12-Column NGPA Line Items)
        $this->forge->addField([
            'id'                  => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'ppmp_id'             => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'item_order'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 1],
            'project_description' => ['type' => 'TEXT'],
            'project_type'        => ['type' => 'ENUM', 'constraint' => ['Goods', 'Infrastructure', 'Consulting Services'], 'default' => 'Goods'],
            'quantity_size'       => ['type' => 'VARCHAR', 'constraint' => 255],
            'procurement_mode'    => ['type' => 'VARCHAR', 'constraint' => 100],
            'pre_proc_conference' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'start_procurement'   => ['type' => 'VARCHAR', 'constraint' => 7],
            'end_procurement'     => ['type' => 'VARCHAR', 'constraint' => 7],
            'delivery_period'     => ['type' => 'VARCHAR', 'constraint' => 7],
            'source_of_funds'     => ['type' => 'VARCHAR', 'constraint' => 150],
            'estimated_budget'    => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
            'supporting_docs'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'remarks'             => ['type' => 'TEXT', 'null' => true],
            'created_at'          => ['type' => 'DATETIME', 'null' => true],
            'updated_at'          => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['ppmp_id', 'item_order'], false, false, 'idx_ppmp_items_order');
        $this->forge->addKey(['project_type', 'procurement_mode'], false, false, 'idx_ppmp_items_grouping');
        $this->forge->addForeignKey('ppmp_id', 'ppmps', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('ppmp_items', true, $this->tableOptions());

        // 4. Register Procurement Menu, Submenus, and Roles
        $this->registerMenusAndRoles();
    }

    public function down()
    {
        $this->forge->dropTable('ppmp_items', true);
        $this->forge->dropTable('ppmps', true);

        if ($this->db->tableExists('offices')) {
            if ($this->db->fieldExists('office_code', 'offices')) {
                $this->forge->dropKey('offices', 'uq_offices_office_code', false);
                $this->forge->dropColumn('offices', 'office_code');
            }
            if ($this->db->fieldExists('department_head_name', 'offices')) {
                $this->forge->dropColumn('offices', 'department_head_name');
            }
        }

        $menu = $this->db->table('user_menu')->where('url', 'procurement')->get()->getRowArray();
        if ($menu !== null) {
            $submenus = $this->db->table('user_submenu')->where('menu', $menu['id'])->get()->getResultArray();
            foreach ($submenus as $submenu) {
                $this->db->table('user_access')->where('submenu_id', $submenu['id'])->delete();
            }
            $this->db->table('user_submenu')->where('menu', $menu['id'])->delete();
            $this->db->table('user_access')->where('menu_id', $menu['id'])->delete();
            $this->db->table('user_menu')->where('id', $menu['id'])->delete();
        }

        $category = $this->db->table('user_menu_category')->where('menu_category', 'Procurement')->get()->getRowArray();
        if ($category !== null) {
            $this->db->table('user_access')->where('menu_category_id', $category['id'])->delete();
            $this->db->table('user_menu_category')->where('id', $category['id'])->delete();
        }
    }

    private function registerMenusAndRoles(): void
    {
        $category = $this->db->table('user_menu_category')->where('menu_category', 'Procurement')->get()->getRowArray();
        if ($category === null) {
            $this->db->table('user_menu_category')->insert(['menu_category' => 'Procurement']);
            $categoryId = (int) $this->db->insertID();
        } else {
            $categoryId = (int) $category['id'];
        }

        $menu = $this->db->table('user_menu')->where('url', 'procurement')->get()->getRowArray();
        if ($menu === null) {
            $this->db->table('user_menu')->insert([
                'menu_category' => $categoryId,
                'title'         => 'PPMP & APP',
                'url'           => 'procurement',
                'icon'          => 'file-text',
                'parent'        => 1,
            ]);
            $menuId = (int) $this->db->insertID();
        } else {
            $menuId = (int) $menu['id'];
        }

        $submenuMap = [];
        foreach (['ppmp' => 'PPMP Plans', 'app' => 'APP Consolidation'] as $url => $title) {
            $sub = $this->db->table('user_submenu')->where(['menu' => $menuId, 'url' => $url])->get()->getRowArray();
            if ($sub === null) {
                $this->db->table('user_submenu')->insert([
                    'menu'  => $menuId,
                    'title' => $title,
                    'url'   => $url,
                ]);
                $submenuMap[$url] = (int) $this->db->insertID();
            } else {
                $submenuMap[$url] = (int) $sub['id'];
            }
        }

        // Seed NGPA procurement roles if not already present
        $procurementRoles = [
            'end_user'        => ['ppmp'],
            'dept_head'       => ['ppmp'],
            'budget_officer'  => ['ppmp', 'app'],
            'bac_secretariat' => ['ppmp', 'app'],
            'hope'            => ['ppmp', 'app'],
        ];

        $roleIdsToGrant = [];
        if ($this->db->table('user_role')->where('id', 1)->countAllResults() === 1) {
            $roleIdsToGrant[1] = ['ppmp', 'app'];
        }

        foreach ($procurementRoles as $roleName => $subKeys) {
            $existing = $this->db->table('user_role')->where('role_name', $roleName)->get()->getRowArray();
            if ($existing === null) {
                $this->db->table('user_role')->insert(['role_name' => $roleName]);
                $roleId = (int) $this->db->insertID();
            } else {
                $roleId = (int) $existing['id'];
            }
            $roleIdsToGrant[$roleId] = $subKeys;
        }

        foreach ($roleIdsToGrant as $roleId => $subKeys) {
            if ($this->db->table('user_access')->where(['role_id' => $roleId, 'menu_category_id' => $categoryId])->countAllResults() === 0) {
                $this->db->table('user_access')->insert(['role_id' => $roleId, 'menu_category_id' => $categoryId]);
            }
            if ($this->db->table('user_access')->where(['role_id' => $roleId, 'menu_id' => $menuId])->countAllResults() === 0) {
                $this->db->table('user_access')->insert(['role_id' => $roleId, 'menu_id' => $menuId]);
            }
            foreach ($subKeys as $subKey) {
                $subId = $submenuMap[$subKey] ?? 0;
                if ($subId > 0 && $this->db->table('user_access')->where(['role_id' => $roleId, 'submenu_id' => $subId])->countAllResults() === 0) {
                    $this->db->table('user_access')->insert(['role_id' => $roleId, 'submenu_id' => $subId]);
                }
            }
        }
    }

    private function tableOptions(): array
    {
        return $this->db->DBDriver === 'MySQLi'
            ? ['ENGINE' => 'InnoDB', 'CHARACTER SET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']
            : [];
    }
}
