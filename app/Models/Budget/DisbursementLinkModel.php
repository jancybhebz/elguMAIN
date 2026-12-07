<?php

namespace App\Models\Budget;

use CodeIgniter\Model;

class DisbursementLinkModel extends Model
{
    protected $table          = 'budget_disbursement_links';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'obligation_id',
        'obligation_item_id',
        'dv_number',
        'dv_date',
        'payment_type',
        'gross_dv_amount',
        'withholding_tax_amount',
        'other_deductions',
        'net_amount_paid',
        'check_or_ada_no',
        'payment_date',
        'dv_status',
        'release_remaining_obligation',
    ];
}
