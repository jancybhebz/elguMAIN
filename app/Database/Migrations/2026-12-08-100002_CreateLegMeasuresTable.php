<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateLegMeasuresTable extends Migration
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
            'docket_no' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
                'null'       => true,
            ],
            'enacted_no' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
                'null'       => true,
            ],
            'type' => [
                'type'       => 'ENUM',
                'constraint' => ['Ordinance', 'Resolution'],
            ],
            'title' => [
                'type' => 'TEXT',
            ],
            'status' => [
                'type'       => 'ENUM',
                'constraint' => [
                    'DRAFT',
                    'DOCKETED',
                    'FIRST_READING',
                    'IN_COMMITTEE',
                    'CALENDARED_2ND',
                    'SECOND_READING',
                    'THIRD_READING',
                    'ADOPTED',
                    'TRANSMITTED_MAYOR',
                    'MAYOR_APPROVED',
                    'VETOED',
                    'VETO_OVERRIDE_PASSED',
                    'LAPSED_INTO_LAW',
                    'TRANSMITTED_SP',
                    'SP_REVIEWED',
                    'VALID_BY_LAPSE',
                    'POSTING_PERIOD',
                    'ENACTED_EFFECTIVE',
                    'ARCHIVED',
                    'RETURNED_INVALIDATED',
                ],
                'default'    => 'DRAFT',
            ],
            'is_urgent' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
            ],
            'urgency_cert_file' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'is_appropriation' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
            ],
            'is_penal' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
            ],
            'is_tax' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
            ],
            'clean_copy_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'posting_start_date' => [
                'type' => 'DATE',
                'null' => true,
            ],
            'newspaper_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
                'null'       => true,
            ],
            'publication_date' => [
                'type' => 'DATE',
                'null' => true,
            ],
            'effectivity_date' => [
                'type' => 'DATE',
                'null' => true,
            ],
            'superseded_by_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'verification_hash' => [
                'type'       => 'CHAR',
                'constraint' => 64,
                'null'       => true,
            ],
            'short_token' => [
                'type'       => 'VARCHAR',
                'constraint' => 24,
                'null'       => true,
            ],
            'created_by' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'deleted_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('docket_no', 'uniq_leg_measures_docket_no');
        $this->forge->addUniqueKey('enacted_no', 'uniq_leg_measures_enacted_no');
        $this->forge->addUniqueKey('short_token', 'uniq_leg_measures_short_token');
        $this->forge->addKey('type', false, false, 'idx_leg_measures_type');
        $this->forge->addKey('status', false, false, 'idx_leg_measures_status');
        $this->forge->addKey('effectivity_date', false, false, 'idx_leg_measures_effectivity');
        $this->forge->addForeignKey('superseded_by_id', 'leg_measures', 'id', 'CASCADE', 'SET NULL', 'fk_leg_measures_superseded');
        $this->forge->addForeignKey('created_by', 'users', 'id', 'CASCADE', 'RESTRICT', 'fk_leg_measures_created_by');

        $this->forge->createTable('leg_measures', true, [
            'ENGINE'          => 'InnoDB',
            'DEFAULT CHARSET' => 'utf8mb4',
            'COLLATE'         => 'utf8mb4_unicode_ci',
        ]);

        $this->db->query('ALTER TABLE `leg_measures` ADD FULLTEXT INDEX `ft_leg_measures_title` (`title`)');
    }

    public function down()
    {
        $this->forge->dropTable('leg_measures', true);
    }
}
