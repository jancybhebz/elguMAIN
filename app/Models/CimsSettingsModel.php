<?php

namespace App\Models;

use App\Services\Cims\CimsAuditService;
use CodeIgniter\Model;
use InvalidArgumentException;

class CimsSettingsModel extends Model
{
    protected $table            = 'cims_settings';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;

    protected $allowedFields = [
        'setting_key',
        'setting_value',
        'updated_by',
        'updated_at',
    ];

    public static function defaults(): array
    {
        return [
            'id_card_authority'           => 'Municipal Government of Paete',
            'id_card_notice'              => 'This is not a PhilSys National ID. Validate through authorized municipal channels.',
            'qr_default_valid_days'       => '365',
            'max_document_upload_mb'      => '10',
            'audit_log_limit'             => '250',
            'portal_self_service_enabled' => '1',
        ];
    }

    public function getAll(): array
    {
        $settings = self::defaults();

        try {
            if (! $this->db->tableExists($this->table)) {
                return $settings;
            }

            foreach ($this->findAll() as $row) {
                $key = (string) ($row['setting_key'] ?? '');
                if ($key === '' || ! array_key_exists($key, $settings)) {
                    continue;
                }
                $settings[$key] = (string) ($row['setting_value'] ?? '');
            }
        } catch (\Throwable) {
            return $settings;
        }

        return $settings;
    }

