<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddProcurementPreferencesAndMarketScoping extends Migration
{
    public function up()
    {
        // 1. Create procurement_settings table
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'setting_key'   => ['type' => 'VARCHAR', 'constraint' => 100],
            'setting_value' => ['type' => 'TEXT', 'null' => true],
            'updated_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('setting_key', 'uq_procurement_settings_key');
        $this->forge->createTable('procurement_settings', true, $this->tableOptions());

        // Seed default preferences
        $defaults = [
            'ppmp_no_prefix'              => 'PPMP',
            'ppmp_seq_digits'             => '3',
            'require_market_scoping_file' => '0',
            'max_upload_mb'               => '10',
            'lgu_header_name'             => '',
            'default_budget_officer_name' => '',
            'default_hope_name'           => '',
            'default_hope_title'          => 'Local Chief Executive (HoPE)',
            'bac_chairperson_name'        => '',
            'pdf_paper_size'              => 'legal',
            'pdf_orientation'             => 'landscape',
            'procurement_modes'           => json_encode([
                'Competitive Bidding',
                'Limited Source Bidding',
                'Competitive Dialogue',
                'Unsolicited Offer with Bid Matching',
                'Direct Contracting',
                'Direct Acquisition',
                'Repeat Order',
                'Small Value Procurement',
                'Negotiated Procurement - Two Failed Biddings',
                'Negotiated Procurement - Emergency Cases',
                'Negotiated Procurement - Agency-to-Agency',
                'Direct Sales',
                'Direct Procurement for STI',
            ]),
            'fund_sources'                => json_encode([
                'General Fund',
                '20% Development Fund',
                'Special Education Fund (SEF)',
                'LDRRMF (5% Calamity Fund)',
                'Trust Fund',
                'Special Account - Economic Enterprise',
            ]),
            'supporting_doc_types'        => json_encode([
                'Market Scoping Checklist',
                'Price Canvass / Market Survey',
                'Terms of Reference (TOR)',
                'Program of Works (POW)',
                'Technical Specifications',
                'Approved Budget for the Contract (ABC)',
            ]),
        ];

        $now = date('Y-m-d H:i:s');
        foreach ($defaults as $key => $val) {
            if ($this->db->table('procurement_settings')->where('setting_key', $key)->countAllResults() === 0) {
                $this->db->table('procurement_settings')->insert([
                    'setting_key'   => $key,
                    'setting_value' => $val,
                    'updated_at'    => $now,
                ]);
            }
        }

        // 2. Create ppmp_market_scopings table
        $this->forge->addField([
            'id'                     => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'ppmp_id'                => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'scoping_code'           => ['type' => 'VARCHAR', 'constraint' => 60],
            'scoping_title'          => ['type' => 'VARCHAR', 'constraint' => 255],
            'scoping_date'           => ['type' => 'DATE'],
            'doc_type'               => ['type' => 'VARCHAR', 'constraint' => 100, 'default' => 'Market Scoping Checklist'],
            'estimated_market_price' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'null' => true],
            'suppliers_consulted'    => ['type' => 'TEXT', 'null' => true],
            'attachment_file'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'notes'                  => ['type' => 'TEXT', 'null' => true],
            'created_by'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at'             => ['type' => 'DATETIME', 'null' => true],
            'updated_at'             => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('scoping_code', 'uq_ppmp_market_scopings_code');
        $this->forge->addKey('ppmp_id', false, false, 'idx_market_scopings_ppmp');
        $this->forge->addForeignKey('ppmp_id', 'ppmps', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('created_by', 'users', 'id', 'CASCADE', 'SET NULL');
        $this->forge->createTable('ppmp_market_scopings', true, $this->tableOptions());

        // 3. Add market_scoping_id to ppmp_items
        if ($this->db->tableExists('ppmp_items') && ! $this->db->fieldExists('market_scoping_id', 'ppmp_items')) {
            $this->forge->addColumn('ppmp_items', [
                'market_scoping_id' => [
                    'type'       => 'BIGINT',
                    'constraint' => 20,
                    'unsigned'   => true,
                    'null'       => true,
                    'after'      => 'estimated_budget',
                ],
            ]);
            $this->forge->addKey('market_scoping_id', false, false, 'idx_ppmp_items_scoping');
            $this->forge->addForeignKey('market_scoping_id', 'ppmp_market_scopings', 'id', 'CASCADE', 'SET NULL');
            $this->forge->processIndexes('ppmp_items');
        }

        // 4. Register PPMP & APP Preferences submenu
        $menu = $this->db->table('user_menu')->where('url', 'procurement')->get()->getRowArray();
        if ($menu !== null) {
            $menuId = (int) $menu['id'];
            $sub = $this->db->table('user_submenu')->where(['menu' => $menuId, 'url' => 'preferences'])->get()->getRowArray();
            if ($sub === null) {
                $this->db->table('user_submenu')->insert([
                    'menu'  => $menuId,
                    'title' => 'PPMP & APP Preferences',
                    'url'   => 'preferences',
                ]);
                $subId = (int) $this->db->insertID();
            } else {
                $subId = (int) $sub['id'];
            }

            $roleNames = ['budget_officer', 'bac_secretariat', 'hope'];
            $roleIds = [];
            if ($this->db->table('user_role')->where('id', 1)->countAllResults() === 1) {
                $roleIds[] = 1;
            }
            foreach ($roleNames as $rn) {
                $r = $this->db->table('user_role')->where('role_name', $rn)->get()->getRowArray();
                if ($r !== null) {
                    $roleIds[] = (int) $r['id'];
                }
            }

            foreach (array_unique($roleIds) as $rid) {
                if ($this->db->table('user_access')->where(['role_id' => $rid, 'submenu_id' => $subId])->countAllResults() === 0) {
                    $this->db->table('user_access')->insert(['role_id' => $rid, 'submenu_id' => $subId]);
                }
            }
        }
    }

    public function down()
    {
        if ($this->db->tableExists('ppmp_items') && $this->db->fieldExists('market_scoping_id', 'ppmp_items')) {
            $this->forge->dropForeignKey('ppmp_items', 'ppmp_items_market_scoping_id_foreign');
            $this->forge->dropKey('ppmp_items', 'idx_ppmp_items_scoping', false);
            $this->forge->dropColumn('ppmp_items', 'market_scoping_id');
        }

        $this->forge->dropTable('ppmp_market_scopings', true);
        $this->forge->dropTable('procurement_settings', true);

        $menu = $this->db->table('user_menu')->where('url', 'procurement')->get()->getRowArray();
        if ($menu !== null) {
            $sub = $this->db->table('user_submenu')->where(['menu' => $menu['id'], 'url' => 'preferences'])->get()->getRowArray();
            if ($sub !== null) {
                $this->db->table('user_access')->where('submenu_id', $sub['id'])->delete();
                $this->db->table('user_submenu')->where('id', $sub['id'])->delete();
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
