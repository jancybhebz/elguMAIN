<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Preserve full imported nature-of-business descriptions. */
class ExpandBusinessNatureOfBusiness extends Migration
{
    public function up()
    {
        if ($this->db->fieldExists('nature_of_business', 'business_establishments')) {
            $this->forge->modifyColumn('business_establishments', [
                'nature_of_business' => ['type' => 'VARCHAR', 'constraint' => 2000, 'null' => true],
            ]);
        }
    }

    public function down()
    {
        if (! $this->db->fieldExists('nature_of_business', 'business_establishments')) return;
        $tooLong = $this->db->table('business_establishments')->where('nature_of_business IS NOT NULL', null, false)->where('CHAR_LENGTH(nature_of_business) >', 255, false)->countAllResults();
        if ($tooLong > 0) throw new \RuntimeException('Business nature rollback refused because records contain descriptions longer than 255 characters.');
        $this->forge->modifyColumn('business_establishments', [
            'nature_of_business' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
        ]);
    }
}
