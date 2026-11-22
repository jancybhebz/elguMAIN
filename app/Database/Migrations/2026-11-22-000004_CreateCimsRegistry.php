<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateCimsRegistry extends Migration
{
    public function up()
    {
        $this->createTable('cims_barangays', [
            'id' => $this->id(),
            'official_code' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'name' => ['type' => 'VARCHAR', 'constraint' => 120],
            'active' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at' => $this->datetime(),
            'updated_at' => $this->datetime(true),
        ], [], [], [['official_code'], ['name']]);

        $this->createTable('cims_classification_groups', [
            'id' => $this->id(),
            'code' => ['type' => 'VARCHAR', 'constraint' => 60],
            'name' => ['type' => 'VARCHAR', 'constraint' => 120],
            'is_multiple' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'active' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at' => $this->datetime(),
            'updated_at' => $this->datetime(true),
        ], [], [], [['code']]);

        $this->createTable('cims_classifications', [
            'id' => $this->id(),
            'group_id' => $this->refId(),
            'parent_id' => $this->refId(true),
            'code' => ['type' => 'VARCHAR', 'constraint' => 60],
            'name' => ['type' => 'VARCHAR', 'constraint' => 120],
            'active' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at' => $this->datetime(),
            'updated_at' => $this->datetime(true),
        ], [['group_id'], ['parent_id']], [
            ['group_id', 'cims_classification_groups', 'id', 'CASCADE', 'RESTRICT'],
            ['parent_id', 'cims_classifications', 'id', 'SET NULL', 'CASCADE'],
        ], [['group_id', 'code']]);

        $this->createTable('cims_addresses', [
            'id' => $this->id(),
            'barangay_id' => $this->refId(true),
            'purok' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'street' => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true],
            'house_no' => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'building' => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true],
            'landmark' => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true],
            'municipality' => ['type' => 'VARCHAR', 'constraint' => 120, 'default' => 'Paete'],
            'province' => ['type' => 'VARCHAR', 'constraint' => 120, 'default' => 'Laguna'],
            'postal_code' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'country' => ['type' => 'VARCHAR', 'constraint' => 80, 'default' => 'Philippines'],
            'created_at' => $this->datetime(),
            'updated_at' => $this->datetime(true),
        ], [['barangay_id'], ['municipality', 'province']], [
            ['barangay_id', 'cims_barangays', 'id', 'SET NULL', 'CASCADE'],
        ]);

        $this->createTable('cims_citizens', [
            'id' => $this->id(),
            'cid' => ['type' => 'VARCHAR', 'constraint' => 32],
            'uuid' => ['type' => 'CHAR', 'constraint' => 36],
            'first_name' => ['type' => 'VARCHAR', 'constraint' => 100],
            'middle_name' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'last_name' => ['type' => 'VARCHAR', 'constraint' => 100],
            'suffix' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'preferred_name' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'birth_date' => ['type' => 'DATE', 'null' => true],
            'birth_place' => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true],
            'sex' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'civil_status' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'nationality' => ['type' => 'VARCHAR', 'constraint' => 80, 'default' => 'Filipino'],
            'occupation' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'educational_attainment' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'residency_status' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'permanent'],
            'verification_status' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'unverified'],
            'record_status' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'active'],
            'record_source' => ['type' => 'VARCHAR', 'constraint' => 60, 'default' => 'admin'],
            'last_verified_at' => $this->datetime(true),
            'created_by' => $this->userId(true),
            'updated_by' => $this->userId(true),
            'version' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 1],
            'created_at' => $this->datetime(),
            'updated_at' => $this->datetime(true),
            'archived_at' => $this->datetime(true),
        ], [['last_name', 'first_name'], ['birth_date'], ['record_status', 'verification_status']], [
            ['created_by', 'users', 'id', 'SET NULL', 'CASCADE'],
            ['updated_by', 'users', 'id', 'SET NULL', 'CASCADE'],
        ], [['cid'], ['uuid']]);

        $this->createTable('cims_citizen_contacts', [
            'id' => $this->id(),
            'citizen_id' => $this->refId(),
            'contact_type' => ['type' => 'VARCHAR', 'constraint' => 30],
            'value_encrypted' => ['type' => 'TEXT'],
            'value_lookup_hash' => ['type' => 'CHAR', 'constraint' => 64],
            'is_primary' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'verified_at' => $this->datetime(true),
            'created_at' => $this->datetime(),
            'updated_at' => $this->datetime(true),
        ], [['citizen_id'], ['value_lookup_hash']], [
            ['citizen_id', 'cims_citizens', 'id', 'CASCADE', 'CASCADE'],
        ]);

        $this->createTable('cims_citizen_addresses', [
            'id' => $this->id(),
            'citizen_id' => $this->refId(),
            'address_id' => $this->refId(),
            'address_type' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'residential'],
            'valid_from' => ['type' => 'DATE'],
            'valid_to' => ['type' => 'DATE', 'null' => true],
            'is_current' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'verified_at' => $this->datetime(true),
            'created_at' => $this->datetime(),
        ], [['citizen_id', 'is_current'], ['address_id']], [
            ['citizen_id', 'cims_citizens', 'id', 'CASCADE', 'CASCADE'],
            ['address_id', 'cims_addresses', 'id', 'CASCADE', 'CASCADE'],
        ]);

        $this->createTable('cims_households', [
            'id' => $this->id(),
            'household_no' => ['type' => 'VARCHAR', 'constraint' => 32],
            'reference_label' => ['type' => 'VARCHAR', 'constraint' => 160, 'null' => true],
            'dwelling_address_id' => $this->refId(true),
            'head_citizen_id' => $this->refId(true),
            'household_type' => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'housing_tenure' => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'structure_type' => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'water_source' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'electricity_access' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'sanitation_facility' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'internet_access' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'cooking_fuel' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'income_bracket' => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'livelihood' => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true],
            'verification_status' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'unverified'],
            'status' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'active'],
            'profiled_at' => $this->datetime(true),
            'created_by' => $this->userId(true),
            'updated_by' => $this->userId(true),
            'version' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 1],
            'created_at' => $this->datetime(),
            'updated_at' => $this->datetime(true),
            'archived_at' => $this->datetime(true),
        ], [['head_citizen_id'], ['status', 'verification_status']], [
            ['dwelling_address_id', 'cims_addresses', 'id', 'SET NULL', 'CASCADE'],
            ['head_citizen_id', 'cims_citizens', 'id', 'SET NULL', 'CASCADE'],
            ['created_by', 'users', 'id', 'SET NULL', 'CASCADE'],
            ['updated_by', 'users', 'id', 'SET NULL', 'CASCADE'],
        ], [['household_no']]);

        $this->createTable('cims_household_members', [
            'id' => $this->id(),
            'household_id' => $this->refId(),
            'citizen_id' => $this->refId(),
            'relationship_type' => ['type' => 'VARCHAR', 'constraint' => 60, 'default' => 'member'],
            'joined_at' => ['type' => 'DATE'],
            'left_at' => ['type' => 'DATE', 'null' => true],
            'is_primary' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_by' => $this->userId(true),
            'created_at' => $this->datetime(),
        ], [['household_id', 'citizen_id'], ['citizen_id', 'left_at'], ['household_id', 'left_at']], [
            ['household_id', 'cims_households', 'id', 'CASCADE', 'CASCADE'],
            ['citizen_id', 'cims_citizens', 'id', 'CASCADE', 'CASCADE'],
            ['created_by', 'users', 'id', 'SET NULL', 'CASCADE'],
        ]);

        $this->createTable('cims_household_profiles', [
            'id' => $this->id(),
            'household_id' => $this->refId(),
            'profile_version' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 1],
            'dependents' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 0],
            'profile_completeness' => ['type' => 'TINYINT', 'constraint' => 3, 'unsigned' => true, 'default' => 0],
            'profile_data' => ['type' => 'TEXT', 'null' => true],
            'survey_date' => ['type' => 'DATE', 'null' => true],
            'created_by' => $this->userId(true),
            'created_at' => $this->datetime(),
        ], [['household_id', 'profile_version']], [
            ['household_id', 'cims_households', 'id', 'CASCADE', 'CASCADE'],
            ['created_by', 'users', 'id', 'SET NULL', 'CASCADE'],
        ]);

        $this->createTable('cims_household_history', [
            'id' => $this->id(),
            'household_id' => $this->refId(),
            'event_type' => ['type' => 'VARCHAR', 'constraint' => 50],
            'previous_snapshot' => ['type' => 'TEXT', 'null' => true],
            'new_snapshot' => ['type' => 'TEXT', 'null' => true],
            'actor_id' => $this->userId(true),
            'event_at' => $this->datetime(),
        ], [['household_id', 'event_at']], [
            ['household_id', 'cims_households', 'id', 'CASCADE', 'CASCADE'],
            ['actor_id', 'users', 'id', 'SET NULL', 'CASCADE'],
        ]);

        $this->createTable('cims_citizen_classifications', [
            'id' => $this->id(),
            'citizen_id' => $this->refId(),
            'classification_id' => $this->refId(),
            'verification_status' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'unverified'],
            'source' => ['type' => 'VARCHAR', 'constraint' => 60, 'default' => 'admin'],
            'valid_from' => ['type' => 'DATE'],
            'valid_to' => ['type' => 'DATE', 'null' => true],
            'assigned_by' => $this->userId(true),
            'verified_by' => $this->userId(true),
            'created_at' => $this->datetime(),
        ], [['citizen_id', 'classification_id', 'valid_to'], ['classification_id']], [
            ['citizen_id', 'cims_citizens', 'id', 'CASCADE', 'CASCADE'],
            ['classification_id', 'cims_classifications', 'id', 'RESTRICT', 'CASCADE'],
            ['assigned_by', 'users', 'id', 'SET NULL', 'CASCADE'],
            ['verified_by', 'users', 'id', 'SET NULL', 'CASCADE'],
        ]);

        $this->createTable('cims_number_sequences', [
            'id' => $this->id(),
            'sequence_code' => ['type' => 'VARCHAR', 'constraint' => 40],
            'scope_year' => ['type' => 'SMALLINT', 'constraint' => 5, 'unsigned' => true],
            'next_number' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'default' => 1],
            'updated_at' => $this->datetime(),
        ], [], [], [['sequence_code', 'scope_year']]);

        $this->createTable('cims_audit_logs', [
            'id' => $this->id(),
            'actor_id' => $this->userId(true),
            'action' => ['type' => 'VARCHAR', 'constraint' => 80],
            'subject_type' => ['type' => 'VARCHAR', 'constraint' => 60],
            'subject_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'metadata_json' => ['type' => 'TEXT', 'null' => true],
            'correlation_id' => ['type' => 'CHAR', 'constraint' => 36, 'null' => true],
            'created_at' => $this->datetime(),
        ], [['actor_id', 'created_at'], ['subject_type', 'subject_id', 'created_at']], [
            ['actor_id', 'users', 'id', 'SET NULL', 'CASCADE'],
        ]);

        $this->createTable('cims_permissions', [
            'id' => $this->id(),
            'permission_code' => ['type' => 'VARCHAR', 'constraint' => 120],
            'description' => ['type' => 'VARCHAR', 'constraint' => 180],
        ], [], [], [['permission_code']]);

        $this->createTable('cims_role_permissions', [
            'id' => $this->id(),
            'role_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'permission_id' => $this->refId(),
            'created_at' => $this->datetime(),
        ], [['role_id', 'permission_id'], ['permission_id']], [
            ['role_id', 'user_role', 'id', 'CASCADE', 'CASCADE'],
            ['permission_id', 'cims_permissions', 'id', 'CASCADE', 'CASCADE'],
        ]);
    }

    public function down()
    {
        $tables = [
            'cims_role_permissions', 'cims_permissions', 'cims_audit_logs', 'cims_number_sequences',
            'cims_citizen_classifications', 'cims_household_history', 'cims_household_profiles',
            'cims_household_members', 'cims_households', 'cims_citizen_addresses', 'cims_citizen_contacts',
            'cims_citizens', 'cims_addresses', 'cims_classifications', 'cims_classification_groups', 'cims_barangays',
        ];
        foreach ($tables as $table) {
            if ($this->db->table($table)->countAllResults() > 0) {
                throw new \RuntimeException('CIMS rollback refused because ' . $table . ' contains data. Use an approved backup/reconciliation procedure instead.');
            }
        }
        foreach ($tables as $table) {
            $this->forge->dropTable($table, true);
        }
    }

    private function createTable(string $table, array $fields, array $indexes = [], array $foreignKeys = [], array $uniqueIndexes = []): void
    {
        $this->forge->addField($fields);
        $this->forge->addKey('id', true);
        foreach ($indexes as $index) {
            $this->forge->addKey($index);
        }
        foreach ($uniqueIndexes as $index) {
            $keyName = 'uq_' . substr($table, 0, 35) . '_' . substr(hash('sha1', $table . ':' . implode(':', $index)), 0, 10);
            $this->forge->addUniqueKey($index, $keyName);
        }
        foreach ($foreignKeys as [$column, $refTable, $refColumn, $onDelete, $onUpdate]) {
            $this->forge->addForeignKey($column, $refTable, $refColumn, $onDelete, $onUpdate);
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
