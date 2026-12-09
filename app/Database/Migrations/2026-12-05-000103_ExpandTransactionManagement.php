<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class ExpandTransactionManagement extends Migration
{
    public function up()
    {
        $txnCols = [
            'reference_number'      => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'transaction_category'  => ['type' => 'VARCHAR', 'constraint' => 80, 'default' => 'Citizen requests'],
            'service_category'      => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'client_classification' => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'client_address'        => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'originating_office_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'assigned_user_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'assigned_team'         => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'confidentiality_level' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'internal'],
            'received_at'           => ['type' => 'DATETIME', 'null' => true],
            'completed_at'          => ['type' => 'DATETIME', 'null' => true],
            'released_at'           => ['type' => 'DATETIME', 'null' => true],
            'current_stage'         => ['type' => 'VARCHAR', 'constraint' => 60, 'default' => 'registration'],
            'source_channel'        => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'walk_in'],
            'remarks'               => ['type' => 'TEXT', 'null' => true],
            'deleted_at'            => ['type' => 'DATETIME', 'null' => true],
            'deleted_by'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'deletion_reason'       => ['type' => 'TEXT', 'null' => true],
        ];
        $toAdd = [];
        foreach ($txnCols as $col => $def) {
            if (! $this->db->fieldExists($col, 'tdms_transactions')) {
                $toAdd[$col] = $def;
            }
        }
        if ($toAdd !== []) {
            $this->forge->addColumn('tdms_transactions', $toAdd);
        }

        $histCols = [
            'event_type'         => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'updated'],
            'from_office_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'to_office_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'is_internal_remark' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
        ];
        $histAdd = [];
        foreach ($histCols as $col => $def) {
            if (! $this->db->fieldExists($col, 'tdms_transaction_history')) {
                $histAdd[$col] = $def;
            }
        }
        if ($histAdd !== []) {
            $this->forge->addColumn('tdms_transaction_history', $histAdd);
        }

        if (! $this->db->tableExists('tdms_transaction_checklists')) {
            $this->forge->addField([
                'id'             => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
                'transaction_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
                'item_label'     => ['type' => 'VARCHAR', 'constraint' => 240],
                'is_completed'   => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'completed_by'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'completed_at'   => ['type' => 'DATETIME', 'null' => true],
                'sort_order'     => ['type' => 'INT', 'constraint' => 10, 'default' => 0],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('transaction_id', false, false, 'idx_tdms_chk_txn');
            $this->forge->addForeignKey('transaction_id', 'tdms_transactions', 'id', 'CASCADE', 'CASCADE', 'fk_tdms_chk_txn');
            $this->forge->createTable('tdms_transaction_checklists', true);
        }

        if (! $this->db->tableExists('tdms_transaction_links')) {
            $this->forge->addField([
                'id'                     => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
                'transaction_id'         => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
                'related_transaction_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
                'link_type'              => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'related'],
                'created_by'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'             => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['transaction_id', 'related_transaction_id'], 'uq_tdms_txn_links');
            $this->forge->addForeignKey('transaction_id', 'tdms_transactions', 'id', 'CASCADE', 'CASCADE', 'fk_tdms_txn_link_a');
            $this->forge->addForeignKey('related_transaction_id', 'tdms_transactions', 'id', 'CASCADE', 'CASCADE', 'fk_tdms_txn_link_b');
            $this->forge->createTable('tdms_transaction_links', true);
        }
    }

    public function down()
    {
        $this->forge->dropTable('tdms_transaction_links', true);
        $this->forge->dropTable('tdms_transaction_checklists', true);
    }
}
