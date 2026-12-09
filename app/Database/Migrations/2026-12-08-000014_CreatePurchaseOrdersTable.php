<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePurchaseOrdersTable extends Migration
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
            'po_no' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
            ],
            'po_date' => [
                'type' => 'DATE',
            ],
            'noa_id' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
            ],
            'pr_id' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
            ],
            'supplier_id' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
            ],
            'office_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'procurement_mode' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
            ],
            'place_of_delivery' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
            ],
            'date_of_delivery' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
            'delivery_term' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
            ],
            'payment_term' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
            ],
            'obr_no' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
            ],
            'total_amount' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'default'    => '0.00',
            ],
            'amount_in_words' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
            ],
            'status' => [
                'type'       => 'ENUM',
                'constraint' => [
                    'draft',
                    'funds_certified',
                    'approved',
                    'conformed',
                    'ntp_issued',
                    'partially_delivered',
                    'completed',
                    'cancelled',
                ],
                'default'    => 'draft',
            ],
            'accountant_certified_by' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
            ],
            'accountant_certified_date' => [
                'type' => 'DATE',
                'null' => true,
            ],
            'approved_by_hope_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
            ],
            'approved_date' => [
                'type' => 'DATE',
                'null' => true,
            ],
            'supplier_conforme_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
            ],
            'supplier_conforme_date' => [
                'type' => 'DATE',
                'null' => true,
            ],
            'po_signed_file' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'deleted_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('po_no', 'uq_purchase_orders_po_no');
        $this->forge->addUniqueKey('noa_id', 'uq_purchase_orders_noa_id');
        $this->forge->addKey('pr_id', false, false, 'idx_po_pr_id');
        $this->forge->addKey('supplier_id', false, false, 'idx_po_supplier_id');
        $this->forge->addKey('office_id', false, false, 'idx_po_office_id');
        $this->forge->addKey('status', false, false, 'idx_po_status');
        $this->forge->addForeignKey('noa_id', 'notice_of_awards', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('pr_id', 'purchase_requests', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('supplier_id', 'suppliers', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('office_id', 'offices', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('purchase_orders', true, $this->tableOptions());
    }

    public function down()
    {
        $this->forge->dropTable('purchase_orders', true);
    }

    private function tableOptions(): array
    {
        return $this->db->DBDriver === 'MySQLi'
            ? ['ENGINE' => 'InnoDB', 'CHARACTER SET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']
            : [];
    }
}
