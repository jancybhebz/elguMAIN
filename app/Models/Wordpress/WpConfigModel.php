<?php

namespace App\Models\Wordpress;

use App\Database\Seeds\WordpressIntegrationSeeder;
use CodeIgniter\Model;
use Config\Services;
use Config\WordpressIntegration;

class WpConfigModel extends Model
{
    protected $table            = 'wp_integration_settings';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'setting_group',
        'setting_key',
        'setting_value',
        'value_type',
        'is_encrypted',
        'updated_by',
    ];

    /**
     * Keys that must always be encrypted at rest.
     *
     * @var list<string>
     */
    public const ENCRYPTED_KEYS = [
        'hmac_secret',
        'wp_app_password',
    ];

    /**
     * Hydrates and caches all settings for 5 minutes (300s).
     *
     * @return array<string, mixed>
     */
    public function getAll(): array
    {
        $cfg   = config(WordpressIntegration::class);
        $cache = Services::cache();

        $cached = $cache->get($cfg->settingsCacheKey);
        if (is_array($cached)) {
            return $cached;
        }

        $result = [];
        try {
            $rows = $this->findAll();
        } catch (\Throwable $e) {
            log_message('error', '[WP_INTEGRATION] Failed loading wp_integration_settings: ' . $e->getMessage());
            return $result;
        }

        foreach ($rows as $row) {
            $key = (string) ($row['setting_key'] ?? '');
            if ($key === '') {
                continue;
            }

            $raw         = $row['setting_value'];
            $valueType   = (string) ($row['value_type'] ?? 'string');
            $isEncrypted = ((int) ($row['is_encrypted'] ?? 0) === 1)
                || $valueType === 'encrypted'
                || in_array($key, self::ENCRYPTED_KEYS, true);

            if ($isEncrypted && is_string($raw) && $raw !== '') {
                $raw = $this->decryptValue($raw);
            }

            $result[$key] = $this->castValue($raw, $valueType);
        }

        $cache->save($cfg->settingsCacheKey, $result, $cfg->settingsCacheTtl);

        return $result;
    }

    /**
     * Returns a single setting value with fallback default.
     *
     * @param mixed $default
     * @return mixed
     */
    public function get(string $key, $default = null)
    {
        $all = $this->getAll();
        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    /**
     * Returns all settings belonging to a specific setting_group.
     *
     * @return array<string, mixed>
     */
    public function getGroup(string $group): array
    {
        $all = $this->getAll();
        try {
            $rows = $this->select('setting_key')->where('setting_group', $group)->findAll();
        } catch (\Throwable $e) {
            return [];
        }

        $grouped = [];
        foreach ($rows as $row) {
            $key = (string) ($row['setting_key'] ?? '');
            if ($key !== '' && array_key_exists($key, $all)) {
                $grouped[$key] = $all[$key];
            }
        }

        return $grouped;
    }

    /**
     * Returns the configuration array for a canonical LGU module.
     *
     * @return array<string, mixed>
     */
    public function getModuleConfig(string $module): array
    {
        $key      = 'module_' . $module;
        $presets  = WordpressIntegrationSeeder::defaultModulePresets();
        $fallback = $presets[$key] ?? [];
        $stored   = $this->get($key);

        if (! is_array($stored)) {
            return $fallback;
        }

        return array_replace_recursive($fallback, $stored);
    }

    /**
     * Upserts a setting, transparently encrypting sensitive values, and invalidates cache.
     *
     * @param mixed $value
     */
    public function setSetting(
        string $group,
        string $key,
        $value,
        ?string $valueType = null,
        ?int $updatedBy = null
    ): bool {
        $existing = $this->where('setting_group', $group)
            ->where('setting_key', $key)
            ->first();

        $isEncrypted = in_array($key, self::ENCRYPTED_KEYS, true) || $valueType === 'encrypted';
        $resolvedType = $valueType ?? ($existing['value_type'] ?? ($isEncrypted ? 'encrypted' : $this->inferType($value)));

        if ($resolvedType === 'encrypted') {
            $isEncrypted = true;
        }

        $storedValue = $this->serializeValue($value, $resolvedType);
        if ($isEncrypted && $storedValue !== null && $storedValue !== '') {
            $storedValue = $this->encryptValue((string) $storedValue);
        }

        $payload = [
            'setting_group' => $group,
            'setting_key'   => $key,
            'setting_value' => $storedValue,
            'value_type'    => $resolvedType,
            'is_encrypted'  => $isEncrypted ? 1 : 0,
            'updated_by'    => $updatedBy,
        ];

        $ok = $existing !== null
            ? $this->update((int) $existing['id'], $payload)
            : ($this->insert($payload) !== false);

        if ($ok) {
            $this->invalidateCache();
        }

        return $ok;
    }

    /**
     * Resets an individual module preset back to its canonical seed defaults.
     */
    public function resetModuleToDefault(string $module, ?int $updatedBy = null): bool
    {
        $presets = WordpressIntegrationSeeder::defaultModulePresets();
        $key     = 'module_' . $module;
        if (! isset($presets[$key])) {
            return false;
        }

        return $this->setSetting('modules', $key, $presets[$key], 'json', $updatedBy);
    }

    /**
     * Invalidates the cached settings payload.
     */
    public function invalidateCache(): void
    {
        $cfg = config(WordpressIntegration::class);
        Services::cache()->delete($cfg->settingsCacheKey);
    }

    public function isGlobalSyncEnabled(): bool
    {
        return (bool) $this->get('global_sync_enabled', false);
    }

    public function isCircuitBreakerTripped(): bool
    {
        return (bool) $this->get('circuit_breaker_tripped', false);
    }

    private function encryptValue(string $plain): string
    {
        try {
            return base64_encode(Services::encrypter()->encrypt($plain));
        } catch (\Throwable $e) {
            log_message('critical', '[WP_INTEGRATION] Encryption failed: ' . $e->getMessage());
            throw $e;
        }
    }

    private function decryptValue(string $encoded): string
    {
        try {
            $decoded = base64_decode($encoded, true);
            if ($decoded === false) {
                return '';
            }
            return (string) Services::encrypter()->decrypt($decoded);
        } catch (\Throwable $e) {
            log_message('error', '[WP_INTEGRATION] Decryption failed: ' . $e->getMessage());
            return '';
        }
    }

    /**
     * @param mixed $raw
     * @return mixed
     */
    private function castValue($raw, string $type)
    {
        if ($raw === null) {
            return null;
        }

        return match ($type) {
            'boolean' => filter_var($raw, FILTER_VALIDATE_BOOLEAN),
            'integer' => (int) $raw,
            'json'    => is_string($raw) ? (json_decode($raw, true) ?? []) : (is_array($raw) ? $raw : []),
            default   => (string) $raw,
        };
    }

    /**
     * @param mixed $value
     */
    private function inferType($value): string
    {
        if (is_bool($value)) {
            return 'boolean';
        }
        if (is_int($value)) {
            return 'integer';
        }
        if (is_array($value)) {
            return 'json';
        }
        return 'string';
    }

    /**
     * @param mixed $value
     */
    private function serializeValue($value, string $type): ?string
    {
        if ($value === null) {
            return null;
        }

        return match ($type) {
            'boolean' => filter_var($value, FILTER_VALIDATE_BOOLEAN) ? '1' : '0',
            'integer' => (string) (int) $value,
            'json'    => is_string($value) ? $value : (string) json_encode($value, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE),
            default   => (string) $value,
        };
    }
}
