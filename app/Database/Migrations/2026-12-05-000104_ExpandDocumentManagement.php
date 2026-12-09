<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class ExpandDocumentManagement extends Migration
{
    public function up()
    {
        $docCols = [
            'document_number'       => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'document_category'     => ['type' => 'VARCHAR', 'constraint' => 80, 'default' => 'Incoming communications'],
            'originating_office_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'receiving_office_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'sender_name'           => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true],
            'recipient_name'        => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true],
            'received_at'           => ['type' => 'DATETIME', 'null' => true],
            'document_date'         => ['type' => 'DATE', 'null' => true],
            'due_date'              => ['type' => 'DATE', 'null' => true],
            'confidentiality_level' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'internal'],
            'document_status'       => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'registered'],
            'custodian_user_id'     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'physical_location'     => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true],
            'keywords'              => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'tags'                  => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'remarks'               => ['type' => 'TEXT', 'null' => true],
            'version_number'        => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 1],
            'deleted_at'            => ['type' => 'DATETIME', 'null' => true],
            'deleted_by'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'deletion_reason'       => ['type' => 'TEXT', 'null' => true],
        ];
        $toAdd = [];
        foreach ($docCols as $col => $def) {
            if (! $this->db->fieldExists($col, 'tdms_documents')) {
                $toAdd[$col] = $def;
            }
        }
        if ($toAdd !== []) {
            $this->forge->addColumn('tdms_documents', $toAdd);
        }

        // Backfill document_number for existing documents
        $existing = $this->db->table('tdms_documents')->where('document_number', null)->get()->getResultArray();
        foreach ($existing as $row) {
            $num = sprintf('DOC-%s-GEN-%06d', date('Y', strtotime((string) ($row['created_at'] ?? 'now'))), (int) $row['id']);
            $this->db->table('tdms_documents')->where('id', $row['id'])->update(['document_number' => $num]);
        }

        if (! $this->db->tableExists('tdms_document_versions')) {
            $this->forge->addField([
                'id'               => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
                'document_id'      => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
                'version_number'   => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
                'original_name'    => ['type' => 'VARCHAR', 'constraint' => 200],
                'storage_key'      => ['type' => 'VARCHAR', 'constraint' => 80],
                'mime_type'        => ['type' => 'VARCHAR', 'constraint' => 100],
                'file_size'        => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
                'checksum'         => ['type' => 'CHAR', 'constraint' => 64],
                'revision_remarks' => ['type' => 'TEXT', 'null' => true],
                'is_current'       => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'uploaded_by'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'       => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['document_id', 'version_number'], false, false, 'idx_tdms_doc_ver');
            $this->forge->addForeignKey('document_id', 'tdms_documents', 'id', 'CASCADE', 'CASCADE', 'fk_tdms_doc_ver');
            $this->forge->createTable('tdms_document_versions', true);
        }

        if (! $this->db->tableExists('tdms_document_routes')) {
            $this->forge->addField([
                'id'               => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
                'document_id'      => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
                'routing_mode'     => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'sequential'],
                'step_order'       => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 1],
                'target_office_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'target_user_id'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'instruction'      => ['type' => 'TEXT', 'null' => true],
                'deadline_at'      => ['type' => 'DATETIME', 'null' => true],
                'status'           => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'pending'],
                'acknowledged_at'  => ['type' => 'DATETIME', 'null' => true],
                'acknowledged_by'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'action_remarks'   => ['type' => 'TEXT', 'null' => true],
                'acted_at'         => ['type' => 'DATETIME', 'null' => true],
                'created_by'       => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'       => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['document_id', 'status'], false, false, 'idx_tdms_doc_routes');
            $this->forge->addForeignKey('document_id', 'tdms_documents', 'id', 'CASCADE', 'CASCADE', 'fk_tdms_doc_routes');
            $this->forge->createTable('tdms_document_routes', true);
        }

        if (! $this->db->tableExists('tdms_document_shares')) {
            $this->forge->addField([
                'id'           => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
                'document_id'  => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
                'office_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'user_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'can_download' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'granted_by'   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'   => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('document_id', false, false, 'idx_tdms_doc_shares');
            $this->forge->addForeignKey('document_id', 'tdms_documents', 'id', 'CASCADE', 'CASCADE', 'fk_tdms_doc_shares');
            $this->forge->createTable('tdms_document_shares', true);
        }

        if (! $this->db->tableExists('tdms_document_links')) {
            $this->forge->addField([
                'id'                  => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
                'document_id'         => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
                'related_document_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
                'created_by'          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'created_at'          => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['document_id', 'related_document_id'], 'uq_tdms_doc_links');
            $this->forge->addForeignKey('document_id', 'tdms_documents', 'id', 'CASCADE', 'CASCADE', 'fk_tdms_doc_link_a');
            $this->forge->addForeignKey('related_document_id', 'tdms_documents', 'id', 'CASCADE', 'CASCADE', 'fk_tdms_doc_link_b');
            $this->forge->createTable('tdms_document_links', true);
        }

        if (! $this->db->tableExists('tdms_document_downloads')) {
            $this->forge->addField([
                'id'             => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
                'document_id'    => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
                'version_number' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 1],
                'user_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
                'ip_address'     => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
                'downloaded_at'  => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('document_id', false, false, 'idx_tdms_doc_dl');
            $this->forge->addForeignKey('document_id', 'tdms_documents', 'id', 'CASCADE', 'CASCADE', 'fk_tdms_doc_dl');
            $this->forge->createTable('tdms_document_downloads', true);
        }
    }

    public function down()
    {
        foreach (['tdms_document_downloads', 'tdms_document_links', 'tdms_document_shares', 'tdms_document_routes', 'tdms_document_versions'] as $t) {
            $this->forge->dropTable($t, true);
        }
    }
}
