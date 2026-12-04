<?php

namespace App\Controllers\Legislative;

use App\Controllers\BaseController;
use App\Models\ApplicationModel;
use App\Models\Legislative\SettingsModel;
use Throwable;

abstract class BaseLegisController extends BaseController
{
    /**
     * @return list<string>
     */
    protected function getActorPermissions(): array
    {
        $roleIds = ApplicationModel::resolveSessionRoleIds();
        if ($roleIds === []) {
            return [];
        }

        try {
            $rows = db_connect()->table('legis_role_permissions rp')
                ->select('p.permission_code')
                ->join('legis_permissions p', 'p.id = rp.permission_id')
                ->whereIn('rp.role_id', $roleIds)
                ->get()
                ->getResultArray();

            return array_values(array_unique(array_column($rows, 'permission_code')));
        } catch (Throwable) {
            return [];
        }
    }

    protected function hasLegisPermission(string $code): bool
    {
        return in_array($code, $this->getActorPermissions(), true);
    }

    protected function currentUserId(): int
    {
        return (int) ($this->data['user']['id'] ?? $this->session->get('user_id') ?? 0);
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function getActiveUsers(): array
    {
        try {
            return db_connect()->table('users u')
                ->select('u.id, u.fullname, u.username, r.role_name')
                ->join('user_role r', 'r.id = u.role', 'left')
                ->orderBy('u.fullname', 'ASC')
                ->get()
                ->getResultArray();
        } catch (Throwable) {
            return [];
        }
    }

    protected function legisView(string $view, array $data = []): string
    {
        $merged = array_merge($this->data, [
            'legisPermissions' => $this->getActorPermissions(),
            'legisSettings'    => (new SettingsModel())->getAllMap(),
        ], $data);

        return view('legislative/' . $view, $merged);
    }
}
