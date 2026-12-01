<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class SeedInitialTdmsWorkflow extends Migration
{
    public function up()
    {
        if ($this->db->table('tdms_workflow_steps')->countAllResults() > 0) {
            return;
        }

        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('tdms_workflow_steps')->insert([
            'step_order' => 1,
            'step_name' => 'Initial review',
            'office_id' => null,
            'role_id' => null,
            'request_type' => null,
            'document_type' => null,
            'allow_approve' => 1,
            'allow_reject' => 1,
            'active' => 1,
            'created_at' => $now,
        ]);
    }

    public function down()
    {
        $this->db->table('tdms_workflow_steps')
            ->where('step_name', 'Initial review')
            ->where('step_order', 1)
            ->where('office_id', null)
            ->where('role_id', null)
            ->where('request_type', null)
            ->where('document_type', null)
            ->delete();
    }
}
