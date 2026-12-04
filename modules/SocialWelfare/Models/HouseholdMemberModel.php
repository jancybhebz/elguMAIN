<?php

namespace Modules\SocialWelfare\Models;

use CodeIgniter\Model;

class HouseholdMemberModel extends Model
{
    protected $table = 'sw_household_members';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'beneficiary_id',
        'full_name',
        'relationship',
        'age',
        'birthdate',
        'occupation',
        'monthly_income',
        'created_at',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function getByBeneficiary(int $beneficiaryId): array
    {
        return $this->where('beneficiary_id', $beneficiaryId)
            ->orderBy('id', 'ASC')
            ->findAll();
    }
}
