<?php

namespace App\Models\Budget;

use CodeIgniter\Model;

class ObligationItemModel extends Model
{
    protected $table          = 'budget_obligation_items';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'obligation_id',
        'allotment_id',
        'line_item_id',
        'aip_reference_code',
        'uacs_object_code',
        'original_amount',
        'adjusted_amount',
        'net_obligated_amount',
        'disbursed_amount',
    ];
}
