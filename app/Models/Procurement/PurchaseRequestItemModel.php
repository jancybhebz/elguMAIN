<?php

namespace App\Models\Procurement;

use CodeIgniter\Model;

class PurchaseRequestItemModel extends Model
{
    protected $table            = 'purchase_request_items';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;

    protected $allowedFields = [
        'pr_id',
        'ppmp_item_id',
        'stock_property_no',
        'unit',
        'item_description',
        'quantity',
        'unit_cost',
        'total_cost',
    ];

    protected $useTimestamps = false;

    protected $validationRules = [
        'pr_id'             => 'required|is_natural_no_zero',
        'ppmp_item_id'      => 'required|is_natural_no_zero',
        'stock_property_no' => 'permit_empty|max_length[50]',
        'unit'              => 'required|max_length[30]',
        'item_description'  => 'required|string',
        'quantity'          => 'required|decimal|greater_than[0]',
        'unit_cost'         => 'required|decimal|greater_than[0]',
        'total_cost'        => 'required|decimal|greater_than[0]',
    ];

    /**
     * Computes remaining available ABC balance for a PPMP line item by subtracting
     * total_cost from all active (non-cancelled, non-returned, non-deleted) PRs.
     */
    public function getRemainingPpmpItemBalance(int $ppmpItemId, ?int $excludePrId = null): float
    {
        $ppmpItem = $this->db->table('ppmp_items')
            ->select('estimated_budget')
            ->where('id', $ppmpItemId)
            ->get()
            ->getRowArray();

        if ($ppmpItem === null) {
            return 0.0;
        }

        $estimatedBudget = (float) ($ppmpItem['estimated_budget'] ?? 0.0);

        $builder = $this->db->table('purchase_request_items pri')
            ->select('COALESCE(SUM(pri.total_cost), 0) AS committed_total', false)
            ->join('purchase_requests pr', 'pr.id = pri.pr_id')
            ->where('pri.ppmp_item_id', $ppmpItemId)
            ->where('pr.deleted_at IS NULL', null, false)
            ->whereNotIn('pr.status', ['cancelled', 'returned']);

        if ($excludePrId !== null && $excludePrId > 0) {
            $builder->where('pr.id !=', $excludePrId);
        }

        $row = $builder->get()->getRowArray();
        $committed = (float) ($row['committed_total'] ?? 0.0);

        return round(max(0.0, $estimatedBudget - $committed), 2);
    }

    /**
     * Returns all line items for a given Purchase Request along with PPMP item metadata.
     *
     * @return list<array<string, mixed>>
     */
    public function getByPrId(int $prId): array
    {
        return $this->db->table('purchase_request_items pri')
            ->select('pri.*, pi.project_description AS ppmp_project_description, pi.estimated_budget AS ppmp_estimated_budget, pi.procurement_mode')
            ->join('ppmp_items pi', 'pi.id = pri.ppmp_item_id', 'left')
            ->where('pri.pr_id', $prId)
            ->orderBy('pri.id', 'ASC')
            ->get()
            ->getResultArray();
    }
}
