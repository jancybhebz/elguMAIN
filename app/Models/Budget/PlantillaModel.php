<?php

namespace App\Models\Budget;

use CodeIgniter\Model;

class PlantillaModel extends Model
{
    protected $table          = 'budget_plantilla';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'fiscal_year_id',
        'department_id',
        'item_no_old',
        'item_no_new',
        'position_title',
        'incumbent_name',
        'current_sg',
        'current_step',
        'current_annual_salary',
        'proposed_sg',
        'proposed_step',
        'proposed_annual_salary',
        'pera',
        'ra',
        'ta',
        'clothing_allowance',
        'mid_year_bonus',
        'year_end_bonus',
        'cash_gift',
        'pei',
        'gsis_share',
        'pagibig_share',
        'philhealth_share',
        'ecc_share',
        'total_ps_cost',
        'is_waived_ps',
    ];

    public function computeTotalPsCost(array $row): float
    {
        $fields = [
            'proposed_annual_salary',
            'pera',
            'ra',
            'ta',
            'clothing_allowance',
            'mid_year_bonus',
            'year_end_bonus',
            'cash_gift',
            'pei',
            'gsis_share',
            'pagibig_share',
            'philhealth_share',
            'ecc_share',
        ];
        $sum = 0.0;
        foreach ($fields as $f) {
            $sum += (float) ($row[$f] ?? 0);
        }

        return round($sum, 2);
    }
}
