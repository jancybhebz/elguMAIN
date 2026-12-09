<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

class MisoInitialSeeder extends Seeder
{
    public function run()
    {
        $now = gmdate('Y-m-d H:i:s');

        // 1. Priorities (aligned with Section 10 SLA table)
        $priorities = [
            ['code' => 'critical', 'name' => 'Critical', 'level_order' => 1, 'color_class' => 'danger', 'response_minutes' => 15, 'resolution_minutes' => 240, 'active' => 1],
            ['code' => 'high', 'name' => 'High', 'level_order' => 2, 'color_class' => 'warning', 'response_minutes' => 60, 'resolution_minutes' => 480, 'active' => 1],
            ['code' => 'normal', 'name' => 'Normal', 'level_order' => 3, 'color_class' => 'primary', 'response_minutes' => 240, 'resolution_minutes' => 960, 'active' => 1],
            ['code' => 'low', 'name' => 'Low', 'level_order' => 4, 'color_class' => 'secondary', 'response_minutes' => 480, 'resolution_minutes' => 2400, 'active' => 1],
        ];
        foreach ($priorities as $p) {
            $this->db->table('miso_priorities')->ignore(true)->insert($p);
        }

        // 2. Service Calendar (Mon-Fri 08:00-17:00 Asia/Manila)
        $cal = $this->db->table('miso_service_calendars')->where('is_default', 1)->get()->getRowArray();
        if ($cal === null) {
            $this->db->table('miso_service_calendars')->insert([
                'name' => 'LGU Standard Operating Hours (Mon–Fri 08:00–17:00)',
                'timezone' => 'Asia/Manila',
                'work_days_json' => json_encode([1, 2, 3, 4, 5]),
                'work_start_time' => '08:00',
                'work_end_time' => '17:00',
                'holidays_json' => json_encode([]),
                'is_default' => 1,
                'active' => 1,
                'created_at' => $now,
            ]);
            $calendarId = (int) $this->db->insertID();
        } else {
            $calendarId = (int) $cal['id'];
        }

        // 3. Default SLA Policies per Priority
        $prioRows = $this->db->table('miso_priorities')->get()->getResultArray();
        foreach ($prioRows as $pr) {
            $exists = $this->db->table('miso_sla_policies')
                ->where('priority_id', $pr['id'])
                ->where('category_id', null)
                ->countAllResults();
            if ($exists === 0) {
                $this->db->table('miso_sla_policies')->insert([
                    'name' => $pr['name'] . ' Priority Default SLA',
                    'priority_id' => $pr['id'],
                    'category_id' => null,
                    'calendar_id' => $calendarId,
                    'response_minutes' => $pr['response_minutes'],
                    'resolution_minutes' => $pr['resolution_minutes'],
                    'warning_percent' => 75,
                    'escalation_percent' => 90,
                    'pause_on_statuses_json' => json_encode(['on_hold', 'awaiting_parts']),
                    'active' => 1,
                    'created_at' => $now,
                ]);
            }
        }

        // 4. Categories & Subcategories
        $categories = [
            ['code' => 'HARDWARE', 'name' => 'Hardware & Workstations', 'description' => 'Desktops, laptops, monitors, UPS, peripherals', 'default_priority_code' => 'normal', 'requires_approval' => 0, 'sort_order' => 1],
            ['code' => 'PRINTER', 'name' => 'Printers & Scanners', 'description' => 'Inkjet, laser, multifunction printers, document scanners', 'default_priority_code' => 'normal', 'requires_approval' => 0, 'sort_order' => 2],
            ['code' => 'NETWORK', 'name' => 'Network & Connectivity', 'description' => 'LAN, Wi-Fi, ISP, switches, routers, VPN', 'default_priority_code' => 'high', 'requires_approval' => 0, 'sort_order' => 3],
            ['code' => 'SOFTWARE', 'name' => 'Software & Systems', 'description' => 'OS, office suite, eLGU systems, email, Active Directory', 'default_priority_code' => 'normal', 'requires_approval' => 0, 'sort_order' => 4],
            ['code' => 'CCTV_SEC', 'name' => 'CCTV & Physical Security', 'description' => 'IP cameras, NVR, biometrics, access control', 'default_priority_code' => 'high', 'requires_approval' => 0, 'sort_order' => 5],
            ['code' => 'VOIP_PBX', 'name' => 'VoIP / PBX & Telephony', 'description' => 'IP phones, local extensions, intercom', 'default_priority_code' => 'normal', 'requires_approval' => 0, 'sort_order' => 6],
            ['code' => 'PROCUREMENT', 'name' => 'Replacement & Procurement Eval', 'description' => 'Major repair, replacement assessment, technical specs', 'default_priority_code' => 'low', 'requires_approval' => 1, 'sort_order' => 7],
        ];
        foreach ($categories as $c) {
            $this->db->table('miso_categories')->ignore(true)->insert(array_merge($c, ['active' => 1, 'created_at' => $now]));
        }

        // 5. Asset Categories
        $assetCats = [
            ['code' => 'DESKTOP', 'name' => 'Desktop Computer', 'default_pm_days' => 90],
            ['code' => 'LAPTOP', 'name' => 'Laptop', 'default_pm_days' => 90],
            ['code' => 'PRINTER', 'name' => 'Printer / Scanner', 'default_pm_days' => 60],
            ['code' => 'NETWORK', 'name' => 'Router / Switch / AP', 'default_pm_days' => 180],
            ['code' => 'SERVER', 'name' => 'Server / NAS', 'default_pm_days' => 30],
            ['code' => 'CCTV', 'name' => 'CCTV / NVR', 'default_pm_days' => 90],
            ['code' => 'PBX', 'name' => 'PBX / VoIP Phone', 'default_pm_days' => 180],
            ['code' => 'PERIPHERAL', 'name' => 'UPS & Peripherals', 'default_pm_days' => 120],
        ];
        foreach ($assetCats as $ac) {
            $this->db->table('miso_asset_categories')->ignore(true)->insert(array_merge($ac, ['active' => 1]));
        }

        // 6. Escalation Rules
        $supRole = $this->db->table('user_role')->where('role_name', 'MISO Supervisor')->get()->getRowArray();
        $supRoleId = $supRole ? (int) $supRole['id'] : 1;
        if ($this->db->table('miso_escalation_rules')->countAllResults() === 0) {
            $this->db->table('miso_escalation_rules')->insertBatch([
                [
                    'name' => '90% SLA Warning to MISO Supervisor',
                    'priority_id' => null,
                    'trigger_type' => 'warning_90',
                    'threshold_percent' => 90,
                    'escalate_to_role_id' => $supRoleId,
                    'escalate_to_user_id' => null,
                    'notify_email' => 1,
                    'active' => 1,
                ],
                [
                    'name' => '100% SLA Breach Escalation',
                    'priority_id' => null,
                    'trigger_type' => 'breach_100',
                    'threshold_percent' => 100,
                    'escalate_to_role_id' => $supRoleId,
                    'escalate_to_user_id' => null,
                    'notify_email' => 1,
                    'active' => 1,
                ],
                [
                    'name' => 'Prolonged Breach (150% SLA) Admin Escalation',
                    'priority_id' => null,
                    'trigger_type' => 'prolonged_breach',
                    'threshold_percent' => 150,
                    'escalate_to_role_id' => 1,
                    'escalate_to_user_id' => null,
                    'notify_email' => 1,
                    'active' => 1,
                ],
            ]);
        }

        // 7. Service Catalog
        $catMap = [];
        foreach ($this->db->table('miso_categories')->get()->getResultArray() as $row) {
            $catMap[$row['code']] = (int) $row['id'];
        }
        $prioMap = [];
        foreach ($prioRows as $row) {
            $prioMap[$row['code']] = (int) $row['id'];
        }

        $catalog = [
            ['code' => 'WORKSTATION_REPAIR', 'name' => 'Workstation / Laptop Repair', 'category_id' => $catMap['HARDWARE'] ?? null, 'description' => 'Hardware diagnostics, OS repair, component replacement.', 'default_priority_id' => $prioMap['normal'] ?? null, 'estimated_sla_text' => '2 Business Days', 'is_public' => 1, 'sort_order' => 1],
            ['code' => 'PRINTER_SERVICE', 'name' => 'Printer & Scanner Troubleshooting', 'category_id' => $catMap['PRINTER'] ?? null, 'description' => 'Paper jam, driver setup, network printing, maintenance.', 'default_priority_id' => $prioMap['normal'] ?? null, 'estimated_sla_text' => '2 Business Days', 'is_public' => 1, 'sort_order' => 2],
            ['code' => 'NETWORK_OUTAGE', 'name' => 'Internet / LAN / Wi-Fi Incident', 'category_id' => $catMap['NETWORK'] ?? null, 'description' => 'No connectivity, slow network, switch/AP outage.', 'default_priority_id' => $prioMap['high'] ?? null, 'estimated_sla_text' => '8 Business Hours', 'is_public' => 1, 'sort_order' => 3],
            ['code' => 'ACCOUNT_ACCESS', 'name' => 'System / Email / AD Account Support', 'category_id' => $catMap['SOFTWARE'] ?? null, 'description' => 'Password reset, Microsoft 365, eLGU system access.', 'default_priority_id' => $prioMap['normal'] ?? null, 'estimated_sla_text' => '4 Business Hours', 'is_public' => 1, 'sort_order' => 4],
            ['code' => 'PRE_PROCUREMENT_TECH', 'name' => 'Technical Inspection & Replacement Assessment', 'category_id' => $catMap['PROCUREMENT'] ?? null, 'description' => 'Pre-repair/replacement evaluation for unserviceable ICT equipment.', 'default_priority_id' => $prioMap['low'] ?? null, 'estimated_sla_text' => '5 Business Days', 'is_public' => 1, 'sort_order' => 5],
        ];
        foreach ($catalog as $item) {
            $this->db->table('miso_service_catalog')->ignore(true)->insert(array_merge($item, ['active' => 1, 'created_at' => $now]));
        }

        // 8. Default Module Settings
        $settings = [
            'ticket_prefix' => 'MISO',
            'lgu_header_office' => 'Municipal Information Systems Office (MISO)',
            'lgu_header_municipality' => 'Municipality of Paete, Laguna',
            'document_control_code' => 'MISO-FM-001',
            'approval_cost_threshold' => '5000.00',
            'auto_close_days_after_resolve' => '7',
            'public_portal_enabled' => '1',
            'entra_oidc_enabled' => '0',
            'entra_tenant_id' => '',
            'entra_client_id' => '',
            'entra_client_secret' => '',
            'max_attachment_mb' => '10',
        ];
        foreach ($settings as $key => $val) {
            $this->db->table('miso_settings')->ignore(true)->insert([
                'setting_key' => $key,
                'setting_value' => $val,
                'updated_at' => $now,
            ]);
        }

        // 9. Starter Knowledge Base Article
        $this->db->table('miso_knowledge_articles')->ignore(true)->insert([
            'slug' => 'how-to-submit-miso-repair-request',
            'title' => 'How to Submit a Digital Maintenance & Repair Request',
            'category_id' => $catMap['SOFTWARE'] ?? null,
            'audience' => 'employee',
            'content_html' => '<p>Use <strong>My IT Requests</strong> to submit a maintenance or repair ticket. Select your equipment (or enter unregistered device details), describe when the issue started, and attach photos if helpful. You will receive a <code>MISO-YYYY-00001</code> tracking number and QR link.</p>',
            'tags' => 'helpdesk,guide,ticket',
            'is_published' => 1,
            'view_count' => 0,
            'created_at' => $now,
        ]);
    }
}
