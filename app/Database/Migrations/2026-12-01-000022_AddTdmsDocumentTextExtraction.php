<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddTdmsDocumentTextExtraction extends Migration
{
    public function up()
    {
        $this->forge->addColumn('tdms_documents', [
            'text_extraction_status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'not_requested'],
            'text_extraction_error' => ['type' => 'TEXT', 'null' => true],
            'text_extracted_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('tdms_documents', ['text_extraction_status', 'text_extraction_error', 'text_extracted_at']);
    }
}
