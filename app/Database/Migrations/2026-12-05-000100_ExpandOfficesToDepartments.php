<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class ExpandOfficesToDepartments extends Migration
{
    private const INITIAL_DEPARTMENTS = [
        ['Office of the Municipal Mayor', 'DEPT-MO', 'MO', 'Executive', 'TXN-YYYY-MO-', 'DOC-YYYY-MO-'],
        ['Office of the Municipal Vice Mayor', 'DEPT-VMO', 'VMO', 'Legislative', 'TXN-YYYY-VMO-', 'DOC-YYYY-VMO-'],
        ['Sangguniang Bayan', 'DEPT-SB', 'SB', 'Legislative', 'TXN-YYYY-SB-', 'DOC-YYYY-SB-'],
        ['Municipal Administrator’s Office', 'DEPT-MAO', 'MAO', 'Executive', 'TXN-YYYY-MAO-', 'DOC-YYYY-MAO-'],
        ['Municipal Treasurer’s Office', 'DEPT-MTO', 'MTO', 'Finance', 'TXN-YYYY-MTO-', 'DOC-YYYY-MTO-'],
        ['Municipal Assessor’s Office', 'DEPT-MASO', 'MASO', 'Finance', 'TXN-YYYY-MASO-', 'DOC-YYYY-MASO-'],
        ['Municipal Accounting Office', 'DEPT-MACCO', 'MACCO', 'Finance', 'TXN-YYYY-MACCO-', 'DOC-YYYY-MACCO-'],
        ['Municipal Budget Office', 'DEPT-MBO', 'MBO', 'Finance', 'TXN-YYYY-MBO-', 'DOC-YYYY-MBO-'],
        ['Municipal Planning and Development Office', 'DEPT-MPDO', 'MPDO', 'Technical', 'TXN-YYYY-MPDO-', 'DOC-YYYY-MPDO-'],
        ['Municipal Engineering Office', 'DEPT-MEO', 'MEO', 'Technical', 'TXN-YYYY-MEO-', 'DOC-YYYY-MEO-'],
        ['Municipal Civil Registrar', 'DEPT-MCR', 'MCR', 'Regulatory', 'TXN-YYYY-MCR-', 'DOC-YYYY-MCR-'],
        ['Municipal Health Office', 'DEPT-MHO', 'MHO', 'Social Services', 'TXN-YYYY-MHO-', 'DOC-YYYY-MHO-'],
        ['Municipal Social Welfare and Development Office', 'DEPT-MSWDO', 'MSWDO', 'Social Services', 'TXN-YYYY-MSWDO-', 'DOC-YYYY-MSWDO-'],
        ['Municipal Agriculture Office', 'DEPT-MAGO', 'MAGO', 'Economic', 'TXN-YYYY-MAGO-', 'DOC-YYYY-MAGO-'],
        ['Municipal Environment and Natural Resources Office', 'DEPT-MENRO', 'MENRO', 'Technical', 'TXN-YYYY-MENRO-', 'DOC-YYYY-MENRO-'],
        ['Business Permits and Licensing Office', 'DEPT-BPLO', 'BPLO', 'Regulatory', 'TXN-YYYY-BPLO-', 'DOC-YYYY-BPLO-'],
        ['Local Economic Development and Investment Promotion Office', 'DEPT-LEDIPO', 'LEDIPO', 'Economic', 'TXN-YYYY-LEDIPO-', 'DOC-YYYY-LEDIPO-'],
        ['Market Administration Office', 'DEPT-MARKET', 'MARKET', 'Economic', 'TXN-YYYY-MARKET-', 'DOC-YYYY-MARKET-'],
        ['Human Resource Management Office', 'DEPT-HRMO', 'HRMO', 'Administrative', 'TXN-YYYY-HRMO-', 'DOC-YYYY-HRMO-'],
        ['General Services Office', 'DEPT-GSO', 'GSO', 'Administrative', 'TXN-YYYY-GSO-', 'DOC-YYYY-GSO-'],
        ['Municipal Disaster Risk Reduction and Management Office', 'DEPT-MDRRMO', 'MDRRMO', 'Operations', 'TXN-YYYY-MDRRMO-', 'DOC-YYYY-MDRRMO-'],
        ['Management Information Systems Office', 'DEPT-MISO', 'MISO', 'Administrative', 'TXN-YYYY-MISO-', 'DOC-YYYY-MISO-'],
        ['Public Employment Service Office', 'DEPT-PESO', 'PESO', 'Social Services', 'TXN-YYYY-PESO-', 'DOC-YYYY-PESO-'],
        ['Tourism, Culture and Arts Office', 'DEPT-TCAO', 'TCAO', 'Economic', 'TXN-YYYY-TCAO-', 'DOC-YYYY-TCAO-'],
    ];

    public function up()
    {
        $columns = [
            'department_code'         => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true, 'after' => 'id'],
            'department_abbreviation' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true, 'after' => 'office_name'],
            'parent_office_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true, 'after' => 'department_head_emp_number'],
            'office_classification'   => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true, 'after' => 'parent_office_id'],
            'contact_number'          => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true, 'after' => 'office_classification'],
            'email_address'           => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true, 'after' => 'contact_number'],
            'physical_location'       => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true, 'after' => 'email_address'],
            'txn_number_prefix'       => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true, 'after' => 'physical_location'],
            'doc_number_prefix'       => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true, 'after' => 'txn_number_prefix'],
        ];

        $toAdd = [];
        foreach ($columns as $name => $def) {
            if (! $this->db->fieldExists($name, 'offices')) {
                $toAdd[$name] = $def;
            }
        }
        if ($toAdd !== []) {
            $this->forge->addColumn('offices', $toAdd);
        }

        if (! $this->db->tableExists('office_services')) {
            $this->forge->addField([
                'id'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'office_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'service_name'     => ['type' => 'VARCHAR', 'constraint' => 150],
                'service_code'     => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
                'default_sla_days' => ['type' => 'INT', 'constraint' => 11, 'default' => 5],
                'active'           => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_at'       => ['type' => 'DATETIME', 'null' => true],
                'updated_at'       => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['office_id', 'active'], false, false, 'idx_office_services_office');
            $this->forge->addForeignKey('office_id', 'offices', 'id', 'CASCADE', 'CASCADE', 'fk_office_services_office');
            $this->forge->createTable('office_services', true);
        }

        if (! $this->db->tableExists('office_sequences')) {
            $this->forge->addField([
                'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'office_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'sequence_type' => ['type' => 'VARCHAR', 'constraint' => 10],
                'seq_year'      => ['type' => 'SMALLINT', 'constraint' => 4, 'unsigned' => true],
                'last_number'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 0],
                'updated_at'    => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['office_id', 'sequence_type', 'seq_year'], 'uq_office_sequences_key');
            $this->forge->addForeignKey('office_id', 'offices', 'id', 'CASCADE', 'CASCADE', 'fk_office_sequences_office');
            $this->forge->createTable('office_sequences', true);
        }

        $now = date('Y-m-d H:i:s');
        foreach (self::INITIAL_DEPARTMENTS as [$name, $code, $abbr, $class, $txnPrefix, $docPrefix]) {
            $existing = $this->db->table('offices')->where('office_name', $name)->get()->getRowArray();
            if ($existing === null && $abbr === 'MISO') {
                $existing = $this->db->table('offices')->where('office_name', 'Office of the MISO')->get()->getRowArray();
            }

            $payload = [
                'department_code'         => $code,
                'department_abbreviation' => $abbr,
                'office_classification'   => $class,
                'txn_number_prefix'       => $txnPrefix,
                'doc_number_prefix'       => $docPrefix,
                'updated_at'              => $now,
            ];

            if ($existing !== null) {
                $this->db->table('offices')->where('id', $existing['id'])->update($payload);
            } else {
                $this->db->table('offices')->insert(array_merge($payload, [
                    'office_name' => $name,
                    'status'      => 'active',
                    'created_at'  => $now,
                ]));
            }
        }
    }

    public function down()
    {
        $this->forge->dropTable('office_sequences', true);
        $this->forge->dropTable('office_services', true);

        $dropCols = ['department_code', 'department_abbreviation', 'parent_office_id', 'office_classification', 'contact_number', 'email_address', 'physical_location', 'txn_number_prefix', 'doc_number_prefix'];
        $existing = array_filter($dropCols, fn (string $c): bool => $this->db->fieldExists($c, 'offices'));
        if ($existing !== []) {
            $this->forge->dropColumn('offices', $existing);
        }
    }
}
