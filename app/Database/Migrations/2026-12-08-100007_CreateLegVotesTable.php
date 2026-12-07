<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateLegVotesTable extends Migration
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
            'session_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'measure_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'reading_stage' => [
                'type'       => 'ENUM',
                'constraint' => ['2nd', '3rd', 'Veto_Override'],
                'default'    => '3rd',
            ],
            'user_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'vote' => [
                'type'       => 'ENUM',
                'constraint' => ['Yes', 'No', 'Abstain', 'Absent'],
            ],
            'is_tie_breaker' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
            ],
            'is_locked' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
            ],
            'recorded_by' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['session_id', 'measure_id', 'reading_stage', 'user_id'], 'uniq_leg_votes_smru');
        $this->forge->addForeignKey('session_id', 'leg_sessions', 'id', 'CASCADE', 'RESTRICT', 'fk_leg_votes_session');
        $this->forge->addForeignKey('measure_id', 'leg_measures', 'id', 'CASCADE', 'RESTRICT', 'fk_leg_votes_measure');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'RESTRICT', 'fk_leg_votes_user');
        $this->forge->addForeignKey('recorded_by', 'users', 'id', 'CASCADE', 'RESTRICT', 'fk_leg_votes_recorded_by');

        $this->forge->createTable('leg_votes', true, [
            'ENGINE'          => 'InnoDB',
            'DEFAULT CHARSET' => 'utf8mb4',
            'COLLATE'         => 'utf8mb4_unicode_ci',
        ]);
    }

    public function down()
    {
        $this->forge->dropTable('leg_votes', true);
    }
}
