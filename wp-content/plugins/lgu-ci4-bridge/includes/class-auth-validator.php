<?php

if (! defined('ABSPATH')) {
    exit;
}

/**
 * Validates HMAC-SHA256 signatures, UTC timestamp drift (±300s),
 * 600-second nonce replay transients, and optional IP/CIDR allowlists.
 */
class LGU_Bridge_Auth_Validator
{
    public const CLOCK_SKEW_SECONDS = 300;
    public const NONCE_TTL_SECONDS  = 600;

    /**
     * REST permission_callback enforcing stateless HMAC authentication.
     *
     * @return bool|WP_Error
     */
    public static function permission_callback(WP_REST_Request $request)
    {
        if (! self::is_ip_allowed(self::get_client_ip())) {
            return new WP_Error(
                'lgu_ip_forbidden',
                'Client IP is not in the configured CIDR allowlist.',
                ['status' => 403]
            );
        }

        $expected_key_id = (string) get_option('lgu_bridge_hmac_key_id', '');
        $secret          = self::get_hmac_secret();

        if ($expected_key_id === '' || $secret === '') {
            return new WP_Error(
                'lgu_not_configured',
                'LGU CI4 Bridge HMAC credentials are not configured.',
                ['status' => 401]
            );
        }

        $key_id         = trim((string) $request->get_header('x-lgu-key-id'));
        $timestamp_raw  = trim((string) $request->get_header('x-lgu-timestamp'));
        $nonce          = trim((string) $request->get_header('x-lgu-nonce'));
        $content_sha256 = strtolower(trim((string) $request->get_header('x-lgu-content-sha256')));
        $signature      = trim((string) $request->get_header('x-lgu-signature'));

        if ($key_id === '' || $timestamp_raw === '' || $nonce === '' || $content_sha256 === '' || $signature === '') {
            return new WP_Error('lgu_missing_headers', 'Missing required HMAC authentication headers.', ['status' => 401]);
        }

        if (! hash_equals($expected_key_id, $key_id)) {
            return new WP_Error('lgu_invalid_key_id', 'Unknown HMAC Key ID.', ['status' => 401]);
        }

        if (! ctype_digit($timestamp_raw)) {
            return new WP_Error('lgu_invalid_timestamp', 'Timestamp must be UTC Unix epoch seconds.', ['status' => 401]);
        }

        $timestamp = (int) $timestamp_raw;
        if (abs(time() - $timestamp) > self::CLOCK_SKEW_SECONDS) {
            return new WP_Error('lgu_timestamp_expired', 'Request timestamp outside ±300s tolerance window.', ['status' => 401]);
        }

        $nonce_key = 'lgu_bridge_nonce_' . sha1($key_id . '|' . $nonce);
        if (get_transient($nonce_key) !== false) {
            return new WP_Error('lgu_nonce_replay', 'Duplicate request nonce detected.', ['status' => 409]);
        }

        $raw_body      = (string) $request->get_body();
        $computed_hash = hash('sha256', $raw_body);
        if (! hash_equals($computed_hash, $content_sha256)) {
            return new WP_Error('lgu_content_hash_mismatch', 'Payload SHA-256 digest mismatch.', ['status' => 401]);
        }

        $method         = strtoupper($request->get_method());
        $request_uri    = isset($_SERVER['REQUEST_URI']) ? (string) wp_unslash($_SERVER['REQUEST_URI']) : ('/wp-json' . $request->get_route());
        $parsed_path    = (string) (wp_parse_url($request_uri, PHP_URL_PATH) ?: ('/wp-json' . $request->get_route()));
        $parsed_query   = (string) (wp_parse_url($request_uri, PHP_URL_QUERY) ?: '');
        $uri_with_query = $parsed_query !== '' ? ($parsed_path . '?' . $parsed_query) : $parsed_path;

        $canonical = implode("\n", [
            $method,
            $uri_with_query,
            $key_id,
            (string) $timestamp,
            $nonce,
            $computed_hash,
        ]);

        $expected_sig = 'sha256=' . hash_hmac('sha256', $canonical, $secret);
        if (! hash_equals($expected_sig, strtolower($signature))) {
            return new WP_Error('lgu_invalid_signature', 'HMAC-SHA256 signature verification failed.', ['status' => 401]);
        }

        set_transient($nonce_key, time(), self::NONCE_TTL_SECONDS);

        return true;
    }

