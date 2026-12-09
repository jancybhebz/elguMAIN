<?php

namespace App\Models\Budget;

use CodeIgniter\Model;

class FiscalYearModel extends Model
{
    protected $table          = 'budget_fiscal_years';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'fiscal_year',
        'municipality_name',
        'province_name',
        'income_class',
        'prior_year_regular_income',
        'prior_year_actual_rpt',
        'nta_share_amount',
        'barangay_count',
        'current_stage',
        'ordinance_no',
        'ordinance_date',
        'sp_submitted_date',
        'sp_action_status',
        'is_locked',
    ];

    public function getActiveOrLatest(?int $fiscalYearId = null): ?array
    {
        if ($fiscalYearId !== null && $fiscalYearId > 0) {
            $row = $this->find($fiscalYearId);
            if ($row !== null) {
                return $row;
            }
        }

        return $this->orderBy('fiscal_year', 'DESC')->first();
    }
}
