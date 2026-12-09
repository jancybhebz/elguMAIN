<?php

namespace App\Models\Budget;

use CodeIgniter\Model;

class CapSettingModel extends Model
{
    protected $table          = 'budget_cap_settings';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'fiscal_year_id',
        'cap_code',
        'cap_name',
        'rule_type',
        'threshold_value',
        'legal_basis',
        'is_active',
    ];

    /**
     * Returns effective cap settings for a fiscal year (FY override takes precedence over global null default).
     *
     * @return array<string, array<string, mixed>>
     */
    public function getEffectiveForFiscalYear(int $fiscalYearId): array
    {
        $globals = $this->where('fiscal_year_id', null)->where('is_active', 1)->findAll();
        $overrides = $this->where('fiscal_year_id', $fiscalYearId)->where('is_active', 1)->findAll();

        $map = [];
        foreach ($globals as $row) {
            $map[$row['cap_code']] = $row;
        }
        foreach ($overrides as $row) {
            $map[$row['cap_code']] = $row;
        }

        return $map;
    }
}
