<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddEmpNumberToUsers extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('emp_number', 'users')) {
            $this->forge->addColumn('users', [
                'emp_number' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 50,
                    'null'       => true,
                    'after'      => 'fullname',
                ],
            ]);
            $this->forge->addKey('emp_number', false, false, 'idx_users_emp_number');
            $this->forge->processIndexes('users');
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('emp_number', 'users')) {
            $this->forge->dropKey('users', 'idx_users_emp_number', false);
            $this->forge->dropColumn('users', 'emp_number');
        }
    }
}
