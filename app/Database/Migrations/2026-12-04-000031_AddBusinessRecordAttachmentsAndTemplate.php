<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Adds template_id to business_records and creates business_record_attachments for case files. */
class AddBusinessRecordAttachmentsAndTemplate extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('business_records') && ! $this->db->fieldExists('template_id', 'business_records')) {
            $this->forge->addColumn('business_records', [
                'template_id' => [
                    'type' => 'BIGINT',
                    'constraint' => 20,
                    'unsigned' => true,
                    'null' => true,
                    'after' => 'issuance_type',
                ],
            ]);
        }

        if (! $this->db->tableExists('business_record_attachments')) {
            $this->forge->addField([
                'id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
                'record_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
                'original_name' => ['type' => 'VARCHAR', 'constraint' => 180],
                'storage_key' => ['type' => 'VARCHAR', 'constraint' => 120],
                'mime_type' => ['type' => 'VARCHAR', 'constraint' => 120],
                'file_size' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'checksum' => ['type' => 'CHAR', 'constraint' => 64],
                'uploaded_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at' => ['type' => 'DATETIME'],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['record_id', 'created_at']);
            $this->forge->addForeignKey('record_id', 'business_records', 'id', 'CASCADE', 'CASCADE');
            $this->forge->addForeignKey('uploaded_by', 'users', 'id', 'SET NULL', 'CASCADE');
            $options = $this->db->DBDriver === 'MySQLi'
                ? ['ENGINE' => 'InnoDB', 'CHARACTER SET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']
                : [];
            $this->forge->createTable('business_record_attachments', true, $options);
        }
    }

    public function down()
    {
        if ($this->db->tableExists('business_record_attachments')) {
            $this->forge->dropTable('business_record_attachments', true);
        }
        if ($this->db->tableExists('business_records') && $this->db->fieldExists('template_id', 'business_records')) {
            $this->forge->dropColumn('business_records', 'template_id');
        }
    }
}
