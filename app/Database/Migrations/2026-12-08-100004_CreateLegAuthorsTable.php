<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateLegAuthorsTable extends Migration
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
            'user_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'role' => [
                'type'       => 'ENUM',
                'constraint' => ['Principal', 'Co-Author', 'Executive_Endorsement'],
                'default'    => 'Principal',
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['measure_id', 'user_id'], 'uniq_leg_authors_measure_user');
        $this->forge->addForeignKey('measure_id', 'leg_measures', 'id', 'CASCADE', 'CASCADE', 'fk_leg_authors_measure');
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'RESTRICT', 'fk_leg_authors_user');

        $this->forge->createTable('leg_authors', true, [
            'ENGINE'          => 'InnoDB',
            'DEFAULT CHARSET' => 'utf8mb4',
            'COLLATE'         => 'utf8mb4_unicode_ci',
        ]);
    }

    public function down()
    {
        $this->forge->dropTable('leg_authors', true);
    }
}
