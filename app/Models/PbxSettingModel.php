<?php

namespace App\Models;

use CodeIgniter\Model;
use Config\Freepbx as FreepbxConfig;
use Config\Services;

class PbxSettingModel extends Model
{
    protected $table            = 'lgu_pbx_settings';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useTimestamps    = true;
    protected $allowedFields    = [
        'setting_group',
        'setting_key',
        'setting_value',
        'value_type',
        'is_sensitive',
        'updated_by',
    ];

    /**
     * Sensitive setting keys that are always encrypted at rest.
     *
     * @var list<string>
     */
    public const SENSITIVE_KEYS = [
        'client_secret',
        'ami_secret',
        'webhook_secret',
        'tts_api_key',
        'tts_sftp_private_key',
    ];

    /**
     * Returns all settings as a flat associative array [setting_key => typed/decrypted value],
     * cached under `pbx_settings_all`.
     *
     * @return array<string, mixed>
     */
    public function getAllCached(): array
    {
        $cfg = config(FreepbxConfig::class);
        $cache = Services::cache();
        $cached = $cache->get($cfg->settingsCacheKey);

        if (is_array($cached)) {
            return $cached;
        }

        $result = [];
        try {
            $rows = $this->findAll();
        } catch (\Throwable $e) {
            log_message('error', '[PBX] Failed loading lgu_pbx_settings: ' . $e->getMessage());
            return $result;
        }

        foreach ($rows as $row) {
            $key = (string) ($row['setting_key'] ?? '');
            if ($key === '') {
                continue;
            }
            $raw = $row['setting_value'];
            $isSensitive = ((int) ($row['is_sensitive'] ?? 0) === 1)
                || in_array($key, self::SENSITIVE_KEYS, true)
                || (($row['value_type'] ?? '') === 'encrypted');

            if ($isSensitive && is_string($raw) && $raw !== '') {
                $raw = $this->decryptValue($raw);
            }

            $result[$key] = $this->castValue($raw, (string) ($row['value_type'] ?? 'string'));
        }

        $cache->save($cfg->settingsCacheKey, $result, 3600);

        return $result;
    }

    /**
     * Returns a single setting value with fallback default.
     *
     * @param mixed $default
     * @return mixed
     */
    public function getValue(string $key, $default = null)
    {
        $all = $this->getAllCached();
        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    /**
     * Circuit-breaker check: returns true only when master_enabled is truthy.
     */
    public function isMasterEnabled(): bool
    {
        return (bool) $this->getValue('master_enabled', false);
    }

    /**
     * Saves or updates a setting in the given group, encrypting sensitive keys,
     * and invalidates the settings cache.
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

        $isSensitive = in_array($key, self::SENSITIVE_KEYS, true)
            || ($existing !== null && (int) ($existing['is_sensitive'] ?? 0) === 1);

        $resolvedType = $valueType ?? ($existing['value_type'] ?? ($isSensitive ? 'encrypted' : 'string'));

        $storedValue = $this->serializeValue($value, $resolvedType);
        if ($isSensitive && $storedValue !== null && $storedValue !== '') {
            $storedValue = $this->encryptValue($storedValue);
            $resolvedType = 'encrypted';
        }

        $data = [
            'setting_group' => $group,
            'setting_key'   => $key,
            'setting_value' => $storedValue,
            'value_type'    => $resolvedType,
            'is_sensitive'  => $isSensitive ? 1 : 0,
            'updated_by'    => $updatedBy,
        ];

        $ok = $existing !== null
            ? (bool) $this->update($existing['id'], $data)
            : (bool) $this->insert($data);

        $this->invalidateCache();

        return $ok;
    }

    /**
     * Bulk updates settings by key => [group, value, type], skipping empty sensitive
     * values unless explicitly cleared so masked inputs do not overwrite secrets.
     *
     * @param array<string, array{group: string, value: mixed, type?: string, clear?: bool}> $items
     */
    public function saveBatch(array $items, ?int $updatedBy = null): void
    {
        foreach ($items as $key => $meta) {
            $isSensitive = in_array($key, self::SENSITIVE_KEYS, true);
            $val = $meta['value'] ?? null;
            $clear = (bool) ($meta['clear'] ?? false);

            if ($isSensitive && ($val === null || $val === '') && ! $clear) {
                continue;
            }

            $this->setSetting(
                $meta['group'],
                $key,
                $val,
                $meta['type'] ?? null,
                $updatedBy
            );
        }

        $this->invalidateCache();
    }

    public function invalidateCache(): void
    {
        $cfg = config(FreepbxConfig::class);
        $cache = Services::cache();
        $cache->delete($cfg->settingsCacheKey);
        $cache->delete($cfg->oauthTokenCacheKey);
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
            'int'  => (int) $raw,
            'bool' => in_array(strtolower((string) $raw), ['1', 'true', 'yes', 'on'], true),
            'json' => is_string($raw) ? (json_decode($raw, true) ?? []) : $raw,
            default => (string) $raw,
        };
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
            'bool' => $value ? '1' : '0',
            'int'  => (string) (int) $value,
            'json' => is_string($value) ? $value : json_encode($value, JSON_UNESCAPED_UNICODE),
            default => (string) $value,
        };
    }

    private function encryptValue(string $plain): string
    {
        try {
            $encrypter = Services::encrypter();
            return base64_encode($encrypter->encrypt($plain));
        } catch (\Throwable $e) {
            log_message('error', '[PBX] Encryption failed: ' . $e->getMessage());
            return $plain;
        }
    }

    private function decryptValue(string $cipher): string
    {
        try {
            $decoded = base64_decode($cipher, true);
            if ($decoded === false) {
                return $cipher;
            }
            $encrypter = Services::encrypter();
            return (string) $encrypter->decrypt($decoded);
        } catch (\Throwable $e) {
            // Fallback for legacy/unencrypted values during initial setup
            return $cipher;
        }
    }
}
