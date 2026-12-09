<?php

namespace App\Models\Budget;

use CodeIgniter\Model;

class AllotmentModel extends Model
{
    protected $table          = 'budget_allotments';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'fiscal_year_id',
        'line_item_id',
        'aro_no',
        'release_type',
        'released_amount',
        'earmarked_amount',
        'obligated_amount',
        'disbursed_amount',
        'released_by',
        'approved_by',
        'released_at',
    ];

    public function getUnobligatedBalance(array $allotment): float
    {
        return round(
            (float) $allotment['released_amount']
            - (float) $allotment['earmarked_amount']
            - (float) $allotment['obligated_amount'],
            2
        );
    }
}
