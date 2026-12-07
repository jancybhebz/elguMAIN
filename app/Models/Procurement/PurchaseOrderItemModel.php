<?php

namespace App\Models\Procurement;

use CodeIgniter\Model;

class PurchaseOrderItemModel extends Model
{
    protected $table            = 'purchase_order_items';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;

    protected $allowedFields = [
        'po_id',
        'pr_item_id',
        'stock_property_no',
        'unit',
        'item_description',
        'quantity',
        'unit_cost',
        'total_cost',
        'quantity_delivered',
    ];

    protected $useTimestamps = false;
}
