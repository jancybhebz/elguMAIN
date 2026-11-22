<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Additive storage for CIMS survey, assistance, mapping and integration workflows. */
class CreateCimsPhasesFourToSeven extends Migration
{
    private array $tables = [
        'cims_integration_events', 'cims_external_links', 'cims_api_clients', 'cims_survey_reviews',
        'cims_survey_answers', 'cims_survey_responses', 'cims_survey_assignments', 'cims_survey_versions', 'cims_surveys',
        'cims_assistance_releases', 'cims_assistance_approvals', 'cims_assistance_reviews', 'cims_assistance_applications', 'cims_programs',
        'cims_household_locations',
    ];

    public function up()
    {
        $this->table('cims_surveys', ['code' => 'VARCHAR(50)', 'title' => 'VARCHAR(160)', 'description' => 'TEXT NULL', 'status' => "VARCHAR(20) DEFAULT 'draft'", 'created_by' => 'INT UNSIGNED', 'created_at' => 'DATETIME']);
        $this->table('cims_survey_versions', ['survey_id' => 'INT UNSIGNED', 'version_no' => 'INT UNSIGNED', 'schema_json' => 'LONGTEXT', 'immutable_hash' => 'CHAR(64)', 'published_at' => 'DATETIME NULL', 'created_by' => 'INT UNSIGNED', 'created_at' => 'DATETIME']);
        $this->table('cims_survey_assignments', ['version_id' => 'INT UNSIGNED', 'enumerator_user_id' => 'INT UNSIGNED', 'barangay_id' => 'INT UNSIGNED NULL', 'due_at' => 'DATETIME NULL', 'status' => "VARCHAR(20) DEFAULT 'assigned'", 'created_at' => 'DATETIME']);
        $this->table('cims_survey_responses', ['version_id' => 'INT UNSIGNED', 'assignment_id' => 'INT UNSIGNED NULL', 'household_id' => 'INT UNSIGNED NULL', 'client_uuid' => 'CHAR(36) NULL', 'survey_round' => 'VARCHAR(50)', 'status' => "VARCHAR(20) DEFAULT 'draft'", 'enumerator_user_id' => 'INT UNSIGNED', 'reviewed_by' => 'INT UNSIGNED NULL', 'review_note' => 'VARCHAR(500) NULL', 'submitted_at' => 'DATETIME NULL', 'created_at' => 'DATETIME', 'updated_at' => 'DATETIME']);
        $this->table('cims_survey_answers', ['response_id' => 'INT UNSIGNED', 'question_key' => 'VARCHAR(100)', 'answer_json' => 'LONGTEXT', 'data_type' => 'VARCHAR(30)', 'created_at' => 'DATETIME']);
        $this->table('cims_survey_reviews', ['response_id' => 'INT UNSIGNED', 'reviewer_id' => 'INT UNSIGNED', 'decision' => 'VARCHAR(20)', 'remarks' => 'VARCHAR(1000) NULL', 'reviewed_at' => 'DATETIME']);
        $this->table('cims_programs', ['program_code' => 'VARCHAR(50)', 'name' => 'VARCHAR(160)', 'managing_office' => 'VARCHAR(160)', 'fund_source' => 'VARCHAR(160) NULL', 'status' => "VARCHAR(20) DEFAULT 'draft'", 'created_by' => 'INT UNSIGNED', 'created_at' => 'DATETIME']);
        $this->table('cims_assistance_applications', ['application_no' => 'VARCHAR(50)', 'program_id' => 'INT UNSIGNED', 'citizen_id' => 'INT UNSIGNED', 'household_id' => 'INT UNSIGNED NULL', 'requested_amount' => 'DECIMAL(12,2) NULL', 'purpose' => 'VARCHAR(500)', 'status' => "VARCHAR(24) DEFAULT 'submitted'", 'submitted_by' => 'INT UNSIGNED', 'submitted_at' => 'DATETIME', 'updated_at' => 'DATETIME']);
        $this->table('cims_assistance_reviews', ['application_id' => 'INT UNSIGNED', 'reviewer_id' => 'INT UNSIGNED', 'outcome' => 'VARCHAR(24)', 'findings' => 'VARCHAR(1000) NULL', 'reviewed_at' => 'DATETIME']);
        $this->table('cims_assistance_approvals', ['application_id' => 'INT UNSIGNED', 'approver_id' => 'INT UNSIGNED', 'decision' => 'VARCHAR(24)', 'approved_amount' => 'DECIMAL(12,2) NULL', 'decision_at' => 'DATETIME']);
        $this->table('cims_assistance_releases', ['application_id' => 'INT UNSIGNED', 'release_ref' => 'VARCHAR(80)', 'amount' => 'DECIMAL(12,2)', 'released_at' => 'DATETIME', 'received_by' => 'VARCHAR(160)', 'acknowledgment_key' => 'CHAR(64)']);
        $this->table('cims_household_locations', ['household_id' => 'INT UNSIGNED', 'latitude' => 'DECIMAL(10,7)', 'longitude' => 'DECIMAL(10,7)', 'precision_meters' => 'INT UNSIGNED NULL', 'visibility' => "VARCHAR(20) DEFAULT 'restricted'", 'recorded_by' => 'INT UNSIGNED', 'created_at' => 'DATETIME']);
        $this->table('cims_api_clients', ['client_code' => 'VARCHAR(50)', 'name' => 'VARCHAR(160)', 'secret_hash' => 'CHAR(64)', 'permitted_scopes' => 'TEXT', 'status' => "VARCHAR(20) DEFAULT 'inactive'", 'created_by' => 'INT UNSIGNED', 'created_at' => 'DATETIME', 'revoked_at' => 'DATETIME NULL']);
        $this->table('cims_external_links', ['citizen_id' => 'INT UNSIGNED', 'source_system' => 'VARCHAR(80)', 'external_type' => 'VARCHAR(50)', 'external_id_hash' => 'CHAR(64)', 'status' => "VARCHAR(20) DEFAULT 'active'", 'created_by' => 'INT UNSIGNED', 'created_at' => 'DATETIME']);
        $this->table('cims_integration_events', ['event_uuid' => 'CHAR(36)', 'direction' => 'VARCHAR(10)', 'source_system' => 'VARCHAR(80)', 'event_type' => 'VARCHAR(100)', 'payload_json' => 'LONGTEXT', 'payload_hash' => 'CHAR(64)', 'status' => "VARCHAR(20) DEFAULT 'queued'", 'attempts' => 'INT UNSIGNED DEFAULT 0', 'last_error' => 'VARCHAR(500) NULL', 'created_at' => 'DATETIME', 'processed_at' => 'DATETIME NULL']);
    }

