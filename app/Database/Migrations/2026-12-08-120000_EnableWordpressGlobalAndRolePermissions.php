<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class EnableWordpressGlobalAndRolePermissions extends Migration
{
    public function up(): void
    {
        $tableAttributes = [
            'ENGINE'          => 'InnoDB',
            'DEFAULT CHARSET' => 'utf8mb4',
            'COLLATE'         => 'utf8mb4_unicode_ci',
        ];

        // 1. wp_permissions
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'permission_code' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => false,
            ],
            'permission_label' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => false,
            ],
            'description' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('permission_code', 'uq_wp_permissions_code');
        $this->forge->createTable('wp_permissions', true, $tableAttributes);

        // 2. wp_role_permissions
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'role_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => false,
            ],
            'permission_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => false,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['role_id', 'permission_id'], 'uq_wp_role_perm');
        $this->forge->addForeignKey('permission_id', 'wp_permissions', 'id', 'CASCADE', 'CASCADE', 'fk_wp_role_perm_id');
        $this->forge->createTable('wp_role_permissions', true, $tableAttributes);

        $now = gmdate('Y-m-d H:i:s');

        // 3. Seed canonical WordPress permissions
        $permissions = [
            [
                'permission_code'  => 'syspref.wordpress.view',
                'permission_label' => 'View WordPress Integration & Logs',
                'description'      => 'View WordPress Portal Integration settings, diagnostics, and sync audit logs.',
            ],
            [
                'permission_code'  => 'syspref.wordpress.manage_connection',
                'permission_label' => 'Manage WordPress Connection & Policy',
                'description'      => 'Edit WordPress credentials, rotate HMAC secrets, toggle global sync, and set queue policy.',
            ],
            [
                'permission_code'  => 'syspref.wordpress.manage_mappings',
                'permission_label' => 'Manage WordPress Module Mappings',
                'description'      => 'Configure CPT slugs, taxonomy maps, and attachment guardrails per LGU module.',
            ],
            [
                'permission_code'  => 'syspref.wordpress.trigger_sync',
                'permission_label' => 'Trigger WordPress Re-Sync',
                'description'      => 'Execute single or bulk manual WordPress sync jobs.',
            ],
        ];

        foreach ($permissions as $perm) {
            $existing = $this->db->table('wp_permissions')
                ->where('permission_code', $perm['permission_code'])
                ->get()
                ->getRowArray();

            if ($existing === null) {
                $perm['created_at'] = $now;
                $this->db->table('wp_permissions')->insert($perm);
            }
        }

        // 4. Grant all WordPress permissions to System Administrator (role_id = 1)
        if ($this->db->tableExists('user_role') && $this->db->table('user_role')->where('id', 1)->countAllResults() === 1) {
            $allPerms = $this->db->table('wp_permissions')->get()->getResultArray();
            foreach ($allPerms as $perm) {
                $exists = $this->db->table('wp_role_permissions')
                    ->where('role_id', 1)
                    ->where('permission_id', (int) $perm['id'])
                    ->countAllResults();

                if ($exists === 0) {
                    $this->db->table('wp_role_permissions')->insert([
                        'role_id'       => 1,
                        'permission_id' => (int) $perm['id'],
                        'created_at'    => $now,
                    ]);
                }
            }
        }

        // 5. Enable WordPress integration globally
        if ($this->db->tableExists('wp_integration_settings')) {
            $existingSetting = $this->db->table('wp_integration_settings')
                ->where('setting_group', 'global')
                ->where('setting_key', 'global_sync_enabled')
                ->get()
                ->getRowArray();

            if ($existingSetting !== null) {
                $this->db->table('wp_integration_settings')
                    ->where('id', (int) $existingSetting['id'])
                    ->update([
                        'setting_value' => '1',
                        'updated_at'    => $now,
                    ]);
            } else {
                $this->db->table('wp_integration_settings')->insert([
                    'setting_group' => 'global',
                    'setting_key'   => 'global_sync_enabled',
                    'setting_value' => '1',
                    'value_type'    => 'boolean',
                    'is_encrypted'  => 0,
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        $this->forge->dropTable('wp_role_permissions', true);
        $this->forge->dropTable('wp_permissions', true);
    }
}
