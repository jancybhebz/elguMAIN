<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Managed Waterworks service areas scoped to barangays. */
class CreateWaterworksAreas extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'barangay_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'name' => ['type' => 'VARCHAR', 'constraint' => 180],
            'created_at' => ['type' => 'DATETIME'],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('barangay_id');
        $this->forge->addUniqueKey(['barangay_id', 'name'], 'uq_waterworks_areas_barangay_name');
        $this->forge->addForeignKey('barangay_id', 'cims_barangays', 'id', 'CASCADE', 'RESTRICT', 'fk_waterworks_areas_barangay');
        $options = $this->db->DBDriver === 'MySQLi'
            ? ['ENGINE' => 'InnoDB', 'CHARACTER SET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']
            : [];
        $this->forge->createTable('waterworks_areas', true, $options);

        if (! $this->db->fieldExists('area_id', 'waterworks_customers')) {
            $this->forge->addColumn('waterworks_customers', [
                'area_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true, 'after' => 'barangay_id'],
            ]);
            $this->forge->addKey('area_id', false, false, 'idx_waterworks_customers_area');
            $this->forge->addForeignKey('area_id', 'waterworks_areas', 'id', 'CASCADE', 'RESTRICT', 'fk_waterworks_customers_area');
            $this->forge->processIndexes('waterworks_customers');
        }

        // Preserve matched legacy addresses by creating an Area for each distinct
        // Purok within its existing barangay, then linking the source accounts.
        $now = gmdate('Y-m-d H:i:s');
        $this->db->query(
            'INSERT IGNORE INTO waterworks_areas (barangay_id, name, created_at) '
            . 'SELECT w.barangay_id, TRIM(w.purok), ? FROM waterworks_customers w '
            . 'WHERE w.barangay_id IS NOT NULL AND TRIM(w.purok) <> \'\' GROUP BY w.barangay_id, TRIM(w.purok)',
            [$now]
        );
        $this->db->query(
            'UPDATE waterworks_customers w JOIN waterworks_areas a '
            . 'ON a.barangay_id = w.barangay_id AND LOWER(TRIM(a.name)) = LOWER(TRIM(w.purok)) '
            . 'SET w.area_id = a.id WHERE w.area_id IS NULL AND w.barangay_id IS NOT NULL'
        );
    }

    public function down()
    {
        if ($this->db->fieldExists('area_id', 'waterworks_customers')) {
            $this->forge->dropForeignKey('waterworks_customers', 'fk_waterworks_customers_area');
            $this->forge->dropColumn('waterworks_customers', 'area_id');
        }
        $this->forge->dropTable('waterworks_areas', true);
    }
}