    public function down()
    {
        foreach ($this->tables as $table) $this->forge->dropTable($table, true);
    }

    private function table(string $table, array $columns): void
    {
        $fields = ['id' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'auto_increment' => true]];
        foreach ($columns as $name => $sql) {
            if (preg_match('/^(VARCHAR|CHAR|DECIMAL|INT|DATETIME|LONGTEXT|TEXT)/', $sql, $m)) {
                $type = $m[1];
                if (preg_match('/^([A-Z]+)\(([^)]+)\)/', $sql, $parts)) {
                    $type = $parts[1]; $field = ['type' => $type, 'constraint' => $parts[2]];
                } else $field = ['type' => $type];
                if (str_contains($sql, 'UNSIGNED')) $field['unsigned'] = true;
                if (str_contains($sql, 'NULL')) $field['null'] = true;
                if (preg_match("/DEFAULT '([^']*)'/", $sql, $d)) $field['default'] = $d[1];
                elseif (preg_match('/DEFAULT (\\d+)/', $sql, $d)) $field['default'] = (int) $d[1];
                $fields[$name] = $field;
            }
        }
        $this->forge->addField($fields)->addKey('id', true);
        foreach (['code','program_code','application_no','event_uuid'] as $unique) {
            if (isset($columns[$unique])) $this->forge->addUniqueKey($unique);
        }
        if ($table === 'cims_survey_responses') $this->forge->addUniqueKey('client_uuid');
        $indexes = [
            'cims_surveys' => [['status']],
            'cims_survey_versions' => [['survey_id','version_no']],
            'cims_survey_assignments' => [['enumerator_user_id','status'],['barangay_id','status']],
            'cims_survey_responses' => [['enumerator_user_id','status'],['household_id','survey_round']],
            'cims_survey_answers' => [['response_id','question_key']],
            'cims_survey_reviews' => [['response_id','reviewed_at']],
            'cims_programs' => [['status','name']],
            'cims_assistance_applications' => [['program_id','status'],['citizen_id','status'],['submitted_by','submitted_at']],
            'cims_assistance_reviews' => [['application_id','reviewed_at']],
            'cims_assistance_approvals' => [['application_id','decision']],
            'cims_assistance_releases' => [['application_id','released_at']],
            'cims_household_locations' => [['household_id','created_at']],
            'cims_api_clients' => [['status','client_code']],
            'cims_external_links' => [['citizen_id','source_system']],
            'cims_integration_events' => [['status','created_at'],['source_system','event_uuid']],
        ];
        foreach ($indexes[$table] ?? [] as $index) $this->forge->addKey($index);
        $this->forge->createTable($table, true);
    }
}
