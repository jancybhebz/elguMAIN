<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateCimsCitizenServices extends Migration
{
    private array $tables = [
        'cims_appointment_history', 'cims_appointments', 'cims_appointment_slots', 'cims_appointment_services',
        'cims_certificate_verification_logs', 'cims_certificates', 'cims_certificate_requests', 'cims_certificate_types', 'cims_qr_verification_logs',
        'cims_qr_credentials', 'cims_notification_attempts', 'cims_notification_queue', 'cims_notification_preferences',
        'cims_portal_data_requests', 'cims_portal_profile_requests', 'cims_portal_link_requests',
        'cims_portal_links', 'cims_portal_email_verifications',
    ];

    public function up()
    {
        $this->create('cims_portal_email_verifications', [
            'id' => $this->id(), 'user_id' => $this->userId(), 'token_hash' => ['type' => 'CHAR', 'constraint' => 64],
            'expires_at' => $this->datetime(), 'verified_at' => $this->datetime(true), 'created_at' => $this->datetime(),
        ], [['user_id', 'verified_at'], ['expires_at']], [['user_id', 'users', 'id', 'CASCADE']], [['token_hash']]);

        $this->create('cims_portal_links', [
            'id' => $this->id(), 'user_id' => $this->userId(), 'citizen_id' => $this->refId(),
            'relationship_type' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'self'],
            'link_status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
            'approved_by' => $this->userId(true), 'approved_at' => $this->datetime(true), 'created_at' => $this->datetime(),
        ], [['user_id', 'link_status'], ['citizen_id', 'link_status']], [
            ['user_id', 'users', 'id', 'CASCADE'], ['citizen_id', 'cims_citizens', 'id', 'CASCADE'], ['approved_by', 'users', 'id', 'SET NULL'],
        ], [['user_id', 'citizen_id', 'relationship_type']]);

        $this->create('cims_portal_link_requests', [
            'id' => $this->id(), 'user_id' => $this->userId(), 'citizen_id' => $this->refId(),
            'relationship_type' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'self'],
            'applicant_note' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'status' => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'pending'],
            'reviewed_by' => $this->userId(true), 'review_note' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'reviewed_at' => $this->datetime(true), 'created_at' => $this->datetime(),
        ], [['status', 'created_at'], ['user_id', 'citizen_id', 'status']], [
            ['user_id', 'users', 'id', 'CASCADE'], ['citizen_id', 'cims_citizens', 'id', 'CASCADE'], ['reviewed_by', 'users', 'id', 'SET NULL'],
        ]);

        $this->create('cims_portal_profile_requests', [
            'id' => $this->id(), 'user_id' => $this->userId(), 'citizen_id' => $this->refId(),
            'requested_changes_json' => ['type' => 'TEXT'], 'status' => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'pending'],
            'reviewed_by' => $this->userId(true), 'review_note' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'reviewed_at' => $this->datetime(true), 'created_at' => $this->datetime(),
        ], [['status', 'created_at'], ['citizen_id', 'status']], [
            ['user_id', 'users', 'id', 'CASCADE'], ['citizen_id', 'cims_citizens', 'id', 'CASCADE'], ['reviewed_by', 'users', 'id', 'SET NULL'],
        ]);

        $this->create('cims_portal_data_requests', [
            'id' => $this->id(), 'user_id' => $this->userId(), 'citizen_id' => $this->refId(),
            'request_type' => ['type' => 'VARCHAR', 'constraint' => 30], 'details' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'status' => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'submitted'],
            'reviewed_by' => $this->userId(true), 'review_note' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'reviewed_at' => $this->datetime(true), 'created_at' => $this->datetime(),
        ], [['citizen_id', 'status', 'created_at']], [
            ['user_id', 'users', 'id', 'CASCADE'], ['citizen_id', 'cims_citizens', 'id', 'CASCADE'], ['reviewed_by', 'users', 'id', 'SET NULL'],
        ]);

        $this->create('cims_qr_credentials', [
            'id' => $this->id(), 'citizen_id' => $this->refId(), 'token_hash' => ['type' => 'CHAR', 'constraint' => 64],
            'token_encrypted' => ['type' => 'TEXT'], 'key_id' => ['type' => 'VARCHAR', 'constraint' => 60],
            'issued_by' => $this->userId(), 'issued_at' => $this->datetime(), 'expires_at' => $this->datetime(true),
            'revoked_at' => $this->datetime(true), 'created_at' => $this->datetime(),
        ], [['citizen_id', 'revoked_at', 'expires_at']], [
            ['citizen_id', 'cims_citizens', 'id', 'CASCADE'], ['issued_by', 'users', 'id', 'RESTRICT'],
        ], [['token_hash']]);

        $this->create('cims_qr_verification_logs', [
            'id' => $this->id(), 'credential_id' => $this->refId(true), 'token_hash' => ['type' => 'CHAR', 'constraint' => 64],
            'result' => ['type' => 'VARCHAR', 'constraint' => 24], 'request_ip_hash' => ['type' => 'CHAR', 'constraint' => 64],
            'verified_at' => $this->datetime(),
        ], [['credential_id', 'verified_at'], ['request_ip_hash', 'verified_at']], [
            ['credential_id', 'cims_qr_credentials', 'id', 'SET NULL'],
        ]);

        $this->create('cims_certificate_types', [
            'id' => $this->id(), 'code' => ['type' => 'VARCHAR', 'constraint' => 50], 'title' => ['type' => 'VARCHAR', 'constraint' => 120],
            'issuing_office' => ['type' => 'VARCHAR', 'constraint' => 150], 'requirements_text' => ['type' => 'TEXT', 'null' => true],
            'template_html' => ['type' => 'TEXT'], 'template_version' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 1],
            'validity_days' => ['type' => 'SMALLINT', 'constraint' => 5, 'unsigned' => true, 'null' => true],
            'active' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0], 'created_by' => $this->userId(),
            'updated_by' => $this->userId(true), 'created_at' => $this->datetime(), 'updated_at' => $this->datetime(true),
        ], [['active', 'title']], [
            ['created_by', 'users', 'id', 'RESTRICT'], ['updated_by', 'users', 'id', 'SET NULL'],
        ], [['code']]);

        $this->create('cims_certificate_requests', [
            'id' => $this->id(), 'request_no' => ['type' => 'VARCHAR', 'constraint' => 40], 'certificate_type_id' => $this->refId(),
            'citizen_id' => $this->refId(), 'user_id' => $this->userId(), 'purpose' => ['type' => 'VARCHAR', 'constraint' => 250],
            'status' => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'pending'],
            'reviewed_by' => $this->userId(true), 'review_note' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'reviewed_at' => $this->datetime(true), 'issued_by' => $this->userId(true), 'created_at' => $this->datetime(), 'updated_at' => $this->datetime(true),
        ], [['status', 'created_at'], ['citizen_id', 'created_at']], [
            ['certificate_type_id', 'cims_certificate_types', 'id', 'RESTRICT'], ['citizen_id', 'cims_citizens', 'id', 'RESTRICT'],
            ['user_id', 'users', 'id', 'RESTRICT'], ['reviewed_by', 'users', 'id', 'SET NULL'], ['issued_by', 'users', 'id', 'SET NULL'],
        ], [['request_no']]);

        $this->create('cims_certificates', [
            'id' => $this->id(), 'certificate_no' => ['type' => 'VARCHAR', 'constraint' => 40], 'request_id' => $this->refId(),
            'verification_token_hash' => ['type' => 'CHAR', 'constraint' => 64], 'document_key' => ['type' => 'VARCHAR', 'constraint' => 120],
            'checksum' => ['type' => 'CHAR', 'constraint' => 64],
            'template_version' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true], 'issued_at' => $this->datetime(),
            'expires_at' => $this->datetime(true), 'revoked_at' => $this->datetime(true), 'revocation_reason' => ['type' => 'VARCHAR', 'constraint' => 300, 'null' => true],
            'issued_by' => $this->userId(), 'created_at' => $this->datetime(),
        ], [['verification_token_hash'], ['expires_at', 'revoked_at']], [
            ['request_id', 'cims_certificate_requests', 'id', 'RESTRICT'], ['issued_by', 'users', 'id', 'RESTRICT'],
        ], [['request_id'], ['certificate_no'], ['verification_token_hash']]);

        $this->create('cims_certificate_verification_logs', [
            'id' => $this->id(), 'certificate_id' => $this->refId(true), 'token_hash' => ['type' => 'CHAR', 'constraint' => 64],
            'result' => ['type' => 'VARCHAR', 'constraint' => 24], 'request_ip_hash' => ['type' => 'CHAR', 'constraint' => 64],
            'verified_at' => $this->datetime(),
        ], [['certificate_id', 'verified_at'], ['request_ip_hash', 'verified_at']], [
            ['certificate_id', 'cims_certificates', 'id', 'SET NULL'],
        ]);

        $this->create('cims_appointment_services', [
            'id' => $this->id(), 'service_code' => ['type' => 'VARCHAR', 'constraint' => 50], 'name' => ['type' => 'VARCHAR', 'constraint' => 150],
            'office_name' => ['type' => 'VARCHAR', 'constraint' => 150], 'description' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'duration_minutes' => ['type' => 'SMALLINT', 'constraint' => 5, 'unsigned' => true, 'default' => 30],
            'default_capacity' => ['type' => 'SMALLINT', 'constraint' => 5, 'unsigned' => true, 'default' => 1],
            'active' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0], 'created_by' => $this->userId(),
            'created_at' => $this->datetime(), 'updated_at' => $this->datetime(true),
        ], [['active', 'office_name']], [['created_by', 'users', 'id', 'RESTRICT']], [['service_code']]);

        $this->create('cims_appointment_slots', [
            'id' => $this->id(), 'service_id' => $this->refId(), 'starts_at' => $this->datetime(), 'ends_at' => $this->datetime(),
            'capacity' => ['type' => 'SMALLINT', 'constraint' => 5, 'unsigned' => true],
            'booked_count' => ['type' => 'SMALLINT', 'constraint' => 5, 'unsigned' => true, 'default' => 0],
            'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'open'], 'created_by' => $this->userId(),
            'created_at' => $this->datetime(),
        ], [['status', 'starts_at']], [
            ['service_id', 'cims_appointment_services', 'id', 'CASCADE'], ['created_by', 'users', 'id', 'RESTRICT'],
        ], [['service_id', 'starts_at']]);

        $this->create('cims_appointments', [
            'id' => $this->id(), 'appointment_no' => ['type' => 'VARCHAR', 'constraint' => 40], 'service_id' => $this->refId(),
            'slot_id' => $this->refId(), 'citizen_id' => $this->refId(), 'user_id' => $this->userId(),
            'status' => ['type' => 'VARCHAR', 'constraint' => 24, 'default' => 'booked'], 'purpose' => ['type' => 'VARCHAR', 'constraint' => 250, 'null' => true],
            'check_in_token_hash' => ['type' => 'CHAR', 'constraint' => 64], 'check_in_token_encrypted' => ['type' => 'TEXT'],
            'booked_at' => $this->datetime(), 'checked_in_at' => $this->datetime(true), 'served_by' => $this->userId(true),
            'cancelled_at' => $this->datetime(true), 'created_at' => $this->datetime(), 'updated_at' => $this->datetime(true),
        ], [['slot_id', 'status'], ['citizen_id', 'status', 'slot_id']], [
            ['service_id', 'cims_appointment_services', 'id', 'RESTRICT'], ['slot_id', 'cims_appointment_slots', 'id', 'RESTRICT'],
            ['citizen_id', 'cims_citizens', 'id', 'RESTRICT'], ['user_id', 'users', 'id', 'RESTRICT'], ['served_by', 'users', 'id', 'SET NULL'],
        ], [['appointment_no'], ['check_in_token_hash']]);

        $this->create('cims_appointment_history', [
            'id' => $this->id(), 'appointment_id' => $this->refId(), 'event_type' => ['type' => 'VARCHAR', 'constraint' => 40],
            'actor_id' => $this->userId(true), 'metadata_json' => ['type' => 'TEXT', 'null' => true], 'event_at' => $this->datetime(),
        ], [['appointment_id', 'event_at']], [
            ['appointment_id', 'cims_appointments', 'id', 'CASCADE'], ['actor_id', 'users', 'id', 'SET NULL'],
        ]);

        $this->create('cims_notification_preferences', [
            'id' => $this->id(), 'user_id' => $this->userId(), 'channel' => ['type' => 'VARCHAR', 'constraint' => 16],
            'enabled' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1], 'updated_at' => $this->datetime(),
        ], [], [['user_id', 'users', 'id', 'CASCADE']], [['user_id', 'channel']]);

        $this->create('cims_notification_queue', [
            'id' => $this->id(), 'user_id' => $this->userId(), 'event_code' => ['type' => 'VARCHAR', 'constraint' => 60],
            'channel' => ['type' => 'VARCHAR', 'constraint' => 16], 'payload_encrypted' => ['type' => 'TEXT'],
            'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'pending'], 'attempts' => ['type' => 'SMALLINT', 'constraint' => 5, 'unsigned' => true, 'default' => 0],
            'next_attempt_at' => $this->datetime(), 'last_error_code' => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'locked_at' => $this->datetime(true), 'sent_at' => $this->datetime(true), 'created_at' => $this->datetime(),
        ], [['status', 'next_attempt_at'], ['user_id', 'created_at']], [['user_id', 'users', 'id', 'CASCADE']]);

        $this->create('cims_notification_attempts', [
            'id' => $this->id(), 'queue_id' => $this->refId(), 'channel' => ['type' => 'VARCHAR', 'constraint' => 16],
            'provider' => ['type' => 'VARCHAR', 'constraint' => 40], 'status' => ['type' => 'VARCHAR', 'constraint' => 20],
            'response_code' => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true], 'attempted_at' => $this->datetime(),
        ], [['queue_id', 'attempted_at']], [['queue_id', 'cims_notification_queue', 'id', 'CASCADE']]);
    }

    public function down()
    {
        foreach ($this->tables as $table) {
            if ($this->db->table($table)->countAllResults() > 0) {
                throw new \RuntimeException('CIMS Phase 3 rollback refused because ' . $table . ' contains data. Use an approved backup/reconciliation procedure instead.');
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
