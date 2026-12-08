<?php

namespace App\Models\Tts;

use CodeIgniter\Model;

class TtsSettingModel extends Model
{
    protected $table            = 'tts_settings';
    protected $primaryKey       = 'id';
    protected $returnType       = 'array';
    protected $useTimestamps    = false;
    protected $allowedFields    = [
        'setting_key',
        'setting_value',
        'setting_group',
        'updated_by',
        'updated_at',
    ];

    /**
     * @return array<string, string>
     */
    public function getAllKeyed(): array
    {
        $rows = $this->findAll();
        $out  = [];
        foreach ($rows as $row) {
            $out[(string) $row['setting_key']] = (string) ($row['setting_value'] ?? '');
        }
        return $out;
    }

    public function upsertSetting(string $key, ?string $value, string $group = 'engine', ?int $updatedBy = null): bool
    {
        $now      = date('Y-m-d H:i:s');
        $existing = $this->where('setting_key', $key)->first();

        if ($existing !== null) {
            return $this->update((int) $existing['id'], [
                'setting_value' => $value,
                'setting_group' => $group,
                'updated_by'    => $updatedBy,
                'updated_at'    => $now,
            ]);
        }

        return (bool) $this->insert([
            'setting_key'   => $key,
            'setting_value' => $value,
            'setting_group' => $group,
            'updated_by'    => $updatedBy,
            'updated_at'    => $now,
        ]);
    }
}
