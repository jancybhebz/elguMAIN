<?php

namespace App\Models\Budget;

use CodeIgniter\Model;

class IndebtednessModel extends Model
{
    protected $table          = 'budget_indebtedness';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'fiscal_year_id',
        'creditor',
        'date_contracted',
        'term_years',
        'principal_amount',
        'purpose',
        'prev_paid_principal',
        'prev_paid_interest',
        'due_principal',
        'due_interest',
        'remaining_principal_balance',
    ];
}
