<?php

namespace App\Models\Budget;

use CodeIgniter\Model;

class ObligationModel extends Model
{
    protected $table          = 'budget_obligations';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'fiscal_year_id',
        'fund_cluster',
        'draft_ref_no',
        'cafoa_no',
        'department_id',
        'source_module',
        'source_reference_id',
        'payee_name',
        'payee_tin',
        'payee_address',
        'particulars',
        'total_obligated_amount',
        'total_disbursed_amount',
        'unliquidated_balance',
        'status',
        'box_a_signed_by',
        'box_a_signed_at',
        'box_b_certified_by',
        'box_b_certified_at',
        'box_c_verified_by',
        'box_c_verified_at',
        'is_continuing_ap',
    ];
}
