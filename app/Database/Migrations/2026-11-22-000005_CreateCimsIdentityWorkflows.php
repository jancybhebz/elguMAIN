<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateCimsIdentityWorkflows extends Migration
{
    private array $tables = [
        'cims_citizen_merges', 'cims_citizen_aliases', 'cims_duplicate_cases', 'cims_citizen_relationships',
        'cims_citizen_identifications', 'cims_documents', 'cims_verification_requests',
    ];

    public function up()
    {
        $this->create('cims_verification_requests', [
            'id' => $this->id(), 'subject_type' => ['type' => 'VARCHAR', 'constraint' => 30], 'subject_id' => $this->refId(),
            'request_type' => ['type' => 'VARCHAR', 'constraint' => 40], 'status' => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'pending'],
            'submitted_by' => $this->userId(true), 'assigned_to' => $this->userId(true), 'decided_by' => $this->userId(true),
            'decision' => ['type' => 'VARCHAR', 'constraint' => 24, 'null' => true], 'remarks' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'decided_at' => $this->datetime(true), 'created_at' => $this->datetime(), 'updated_at' => $this->datetime(true),
        ], [['status', 'created_at'], ['subject_type', 'subject_id', 'status']], [
            ['submitted_by', 'users', 'id', 'SET NULL'], ['assigned_to', 'users', 'id', 'SET NULL'], ['decided_by', 'users', 'id', 'SET NULL'],
        ]);

        $this->create('cims_documents', [
            'id' => $this->id(), 'citizen_id' => $this->refId(true), 'household_id' => $this->refId(true),
            'document_type' => ['type' => 'VARCHAR', 'constraint' => 50], 'storage_key' => ['type' => 'VARCHAR', 'constraint' => 180],
            'original_name' => ['type' => 'VARCHAR', 'constraint' => 180], 'mime_type' => ['type' => 'VARCHAR', 'constraint' => 100],
            'file_size' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true], 'checksum' => ['type' => 'CHAR', 'constraint' => 64],
            'scan_status' => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'pending'],
            'review_status' => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'pending'],
            'uploaded_by' => $this->userId(), 'reviewed_by' => $this->userId(true), 'reviewed_at' => $this->datetime(true),
            'expires_at' => $this->datetime(true), 'created_at' => $this->datetime(),
        ], [['citizen_id', 'document_type', 'review_status'], ['household_id', 'document_type']], [
            ['citizen_id', 'cims_citizens', 'id', 'CASCADE'], ['household_id', 'cims_households', 'id', 'CASCADE'],
            ['uploaded_by', 'users', 'id', 'RESTRICT'], ['reviewed_by', 'users', 'id', 'SET NULL'],
        ], [['storage_key']]);

        $this->create('cims_citizen_identifications', [
            'id' => $this->id(), 'citizen_id' => $this->refId(), 'id_type' => ['type' => 'VARCHAR', 'constraint' => 40],
            'encrypted_identifier' => ['type' => 'TEXT', 'null' => true], 'identifier_hash' => ['type' => 'CHAR', 'constraint' => 64, 'null' => true],
            'document_id' => $this->refId(true), 'issued_at' => $this->datetime(true), 'expires_at' => $this->datetime(true),
            'verification_status' => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'unverified'],
            'verified_by' => $this->userId(true), 'verified_at' => $this->datetime(true), 'created_at' => $this->datetime(),
        ], [['citizen_id', 'verification_status'], ['identifier_hash']], [
            ['citizen_id', 'cims_citizens', 'id', 'CASCADE'], ['document_id', 'cims_documents', 'id', 'SET NULL'],
            ['verified_by', 'users', 'id', 'SET NULL'],
        ]);

        $this->create('cims_citizen_relationships', [
            'id' => $this->id(), 'citizen_id' => $this->refId(), 'related_citizen_id' => $this->refId(),
            'relationship_type' => ['type' => 'VARCHAR', 'constraint' => 30],
            'verification_status' => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'unverified'],
            'evidence_document_id' => $this->refId(true), 'effective_from' => ['type' => 'DATE'], 'effective_to' => ['type' => 'DATE', 'null' => true],
            'created_by' => $this->userId(), 'verified_by' => $this->userId(true), 'verified_at' => $this->datetime(true), 'created_at' => $this->datetime(),
        ], [['citizen_id', 'relationship_type', 'effective_to'], ['related_citizen_id', 'relationship_type', 'effective_to']], [
            ['citizen_id', 'cims_citizens', 'id', 'CASCADE'], ['related_citizen_id', 'cims_citizens', 'id', 'CASCADE'],
            ['evidence_document_id', 'cims_documents', 'id', 'SET NULL'], ['created_by', 'users', 'id', 'RESTRICT'], ['verified_by', 'users', 'id', 'SET NULL'],
        ]);

        $this->create('cims_duplicate_cases', [
            'id' => $this->id(), 'citizen_id' => $this->refId(), 'candidate_citizen_id' => $this->refId(),
            'score' => ['type' => 'DECIMAL', 'constraint' => '5,2'], 'reasons_json' => ['type' => 'TEXT'],
            'status' => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'open'],
            'reviewed_by' => $this->userId(true), 'review_note' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'reviewed_at' => $this->datetime(true), 'created_at' => $this->datetime(),
        ], [['status', 'score'], ['citizen_id', 'candidate_citizen_id', 'status']], [
            ['citizen_id', 'cims_citizens', 'id', 'CASCADE'], ['candidate_citizen_id', 'cims_citizens', 'id', 'CASCADE'],
            ['reviewed_by', 'users', 'id', 'SET NULL'],
        ], [['citizen_id', 'candidate_citizen_id']]);

        $this->create('cims_citizen_aliases', [
            'id' => $this->id(), 'citizen_id' => $this->refId(), 'alias_type' => ['type' => 'VARCHAR', 'constraint' => 30],
            'alias_value' => ['type' => 'VARCHAR', 'constraint' => 100], 'origin' => ['type' => 'VARCHAR', 'constraint' => 40],
            'created_by' => $this->userId(true), 'created_at' => $this->datetime(),
        ], [['citizen_id', 'alias_type']], [
            ['citizen_id', 'cims_citizens', 'id', 'CASCADE'], ['created_by', 'users', 'id', 'SET NULL'],
        ], [['alias_type', 'alias_value']]);

        $this->create('cims_citizen_merges', [
            'id' => $this->id(), 'surviving_id' => $this->refId(), 'merged_id' => $this->refId(),
            'requested_by' => $this->userId(), 'approved_by' => $this->userId(true), 'executed_by' => $this->userId(true),
            'status' => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'pending'],
            'merge_snapshot_encrypted' => ['type' => 'TEXT', 'null' => true], 'review_note' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'approved_at' => $this->datetime(true), 'executed_at' => $this->datetime(true), 'created_at' => $this->datetime(),
        ], [['status', 'created_at'], ['surviving_id', 'merged_id']], [
            ['surviving_id', 'cims_citizens', 'id', 'RESTRICT'], ['merged_id', 'cims_citizens', 'id', 'RESTRICT'],
            ['requested_by', 'users', 'id', 'RESTRICT'], ['approved_by', 'users', 'id', 'SET NULL'], ['executed_by', 'users', 'id', 'SET NULL'],
        ], [['merged_id']]);
    }

    public function down()
    {
        foreach ($this->tables as $table) {
            if ($this->db->table($table)->countAllResults() > 0) {
                throw new \RuntimeException('CIMS Phase 2 rollback refused because ' . $table . ' contains data. Use an approved backup/reconciliation procedure instead.');
            }
        }
        foreach ($this->tables as $table) {
            $this->forge->dropTable($table, true);
        }
    }

    private function create(string $table, array $fields, array $indexes = [], array $foreignKeys = [], array $unique = []): void
    {
        $this->forge->addField($fields);
        $this->forge->addKey('id', true);
        foreach ($indexes as $index) {
            $this->forge->addKey($index);
        }
        foreach ($unique as $index) {
            $key = 'uq_' . substr($table, 0, 30) . '_' . substr(hash('sha1', $table . ':' . implode(':', $index)), 0, 10);
            $this->forge->addUniqueKey($index, $key);
        }
        foreach ($foreignKeys as [$column, $refTable, $refColumn, $onDelete]) {
            $this->forge->addForeignKey($column, $refTable, $refColumn, $onDelete, 'CASCADE');
        }
        $options = $this->db->DBDriver === 'MySQLi'
            ? ['ENGINE' => 'InnoDB', 'CHARACTER SET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']
            : [];
        $this->forge->createTable($table, true, $options);
    }

    private function id(): array
    {
        return ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true];
    }

    private function refId(bool $nullable = false): array
    {
        return ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => $nullable];
    }

    private function userId(bool $nullable = false): array
    {
        return ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => $nullable];
    }

    private function datetime(bool $nullable = false): array
    {
        return ['type' => 'DATETIME', 'null' => $nullable];
    }
}
