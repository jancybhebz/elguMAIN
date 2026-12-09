<?php

namespace App\Controllers\Legislative;

use App\Controllers\BaseController;
use App\Filters\LegislativeRoleFilter;

abstract class BaseLegisController extends BaseController
{
    protected function currentUserId(): int
    {
        return (int) ($this->session->get('userID') ?? 0);
    }

    /**
     * @return list<string>
     */
    protected function currentLegislativeRoles(): array
    {
        return LegislativeRoleFilter::resolveUserLegislativeRoles($this->currentUserId());
    }

    protected function hasLegislativeRole(string $role): bool
    {
        return LegislativeRoleFilter::hasRole($role, $this->currentUserId());
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function renderLegis(string $view, array $data = []): string
    {
        $merged = array_merge($this->data, $data, [
            'legisRoles'    => $this->currentLegislativeRoles(),
            'isSysAdmin'    => LegislativeRoleFilter::isSystemAdmin($this->currentUserId()),
            'currentUserId' => $this->currentUserId(),
        ]);

        return view($view, $merged);
    }

    /**
     * @return list<array<string, mixed>>
     */
    protected function getActiveUsers(): array
    {
        return db_connect()->table('users')
            ->select('id, fullname, username')
            ->orderBy('fullname', 'ASC')
            ->get()
            ->getResultArray();
    }
}
