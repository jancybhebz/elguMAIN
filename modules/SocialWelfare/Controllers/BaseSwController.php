<?php

namespace Modules\SocialWelfare\Controllers;

use App\Controllers\BaseController;
use App\Models\ApplicationModel;
use Throwable;

abstract class BaseSwController extends BaseController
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
            $rows = db_connect()->table('sw_role_permissions rp')
                ->select('p.permission_code')
                ->join('sw_permissions p', 'p.id = rp.permission_id')
                ->whereIn('rp.role_id', $roleIds)
                ->get()
                ->getResultArray();

            return array_values(array_unique(array_column($rows, 'permission_code')));
        } catch (Throwable) {
            return [];
        }
    }

    protected function hasSwPermission(string $code): bool
    {
        return in_array($code, $this->getActorPermissions(), true);
    }

    protected function currentUserId(): int
    {
        return (int) ($this->data['user']['id'] ?? $this->session->get('user_id') ?? 0);
    }

    protected function swView(string $view, array $data = []): string
    {
        $merged = array_merge($this->data, [
            'swPermissions' => $this->getActorPermissions(),
        ], $data);

        return view('Modules\\SocialWelfare\\Views\\' . $view, $merged);
    }
}
