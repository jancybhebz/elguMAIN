<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateTtsTables extends Migration
{
    public function up(): void
    {
        $tableAttributes = [
            'ENGINE'          => 'InnoDB',
            'DEFAULT CHARSET' => 'utf8mb4',
            'COLLATE'         => 'utf8mb4_unicode_ci',
        ];

        // 1. tts_settings
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'constraint'     => 20,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'setting_key' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => false,
            ],
            'setting_value' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'setting_group' => [
                'type'       => 'ENUM',
                'constraint' => ['engine', 'audio', 'queue', 'quota', 'storage'],
                'default'    => 'engine',
                'null'       => false,
            ],
            'updated_by' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
                'null'       => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('setting_key', 'uq_tts_settings_key');
        $this->forge->addKey('setting_group', false, false, 'idx_tts_settings_group');
        $this->forge->addKey('updated_by', false, false, 'idx_tts_settings_updated_by');
        $this->forge->createTable('tts_settings', true, $tableAttributes);

        // 2. tts_voice_presets
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'constraint'     => 20,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'user_id' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
                'null'       => true,
            ],
            'preset_name' => [
                'type'       => 'VARCHAR',
                'constraint' => 120,
                'null'       => false,
            ],
            'engine_driver' => [
                'type'       => 'ENUM',
                'constraint' => ['kokoro', 'piper'],
                'default'    => 'kokoro',
                'null'       => false,
            ],
            'voice_code' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => false,
            ],
            'language_code' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'default'    => 'en-us',
                'null'       => false,
            ],
            'speech_rate' => [
                'type'       => 'DECIMAL',
                'constraint' => '3,2',
                'default'    => '1.00',
                'null'       => false,
            ],
            'pitch_shift' => [
                'type'       => 'DECIMAL',
                'constraint' => '3,1',
                'default'    => '0.0',
                'null'       => false,
            ],
            'silence_padding_ms' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'default'    => 250,
                'null'       => false,
            ],
            'is_shared' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
                'null'       => false,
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
        $this->forge->addKey('user_id', false, false, 'idx_tts_presets_user_id');
        $this->forge->addKey('is_shared', false, false, 'idx_tts_presets_shared');
        $this->forge->createTable('tts_voice_presets', true, $tableAttributes);

        // 3. tts_pronunciations
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'constraint'     => 20,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'user_id' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
                'null'       => true,
            ],
            'term_pattern' => [
                'type'       => 'VARCHAR',
                'constraint' => 191,
                'null'       => false,
            ],
            'phonetic_replacement' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => false,
            ],
            'is_regex' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 0,
                'null'       => false,
            ],
            'priority_order' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'default'    => 100,
                'null'       => false,
            ],
            'is_active' => [
                'type'       => 'TINYINT',
                'constraint' => 1,
                'default'    => 1,
                'null'       => false,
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
        $this->forge->addKey('user_id', false, false, 'idx_tts_pron_user_id');
        $this->forge->addKey(['is_active', 'priority_order'], false, false, 'idx_tts_pron_active_prio');
        $this->forge->createTable('tts_pronunciations', true, $tableAttributes);

        // 4. tts_generations
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'constraint'     => 20,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'uuid' => [
                'type'       => 'CHAR',
                'constraint' => 36,
                'null'       => false,
            ],
            'user_id' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
                'null'       => false,
            ],
            'preset_id' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
                'null'       => true,
            ],
            'engine_driver' => [
                'type'       => 'VARCHAR',
                'constraint' => 20,
                'null'       => false,
            ],
            'voice_code' => [
                'type'       => 'VARCHAR',
                'constraint' => 100,
                'null'       => false,
            ],
            'input_text' => [
                'type' => 'MEDIUMTEXT',
                'null' => false,
            ],
            'normalized_text' => [
                'type' => 'MEDIUMTEXT',
                'null' => false,
            ],
            'text_sha256' => [
                'type'       => 'CHAR',
                'constraint' => 64,
                'null'       => false,
            ],
            'parameters_hash' => [
                'type'       => 'CHAR',
                'constraint' => 64,
                'null'       => false,
            ],
            'file_relative_path' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'file_format' => [
                'type'       => 'ENUM',
                'constraint' => ['mp3_128', 'mp3_192', 'wav_24k'],
                'default'    => 'mp3_128',
                'null'       => false,
            ],
            'file_size_bytes' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
                'default'    => 0,
                'null'       => false,
            ],
            'duration_seconds' => [
                'type'       => 'DECIMAL',
                'constraint' => '8,2',
                'default'    => '0.00',
                'null'       => false,
            ],
            'total_chunks' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'default'    => 1,
                'null'       => false,
            ],
            'completed_chunks' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'default'    => 0,
                'null'       => false,
            ],
            'status' => [
                'type'       => 'ENUM',
                'constraint' => ['queued', 'processing', 'completed', 'failed', 'cancelled'],
                'default'    => 'queued',
                'null'       => false,
            ],
            'worker_locked_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'error_message' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'download_count' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'default'    => 0,
                'null'       => false,
            ],
            'created_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
            'deleted_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('uuid', 'uq_tts_generations_uuid');
        $this->forge->addKey('user_id', false, false, 'idx_tts_gen_user_id');
        $this->forge->addKey('text_sha256', false, false, 'idx_tts_gen_text_sha256');
        $this->forge->addKey('parameters_hash', false, false, 'idx_tts_gen_params_hash');
        $this->forge->addKey(['status', 'created_at'], false, false, 'idx_tts_gen_status_created');
        $this->forge->createTable('tts_generations', true, $tableAttributes);

        // 5. tts_job_chunks
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'constraint'     => 20,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'generation_id' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
                'null'       => false,
            ],
            'chunk_index' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'null'       => false,
            ],
            'chunk_text' => [
                'type' => 'TEXT',
                'null' => false,
            ],
            'pause_after_ms' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'default'    => 0,
                'null'       => false,
            ],
            'chunk_file_path' => [
                'type'       => 'VARCHAR',
                'constraint' => 255,
                'null'       => true,
            ],
            'status' => [
                'type'       => 'ENUM',
                'constraint' => ['pending', 'processing', 'completed', 'failed'],
                'default'    => 'pending',
                'null'       => false,
            ],
            'attempt_count' => [
                'type'       => 'TINYINT',
                'constraint' => 3,
                'unsigned'   => true,
                'default'    => 0,
                'null'       => false,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['generation_id', 'chunk_index'], 'uq_tts_chunk_gen_idx');
        $this->forge->addKey(['generation_id', 'status'], false, false, 'idx_tts_chunk_gen_status');
        $this->forge->addForeignKey('generation_id', 'tts_generations', 'id', 'CASCADE', 'CASCADE', 'fk_tts_chunks_generation_id');
        $this->forge->createTable('tts_job_chunks', true, $tableAttributes);

        // 6. tts_user_quotas
        $this->forge->addField([
            'user_id' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
                'null'       => false,
            ],
            'daily_char_limit' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'null'       => true,
            ],
            'max_request_chars' => [
                'type'       => 'INT',
                'constraint' => 10,
                'unsigned'   => true,
                'null'       => true,
            ],
            'max_concurrent_jobs' => [
                'type'       => 'TINYINT',
                'constraint' => 3,
                'unsigned'   => true,
                'default'    => 3,
                'null'       => false,
            ],
            'updated_by' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
                'null'       => true,
            ],
            'updated_at' => [
                'type' => 'DATETIME',
                'null' => true,
            ],
        ]);
        $this->forge->addKey('user_id', true);
        $this->forge->createTable('tts_user_quotas', true, $tableAttributes);

        // 7. tts_audit_logs
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'constraint'     => 20,
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'request_uuid' => [
                'type'       => 'CHAR',
                'constraint' => 36,
                'null'       => false,
            ],
            'actor_id' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
                'null'       => true,
            ],
            'actor_type' => [
                'type'       => 'ENUM',
                'constraint' => ['user', 'cli_worker', 'cron_cleanup'],
                'default'    => 'user',
                'null'       => false,
            ],
            'event_type' => [
                'type'       => 'VARCHAR',
                'constraint' => 80,
                'null'       => false,
            ],
            'target_type' => [
                'type'       => 'VARCHAR',
                'constraint' => 50,
                'null'       => true,
            ],
            'target_id' => [
                'type'       => 'BIGINT',
                'constraint' => 20,
                'unsigned'   => true,
                'null'       => true,
            ],
            'metadata_json' => [
                'type' => 'JSON',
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
        $this->forge->addKey('id', true);
        $this->forge->addKey('actor_id', false, false, 'idx_tts_audit_actor_id');
        $this->forge->addKey('event_type', false, false, 'idx_tts_audit_event_type');
        $this->forge->addKey('created_at', false, false, 'idx_tts_audit_created_at');
        $this->forge->createTable('tts_audit_logs', true, $tableAttributes);
    }

    public function down(): void
    {
        $this->forge->dropTable('tts_job_chunks', true);
        $this->forge->dropTable('tts_audit_logs', true);
        $this->forge->dropTable('tts_user_quotas', true);
        $this->forge->dropTable('tts_generations', true);
        $this->forge->dropTable('tts_pronunciations', true);
        $this->forge->dropTable('tts_voice_presets', true);
        $this->forge->dropTable('tts_settings', true);
    }
}
