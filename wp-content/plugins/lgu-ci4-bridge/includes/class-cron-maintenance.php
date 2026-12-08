<?php

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Handles hourly statutory maintenance (bid notice expiration, advisory unpinning,
 * expired nonce transient sweeps) and daily media cleanup.
 */
class LGU_Bridge_Cron_Maintenance
{
    public static function init(): void
    {
        add_action('lgu_bridge_hourly_maintenance', [self::class, 'run_hourly_maintenance']);
        add_action('lgu_bridge_daily_media_cleanup', [self::class, 'run_daily_media_cleanup']);
    }

    public static function run_hourly_maintenance(): void
    {
        global $wpdb;
        $now_mysql = current_time('mysql');

        // 1. Auto-close expired lgu_bid_notice posts
        if (post_type_exists('lgu_bid_notice')) {
            $expired_bids = get_posts([
                'post_type'      => 'lgu_bid_notice',
                'post_status'    => 'publish',
                'posts_per_page' => 50,
                'fields'         => 'ids',
                'meta_query'     => [
                    [
                        'key'     => '_lgu_bid_closing_at',
                        'value'   => $now_mysql,
                        'compare' => '<',
                        'type'    => 'DATETIME',
                    ],
                ],
            ]);

            foreach ($expired_bids as $post_id) {
                if (taxonomy_exists('bid_status')) {
                    wp_set_object_terms((int) $post_id, ['closed'], 'bid_status', false);
                }
                update_post_meta((int) $post_id, '_lgu_bid_closed_auto', '1');
            }
        }

        // 2. Unpin expired lgu_advisory banners
        if (post_type_exists('lgu_advisory')) {
            $expired_advisories = get_posts([
                'post_type'      => 'lgu_advisory',
                'post_status'    => 'publish',
                'posts_per_page' => 50,
                'fields'         => 'ids',
                'meta_query'     => [
                    'relation' => 'AND',
                    ['key' => '_lgu_is_pinned', 'value' => '1'],
                    [
                        'key'     => '_lgu_expires_at',
                        'value'   => $now_mysql,
                        'compare' => '<',
                        'type'    => 'DATETIME',
                    ],
                ],
            ]);

            foreach ($expired_advisories as $post_id) {
                update_post_meta((int) $post_id, '_lgu_is_pinned', '0');
            }
        }

        // 3. Sweep expired nonce transients
        $now = time();
        $wpdb->query(
            $wpdb->prepare(
                "DELETE a, b FROM {$wpdb->options} a
                 INNER JOIN {$wpdb->options} b ON b.option_name = REPLACE(a.option_name, '_transient_timeout_', '_transient_')
                 WHERE a.option_name LIKE %s AND CAST(a.option_value AS UNSIGNED) < %d",
                $wpdb->esc_like('_transient_timeout_lgu_bridge_nonce_') . '%',
                $now
            )
        );
    }

    public static function run_daily_media_cleanup(): void
    {
        $upload_dir = wp_upload_dir();
        $tmp_dir    = trailingslashit($upload_dir['basedir']) . 'lgu-bridge-tmp/';
        $lgu_dir    = trailingslashit($upload_dir['basedir']) . 'lgu/';
        $now        = time();

        // 1. Clean abandoned temp uploads > 6 hours old
        if (is_dir($tmp_dir)) {
            foreach (glob($tmp_dir . '*') ?: [] as $file) {
                $base = basename($file);
                if ($base === 'index.php' || $base === '.htaccess' || ! is_file($file)) {
                    continue;
                }
                if (($now - (int) filemtime($file)) > 21600) {
                    @unlink($file);
                }
            }
        }

        // 2. Clean .bak swap files > 24 hours old
        if (is_dir($lgu_dir)) {
            foreach (glob($lgu_dir . '*.bak') ?: [] as $bak) {
                if (is_file($bak) && ($now - (int) filemtime($bak)) > 86400) {
                    @unlink($bak);
                }
            }
        }

        // 3. Remove unreferenced orphan managed attachments > 24h old
        $orphans = get_posts([
            'post_type'      => 'attachment',
            'post_status'    => 'inherit',
            'post_parent'    => 0,
            'posts_per_page' => 50,
            'fields'         => 'ids',
            'date_query'     => [
                ['before' => '24 hours ago'],
            ],
            'meta_query'     => [
                ['key' => '_lgu_managed_media', 'value' => '1'],
            ],
        ]);

        foreach ($orphans as $attach_id) {
            wp_delete_attachment((int) $attach_id, true);
        }
    }
}
