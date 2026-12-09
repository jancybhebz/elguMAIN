<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class MergeImsIntoMiso extends Migration
{
    public function up()
    {
        // Remove standalone IMS sidebar menu entry since IMS is merged into MISO Helpdesk
        $menu = $this->db->table('user_menu')->where('url', 'ims')->get()->getRowArray();
        if ($menu !== null) {
            $this->db->table('user_access')->where('menu_id', (int) $menu['id'])->delete();
            $this->db->table('user_menu')->where('id', (int) $menu['id'])->delete();
        }
    }

    public function down()
    {
        $category = $this->db->table('user_menu_category')->where('menu_category', 'Information Management')->get()->getRowArray();
        if ($category === null) {
            return;
        }
        $existing = $this->db->table('user_menu')->where('url', 'ims')->get()->getRowArray();
        if ($existing === null) {
            $this->db->table('user_menu')->insert([
                'menu_category' => (int) $category['id'],
                'title' => 'IMS',
                'url' => 'ims',
                'icon' => 'monitor',
                'parent' => 0,
            ]);
            $menuId = (int) $this->db->insertID();
            if ($this->db->table('user_role')->where('id', 1)->countAllResults() === 1) {
                $this->db->table('user_access')->ignore(true)->insert([
                    'role_id' => 1,
                    'menu_id' => $menuId,
                ]);
            }
        }
    }
}
