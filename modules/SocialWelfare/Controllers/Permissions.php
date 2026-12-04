<?php

namespace Modules\SocialWelfare\Controllers;

use CodeIgniter\HTTP\RedirectResponse;

class Permissions extends BaseSwController
{
    public function index(): string
    {
        $db = db_connect();
        $roles = $db->table('user_role')->orderBy('id', 'ASC')->get()->getResultArray();
        $permissions = $db->table('sw_permissions')->orderBy('permission_code', 'ASC')->get()->getResultArray();
        $grantsRaw = $db->table('sw_role_permissions')->get()->getResultArray();

        $grants = [];
        foreach ($grantsRaw as $row) {
            $grants[(int) $row['role_id']][(int) $row['permission_id']] = true;
        }

        return $this->swView('permissions/index', [
            'title' => 'Social Welfare Role Permissions',
            'roles' => $roles,
            'permissions' => $permissions,
            'grants' => $grants,
        ]);
    }

    public function save(): RedirectResponse
    {
        $db = db_connect();
        $posted = $this->request->getPost('grants');
        $now = gmdate('Y-m-d H:i:s');

        $db->transStart();
        $db->table('sw_role_permissions')->emptyTable();
        if (is_array($posted)) {
            foreach ($posted as $roleId => $permIds) {
                if (! is_array($permIds)) {
                    continue;
                }
                foreach ($permIds as $permId) {
                    $db->table('sw_role_permissions')->insert([
                        'role_id' => (int) $roleId,
                        'permission_id' => (int) $permId,
                        'created_at' => $now,
                    ]);
                }
            }
        }
        $db->transComplete();

        return redirect()->to(base_url('social-welfare/permissions'))
            ->with('success', 'Social Welfare role permissions updated.');
    }
}
