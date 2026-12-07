<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateNoticeOfAwardsTable extends Migration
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
            'noa_no' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
            ],
            'noa_date' => [
                'type' => 'DATE',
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
            'bac_resolution_no' => [
                'type'       => 'VARCHAR',
                'constraint' => 80,
            ],
            'bac_resolution_date' => [
                'type' => 'DATE',
            ],
            'procurement_mode' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
            ],
            'philgeps_ref_no' => [
                'type'       => 'VARCHAR',
                'constraint' => 80,
                'null'       => true,
            ],
            'contract_amount' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'default'    => '0.00',
            ],
            'performance_security_required' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
            ],
            'performance_security_form' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
            'performance_security_ref' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
            'performance_security_amount' => [
                'type'       => 'DECIMAL',
                'constraint' => '15,2',
                'null'       => true,
            ],
            'status' => [
                'type'       => 'ENUM',
                'constraint' => ['issued', 'conformed', 'po_created', 'cancelled'],
                'default'    => 'issued',
            ],
            'issued_by_hope_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
            ],
            'conformed_by_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
            ],
            'conformed_date' => [
                'type' => 'DATE',
                'null' => true,
            ],
            'noa_file' => [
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
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('noa_no', 'uq_notice_of_awards_noa_no');
        $this->forge->addKey('pr_id', false, false, 'idx_noa_pr_id');
        $this->forge->addKey('supplier_id', false, false, 'idx_noa_supplier_id');
        $this->forge->addKey('status', false, false, 'idx_noa_status');
        $this->forge->addForeignKey('pr_id', 'purchase_requests', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->addForeignKey('supplier_id', 'suppliers', 'id', 'CASCADE', 'RESTRICT');
        $this->forge->createTable('notice_of_awards', true, $this->tableOptions());
    }

    public function down()
    {
        $this->forge->dropTable('notice_of_awards', true);
    }

    private function tableOptions(): array
    {
        return $this->db->DBDriver === 'MySQLi'
            ? ['ENGINE' => 'InnoDB', 'CHARACTER SET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']
            : [];
    }
}
