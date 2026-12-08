<?php

namespace Config;

use CodeIgniter\Filters\Cors;
use CodeIgniter\Filters\CSRF;
use App\Filters\Authorization;
use App\Filters\Authentication;
use App\Filters\Administrator;
use App\Filters\ApplicationSecurityHeaders;
use App\Filters\CimsPermission;
use App\Filters\CimsEnabled;
use App\Filters\WaterworksPermission;
use App\Filters\PublicMarketPermission;
use App\Filters\FleetPermission;
use App\Filters\BusinessPermitPermission;
use App\Filters\HrSystemPermission;
use App\Filters\TreasuryPermission;
use App\Filters\TdmsPermission;
use App\Filters\ImsPermission;
use App\Filters\MisoPermission;
use App\Filters\RoleFilter;
use App\Filters\SocialWelfarePermission;
use App\Filters\LegislativePermission;
use App\Filters\LegislativeRoleFilter;
use App\Filters\MaintenanceModeFilter;
use App\Filters\BudgetAuthFilter;
use App\Filters\PbxPermissionFilter;
use App\Filters\PbxWebhookAuthFilter;
use App\Filters\TtsPermissionFilter;
use App\Filters\WpPermissionFilter;
use App\Filters\WpWebhookAuthFilter;
use App\Filters\WpWebhookThrottleFilter;
use CodeIgniter\Filters\Honeypot;
use CodeIgniter\Filters\PageCache;
use CodeIgniter\Filters\ForceHTTPS;
use CodeIgniter\Filters\DebugToolbar;
use CodeIgniter\Filters\InvalidChars;
use CodeIgniter\Filters\SecureHeaders;
use CodeIgniter\Filters\PerformanceMetrics;
use CodeIgniter\Config\Filters as BaseFilters;

class Filters extends BaseFilters
{
    /**
     * Configures aliases for Filter classes to
     * make reading things nicer and simpler.
     *
     * @var array<string, class-string|list<class-string>>
     *
     * [filter_name => classname]
     * or [filter_name => [classname1, classname2, ...]]
     */
    public array $aliases = [
        'csrf'          => CSRF::class,
        'toolbar'       => DebugToolbar::class,
        'honeypot'      => Honeypot::class,
        'invalidchars'  => InvalidChars::class,
        'secureheaders' => SecureHeaders::class,
        'applicationsecurity' => ApplicationSecurityHeaders::class,
        'cors'          => Cors::class,
        'forcehttps'    => ForceHTTPS::class,
        'pagecache'     => PageCache::class,
        'performance'   => PerformanceMetrics::class,
        'isLoggedIn'    => Authentication::class,
        'isGranted'     => Authorization::class,
        'isAdmin'       => Administrator::class,
        'cimsPermission' => CimsPermission::class,
        'cimsEnabled' => CimsEnabled::class,
        'waterworksPermission' => WaterworksPermission::class,
        'waterworksApiAuth' => \App\Filters\WaterworksApiAuth::class,
        'publicMarketPermission' => PublicMarketPermission::class,
        'fleetPermission' => FleetPermission::class,
        'businessPermitPermission' => BusinessPermitPermission::class,
        'hrSystemPermission' => HrSystemPermission::class,
        'treasuryPermission' => TreasuryPermission::class,
        'tdmsPermission' => TdmsPermission::class,
        'imsPermission' => ImsPermission::class,
        'misoPermission' => MisoPermission::class,
        'roleFilter'    => RoleFilter::class,
        'swPermission'  => SocialWelfarePermission::class,
        'legisPermission' => LegislativePermission::class,
        'legislativeRole' => LegislativeRoleFilter::class,
        'maintenanceMode' => MaintenanceModeFilter::class,
        'budgetAuth'    => BudgetAuthFilter::class,
        'pbxPermission'       => PbxPermissionFilter::class,
        'pbxWebhookAuth'      => PbxWebhookAuthFilter::class,
        'wpPermission'        => WpPermissionFilter::class,
        'tts_perm'            => TtsPermissionFilter::class,
        'wp_webhook_auth'     => WpWebhookAuthFilter::class,
        'wp_webhook_throttle' => WpWebhookThrottleFilter::class,
    ];

