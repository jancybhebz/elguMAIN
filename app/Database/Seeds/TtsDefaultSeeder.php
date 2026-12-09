<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class TtsDefaultSeeder extends Seeder
{
    public function run(): void
    {
        $now = date('Y-m-d H:i:s');

        $this->seedSettings($now);
        $this->seedVoicePresets($now);
        $this->seedPronunciations($now);
    }

    private function seedSettings(string $now): void
    {
        $defaults = [
            ['setting_key' => 'tts_primary_engine',       'setting_value' => 'kokoro',                'setting_group' => 'engine'],
            ['setting_key' => 'tts_fallback_engine',      'setting_value' => 'piper',                 'setting_group' => 'engine'],
            ['setting_key' => 'tts_auto_failover',        'setting_value' => '1',                     'setting_group' => 'engine'],
            ['setting_key' => 'tts_kokoro_endpoint',      'setting_value' => 'http://127.0.0.1:8880', 'setting_group' => 'engine'],
            ['setting_key' => 'tts_kokoro_timeout_sec',   'setting_value' => '30',                    'setting_group' => 'engine'],
            ['setting_key' => 'tts_piper_bin_path',       'setting_value' => '/opt/piper/piper',      'setting_group' => 'engine'],
            ['setting_key' => 'tts_piper_models_dir',     'setting_value' => '/opt/piper/voices',     'setting_group' => 'engine'],
            ['setting_key' => 'tts_ffmpeg_bin_path',      'setting_value' => '/usr/bin/ffmpeg',       'setting_group' => 'audio'],
            ['setting_key' => 'tts_default_format',       'setting_value' => 'mp3_128',               'setting_group' => 'audio'],
            ['setting_key' => 'tts_default_loudnorm',     'setting_value' => '1',                     'setting_group' => 'audio'],
            ['setting_key' => 'tts_sync_threshold_chars', 'setting_value' => '400',                   'setting_group' => 'queue'],
            ['setting_key' => 'tts_chunk_target_chars',   'setting_value' => '380',                   'setting_group' => 'queue'],
            ['setting_key' => 'tts_max_request_chars',    'setting_value' => '25000',                 'setting_group' => 'quota'],
            ['setting_key' => 'tts_default_daily_quota',  'setting_value' => '50000',                 'setting_group' => 'quota'],
            ['setting_key' => 'tts_retention_days',       'setting_value' => '90',                    'setting_group' => 'storage'],
            [
                'setting_key'   => 'tts_role_permission_map',
                'setting_value' => json_encode([
                    'by_role_id' => [
                        '1' => 'TTS_ADMIN',
                    ],
                    'by_role_name' => [
                        'Administrator'   => 'TTS_ADMIN',
                        'Super Admin'     => 'TTS_ADMIN',
                        'MISO Admin'      => 'TTS_ADMIN',
                        'MISO'            => 'TTS_ADMIN',
                        'Editor'          => 'TTS_EDITOR',
                        'PIO'             => 'TTS_EDITOR',
                        'Department Head' => 'TTS_EDITOR',
                        'Secretary'       => 'TTS_EDITOR',
                        'Creator'         => 'TTS_CREATOR',
                        'Staff'           => 'TTS_CREATOR',
                        'Encoder'         => 'TTS_CREATOR',
                        'Viewer'          => 'TTS_VIEWER',
                    ],
                    'default_authenticated_role' => 'TTS_CREATOR',
                ], JSON_UNESCAPED_SLASHES),
                'setting_group' => 'engine',
            ],
        ];

        $table = $this->db->table('tts_settings');
        foreach ($defaults as $row) {
            $existing = $table->where('setting_key', $row['setting_key'])->get()->getRowArray();
            if ($existing === null) {
                $table->insert([
                    'setting_key'   => $row['setting_key'],
                    'setting_value' => $row['setting_value'],
                    'setting_group' => $row['setting_group'],
                    'updated_by'    => null,
                    'updated_at'    => $now,
                ]);
            }
        }
    }

    private function seedVoicePresets(string $now): void
    {
        $presets = [
            [
                'preset_name'        => 'Public Advisory — Warm Female',
                'engine_driver'      => 'kokoro',
                'voice_code'         => 'af_heart',
                'language_code'      => 'en-us',
                'speech_rate'        => '1.00',
                'pitch_shift'        => '0.0',
                'silence_padding_ms' => 300,
            ],
            [
                'preset_name'        => 'Executive Bulletin — Authoritative Male',
                'engine_driver'      => 'kokoro',
                'voice_code'         => 'am_michael',
                'language_code'      => 'en-us',
                'speech_rate'        => '0.98',
                'pitch_shift'        => '0.0',
                'silence_padding_ms' => 350,
            ],
            [
                'preset_name'        => 'Frontline Kiosk — Crisp Neutral',
                'engine_driver'      => 'kokoro',
                'voice_code'         => 'af_bella',
                'language_code'      => 'en-us',
                'speech_rate'        => '1.02',
                'pitch_shift'        => '0.0',
                'silence_padding_ms' => 250,
            ],
            [
                'preset_name'        => 'Legislative & Minutes Reader',
                'engine_driver'      => 'kokoro',
                'voice_code'         => 'bm_george',
                'language_code'      => 'en-gb',
                'speech_rate'        => '0.95',
                'pitch_shift'        => '0.0',
                'silence_padding_ms' => 400,
            ],
            [
                'preset_name'        => 'Fast Batch — Low-Resource Fallback',
                'engine_driver'      => 'piper',
                'voice_code'         => 'en_US-lessac-medium',
                'language_code'      => 'en-us',
                'speech_rate'        => '1.00',
                'pitch_shift'        => '0.0',
                'silence_padding_ms' => 250,
            ],
        ];

        $table = $this->db->table('tts_voice_presets');
        foreach ($presets as $preset) {
            $existing = $table
                ->where('user_id', null)
                ->where('is_shared', 1)
                ->where('preset_name', $preset['preset_name'])
                ->get()
                ->getRowArray();

            if ($existing === null) {
                $table->insert([
                    'user_id'            => null,
                    'preset_name'        => $preset['preset_name'],
                    'engine_driver'      => $preset['engine_driver'],
                    'voice_code'         => $preset['voice_code'],
                    'language_code'      => $preset['language_code'],
                    'speech_rate'        => $preset['speech_rate'],
                    'pitch_shift'        => $preset['pitch_shift'],
                    'silence_padding_ms' => $preset['silence_padding_ms'],
                    'is_shared'          => 1,
                    'created_at'         => $now,
                    'updated_at'         => $now,
                ]);
            }
        }
    }

    private function seedPronunciations(string $now): void
    {
        $rules = [
            // Statutory citations
            ['term_pattern' => '\bRA\s+(\d+)\b',          'phonetic_replacement' => 'Republic Act $1',                     'is_regex' => 1, 'priority_order' => 10],
            ['term_pattern' => '\bEO\s+(\d+)\b',          'phonetic_replacement' => 'Executive Order $1',                  'is_regex' => 1, 'priority_order' => 10],
            ['term_pattern' => '\bSB\s+Res\.?\s*No\.?\b', 'phonetic_replacement' => 'Sangguniang Bayan Resolution Number', 'is_regex' => 1, 'priority_order' => 10],

            // Currency
            ['term_pattern' => '(?:Php|₱)\s*([0-9,]+(?:\.[0-9]{1,2})?)', 'phonetic_replacement' => '$1 pesos', 'is_regex' => 1, 'priority_order' => 15],
            ['term_pattern' => 'Php', 'phonetic_replacement' => 'pesos', 'is_regex' => 0, 'priority_order' => 90],
            ['term_pattern' => '₱',   'phonetic_replacement' => 'pesos', 'is_regex' => 0, 'priority_order' => 90],

            // Titles & Legislative terms
            ['term_pattern' => '\bBrgy\.?',           'phonetic_replacement' => 'Barangay',          'is_regex' => 1, 'priority_order' => 20],
            ['term_pattern' => '\bHon\.?',            'phonetic_replacement' => 'Honorable',         'is_regex' => 1, 'priority_order' => 20],
            ['term_pattern' => '\bAtty\.?',           'phonetic_replacement' => 'Attorney',          'is_regex' => 1, 'priority_order' => 20],
            ['term_pattern' => '\bEngr\.?',           'phonetic_replacement' => 'Engineer',          'is_regex' => 1, 'priority_order' => 20],
            ['term_pattern' => 'Punong Barangay',     'phonetic_replacement' => 'Poo-nong Bah-rahng-gay', 'is_regex' => 0, 'priority_order' => 25],
            ['term_pattern' => 'Kagawad',             'phonetic_replacement' => 'Kah-gah-wahd',      'is_regex' => 0, 'priority_order' => 25],
            ['term_pattern' => 'Sangguniang Bayan',   'phonetic_replacement' => 'Sahng-goo-nee-ahng Bah-yahn', 'is_regex' => 0, 'priority_order' => 25],

            // Municipal & National Offices
            ['term_pattern' => 'BAC-TWG', 'phonetic_replacement' => 'Bids and Awards Committee Technical Working Group', 'is_regex' => 0, 'priority_order' => 30],
            ['term_pattern' => 'BPLO',    'phonetic_replacement' => 'Business Permits and Licensing Office',             'is_regex' => 0, 'priority_order' => 30],
            ['term_pattern' => 'MSWDO',   'phonetic_replacement' => 'Municipal Social Welfare and Development Office',   'is_regex' => 0, 'priority_order' => 30],
            ['term_pattern' => 'MDRRMO',  'phonetic_replacement' => 'Municipal Disaster Risk Reduction and Management Office', 'is_regex' => 0, 'priority_order' => 30],
            ['term_pattern' => 'MPDO',    'phonetic_replacement' => 'Municipal Planning and Development Office',         'is_regex' => 0, 'priority_order' => 30],
            ['term_pattern' => 'MISO',    'phonetic_replacement' => 'Management Information Systems Office',             'is_regex' => 0, 'priority_order' => 30],
            ['term_pattern' => 'COA',     'phonetic_replacement' => 'Commission on Audit',                             'is_regex' => 0, 'priority_order' => 30],
            ['term_pattern' => 'DILG',    'phonetic_replacement' => 'Department of the Interior and Local Government', 'is_regex' => 0, 'priority_order' => 30],
            ['term_pattern' => 'ARTA',    'phonetic_replacement' => 'Anti-Red Tape Authority',                         'is_regex' => 0, 'priority_order' => 30],

            // Paete, Laguna Barangays
            ['term_pattern' => 'Quinale',          'phonetic_replacement' => 'Kee-nah-leh',          'is_regex' => 0, 'priority_order' => 40],
            ['term_pattern' => 'Maytoong',         'phonetic_replacement' => 'May-toh-ohng',         'is_regex' => 0, 'priority_order' => 40],
            ['term_pattern' => 'Ibaba del Norte',  'phonetic_replacement' => 'Ee-bah-bah del Nor-teh', 'is_regex' => 0, 'priority_order' => 40],
            ['term_pattern' => 'Ibaba del Sur',    'phonetic_replacement' => 'Ee-bah-bah del Soor',  'is_regex' => 0, 'priority_order' => 40],
            ['term_pattern' => 'Ilaya del Norte',  'phonetic_replacement' => 'Ee-lah-yah del Nor-teh', 'is_regex' => 0, 'priority_order' => 40],
            ['term_pattern' => 'Ilaya del Sur',    'phonetic_replacement' => 'Ee-lah-yah del Soor',  'is_regex' => 0, 'priority_order' => 40],
            ['term_pattern' => 'Bangkusay',        'phonetic_replacement' => 'Bahng-koo-say',        'is_regex' => 0, 'priority_order' => 40],
            ['term_pattern' => 'Bagumbayan',       'phonetic_replacement' => 'Bah-goom-bah-yahn',    'is_regex' => 0, 'priority_order' => 40],
            ['term_pattern' => 'Ermita',           'phonetic_replacement' => 'Er-mee-tah',           'is_regex' => 0, 'priority_order' => 40],
        ];

        $table = $this->db->table('tts_pronunciations');
        foreach ($rules as $rule) {
            $existing = $table
                ->where('user_id', null)
                ->where('term_pattern', $rule['term_pattern'])
                ->get()
                ->getRowArray();

            if ($existing === null) {
                $table->insert([
                    'user_id'              => null,
                    'term_pattern'         => $rule['term_pattern'],
                    'phonetic_replacement' => $rule['phonetic_replacement'],
                    'is_regex'             => $rule['is_regex'],
                    'priority_order'       => $rule['priority_order'],
                    'is_active'            => 1,
                    'created_at'           => $now,
                    'updated_at'           => $now,
                ]);
            }
        }
    }
}
