<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Link Waterworks consumer accounts to the shared CIMS barangay reference. */
class LinkWaterworksBarangays extends Migration
{
    public function up()
    {
        if (! $this->db->fieldExists('barangay_id', 'waterworks_customers')) {
            $this->forge->addColumn('waterworks_customers', [
                'barangay_id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true, 'after' => 'barangay'],
            ]);
            $this->forge->addKey('barangay_id');
            $this->forge->addForeignKey('barangay_id', 'cims_barangays', 'id', 'CASCADE', 'SET NULL');
            $this->forge->processIndexes('waterworks_customers');
        }

        $this->db->query(
            'UPDATE waterworks_customers w JOIN cims_barangays b ON LOWER(TRIM(w.barangay)) = LOWER(TRIM(b.name)) SET w.barangay_id = b.id'
        );
    }

    public function down()
    {
        if ($this->db->fieldExists('barangay_id', 'waterworks_customers')) {
            $this->forge->dropColumn('waterworks_customers', 'barangay_id');
        }
    }
}
