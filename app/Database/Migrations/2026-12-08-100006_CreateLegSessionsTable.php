<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateLegSessionsTable extends Migration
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
            'session_no' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
            ],
            'session_date' => [
                'type' => 'DATE',
            ],
            'type' => [
                'type'       => 'ENUM',
                'constraint' => ['Regular', 'Special'],
                'default'    => 'Regular',
            ],
            'status' => [
                'type'       => 'ENUM',
                'constraint' => ['SCHEDULED', 'IN_SESSION', 'VOTING_OPEN', 'VOTING_LOCKED', 'ADJOURNED'],
                'default'    => 'SCHEDULED',
            ],
            'presiding_officer_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'order_of_business_json' => [
                'type' => 'JSON',
                'null' => true,
            ],
            'minutes_file' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'verification_hash' => [
                'type'       => 'CHAR',
                'constraint' => 64,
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
        $this->forge->addUniqueKey('session_no', 'uniq_leg_sessions_no');
        $this->forge->addKey('session_date', false, false, 'idx_leg_sessions_date');
        $this->forge->addForeignKey('presiding_officer_id', 'users', 'id', 'CASCADE', 'RESTRICT', 'fk_leg_sessions_presiding');

        $this->forge->createTable('leg_sessions', true, [
            'ENGINE'          => 'InnoDB',
            'DEFAULT CHARSET' => 'utf8mb4',
            'COLLATE'         => 'utf8mb4_unicode_ci',
        ]);
    }

    public function down()
    {
        $this->forge->dropTable('leg_sessions', true);
    }
}
