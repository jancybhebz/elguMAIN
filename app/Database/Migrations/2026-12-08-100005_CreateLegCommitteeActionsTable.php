<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateLegCommitteeActionsTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 11,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'report_no' => [
                'type'       => 'VARCHAR',
                'constraint' => 40,
                'null'       => true,
            ],
            'measure_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'committee_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'referral_date' => [
                'type' => 'DATE',
            ],
            'hearing_date' => [
                'type' => 'DATE',
                'null' => true,
            ],
            'hearing_venue' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
            ],
            'recommendation' => [
                'type'       => 'ENUM',
                'constraint' => ['Pending', 'Approve', 'Amend', 'Archive'],
                'default'    => 'Pending',
            ],
            'report_file' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'remarks' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'submitted_by' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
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
        $this->forge->addUniqueKey('report_no', 'uniq_leg_committee_actions_report_no');
        $this->forge->addKey('hearing_date', false, false, 'idx_leg_committee_actions_hearing');
        $this->forge->addForeignKey('measure_id', 'leg_measures', 'id', 'CASCADE', 'CASCADE', 'fk_leg_ca_measure');
        $this->forge->addForeignKey('committee_id', 'leg_committees', 'id', 'CASCADE', 'RESTRICT', 'fk_leg_ca_committee');
        $this->forge->addForeignKey('submitted_by', 'users', 'id', 'CASCADE', 'SET NULL', 'fk_leg_ca_submitted_by');

        $this->forge->createTable('leg_committee_actions', true, [
            'ENGINE'          => 'InnoDB',
            'DEFAULT CHARSET' => 'utf8mb4',
            'COLLATE'         => 'utf8mb4_unicode_ci',
        ]);
    }

    public function down()
    {
        $this->forge->dropTable('leg_committee_actions', true);
    }
}
