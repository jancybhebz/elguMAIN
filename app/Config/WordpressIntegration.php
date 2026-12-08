<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Configuration defaults for the Municipal LGU WordPress Integration Module.
 */
class WordpressIntegration extends BaseConfig
{
    /**
     * Default WordPress REST API namespace for the LGU CI4 Bridge plugin.
     */
    public string $apiNamespace = '/wp-json/lgu-bridge/v1';

    /**
     * Maximum allowed clock skew (in seconds) for HMAC request timestamps.
     */
    public int $clockSkewToleranceSeconds = 300;

    /**
     * Nonce replay protection TTL in seconds.
     */
    public int $nonceTtlSeconds = 600;

    /**
     * Cache key and TTL (seconds) for hydrated integration settings.
     */
    public string $settingsCacheKey = 'wp_integration_settings_all';
    public int $settingsCacheTtl = 300;

    /**
     * Exponential backoff schedule in seconds: 1m, 5m, 15m, 45m, 2h.
     *
     * @var list<int>
     */
    public array $backoffScheduleSeconds = [60, 300, 900, 2700, 7200];

    /**
     * Human-readable labels matching $backoffScheduleSeconds.
     *
     * @var list<string>
     */
    public array $backoffLabels = ['1m', '5m', '15m', '45m', '2h'];

    /**
     * Canonical LGU module registry keys.
     *
     * @var list<string>
     */
    public array $canonicalModules = [
        'ordinances',
        'resolutions',
        'bids_awards',
        'advisories',
        'citizen_services',
    ];

    /**
     * Display timezone for Philippine LGU operational timestamps.
     */
    public string $displayTimezone = 'Asia/Manila';

    /**
     * Inbound webhook rate limit (requests per minute per IP).
     */
    public int $webhookRateLimitPerMinute = 60;
}
