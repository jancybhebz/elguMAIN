<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Batch grouping and provenance for Waterworks provisional billing transactions. */
class CreateWaterworksBillingBatches extends Migration
{
    public function up()
    {
        $options = $this->db->DBDriver === 'MySQLi'
            ? ['ENGINE' => 'InnoDB', 'CHARACTER SET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']
            : [];
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'cycle_from' => ['type' => 'DATE'],
            'cycle_to' => ['type' => 'DATE'],
            'barangay_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'area_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'generated_count' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 0],
            'skipped_count' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 0],
            'actor_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['cycle_from', 'cycle_to']);
        $this->forge->addForeignKey('barangay_id', 'cims_barangays', 'id', 'SET NULL', 'CASCADE', 'fk_ww_bill_batch_barangay');
        $this->forge->addForeignKey('area_id', 'waterworks_areas', 'id', 'SET NULL', 'CASCADE', 'fk_ww_bill_batch_area');
        $this->forge->addForeignKey('actor_id', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_ww_bill_batch_actor');
        $this->forge->createTable('waterworks_billing_batches', true, $options);

        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'batch_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'customer_id' => ['type' => 'VARCHAR', 'constraint' => 255],
            'transaction_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'status' => ['type' => 'VARCHAR', 'constraint' => 20],
            'note' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at' => ['type' => 'DATETIME'],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['batch_id', 'status']);
        $this->forge->addKey(['customer_id', 'batch_id']);
        $this->forge->addUniqueKey(['batch_id', 'customer_id'], 'uq_ww_bill_batch_account');
        $this->forge->addForeignKey('batch_id', 'waterworks_billing_batches', 'id', 'CASCADE', 'CASCADE', 'fk_ww_bill_item_batch');
        $this->forge->addForeignKey('customer_id', 'waterworks_customers', 'account_number', 'CASCADE', 'CASCADE', 'fk_ww_bill_item_customer');
        $this->forge->addForeignKey('transaction_id', 'waterworks_transactions', 'id', 'SET NULL', 'CASCADE', 'fk_ww_bill_item_transaction');
        $this->forge->createTable('waterworks_billing_batch_items', true, $options);

        $this->forge->addColumn('waterworks_transactions', [
            'billing_number' => ['type' => 'CHAR', 'constraint' => 10, 'null' => true, 'after' => 'customer_id'],
        ]);
        $this->forge->addKey('billing_number', false, true, 'uq_waterworks_transaction_billing_number');
        $this->forge->processIndexes('waterworks_transactions');

        $this->forge->addField([
            'id' => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true],
            'next_number' => ['type' => 'BIGINT', 'constraint' => 10, 'unsigned' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('waterworks_billing_number_sequence', true, $options);
        $this->db->table('waterworks_billing_number_sequence')->insert(['id' => 1, 'next_number' => 1]);
    }

    public function down()
    {
        foreach (['waterworks_billing_batch_items', 'waterworks_billing_batches'] as $table) {
            if ($this->db->tableExists($table) && $this->db->table($table)->countAllResults() > 0) {
                throw new \RuntimeException('Waterworks billing batches contain operational data; back up and reconcile it before rollback.');
            }
        }
        $this->forge->dropTable('waterworks_billing_batch_items', true);
        $this->forge->dropTable('waterworks_billing_batches', true);
        $this->forge->dropTable('waterworks_billing_number_sequence', true);
        if ($this->db->fieldExists('billing_number', 'waterworks_transactions')) {
            $this->forge->dropColumn('waterworks_transactions', 'billing_number');
        }
    }
}
