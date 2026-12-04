<?php

namespace App\Controllers\Legislative;

use App\Models\Legislative\SettingsModel;

class SettingsController extends BaseLegisController
{
    public function index(): string
    {
        return $this->legisView('settings/preferences', [
            'title'    => 'Legislative Preferences (RA 7160)',
            'settings' => (new SettingsModel())->getAllMap(),
        ]);
    }

    public function savePreferences()
    {
        $fields = [
            'lgu_name',
            'sanggunian_title',
            'total_regular_members',
            'mayor_action_days',
            'sp_transmittal_days',
            'sb_secretary_name',
            'vice_mayor_name',
            'mayor_name',
        ];

        $payload = [];
        foreach ($fields as $key) {
            $val = trim((string) $this->request->getPost($key));
            if ($val !== '') {
                $payload[$key] = $val;
            }
        }

        (new SettingsModel())->saveMap($payload);

        return redirect()->to(base_url('legislative/preferences'))->with('success', 'Legislative preferences saved.');
    }

    public function permissions(): string
    {
        $db = db_connect();
        $roles = $db->table('user_role')->orderBy('id', 'ASC')->get()->getResultArray();
        $permissions = $db->table('legis_permissions')->orderBy('id', 'ASC')->get()->getResultArray();
        $grants = $db->table('legis_role_permissions')->get()->getResultArray();

        $grantMap = [];
        foreach ($grants as $g) {
            $grantMap[(int) $g['role_id']][] = (int) $g['permission_id'];
        }

        return $this->legisView('settings/permissions', [
            'title'       => 'Legislative Role Permissions',
            'roles'       => $roles,
            'permissions' => $permissions,
            'grantMap'    => $grantMap,
        ]);
    }

    public function savePermissions()
    {
        $db = db_connect();
        $posted = $this->request->getPost('grants');
        $now = gmdate('Y-m-d H:i:s');

        $db->transStart();
        $db->table('legis_role_permissions')->truncate();
        if (is_array($posted)) {
            foreach ($posted as $roleId => $permIds) {
                if (! is_array($permIds)) {
                    continue;
                }
                foreach ($permIds as $pid) {
                    $db->table('legis_role_permissions')->insert([
                        'role_id'       => (int) $roleId,
                        'permission_id' => (int) $pid,
                        'created_at'    => $now,
                    ]);
                }
            }
        }
        $db->transComplete();

        return redirect()->to(base_url('legislative/permissions'))->with('success', 'Legislative permissions updated.');
    }
}
