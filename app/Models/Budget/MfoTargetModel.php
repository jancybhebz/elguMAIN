<?php

namespace App\Models\Budget;

use CodeIgniter\Model;

class MfoTargetModel extends Model
{
    protected $table          = 'budget_mfo_targets';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'proposal_id',
        'aip_item_id',
        'mfo_code',
        'mfo_description',
        'performance_indicator',
        'past_year_target',
        'past_year_actual',
        'current_year_target',
        'budget_year_target',
        'status',
    ];
}
