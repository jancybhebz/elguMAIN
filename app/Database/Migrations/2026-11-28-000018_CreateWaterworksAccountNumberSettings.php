<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateWaterworksAccountNumberSettings extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'TINYINT', 'constraint' => 3, 'unsigned' => true],
            'format' => ['type' => 'VARCHAR', 'constraint' => 255],
            'next_series' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'updated_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('waterworks_account_number_settings', true, ['ENGINE' => 'InnoDB', 'CHARACTER SET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);
        $this->db->table('waterworks_account_number_settings')->insert([
            'id' => 1, 'format' => 'W{Barangay ID}{Area}SERIES', 'next_series' => 1, 'updated_at' => gmdate('Y-m-d H:i:s'),
        ]);
    }

    public function down()
    {
        $this->forge->dropTable('waterworks_account_number_settings', true);
    }
}
