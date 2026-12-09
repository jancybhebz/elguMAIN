<?php

namespace App\Controllers\Miso;

use App\Controllers\BaseController;
use App\Models\ApplicationModel;
use CodeIgniter\HTTP\ResponseInterface;

abstract class BaseMisoController extends BaseController
{
    protected function actorId(): int
    {
        return (int) $this->session->get('userID');
    }

    protected function actorOfficeId(): ?int
    {
        $uid = $this->actorId();
        if ($uid < 1) {
            return null;
        }
        $row = db_connect()->table('users')->select('office_id')->where('id', $uid)->get()->getRowArray();
        return ! empty($row['office_id']) ? (int) $row['office_id'] : null;
    }

    protected function misoPermissions(): array
    {
        $roleIds = ApplicationModel::resolveSessionRoleIds();
        if ($roleIds === []) {
            return [];
        }
        $rows = db_connect()->table('miso_role_permissions rp')
            ->select('p.permission_code')
            ->join('miso_permissions p', 'p.id = rp.permission_id')
            ->whereIn('rp.role_id', $roleIds)
            ->get()
            ->getResultArray();

        return array_values(array_unique(array_column($rows, 'permission_code')));
    }

    protected function renderMiso(string $view, string $title, array $data = []): string
    {
        return view($view, array_merge($this->data, [
            'title' => $title,
            'misoPermissions' => $this->misoPermissions(),
        ], $data));
    }

    protected function jsonSuccess($data = [], string $message = 'OK', int $status = 200): ResponseInterface
    {
        return $this->response->setStatusCode($status)->setJSON([
            'success' => true,
            'message' => $message,
            'data' => $data,
        ]);
    }

    protected function jsonError(string $message, int $status = 400, array $errors = []): ResponseInterface
    {
        return $this->response->setStatusCode($status)->setJSON([
            'success' => false,
            'message' => $message,
            'errors' => $errors,
        ]);
    }
}
