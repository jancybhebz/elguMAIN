<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateLegCommitteesTable extends Migration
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
            'code' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
            ],
            'name' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
            ],
            'chair_user_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'vice_chair_user_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'null'       => true,
            ],
            'is_mandatory' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
            ],
            'is_active' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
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
        $this->forge->addUniqueKey('code', 'uniq_leg_committees_code');
        $this->forge->addUniqueKey('name', 'uniq_leg_committees_name');
        $this->forge->addKey('is_active', false, false, 'idx_leg_committees_active');
        $this->forge->addForeignKey('chair_user_id', 'users', 'id', 'CASCADE', 'SET NULL', 'fk_leg_committees_chair');
        $this->forge->addForeignKey('vice_chair_user_id', 'users', 'id', 'CASCADE', 'SET NULL', 'fk_leg_committees_vice_chair');

        $this->forge->createTable('leg_committees', true, [
            'ENGINE'          => 'InnoDB',
            'DEFAULT CHARSET' => 'utf8mb4',
            'COLLATE'         => 'utf8mb4_unicode_ci',
        ]);
    }

    public function down()
    {
        $this->forge->dropTable('leg_committees', true);
    }
}
