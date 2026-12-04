<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddPublicMarketSettings extends Migration
{
    public function up()
    {
        $options = $this->db->DBDriver === 'MySQLi'
            ? ['ENGINE' => 'InnoDB', 'CHARACTER SET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']
            : [];

        $this->forge->addField([
            'setting_key' => ['type' => 'VARCHAR', 'constraint' => 80],
            'setting_value' => ['type' => 'TEXT', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('setting_key', true);
        $this->forge->createTable('market_settings', true, $options);

        $now = gmdate('Y-m-d H:i:s');
        $defaults = [
            'market_name' => 'Paete Public Market',
            'market_address' => 'Paete, Laguna',
            'office_name' => 'Office of the Public Market Administrator',
            'market_administrator' => 'Public Market Administrator',
            'signatory_title' => 'Market Administrator',
            'currency_symbol' => '₱',
            'default_monthly_rent' => '0.00',
            'default_lease_term_months' => '12',
            'lease_expiry_notice_days' => '30',
            'document_max_mb' => '10',
            'allow_open_ended_leases' => '1',
            'default_lease_terms' => 'Lessee shall comply with all municipal public market ordinances, sanitation rules, and timely monthly stall rental payments.',
        ];
        foreach ($defaults as $key => $value) {
            if ($this->db->table('market_settings')->where('setting_key', $key)->countAllResults() === 0) {
                $this->db->table('market_settings')->insert([
                    'setting_key' => $key,
                    'setting_value' => $value,
                    'updated_at' => $now,
                ]);
            }
        }

        if ($this->db->tableExists('market_permissions')) {
            $perm = $this->db->table('market_permissions')->where('permission_code', 'settings.manage')->get()->getRowArray();
            if ($perm === null) {
                $this->db->table('market_permissions')->insert([
                    'permission_code' => 'settings.manage',
                    'description' => 'Manage Public Market settings',
                ]);
                $permId = (int) $this->db->insertID();
            } else {
                $permId = (int) $perm['id'];
            }

            if ($this->db->tableExists('user_role') && $this->db->table('user_role')->where('id', 1)->countAllResults() === 1) {
                if ($this->db->table('market_role_permissions')->where(['role_id' => 1, 'permission_id' => $permId])->countAllResults() === 0) {
                    $this->db->table('market_role_permissions')->insert([
                        'role_id' => 1,
                        'permission_id' => $permId,
                        'created_at' => $now,
                    ]);
                }
            }
        }
    }

    public function down()
    {
        if ($this->db->tableExists('market_permissions')) {
            $perm = $this->db->table('market_permissions')->where('permission_code', 'settings.manage')->get()->getRowArray();
            if ($perm !== null) {
                $this->db->table('market_role_permissions')->where('permission_id', $perm['id'])->delete();
                $this->db->table('market_permissions')->where('id', $perm['id'])->delete();
            }
        }
        $this->forge->dropTable('market_settings', true);
    }
}
