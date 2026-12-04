<?php

namespace App\Models\Procurement;

use CodeIgniter\Model;

class PpmpItemModel extends Model
{
    protected $table            = 'ppmp_items';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;

    protected $allowedFields = [
        'ppmp_id',
        'item_order',
        'project_description',
        'project_type',
        'quantity_size',
        'procurement_mode',
        'pre_proc_conference',
        'start_procurement',
        'end_procurement',
        'delivery_period',
        'source_of_funds',
        'estimated_budget',
        'market_scoping_id',
        'supporting_docs',
        'remarks',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    protected $validationRules = [
        'ppmp_id'             => 'required|is_natural_no_zero',
        'project_description' => 'required|string',
        'project_type'        => 'required|in_list[Goods,Infrastructure,Consulting Services]',
        'quantity_size'       => 'required|max_length[255]',
        'procurement_mode'    => 'required|max_length[100]',
        'pre_proc_conference' => 'permit_empty|in_list[0,1]',
        'start_procurement'   => 'required|regex_match[/^(0[1-9]|1[0-2])\/\d{4}$/]',
        'end_procurement'     => 'required|regex_match[/^(0[1-9]|1[0-2])\/\d{4}$/]',
        'delivery_period'     => 'required|regex_match[/^(0[1-9]|1[0-2])\/\d{4}$/]',
        'source_of_funds'     => 'required|max_length[150]',
        'estimated_budget'    => 'required|decimal|greater_than[0]',
        'market_scoping_id'   => 'permit_empty|is_natural_no_zero',
        'supporting_docs'     => 'permit_empty|max_length[255]',
        'remarks'             => 'permit_empty|string',
    ];

    protected $validationMessages = [
        'start_procurement' => [
            'regex_match' => 'Start of procurement must be in MM/YYYY format.',
        ],
        'end_procurement' => [
            'regex_match' => 'End of procurement must be in MM/YYYY format.',
        ],
        'delivery_period' => [
            'regex_match' => 'Expected delivery/implementation period must be in MM/YYYY format.',
        ],
        'estimated_budget' => [
            'greater_than' => 'Estimated budget must be greater than zero.',
        ],
    ];
}
