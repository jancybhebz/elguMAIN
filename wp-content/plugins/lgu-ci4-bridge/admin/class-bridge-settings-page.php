<?php

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Renders Settings > LGU CI4 Bridge in wp-admin for manage_options administrators.
 */
class LGU_Bridge_Settings_Page
{
    public static function init(): void
    {
        add_action('admin_menu', [self::class, 'add_menu']);
        add_action('admin_post_lgu_bridge_save_settings', [self::class, 'handle_save']);
    }

    public static function add_menu(): void
    {
        add_options_page(
            'LGU CI4 Bridge',
            'LGU CI4 Bridge',
            'manage_options',
            'lgu-ci4-bridge',
            [self::class, 'render']
        );
    }

    public static function handle_save(): void
    {
        if (! current_user_can('manage_options')) {
            wp_die('Unauthorized', 403);
        }
        check_admin_referer('lgu_bridge_settings_nonce');

        update_option('lgu_bridge_hmac_key_id', sanitize_text_field((string) ($_POST['hmac_key_id'] ?? '')), false);
        update_option('lgu_bridge_cidr_allowlist', sanitize_textarea_field((string) ($_POST['cidr_allowlist'] ?? '')), false);
        update_option('lgu_bridge_ci4_webhook_url', esc_url_raw((string) ($_POST['ci4_webhook_url'] ?? '')), false);
        update_option('lgu_bridge_service_author_id', absint($_POST['service_author_id'] ?? 1), false);

        $new_secret = trim((string) ($_POST['hmac_secret'] ?? ''));
        if ($new_secret !== '' && ! defined('LGU_BRIDGE_HMAC_SECRET')) {
            LGU_Bridge_Auth_Validator::save_hmac_secret($new_secret);
        }

        $all_cpts     = array_keys(LGU_Bridge_CPT_Registrar::definitions());
        $enabled_cpts = array_map('sanitize_key', (array) ($_POST['enabled_cpts'] ?? []));
        $disabled     = array_values(array_diff($all_cpts, $enabled_cpts));
        update_option('lgu_bridge_disabled_cpts', $disabled, false);

        flush_rewrite_rules();

        wp_safe_redirect(add_query_arg(['page' => 'lgu-ci4-bridge', 'updated' => '1'], admin_url('options-general.php')));
        exit;
    }

