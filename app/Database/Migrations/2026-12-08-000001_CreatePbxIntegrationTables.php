<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePbxIntegrationTables extends Migration
{
    public function up(): void
    {
        $tableAttributes = [
            'ENGINE'  => 'InnoDB',
            'DEFAULT CHARSET' => 'utf8mb4',
            'COLLATE' => 'utf8mb4_unicode_ci',
        ];

        // 1. lgu_pbx_settings
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 10,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'setting_group' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'default'    => 'freepbx',
            ],
            'setting_key' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
            ],
            'setting_value' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'value_type' => [
                'type'       => 'ENUM',
                'constraint' => ['string', 'int', 'bool', 'json', 'encrypted'],
                'default'    => 'string',
            ],
            'is_sensitive' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
            ],
            'updated_by' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'null'       => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey(['setting_group', 'setting_key'], 'uq_pbx_group_key');
        $this->forge->createTable('lgu_pbx_settings', true, $tableAttributes);

        // 2. lgu_pbx_department_mappings
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 10,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'office_code' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
            ],
            'office_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
            ],
            'destination_type' => [
                'type'       => 'ENUM',
                'constraint' => ['extension', 'ring_group', 'queue', 'ivr'],
                'default'    => 'extension',
            ],
            'pbx_destination_number' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
            ],
            'inbound_did' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
                'null'       => true,
            ],
            'failover_number' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
                'null'       => true,
            ],
            'auto_create_ticket' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
            ],
            'is_active' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey(['office_code', 'pbx_destination_number'], 'uq_office_destination');
        $this->forge->addKey(['destination_type', 'pbx_destination_number', 'is_active'], false, false, 'idx_pbx_dest_lookup');
        $this->forge->addKey('inbound_did', false, false, 'idx_inbound_did');
        $this->forge->createTable('lgu_pbx_department_mappings', true, $tableAttributes);

        // 3. lgu_pbx_user_extensions
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 10,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'user_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
            ],
            'pbx_extension' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
            ],
            'office_code' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
                'null'       => true,
            ],
            'caller_id_label' => [
                'type'       => 'VARCHAR',
                'constraint' => 80,
                'null'       => true,
            ],
            'enable_screenpop' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
            ],
            'enable_click_to_call' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
            ],
            'is_primary_desk' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
            ],
            'assigned_by' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'null'       => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('user_id', 'uq_pbx_user_id');
        $this->forge->addKey(['pbx_extension', 'enable_screenpop'], false, false, 'idx_pbx_extension_active');
        $this->forge->createTable('lgu_pbx_user_extensions', true, $tableAttributes);

        // 4. lgu_pbx_call_logs
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'constraint'     => 20,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'pbx_uniqueid' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
            ],
            'pbx_linkedid' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
                'null'       => true,
            ],
            'call_direction' => [
                'type'       => 'ENUM',
                'constraint' => ['inbound', 'outbound', 'internal'],
                'default'    => 'inbound',
            ],
            'caller_number' => [
                'type'       => 'VARCHAR',
                'constraint' => 40,
            ],
            'caller_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 80,
                'null'       => true,
            ],
            'dialed_number' => [
                'type'       => 'VARCHAR',
                'constraint' => 40,
            ],
            'office_code' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
                'null'       => true,
            ],
            'handled_by_user_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'null'       => true,
            ],
            'linked_reference_type' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
            ],
            'linked_reference_id' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
                'null'       => true,
            ],
            'call_started_at' => [
                'type' => 'DATETIME',
            ],
            'duration_sec' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'default'    => 0,
            ],
            'billsec' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'default'    => 0,
            ],
            'disposition' => [
                'type'       => 'VARCHAR',
                'constraint' => 32,
                'default'    => 'UNKNOWN',
            ],
            'recording_file' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'sync_source' => [
                'type'       => 'ENUM',
                'constraint' => ['webhook', 'graphql_cdr', 'ami_originate'],
                'default'    => 'graphql_cdr',
            ],
            'raw_payload' => [
                'type' => 'JSON',
                'null' => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('pbx_uniqueid', 'uq_pbx_uniqueid');
        $this->forge->addKey('pbx_linkedid', false, false, 'idx_pbx_linkedid');
        $this->forge->addKey(['call_started_at', 'office_code', 'disposition'], false, false, 'idx_call_started_office');
        $this->forge->addKey('caller_number', false, false, 'idx_caller_number');
        $this->forge->addKey(['linked_reference_type', 'linked_reference_id'], false, false, 'idx_linked_reference');
        $this->forge->createTable('lgu_pbx_call_logs', true, $tableAttributes);

        // 5. lgu_pbx_tts_prompts
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 10,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'prompt_slug' => [
                'type'       => 'VARCHAR',
                'constraint' => 80,
            ],
            'title' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
            ],
            'office_code' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
                'null'       => true,
            ],
            'prompt_category' => [
                'type'       => 'ENUM',
                'constraint' => ['ivr_greeting', 'queue_hold', 'after_hours', 'emergency_alert', 'outbound_notice'],
                'default'    => 'outbound_notice',
            ],
            'language_code' => [
                'type'       => 'VARCHAR',
                'constraint' => 15,
                'default'    => 'fil-PH',
            ],
            'voice_id' => [
                'type'       => 'VARCHAR',
                'constraint' => 80,
                'null'       => true,
            ],
            'speaking_rate' => [
                'type'       => 'DECIMAL',
                'constraint' => '3,2',
                'default'    => '0.95',
            ],
            'raw_script' => [
                'type' => 'TEXT',
            ],
            'compiled_ssml' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'text_hash' => [
                'type'       => 'CHAR',
                'constraint' => 64,
            ],
            'local_cache_path' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'pbx_sound_path' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'pbx_recording_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'null'       => true,
            ],
            'deploy_status' => [
                'type'       => 'ENUM',
                'constraint' => ['draft', 'synthesized', 'deployed', 'outdated', 'failed'],
                'default'    => 'draft',
            ],
            'last_error' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'created_by' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'null'       => true,
            ],
            'updated_by' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'null'       => true,
            ],
            'last_deployed_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('prompt_slug', 'uq_tts_prompt_slug');
        $this->forge->addKey(['office_code', 'prompt_category', 'deploy_status'], false, false, 'idx_tts_office_category');
        $this->forge->addKey('text_hash', false, false, 'idx_tts_text_hash');
        $this->forge->createTable('lgu_pbx_tts_prompts', true, $tableAttributes);

        // 6a. lgu_pbx_broadcast_campaigns
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 10,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'campaign_code' => [
                'type'       => 'VARCHAR',
                'constraint' => 40,
            ],
            'office_code' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
            ],
            'title' => [
                'type'       => 'VARCHAR',
                'constraint' => 150,
            ],
            'tts_prompt_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
            ],
            'callback_extension' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => true,
            ],
            'repeat_count' => [
                'type'       => 'TINYINT',
                'constraint' => 3,
                'unsigned'   => true,
                'default'    => 2,
            ],
            'max_concurrent_calls' => [
                'type'       => 'TINYINT',
                'constraint' => 3,
                'unsigned'   => true,
                'default'    => 3,
            ],
            'max_retries' => [
                'type'       => 'TINYINT',
                'constraint' => 3,
                'unsigned'   => true,
                'default'    => 2,
            ],
            'retry_delay_minutes' => [
                'type'       => 'SMALLINT',
                'constraint' => 5,
                'unsigned'   => true,
                'default'    => 10,
            ],
            'status' => [
                'type'       => 'ENUM',
                'constraint' => ['draft', 'scheduled', 'running', 'paused', 'completed', 'cancelled'],
                'default'    => 'draft',
            ],
            'scheduled_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'total_recipients' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'default'    => 0,
            ],
            'completed_count' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'default'    => 0,
            ],
            'answered_count' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'default'    => 0,
            ],
            'failed_count' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'default'    => 0,
            ],
            'created_by' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'null'       => true,
            ],
            'approved_by' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'null'       => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey('campaign_code', 'uq_pbx_campaign_code');
        $this->forge->addKey(['status', 'scheduled_at'], false, false, 'idx_campaign_status_sched');
        $this->forge->addForeignKey('tts_prompt_id', 'lgu_pbx_tts_prompts', 'id', 'NO ACTION', 'NO ACTION', 'fk_pbx_campaign_prompt');
        $this->forge->createTable('lgu_pbx_broadcast_campaigns', true, $tableAttributes);

        // 6b. lgu_pbx_broadcast_recipients
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'constraint'     => 20,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'campaign_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
            ],
            'recipient_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
                'null'       => true,
            ],
            'barangay_code' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
            ],
            'phone_number' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
            ],
            'queue_status' => [
                'type'       => 'ENUM',
                'constraint' => ['pending', 'dialing', 'answered', 'voicemail_or_short', 'no_answer', 'busy', 'failed', 'cancelled'],
                'default'    => 'pending',
            ],
            'attempt_count' => [
                'type'       => 'TINYINT',
                'constraint' => 3,
                'unsigned'   => true,
                'default'    => 0,
            ],
            'next_attempt_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'last_pbx_uniqueid' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
                'null'       => true,
            ],
            'dtmf_pressed' => [
                'type'       => 'VARCHAR',
                'constraint' => 5,
                'null'       => true,
            ],
            'last_error' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'completed_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey(['campaign_id', 'queue_status', 'next_attempt_at'], false, false, 'idx_campaign_status');
        $this->forge->addKey('last_pbx_uniqueid', false, false, 'idx_broadcast_uniqueid');
        $this->forge->addForeignKey('campaign_id', 'lgu_pbx_broadcast_campaigns', 'id', 'CASCADE', 'CASCADE', 'fk_pbx_recipient_campaign');
        $this->forge->createTable('lgu_pbx_broadcast_recipients', true, $tableAttributes);

        // 7. lgu_pbx_role_permissions
        $this->forge->addField([
            'id' => [
                'type'           => 'INT',
                'constraint'     => 10,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'role_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
            ],
            'permission_key' => [
                'type'       => 'VARCHAR',
                'constraint' => 80,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addUniqueKey(['role_id', 'permission_key'], 'uq_pbx_role_perm');
        $this->forge->addKey('permission_key', false, false, 'idx_pbx_perm_key');
        $this->forge->createTable('lgu_pbx_role_permissions', true, $tableAttributes);

        // 8. lgu_pbx_audit_logs (RA 10173 PII reveal & export audit trail)
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'constraint'     => 20,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'user_id' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'null'       => true,
            ],
            'action' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
            ],
            'target_type' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
                'null'       => true,
            ],
            'target_id' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
                'null'       => true,
            ],
            'office_code' => [
                'type'       => 'VARCHAR',
                'constraint' => 30,
                'null'       => true,
            ],
            'details' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'ip_address' => [
                'type'       => 'VARCHAR',
                'constraint' => 45,
                'null'       => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addPrimaryKey('id');
        $this->forge->addKey(['action', 'created_at'], false, false, 'idx_pbx_audit_action_date');
        $this->forge->addKey('user_id', false, false, 'idx_pbx_audit_user');
        $this->forge->createTable('lgu_pbx_audit_logs', true, $tableAttributes);
    }

    public function down(): void
    {
        $this->forge->dropTable('lgu_pbx_audit_logs', true);
        $this->forge->dropTable('lgu_pbx_role_permissions', true);
        $this->forge->dropTable('lgu_pbx_broadcast_recipients', true);
        $this->forge->dropTable('lgu_pbx_broadcast_campaigns', true);
        $this->forge->dropTable('lgu_pbx_tts_prompts', true);
        $this->forge->dropTable('lgu_pbx_call_logs', true);
        $this->forge->dropTable('lgu_pbx_user_extensions', true);
        $this->forge->dropTable('lgu_pbx_department_mappings', true);
        $this->forge->dropTable('lgu_pbx_settings', true);
    }
}
