<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePurchaseOrderItemsTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'constraint'     => 20,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'po_id' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
            ],
            'pr_item_id' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
            ],
            'stock_property_no' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
            ],
            'unit' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
            ],
            'item_description' => [
                'type' => 'TEXT',
            ],
            'quantity' => [
                'type'       => 'DECIMAL',
                'constraint' => '12,2',
            ],
            'unit_cost' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
            ],
            'total_cost' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
            ],
            'quantity_delivered' => [
                'type'       => 'DECIMAL',
                'constraint' => '12,2',
                'default'    => '0.00',
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey('po_id', false, false, 'idx_po_items_po_id');
        $this->forge->addKey('pr_item_id', false, false, 'idx_po_items_pr_item_id');
        $this->forge->addForeignKey('po_id', 'purchase_orders', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('pr_item_id', 'purchase_request_items', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('purchase_order_items', true, $this->tableOptions());
    }

    public function down()
    {
        $this->forge->dropTable('purchase_order_items', true);
    }

    private function tableOptions(): array
    {
        return $this->db->DBDriver === 'MySQLi'
            ? ['ENGINE' => 'InnoDB', 'CHARACTER SET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']
            : [];
    }
}
