<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Adds issuance_type to business_records for distinguishing permits and certifications. */
class AddBusinessIssuanceType extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('business_records') || $this->db->fieldExists('issuance_type', 'business_records')) {
            return;
        }

        $this->forge->addColumn('business_records', [
            'issuance_type' => [
                'type' => 'VARCHAR',
                'constraint' => 60,
                'null' => true,
                'after' => 'record_type',
            ],
        ]);
    }

    public function down()
    {
        if ($this->db->tableExists('business_records') && $this->db->fieldExists('issuance_type', 'business_records')) {
            $this->forge->dropColumn('business_records', 'issuance_type');
        }
    }
}
