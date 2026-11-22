<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Additive import and CBMS workspaces for the replacement registry UI. */
class CreateCimsRegistryTools extends Migration
{
    private array $tables = ['cims_cbms_observations', 'cims_cbms_rounds', 'cims_import_rows', 'cims_import_batches'];

    public function up()
    {
        $this->create('cims_import_batches', [
            'id' => $this->id(), 'original_name' => ['type' => 'VARCHAR', 'constraint' => 255],
            'sha256' => ['type' => 'CHAR', 'constraint' => 64], 'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'staged'],
            'row_count' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 0],
            'valid_count' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 0],
            'invalid_count' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 0],
            'created_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true], 'created_at' => ['type' => 'DATETIME'],
            'posted_at' => ['type' => 'DATETIME', 'null' => true],
        ], [['status', 'created_at'], ['sha256']], [['created_by', 'users', 'id', 'RESTRICT']]);

        $this->create('cims_import_rows', [
            'id' => $this->id(), 'batch_id' => $this->refId(), 'row_number' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'row_json' => ['type' => 'TEXT'], 'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'valid'],
            'error_message' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true], 'citizen_id' => $this->refId(true),
            'created_at' => ['type' => 'DATETIME'],
        ], [['batch_id', 'status'], ['citizen_id']], [['batch_id', 'cims_import_batches', 'id', 'CASCADE'], ['citizen_id', 'cims_citizens', 'id', 'SET NULL']], [['batch_id', 'row_number']]);

        $this->create('cims_cbms_rounds', [
            'id' => $this->id(), 'round_code' => ['type' => 'VARCHAR', 'constraint' => 40], 'name' => ['type' => 'VARCHAR', 'constraint' => 160],
            'collection_date' => ['type' => 'DATE', 'null' => true], 'barangay_id' => $this->refId(true),
            'source' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true], 'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'open'],
            'created_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true], 'created_at' => ['type' => 'DATETIME'],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ], [['collection_date'], ['barangay_id', 'status']], [['barangay_id', 'cims_barangays', 'id', 'SET NULL'], ['created_by', 'users', 'id', 'RESTRICT']], [['round_code']]);

        $this->create('cims_cbms_observations', [
            'id' => $this->id(), 'round_id' => $this->refId(), 'household_id' => $this->refId(),
            'indicator_code' => ['type' => 'VARCHAR', 'constraint' => 80], 'value_text' => ['type' => 'VARCHAR', 'constraint' => 1000],
            'verification_status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'unverified'],
            'remarks' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true], 'collected_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'reviewed_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME'], 'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ], [['round_id', 'verification_status'], ['household_id']], [
            ['round_id', 'cims_cbms_rounds', 'id', 'CASCADE'], ['household_id', 'cims_households', 'id', 'CASCADE'], ['collected_by', 'users', 'id', 'RESTRICT'], ['reviewed_by', 'users', 'id', 'SET NULL'],
        ], [['round_id', 'household_id', 'indicator_code']]);
    }

    public function down()
    {
        foreach ($this->tables as $table) {
            if ($this->db->table($table)->countAllResults() > 0) {
                throw new \RuntimeException('CIMS registry tools rollback refused because ' . $table . ' contains data.');
            }
        }
        foreach ($this->tables as $table) {
            $this->forge->dropTable($table, true);
        }
    }

    private function create(string $table, array $fields, array $indexes = [], array $foreignKeys = [], array $unique = []): void
    {
        $this->forge->addField($fields)->addKey('id', true);
        foreach ($indexes as $index) $this->forge->addKey($index);
        foreach ($unique as $index) $this->forge->addUniqueKey($index, 'uq_' . substr($table, 0, 25) . '_' . substr(hash('sha1', $table . ':' . implode(':', $index)), 0, 10));
        foreach ($foreignKeys as [$column, $refTable, $refColumn, $onDelete]) $this->forge->addForeignKey($column, $refTable, $refColumn, $onDelete, 'CASCADE');
        $options = $this->db->DBDriver === 'MySQLi' ? ['ENGINE' => 'InnoDB', 'CHARACTER SET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'] : [];
        $this->forge->createTable($table, true, $options);
    }

    private function id(): array { return ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true]; }
    private function refId(bool $nullable = false): array { return ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => $nullable]; }
}
