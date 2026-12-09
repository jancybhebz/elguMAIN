<?php

namespace App\Controllers\Procurement;

use App\Controllers\BaseController;
use App\Filters\RoleFilter;
use App\Models\ApplicationModel;
use CodeIgniter\HTTP\Files\UploadedFile;

abstract class BaseProcurementController extends BaseController
{
    /**
     * @return list<string>
     */
    protected function currentProcurementPermissions(): array
    {
        $roleIds = ApplicationModel::resolveSessionRoleIds();
        if ($roleIds === []) {
            return [];
        }

        try {
            $db = db_connect();
            if (! $db->tableExists('procurement_role_permissions') || ! $db->tableExists('procurement_permissions')) {
                return [];
            }

            return array_values(array_unique(array_column(
                $db->table('procurement_role_permissions rp')
                    ->select('p.permission_code')
                    ->join('procurement_permissions p', 'p.id = rp.permission_id')
                    ->whereIn('rp.role_id', $roleIds)
                    ->get()
                    ->getResultArray(),
                'permission_code'
            )));
        } catch (\Throwable) {
            return [];
        }
    }

    /**
     * @return list<string>
     */
    protected function currentUserRoleSlugs(): array
    {
        $roleIds = ApplicationModel::resolveSessionRoleIds();
        if ($roleIds === []) {
            return [];
        }

        try {
            $rows = db_connect()->table('user_role')
                ->select('role_name')
                ->whereIn('id', $roleIds)
                ->get()
                ->getResultArray();

            return array_values(array_unique(array_filter(array_map(
                static fn ($r) => RoleFilter::normalizeRole((string) ($r['role_name'] ?? '')),
                $rows
            ))));
        } catch (\Throwable) {
            return [];
        }
    }

    protected function storeProcurementUpload(?UploadedFile $file, string $subDir): ?string
    {
        if ($file === null || ! $file->isValid() || $file->hasMoved()) {
            return null;
        }

        $allowedExt = ['pdf', 'png', 'jpg', 'jpeg'];
        $ext        = strtolower((string) $file->getClientExtension());
        if (! in_array($ext, $allowedExt, true)) {
            return null;
        }

        $targetDir = WRITEPATH . 'uploads/procurement/' . trim($subDir, '/');
        if (! is_dir($targetDir)) {
            mkdir($targetDir, 0775, true);
        }

        $newName = $file->getRandomName();
        $file->move($targetDir, $newName);

        return 'procurement/' . trim($subDir, '/') . '/' . $newName;
    }
}
