<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateLegTransmittalsTable extends Migration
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
            'measure_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'target' => [
                'type'       => 'ENUM',
                'constraint' => ['Mayor', 'Sangguniang_Panlalawigan'],
            ],
            'date_received' => [
                'type' => 'DATE',
            ],
            'deadline_date' => [
                'type' => 'DATE',
            ],
            'action_taken' => [
                'type'       => 'ENUM',
                'constraint' => [
                    'Pending',
                    'Approved',
                    'Vetoed',
                    'Lapsed_Into_Law',
                    'Declared_Valid',
                    'Returned_Invalidated',
                    'Valid_By_Lapse',
                ],
                'default'    => 'Pending',
            ],
            'date_acted' => [
                'type' => 'DATE',
                'null' => true,
            ],
            'reference_no' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => true,
            ],
            'attachment_file' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'remarks' => [
                'type' => 'TEXT',
                'null' => true,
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
        $this->forge->addUniqueKey(['measure_id', 'target'], 'uniq_leg_transmittals_mt');
        $this->forge->addKey('deadline_date', false, false, 'idx_leg_transmittals_deadline');
        $this->forge->addForeignKey('measure_id', 'leg_measures', 'id', 'CASCADE', 'RESTRICT', 'fk_leg_transmittals_measure');

        $this->forge->createTable('leg_transmittals', true, [
            'ENGINE'          => 'InnoDB',
            'DEFAULT CHARSET' => 'utf8mb4',
            'COLLATE'         => 'utf8mb4_unicode_ci',
        ]);
    }

    public function down()
    {
        $this->forge->dropTable('leg_transmittals', true);
    }
}
