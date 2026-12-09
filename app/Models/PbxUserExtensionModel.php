<?php

namespace App\Models;

use CodeIgniter\Model;

class PbxUserExtensionModel extends Model
{
    protected $table         = 'lgu_pbx_user_extensions';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'user_id',
        'pbx_extension',
        'office_code',
        'caller_id_label',
        'enable_screenpop',
        'enable_click_to_call',
        'is_primary_desk',
        'assigned_by',
    ];

    public function getForUser(int $userId): ?array
    {
        if ($userId <= 0) {
            return null;
        }

        $row = $this->where('user_id', $userId)->first();
        return is_array($row) ? $row : null;
    }

    /**
     * Returns all user extension rows joined with user display names.
     *
     * @return list<array<string, mixed>>
     */
    public function listWithUsers(): array
    {
        return $this->select('lgu_pbx_user_extensions.*, users.fullname, users.username')
            ->join('users', 'users.id = lgu_pbx_user_extensions.user_id', 'left')
            ->orderBy('lgu_pbx_user_extensions.pbx_extension', 'ASC')
            ->findAll();
    }

    /**
     * Finds all active screen-pop user rows assigned to a PBX extension.
     *
     * @return list<array<string, mixed>>
     */
    public function getScreenpopUsersForExtension(string $extension): array
    {
        return $this->where('pbx_extension', trim($extension))
            ->where('enable_screenpop', 1)
            ->findAll();
    }
}
