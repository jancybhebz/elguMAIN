<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class CimsReferenceSeeder extends Seeder
{
    private array $permissions = [
        'cims.dashboard.view' => 'View CIMS dashboard',
        'cims.citizens.view' => 'View citizen records',
        'cims.citizens.create' => 'Register citizen records',
        'cims.citizens.update' => 'Update citizen records',
        'cims.citizens.archive' => 'Archive citizen records',
        'cims.households.view' => 'View household records',
        'cims.households.manage' => 'Create and manage household records',
        'cims.households.transfer' => 'Transfer members and change household heads',
        'cims.classifications.view' => 'View classification assignments',
        'cims.classifications.manage' => 'Assign citizen classifications',
        'cims.permissions.manage' => 'Manage CIMS role permissions',
        'cims.audit.view' => 'View CIMS audit history',
    ];

    public function run()
    {
        $this->db->transBegin();
        try {
            $groups = [
                'residency' => ['name' => 'Residency', 'values' => ['permanent' => 'Permanent', 'temporary' => 'Temporary', 'non_resident' => 'Non-resident']],
                'civil_status' => ['name' => 'Civil Status', 'values' => ['single' => 'Single', 'married' => 'Married', 'widowed' => 'Widowed', 'separated' => 'Separated']],
                'employment' => ['name' => 'Employment', 'values' => ['employed' => 'Employed', 'self_employed' => 'Self-employed', 'unemployed' => 'Unemployed', 'student' => 'Student', 'retired' => 'Retired']],
                'education' => ['name' => 'Educational Attainment', 'values' => ['elementary' => 'Elementary', 'secondary' => 'Secondary', 'vocational' => 'Vocational', 'tertiary' => 'Tertiary', 'postgraduate' => 'Postgraduate']],
                'social_sector' => ['name' => 'Social Sector', 'values' => ['senior_citizen' => 'Senior citizen', 'pwd' => 'Person with disability', 'solo_parent' => 'Solo parent']],
                'household_relationship' => ['name' => 'Household Relationship', 'values' => ['head' => 'Head', 'spouse' => 'Spouse', 'child' => 'Child', 'parent' => 'Parent', 'guardian' => 'Guardian', 'dependent' => 'Dependent', 'member' => 'Member']],
            ];
            foreach ($groups as $code => $definition) {
                $group = $this->db->table('cims_classification_groups')->where('code', $code)->get()->getRowArray();
                if ($group === null) {
                    $this->db->table('cims_classification_groups')->insert([
                        'code' => $code, 'name' => $definition['name'], 'is_multiple' => 1, 'active' => 1,
                        'created_at' => gmdate('Y-m-d H:i:s'),
                    ]);
                    $groupId = (int) $this->db->insertID();
                } else {
                    $groupId = (int) $group['id'];
                }
                foreach ($definition['values'] as $valueCode => $label) {
                    $exists = $this->db->table('cims_classifications')->where(['group_id' => $groupId, 'code' => $valueCode])->countAllResults() > 0;
                    if (! $exists) {
                        $this->db->table('cims_classifications')->insert([
                            'group_id' => $groupId, 'code' => $valueCode, 'name' => $label, 'active' => 1,
                            'created_at' => gmdate('Y-m-d H:i:s'),
                        ]);
                    }
                }
            }

            $permissionIds = [];
            foreach ($this->permissions as $code => $description) {
                $permission = $this->db->table('cims_permissions')->where('permission_code', $code)->get()->getRowArray();
                if ($permission === null) {
                    $this->db->table('cims_permissions')->insert(['permission_code' => $code, 'description' => $description]);
                    $permissionIds[$code] = (int) $this->db->insertID();
                } else {
                    $permissionIds[$code] = (int) $permission['id'];
                }
            }

            $category = $this->db->table('user_menu_category')->where('menu_category', 'CIMS')->get()->getRowArray();
            if ($category === null) {
                $this->db->table('user_menu_category')->insert(['menu_category' => 'CIMS']);
                $categoryId = (int) $this->db->insertID();
            } else {
                $categoryId = (int) $category['id'];
            }
            $menu = $this->db->table('user_menu')->where('url', 'cims')->get()->getRowArray();
            if ($menu === null) {
                $this->db->table('user_menu')->insert([
                    'menu_category' => $categoryId, 'title' => 'Registry', 'url' => 'cims', 'icon' => 'users', 'parent' => 1,
                ]);
                $menuId = (int) $this->db->insertID();
            } else {
                $menuId = (int) $menu['id'];
            }
            $hasAdministratorRole = $this->db->table('user_role')->where('id', 1)->countAllResults() > 0;
            foreach ([
                'dashboard' => 'Dashboard', 'citizens' => 'Citizen Registry', 'households' => 'Households',
                'classifications' => 'Classifications', 'permissions' => 'Role Permissions', 'audit' => 'Audit Log',
            ] as $url => $title) {
                $submenu = $this->db->table('user_submenu')->where(['menu' => $menuId, 'url' => $url])->get()->getRowArray();
                if ($submenu === null) {
                    $this->db->table('user_submenu')->insert(['menu' => $menuId, 'title' => $title, 'url' => $url]);
                    $submenuId = (int) $this->db->insertID();
                } else {
                    $submenuId = (int) $submenu['id'];
                }
                if ($hasAdministratorRole) {
                    $this->grantMenuAccess(1, 'submenu_id', $submenuId);
                }
            }
            if ($hasAdministratorRole) {
                $this->grantMenuAccess(1, 'menu_category_id', $categoryId);
                $this->grantMenuAccess(1, 'menu_id', $menuId);
            }

            if ($hasAdministratorRole) {
                foreach ($permissionIds as $permissionId) {
                    $exists = $this->db->table('cims_role_permissions')->where(['role_id' => 1, 'permission_id' => $permissionId])->countAllResults() > 0;
                    if (! $exists) {
                        $this->db->table('cims_role_permissions')->insert([
                            'role_id' => 1, 'permission_id' => $permissionId, 'created_at' => gmdate('Y-m-d H:i:s'),
                        ]);
                    }
                }
            }

            if (! $this->db->transStatus()) {
                throw new \RuntimeException('CIMS reference seed failed.');
            }
            $this->db->transCommit();
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    private function grantMenuAccess(int $roleId, string $column, int $id): void
    {
        $exists = $this->db->table('user_access')->where(['role_id' => $roleId, $column => $id])->countAllResults() > 0;
        if (! $exists) {
            $this->db->table('user_access')->insert([
                'role_id' => $roleId, 'menu_category_id' => null, 'menu_id' => null, 'submenu_id' => null, $column => $id,
            ]);
        }
    }
}
