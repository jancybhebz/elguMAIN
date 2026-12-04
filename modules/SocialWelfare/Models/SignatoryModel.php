<?php

namespace Modules\SocialWelfare\Models;

use CodeIgniter\Model;

class SignatoryModel extends Model
{
    protected $table = 'sw_signatories';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useTimestamps = true;
    protected $createdField = 'created_at';
    protected $updatedField = 'updated_at';
    protected $allowedFields = [
        'role_key',
        'full_name',
        'position_title',
        'prc_license_no',
        'e_signature_path',
        'is_active',
    ];

    /**
     * @return array<string, array<string, mixed>>
     */
    public function getActiveMap(): array
    {
        $rows = $this->where('is_active', 1)->orderBy('id', 'DESC')->findAll();
        $map = [];
        foreach ($rows as $row) {
            if (! isset($map[$row['role_key']])) {
                $map[$row['role_key']] = $row;
            }
        }
        return $map;
    }
}
