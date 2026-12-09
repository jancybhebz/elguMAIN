<?php

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Emits HMAC-SHA256 signed `post.status_changed` webhooks back to CodeIgniter 4
 * when an LGU post status is changed manually in WordPress.
 */
class LGU_Bridge_Webhook_Emitter
{
    public static function init(): void
    {
        add_action('transition_post_status', [self::class, 'on_transition_post_status'], 10, 3);
    }

    public static function on_transition_post_status(string $new_status, string $old_status, WP_Post $post): void
    {
        if ($new_status === $old_status) {
            return;
        }

        // Prevent infinite webhook loops during CI4 -> WP sync writes
        if (LGU_Bridge_REST_Endpoints::is_syncing()) {
            return;
        }

        if (! in_array($post->post_type, LGU_Bridge_CPT_Registrar::get_active_cpts(), true)) {
            return;
        }

        $lgu_module    = (string) get_post_meta($post->ID, '_lgu_module', true);
        $lgu_record_id = absint(get_post_meta($post->ID, '_lgu_record_id', true));
        if ($lgu_module === '' || $lgu_record_id <= 0) {
            return;
        }

        $webhook_url = trim((string) get_option('lgu_bridge_ci4_webhook_url', ''));
        $key_id      = trim((string) get_option('lgu_bridge_hmac_key_id', ''));
        $secret      = LGU_Bridge_Auth_Validator::get_hmac_secret();

        if ($webhook_url === '' || $key_id === '' || $secret === '') {
            return;
        }

        $payload = [
            'event'         => 'post.status_changed',
            'lgu_module'    => $lgu_module,
            'lgu_record_id' => $lgu_record_id,
            'wp_post_id'    => (int) $post->ID,
            'old_status'    => $old_status,
            'post_status'   => $new_status,
            'permalink'     => get_permalink($post->ID),
            'occurred_at'   => gmdate('c'),
        ];

        $raw_body       = (string) wp_json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        $parsed         = wp_parse_url($webhook_url);
        $uri_path       = $parsed['path'] ?? '/api/webhooks/wordpress';
        $uri_with_query = isset($parsed['query']) && $parsed['query'] !== '' ? ($uri_path . '?' . $parsed['query']) : $uri_path;
        $timestamp      = (string) time();
        $nonce          = wp_generate_uuid4();
        $content_sha256 = hash('sha256', $raw_body);

        $canonical = implode("\n", [
            'POST',
            $uri_with_query,
            $key_id,
            $timestamp,
            $nonce,
            $content_sha256,
        ]);
        $signature = 'sha256=' . hash_hmac('sha256', $canonical, $secret);

        $response = wp_remote_post($webhook_url, [
            'timeout' => 8,
            'headers' => [
                'Content-Type'         => 'application/json',
                'Accept'               => 'application/json',
                'X-LGU-Key-Id'         => $key_id,
                'X-LGU-Timestamp'      => $timestamp,
                'X-LGU-Nonce'          => $nonce,
                'X-LGU-Content-SHA256' => $content_sha256,
                'X-LGU-Signature'      => $signature,
            ],
            'body' => $raw_body,
        ]);

        $code = is_wp_error($response) ? 0 : (int) wp_remote_retrieve_response_code($response);
        $msg  = is_wp_error($response) ? $response->get_error_message() : "Sent {$old_status} -> {$new_status} for #{$post->ID}";
        LGU_Bridge_REST_Endpoints::record_activity('WEBHOOK post.status_changed', $code, $msg);
    }
}
