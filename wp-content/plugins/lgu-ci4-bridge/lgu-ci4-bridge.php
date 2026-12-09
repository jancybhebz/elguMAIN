<?php
/**
 * Plugin Name:       LGU CI4 Bridge
 * Plugin URI:        https://paete.gov.ph
 * Description:       Decoupled REST API bridge connecting Municipal Government of Paete CodeIgniter 4 systems to WordPress Custom Post Types.
 * Version:           1.0.0
 * Requires at least: 6.2
 * Requires PHP:      8.1
 * Author:            Municipal Government of Paete (MISO)
 * License:           GPL-2.0-or-later
 * Text Domain:       lgu-ci4-bridge
 */

if (! defined('ABSPATH')) {
    exit;
}

define('LGU_BRIDGE_VERSION', '1.0.0');
define('LGU_BRIDGE_PLUGIN_FILE', __FILE__);
define('LGU_BRIDGE_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('LGU_BRIDGE_PLUGIN_URL', plugin_dir_url(__FILE__));
define('LGU_BRIDGE_REST_NAMESPACE', 'lgu-bridge/v1');

require_once LGU_BRIDGE_PLUGIN_DIR . 'includes/class-auth-validator.php';
require_once LGU_BRIDGE_PLUGIN_DIR . 'includes/class-field-sanitizer.php';
require_once LGU_BRIDGE_PLUGIN_DIR . 'includes/class-cpt-registrar.php';
require_once LGU_BRIDGE_PLUGIN_DIR . 'includes/class-rest-endpoints.php';
require_once LGU_BRIDGE_PLUGIN_DIR . 'includes/class-webhook-emitter.php';
require_once LGU_BRIDGE_PLUGIN_DIR . 'includes/class-cron-maintenance.php';

if (is_admin()) {
    require_once LGU_BRIDGE_PLUGIN_DIR . 'admin/class-bridge-settings-page.php';
}

register_activation_hook(__FILE__, 'lgu_bridge_activate');
register_deactivation_hook(__FILE__, 'lgu_bridge_deactivate');

/**
 * Plugin activation: provisions guarded upload directories and schedules WP-Cron hooks.
 */
function lgu_bridge_activate(): void
{
    $upload_dir = wp_upload_dir();
    $base_dir   = trailingslashit($upload_dir['basedir']);
    $dirs       = [
        $base_dir . 'lgu-bridge-tmp',
        $base_dir . 'lgu',
    ];

    foreach ($dirs as $dir) {
        if (! file_exists($dir)) {
            wp_mkdir_p($dir);
        }

        $index_file = trailingslashit($dir) . 'index.php';
        if (! file_exists($index_file)) {
            file_put_contents($index_file, "<?php\n// Silence is golden.\n");
        }

        $htaccess_file = trailingslashit($dir) . '.htaccess';
        if (! file_exists($htaccess_file)) {
            $rules = "<FilesMatch \"\\.(?:php|phtml|phar|cgi|pl|py|sh)$\">\n    Require all denied\n</FilesMatch>\nOptions -Indexes\n";
            file_put_contents($htaccess_file, $rules);
        }
    }

    LGU_Bridge_CPT_Registrar::register_all();
    flush_rewrite_rules();

    if (! wp_next_scheduled('lgu_bridge_hourly_maintenance')) {
        wp_schedule_event(time() + 60, 'hourly', 'lgu_bridge_hourly_maintenance');
    }
    if (! wp_next_scheduled('lgu_bridge_daily_media_cleanup')) {
        wp_schedule_event(time() + 300, 'daily', 'lgu_bridge_daily_media_cleanup');
    }
}

/**
 * Plugin deactivation: clears scheduled WP-Cron hooks.
 */
function lgu_bridge_deactivate(): void
{
    wp_clear_scheduled_hook('lgu_bridge_hourly_maintenance');
    wp_clear_scheduled_hook('lgu_bridge_daily_media_cleanup');
    flush_rewrite_rules();
}

add_action('plugins_loaded', static function (): void {
    LGU_Bridge_CPT_Registrar::init();
    LGU_Bridge_REST_Endpoints::init();
    LGU_Bridge_Webhook_Emitter::init();
    LGU_Bridge_Cron_Maintenance::init();

    if (is_admin()) {
        LGU_Bridge_Settings_Page::init();
    }
});
