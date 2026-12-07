<?php

namespace App\Models\Budget;

use CodeIgniter\Model;

class CafoaSequenceModel extends Model
{
    protected $table          = 'budget_cafoa_sequences';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useTimestamps  = false;
    protected $allowedFields  = [
        'fiscal_year',
        'fund_cluster',
        'last_series',
        'updated_at',
    ];
}
