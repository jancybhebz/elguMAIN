<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class PbxDefaultSeeder extends Seeder
{
    public function run(): void
    {
        $now = date('Y-m-d H:i:s');

        $settings = [
            // Connection & Auth
            ['connection', 'master_enabled', '0', 'bool', 0],
            ['connection', 'base_url', 'http://192.168.10.45', 'string', 0],
            ['connection', 'oauth_token_url', 'http://192.168.10.45/admin/api/api/token', 'string', 0],
            ['connection', 'graphql_url', 'http://192.168.10.45/admin/api/api/gql', 'string', 0],
            ['connection', 'oauth_scopes', 'gql:cdr:read gql:core:read gql:ringgroups:read gql:queues:read', 'string', 0],
            ['connection', 'client_id', '', 'string', 0],
            ['connection', 'client_secret', '', 'encrypted', 1],
            ['connection', 'verify_ssl', '0', 'bool', 0],
            ['connection', 'http_timeout', '4', 'int', 0],
            ['connection', 'ami_host', '192.168.10.45', 'string', 0],
            ['connection', 'ami_port', '5038', 'int', 0],
            ['connection', 'ami_user', 'lgu_ci4_originate', 'string', 0],
            ['connection', 'ami_secret', '', 'encrypted', 1],
            ['connection', 'pbx_timezone', 'Asia/Manila', 'string', 0],

            // Routing & CDR Sync
            ['routing', 'cdr_sync_enabled', '1', 'bool', 0],
            ['routing', 'cdr_lookback_minutes', '5', 'int', 0],
            ['routing', 'last_cdr_sync_at', '', 'string', 0],
            ['routing', 'recordings_base_path', '/var/spool/asterisk/monitor', 'string', 0],

            // Webhooks & Screen-pop
            ['webhooks', 'webhook_enabled', '1', 'bool', 0],
            ['webhooks', 'webhook_secret', '', 'encrypted', 1],
            ['webhooks', 'webhook_allowed_ips', '192.168.10.45', 'string', 0],
            ['webhooks', 'screenpop_transport', 'sse', 'string', 0],
            ['webhooks', 'screenpop_ttl_seconds', '45', 'int', 0],

            // TTS & SFTP Deployment
            ['tts', 'tts_engine', 'local_piper', 'string', 0],
            ['tts', 'tts_default_language', 'fil-PH', 'string', 0],
            ['tts', 'tts_default_voice', 'fil-PH-Standard-A', 'string', 0],
            ['tts', 'tts_api_endpoint', '', 'string', 0],
            ['tts', 'tts_api_key', '', 'encrypted', 1],
            ['tts', 'tts_sftp_host', '192.168.10.45', 'string', 0],
            ['tts', 'tts_sftp_port', '22', 'int', 0],
            ['tts', 'tts_sftp_user', 'lgu-tts-deploy', 'string', 0],
            ['tts', 'tts_sftp_private_key', '', 'encrypted', 1],
            ['tts', 'tts_sftp_remote_path', '/var/lib/asterisk/sounds/en/custom/lgu', 'string', 0],
            ['tts', 'tts_max_trunk_channels', '5', 'int', 0],

            // Safeguards & RA 10173 Privacy
            ['safeguards', 'allowed_dial_regex', '^(09\d{9}|\+639\d{9}|0\d{7,9}|\d{3,4})$', 'string', 0],
            ['safeguards', 'privacy_mask_exports_default', '1', 'bool', 0],
            ['safeguards', 'privacy_mask_mswdo_strict', '1', 'bool', 0],
        ];

        $settingsTable = $this->db->table('lgu_pbx_settings');
        foreach ($settings as [$group, $key, $value, $type, $sensitive]) {
            $exists = $settingsTable
                ->where('setting_group', $group)
                ->where('setting_key', $key)
                ->countAllResults() > 0;

            if (! $exists) {
                $settingsTable->insert([
                    'setting_group' => $group,
                    'setting_key'   => $key,
                    'setting_value' => $value,
                    'value_type'    => $type,
                    'is_sensitive'  => $sensitive,
                    'created_at'    => $now,
                    'updated_at'    => $now,
                ]);
            }
        }

        // Canonical PBX RBAC Permissions (granted to Super Administrator role_id = 1)
        $permissions = [
            'pbx.settings.view',
            'pbx.settings.manage',
            'pbx.routing.manage',
            'pbx.calls.view_own',
            'pbx.calls.view_office',
            'pbx.calls.view_all',
            'pbx.recordings.play',
            'pbx.calls.originate',
            'pbx.tts.manage',
            'pbx.broadcast.manage',
            'pbx.pii.unmask',
        ];

        $permTable = $this->db->table('lgu_pbx_role_permissions');
        foreach ($permissions as $permKey) {
            $exists = $permTable
                ->where('role_id', 1)
                ->where('permission_key', $permKey)
                ->countAllResults() > 0;

            if (! $exists) {
                $permTable->insert([
                    'role_id'        => 1,
                    'permission_key' => $permKey,
                    'created_at'     => $now,
                    'updated_at'     => $now,
                ]);
            }
        }
    }
}
