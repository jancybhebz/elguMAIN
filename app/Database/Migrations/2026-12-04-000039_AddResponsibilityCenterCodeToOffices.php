<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddResponsibilityCenterCodeToOffices extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('responsibility_center_code', 'offices')) {
            $this->forge->addColumn('offices', [
                'responsibility_center_code' => [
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
        if ($this->db->fieldExists('responsibility_center_code', 'offices')) {
            $this->forge->dropColumn('offices', 'responsibility_center_code');
        }
    }
}
