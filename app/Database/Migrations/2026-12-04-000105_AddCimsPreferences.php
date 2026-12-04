<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddCimsPreferences extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'setting_key'   => ['type' => 'VARCHAR', 'constraint' => 100],
            'setting_value' => ['type' => 'TEXT', 'null' => true],
            'updated_by'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('setting_key', 'uq_cims_settings_key');
        $this->forge->createTable('cims_settings', true, $this->tableOptions());

        $defaults = [
            'id_card_authority'           => 'Municipal Government of Paete',
            'id_card_notice'              => 'This is not a PhilSys National ID. Validate through authorized municipal channels.',
            'qr_default_valid_days'       => '365',
            'max_document_upload_mb'      => '10',
            'audit_log_limit'             => '250',
            'portal_self_service_enabled' => '1',
        ];

        $now = gmdate('Y-m-d H:i:s');
        foreach ($defaults as $key => $value) {
            if ($this->db->table('cims_settings')->where('setting_key', $key)->countAllResults() === 0) {
                $this->db->table('cims_settings')->insert([
                    'setting_key'   => $key,
                    'setting_value' => $value,
                    'updated_at'    => $now,
                ]);
            }
        }

        if ($this->db->tableExists('user_menu') && $this->db->tableExists('user_submenu')) {
            $menu = $this->db->table('user_menu')->where('url', 'cims')->get()->getRowArray();
            if ($menu !== null) {
                $menuId = (int) $menu['id'];

                $prefSub = $this->db->table('user_submenu')->where(['menu' => $menuId, 'url' => 'cims-preferences'])->get()->getRowArray();
                if ($prefSub === null) {
                    $this->db->table('user_submenu')->insert([
                        'menu'  => $menuId,
                        'title' => 'Preferences',
                        'url'   => 'cims-preferences',
                    ]);
                    $prefSubId = (int) $this->db->insertID();
                } else {
                    $prefSubId = (int) $prefSub['id'];
                }

                if (
                    $this->db->tableExists('user_role')
                    && $this->db->tableExists('user_access')
                    && $this->db->table('user_role')->where('id', 1)->countAllResults() > 0
                    && $this->db->table('user_access')->where(['role_id' => 1, 'submenu_id' => $prefSubId])->countAllResults() === 0
                ) {
                    $this->db->table('user_access')->insert([
                        'role_id'          => 1,
                        'menu_category_id' => null,
                        'menu_id'          => null,
                        'submenu_id'       => $prefSubId,
                    ]);
                }

                $retired = ['classifications', 'permissions', 'audit'];
                $rows = $this->db->table('user_submenu')
                    ->select('id')
                    ->where('menu', $menuId)
                    ->whereIn('url', $retired)
                    ->get()
                    ->getResultArray();
                $ids = array_map('intval', array_column($rows, 'id'));
                if ($ids !== []) {
                    if ($this->db->tableExists('user_access')) {
                        $this->db->table('user_access')->whereIn('submenu_id', $ids)->delete();
                    }
                    $this->db->table('user_submenu')->whereIn('id', $ids)->delete();
                }
            }
        }
    }

    public function down()
    {
        $this->forge->dropTable('cims_settings', true);

        if ($this->db->tableExists('user_menu') && $this->db->tableExists('user_submenu')) {
            $menu = $this->db->table('user_menu')->where('url', 'cims')->get()->getRowArray();
            if ($menu !== null) {
                $menuId = (int) $menu['id'];
                $prefSub = $this->db->table('user_submenu')->where(['menu' => $menuId, 'url' => 'cims-preferences'])->get()->getRowArray();
                if ($prefSub !== null) {
                    if ($this->db->tableExists('user_access')) {
                        $this->db->table('user_access')->where('submenu_id', (int) $prefSub['id'])->delete();
                    }
                    $this->db->table('user_submenu')->where('id', (int) $prefSub['id'])->delete();
                }

                $restore = [
                    'classifications' => 'Classifications',
                    'permissions'     => 'Role Permissions',
                    'audit'           => 'Audit Log',
                ];
                $hasAdmin = $this->db->tableExists('user_role')
                    && $this->db->tableExists('user_access')
                    && $this->db->table('user_role')->where('id', 1)->countAllResults() > 0;

                foreach ($restore as $url => $title) {
                    $sub = $this->db->table('user_submenu')->where(['menu' => $menuId, 'url' => $url])->get()->getRowArray();
                    if ($sub === null) {
                        $this->db->table('user_submenu')->insert(['menu' => $menuId, 'title' => $title, 'url' => $url]);
                        $subId = (int) $this->db->insertID();
                    } else {
                        $subId = (int) $sub['id'];
                    }
                    if ($hasAdmin && $this->db->table('user_access')->where(['role_id' => 1, 'submenu_id' => $subId])->countAllResults() === 0) {
                        $this->db->table('user_access')->insert([
                            'role_id'          => 1,
                            'menu_category_id' => null,
                            'menu_id'          => null,
                            'submenu_id'       => $subId,
                        ]);
                    }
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
