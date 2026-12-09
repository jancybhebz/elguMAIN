<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateLegMeasureVersionsTable extends Migration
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
            'version_no' => [
                'type'     => 'SMALLINT',
                'unsigned' => true,
                'default'  => 1,
            ],
            'stage' => [
                'type'       => 'ENUM',
                'constraint' => ['Draft', 'Committee_Amended', '2nd_Reading', 'Clean_Copy', 'Final'],
                'default'    => 'Draft',
            ],
            'body_html' => [
                'type' => 'LONGTEXT',
                'null' => true,
            ],
            'file_path' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'remarks' => [
                'type'       => 'VARCHAR',
                'constraint' => 500,
                'null'       => true,
            ],
            'created_by' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['measure_id', 'version_no'], 'uniq_leg_measure_versions_mv');
        $this->forge->addForeignKey('measure_id', 'leg_measures', 'id', 'CASCADE', 'CASCADE', 'fk_leg_versions_measure');
        $this->forge->addForeignKey('created_by', 'users', 'id', 'CASCADE', 'RESTRICT', 'fk_leg_versions_created_by');

        $this->forge->createTable('leg_measure_versions', true, [
            'ENGINE'          => 'InnoDB',
            'DEFAULT CHARSET' => 'utf8mb4',
            'COLLATE'         => 'utf8mb4_unicode_ci',
        ]);
    }

    public function down()
    {
        $this->forge->dropTable('leg_measure_versions', true);
    }
}
