<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddRequestTypeToTdmsWorkflow extends Migration
{
    public function up()
    {
        $this->forge->addColumn('tdms_workflow_steps', [
            'request_type' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true, 'after' => 'role_id'],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('tdms_workflow_steps', 'request_type');
    }
}
