<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddOfficesAndUserOffice extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'office_name' => ['type' => 'VARCHAR', 'constraint' => 150],
            'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('office_name', 'uq_offices_name');
        $this->forge->createTable('offices');

        $this->forge->addColumn('users', [
            'office_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
        ]);
        $this->forge->addKey('office_id', false, false, 'idx_users_office_id');
        $this->forge->processIndexes('users');

        $now = date('Y-m-d H:i:s');
        $this->db->table('offices')->insert([
            'office_name' => 'Office of the MISO',
            'status'      => 'active',
            'created_at'  => $now,
            'updated_at'  => $now,
        ]);
    }

    public function down()
    {
        $this->forge->dropKey('users', 'idx_users_office_id', false);
        $this->forge->dropColumn('users', 'office_id');
        $this->forge->dropTable('offices', true);
    }
}
