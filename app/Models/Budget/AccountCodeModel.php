<?php

namespace App\Models\Budget;

use CodeIgniter\Model;

class AccountCodeModel extends Model
{
    protected $table          = 'budget_account_codes';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'uacs_object_code',
        'account_title',
        'expense_class',
        'major_account_group',
        'is_spa_eligible',
        'is_waived_ps',
        'is_20df_prohibited',
        'is_active',
    ];

    public function getActiveOrdered(): array
    {
        return $this->where('is_active', 1)
            ->orderBy('expense_class', 'ASC')
            ->orderBy('uacs_object_code', 'ASC')
            ->findAll();
    }
}
