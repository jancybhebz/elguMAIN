<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class ExpandSystemPreferencesSettings extends Migration
{
    public function up()
    {
        $cols = [
            'lgu_name'            => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true],
            'municipality_name'   => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'province'            => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'region'              => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'official_address'    => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'contact_information' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'official_email'      => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'website'             => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true],
            'seal_path'           => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'system_abbreviation' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'default_timezone'    => ['type' => 'VARCHAR', 'constraint' => 64, 'default' => 'Asia/Manila'],
            'date_format'         => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'Y-m-d'],
            'time_format'         => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'h:i A'],
            'default_language'    => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'en'],
            'maintenance_mode'    => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'maintenance_message' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
        ];

        $toAdd = [];
        foreach ($cols as $name => $def) {
            if (! $this->db->fieldExists($name, 'system_preferences')) {
                $toAdd[$name] = $def;
            }
        }
        if ($toAdd !== []) {
            $this->forge->addColumn('system_preferences', $toAdd);
        }

        $this->db->table('system_preferences')->where('id', 1)->update([
            'lgu_name'            => 'Municipal Government of Paete',
            'municipality_name'   => 'Paete',
            'province'            => 'Laguna',
            'region'              => 'Region IV-A (CALABARZON)',
            'system_abbreviation' => 'eLGU-Paete',
            'default_timezone'    => 'Asia/Manila',
        ]);

        if ($this->db->tableExists('tdms_settings')) {
            $defaults = [
                'txn_number_format'           => 'TXN-{YYYY}-{DEPT}-{000000}',
                'default_txn_status'          => 'received',
                'sla_warning_percent'         => '75',
                'priority_levels_json'        => json_encode(['low', 'normal', 'high', 'urgent']),
                'transaction_categories_json' => json_encode([
                    'Citizen requests', 'Business transactions', 'Internal office requests',
                    'Interdepartmental referrals', 'Complaints', 'Inquiries', 'Applications',
                    'Certifications', 'Clearances', 'Endorsements', 'Service requests',
                    'Administrative requests', 'Document requests', 'ICT support requests', 'Executive referrals',
                ]),
                'doc_number_format'           => 'DOC-{YYYY}-{DEPT}-{000000}',
                'document_categories_json'    => json_encode([
                    'Incoming communications', 'Outgoing communications', 'Internal memoranda',
                    'Office orders', 'Executive orders', 'Municipal ordinances', 'Municipal resolutions',
                    'Endorsements', 'Certifications', 'Contracts', 'Agreements', 'Reports',
                    'Meeting documents', 'Administrative issuances', 'Financial documents',
                    'Personnel documents', 'Procurement documents', 'Legal documents', 'Project documents',
                ]),
                'confidentiality_levels_json' => json_encode(['public', 'internal', 'restricted', 'confidential', 'highly_confidential']),
                'allowed_file_types'          => 'pdf,doc,docx,xls,xlsx,txt,jpg,jpeg,png,tiff',
                'storage_directory'           => 'writable/tdms-archive',
                'version_control_enabled'     => '1',
                'qr_verification_enabled'     => '1',
            ];

            $now = gmdate('Y-m-d H:i:s');
            foreach ($defaults as $key => $val) {
                if ($this->db->table('tdms_settings')->where('setting_key', $key)->countAllResults() === 0) {
                    $this->db->table('tdms_settings')->insert([
                        'setting_key'   => $key,
                        'setting_value' => $val,
                        'updated_at'    => $now,
                    ]);
                }
            }
        }
    }

    public function down()
    {
        $cols = ['lgu_name', 'municipality_name', 'province', 'region', 'official_address', 'contact_information', 'official_email', 'website', 'seal_path', 'system_abbreviation', 'default_timezone', 'date_format', 'time_format', 'default_language', 'maintenance_mode', 'maintenance_message'];
        $existing = array_filter($cols, fn (string $c): bool => $this->db->fieldExists($c, 'system_preferences'));
        if ($existing !== []) {
            $this->forge->dropColumn('system_preferences', $existing);
        }
    }
}
