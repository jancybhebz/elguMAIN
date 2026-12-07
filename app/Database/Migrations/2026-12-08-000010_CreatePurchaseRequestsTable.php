<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePurchaseRequestsTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'constraint'     => 20,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'pr_no' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
            ],
            'pr_date' => [
                'type' => 'DATE',
            ],
            'fiscal_year' => [
                'type' => 'YEAR',
            ],
            'office_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'section' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
            'ppmp_id' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
            ],
            'sai_no' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
            ],
            'sai_date' => [
                'type' => 'DATE',
                'null' => true,
            ],
            'obr_no' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
            ],
            'source_of_funds' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
            ],
            'purpose' => [
                'type' => 'TEXT',
            ],
            'total_estimated_cost' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'default'    => '0.00',
            ],
            'status' => [
                'type'       => 'ENUM',
                'constraint' => ['draft', 'submitted', 'budget_certified', 'cash_verified', 'approved', 'returned', 'cancelled', 'po_issued'],
                'default'    => 'draft',
            ],
            'requested_by_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
            ],
            'requested_by_designation' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
            ],
            'requested_date' => [
                'type' => 'DATE',
                'null' => true,
            ],
            'budget_certified_by' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
            ],
            'budget_certified_date' => [
                'type' => 'DATE',
                'null' => true,
            ],
            'cash_verified_by' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
            ],
            'cash_verified_date' => [
                'type' => 'DATE',
                'null' => true,
            ],
            'approved_by_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
            ],
            'approved_date' => [
                'type' => 'DATE',
                'null' => true,
            ],
            'remarks' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'created_by' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'deleted_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('pr_no', 'uq_purchase_requests_pr_no');
        $this->forge->addKey(['fiscal_year', 'status'], false, false, 'idx_pr_fy_status');
        $this->forge->addKey('office_id', false, false, 'idx_pr_office_id');
        $this->forge->addKey('ppmp_id', false, false, 'idx_pr_ppmp_id');
        $this->forge->addForeignKey('office_id', 'offices', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('ppmp_id', 'ppmps', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('created_by', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('purchase_requests', true, $this->tableOptions());

        $this->registerSubmenuAndPermissions();
    }

    public function down()
    {
        $this->forge->dropTable('purchase_requests', true);

        if ($this->db->tableExists('user_menu') && $this->db->tableExists('user_submenu')) {
            $menu = $this->db->table('user_menu')->where('url', 'procurement')->get()->getRowArray();
            if ($menu !== null) {
                $sub = $this->db->table('user_submenu')->where(['menu' => $menu['id'], 'url' => 'pr'])->get()->getRowArray();
                if ($sub !== null) {
                    $this->db->table('user_access')->where('submenu_id', $sub['id'])->delete();
                    $this->db->table('user_submenu')->where('id', $sub['id'])->delete();
                }
            }
        }

        if ($this->db->tableExists('procurement_permissions') && $this->db->tableExists('procurement_role_permissions')) {
            $prCodes = ['pr.view', 'pr.manage', 'pr.submit', 'pr.budget_certify', 'pr.cash_verify', 'pr.approve', 'pr.return', 'pr.export'];
            $perms = $this->db->table('procurement_permissions')->whereIn('permission_code', $prCodes)->get()->getResultArray();
            foreach ($perms as $perm) {
                $this->db->table('procurement_role_permissions')->where('permission_id', $perm['id'])->delete();
                $this->db->table('procurement_permissions')->where('id', $perm['id'])->delete();
            }
        }
    }

    private function registerSubmenuAndPermissions(): void
    {
        if ($this->db->tableExists('user_menu') && $this->db->tableExists('user_submenu')) {
            $menu = $this->db->table('user_menu')->where('url', 'procurement')->get()->getRowArray();
            if ($menu !== null) {
                $menuId = (int) $menu['id'];
                $categoryId = (int) ($menu['menu_category_id'] ?? 0);
                $sub = $this->db->table('user_submenu')->where(['menu' => $menuId, 'url' => 'pr'])->get()->getRowArray();
                if ($sub === null) {
                    $this->db->table('user_submenu')->insert([
                        'menu'  => $menuId,
                        'title' => 'Purchase Requests',
                        'url'   => 'pr',
                    ]);
                    $subId = (int) $this->db->insertID();
                } else {
                    $subId = (int) $sub['id'];
                }

                $rolesToGrant = ['end_user', 'dept_head', 'budget_officer', 'treasurer', 'bac_secretariat', 'hope'];
                $roleIds = [];
                if ($this->db->table('user_role')->where('id', 1)->countAllResults() === 1) {
                    $roleIds[] = 1;
                }
                foreach ($rolesToGrant as $roleName) {
                    $role = $this->db->table('user_role')->where('role_name', $roleName)->get()->getRowArray();
                    if ($role === null) {
                        $this->db->table('user_role')->insert(['role_name' => $roleName]);
                        $roleIds[] = (int) $this->db->insertID();
                    } else {
                        $roleIds[] = (int) $role['id'];
                    }
                }

                foreach (array_unique($roleIds) as $roleId) {
                    if ($categoryId > 0 && $this->db->table('user_access')->where(['role_id' => $roleId, 'menu_category_id' => $categoryId])->countAllResults() === 0) {
                        $this->db->table('user_access')->insert(['role_id' => $roleId, 'menu_category_id' => $categoryId]);
                    }
                    if ($this->db->table('user_access')->where(['role_id' => $roleId, 'menu_id' => $menuId])->countAllResults() === 0) {
                        $this->db->table('user_access')->insert(['role_id' => $roleId, 'menu_id' => $menuId]);
                    }
                    if ($this->db->table('user_access')->where(['role_id' => $roleId, 'submenu_id' => $subId])->countAllResults() === 0) {
                        $this->db->table('user_access')->insert(['role_id' => $roleId, 'submenu_id' => $subId]);
                    }
                }
            }
        }

        if ($this->db->tableExists('procurement_permissions') && $this->db->tableExists('procurement_role_permissions')) {
            $prPermissions = [
                'pr.view'           => 'View Purchase Requests and COA PR forms',
                'pr.manage'         => 'Create and edit draft or returned Purchase Requests',
                'pr.submit'         => 'Submit Purchase Requests for Budget Certification (Dept Head)',
                'pr.budget_certify' => 'Certify Allotment Available & OBR/SAI (Budget Officer)',
                'pr.cash_verify'    => 'Verify Cash Availability (Treasurer)',
                'pr.approve'        => 'Approve Cash-Verified Purchase Requests (HoPE)',
                'pr.return'         => 'Return Purchase Requests for revision',
                'pr.export'         => 'Export Purchase Requests to COA PDF and Excel (.xlsx)',
            ];

            $codeToId = [];
            foreach ($prPermissions as $code => $label) {
                $existing = $this->db->table('procurement_permissions')->where('permission_code', $code)->get()->getRowArray();
                if ($existing === null) {
                    $this->db->table('procurement_permissions')->insert([
                        'permission_code'  => $code,
                        'permission_label' => $label,
                    ]);
                    $codeToId[$code] = (int) $this->db->insertID();
                } else {
                    $codeToId[$code] = (int) $existing['id'];
                }
            }

            $now = gmdate('Y-m-d H:i:s');
            if ($this->db->table('user_role')->where('id', 1)->countAllResults() === 1) {
                foreach ($codeToId as $permId) {
                    $this->db->table('procurement_role_permissions')->ignore(true)->insert([
                        'role_id'       => 1,
                        'permission_id' => $permId,
                        'created_at'    => $now,
                    ]);
                }
            }

            $roleGrants = [
                'end_user'        => ['pr.view', 'pr.manage', 'pr.export'],
                'dept_head'       => ['pr.view', 'pr.manage', 'pr.submit', 'pr.export'],
                'budget_officer'  => ['pr.view', 'pr.budget_certify', 'pr.return', 'pr.export'],
                'treasurer'       => ['pr.view', 'pr.cash_verify', 'pr.return', 'pr.export'],
                'bac_secretariat' => ['pr.view', 'pr.export'],
                'hope'            => ['pr.view', 'pr.approve', 'pr.return', 'pr.export'],
            ];

            foreach ($roleGrants as $roleName => $codes) {
                $role = $this->db->table('user_role')->where('role_name', $roleName)->get()->getRowArray();
                if ($role === null) {
                    continue;
                }
                $roleId = (int) $role['id'];
                foreach ($codes as $code) {
                    if (! isset($codeToId[$code])) {
                        continue;
                    }
                    $this->db->table('procurement_role_permissions')->ignore(true)->insert([
                        'role_id'       => $roleId,
                        'permission_id' => $codeToId[$code],
                        'created_at'    => $now,
                    ]);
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
