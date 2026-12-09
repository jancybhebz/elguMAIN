<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddTdmsWorkflowDecisionFlags extends Migration
{
    public function up()
    {
        $this->forge->addColumn('tdms_workflow_steps', [
            'allow_approve' => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 1],
            'allow_reject' => ['type' => 'TINYINT', 'constraint' => 1, 'unsigned' => true, 'default' => 1],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('tdms_workflow_steps', ['allow_approve', 'allow_reject']);
    }
}
