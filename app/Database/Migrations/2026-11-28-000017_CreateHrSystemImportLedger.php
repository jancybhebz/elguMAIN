<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateHrSystemImportLedger extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'source_table' => ['type' => 'VARCHAR', 'constraint' => 128],
            'status' => ['type' => 'VARCHAR', 'constraint' => 20],
            'row_count' => ['type' => 'BIGINT', 'unsigned' => true, 'default' => 0],
            'started_at' => ['type' => 'DATETIME', 'null' => true],
            'completed_at' => ['type' => 'DATETIME', 'null' => true],
            'error_message' => ['type' => 'TEXT', 'null' => true],
        ]);
        $this->forge->addKey('source_table', true);
        $this->forge->createTable('hr_system_import_tables');
    }

    public function down()
    {
        $this->forge->dropTable('hr_system_import_tables', true);
    }
}
