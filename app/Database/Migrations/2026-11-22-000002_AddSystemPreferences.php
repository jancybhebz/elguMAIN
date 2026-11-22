<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddSystemPreferences extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true],
            'application_name' => ['type' => 'VARCHAR', 'constraint' => 150],
            'version_number' => ['type' => 'VARCHAR', 'constraint' => 30],
            'logo_path' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'favicon_path' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'footer_text' => ['type' => 'VARCHAR', 'constraint' => 500],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('system_preferences');
        $this->db->table('system_preferences')->insert([
            'id' => 1,
            'application_name' => 'Municipal Government of Paete',
            'version_number' => '1.0.0',
            'footer_text' => 'Municipal Government of Paete',
        ]);

        $settingsCategory = $this->db->table('user_menu_category')->where('menu_category', 'Settings')->get()->getRowArray();
        if ($settingsCategory === null) {
            return;
        }

        $preferencesMenu = $this->db->table('user_menu')->where('url', 'system-preferences')->get()->getRowArray();
        if ($preferencesMenu === null) {
            $this->db->table('user_menu')->insert([
                'menu_category' => $settingsCategory['id'],
                'title' => 'System Preferences',
                'url' => 'system-preferences',
                'icon' => 'sliders',
                'parent' => 0,
            ]);
            $menuID = $this->db->insertID();
        } else {
            $menuID = $preferencesMenu['id'];
        }

        $hasAdminAccess = $this->db->table('user_access')->where(['role_id' => 1, 'menu_id' => $menuID])->countAllResults() > 0;
        if (! $hasAdminAccess) {
            $this->db->table('user_access')->insert(['role_id' => 1, 'menu_id' => $menuID]);
        }
    }

    public function down()
    {
        $menu = $this->db->table('user_menu')->where('url', 'system-preferences')->get()->getRowArray();
        if ($menu !== null) {
            $this->db->table('user_access')->where('menu_id', $menu['id'])->delete();
            $this->db->table('user_menu')->where('id', $menu['id'])->delete();
        }
        $this->forge->dropTable('system_preferences', true);
    }
}
