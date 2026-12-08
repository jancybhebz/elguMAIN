<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class WordpressIntegrationSeeder extends Seeder
{
    public function run(): void
    {
        $now = gmdate('Y-m-d H:i:s');

        $globalSettings = [
            [
                'setting_group' => 'global',
                'setting_key'   => 'global_sync_enabled',
                'setting_value' => '1',
                'value_type'    => 'boolean',
                'is_encrypted'  => 0,
            ],
            [
                'setting_group' => 'global',
                'setting_key'   => 'wp_base_url',
                'setting_value' => 'https://paete.gov.ph',
                'value_type'    => 'string',
                'is_encrypted'  => 0,
            ],
            [
                'setting_group' => 'global',
                'setting_key'   => 'hmac_key_id',
                'setting_value' => 'lgu_paete_prod_v1',
                'value_type'    => 'string',
                'is_encrypted'  => 0,
            ],
            [
                'setting_group' => 'global',
                'setting_key'   => 'http_timeout_seconds',
                'setting_value' => '15',
                'value_type'    => 'integer',
                'is_encrypted'  => 0,
            ],
            [
                'setting_group' => 'global',
                'setting_key'   => 'worker_batch_size',
                'setting_value' => '20',
                'value_type'    => 'integer',
                'is_encrypted'  => 0,
            ],
            [
                'setting_group' => 'global',
                'setting_key'   => 'max_retry_attempts',
                'setting_value' => '5',
                'value_type'    => 'integer',
                'is_encrypted'  => 0,
            ],
            [
                'setting_group' => 'global',
                'setting_key'   => 'circuit_breaker_threshold',
                'setting_value' => '5',
                'value_type'    => 'integer',
                'is_encrypted'  => 0,
            ],
            [
                'setting_group' => 'global',
                'setting_key'   => 'log_retention_days',
                'setting_value' => '90',
                'value_type'    => 'integer',
                'is_encrypted'  => 0,
            ],
            [
                'setting_group' => 'global',
                'setting_key'   => 'dispatch_mode',
                'setting_value' => 'async_queue',
                'value_type'    => 'string',
                'is_encrypted'  => 0,
            ],
            [
                'setting_group' => 'global',
                'setting_key'   => 'circuit_breaker_tripped',
                'setting_value' => '0',
                'value_type'    => 'boolean',
                'is_encrypted'  => 0,
            ],
            [
                'setting_group' => 'global',
                'setting_key'   => 'consecutive_failures',
                'setting_value' => '0',
                'value_type'    => 'integer',
                'is_encrypted'  => 0,
            ],
        ];

        $modulePresets = self::defaultModulePresets();
        $rows = $globalSettings;
        foreach ($modulePresets as $settingKey => $preset) {
            $rows[] = [
                'setting_group' => 'modules',
                'setting_key'   => $settingKey,
                'setting_value' => json_encode($preset, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
                'value_type'    => 'json',
                'is_encrypted'  => 0,
            ];
        }

        $table = $this->db->table('wp_integration_settings');
        foreach ($rows as $row) {
            $existing = $table->where('setting_group', $row['setting_group'])
                ->where('setting_key', $row['setting_key'])
                ->get()
                ->getRowArray();

            if ($existing !== null) {
                $table->where('id', $existing['id'])->update([
                    'setting_value' => $row['setting_value'],
                    'value_type'    => $row['value_type'],
                    'is_encrypted'  => $row['is_encrypted'],
                    'updated_at'    => $now,
                ]);
            } else {
                $row['created_at'] = $now;
                $row['updated_at'] = $now;
                $table->insert($row);
            }
        }
    }

    /**
     * Canonical default presets for the 5 LGU modules.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function defaultModulePresets(): array
    {
        return [
            'module_ordinances' => [
                'module'                 => 'ordinances',
                'label'                  => 'Sangguniang Bayan Ordinances (RA 7160)',
                'enabled'                => true,
                'wp_post_type'           => 'lgu_ordinance',
                'default_post_status'    => 'publish',
                'allow_auto_terms'       => true,
                'in_place_media_replace' => true,
                'max_file_size_mb'       => 15,
                'allowed_mimes'          => ['application/pdf'],
                'taxonomies'             => [
                    'category' => 'ordinance_category',
                    'year'     => 'ordinance_year',
                    'tags'     => 'ordinance_tag',
                ],
            ],
            'module_resolutions' => [
                'module'                 => 'resolutions',
                'label'                  => 'Sangguniang Bayan Resolutions (RA 7160)',
                'enabled'                => true,
                'wp_post_type'           => 'lgu_resolution',
                'default_post_status'    => 'publish',
                'allow_auto_terms'       => true,
                'in_place_media_replace' => true,
                'max_file_size_mb'       => 15,
                'allowed_mimes'          => ['application/pdf'],
                'taxonomies'             => [
                    'category' => 'resolution_category',
                    'year'     => 'resolution_year',
                    'tags'     => 'resolution_tag',
                ],
            ],
            'module_bids_awards' => [
                'module'                 => 'bids_awards',
                'label'                  => 'Bids & Awards / Procurement (RA 12009 / RA 9184)',
                'enabled'                => true,
                'wp_post_type'           => 'lgu_bid_notice',
                'default_post_status'    => 'publish',
                'allow_auto_terms'       => true,
                'in_place_media_replace' => true,
                'max_file_size_mb'       => 20,
                'allowed_mimes'          => ['application/pdf'],
                'taxonomies'             => [
                    'category' => 'procurement_mode',
                    'status'   => 'bid_status',
                    'tags'     => 'procurement_tag',
                ],
            ],
            'module_advisories' => [
                'module'                 => 'advisories',
                'label'                  => 'Public Advisories & Announcements',
                'enabled'                => true,
                'wp_post_type'           => 'lgu_advisory',
                'default_post_status'    => 'publish',
                'allow_auto_terms'       => true,
                'in_place_media_replace' => true,
                'max_file_size_mb'       => 10,
                'allowed_mimes'          => ['image/jpeg', 'image/png', 'image/webp', 'application/pdf'],
                'taxonomies'             => [
                    'category' => 'advisory_category',
                    'urgency'  => 'advisory_urgency',
                ],
            ],
            'module_citizen_services' => [
                'module'                 => 'citizen_services',
                'label'                  => "ARTA Citizen's Charter Services (RA 11032)",
                'enabled'                => true,
                'wp_post_type'           => 'lgu_service',
                'default_post_status'    => 'publish',
                'allow_auto_terms'       => true,
                'in_place_media_replace' => true,
                'max_file_size_mb'       => 10,
                'allowed_mimes'          => ['application/pdf', 'image/jpeg', 'image/png'],
                'taxonomies'             => [
                    'office'   => 'service_office',
                    'category' => 'service_category',
                ],
            ],
        ];
    }
}
