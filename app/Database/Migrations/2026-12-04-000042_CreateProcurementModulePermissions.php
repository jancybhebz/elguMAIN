<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateProcurementModulePermissions extends Migration
{
    public function up()
    {
        $options = $this->db->DBDriver === 'MySQLi'
            ? ['ENGINE' => 'InnoDB', 'CHARACTER SET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']
            : [];

        $this->forge->addField([
            'id'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'permission_code'  => ['type' => 'VARCHAR', 'constraint' => 100],
            'permission_label' => ['type' => 'VARCHAR', 'constraint' => 255],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('permission_code', 'uq_procurement_permissions_code');
        $this->forge->createTable('procurement_permissions', true, $options);

        $this->forge->addField([
            'role_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'permission_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey(['role_id', 'permission_id'], true);
        $this->forge->addForeignKey('role_id', 'user_role', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('permission_id', 'procurement_permissions', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('procurement_role_permissions', true, $options);

        $permissions = [
            'ppmp.view'          => 'View PPMP list, details, and Market Scoping attachments',
            'ppmp.manage'        => 'Create, edit, import Excel items, and attach Market Scoping',
            'ppmp.submit'        => 'Submit draft PPMPs for Budget Officer verification',
            'ppmp.budget_verify' => 'Verify source of funds and budget ceiling (Budget Officer)',
            'ppmp.approve'       => 'Approve budget-verified PPMPs (HoPE)',
            'ppmp.return'        => 'Return submitted or verified PPMPs to draft',
            'ppmp.revise'        => 'Clone approved PPMPs into revised versions (v2, v3)',
            'ppmp.export'        => 'Export PPMPs to Excel (.xlsx) and NGPA PDF',
            'app.view'           => 'View Annual Procurement Plan (APP) Consolidation',
            'app.manage'         => 'Consolidate approved Final PPMPs into the LGU APP',
            'preferences.manage' => 'Configure PPMP & APP Preferences and Excel templates',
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
            'end_user'        => ['ppmp.view', 'ppmp.manage', 'ppmp.submit', 'ppmp.revise', 'ppmp.export'],
            'dept_head'       => ['ppmp.view', 'ppmp.manage', 'ppmp.submit', 'ppmp.revise', 'ppmp.export'],
            'budget_officer'  => ['ppmp.view', 'ppmp.budget_verify', 'ppmp.return', 'ppmp.export', 'app.view', 'preferences.manage'],
            'bac_secretariat' => ['ppmp.view', 'ppmp.return', 'ppmp.revise', 'ppmp.export', 'app.view', 'app.manage', 'preferences.manage'],
            'hope'            => ['ppmp.view', 'ppmp.approve', 'ppmp.return', 'ppmp.export', 'app.view', 'app.manage', 'preferences.manage'],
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

    public function down()
    {
        $this->forge->dropTable('procurement_role_permissions', true);
        $this->forge->dropTable('procurement_permissions', true);
    }
}