    /**
     * Reads HMAC secret from LGU_BRIDGE_HMAC_SECRET constant or encrypted wp_options.
     */
    public static function get_hmac_secret(): string
    {
        if (defined('LGU_BRIDGE_HMAC_SECRET') && is_string(LGU_BRIDGE_HMAC_SECRET) && LGU_BRIDGE_HMAC_SECRET !== '') {
            return LGU_BRIDGE_HMAC_SECRET;
        }

        $stored = (string) get_option('lgu_bridge_hmac_secret_enc', '');
        if ($stored === '') {
            return '';
        }

        return self::decrypt_option($stored);
    }

    public static function save_hmac_secret(string $plain): void
    {
        if ($plain === '') {
            delete_option('lgu_bridge_hmac_secret_enc');
            return;
        }

        update_option('lgu_bridge_hmac_secret_enc', self::encrypt_option($plain), false);
    }

    private static function encrypt_option(string $plain): string
    {
        if (! function_exists('openssl_encrypt')) {
            return base64_encode($plain);
        }

        $key = hash('sha256', wp_salt('auth'), true);
        $iv  = random_bytes(16);
        $enc = openssl_encrypt($plain, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);
        if ($enc === false) {
            return '';
        }

        return 'v1:' . base64_encode($iv . $enc);
    }

    private static function decrypt_option(string $stored): string
    {
        if (! str_starts_with($stored, 'v1:') || ! function_exists('openssl_decrypt')) {
            $decoded = base64_decode($stored, true);
            return $decoded !== false ? $decoded : '';
        }

        $raw = base64_decode(substr($stored, 3), true);
        if ($raw === false || strlen($raw) <= 16) {
            return '';
        }

        $iv  = substr($raw, 0, 16);
        $enc = substr($raw, 16);
        $key = hash('sha256', wp_salt('auth'), true);
        $dec = openssl_decrypt($enc, 'aes-256-cbc', $key, OPENSSL_RAW_DATA, $iv);

        return $dec !== false ? $dec : '';
    }

    private static function get_client_ip(): string
    {
        return isset($_SERVER['REMOTE_ADDR']) ? sanitize_text_field((string) wp_unslash($_SERVER['REMOTE_ADDR'])) : '';
    }

    private static function is_ip_allowed(string $ip): bool
    {
        $raw = trim((string) get_option('lgu_bridge_cidr_allowlist', ''));
        if ($raw === '') {
            return true;
        }

        $entries = array_filter(array_map('trim', preg_split('/[\r\n,]+/', $raw) ?: []));
        if ($entries === []) {
            return true;
        }

        foreach ($entries as $cidr) {
            if ($cidr === '*' || $cidr === $ip || self::ip_in_cidr($ip, $cidr)) {
                return true;
            }
        }

        return false;
    }

    private static function ip_in_cidr(string $ip, string $cidr): bool
    {
        if (! str_contains($cidr, '/')) {
            return $ip === $cidr;
        }

        [$subnet, $bits] = explode('/', $cidr, 2);
        $ip_long     = ip2long($ip);
        $subnet_long = ip2long($subnet);
        $bits_int    = (int) $bits;

        if ($ip_long === false || $subnet_long === false || $bits_int < 0 || $bits_int > 32) {
            return false;
        }

        $mask = $bits_int === 0 ? 0 : (-1 << (32 - $bits_int));
        return ($ip_long & $mask) === ($subnet_long & $mask);
    }
}
