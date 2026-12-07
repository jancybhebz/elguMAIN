<?php

namespace App\Models\Budget;

use CodeIgniter\Model;

class ObligationAdjustmentModel extends Model
{
    protected $table          = 'budget_obligation_adjustments';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useTimestamps  = false;
    protected $allowedFields  = [
        'obligation_id',
        'obligation_item_id',
        'adjustment_type',
        'adjustment_amount',
        'reference_doc_no',
        'reason',
        'certified_by',
        'certified_at',
        'created_at',
    ];
}
