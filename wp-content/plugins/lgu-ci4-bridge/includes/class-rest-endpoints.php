<?php

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Exposes authenticated REST endpoints under /wp-json/lgu-bridge/v1/.
 */
class LGU_Bridge_REST_Endpoints
{
    private static bool $is_syncing = false;

    public static function init(): void
    {
        add_action('rest_api_init', [self::class, 'register_routes']);
    }

    public static function is_syncing(): bool
    {
        return self::$is_syncing || (defined('LGU_BRIDGE_SYNCING') && LGU_BRIDGE_SYNCING);
    }

    public static function register_routes(): void
    {
        register_rest_route(LGU_BRIDGE_REST_NAMESPACE, '/health', [
            'methods'             => WP_REST_Server::READABLE,
            'callback'            => [self::class, 'handle_health'],
            'permission_callback' => [LGU_Bridge_Auth_Validator::class, 'permission_callback'],
        ]);

        register_rest_route(LGU_BRIDGE_REST_NAMESPACE, '/records/upsert', [
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => [self::class, 'handle_upsert'],
            'permission_callback' => [LGU_Bridge_Auth_Validator::class, 'permission_callback'],
        ]);

        register_rest_route(LGU_BRIDGE_REST_NAMESPACE, '/media/sideload', [
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => [self::class, 'handle_media_sideload'],
            'permission_callback' => [LGU_Bridge_Auth_Validator::class, 'permission_callback'],
        ]);

        register_rest_route(LGU_BRIDGE_REST_NAMESPACE, '/records/archive', [
            'methods'             => WP_REST_Server::CREATABLE,
            'callback'            => [self::class, 'handle_archive'],
            'permission_callback' => [LGU_Bridge_Auth_Validator::class, 'permission_callback'],
        ]);
    }

    public static function handle_health(WP_REST_Request $request): WP_REST_Response
    {
        self::record_activity('GET /health', 200, 'Diagnostics handshake OK');

        return new WP_REST_Response([
            'success'         => true,
            'plugin_version'  => LGU_BRIDGE_VERSION,
            'utc_epoch'       => time(),
            'registered_cpts' => LGU_Bridge_CPT_Registrar::get_active_cpts(),
            'upload_limits'   => [
                'upload_max_filesize' => ini_get('upload_max_filesize'),
                'post_max_size'       => ini_get('post_max_size'),
                'wp_max_upload_size'  => wp_max_upload_size(),
            ],
        ], 200);
    }

    public static function handle_upsert(WP_REST_Request $request): WP_REST_Response
    {
        $params        = $request->get_json_params() ?: [];
        $lgu_module    = sanitize_key((string) ($params['lgu_module'] ?? ''));
        $lgu_record_id = absint($params['lgu_record_id'] ?? 0);
        $post_type     = sanitize_key((string) ($params['wp_post_type'] ?? ''));
        $title         = LGU_Bridge_Field_Sanitizer::sanitize_title((string) ($params['title'] ?? ''));

        if ($lgu_module === '' || $lgu_record_id <= 0 || $post_type === '' || $title === '') {
            return new WP_REST_Response([
                'success'    => false,
                'error_code' => 'VALIDATION_ERROR',
                'message'    => 'lgu_module, lgu_record_id, wp_post_type, and title are required.',
            ], 422);
        }

        if (! post_type_exists($post_type)) {
            return new WP_REST_Response([
                'success'    => false,
                'error_code' => 'UNKNOWN_POST_TYPE',
                'message'    => "Post type '{$post_type}' is not registered.",
            ], 422);
        }

        if (! defined('LGU_BRIDGE_SYNCING')) {
            define('LGU_BRIDGE_SYNCING', true);
        }
        self::$is_syncing = true;

        try {
            $existing_id = absint($params['wp_post_id'] ?? 0);
            if ($existing_id <= 0) {
                $existing_id = self::find_existing_post_id($post_type, $lgu_module, $lgu_record_id);
            }

            $author_id = absint(get_option('lgu_bridge_service_author_id', 1));
            if ($author_id <= 0) {
                $author_id = 1;
            }

            $postarr = [
                'post_type'    => $post_type,
                'post_title'   => $title,
                'post_content' => LGU_Bridge_Field_Sanitizer::sanitize_content((string) ($params['content'] ?? '')),
                'post_excerpt' => sanitize_textarea_field((string) ($params['excerpt'] ?? '')),
                'post_status'  => LGU_Bridge_Field_Sanitizer::sanitize_status((string) ($params['post_status'] ?? 'publish')),
                'post_author'  => $author_id,
            ];

            if (! empty($params['slug'])) {
                $postarr['post_name'] = sanitize_title((string) $params['slug']);
            }

            if ($existing_id > 0 && get_post($existing_id) instanceof WP_Post) {
                $postarr['ID'] = $existing_id;
                $result_id     = wp_update_post($postarr, true);
            } else {
                $result_id = wp_insert_post($postarr, true);
            }

            if (is_wp_error($result_id)) {
                self::record_activity("POST /records/upsert ({$lgu_module}#{$lgu_record_id})", 500, $result_id->get_error_message());
                return new WP_REST_Response([
                    'success'    => false,
                    'error_code' => 'WP_POST_ERROR',
                    'message'    => $result_id->get_error_message(),
                ], 500);
            }

            $wp_post_id = (int) $result_id;
            $allow_auto = ! isset($params['allow_auto_terms']) || (bool) $params['allow_auto_terms'];
            if (! empty($params['taxonomies']) && is_array($params['taxonomies'])) {
                LGU_Bridge_Field_Sanitizer::apply_taxonomies($wp_post_id, $params['taxonomies'], $allow_auto);
            }

            $meta = is_array($params['meta'] ?? null) ? $params['meta'] : [];
            $meta['_lgu_module']    = $lgu_module;
            $meta['_lgu_record_id'] = (string) $lgu_record_id;
            LGU_Bridge_Field_Sanitizer::apply_meta($wp_post_id, $meta);

            // Attach primary media as parent if provided
            $primary_media_id = absint($params['primary_media_id'] ?? 0);
            if ($primary_media_id > 0) {
                wp_update_post(['ID' => $primary_media_id, 'post_parent' => $wp_post_id]);
                update_post_meta($wp_post_id, '_lgu_primary_media_id', (string) $primary_media_id);
            }

            $post_obj = get_post($wp_post_id);
            self::record_activity("POST /records/upsert ({$lgu_module}#{$lgu_record_id})", 200, "Upserted WP Post #{$wp_post_id}");

            return new WP_REST_Response([
                'success'     => true,
                'wp_post_id'  => $wp_post_id,
                'post_status' => $post_obj ? $post_obj->post_status : $postarr['post_status'],
                'permalink'   => get_permalink($wp_post_id),
            ], 200);
        } finally {
            self::$is_syncing = false;
        }
    }

