<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateLegislativeModule extends Migration
{
    /** @var list<string> */
    private array $tables = [
        'legis_role_permissions',
        'legis_permissions',
        'legis_settings',
        'legis_audit_logs',
        'legis_votes',
        'legis_session_agenda',
        'legis_sessions',
        'legis_referrals',
        'legis_committees',
        'legis_measures',
    ];

    public function up()
    {
        // 1. Unified Measures Table (Ordinances & Resolutions)
        $this->forge->addField([
            'id'                   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'tracking_no'          => ['type' => 'VARCHAR', 'constraint' => 30, 'unique' => true],
            'measure_no'           => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'type'                 => ['type' => 'ENUM', 'constraint' => ['ORDINANCE', 'RESOLUTION']],
            'is_appropriation'     => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'is_urgent'            => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'title'                => ['type' => 'TEXT'],
            'content_body'         => ['type' => 'LONGTEXT'],
            'attachment_path'      => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'author_id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'co_authors'           => ['type' => 'JSON', 'null' => true],
            'status'               => [
                'type'       => 'ENUM',
                'constraint' => [
                    'DRAFT', 'CALENDARED_1ST', 'IN_COMMITTEE', 'COMMITTEE_REPORTED',
                    'CALENDARED_2ND', 'CALENDARED_3RD', 'APPROVED_SB',
                    'TRANSMITTED_MAYOR', 'ENACTED', 'VETOED', 'OVERRIDE_PASSED',
                    'TRANSMITTED_SP', 'SP_APPROVED', 'ARCHIVED',
                ],
                'default'    => 'DRAFT',
            ],
            'transmitted_mayor_at' => ['type' => 'DATETIME', 'null' => true],
            'mayor_acted_at'       => ['type' => 'DATETIME', 'null' => true],
            'vetoed_at'            => ['type' => 'DATETIME', 'null' => true],
            'veto_reason'          => ['type' => 'TEXT', 'null' => true],
            'enacted_date'         => ['type' => 'DATE', 'null' => true],
            'transmitted_sp_at'    => ['type' => 'DATETIME', 'null' => true],
            'sp_acted_at'          => ['type' => 'DATETIME', 'null' => true],
            'sp_remarks'           => ['type' => 'TEXT', 'null' => true],
            'qr_hash'              => ['type' => 'VARCHAR', 'constraint' => 64, 'unique' => true, 'null' => true],
            'final_pdf_path'       => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'           => ['type' => 'DATETIME', 'null' => true],
            'updated_at'           => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['type', 'status']);
        $this->forge->addKey('author_id');
        $this->forge->createTable('legis_measures', true);

        // 2. Standing & Special Committees
        $this->forge->addField([
            'id'             => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'name'           => ['type' => 'VARCHAR', 'constraint' => 150],
            'chairperson_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'vice_chair_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'members'        => ['type' => 'JSON', 'null' => true],
            'is_active'      => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at'     => ['type' => 'DATETIME', 'null' => true],
            'updated_at'     => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('legis_committees', true);

        // 3. Committee Referrals & Reports
        $this->forge->addField([
            'id'                => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'measure_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'committee_id'      => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'is_lead'           => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'referred_date'     => ['type' => 'DATE'],
            'report_no'         => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'report_status'     => ['type' => 'ENUM', 'constraint' => ['PENDING', 'HEARING_SCHEDULED', 'REPORTED_OUT'], 'default' => 'PENDING'],
            'report_file_path'  => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'minutes_file_path' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'recommendations'   => ['type' => 'TEXT', 'null' => true],
            'created_at'        => ['type' => 'DATETIME', 'null' => true],
            'updated_at'        => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('measure_id', 'legis_measures', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('committee_id', 'legis_committees', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('legis_referrals', true);

        // 4. SB Sessions (Regular & Special)
        $this->forge->addField([
            'id'                   => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'session_no'           => ['type' => 'VARCHAR', 'constraint' => 50],
            'session_type'         => ['type' => 'ENUM', 'constraint' => ['REGULAR', 'SPECIAL']],
            'session_date'         => ['type' => 'DATETIME'],
            'venue'                => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'presiding_officer_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'attendance'           => ['type' => 'JSON', 'null' => true],
            'quorum_count'         => ['type' => 'INT', 'constraint' => 3, 'default' => 0],
            'status'               => ['type' => 'ENUM', 'constraint' => ['SCHEDULED', 'ONGOING', 'ADJOURNED'], 'default' => 'SCHEDULED'],
            'active_measure_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'active_vote_context'  => ['type' => 'ENUM', 'constraint' => ['SECOND_READING', 'THIRD_READING', 'VETO_OVERRIDE'], 'null' => true],
            'voting_locked'        => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'minutes_pdf_path'     => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'           => ['type' => 'DATETIME', 'null' => true],
            'updated_at'           => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('legis_sessions', true);

        // 5. Order of Business (Session Agenda)
        $this->forge->addField([
            'id'                => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'session_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'measure_id'        => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'order_section'     => ['type' => 'ENUM', 'constraint' => ['FIRST_READING', 'COMMITTEE_REPORTS', 'UNFINISHED_BUSINESS', 'SECOND_READING', 'THIRD_READING']],
            'sequence_no'       => ['type' => 'INT', 'constraint' => 4, 'default' => 1],
            'floor_action_note' => ['type' => 'TEXT', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addForeignKey('session_id', 'legis_sessions', 'id', 'CASCADE', 'CASCADE');
        $this->forge->addForeignKey('measure_id', 'legis_measures', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('legis_session_agenda', true);

        // 6. Roll-Call Voting Records
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'session_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'measure_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'vote_context'  => ['type' => 'ENUM', 'constraint' => ['SECOND_READING', 'THIRD_READING', 'VETO_OVERRIDE']],
            'councilor_id'  => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'is_tiebreaker' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'vote'          => ['type' => 'ENUM', 'constraint' => ['AYE', 'NAY', 'ABSTAIN', 'ABSENT']],
            'voted_at'      => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['session_id', 'measure_id', 'vote_context', 'councilor_id'], 'uq_legis_vote_cast');
        $this->forge->createTable('legis_votes', true);

        // 7. Immutable Audit Trail
        $this->forge->addField([
            'id'         => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'measure_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'user_id'    => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'action'     => ['type' => 'VARCHAR', 'constraint' => 100],
            'old_status' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
            'new_status' => ['type' => 'VARCHAR', 'constraint' => 50],
            'remarks'    => ['type' => 'TEXT', 'null' => true],
            'created_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey('measure_id');
        $this->forge->createTable('legis_audit_logs', true);

        // 8. Legislative Module Settings
        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'setting_key'   => ['type' => 'VARCHAR', 'constraint' => 80, 'unique' => true],
            'setting_value' => ['type' => 'TEXT', 'null' => true],
            'updated_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('legis_settings', true);

        // 9. Module Permissions
        $this->forge->addField([
            'id'               => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'permission_code'  => ['type' => 'VARCHAR', 'constraint' => 80, 'unique' => true],
            'permission_label' => ['type' => 'VARCHAR', 'constraint' => 150],
            'description'      => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at'       => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('legis_permissions', true);

        $this->forge->addField([
            'id'            => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'role_id'       => ['type' => 'INT', 'constraint' => 11],
            'permission_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'created_at'    => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['role_id', 'permission_id'], 'uq_legis_role_perm');
        $this->forge->addForeignKey('permission_id', 'legis_permissions', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('legis_role_permissions', true);

        $this->seedDefaults();
    }

    public function down()
    {
        foreach ($this->tables as $table) {
            $this->forge->dropTable($table, true);
        }

        $menu = $this->db->table('user_menu')->where('url', 'legislative')->get()->getRowArray();
        if ($menu !== null) {
            $this->db->table('user_access')->where('menu_id', $menu['id'])->delete();
            $this->db->table('user_menu')->where('id', $menu['id'])->delete();
        }

        $category = $this->db->table('user_menu_category')->where('menu_category', 'Sangguniang Bayan')->get()->getRowArray();
        if ($category !== null) {
            $this->db->table('user_access')->where('menu_category_id', $category['id'])->delete();
            $this->db->table('user_menu_category')->where('id', $category['id'])->delete();
        }
    }

    private function seedDefaults(): void
    {
        $now = gmdate('Y-m-d H:i:s');

        $settings = [
            'lgu_name'              => 'Municipality of Paete, Province of Laguna',
            'sanggunian_title'      => 'Office of the Sangguniang Bayan',
            'total_regular_members' => '10',
            'mayor_action_days'     => '10',
            'sp_transmittal_days'   => '3',
            'sb_secretary_name'     => 'Secretary to the Sangguniang Bayan',
            'vice_mayor_name'       => 'Municipal Vice Mayor & Presiding Officer',
            'mayor_name'            => 'Municipal Mayor',
        ];
        foreach ($settings as $key => $value) {
            if ($this->db->table('legis_settings')->where('setting_key', $key)->countAllResults() === 0) {
                $this->db->table('legis_settings')->insert([
                    'setting_key'   => $key,
                    'setting_value' => $value,
                    'updated_at'    => $now,
                ]);
            }
        }

        $permissions = [
            ['legis.dashboard.view', 'View Legislative Dashboard', 'Access SB legislative dashboard, 10-day trackers, and alerts'],
            ['legis.measures.view', 'View Ordinances & Resolutions', 'View drafts, calendared measures, audit trail, and PDFs'],
            ['legis.measures.manage', 'Draft & Edit Measures', 'Create and edit draft ordinances and resolutions'],
            ['legis.measures.calendar', 'Calendar & Transition Measures', 'Calendar readings, advance stages, and generate enacted PDFs'],
            ['legis.committees.view', 'View Committees & Referrals', 'View standing/special committees and referred measures'],
            ['legis.committees.manage', 'Manage Committees & Reports', 'Create committees, refer measures, and upload committee reports'],
            ['legis.sessions.view', 'View SB Sessions & Agenda', 'View session schedules, attendance, and Order of Business'],
            ['legis.sessions.manage', 'Manage SB Sessions & Minutes', 'Create sessions, build agenda, open/adjourn sessions, and generate minutes'],
            ['legis.voting.cast', 'Cast Roll-Call Vote', 'Cast councilor or presiding officer tie-breaker vote during live sessions'],
            ['legis.voting.manage', 'Manage Roll-Call Voting', 'Open/close voting on active measures and record secretary roll-call votes'],
            ['legis.executive.act', 'Executive Action (Mayor / SP)', 'Record Mayor approval/veto and Sangguniang Panlalawigan review'],
            ['legis.settings.manage', 'Manage Legislative Preferences', 'Configure SB member count, quorum, and official signatories'],
            ['legis.permissions.manage', 'Manage Legislative Permissions', 'Assign legislative permissions to user roles'],
        ];

        $permIdsByCode = [];
        foreach ($permissions as [$code, $label, $desc]) {
            $existing = $this->db->table('legis_permissions')->where('permission_code', $code)->get()->getRowArray();
            if ($existing === null) {
                $this->db->table('legis_permissions')->insert([
                    'permission_code'  => $code,
                    'permission_label' => $label,
                    'description'      => $desc,
                    'created_at'       => $now,
                ]);
                $permIdsByCode[$code] = (int) $this->db->insertID();
            } else {
                $permIdsByCode[$code] = (int) $existing['id'];
            }
        }

        // Seed SB roles if not already present
        $roleTemplates = [
            'SB Secretary' => array_keys($permIdsByCode),
            'Presiding Officer' => [
                'legis.dashboard.view', 'legis.measures.view', 'legis.committees.view',
                'legis.sessions.view', 'legis.sessions.manage', 'legis.voting.cast', 'legis.voting.manage',
            ],
            'Councilor' => [
                'legis.dashboard.view', 'legis.measures.view', 'legis.measures.manage',
                'legis.committees.view', 'legis.committees.manage', 'legis.sessions.view', 'legis.voting.cast',
            ],
            'Municipal Mayor' => [
                'legis.dashboard.view', 'legis.measures.view', 'legis.executive.act',
            ],
        ];

        $roleIdsToGrantMenu = [];
        if ($this->db->table('user_role')->where('id', 1)->countAllResults() === 1) {
            $roleIdsToGrantMenu[] = 1;
            foreach ($permIdsByCode as $pid) {
                if ($this->db->table('legis_role_permissions')->where(['role_id' => 1, 'permission_id' => $pid])->countAllResults() === 0) {
                    $this->db->table('legis_role_permissions')->insert([
                        'role_id'       => 1,
                        'permission_id' => $pid,
                        'created_at'    => $now,
                    ]);
                }
            }
        }

        foreach ($roleTemplates as $roleName => $codes) {
            $role = $this->db->table('user_role')->where('role_name', $roleName)->get()->getRowArray();
            if ($role === null) {
                $this->db->table('user_role')->insert(['role_name' => $roleName]);
                $roleId = (int) $this->db->insertID();
            } else {
                $roleId = (int) $role['id'];
            }
            $roleIdsToGrantMenu[] = $roleId;

            foreach ($codes as $code) {
                $pid = $permIdsByCode[$code] ?? null;
                if ($pid !== null && $this->db->table('legis_role_permissions')->where(['role_id' => $roleId, 'permission_id' => $pid])->countAllResults() === 0) {
                    $this->db->table('legis_role_permissions')->insert([
                        'role_id'       => $roleId,
                        'permission_id' => $pid,
                        'created_at'    => $now,
                    ]);
                }
            }
        }

        // Sidebar Menu Registration
        $category = $this->db->table('user_menu_category')->where('menu_category', 'Sangguniang Bayan')->get()->getRowArray();
        if ($category === null) {
            $this->db->table('user_menu_category')->insert(['menu_category' => 'Sangguniang Bayan']);
            $categoryId = (int) $this->db->insertID();
        } else {
            $categoryId = (int) $category['id'];
        }

        $menu = $this->db->table('user_menu')->where('url', 'legislative')->get()->getRowArray();
        if ($menu === null) {
            $this->db->table('user_menu')->insert([
                'menu_category' => $categoryId,
                'title'         => 'Legislative (LIS)',
                'url'           => 'legislative',
                'icon'          => 'book-open',
                'parent'        => 0,
            ]);
            $menuId = (int) $this->db->insertID();
        } else {
            $menuId = (int) $menu['id'];
        }

        foreach (array_unique($roleIdsToGrantMenu) as $rid) {
            if ($this->db->table('user_access')->where(['role_id' => $rid, 'menu_category_id' => $categoryId])->countAllResults() === 0) {
                $this->db->table('user_access')->insert(['role_id' => $rid, 'menu_category_id' => $categoryId]);
            }
            if ($this->db->table('user_access')->where(['role_id' => $rid, 'menu_id' => $menuId])->countAllResults() === 0) {
                $this->db->table('user_access')->insert(['role_id' => $rid, 'menu_id' => $menuId]);
            }
        }
    }
}
