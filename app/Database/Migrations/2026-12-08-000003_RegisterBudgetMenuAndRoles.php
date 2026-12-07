<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class RegisterBudgetMenuAndRoles extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('user_menu_category') || ! $this->db->tableExists('user_menu') || ! $this->db->tableExists('user_role')) {
            return;
        }

        $category = $this->db->table('user_menu_category')->where('menu_category', 'Finance & Budget')->get()->getRowArray();
        if ($category === null) {
            $this->db->table('user_menu_category')->insert(['menu_category' => 'Finance & Budget']);
            $categoryId = (int) $this->db->insertID();
        } else {
            $categoryId = (int) $category['id'];
        }

        $menu = $this->db->table('user_menu')->where('url', 'budget')->get()->getRowArray();
        if ($menu === null) {
            $this->db->table('user_menu')->insert([
                'menu_category' => $categoryId,
                'title'         => 'Budget Management',
                'url'           => 'budget',
                'icon'          => 'pie-chart',
                'parent'        => 1,
            ]);
            $menuId = (int) $this->db->insertID();
        } else {
            $menuId = (int) $menu['id'];
        }

        $submenus = [
            ['title' => 'Executive Dashboard', 'url' => 'overview'],
            ['title' => 'Budget Preparation', 'url' => 'preparation'],
            ['title' => 'Authorization (SB)', 'url' => 'authorization'],
            ['title' => 'SP Review', 'url' => 'review'],
            ['title' => 'Execution & ARO', 'url' => 'execution'],
            ['title' => 'CAFOA & Obligations', 'url' => 'cafoa'],
            ['title' => 'SAAODB & Accountability', 'url' => 'accountability'],
            ['title' => 'LBP Forms 1-7', 'url' => 'lbp-forms'],
            ['title' => 'Budget Settings', 'url' => 'settings'],
        ];

        $submenuIds = [];
        if ($this->db->tableExists('user_submenu')) {
            foreach ($submenus as $sub) {
                $existing = $this->db->table('user_submenu')
                    ->where('url', $sub['url'])
                    ->get()
                    ->getRowArray();
                if ($existing === null) {
                    $this->db->table('user_submenu')->insert([
                        'menu'  => $menuId,
                        'title' => $sub['title'],
                        'url'   => $sub['url'],
                    ]);
                    $submenuIds[] = (int) $this->db->insertID();
                } else {
                    $submenuIds[] = (int) $existing['id'];
                }
            }
        }

        $budgetRoles = [
            'Municipal Mayor',
            'Budget Officer',
            'Municipal Treasurer',
            'Municipal Accountant',
            'MPDC',
            'Department Head',
            'SB Member',
        ];

        $roleIds = [1];
        foreach ($budgetRoles as $roleName) {
            $role = $this->db->table('user_role')->where('role_name', $roleName)->get()->getRowArray();
            if ($role === null) {
                $this->db->table('user_role')->insert(['role_name' => $roleName]);
                $roleIds[] = (int) $this->db->insertID();
            } else {
                $roleIds[] = (int) $role['id'];
            }
        }

        if ($this->db->tableExists('user_access')) {
            foreach (array_unique($roleIds) as $roleId) {
                if ($this->db->table('user_access')->where(['role_id' => $roleId, 'menu_category_id' => $categoryId])->countAllResults() === 0) {
                    $this->db->table('user_access')->insert(['role_id' => $roleId, 'menu_category_id' => $categoryId]);
                }
                if ($this->db->table('user_access')->where(['role_id' => $roleId, 'menu_id' => $menuId])->countAllResults() === 0) {
                    $this->db->table('user_access')->insert(['role_id' => $roleId, 'menu_id' => $menuId]);
                }
                foreach ($submenuIds as $submenuId) {
                    if ($this->db->table('user_access')->where(['role_id' => $roleId, 'submenu_id' => $submenuId])->countAllResults() === 0) {
                        $this->db->table('user_access')->insert(['role_id' => $roleId, 'submenu_id' => $submenuId]);
                    }
                }
            }
        }
    }

    public function down()
    {
        if (! $this->db->tableExists('user_menu')) {
            return;
        }
        $menu = $this->db->table('user_menu')->where('url', 'budget')->get()->getRowArray();
        if ($menu !== null) {
            $menuId = (int) $menu['id'];
            if ($this->db->tableExists('user_access')) {
                $this->db->table('user_access')->where('menu_id', $menuId)->delete();
            }
            if ($this->db->tableExists('user_submenu')) {
                $this->db->table('user_submenu')->where('menu', $menuId)->delete();
            }
            $this->db->table('user_menu')->where('id', $menuId)->delete();
        }
    }
}
