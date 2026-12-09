<?php

namespace App\Validation;

use App\Config\TtsConfig;

class TtsRules
{
    /**
     * Strict SSRF loopback validation on tts_kokoro_endpoint:
     * allows only 127.0.0.1, localhost, ::1, or explicitly allowlisted local bridge IPs.
     */
    public function valid_kokoro_endpoint(string $value, ?string &$error = null): bool
    {
        $value = trim($value);
        if ($value === '') {
            $error = 'Kokoro endpoint URL is required.';
            return false;
        }

        $parts = parse_url($value);
        if (! is_array($parts)) {
            $error = 'Invalid Kokoro endpoint URL format.';
            return false;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        if (! in_array($scheme, ['http', 'https'], true)) {
            $error = 'Kokoro endpoint must use http or https.';
            return false;
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            $error = 'Kokoro endpoint must not contain embedded credentials.';
            return false;
        }

        $host = strtolower(trim((string) ($parts['host'] ?? ''), '[]'));
        if ($host === '') {
            $error = 'Kokoro endpoint must include a valid host.';
            return false;
        }

        $config       = new TtsConfig();
        $allowedHosts = array_merge(['127.0.0.1', 'localhost', '::1','192.168.10.236'], $config->getAllowedBridgeHosts());

        if (! in_array($host, $allowedHosts, true)) {
            $error = 'SSRF guard: Kokoro endpoint host must be loopback (127.0.0.1, localhost, ::1) or an allowlisted local bridge IP.';
            return false;
        }

        if (isset($parts['port']) && ((int) $parts['port'] < 1 || (int) $parts['port'] > 65535)) {
            $error = 'Kokoro endpoint port must be between 1 and 65535.';
            return false;
        }

        return true;
    }

    /**
     * Shell-injection prevention and is_file() / is_executable() verification on binary paths.
     */
    public function valid_tts_binary_path(string $value, ?string &$error = null): bool
    {
        $path = trim($value);
        if (! $this->isSafePathString($path, $error)) {
            return false;
        }

        if (! is_file($path)) {
            $error = 'Binary path does not point to an existing file.';
            return false;
        }

        // On Windows, .exe files are executable even if is_executable() occasionally returns false for some extensions
        $isWinExe = DIRECTORY_SEPARATOR === '\\' && str_ends_with(strtolower($path), '.exe');
        if (! $isWinExe && ! is_executable($path)) {
            $error = 'Binary file exists but is not executable.';
            return false;
        }

        return true;
    }

    /**
     * Shell-injection prevention and directory existence verification.
     */
    public function valid_tts_dir_path(string $value, ?string &$error = null): bool
    {
        $path = trim($value);
        if (! $this->isSafePathString($path, $error)) {
            return false;
        }

        if (! is_dir($path)) {
            $error = 'Directory path does not exist.';
            return false;
        }

        return true;
    }

    /**
     * Validates a PCRE regex pattern, rejecting catastrophic backtracking constructs
     * and enforcing a 50ms wall-clock & backtrack limit.
     */
    public function valid_safe_regex(string $value, ?string &$error = null): bool
    {
        if ($value === '' || strlen($value) > 191) {
            $error = 'Regex pattern must be between 1 and 191 characters.';
            return false;
        }

        if (str_contains($value, "\0")) {
            $error = 'Regex pattern contains invalid null byte.';
            return false;
        }

        // Reject common catastrophic backtracking nested quantifier patterns: (a+)+, (.*)*, ([a-z]+)*, etc.
        if (preg_match('/\((?:[^()\\\\]|\\\\.)*[+*](?:[^()\\\\]|\\\\.)*\)[+*{]/', $value) === 1) {
            $error = 'Regex rejected: nested quantifiers may cause catastrophic backtracking (ReDoS).';
            return false;
        }

        $delimited = '~' . str_replace('~', '\~', $value) . '~u';

        $prevLimit = ini_get('pcre.backtrack_limit');
        ini_set('pcre.backtrack_limit', '10000');

        $errMsg = null;
        set_error_handler(static function (int $severity, string $message) use (&$errMsg): bool {
            $errMsg = $message;
            return true;
        });

        $start  = hrtime(true);
        $result = preg_match($delimited, 'Barangay Quinale, Paete, Laguna Php 1,500.00 RA 7160 aaaaaaaaaaaaaaaaaaaaaaaaa!');
        $elapsedMs = (hrtime(true) - $start) / 1_000_000;

        restore_error_handler();
        if ($prevLimit !== false) {
            ini_set('pcre.backtrack_limit', (string) $prevLimit);
        }

        if ($result === false || $errMsg !== null) {
            $error = 'Invalid PCRE regex pattern' . ($errMsg ? ': ' . $errMsg : '.');
            return false;
        }

        if (preg_last_error() === PREG_BACKTRACK_LIMIT_ERROR || $elapsedMs > 50.0) {
            $error = 'Regex exceeded 50ms / backtrack safety limit.';
            return false;
        }

        return true;
    }

    public function valid_speech_rate(string $value, ?string &$error = null): bool
    {
        return $this->validFloatRange($value, 0.75, 1.50, 'Speech rate must be between 0.75 and 1.50.', $error);
    }

    public function valid_pitch_shift(string $value, ?string &$error = null): bool
    {
        return $this->validFloatRange($value, -4.0, 4.0, 'Pitch shift must be between -4.0 and 4.0 semitones.', $error);
    }

    public function valid_pause_multiplier(string $value, ?string &$error = null): bool
    {
        return $this->validFloatRange($value, 0.5, 2.0, 'Pause multiplier must be between 0.5 and 2.0.', $error);
    }

    public function valid_tail_padding(string $value, ?string &$error = null): bool
    {
        if (! is_numeric($value)) {
            $error = 'Tail padding must be an integer between 0 and 1000 ms.';
            return false;
        }
        $intVal = (int) $value;
        if ((string) $intVal !== trim($value) && ! ctype_digit(trim($value))) {
            $error = 'Tail padding must be an integer between 0 and 1000 ms.';
            return false;
        }
        if ($intVal < 0 || $intVal > 1000) {
            $error = 'Tail padding must be between 0 and 1000 ms.';
            return false;
        }
        return true;
    }

    public function valid_sync_lt_max(int $syncThresholdChars, int $maxRequestChars, ?string &$error = null): bool
    {
        if ($syncThresholdChars <= 0 || $maxRequestChars <= 0 || $syncThresholdChars >= $maxRequestChars) {
            $error = 'Sync threshold characters must be greater than 0 and strictly less than max request characters.';
            return false;
        }
        return true;
    }

    private function validFloatRange(string $value, float $min, float $max, string $message, ?string &$error): bool
    {
        if (! is_numeric($value)) {
            $error = $message;
            return false;
        }
        $f = (float) $value;
        if ($f < $min || $f > $max) {
            $error = $message;
            return false;
        }
        return true;
    }

    private function isSafePathString(string $path, ?string &$error): bool
    {
        if ($path === '') {
            $error = 'Path cannot be empty.';
            return false;
        }

        if (preg_match('/[;&|`$><\r\n\0]/', $path) === 1) {
            $error = 'Path contains disallowed shell metacharacters.';
            return false;
        }

        if (str_contains($path, '..')) {
            $error = 'Path must not contain parent-directory traversal (..).';
            return false;
        }

        return true;
    }
}
