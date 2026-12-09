<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddBudgetInfoSubmenu extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('user_menu') || ! $this->db->tableExists('user_submenu')) {
            return;
        }

        $menu = $this->db->table('user_menu')->where('url', 'budget')->get()->getRowArray();
        if ($menu === null) {
            return;
        }

        $menuId = (int) $menu['id'];
        $existing = $this->db->table('user_submenu')
            ->where('menu', $menuId)
            ->where('url', 'info')
            ->get()
            ->getRowArray();

        if ($existing === null) {
            $this->db->table('user_submenu')->insert([
                'menu'  => $menuId,
                'title' => 'General Information',
                'url'   => 'info',
            ]);
            $submenuId = (int) $this->db->insertID();
        } else {
            $submenuId = (int) $existing['id'];
        }

        if ($this->db->tableExists('user_access')) {
            $roleRows = $this->db->table('user_access')
                ->select('role_id')
                ->where('menu_id', $menuId)
                ->distinct()
                ->get()
                ->getResultArray();

            foreach ($roleRows as $row) {
                $roleId = (int) ($row['role_id'] ?? 0);
                if ($roleId <= 0) {
                    continue;
                }
                $exists = $this->db->table('user_access')
                    ->where(['role_id' => $roleId, 'submenu_id' => $submenuId])
                    ->countAllResults();
                if ($exists === 0) {
                    $this->db->table('user_access')->insert([
                        'role_id'    => $roleId,
                        'submenu_id' => $submenuId,
                    ]);
                }
            }
        }
    }

    public function down()
    {
        if (! $this->db->tableExists('user_menu') || ! $this->db->tableExists('user_submenu')) {
            return;
        }

        $menu = $this->db->table('user_menu')->where('url', 'budget')->get()->getRowArray();
        if ($menu === null) {
            return;
        }

        $submenu = $this->db->table('user_submenu')
            ->where('menu', (int) $menu['id'])
            ->where('url', 'info')
            ->get()
            ->getRowArray();

        if ($submenu !== null) {
            $submenuId = (int) $submenu['id'];
            if ($this->db->tableExists('user_access')) {
                $this->db->table('user_access')->where('submenu_id', $submenuId)->delete();
            }
            $this->db->table('user_submenu')->where('id', $submenuId)->delete();
        }
    }
}
