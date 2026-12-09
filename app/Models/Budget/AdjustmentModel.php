<?php

namespace App\Models\Budget;

use CodeIgniter\Model;

class AdjustmentModel extends Model
{
    protected $table          = 'budget_adjustments';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'fiscal_year_id',
        'adjustment_type',
        'source_line_item_id',
        'target_line_item_id',
        'expense_class',
        'amount',
        'ordinance_or_authority_no',
        'reason',
        'status',
        'requested_by',
        'approved_by',
        'approved_at',
    ];
}
