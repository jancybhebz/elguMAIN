<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateBudgetCoreTables extends Migration
{
    public function up()
    {
        // 1. budget_fiscal_years
        if (! $this->db->tableExists('budget_fiscal_years')) {
            $this->forge->addField([
                'id'                        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'fiscal_year'               => ['type' => 'SMALLINT', 'constraint' => 4, 'unsigned' => true],
                'municipality_name'         => ['type' => 'VARCHAR', 'constraint' => 150, 'default' => 'Municipality of Paete'],
                'province_name'             => ['type' => 'VARCHAR', 'constraint' => 150, 'default' => 'Province of Laguna'],
                'income_class'              => ['type' => 'ENUM', 'constraint' => ['1st', '2nd', '3rd', '4th', '5th', '6th'], 'default' => '4th'],
                'prior_year_regular_income' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'prior_year_actual_rpt'     => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'nta_share_amount'          => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'barangay_count'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 9],
                'current_stage'             => ['type' => 'ENUM', 'constraint' => ['Preparation', 'Authorization', 'Review', 'Execution', 'Accountability', 'Closed'], 'default' => 'Preparation'],
                'ordinance_no'              => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
                'ordinance_date'            => ['type' => 'DATE', 'null' => true],
                'sp_submitted_date'         => ['type' => 'DATE', 'null' => true],
                'sp_action_status'          => ['type' => 'ENUM', 'constraint' => ['Pending', 'Operative', 'Operative_In_Part', 'Inoperative'], 'default' => 'Pending'],
                'is_locked'                 => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'created_at'                => ['type' => 'DATETIME', 'null' => true],
                'updated_at'                => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('fiscal_year', 'uq_budget_fiscal_years_year');
            $this->forge->createTable('budget_fiscal_years', true);
        }

        // 1b. budget_cap_settings (statutory cap & floor defaults)
        if (! $this->db->tableExists('budget_cap_settings')) {
            $this->forge->addField([
                'id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'fiscal_year_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'cap_code'        => ['type' => 'VARCHAR', 'constraint' => 50],
                'cap_name'        => ['type' => 'VARCHAR', 'constraint' => 150],
                'rule_type'       => ['type' => 'ENUM', 'constraint' => ['CEILING', 'FLOOR', 'FIXED_PER_UNIT'], 'default' => 'CEILING'],
                'threshold_value' => ['type' => 'DECIMAL', 'constraint' => '12,4', 'default' => '0.0000'],
                'legal_basis'     => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'is_active'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_at'      => ['type' => 'DATETIME', 'null' => true],
                'updated_at'      => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['fiscal_year_id', 'cap_code'], 'uq_budget_cap_settings_fy_code');
            $this->forge->addForeignKey('fiscal_year_id', 'budget_fiscal_years', 'id', 'CASCADE', 'CASCADE', 'fk_budget_cap_settings_fy');
            $this->forge->createTable('budget_cap_settings', true);
        }

        // 2. budget_aip_items
        if (! $this->db->tableExists('budget_aip_items')) {
            $this->forge->addField([
                'id'                       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'fiscal_year_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'department_id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'aip_reference_code'       => ['type' => 'VARCHAR', 'constraint' => 50],
                'sector_code'              => ['type' => 'ENUM', 'constraint' => ['1000', '3000', '8000', '9000']],
                'ppa_description'          => ['type' => 'TEXT'],
                'funding_source'           => ['type' => 'ENUM', 'constraint' => ['GF', '20_DF', 'LDRRMF', 'SEF', 'TF'], 'default' => 'GF'],
                'ppa_type'                 => ['type' => 'ENUM', 'constraint' => ['PROGRAM', 'PROJECT', 'ACTIVITY'], 'default' => 'ACTIVITY'],
                'parent_aip_id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'aip_ps_ceiling'           => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'aip_mooe_ceiling'         => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'aip_co_ceiling'           => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'aip_total_amount'         => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'is_gad_tagged'            => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'gad_attributed_amount'    => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'is_climate_change_tagged' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'cc_typology_code'         => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
                'sb_aip_resolution_no'     => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
                'created_at'               => ['type' => 'DATETIME', 'null' => true],
                'updated_at'               => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('aip_reference_code', false, false, 'idx_budget_aip_ref_code');
            $this->forge->addKey(['fiscal_year_id', 'department_id'], false, false, 'idx_budget_aip_fy_dept');
            $this->forge->addForeignKey('fiscal_year_id', 'budget_fiscal_years', 'id', 'CASCADE', 'CASCADE', 'fk_budget_aip_fy');
            $this->forge->addForeignKey('department_id', 'offices', 'id', 'RESTRICT', 'CASCADE', 'fk_budget_aip_dept');
            $this->forge->addForeignKey('parent_aip_id', 'budget_aip_items', 'id', 'SET NULL', 'CASCADE', 'fk_budget_aip_parent');
            $this->forge->createTable('budget_aip_items', true);
        }

        // 3. budget_account_codes
        if (! $this->db->tableExists('budget_account_codes')) {
            $this->forge->addField([
                'id'                  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'uacs_object_code'    => ['type' => 'VARCHAR', 'constraint' => 30],
                'account_title'       => ['type' => 'VARCHAR', 'constraint' => 200],
                'expense_class'       => ['type' => 'ENUM', 'constraint' => ['PS', 'MOOE', 'CO', 'FE']],
                'major_account_group' => ['type' => 'VARCHAR', 'constraint' => 150],
                'is_spa_eligible'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'is_waived_ps'        => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'is_20df_prohibited'  => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'is_active'           => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_at'          => ['type' => 'DATETIME', 'null' => true],
                'updated_at'          => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('uacs_object_code', 'uq_budget_uacs_code');
            $this->forge->addKey('expense_class', false, false, 'idx_budget_uacs_class');
            $this->forge->createTable('budget_account_codes', true);
        }

        // 4. budget_proposals
        if (! $this->db->tableExists('budget_proposals')) {
            $this->forge->addField([
                'id'                     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'fiscal_year_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'department_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'proposal_type'          => ['type' => 'ENUM', 'constraint' => ['ANNUAL', 'SUPPLEMENTAL'], 'default' => 'ANNUAL'],
                'supplemental_no'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'status'                 => ['type' => 'ENUM', 'constraint' => ['Draft', 'Submitted_To_LFC', 'LFC_Evaluated', 'Executive_Approved', 'SB_Enacted', 'SP_Operative'], 'default' => 'Draft'],
                'submitted_at'           => ['type' => 'DATETIME', 'null' => true],
                'lfc_evaluated_at'       => ['type' => 'DATETIME', 'null' => true],
                'mandate'                => ['type' => 'TEXT', 'null' => true],
                'vision'                 => ['type' => 'TEXT', 'null' => true],
                'mission'                => ['type' => 'TEXT', 'null' => true],
                'organizational_outcome' => ['type' => 'TEXT', 'null' => true],
                'created_at'             => ['type' => 'DATETIME', 'null' => true],
                'updated_at'             => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['fiscal_year_id', 'department_id'], false, false, 'idx_budget_proposals_fy_dept');
            $this->forge->addForeignKey('fiscal_year_id', 'budget_fiscal_years', 'id', 'CASCADE', 'CASCADE', 'fk_budget_proposals_fy');
            $this->forge->addForeignKey('department_id', 'offices', 'id', 'RESTRICT', 'CASCADE', 'fk_budget_proposals_dept');
            $this->forge->createTable('budget_proposals', true);
        }

        // 5. budget_mfo_targets (LBP Form 4)
        if (! $this->db->tableExists('budget_mfo_targets')) {
            $this->forge->addField([
                'id'                    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'proposal_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'aip_item_id'           => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'mfo_code'              => ['type' => 'VARCHAR', 'constraint' => 50],
                'mfo_description'       => ['type' => 'TEXT'],
                'performance_indicator' => ['type' => 'TEXT'],
                'past_year_target'      => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'past_year_actual'      => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'current_year_target'   => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'budget_year_target'    => ['type' => 'VARCHAR', 'constraint' => 150],
                'status'                => ['type' => 'ENUM', 'constraint' => ['Draft', 'MPDC_Verified', 'LFC_Reviewed', 'SB_Approved'], 'default' => 'Draft'],
                'created_at'            => ['type' => 'DATETIME', 'null' => true],
                'updated_at'            => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['proposal_id', 'aip_item_id'], false, false, 'idx_budget_mfo_prop_aip');
            $this->forge->addForeignKey('proposal_id', 'budget_proposals', 'id', 'CASCADE', 'CASCADE', 'fk_budget_mfo_proposal');
            $this->forge->addForeignKey('aip_item_id', 'budget_aip_items', 'id', 'RESTRICT', 'CASCADE', 'fk_budget_mfo_aip');
            $this->forge->createTable('budget_mfo_targets', true);
        }

        // 6. budget_line_items (Unified Bridge for LBP Forms 2, 2-A & 4)
        if (! $this->db->tableExists('budget_line_items')) {
            $this->forge->addField([
                'id'                       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'proposal_id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'aip_item_id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'mfo_target_id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'account_code_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'is_spa_item'              => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'spa_category'             => ['type' => 'ENUM', 'constraint' => ['20_DF', 'LDRRMF_QRF', 'LDRRMF_MITIGATION', 'AID_BARANGAY', 'DEBT_SERVICE', 'SC_PWD', 'LCPC', 'OTHER_SPA'], 'null' => true],
                'past_year_actual'         => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'current_year_sem1_actual' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'current_year_sem2_estimate' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'budget_year_proposed'     => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'lfc_recommended'          => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'sb_approved'              => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'is_sp_disallowed'         => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'is_discretionary'         => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'justification_notes'      => ['type' => 'TEXT', 'null' => true],
                'created_at'               => ['type' => 'DATETIME', 'null' => true],
                'updated_at'               => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['proposal_id', 'is_spa_item'], false, false, 'idx_budget_line_prop_spa');
            $this->forge->addForeignKey('proposal_id', 'budget_proposals', 'id', 'CASCADE', 'CASCADE', 'fk_budget_line_proposal');
            $this->forge->addForeignKey('aip_item_id', 'budget_aip_items', 'id', 'SET NULL', 'CASCADE', 'fk_budget_line_aip');
            $this->forge->addForeignKey('mfo_target_id', 'budget_mfo_targets', 'id', 'SET NULL', 'CASCADE', 'fk_budget_line_mfo');
            $this->forge->addForeignKey('account_code_id', 'budget_account_codes', 'id', 'RESTRICT', 'CASCADE', 'fk_budget_line_account');
            $this->forge->createTable('budget_line_items', true);
        }

        // 7. budget_plantilla (LBP Forms 3 & 3-A)
        if (! $this->db->tableExists('budget_plantilla')) {
            $this->forge->addField([
                'id'                     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'fiscal_year_id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'department_id'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'item_no_old'            => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
                'item_no_new'            => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
                'position_title'         => ['type' => 'VARCHAR', 'constraint' => 150],
                'incumbent_name'         => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'current_sg'             => ['type' => 'TINYINT', 'constraint' => 3, 'unsigned' => true, 'default' => 1],
                'current_step'           => ['type' => 'TINYINT', 'constraint' => 2, 'unsigned' => true, 'default' => 1],
                'current_annual_salary'  => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'proposed_sg'            => ['type' => 'TINYINT', 'constraint' => 3, 'unsigned' => true, 'default' => 1],
                'proposed_step'          => ['type' => 'TINYINT', 'constraint' => 2, 'unsigned' => true, 'default' => 1],
                'proposed_annual_salary' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'pera'                   => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'ra'                     => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'ta'                     => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'clothing_allowance'     => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'mid_year_bonus'         => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'year_end_bonus'         => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'cash_gift'              => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'pei'                    => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'gsis_share'             => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'pagibig_share'          => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'philhealth_share'       => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'ecc_share'              => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'total_ps_cost'          => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'is_waived_ps'           => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
                'created_at'             => ['type' => 'DATETIME', 'null' => true],
                'updated_at'             => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['fiscal_year_id', 'department_id'], false, false, 'idx_budget_plantilla_fy_dept');
            $this->forge->addForeignKey('fiscal_year_id', 'budget_fiscal_years', 'id', 'CASCADE', 'CASCADE', 'fk_budget_plantilla_fy');
            $this->forge->addForeignKey('department_id', 'offices', 'id', 'RESTRICT', 'CASCADE', 'fk_budget_plantilla_dept');
            $this->forge->createTable('budget_plantilla', true);
        }

        // 8. budget_indebtedness (LBP Form 5)
        if (! $this->db->tableExists('budget_indebtedness')) {
            $this->forge->addField([
                'id'                          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'fiscal_year_id'              => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'creditor'                    => ['type' => 'VARCHAR', 'constraint' => 180],
                'date_contracted'             => ['type' => 'DATE'],
                'term_years'                  => ['type' => 'SMALLINT', 'constraint' => 4, 'unsigned' => true],
                'principal_amount'            => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'purpose'                     => ['type' => 'TEXT'],
                'prev_paid_principal'         => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'prev_paid_interest'          => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'due_principal'               => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'due_interest'                => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'remaining_principal_balance' => ['type' => 'DECIMAL', 'constraint' => '15,2', 'default' => '0.00'],
                'created_at'                  => ['type' => 'DATETIME', 'null' => true],
                'updated_at'                  => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('fiscal_year_id', false, false, 'idx_budget_debt_fy');
            $this->forge->addForeignKey('fiscal_year_id', 'budget_fiscal_years', 'id', 'CASCADE', 'CASCADE', 'fk_budget_debt_fy');
            $this->forge->createTable('budget_indebtedness', true);
        }
    }

    public function down()
    {
        $this->forge->dropTable('budget_indebtedness', true);
        $this->forge->dropTable('budget_plantilla', true);
        $this->forge->dropTable('budget_line_items', true);
        $this->forge->dropTable('budget_mfo_targets', true);
        $this->forge->dropTable('budget_proposals', true);
        $this->forge->dropTable('budget_account_codes', true);
        $this->forge->dropTable('budget_aip_items', true);
        $this->forge->dropTable('budget_cap_settings', true);
        $this->forge->dropTable('budget_fiscal_years', true);
    }
}
