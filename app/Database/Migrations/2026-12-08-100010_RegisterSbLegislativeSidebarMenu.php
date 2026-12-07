<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class RegisterSbLegislativeSidebarMenu extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('user_menu_category')
            || ! $this->db->tableExists('user_menu')
            || ! $this->db->tableExists('user_submenu')
            || ! $this->db->tableExists('user_access')) {
            return;
        }

        // 1. Ensure Sangguniang Bayan category exists
        $category = $this->db->table('user_menu_category')
            ->where('menu_category', 'Sangguniang Bayan')
            ->get()
            ->getRowArray();

        if ($category === null) {
            $this->db->table('user_menu_category')->insert([
                'menu_category' => 'Sangguniang Bayan',
            ]);
            $categoryId = (int) $this->db->insertID();
        } else {
            $categoryId = (int) $category['id'];
        }

        // 2. Register parent menu for /sb-legislative
        $menu = $this->db->table('user_menu')
            ->where('url', 'sb-legislative')
            ->get()
            ->getRowArray();

        if ($menu === null) {
            $this->db->table('user_menu')->insert([
                'menu_category' => $categoryId,
                'title'         => 'SB Legislative (RA 7160)',
                'url'           => 'sb-legislative',
                'icon'          => 'book-open',
                'parent'        => 1,
            ]);
            $menuId = (int) $this->db->insertID();
        } else {
            $menuId = (int) $menu['id'];
            $this->db->table('user_menu')->where('id', $menuId)->update([
                'menu_category' => $categoryId,
                'title'         => 'SB Legislative (RA 7160)',
                'icon'          => 'book-open',
                'parent'        => 1,
            ]);
        }

        // 3. Register submenus under /sb-legislative/* (user_submenu.title and url are globally unique)
        $submenus = [
            ['title' => 'SB Dashboard', 'url' => 'sb-dashboard'],
            ['title' => 'SB Measures', 'url' => 'sb-measures'],
            ['title' => 'SB Committees', 'url' => 'sb-committees'],
            ['title' => 'SB Sessions & Plenary', 'url' => 'sb-sessions'],
            ['title' => 'SB Transmittals & SLA', 'url' => 'sb-transmittals'],
        ];

        $submenuIds = [];
        foreach ($submenus as $sub) {
            $existingSub = $this->db->table('user_submenu')
                ->where('menu', $menuId)
                ->where('url', $sub['url'])
                ->get()
                ->getRowArray();

            if ($existingSub === null) {
                $this->db->table('user_submenu')->insert([
                    'menu'  => $menuId,
                    'title' => $sub['title'],
                    'url'   => $sub['url'],
                ]);
                $submenuIds[] = (int) $this->db->insertID();
            } else {
                $submenuIds[] = (int) $existingSub['id'];
            }
        }

        // 4. Grant user_access to Administrator and the 6 RA 7160 legislative roles
        if (! $this->db->tableExists('user_role')) {
            return;
        }

        $targetRoleNames = [
            'ADMINISTRATOR',
            'ADMIN',
            'SB_SECRETARY',
            'VICE_MAYOR',
            'COUNCILOR',
            'COMMITTEE_STAFF',
            'MAYOR',
            'SP_LIAISON',
        ];

        $roles   = $this->db->table('user_role')->select('id, role_name')->get()->getResultArray();
        $roleIds = [];
        foreach ($roles as $r) {
            $name = strtoupper(trim((string) ($r['role_name'] ?? '')));
            if (in_array($name, $targetRoleNames, true)) {
                $roleIds[] = (int) $r['id'];
            }
        }

        foreach (array_unique($roleIds) as $roleId) {
            if ($this->db->table('user_access')->where(['role_id' => $roleId, 'menu_category_id' => $categoryId])->countAllResults() === 0) {
                $this->db->table('user_access')->insert([
                    'role_id'          => $roleId,
                    'menu_category_id' => $categoryId,
                ]);
            }
            if ($this->db->table('user_access')->where(['role_id' => $roleId, 'menu_id' => $menuId])->countAllResults() === 0) {
                $this->db->table('user_access')->insert([
                    'role_id' => $roleId,
                    'menu_id' => $menuId,
                ]);
            }
            foreach ($submenuIds as $submenuId) {
                if ($this->db->table('user_access')->where(['role_id' => $roleId, 'submenu_id' => $submenuId])->countAllResults() === 0) {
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
        if (! $this->db->tableExists('user_menu')) {
            return;
        }

        $menu = $this->db->table('user_menu')->where('url', 'sb-legislative')->get()->getRowArray();
        if ($menu !== null) {
            $menuId = (int) $menu['id'];
            if ($this->db->tableExists('user_submenu')) {
                $subs = $this->db->table('user_submenu')->where('menu', $menuId)->get()->getResultArray();
                foreach ($subs as $sub) {
                    if ($this->db->tableExists('user_access')) {
                        $this->db->table('user_access')->where('submenu_id', (int) $sub['id'])->delete();
                    }
                }
                $this->db->table('user_submenu')->where('menu', $menuId)->delete();
            }
            if ($this->db->tableExists('user_access')) {
                $this->db->table('user_access')->where('menu_id', $menuId)->delete();
            }
            $this->db->table('user_menu')->where('id', $menuId)->delete();
        }
    }
}
