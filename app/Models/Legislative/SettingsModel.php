<?php

namespace App\Models\Legislative;

use CodeIgniter\Model;

class SettingsModel extends Model
{
    protected $table         = 'legis_settings';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'setting_key',
        'setting_value',
        'updated_at',
    ];

    /**
     * @return array<string, string>
     */
    public function getAllMap(): array
    {
        $rows = $this->findAll();
        $map = [
            'lgu_name'              => 'Municipality of Paete, Province of Laguna',
            'sanggunian_title'      => 'Office of the Sangguniang Bayan',
            'total_regular_members' => '10',
            'mayor_action_days'     => '10',
            'sp_transmittal_days'   => '3',
            'sb_secretary_name'     => 'Secretary to the Sangguniang Bayan',
            'vice_mayor_name'       => 'Municipal Vice Mayor & Presiding Officer',
            'mayor_name'            => 'Municipal Mayor',
        ];
        foreach ($rows as $row) {
            $map[(string) $row['setting_key']] = (string) ($row['setting_value'] ?? '');
        }

        return $map;
    }

    public function saveMap(array $values): void
    {
        $now = gmdate('Y-m-d H:i:s');
        foreach ($values as $key => $value) {
            $existing = $this->where('setting_key', $key)->first();
            if ($existing === null) {
                $this->insert([
                    'setting_key'   => $key,
                    'setting_value' => (string) $value,
                    'updated_at'    => $now,
                ]);
            } else {
                $this->update($existing['id'], [
                    'setting_value' => (string) $value,
                    'updated_at'    => $now,
                ]);
            }
        }
    }
}
