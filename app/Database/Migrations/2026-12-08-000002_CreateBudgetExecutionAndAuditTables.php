<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateBudgetExecutionAndAuditTables extends Migration
{
    public function up()
    {
        // 9. budget_allotments (AROs)
        if (! $this->db->tableExists('budget_allotments')) {
            $this->forge->addField([
                'id'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'fiscal_year_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'line_item_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'aro_no'           => ['type' => 'VARCHAR', 'constraint' => 60],
                'release_type'     => ['type' => 'ENUM', 'constraint' => ['COMPREHENSIVE', 'Q1', 'Q2', 'Q3', 'Q4', 'SPECIAL'], 'default' => 'COMPREHENSIVE'],
                'released_amount'  => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'earmarked_amount' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'obligated_amount' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'disbursed_amount' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'released_by'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'approved_by'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'released_at'      => ['type' => 'DATETIME', 'null' => true],
                'created_at'       => ['type' => 'DATETIME', 'null' => true],
                'updated_at'       => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('aro_no', 'uq_budget_allotments_aro_no');
            $this->forge->addKey(['fiscal_year_id', 'line_item_id'], false, false, 'idx_budget_allotments_fy_line');
            $this->forge->addForeignKey('fiscal_year_id', 'budget_fiscal_years', 'id', 'CASCADE', 'CASCADE', 'fk_budget_allotments_fy');
            $this->forge->addForeignKey('line_item_id', 'budget_line_items', 'id', 'RESTRICT', 'CASCADE', 'fk_budget_allotments_line');
            $this->forge->addForeignKey('released_by', 'users', 'id', 'RESTRICT', 'CASCADE', 'fk_budget_allotments_rel_by');
            $this->forge->addForeignKey('approved_by', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_budget_allotments_app_by');
            $this->forge->createTable('budget_allotments', true);
        }

        // 10. budget_cafoa_sequences
        if (! $this->db->tableExists('budget_cafoa_sequences')) {
            $this->forge->addField([
                'id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'fiscal_year'  => ['type' => 'SMALLINT', 'constraint' => 4, 'unsigned' => true],
                'fund_cluster' => ['type' => 'ENUM', 'constraint' => ['100', '200', '300'], 'default' => '100'],
                'last_series'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
                'updated_at'   => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['fiscal_year', 'fund_cluster'], 'uq_budget_cafoa_seq_fy_fund');
            $this->forge->createTable('budget_cafoa_sequences', true);
        }

        // 11. budget_obligations (CAFOA Header)
        if (! $this->db->tableExists('budget_obligations')) {
            $this->forge->addField([
                'id'                     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'fiscal_year_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'fund_cluster'           => ['type' => 'ENUM', 'constraint' => ['100', '200', '300'], 'default' => '100'],
                'draft_ref_no'           => ['type' => 'VARCHAR', 'constraint' => 40],
                'cafoa_no'               => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
                'department_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'source_module'          => ['type' => 'ENUM', 'constraint' => ['STANDALONE', 'PROCUREMENT_PR', 'PROCUREMENT_PO', 'PAYROLL', 'CASH_ADVANCE'], 'default' => 'STANDALONE'],
                'source_reference_id'    => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
                'payee_name'             => ['type' => 'VARCHAR', 'constraint' => 200],
                'payee_tin'              => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
                'payee_address'          => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'particulars'            => ['type' => 'TEXT'],
                'total_obligated_amount' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'total_disbursed_amount' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'unliquidated_balance'   => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'status'                 => ['type' => 'ENUM', 'constraint' => ['Draft', 'BoxA_Signed', 'BoxB_Certified', 'BoxC_Verified', 'Partially_Disbursed', 'Fully_Liquidated', 'Cancelled'], 'default' => 'Draft'],
                'box_a_signed_by'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'box_a_signed_at'        => ['type' => 'DATETIME', 'null' => true],
                'box_b_certified_by'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'box_b_certified_at'     => ['type' => 'DATETIME', 'null' => true],
                'box_c_verified_by'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'box_c_verified_at'      => ['type' => 'DATETIME', 'null' => true],
                'is_continuing_ap'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'created_at'             => ['type' => 'DATETIME', 'null' => true],
                'updated_at'             => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('draft_ref_no', 'uq_budget_obligations_draft_ref');
            $this->forge->addUniqueKey('cafoa_no', 'uq_budget_obligations_cafoa_no');
            $this->forge->addKey(['fiscal_year_id', 'department_id', 'status'], false, false, 'idx_budget_obligations_fy_dept_status');
            $this->forge->addForeignKey('fiscal_year_id', 'budget_fiscal_years', 'id', 'CASCADE', 'CASCADE', 'fk_budget_obligations_fy');
            $this->forge->addForeignKey('department_id', 'offices', 'id', 'RESTRICT', 'CASCADE', 'fk_budget_obligations_dept');
            $this->forge->addForeignKey('box_a_signed_by', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_budget_obligations_box_a');
            $this->forge->addForeignKey('box_b_certified_by', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_budget_obligations_box_b');
            $this->forge->addForeignKey('box_c_verified_by', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_budget_obligations_box_c');
            $this->forge->createTable('budget_obligations', true);
        }

        // 12. budget_obligation_items
        if (! $this->db->tableExists('budget_obligation_items')) {
            $this->forge->addField([
                'id'                   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'obligation_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'allotment_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'line_item_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'aip_reference_code'   => ['type' => 'VARCHAR', 'constraint' => 50],
                'uacs_object_code'     => ['type' => 'VARCHAR', 'constraint' => 30],
                'original_amount'      => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'adjusted_amount'      => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'net_obligated_amount' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'disbursed_amount'     => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'created_at'           => ['type' => 'DATETIME', 'null' => true],
                'updated_at'           => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['obligation_id', 'allotment_id'], false, false, 'idx_budget_ob_items_ob_allot');
            $this->forge->addForeignKey('obligation_id', 'budget_obligations', 'id', 'CASCADE', 'CASCADE', 'fk_budget_ob_items_ob');
            $this->forge->addForeignKey('allotment_id', 'budget_allotments', 'id', 'RESTRICT', 'CASCADE', 'fk_budget_ob_items_allot');
            $this->forge->addForeignKey('line_item_id', 'budget_line_items', 'id', 'RESTRICT', 'CASCADE', 'fk_budget_ob_items_line');
            $this->forge->createTable('budget_obligation_items', true);
        }

        // 13. budget_obligation_adjustments
        if (! $this->db->tableExists('budget_obligation_adjustments')) {
            $this->forge->addField([
                'id'                 => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'obligation_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'obligation_item_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'adjustment_type'    => ['type' => 'ENUM', 'constraint' => ['INCREASE', 'DECREASE_DEOBLIGATE', 'CANCELLATION']],
                'adjustment_amount'  => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'reference_doc_no'   => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
                'reason'             => ['type' => 'TEXT'],
                'certified_by'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'certified_at'       => ['type' => 'DATETIME', 'null' => true],
                'created_at'         => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['obligation_id', 'obligation_item_id'], false, false, 'idx_budget_ob_adj_ob_item');
            $this->forge->addForeignKey('obligation_id', 'budget_obligations', 'id', 'CASCADE', 'CASCADE', 'fk_budget_ob_adj_ob');
            $this->forge->addForeignKey('obligation_item_id', 'budget_obligation_items', 'id', 'CASCADE', 'CASCADE', 'fk_budget_ob_adj_item');
            $this->forge->addForeignKey('certified_by', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_budget_ob_adj_cert');
            $this->forge->createTable('budget_obligation_adjustments', true);
        }

        // 14. budget_disbursement_links
        if (! $this->db->tableExists('budget_disbursement_links')) {
            $this->forge->addField([
                'id'                           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'obligation_id'                => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'obligation_item_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'dv_number'                    => ['type' => 'VARCHAR', 'constraint' => 60],
                'dv_date'                      => ['type' => 'DATE'],
                'payment_type'                 => ['type' => 'ENUM', 'constraint' => ['PARTIAL_PROGRESS', 'FINAL_PAYMENT', 'CASH_ADVANCE', 'LIQUIDATION_ADJUSTMENT', 'RETENTION_RELEASE'], 'default' => 'FINAL_PAYMENT'],
                'gross_dv_amount'              => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'withholding_tax_amount'       => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'other_deductions'             => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'net_amount_paid'              => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'check_or_ada_no'              => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
                'payment_date'                 => ['type' => 'DATE', 'null' => true],
                'dv_status'                    => ['type' => 'ENUM', 'constraint' => ['DV_Draft', 'DV_Approved', 'Paid_Released', 'Cancelled'], 'default' => 'DV_Draft'],
                'release_remaining_obligation' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'created_at'                   => ['type' => 'DATETIME', 'null' => true],
                'updated_at'                   => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['obligation_id', 'dv_status'], false, false, 'idx_budget_dv_ob_status');
            $this->forge->addForeignKey('obligation_id', 'budget_obligations', 'id', 'CASCADE', 'CASCADE', 'fk_budget_dv_ob');
            $this->forge->addForeignKey('obligation_item_id', 'budget_obligation_items', 'id', 'CASCADE', 'CASCADE', 'fk_budget_dv_item');
            $this->forge->createTable('budget_disbursement_links', true);
        }

        // 15. budget_adjustments (Realignments, Augmentations & Supplemental Budgets)
        if (! $this->db->tableExists('budget_adjustments')) {
            $this->forge->addField([
                'id'                        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'fiscal_year_id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'adjustment_type'           => ['type' => 'ENUM', 'constraint' => ['REALIGNMENT', 'AUGMENTATION', 'SUPPLEMENTAL']],
                'source_line_item_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'target_line_item_id'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'expense_class'             => ['type' => 'ENUM', 'constraint' => ['PS', 'MOOE', 'CO', 'FE']],
                'amount'                    => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'ordinance_or_authority_no' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
                'reason'                    => ['type' => 'TEXT'],
                'status'                    => ['type' => 'ENUM', 'constraint' => ['Draft', 'Approved', 'Rejected'], 'default' => 'Draft'],
                'requested_by'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'approved_by'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'approved_at'               => ['type' => 'DATETIME', 'null' => true],
                'created_at'                => ['type' => 'DATETIME', 'null' => true],
                'updated_at'                => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['fiscal_year_id', 'adjustment_type', 'status'], false, false, 'idx_budget_adj_fy_type_status');
            $this->forge->addForeignKey('fiscal_year_id', 'budget_fiscal_years', 'id', 'CASCADE', 'CASCADE', 'fk_budget_adj_fy');
            $this->forge->addForeignKey('source_line_item_id', 'budget_line_items', 'id', 'SET NULL', 'CASCADE', 'fk_budget_adj_src');
            $this->forge->addForeignKey('target_line_item_id', 'budget_line_items', 'id', 'SET NULL', 'CASCADE', 'fk_budget_adj_tgt');
            $this->forge->addForeignKey('requested_by', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_budget_adj_req');
            $this->forge->addForeignKey('approved_by', 'users', 'id', 'SET NULL', 'CASCADE', 'fk_budget_adj_app');
            $this->forge->createTable('budget_adjustments', true);
        }

        // 16. budget_audit_logs (Immutable audit trail)
        if (! $this->db->tableExists('budget_audit_logs')) {
            $this->forge->addField([
                'id'             => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
                'fiscal_year_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'user_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'user_role'      => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
                'action'         => ['type' => 'VARCHAR', 'constraint' => 100],
                'entity_type'    => ['type' => 'VARCHAR', 'constraint' => 80],
                'entity_id'      => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
                'before_json'    => ['type' => 'LONGTEXT', 'null' => true],
                'after_json'     => ['type' => 'LONGTEXT', 'null' => true],
                'ip_address'     => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
                'created_at'     => ['type' => 'DATETIME'],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['fiscal_year_id', 'entity_type', 'entity_id'], false, false, 'idx_budget_audit_entity');
            $this->forge->addKey('created_at', false, false, 'idx_budget_audit_created');
            $this->forge->createTable('budget_audit_logs', true);
        }
    }

    public function down()
    {
        $this->forge->dropTable('budget_audit_logs', true);
        $this->forge->dropTable('budget_adjustments', true);
        $this->forge->dropTable('budget_disbursement_links', true);
        $this->forge->dropTable('budget_obligation_adjustments', true);
        $this->forge->dropTable('budget_obligation_items', true);
        $this->forge->dropTable('budget_obligations', true);
        $this->forge->dropTable('budget_cafoa_sequences', true);
        $this->forge->dropTable('budget_allotments', true);
    }
}
