<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddDepartmentHeadToOffices extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('department_head_emp_number', 'offices')) {
            $this->forge->addColumn('offices', [
                'department_head_emp_number' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 50,
                    'null'       => true,
                    'after'      => 'office_name',
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->fieldExists('department_head_emp_number', 'offices')) {
            $this->forge->dropColumn('offices', 'department_head_emp_number');
        }
    }
}