    public static function render(): void
    {
        if (! current_user_can('manage_options')) {
            return;
        }

        $endpoint_base = rest_url(LGU_BRIDGE_REST_NAMESPACE);
        $key_id        = (string) get_option('lgu_bridge_hmac_key_id', 'lgu_paete_prod_v1');
        $cidr_list     = (string) get_option('lgu_bridge_cidr_allowlist', '');
        $webhook_url   = (string) get_option('lgu_bridge_ci4_webhook_url', '');
        $author_id     = (int) get_option('lgu_bridge_service_author_id', 1);
        $disabled_cpts = (array) get_option('lgu_bridge_disabled_cpts', []);
        $has_constant  = defined('LGU_BRIDGE_HMAC_SECRET') && LGU_BRIDGE_HMAC_SECRET !== '';
        $has_secret    = LGU_Bridge_Auth_Validator::get_hmac_secret() !== '';
        $activity_log  = (array) get_option('lgu_bridge_activity_log', []);
        ?>
        <div class="wrap">
            <h1>LGU CI4 Bridge &mdash; Municipal Government of Paete</h1>
            <?php if (! empty($_GET['updated'])) : ?>
                <div class="notice notice-success is-dismissible"><p>Settings saved.</p></div>
            <?php endif; ?>

            <div class="card" style="max-width:900px;padding:16px;margin-top:16px;">
                <h2 style="margin-top:0;">Bridge Diagnostics &amp; Endpoint</h2>
                <p><strong>REST Base URL:</strong> <code><?php echo esc_html($endpoint_base); ?></code></p>
                <p>
                    <strong>Server UTC Time:</strong> <code><?php echo esc_html(gmdate('Y-m-d H:i:s \U\T\C')); ?></code> &bull;
                    <strong>PHP Upload Max:</strong> <code><?php echo esc_html((string) ini_get('upload_max_filesize')); ?></code> &bull;
                    <strong>Post Max:</strong> <code><?php echo esc_html((string) ini_get('post_max_size')); ?></code>
                </p>
            </div>

            <form method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>" style="max-width:900px;margin-top:20px;">
                <input type="hidden" name="action" value="lgu_bridge_save_settings">
                <?php wp_nonce_field('lgu_bridge_settings_nonce'); ?>

                <table class="form-table" role="presentation">
                    <tr>
                        <th scope="row"><label for="hmac_key_id">HMAC Key ID</label></th>
                        <td><input type="text" id="hmac_key_id" name="hmac_key_id" class="regular-text code" value="<?php echo esc_attr($key_id); ?>" required></td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="hmac_secret">HMAC Shared Secret</label></th>
                        <td>
                            <?php if ($has_constant) : ?>
                                <p class="description">Managed via <code>LGU_BRIDGE_HMAC_SECRET</code> constant in <code>wp-config.php</code>.</p>
                            <?php else : ?>
                                <input type="password" id="hmac_secret" name="hmac_secret" class="regular-text code"
                                    placeholder="<?php echo $has_secret ? '•••••••• (leave blank to keep existing)' : 'Paste 64-char hex secret from CI4'; ?>">
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="cidr_allowlist">Allowed Source IP / CIDR</label></th>
                        <td>
                            <textarea id="cidr_allowlist" name="cidr_allowlist" rows="3" class="large-text code"><?php echo esc_textarea($cidr_list); ?></textarea>
                            <p class="description">Optional. One IP or CIDR per line (leave blank to allow any IP with valid HMAC).</p>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="ci4_webhook_url">CI4 Inbound Webhook URL</label></th>
                        <td>
                            <input type="url" id="ci4_webhook_url" name="ci4_webhook_url" class="large-text code"
                                value="<?php echo esc_attr($webhook_url); ?>" placeholder="https://elgu.paete.gov.ph/api/webhooks/wordpress">
                        </td>
                    </tr>
                    <tr>
                        <th scope="row"><label for="service_author_id">Service Account Author</label></th>
                        <td>
                            <?php
                            wp_dropdown_users([
                                'name'     => 'service_author_id',
                                'id'       => 'service_author_id',
                                'selected' => $author_id,
                            ]);
                            ?>
                        </td>
                    </tr>
                    <tr>
                        <th scope="row">Enabled Custom Post Types</th>
                        <td>
                            <?php foreach (LGU_Bridge_CPT_Registrar::definitions() as $slug => $cfg) : ?>
                                <label style="display:block;margin-bottom:4px;">
                                    <input type="checkbox" name="enabled_cpts[]" value="<?php echo esc_attr($slug); ?>"
                                        <?php checked(! in_array($slug, $disabled_cpts, true)); ?>>
                                    <?php echo esc_html($cfg['label']); ?> (<code><?php echo esc_html($slug); ?></code>)
                                </label>
                            <?php endforeach; ?>
                        </td>
                    </tr>
                </table>

                <?php submit_button('Save Bridge Settings'); ?>
            </form>

            <h2 style="margin-top:30px;">Recent Bridge Activity (Last 25 Events)</h2>
            <table class="widefat striped" style="max-width:900px;">
                <thead>
                    <tr>
                        <th>UTC Time</th>
                        <th>Action</th>
                        <th>HTTP</th>
                        <th>Detail</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($activity_log === []) : ?>
                        <tr><td colspan="4">No bridge activity recorded yet.</td></tr>
                    <?php else : ?>
                        <?php foreach ($activity_log as $entry) : ?>
                            <tr>
                                <td><code><?php echo esc_html((string) ($entry['time_utc'] ?? '')); ?></code></td>
                                <td><?php echo esc_html((string) ($entry['action'] ?? '')); ?></td>
                                <td><?php echo esc_html((string) ($entry['status'] ?? '')); ?></td>
                                <td><?php echo esc_html((string) ($entry['detail'] ?? '')); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php
    }
}
