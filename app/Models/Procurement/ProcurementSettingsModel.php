<?php

namespace App\Models\Procurement;

use CodeIgniter\Model;

class ProcurementSettingsModel extends Model
{
    protected $table            = 'procurement_settings';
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

    public const ARRAY_KEYS = [
        'procurement_modes',
        'fund_sources',
        'supporting_doc_types',
    ];

    public static function defaults(): array
    {
        return [
            'ppmp_no_prefix'              => 'PPMP',
            'ppmp_seq_digits'             => '3',
            'require_market_scoping_file' => '0',
            'max_upload_mb'               => '10',
            'lgu_header_name'             => '',
            'default_budget_officer_name' => '',
            'default_hope_name'           => '',
            'default_hope_title'          => 'Local Chief Executive (HoPE)',
            'bac_chairperson_name'        => '',
            'pdf_paper_size'              => 'legal',
            'pdf_orientation'             => 'landscape',
            'procurement_modes'           => [
                'Competitive Bidding',
                'Limited Source Bidding',
                'Competitive Dialogue',
                'Unsolicited Offer with Bid Matching',
                'Direct Contracting',
                'Direct Acquisition',
                'Repeat Order',
                'Small Value Procurement',
                'Negotiated Procurement - Two Failed Biddings',
                'Negotiated Procurement - Emergency Cases',
                'Negotiated Procurement - Agency-to-Agency',
                'Direct Sales',
                'Direct Procurement for STI',
            ],
            'fund_sources'                => [
                'General Fund',
                '20% Development Fund',
                'Special Education Fund (SEF)',
                'LDRRMF (5% Calamity Fund)',
                'Trust Fund',
                'Special Account - Economic Enterprise',
            ],
            'supporting_doc_types'        => [
                'Market Scoping Checklist',
                'Price Canvass / Market Survey',
                'Terms of Reference (TOR)',
                'Program of Works (POW)',
                'Technical Specifications',
                'Approved Budget for the Contract (ABC)',
            ],
        ];
    }

    public function getAll(): array
    {
        $settings = self::defaults();

        try {
            if (! $this->db->tableExists($this->table)) {
                return $settings;
            }
            $rows = $this->findAll();
            foreach ($rows as $row) {
                $key = (string) ($row['setting_key'] ?? '');
                if ($key === '') {
                    continue;
                }
                $val = $row['setting_value'];
                if (in_array($key, self::ARRAY_KEYS, true)) {
                    $decoded = json_decode((string) $val, true);
                    if (is_array($decoded) && $decoded !== []) {
                        $settings[$key] = array_values(array_filter(array_map('trim', $decoded), static fn ($v) => $v !== ''));
                    }
                } else {
                    $settings[$key] = (string) ($val ?? '');
                }
            }
        } catch (\Throwable) {
            // Fall back to defaults if table is not yet migrated
        }

        return $settings;
    }

    public function saveSettings(array $input, ?int $actorId = null): void
    {
        $now = date('Y-m-d H:i:s');
        $this->db->transStart();

        foreach (self::defaults() as $key => $default) {
            if (! array_key_exists($key, $input)) {
                continue;
            }
            $val = $input[$key];
            if (in_array($key, self::ARRAY_KEYS, true)) {
                if (is_string($val)) {
                    $lines = preg_split('/\r\n|\r|\n/', $val) ?: [];
                    $val   = array_values(array_filter(array_map('trim', $lines), static fn ($v) => $v !== ''));
                }
                $stored = json_encode(is_array($val) ? $val : $default);
            } else {
                $stored = trim((string) $val);
            }

            $existing = $this->where('setting_key', $key)->first();
            if ($existing !== null) {
                $this->update($existing['id'], [
                    'setting_value' => $stored,
                    'updated_by'    => $actorId && $actorId > 0 ? $actorId : null,
                    'updated_at'    => $now,
                ]);
            } else {
                $this->insert([
                    'setting_key'   => $key,
                    'setting_value' => $stored,
                    'updated_by'    => $actorId && $actorId > 0 ? $actorId : null,
                    'updated_at'    => $now,
                ]);
            }
        }

        $this->db->transComplete();
    }
}
