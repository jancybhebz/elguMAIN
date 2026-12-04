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
}