    /**
     * List of special required filters.
     *
     * The filters listed here are special. They are applied before and after
     * other kinds of filters, and always applied even if a route does not exist.
     *
     * Filters set by default provide framework functionality. If removed,
     * those functions will no longer work.
     *
     * @see https://codeigniter.com/user_guide/incoming/filters.html#provided-filters
     *
     * @var array{before: list<string>, after: list<string>}
     */
    public array $required = [
        'before' => [
            'forcehttps', // Force Global Secure Requests
            'pagecache',  // Web Page Caching
        ],
        'after' => [
            'pagecache',   // Web Page Caching
            'performance', // Performance Metrics
        ],
    ];

    /**
     * List of filter aliases that are always
     * applied before and after every request.
     *
     * @var array<string, array<string, array<string, string>>>|array<string, list<string>>
     */
    public array $globals = [
        'before' => [
            'maintenanceMode',
            'isLoggedIn' => ['except' => ['/', 'register', 'login', 'auth/sso/*', 'auth/entra/*', 'miso/track/*', 'cims/verify/*', 'fleet/verify_vehicle/*', 'fleet/verify_trip/*', 'fleet/verify_fuel/*', 'transactions/verify/*', 'documents/verify/*', 'social-welfare/verify/*', 'legislative/verify/*', 'ordinances', 'ordinances/*', 'business-permits/verify/*', 'api/waterworks/v1/*', 'api/pbx/webhook', 'api/pbx/webhook/*', 'api/webhooks/wordpress', 'api/webhooks/wordpress/*']],
            'isGranted'  => ['except' => ['/', 'register', 'login', 'logout', 'blocked', 'auth/sso/*', 'auth/entra/*', 'miso/track/*', 'cims/verify/*', 'fleet/verify_vehicle/*', 'fleet/verify_trip/*', 'fleet/verify_fuel/*', 'transactions/verify/*', 'documents/verify/*', 'social-welfare/verify/*', 'legislative/verify/*', 'ordinances', 'ordinances/*', 'sb-legislative', 'sb-legislative/*', 'business-permits/verify/*', 'api/waterworks/v1/*', 'api/pbx/webhook', 'api/pbx/webhook/*', 'admin/pbx', 'admin/pbx/*', 'api/webhooks/wordpress', 'api/webhooks/wordpress/*', 'system-preferences/wordpress', 'system-preferences/wordpress/*', 'tts', 'tts/*']],
            'csrf'       => ['except' => ['auth/sso/acs', 'auth/sso/sls', 'api/waterworks/v1/*', 'api/pbx/webhook', 'api/pbx/webhook/*', 'api/webhooks/wordpress', 'api/webhooks/wordpress/*']],
            // 'invalidchars',
        ],
        'after' => [
            'secureheaders',
            'applicationsecurity',
            'toolbar' => ['except' => ['api/*']],
        ],
    ];

    /**
     * List of filter aliases that works on a
     * particular HTTP method (GET, POST, etc.).
     *
     * Example:
     * 'POST' => ['foo', 'bar']
     *
     * If you use this, you should disable auto-routing because auto-routing
     * permits any HTTP method to access a controller. Accessing the controller
     * with a method you don't expect could bypass the filter.
     *
     * @var array<string, list<string>>
     */
    public array $methods = [];

    /**
     * List of filter aliases that should run on any
     * before or after URI patterns.
     *
     * Example:
     * 'isLoggedIn' => ['before' => ['account/*', 'profiles/*']]
     *
     * @var array<string, array<string, list<string>>>
     */
    public array $filters = [];
}
