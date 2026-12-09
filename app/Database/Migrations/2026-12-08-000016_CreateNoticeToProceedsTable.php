<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateNoticeToProceedsTable extends Migration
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
            'ntp_no' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
            ],
            'ntp_date' => [
                'type' => 'DATE',
            ],
            'po_id' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
            ],
            'supplier_id' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
            ],
            'contract_duration_days' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'default'    => 15,
            ],
            'issued_by_hope_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
            ],
            'conformed_by_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
            ],
            'supplier_receipt_date' => [
                'type' => 'DATE',
                'null' => true,
            ],
            'expected_completion_date' => [
                'type' => 'DATE',
                'null' => true,
            ],
            'ntp_file' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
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
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('ntp_no', 'uq_notice_to_proceeds_ntp_no');
        $this->forge->addUniqueKey('po_id', 'uq_notice_to_proceeds_po_id');
        $this->forge->addKey('supplier_id', false, false, 'idx_ntp_supplier_id');
        $this->forge->addForeignKey('po_id', 'purchase_orders', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('supplier_id', 'suppliers', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('notice_to_proceeds', true, $this->tableOptions());

        $this->registerSubmenusAndPermissions();
    }

    public function down()
    {
        $this->forge->dropTable('notice_to_proceeds', true);

        if ($this->db->tableExists('user_menu') && $this->db->tableExists('user_submenu')) {
            $menu = $this->db->table('user_menu')->where('url', 'procurement')->get()->getRowArray();
            if ($menu !== null) {
                $subs = $this->db->table('user_submenu')
                    ->where('menu', $menu['id'])
                    ->whereIn('url', ['suppliers', 'awards', 'po', 'ntp'])
                    ->get()
                    ->getResultArray();
                foreach ($subs as $sub) {
                    $this->db->table('user_access')->where('submenu_id', $sub['id'])->delete();
                    $this->db->table('user_submenu')->where('id', $sub['id'])->delete();
                }
            }
        }

        if ($this->db->tableExists('procurement_permissions') && $this->db->tableExists('procurement_role_permissions')) {
            $codes = [
                'suppliers.view', 'suppliers.manage',
                'noa.view', 'noa.manage', 'noa.conform', 'noa.export',
                'po.view', 'po.manage', 'po.funds_certify', 'po.approve', 'po.export',
                'ntp.view', 'ntp.manage', 'ntp.export',
            ];
            $perms = $this->db->table('procurement_permissions')->whereIn('permission_code', $codes)->get()->getResultArray();
            foreach ($perms as $perm) {
                $this->db->table('procurement_role_permissions')->where('permission_id', $perm['id'])->delete();
                $this->db->table('procurement_permissions')->where('id', $perm['id'])->delete();
            }
        }
    }

    private function registerSubmenusAndPermissions(): void
    {
        $rolesToGrant = ['end_user', 'dept_head', 'budget_officer', 'treasurer', 'bac_secretariat', 'hope', 'accountant', 'gso'];
        $roleIds = [];

        if ($this->db->tableExists('user_role')) {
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
        }

        if ($this->db->tableExists('user_menu') && $this->db->tableExists('user_submenu')) {
            $menu = $this->db->table('user_menu')->where('url', 'procurement')->get()->getRowArray();
            if ($menu !== null) {
                $menuId = (int) $menu['id'];
                $categoryId = (int) ($menu['menu_category_id'] ?? 0);

                $submenus = [
                    'suppliers' => 'Suppliers Registry',
                    'awards'    => 'Notice of Award (NOA)',
                    'po'        => 'Purchase Orders (PO)',
                    'ntp'       => 'Notice to Proceed (NTP)',
                ];

                foreach ($submenus as $url => $title) {
                    $sub = $this->db->table('user_submenu')->where(['menu' => $menuId, 'url' => $url])->get()->getRowArray();
                    if ($sub === null) {
                        $this->db->table('user_submenu')->insert([
                            'menu'  => $menuId,
                            'title' => $title,
                            'url'   => $url,
                        ]);
                        $subId = (int) $this->db->insertID();
                    } else {
                        $subId = (int) $sub['id'];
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
        }

        if ($this->db->tableExists('procurement_permissions') && $this->db->tableExists('procurement_role_permissions')) {
            $permissions = [
                'suppliers.view'   => 'View Suppliers Registry and PhilGEPS records',
                'suppliers.manage' => 'Create, edit, and blacklist Suppliers',
                'noa.view'         => 'View Notice of Award (NOA) records',
                'noa.manage'       => 'Issue, edit, and cancel Notice of Award (NOA)',
                'noa.conform'      => 'Log supplier conforme on Notice of Award (NOA)',
                'noa.export'       => 'Export Notice of Award (NOA) to PDF',
                'po.view'          => 'View COA Purchase Orders (PO)',
                'po.manage'        => 'Create, edit, conform, and cancel Purchase Orders',
                'po.funds_certify' => 'Certify funds availability on Purchase Orders (Accountant)',
                'po.approve'       => 'Approve Purchase Orders (HoPE)',
                'po.export'        => 'Export COA Purchase Order (PO) to PDF',
                'ntp.view'         => 'View Notice to Proceed (NTP) records',
                'ntp.manage'       => 'Issue Notice to Proceed (NTP) and log supplier receipt',
                'ntp.export'       => 'Export Notice to Proceed (NTP) to PDF',
            ];

            $codeToId = [];
            foreach ($permissions as $code => $label) {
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
                'end_user'        => ['suppliers.view', 'noa.view', 'po.view', 'ntp.view'],
                'dept_head'       => ['suppliers.view', 'noa.view', 'po.view', 'ntp.view'],
                'budget_officer'  => ['suppliers.view', 'noa.view', 'noa.export', 'po.view', 'po.export', 'ntp.view', 'ntp.export'],
                'treasurer'       => ['suppliers.view', 'noa.view', 'po.view', 'ntp.view'],
                'bac_secretariat' => ['suppliers.view', 'suppliers.manage', 'noa.view', 'noa.manage', 'noa.conform', 'noa.export', 'po.view', 'po.manage', 'po.export', 'ntp.view', 'ntp.manage', 'ntp.export'],
                'hope'            => ['suppliers.view', 'noa.view', 'noa.manage', 'noa.export', 'po.view', 'po.approve', 'po.export', 'ntp.view', 'ntp.manage', 'ntp.export'],
                'accountant'      => ['suppliers.view', 'noa.view', 'po.view', 'po.funds_certify', 'po.export', 'ntp.view'],
                'gso'             => ['suppliers.view', 'suppliers.manage', 'noa.view', 'noa.export', 'po.view', 'po.manage', 'po.export', 'ntp.view', 'ntp.manage', 'ntp.export'],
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
