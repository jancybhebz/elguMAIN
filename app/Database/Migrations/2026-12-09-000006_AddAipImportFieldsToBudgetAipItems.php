<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddAipImportFieldsToBudgetAipItems extends Migration
{
    private const SUB_UNITS = [
        ['Municipal Waterworks System', 'DEPT-WWS', 'WWS', 'Economic', 'TXN-YYYY-WWS-', 'DOC-YYYY-WWS-'],
        ['Local Youth Development Office', 'DEPT-LYDO', 'LYDO', 'Social Services', 'TXN-YYYY-LYDO-', 'DOC-YYYY-LYDO-'],
        ['Bids and Awards Committee', 'DEPT-BAC', 'BAC', 'Administrative', 'TXN-YYYY-BAC-', 'DOC-YYYY-BAC-'],
        ['Municipal Nutrition Action Office', 'DEPT-MNAO', 'MNAO', 'Social Services', 'TXN-YYYY-MNAO-', 'DOC-YYYY-MNAO-'],
        ['Municipal Peace and Order Council', 'DEPT-MPOC', 'MPOC', 'Operations', 'TXN-YYYY-MPOC-', 'DOC-YYYY-MPOC-'],
        ['Office for Senior Citizens Affairs', 'DEPT-OSCA', 'OSCA', 'Social Services', 'TXN-YYYY-OSCA-', 'DOC-YYYY-OSCA-'],
        ['Persons with Disability Affairs Office', 'DEPT-PDAO', 'PDAO', 'Social Services', 'TXN-YYYY-PDAO-', 'DOC-YYYY-PDAO-'],
    ];

    public function up(): void
    {
        if ($this->db->tableExists('budget_aip_items')) {
            $columnsToAdd = [];

            if (! $this->db->fieldExists('expected_output', 'budget_aip_items')) {
                $columnsToAdd['expected_output'] = [
                    'type'  => 'TEXT',
                    'null'  => true,
                    'after' => 'ppa_description',
                ];
            }
            if (! $this->db->fieldExists('start_date', 'budget_aip_items')) {
                $columnsToAdd['start_date'] = [
                    'type'       => 'VARCHAR',
                    'constraint' => 50,
                    'null'       => true,
                    'after'      => 'expected_output',
                ];
            }
            if (! $this->db->fieldExists('completion_date', 'budget_aip_items')) {
                $columnsToAdd['completion_date'] = [
                    'type'       => 'VARCHAR',
                    'constraint' => 50,
                    'null'       => true,
                    'after'      => 'start_date',
                ];
            }
            if (! $this->db->fieldExists('implementing_office_label', 'budget_aip_items')) {
                $columnsToAdd['implementing_office_label'] = [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                    'null'       => true,
                    'after'      => 'department_id',
                ];
            }
            if (! $this->db->fieldExists('funding_source_label', 'budget_aip_items')) {
                $columnsToAdd['funding_source_label'] = [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                    'null'       => true,
                    'after'      => 'funding_source',
                ];
            }
            if (! $this->db->fieldExists('cc_adaptation_amount', 'budget_aip_items')) {
                $columnsToAdd['cc_adaptation_amount'] = [
                    'type'       => 'DECIMAL',
                    'constraint' => '15,2',
                    'default'    => '0.00',
                    'after'      => 'is_climate_change_tagged',
                ];
            }
            if (! $this->db->fieldExists('cc_mitigation_amount', 'budget_aip_items')) {
                $columnsToAdd['cc_mitigation_amount'] = [
                    'type'       => 'DECIMAL',
                    'constraint' => '15,2',
                    'default'    => '0.00',
                    'after'      => 'cc_adaptation_amount',
                ];
            }

            if ($columnsToAdd !== []) {
                $this->forge->addColumn('budget_aip_items', $columnsToAdd);
            }
        }

        if ($this->db->tableExists('offices')) {
            $now = date('Y-m-d H:i:s');
            $hasDeptCode = $this->db->fieldExists('department_code', 'offices');
            $hasAbbr     = $this->db->fieldExists('department_abbreviation', 'offices');
            $hasClass    = $this->db->fieldExists('office_classification', 'offices');
            $hasTxn      = $this->db->fieldExists('txn_number_prefix', 'offices');
            $hasDoc      = $this->db->fieldExists('doc_number_prefix', 'offices');

            foreach (self::SUB_UNITS as [$name, $code, $abbr, $class, $txnPrefix, $docPrefix]) {
                $existing = $this->db->table('offices')->where('office_name', $name)->get()->getRowArray();
                if ($existing === null && $hasAbbr) {
                    $existing = $this->db->table('offices')->where('department_abbreviation', $abbr)->get()->getRowArray();
                }

                if ($existing === null) {
                    $row = [
                        'office_name' => $name,
                        'status'      => 'active',
                        'created_at'  => $now,
                        'updated_at'  => $now,
                    ];
                    if ($hasDeptCode) {
                        $row['department_code'] = $code;
                    }
                    if ($hasAbbr) {
                        $row['department_abbreviation'] = $abbr;
                    }
                    if ($hasClass) {
                        $row['office_classification'] = $class;
                    }
                    if ($hasTxn) {
                        $row['txn_number_prefix'] = $txnPrefix;
                    }
                    if ($hasDoc) {
                        $row['doc_number_prefix'] = $docPrefix;
                    }

                    $this->db->table('offices')->insert($row);
                }
            }
        }
    }

    public function down(): void
    {
        if ($this->db->tableExists('budget_aip_items')) {
            $cols = [
                'expected_output',
                'start_date',
                'completion_date',
                'implementing_office_label',
                'funding_source_label',
                'cc_adaptation_amount',
                'cc_mitigation_amount',
            ];
            foreach ($cols as $col) {
                if ($this->db->fieldExists($col, 'budget_aip_items')) {
                    $this->forge->dropColumn('budget_aip_items', $col);
                }
            }
        }
    }
}
