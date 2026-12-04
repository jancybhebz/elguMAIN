<?php

namespace Modules\SocialWelfare\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSocialWelfareModule extends Migration
{
    private array $tables = [
        'sw_audit_logs',
        'sw_role_permissions',
        'sw_permissions',
        'sw_fund_allocations',
        'sw_signatories',
        'sw_documents',
        'sw_case_referrals',
        'sw_case_logs',
        'sw_cases',
        'sw_assistance_requests',
        'sw_household_members',
        'sw_beneficiaries',
    ];

    public function up()
    {
        $this->create('sw_beneficiaries', [
            'id' => $this->id(),
            'cims_citizen_id' => $this->refId(true),
            'unique_id_no' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'first_name' => ['type' => 'VARCHAR', 'constraint' => 100],
            'middle_name' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'last_name' => ['type' => 'VARCHAR', 'constraint' => 100],
            'suffix' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true],
            'birthdate' => ['type' => 'DATE'],
            'sex' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'Female'],
            'civil_status' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'Single'],
            'contact_no' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'barangay_id' => $this->refId(true),
            'address_line' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'occupation' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'monthly_income' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => '0.00'],
            'vulnerability_tags' => ['type' => 'JSON', 'null' => true],
            'created_by' => $this->intId(true),
            'created_at' => $this->datetime(),
            'updated_at' => $this->datetime(true),
        ], [
            ['last_name', 'first_name', 'birthdate'],
            ['unique_id_no'],
            ['barangay_id'],
        ], [
            ['barangay_id', 'cims_barangays', 'id', 'SET NULL'],
            ['cims_citizen_id', 'cims_citizens', 'id', 'SET NULL'],
            ['created_by', 'users', 'id', 'SET NULL'],
        ]);

        $this->create('sw_household_members', [
            'id' => $this->id(),
            'beneficiary_id' => $this->refId(),
            'full_name' => ['type' => 'VARCHAR', 'constraint' => 180],
            'relationship' => ['type' => 'VARCHAR', 'constraint' => 60],
            'age' => ['type' => 'INT', 'constraint' => 3, 'default' => 0],
            'birthdate' => ['type' => 'DATE', 'null' => true],
            'occupation' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'monthly_income' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => '0.00'],
            'created_at' => $this->datetime(),
        ], [
            ['beneficiary_id'],
            ['full_name'],
        ], [
            ['beneficiary_id', 'sw_beneficiaries', 'id', 'CASCADE'],
        ]);

        $this->create('sw_assistance_requests', [
            'id' => $this->id(),
            'control_no' => ['type' => 'VARCHAR', 'constraint' => 50],
            'beneficiary_id' => $this->refId(),
            'assistance_type' => ['type' => 'VARCHAR', 'constraint' => 50],
            'client_is_beneficiary' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'client_name' => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true],
            'client_relationship' => ['type' => 'VARCHAR', 'constraint' => 60, 'default' => 'Self'],
            'mode_of_admission' => ['type' => 'ENUM', 'constraint' => ['Walk-in', 'Referral', 'Off-site'], 'default' => 'Walk-in'],
            'checklist_items' => ['type' => 'JSON', 'null' => true],
            'amount_requested' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => '0.00'],
            'amount_approved' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => '0.00'],
            'fund_source' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'cash_advance_dv_no' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'or_refund_no' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'voucher_no' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'status' => ['type' => 'ENUM', 'constraint' => ['Draft', 'Intake', 'Assessed', 'Approved', 'Disbursed', 'Rejected'], 'default' => 'Draft'],
            'purpose_remarks' => ['type' => 'TEXT', 'null' => true],
            'assessment_notes' => ['type' => 'TEXT', 'null' => true],
            'scsr_narrative' => ['type' => 'MEDIUMTEXT', 'null' => true],
            'cooldown_overridden' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'cooldown_override_reason' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'cooldown_overridden_by' => $this->intId(true),
            'data_privacy_consented' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'verification_hash' => ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true],
            'intake_by' => $this->intId(true),
            'assessed_by' => $this->intId(true),
            'assessed_at' => $this->datetime(true),
            'approved_by' => $this->intId(true),
            'approved_at' => $this->datetime(true),
            'disbursed_by' => $this->intId(true),
            'disbursed_at' => $this->datetime(true),
            'rejected_by' => $this->intId(true),
            'rejected_reason' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at' => $this->datetime(),
            'updated_at' => $this->datetime(true),
        ], [
            ['beneficiary_id', 'status', 'disbursed_at'],
            ['status', 'created_at'],
            ['fund_source', 'cash_advance_dv_no'],
        ], [
            ['beneficiary_id', 'sw_beneficiaries', 'id', 'RESTRICT'],
            ['intake_by', 'users', 'id', 'SET NULL'],
            ['assessed_by', 'users', 'id', 'SET NULL'],
            ['approved_by', 'users', 'id', 'SET NULL'],
            ['disbursed_by', 'users', 'id', 'SET NULL'],
            ['rejected_by', 'users', 'id', 'SET NULL'],
            ['cooldown_overridden_by', 'users', 'id', 'SET NULL'],
        ], [['control_no']]);

        $this->create('sw_cases', [
            'id' => $this->id(),
            'case_no' => ['type' => 'VARCHAR', 'constraint' => 50],
            'beneficiary_id' => $this->refId(),
            'social_worker_id' => $this->intId(),
            'category' => ['type' => 'VARCHAR', 'constraint' => 40],
            'risk_level' => ['type' => 'ENUM', 'constraint' => ['Low', 'Medium', 'High'], 'default' => 'Medium'],
            'status' => ['type' => 'ENUM', 'constraint' => ['Open', 'Monitoring', 'Closed'], 'default' => 'Open'],
            'intake_summary' => ['type' => 'TEXT', 'null' => true],
            'opened_at' => $this->datetime(),
            'closed_at' => $this->datetime(true),
            'created_by' => $this->intId(true),
            'created_at' => $this->datetime(),
            'updated_at' => $this->datetime(true),
        ], [
            ['social_worker_id', 'status'],
            ['category', 'risk_level'],
        ], [
            ['beneficiary_id', 'sw_beneficiaries', 'id', 'RESTRICT'],
            ['social_worker_id', 'users', 'id', 'RESTRICT'],
            ['created_by', 'users', 'id', 'SET NULL'],
        ], [['case_no']]);

        $this->create('sw_case_logs', [
            'id' => $this->id(),
            'case_id' => $this->refId(),
            'author_id' => $this->intId(true),
            'activity_type' => ['type' => 'VARCHAR', 'constraint' => 60],
            'notes' => ['type' => 'MEDIUMTEXT'],
            'attachments' => ['type' => 'JSON', 'null' => true],
            'logged_at' => $this->datetime(),
            'created_at' => $this->datetime(),
        ], [
            ['case_id', 'logged_at'],
        ], [
            ['case_id', 'sw_cases', 'id', 'CASCADE'],
            ['author_id', 'users', 'id', 'SET NULL'],
        ]);

        $this->create('sw_case_referrals', [
            'id' => $this->id(),
            'case_id' => $this->refId(),
            'referral_no' => ['type' => 'VARCHAR', 'constraint' => 50],
            'agency_name' => ['type' => 'VARCHAR', 'constraint' => 180],
            'agency_address' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'reason' => ['type' => 'TEXT'],
            'follow_up_deadline' => ['type' => 'DATE', 'null' => true],
            'status' => ['type' => 'ENUM', 'constraint' => ['Pending', 'Completed', 'Cancelled'], 'default' => 'Pending'],
            'created_by' => $this->intId(true),
            'created_at' => $this->datetime(),
            'updated_at' => $this->datetime(true),
        ], [
            ['case_id', 'status'],
            ['follow_up_deadline'],
        ], [
            ['case_id', 'sw_cases', 'id', 'CASCADE'],
            ['created_by', 'users', 'id', 'SET NULL'],
        ], [['referral_no']]);

        $this->create('sw_documents', [
            'id' => $this->id(),
            'entity_type' => ['type' => 'ENUM', 'constraint' => ['beneficiary', 'assistance', 'case']],
            'entity_id' => $this->refId(),
            'document_type' => ['type' => 'VARCHAR', 'constraint' => 60],
            'original_name' => ['type' => 'VARCHAR', 'constraint' => 255],
            'stored_path' => ['type' => 'VARCHAR', 'constraint' => 255],
            'mime_type' => ['type' => 'VARCHAR', 'constraint' => 100],
            'file_size' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'default' => 0],
            'sha256_hash' => ['type' => 'VARCHAR', 'constraint' => 64],
            'uploaded_by' => $this->intId(true),
            'created_at' => $this->datetime(),
        ], [
            ['entity_type', 'entity_id'],
        ], [
            ['uploaded_by', 'users', 'id', 'SET NULL'],
        ]);

        $this->create('sw_signatories', [
            'id' => $this->id(),
            'role_key' => ['type' => 'VARCHAR', 'constraint' => 50],
            'full_name' => ['type' => 'VARCHAR', 'constraint' => 180],
            'position_title' => ['type' => 'VARCHAR', 'constraint' => 180],
            'prc_license_no' => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'e_signature_path' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'is_active' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at' => $this->datetime(),
            'updated_at' => $this->datetime(true),
        ], [
            ['role_key', 'is_active'],
        ]);

        $this->create('sw_fund_allocations', [
            'id' => $this->id(),
            'fiscal_year' => ['type' => 'INT', 'constraint' => 4],
            'fund_source' => ['type' => 'VARCHAR', 'constraint' => 120],
            'allocated_amount' => ['type' => 'DECIMAL', 'constraint' => '14,2', 'default' => '0.00'],
            'remarks' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_by' => $this->intId(true),
            'created_at' => $this->datetime(),
            'updated_at' => $this->datetime(true),
        ], [
            ['fiscal_year', 'fund_source'],
        ], [
            ['created_by', 'users', 'id', 'SET NULL'],
        ]);

        $this->create('sw_audit_logs', [
            'id' => $this->id(),
            'actor_id' => $this->intId(true),
            'entity_type' => ['type' => 'VARCHAR', 'constraint' => 50],
            'entity_id' => $this->refId(),
            'action' => ['type' => 'VARCHAR', 'constraint' => 80],
            'old_values' => ['type' => 'JSON', 'null' => true],
            'new_values' => ['type' => 'JSON', 'null' => true],
            'ip_address' => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'created_at' => $this->datetime(),
        ], [
            ['entity_type', 'entity_id'],
            ['actor_id', 'created_at'],
        ], [
            ['actor_id', 'users', 'id', 'SET NULL'],
        ]);

        $this->create('sw_permissions', [
            'id' => $this->id(),
            'permission_code' => ['type' => 'VARCHAR', 'constraint' => 80],
            'permission_label' => ['type' => 'VARCHAR', 'constraint' => 160],
            'description' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at' => $this->datetime(),
        ], [], [], [['permission_code']]);

        $this->create('sw_role_permissions', [
            'id' => $this->id(),
            'role_id' => $this->intId(),
            'permission_id' => $this->refId(),
            'created_at' => $this->datetime(),
        ], [
            ['role_id', 'permission_id'],
        ], [
            ['permission_id', 'sw_permissions', 'id', 'CASCADE'],
        ]);

        $this->seedPermissionsAndMenu();
    }

    public function down()
    {
        foreach ($this->tables as $table) {
            $this->forge->dropTable($table, true);
        }

        $menu = $this->db->table('user_menu')->where('url', 'social-welfare')->get()->getRowArray();
        if ($menu !== null) {
            if ($this->db->tableExists('user_submenu')) {
                $submenus = $this->db->table('user_submenu')->where('menu_id', $menu['id'])->get()->getResultArray();
                foreach ($submenus as $sub) {
                    if ($this->db->tableExists('user_subaccess')) {
                        $this->db->table('user_subaccess')->where('submenu_id', $sub['id'])->delete();
                    }
                }
                $this->db->table('user_submenu')->where('menu_id', $menu['id'])->delete();
            }
            $this->db->table('user_access')->where('menu_id', $menu['id'])->delete();
            $this->db->table('user_menu')->where('id', $menu['id'])->delete();
        }

        $category = $this->db->table('user_menu_category')->where('menu_category', 'Social Welfare')->get()->getRowArray();
        if ($category !== null) {
            $this->db->table('user_access')->where('menu_category_id', $category['id'])->delete();
            $this->db->table('user_menu_category')->where('id', $category['id'])->delete();
        }
    }

    private function seedPermissionsAndMenu(): void
    {
        $now = gmdate('Y-m-d H:i:s');
        $permissions = [
            ['sw.dashboard.view', 'View Dashboard', 'Access Social Welfare dashboard and KPIs'],
            ['sw.beneficiaries.view', 'View Beneficiaries', 'Search and view beneficiary profiles and household members'],
            ['sw.beneficiaries.manage', 'Manage Beneficiaries', 'Create and edit beneficiaries and household members'],
            ['sw.documents.view', 'View Document Vault', 'Download/preview private welfare documents'],
            ['sw.documents.manage', 'Manage Document Vault', 'Upload and delete private welfare documents'],
            ['sw.assistance.view', 'View Assistance Requests', 'View AICS requests and print GIS/CE'],
            ['sw.assistance.intake', 'Assistance Intake (Encoder)', 'Create draft/intake requests and submit for assessment'],
            ['sw.assistance.assess', 'Assistance Assessment (Social Worker)', 'Assess requests and recommend approved amounts'],
            ['sw.assistance.approve', 'Assistance Approval (Dept Head / Mayor)', 'Approve or reject assessed requests'],
            ['sw.assistance.disburse', 'Assistance Disbursement (Treasurer / Cashier)', 'Record voucher/DV payout and lock request'],
            ['sw.assistance.override_cooldown', 'Override 90-Day Cooldown', 'Supervisor override for requests within 90-day cooldown'],
            ['sw.funds.manage', 'Manage Fund Allocations', 'Create and update budget allocations per fund source'],
            ['sw.cases.view', 'View Assigned Cases', 'View cases assigned to the logged-in social worker'],
            ['sw.cases.view_all', 'Supervisor Case Oversight', 'Read-only oversight of all social welfare cases'],
            ['sw.cases.manage', 'Manage Cases & Logs', 'Open cases, add encrypted logs, and create referrals'],
            ['sw.reports.view', 'View Reports & Exports', 'Generate DSWD/COA PDF and Excel compliance reports'],
            ['sw.signatories.manage', 'Manage Signatories', 'Configure MSWDO, Mayor, Treasurer, Accountant, and SDO signatories'],
            ['sw.permissions.manage', 'Manage Module Permissions', 'Assign Social Welfare permissions to roles'],
        ];

        $permIds = [];
        foreach ($permissions as [$code, $label, $desc]) {
            $existing = $this->db->table('sw_permissions')->where('permission_code', $code)->get()->getRowArray();
            if ($existing === null) {
                $this->db->table('sw_permissions')->insert([
                    'permission_code' => $code,
                    'permission_label' => $label,
                    'description' => $desc,
                    'created_at' => $now,
                ]);
                $permIds[] = (int) $this->db->insertID();
            } else {
                $permIds[] = (int) $existing['id'];
            }
        }

        if ($this->db->table('user_role')->where('id', 1)->countAllResults() === 1) {
            foreach ($permIds as $pid) {
                if ($this->db->table('sw_role_permissions')->where(['role_id' => 1, 'permission_id' => $pid])->countAllResults() === 0) {
                    $this->db->table('sw_role_permissions')->insert([
                        'role_id' => 1,
                        'permission_id' => $pid,
                        'created_at' => $now,
                    ]);
                }
            }
        }

        $category = $this->db->table('user_menu_category')->where('menu_category', 'Social Welfare')->get()->getRowArray();
        if ($category === null) {
            $this->db->table('user_menu_category')->insert(['menu_category' => 'Social Welfare']);
            $categoryId = (int) $this->db->insertID();
        } else {
            $categoryId = (int) $category['id'];
        }

        $menu = $this->db->table('user_menu')->where('url', 'social-welfare')->get()->getRowArray();
        if ($menu === null) {
            $this->db->table('user_menu')->insert([
                'menu_category' => $categoryId,
                'title' => 'Social Welfare',
                'url' => 'social-welfare',
                'icon' => 'heart',
                'parent' => 1,
            ]);
            $menuId = (int) $this->db->insertID();
        } else {
            $menuId = (int) $menu['id'];
        }

        $submenus = [
            ['Dashboard', ''],
            ['Beneficiaries', 'beneficiaries'],
            ['Assistance Requests', 'assistance'],
            ['Case Management', 'cases'],
            ['Reports & Forms', 'reports'],
            ['Signatories', 'signatories'],
            ['Permissions', 'permissions'],
        ];

        $submenuIds = [];
        if ($this->db->tableExists('user_submenu')) {
            foreach ($submenus as [$title, $url]) {
                $existingSub = $this->db->table('user_submenu')->where(['menu_id' => $menuId, 'url' => $url])->get()->getRowArray();
                if ($existingSub === null) {
                    $this->db->table('user_submenu')->insert([
                        'menu_id' => $menuId,
                        'title' => $title,
                        'url' => $url,
                    ]);
                    $submenuIds[] = (int) $this->db->insertID();
                } else {
                    $submenuIds[] = (int) $existingSub['id'];
                }
            }
        }

        if ($this->db->table('user_role')->where('id', 1)->countAllResults() === 1) {
            if ($this->db->table('user_access')->where(['role_id' => 1, 'menu_category_id' => $categoryId])->countAllResults() === 0) {
                $this->db->table('user_access')->insert(['role_id' => 1, 'menu_category_id' => $categoryId]);
            }
            if ($this->db->table('user_access')->where(['role_id' => 1, 'menu_id' => $menuId])->countAllResults() === 0) {
                $this->db->table('user_access')->insert(['role_id' => 1, 'menu_id' => $menuId]);
            }
            if ($this->db->tableExists('user_subaccess')) {
                foreach ($submenuIds as $subId) {
                    if ($this->db->table('user_subaccess')->where(['role_id' => 1, 'submenu_id' => $subId])->countAllResults() === 0) {
                        $this->db->table('user_subaccess')->insert(['role_id' => 1, 'submenu_id' => $subId]);
                    }
                }
            }
        }
    }

    private function create(string $table, array $fields, array $indexes = [], array $foreignKeys = [], array $unique = []): void
    {
        $this->forge->addField($fields);
        if (isset($fields['id'])) {
            $this->forge->addKey('id', true);
        }
        foreach ($indexes as $index) {
            $this->forge->addKey($index);
        }
        foreach ($unique as $index) {
            $this->forge->addUniqueKey($index, 'uq_' . substr($table, 0, 20) . '_' . substr(hash('sha1', $table . ':' . implode(':', $index)), 0, 10));
        }
        foreach ($foreignKeys as [$column, $refTable, $refColumn, $onDelete]) {
            $this->forge->addForeignKey($column, $refTable, $refColumn, 'CASCADE', $onDelete);
        }
        $options = $this->db->DBDriver === 'MySQLi' ? ['ENGINE' => 'InnoDB', 'CHARACTER SET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'] : [];
        $this->forge->createTable($table, true, $options);
    }

    private function id(): array { return ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true]; }
    private function refId(bool $nullable = false): array { return ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => $nullable]; }
    private function intId(bool $nullable = false): array { return ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => $nullable]; }
    private function datetime(bool $nullable = false): array { return ['type' => 'DATETIME', 'null' => $nullable]; }
}
