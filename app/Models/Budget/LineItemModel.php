<?php

namespace App\Models\Budget;

use CodeIgniter\Model;

class LineItemModel extends Model
{
    protected $table          = 'budget_line_items';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'proposal_id',
        'aip_item_id',
        'mfo_target_id',
        'account_code_id',
        'is_spa_item',
        'spa_category',
        'past_year_actual',
        'current_year_sem1_actual',
        'current_year_sem2_estimate',
        'budget_year_proposed',
        'lfc_recommended',
        'sb_approved',
        'is_sp_disallowed',
        'is_discretionary',
        'justification_notes',
    ];

    public function getDetailedByProposal(int $proposalId): array
    {
        return $this->select('budget_line_items.*, ac.uacs_object_code, ac.account_title, ac.expense_class, ac.is_waived_ps, aip.aip_reference_code, aip.ppa_description, aip.sector_code, aip.funding_source, mfo.mfo_code, mfo.mfo_description')
            ->join('budget_account_codes ac', 'ac.id = budget_line_items.account_code_id')
            ->join('budget_aip_items aip', 'aip.id = budget_line_items.aip_item_id', 'left')
            ->join('budget_mfo_targets mfo', 'mfo.id = budget_line_items.mfo_target_id', 'left')
            ->where('budget_line_items.proposal_id', $proposalId)
            ->orderBy('ac.expense_class', 'ASC')
            ->orderBy('ac.uacs_object_code', 'ASC')
            ->findAll();
    }
}