    public static function handle_media_sideload(WP_REST_Request $request): WP_REST_Response
    {
        $params           = $request->get_json_params() ?: [];
        $file_name        = sanitize_file_name((string) ($params['file_name'] ?? 'document.pdf'));
        $expected_sha256  = strtolower(trim((string) ($params['sha256'] ?? '')));
        $content_base64   = (string) ($params['content_base64'] ?? '');
        $replace_media_id = absint($params['replace_media_id'] ?? 0);
        $title            = sanitize_text_field((string) ($params['title'] ?? $file_name));

        if ($content_base64 === '' || $expected_sha256 === '') {
            return new WP_REST_Response([
                'success'    => false,
                'error_code' => 'VALIDATION_ERROR',
                'message'    => 'content_base64 and sha256 are required.',
            ], 422);
        }

        $binary = base64_decode($content_base64, true);
        if ($binary === false || $binary === '') {
            return new WP_REST_Response([
                'success'    => false,
                'error_code' => 'INVALID_BASE64',
                'message'    => 'Unable to decode base64 file content.',
            ], 422);
        }

        $actual_sha256 = hash('sha256', $binary);
        if (! hash_equals($expected_sha256, $actual_sha256)) {
            return new WP_REST_Response([
                'success'    => false,
                'error_code' => 'SHA256_MISMATCH',
                'message'    => 'Uploaded binary SHA-256 does not match declared digest.',
            ], 422);
        }

        $upload_dir = wp_upload_dir();
        $tmp_dir    = trailingslashit($upload_dir['basedir']) . 'lgu-bridge-tmp/';
        $lgu_dir    = trailingslashit($upload_dir['basedir']) . 'lgu/';
        wp_mkdir_p($tmp_dir);
        wp_mkdir_p($lgu_dir);

        $tmp_file = $tmp_dir . uniqid('lgu_', true) . '_' . $file_name;
        if (file_put_contents($tmp_file, $binary) === false) {
            return new WP_REST_Response([
                'success'    => false,
                'error_code' => 'DISK_WRITE_ERROR',
                'message'    => 'Failed writing temporary file.',
            ], 500);
        }

        // Magic-byte MIME validation using finfo_file
        $finfo         = new finfo(FILEINFO_MIME_TYPE);
        $detected_mime = (string) $finfo->file($tmp_file);
        $allowed_mimes = ['application/pdf', 'image/jpeg', 'image/png', 'image/webp'];

        if (! in_array($detected_mime, $allowed_mimes, true)) {
            @unlink($tmp_file);
            return new WP_REST_Response([
                'success'    => false,
                'error_code' => 'DISALLOWED_MIME',
                'message'    => "Magic-byte MIME '{$detected_mime}' is not permitted.",
            ], 422);
        }

        // In-place atomic replacement if replace_media_id exists
        if ($replace_media_id > 0 && get_post_type($replace_media_id) === 'attachment') {
            $existing_file = get_attached_file($replace_media_id);
            if (is_string($existing_file) && $existing_file !== '') {
                $backup_file = $existing_file . '.bak';
                if (file_exists($existing_file)) {
                    @copy($existing_file, $backup_file);
                }

                if (@rename($tmp_file, $existing_file)) {
                    require_once ABSPATH . 'wp-admin/includes/image.php';
                    $meta = wp_generate_attachment_metadata($replace_media_id, $existing_file);
                    if (is_array($meta)) {
                        wp_update_attachment_metadata($replace_media_id, $meta);
                    }
                    update_post_meta($replace_media_id, '_lgu_file_sha256', $actual_sha256);
                    self::record_activity("POST /media/sideload (replace #{$replace_media_id})", 200, "Replaced {$file_name}");

                    return new WP_REST_Response([
                        'success'       => true,
                        'attachment_id' => $replace_media_id,
                        'url'           => wp_get_attachment_url($replace_media_id),
                        'replaced'      => true,
                    ], 200);
                }
            }
        }

        // New attachment inside uploads/lgu/
        $unique_name = wp_unique_filename($lgu_dir, $file_name);
        $target_path = $lgu_dir . $unique_name;
        if (! @rename($tmp_file, $target_path)) {
            @unlink($tmp_file);
            return new WP_REST_Response([
                'success'    => false,
                'error_code' => 'MOVE_ERROR',
                'message'    => 'Failed moving uploaded file to lgu/ directory.',
            ], 500);
        }

        $attachment = [
            'guid'           => trailingslashit($upload_dir['baseurl']) . 'lgu/' . $unique_name,
            'post_mime_type' => $detected_mime,
            'post_title'     => $title,
            'post_content'   => '',
            'post_status'    => 'inherit',
        ];

        $attach_id = wp_insert_attachment($attachment, $target_path);
        if (is_wp_error($attach_id) || ! $attach_id) {
            @unlink($target_path);
            return new WP_REST_Response([
                'success'    => false,
                'error_code' => 'ATTACHMENT_ERROR',
                'message'    => 'Failed creating WordPress attachment post.',
            ], 500);
        }

        require_once ABSPATH . 'wp-admin/includes/image.php';
        $attach_data = wp_generate_attachment_metadata((int) $attach_id, $target_path);
        if (is_array($attach_data)) {
            wp_update_attachment_metadata((int) $attach_id, $attach_data);
        }

        update_post_meta((int) $attach_id, '_lgu_managed_media', '1');
        update_post_meta((int) $attach_id, '_lgu_file_sha256', $actual_sha256);

        self::record_activity("POST /media/sideload ({$file_name})", 200, "Created Attachment #{$attach_id}");

        return new WP_REST_Response([
            'success'       => true,
            'attachment_id' => (int) $attach_id,
            'url'           => wp_get_attachment_url((int) $attach_id),
            'replaced'      => false,
        ], 200);
    }