    public function getValue(string $key, ?string $default = null): ?string
    {
        $all = $this->getAll();
        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    public function saveSettings(array $input, ?int $actorId = null): void
    {
        $authority = trim((string) ($input['id_card_authority'] ?? ''));
        $notice = trim((string) ($input['id_card_notice'] ?? ''));
        $qrDays = (int) ($input['qr_default_valid_days'] ?? 365);
        $maxUploadMb = (int) ($input['max_document_upload_mb'] ?? 10);
        $auditLimit = (int) ($input['audit_log_limit'] ?? 250);
        $portalEnabled = ! empty($input['portal_self_service_enabled']) ? '1' : '0';

        if ($authority === '' || mb_strlen($authority) > 150) {
            throw new InvalidArgumentException('ID card authority name must be between 1 and 150 characters.');
        }
        if ($notice === '' || mb_strlen($notice) > 500) {
            throw new InvalidArgumentException('ID card notice text must be between 1 and 500 characters.');
        }
        if ($qrDays < 1 || $qrDays > 3650) {
            throw new InvalidArgumentException('Default QR validity must be between 1 and 3650 days.');
        }
        if ($maxUploadMb < 1 || $maxUploadMb > 50) {
            throw new InvalidArgumentException('Max document upload size must be between 1 and 50 MB.');
        }
        if ($auditLimit < 50 || $auditLimit > 1000) {
            throw new InvalidArgumentException('Audit log display limit must be between 50 and 1000 rows.');
        }

        $values = [
            'id_card_authority'           => $authority,
            'id_card_notice'              => $notice,
            'qr_default_valid_days'       => (string) $qrDays,
            'max_document_upload_mb'      => (string) $maxUploadMb,
            'audit_log_limit'             => (string) $auditLimit,
            'portal_self_service_enabled' => $portalEnabled,
        ];

        $now = gmdate('Y-m-d H:i:s');
        $this->db->transBegin();
        try {
            foreach ($values as $key => $val) {
                $existing = $this->where('setting_key', $key)->first();
                $payload = [
                    'setting_key'   => $key,
                    'setting_value' => $val,
                    'updated_by'    => $actorId,
                    'updated_at'    => $now,
                ];
                if ($existing !== null) {
                    $this->update((int) $existing['id'], $payload);
                } else {
                    $this->insert($payload);
                }
            }

            if ($actorId !== null && $actorId > 0) {
                (new CimsAuditService($this->db))->record(
                    $actorId,
                    'cims.preferences_updated',
                    'cims_settings',
                    null,
                    ['keys' => array_keys($values)]
                );
            }

            if (! $this->db->transStatus()) {
                throw new \RuntimeException('Failed to persist CIMS preferences.');
            }
            $this->db->transCommit();
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    /**
     * @return array{base_url: string, api_key: string, has_api_key: bool, municipality_code: string, barangay_code: string, last_synced_at: string}
     */
    public function getCbmsApiConfig(): array
    {
        $raw = [];
        try {
            if ($this->db->tableExists($this->table)) {
                foreach ($this->whereIn('setting_key', [
                    'cbms_api_base_url',
                    'cbms_api_key_encrypted',
                    'cbms_municipality_code',
                    'cbms_barangay_code',
                    'cbms_last_synced_at',
                ])->findAll() as $row) {
                    $raw[(string) $row['setting_key']] = (string) ($row['setting_value'] ?? '');
                }
            }
        } catch (\Throwable) {
            $raw = [];
        }

        $baseUrl = trim($raw['cbms_api_base_url'] ?? '') ?: trim((string) env('CBMS_API_BASE_URL', ''));
        $municipalityCode = trim($raw['cbms_municipality_code'] ?? '') ?: trim((string) env('CBMS_MUNICIPALITY_CODE', ''));
        $barangayCode = trim($raw['cbms_barangay_code'] ?? '');
        $lastSyncedAt = trim($raw['cbms_last_synced_at'] ?? '');

        $apiKey = '';
        $encrypted = trim($raw['cbms_api_key_encrypted'] ?? '');
        if ($encrypted !== '') {
            try {
                $decoded = base64_decode($encrypted, true);
                if ($decoded !== false) {
                    $apiKey = (string) service('encrypter')->decrypt($decoded);
                }
            } catch (\Throwable) {
                $apiKey = '';
            }
        }
        if ($apiKey === '') {
            $apiKey = trim((string) env('CBMS_API_KEY', ''));
        }

        return [
            'base_url'          => rtrim($baseUrl, '/'),
            'api_key'           => $apiKey,
            'has_api_key'       => $apiKey !== '',
            'municipality_code' => $municipalityCode,
            'barangay_code'     => $barangayCode,
            'last_synced_at'    => $lastSyncedAt,
        ];
    }

    public function saveCbmsApiConfig(array $input, ?int $actorId = null): void
    {
        $baseUrl = rtrim(trim((string) ($input['cbms_api_base_url'] ?? '')), '/');
        $apiKey = trim((string) ($input['cbms_api_key'] ?? ''));
        $municipalityCode = trim((string) ($input['cbms_municipality_code'] ?? ''));
        $barangayCode = trim((string) ($input['cbms_barangay_code'] ?? ''));

        if ($baseUrl === '' || filter_var($baseUrl, FILTER_VALIDATE_URL) === false || ! preg_match('#^https?://#i', $baseUrl)) {
            throw new InvalidArgumentException('Enter a valid CBMS API base URL starting with http:// or https://.');
        }
        if (mb_strlen($baseUrl) > 255) {
            throw new InvalidArgumentException('CBMS API base URL must be 255 characters or fewer.');
        }
        if (mb_strlen($municipalityCode) > 20 || mb_strlen($barangayCode) > 20) {
            throw new InvalidArgumentException('Municipality and barangay codes must be 20 characters or fewer.');
        }

        $values = [
            'cbms_api_base_url'      => $baseUrl,
            'cbms_municipality_code' => $municipalityCode,
            'cbms_barangay_code'     => $barangayCode,
        ];

        if ($apiKey !== '') {
            $config = config('Encryption');
            if ($config->key === '') {
                throw new InvalidArgumentException('Configure encryption.key before saving the CBMS API key.');
            }
            $values['cbms_api_key_encrypted'] = base64_encode(service('encrypter')->encrypt($apiKey));
        }

        $this->upsertSettingValues($values, $actorId, 'cims.cbms_api_settings_updated');
    }

    public function recordCbmsSyncTimestamp(?int $actorId = null): void
    {
        $this->upsertSettingValues([
            'cbms_last_synced_at' => gmdate('Y-m-d H:i:s'),
        ], $actorId, null);
    }

    /**
     * @param array<string, string> $values
     */
    private function upsertSettingValues(array $values, ?int $actorId, ?string $auditAction): void
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->transBegin();
        try {
            foreach ($values as $key => $val) {
                $existing = $this->where('setting_key', $key)->first();
                $payload = [
                    'setting_key'   => $key,
                    'setting_value' => $val,
                    'updated_by'    => $actorId,
                    'updated_at'    => $now,
                ];
                if ($existing !== null) {
                    $this->update((int) $existing['id'], $payload);
                } else {
                    $this->insert($payload);
                }
            }

            if ($auditAction !== null && $actorId !== null && $actorId > 0) {
                (new CimsAuditService($this->db))->record(
                    $actorId,
                    $auditAction,
                    'cims_settings',
                    null,
                    ['keys' => array_keys($values)]
                );
            }

            if (! $this->db->transStatus()) {
                throw new \RuntimeException('Failed to persist CBMS API settings.');
            }
            $this->db->transCommit();
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }
}
