<?php

namespace App\Models\Budget;

use CodeIgniter\Model;

class ProposalModel extends Model
{
    protected $table          = 'budget_proposals';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'fiscal_year_id',
        'department_id',
        'proposal_type',
        'supplemental_no',
        'status',
        'submitted_at',
        'lfc_evaluated_at',
        'mandate',
        'vision',
        'mission',
        'organizational_outcome',
    ];

    public function getWithDepartment(int $fiscalYearId, ?int $departmentId = null): array
    {
        $builder = $this->select('budget_proposals.*, offices.office_name, offices.department_code, offices.department_abbreviation')
            ->join('offices', 'offices.id = budget_proposals.department_id', 'left')
            ->where('budget_proposals.fiscal_year_id', $fiscalYearId);

        if ($departmentId !== null && $departmentId > 0) {
            $builder->where('budget_proposals.department_id', $departmentId);
        }

        return $builder->orderBy('offices.office_name', 'ASC')->findAll();
    }
}