    public static function handle_archive(WP_REST_Request $request): WP_REST_Response
    {
        $params     = $request->get_json_params() ?: [];
        $wp_post_id = absint($params['wp_post_id'] ?? 0);

        if ($wp_post_id <= 0 || ! (get_post($wp_post_id) instanceof WP_Post)) {
            return new WP_REST_Response([
                'success'    => false,
                'error_code' => 'NOT_FOUND',
                'message'    => 'Target WordPress post not found.',
            ], 404);
        }

        if (! defined('LGU_BRIDGE_SYNCING')) {
            define('LGU_BRIDGE_SYNCING', true);
        }
        self::$is_syncing = true;

        try {
            wp_trash_post($wp_post_id);
            self::record_activity("POST /records/archive (#{$wp_post_id})", 200, 'Moved post to trash');

            return new WP_REST_Response([
                'success'    => true,
                'wp_post_id' => $wp_post_id,
                'status'     => 'trash',
            ], 200);
        } finally {
            self::$is_syncing = false;
        }
    }

    private static function find_existing_post_id(string $post_type, string $lgu_module, int $lgu_record_id): int
    {
        $posts = get_posts([
            'post_type'      => $post_type,
            'post_status'    => ['publish', 'draft', 'pending', 'private', 'trash'],
            'posts_per_page' => 1,
            'fields'         => 'ids',
            'meta_query'     => [
                'relation' => 'AND',
                ['key' => '_lgu_module', 'value' => $lgu_module],
                ['key' => '_lgu_record_id', 'value' => (string) $lgu_record_id],
            ],
        ]);

        return ! empty($posts[0]) ? (int) $posts[0] : 0;
    }

    public static function record_activity(string $action, int $status, string $detail): void
    {
        $log = (array) get_option('lgu_bridge_activity_log', []);
        array_unshift($log, [
            'time_utc' => gmdate('Y-m-d H:i:s'),
            'action'   => $action,
            'status'   => $status,
            'detail'   => $detail,
        ]);

        $log = array_slice($log, 0, 25);
        update_option('lgu_bridge_activity_log', $log, false);
    }
}
