<?php

namespace App\Models\Budget;

use CodeIgniter\Model;

class AipItemModel extends Model
{
    protected $table          = 'budget_aip_items';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'fiscal_year_id',
        'department_id',
        'aip_reference_code',
        'sector_code',
        'ppa_description',
        'funding_source',
        'ppa_type',
        'parent_aip_id',
        'aip_ps_ceiling',
        'aip_mooe_ceiling',
        'aip_co_ceiling',
        'aip_total_amount',
        'is_gad_tagged',
        'gad_attributed_amount',
        'is_climate_change_tagged',
        'cc_typology_code',
        'sb_aip_resolution_no',
    ];

    public function getForFiscalYear(int $fiscalYearId, ?int $departmentId = null): array
    {
        $builder = $this->select('budget_aip_items.*, offices.office_name, offices.department_abbreviation')
            ->join('offices', 'offices.id = budget_aip_items.department_id', 'left')
            ->where('budget_aip_items.fiscal_year_id', $fiscalYearId);

        if ($departmentId !== null && $departmentId > 0) {
            $builder->where('budget_aip_items.department_id', $departmentId);
        }

        return $builder->orderBy('budget_aip_items.aip_reference_code', 'ASC')->findAll();
    }
}
