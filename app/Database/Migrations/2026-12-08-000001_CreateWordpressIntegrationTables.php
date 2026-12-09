<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateWordpressIntegrationTables extends Migration
{
    public function up(): void
    {
        $tableAttributes = [
            'ENGINE'          => 'InnoDB',
            'DEFAULT CHARSET' => 'utf8mb4',
            'COLLATE'         => 'utf8mb4_unicode_ci',
        ];

        // 1. wp_integration_settings
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'constraint'     => 20,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'setting_group' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
                'null'       => false,
            ],
            'setting_key' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => false,
            ],
            'setting_value' => [
                'type' => 'LONGTEXT',
                'null' => true,
            ],
            'value_type' => [
                'type'       => 'ENUM',
                'constraint' => ['string', 'boolean', 'integer', 'json', 'encrypted'],
                'default'    => 'string',
                'null'       => false,
            ],
            'is_encrypted' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'unsigned'   => true,
                'default'    => 0,
                'null'       => false,
            ],
            'updated_by' => [
                'type'       => 'INT',
                'constraint' => 11,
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
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['setting_group', 'setting_key'], 'uq_wp_settings_group_key');
        $this->forge->createTable('wp_integration_settings', true, $tableAttributes);

        // 2. wp_integration_mappings
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'constraint'     => 20,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'lgu_module' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => false,
            ],
            'lgu_record_id' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
                'null'       => false,
            ],
            'wp_post_id' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
                'null'       => true,
            ],
            'wp_post_type' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
                'null'       => false,
            ],
            'wp_permalink' => [
                'type'       => 'VARCHAR',
                'constraint' => 512,
                'null'       => true,
            ],
            'wp_post_status' => [
                'type'       => 'VARCHAR',
                'constraint' => 32,
                'null'       => true,
            ],
            'primary_media_id' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
                'null'       => true,
            ],
            'supporting_media_json' => [
                'type' => 'JSON',
                'null' => true,
            ],
            'last_payload_hash' => [
                'type'       => 'CHAR',
                'constraint' => 64,
                'null'       => true,
            ],
            'last_media_hash' => [
                'type'       => 'CHAR',
                'constraint' => 64,
                'null'       => true,
            ],
            'sync_state' => [
                'type'       => 'ENUM',
                'constraint' => ['PENDING', 'SYNCED', 'FAILED_RETRYABLE', 'FAILED_VALIDATION', 'ARCHIVED'],
                'default'    => 'PENDING',
                'null'       => false,
            ],
            'retry_count' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'default'    => 0,
                'null'       => false,
            ],
            'next_retry_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'last_synced_at' => [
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
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['lgu_module', 'lgu_record_id'], 'uq_wp_map_module_record');
        $this->forge->addUniqueKey('wp_post_id', 'uq_wp_map_wp_post_id');
        $this->forge->addKey(['sync_state', 'next_retry_at'], false, false, 'idx_wp_map_state_retry');
        $this->forge->addKey(['lgu_module', 'sync_state'], false, false, 'idx_wp_map_module_state');
        $this->forge->createTable('wp_integration_mappings', true, $tableAttributes);

        // 3. wp_integration_logs
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'constraint'     => 20,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'mapping_id' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
                'null'       => true,
            ],
            'direction' => [
                'type'       => 'ENUM',
                'constraint' => ['OUTBOUND_CI4_TO_WP', 'INBOUND_WP_TO_CI4'],
                'null'       => false,
            ],
            'event_type' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => false,
            ],
            'lgu_module' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
            ],
            'lgu_record_id' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
                'null'       => true,
            ],
            'endpoint_url' => [
                'type'       => 'VARCHAR',
                'constraint' => 512,
                'null'       => true,
            ],
            'http_method' => [
                'type'       => 'VARCHAR',
                'constraint' => 10,
                'null'       => true,
            ],
            'http_status' => [
                'type'       => 'SMALLINT',
                'constraint' => 5,
                'unsigned'   => true,
                'null'       => true,
            ],
            'error_code' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
                'null'       => true,
            ],
            'request_nonce' => [
                'type'       => 'CHAR',
                'constraint' => 36,
                'null'       => true,
            ],
            'request_summary_json' => [
                'type' => 'JSON',
                'null' => true,
            ],
            'response_body_json' => [
                'type' => 'LONGTEXT',
                'null' => true,
            ],
            'duration_ms' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'null'       => true,
            ],
            'triggered_by' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
                'null'       => true,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => false,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['lgu_module', 'created_at'], false, false, 'idx_wp_logs_module_created');
        $this->forge->addKey(['http_status', 'created_at'], false, false, 'idx_wp_logs_status_created');
        $this->forge->addKey('request_nonce', false, false, 'idx_wp_logs_nonce');
        $this->forge->addForeignKey(
            'mapping_id',
            'wp_integration_mappings',
            'id',
            'CASCADE',
            'SET NULL',
            'fk_wp_logs_mapping_id'
        );
        $this->forge->createTable('wp_integration_logs', true, $tableAttributes);
    }

    public function down(): void
    {
        $this->forge->dropTable('wp_integration_logs', true);
        $this->forge->dropTable('wp_integration_mappings', true);
        $this->forge->dropTable('wp_integration_settings', true);
    }
}
