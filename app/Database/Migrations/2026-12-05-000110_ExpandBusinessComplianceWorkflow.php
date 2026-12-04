<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Post-issuance inspection, multi-department JIT findings, compliance notices, and enforcement workflow. */
class ExpandBusinessComplianceWorkflow extends Migration
{
    public function up()
    {
        $options = $this->db->DBDriver === 'MySQLi'
            ? ['ENGINE' => 'InnoDB', 'CHARACTER SET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']
            : [];

        // 1. Extend business_establishments with compliance & permit status tracking
        if ($this->db->tableExists('business_establishments')) {
            $columns = [];
            if (! $this->db->fieldExists('risk_level', 'business_establishments')) {
                $columns['risk_level'] = ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'low', 'after' => 'valid_until'];
            }
            if (! $this->db->fieldExists('compliance_status', 'business_establishments')) {
                $columns['compliance_status'] = ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'NONE', 'after' => 'risk_level'];
            }
            if (! $this->db->fieldExists('permit_status', 'business_establishments')) {
                $columns['permit_status'] = ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'ACTIVE', 'after' => 'compliance_status'];
            }
            if (! $this->db->fieldExists('has_renewal_hold', 'business_establishments')) {
                $columns['has_renewal_hold'] = ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0, 'after' => 'permit_status'];
            }
            if (! $this->db->fieldExists('last_inspected_at', 'business_establishments')) {
                $columns['last_inspected_at'] = ['type' => 'DATETIME', 'null' => true, 'after' => 'has_renewal_hold'];
            }
            if (! $this->db->fieldExists('next_audit_due_at', 'business_establishments')) {
                $columns['next_audit_due_at'] = ['type' => 'DATE', 'null' => true, 'after' => 'last_inspected_at'];
            }
            if ($columns !== []) {
                $this->forge->addColumn('business_establishments', $columns);
            }
        }

        // 2. Inspection orders
        if (! $this->db->tableExists('business_inspection_orders')) {
            $this->forge->addField([
                'id' => $this->id(),
                'order_no' => ['type' => 'VARCHAR', 'constraint' => 40],
                'establishment_id' => $this->refId(),
                'trigger_type' => ['type' => 'VARCHAR', 'constraint' => 30], // POST_AUDIT, PERIODIC_RISK, COMPLAINT_ADHOC, REINSPECTION
                'status' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'QUEUED'], // QUEUED, IN_PROGRESS, COMPLETED, CANCELLED
                'scheduled_date' => ['type' => 'DATE', 'null' => true],
                'assigned_team_json' => ['type' => 'TEXT', 'null' => true],
                'complaint_source' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'remarks' => ['type' => 'TEXT', 'null' => true],
                'parent_order_id' => $this->refId(true),
                'created_by' => $this->userId(true),
                'created_at' => $this->datetime(),
                'updated_at' => $this->datetime(true),
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['order_no'], 'uq_bio_order_no');
            $this->forge->addKey(['establishment_id', 'status']);
            $this->forge->addKey(['trigger_type', 'scheduled_date']);
            $this->forge->addForeignKey('establishment_id', 'business_establishments', 'id', 'CASCADE', 'CASCADE');
            $this->forge->addForeignKey('created_by', 'users', 'id', 'SET NULL', 'CASCADE');
            $this->forge->createTable('business_inspection_orders', true, $options);
        }

        // 3. Per-department JIT inspection execution & head verification
        if (! $this->db->tableExists('business_inspection_departments')) {
            $this->forge->addField([
                'id' => $this->id(),
                'order_id' => $this->refId(),
                'office_code' => ['type' => 'VARCHAR', 'constraint' => 30], // BPLO, SANITATION, ENGINEERING, ZONING, MENRO, BFP
                'inspector_user_id' => $this->userId(true),
                'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'PENDING'], // PENDING, SUBMITTED, VERIFIED
                'overall_result' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true], // COMPLIANT, NON_COMPLIANT
                'actual_line_of_business' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
                'actual_floor_area' => ['type' => 'DECIMAL', 'constraint' => '10,2', 'null' => true],
                'actual_employees' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
                'remarks' => ['type' => 'TEXT', 'null' => true],
                'inspector_signature_path' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'rep_name' => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true],
                'rep_signature_path' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'submitted_at' => $this->datetime(true),
                'verified_by' => $this->userId(true),
                'verified_at' => $this->datetime(true),
                'created_at' => $this->datetime(),
                'updated_at' => $this->datetime(true),
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['order_id', 'office_code'], 'uq_bid_order_office');
            $this->forge->addKey(['office_code', 'status']);
            $this->forge->addForeignKey('order_id', 'business_inspection_orders', 'id', 'CASCADE', 'CASCADE');
            $this->forge->addForeignKey('inspector_user_id', 'users', 'id', 'SET NULL', 'CASCADE');
            $this->forge->addForeignKey('verified_by', 'users', 'id', 'SET NULL', 'CASCADE');
            $this->forge->createTable('business_inspection_departments', true, $options);
        }

        // 4. Checklist findings & geotagged photo evidence
        if (! $this->db->tableExists('business_inspection_findings')) {
            $this->forge->addField([
                'id' => $this->id(),
                'department_inspection_id' => $this->refId(),
                'checklist_item' => ['type' => 'VARCHAR', 'constraint' => 255],
                'result' => ['type' => 'VARCHAR', 'constraint' => 15], // PASSED, FAILED, NA
                'violation_code' => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
                'ordinance_reference' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'finding_description' => ['type' => 'TEXT', 'null' => true],
                'photo_path' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'latitude' => ['type' => 'DECIMAL', 'constraint' => '10,7', 'null' => true],
                'longitude' => ['type' => 'DECIMAL', 'constraint' => '10,7', 'null' => true],
                'created_at' => $this->datetime(),
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['department_inspection_id', 'result']);
            $this->forge->addForeignKey('department_inspection_id', 'business_inspection_departments', 'id', 'CASCADE', 'CASCADE');
            $this->forge->createTable('business_inspection_findings', true, $options);
        }

        // 5. Compliance notices & regulatory issuances
        if (! $this->db->tableExists('business_compliance_notices')) {
            $this->forge->addField([
                'id' => $this->id(),
                'notice_control_no' => ['type' => 'VARCHAR', 'constraint' => 50],
                'establishment_id' => $this->refId(),
                'inspection_order_id' => $this->refId(true),
                'parent_notice_id' => $this->refId(true),
                'template_id' => $this->refId(true),
                'notice_type' => ['type' => 'VARCHAR', 'constraint' => 30], // INSPECTION_REPORT, NTC, NOV, SCO, CLOSURE, CLEARANCE, LIFTING
                'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'ISSUED'], // DRAFT, ISSUED, OVERDUE, COMPLIED, ESCALATED, LIFTED, CANCELLED
                'issue_date' => ['type' => 'DATE'],
                'cure_period_days' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'null' => true],
                'cure_deadline_date' => ['type' => 'DATE', 'null' => true],
                'fine_amount' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => '0.00'],
                'top_number' => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
                'or_number' => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
                'or_date' => ['type' => 'DATE', 'null' => true],
                'hearing_date' => ['type' => 'DATE', 'null' => true],
                'hearing_time' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
                'hearing_venue' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'closure_action' => ['type' => 'VARCHAR', 'constraint' => 20, 'null' => true], // SUSPENDED, REVOKED
                'qr_token' => ['type' => 'CHAR', 'constraint' => 32],
                'rendered_html' => ['type' => 'MEDIUMTEXT', 'null' => true],
                'rendered_css' => ['type' => 'MEDIUMTEXT', 'null' => true],
                'pdf_path' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'signatory_name' => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true],
                'approved_by' => $this->userId(true),
                'approved_at' => $this->datetime(true),
                'reminder_sent_at' => $this->datetime(true),
                'created_by' => $this->userId(true),
                'created_at' => $this->datetime(),
                'updated_at' => $this->datetime(true),
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['notice_control_no'], 'uq_bcn_control_no');
            $this->forge->addUniqueKey(['qr_token'], 'uq_bcn_qr_token');
            $this->forge->addKey(['establishment_id', 'notice_type', 'status']);
            $this->forge->addKey(['status', 'cure_deadline_date']);
            $this->forge->addForeignKey('establishment_id', 'business_establishments', 'id', 'CASCADE', 'CASCADE');
            $this->forge->addForeignKey('inspection_order_id', 'business_inspection_orders', 'id', 'SET NULL', 'CASCADE');
            $this->forge->addForeignKey('approved_by', 'users', 'id', 'SET NULL', 'CASCADE');
            $this->forge->addForeignKey('created_by', 'users', 'id', 'SET NULL', 'CASCADE');
            $this->forge->createTable('business_compliance_notices', true, $options);
        }

        // 6. Notice service, execution & unsealing logs
        if (! $this->db->tableExists('business_notice_service_logs')) {
            $this->forge->addField([
                'id' => $this->id(),
                'notice_id' => $this->refId(),
                'action_type' => ['type' => 'VARCHAR', 'constraint' => 30], // SERVED, EXECUTED, UNSEALED, EMAILED, SMS_REMINDER
                'served_by' => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true],
                'received_by' => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true],
                'receiver_relation' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
                'pnp_witness' => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true],
                'barangay_witness' => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true],
                'remarks' => ['type' => 'TEXT', 'null' => true],
                'action_at' => $this->datetime(),
                'created_at' => $this->datetime(),
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['notice_id', 'action_type']);
            $this->forge->addForeignKey('notice_id', 'business_compliance_notices', 'id', 'CASCADE', 'CASCADE');
            $this->forge->createTable('business_notice_service_logs', true, $options);
        }

        // 7. Proof of compliance submissions
        if (! $this->db->tableExists('business_compliance_submissions')) {
            $this->forge->addField([
                'id' => $this->id(),
                'notice_id' => $this->refId(),
                'establishment_id' => $this->refId(),
                'submission_notes' => ['type' => 'TEXT'],
                'attachment_paths_json' => ['type' => 'TEXT', 'null' => true],
                'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'PENDING_REVIEW'], // PENDING_REVIEW, ACCEPTED, REJECTED
                'reviewed_by' => $this->userId(true),
                'reviewed_at' => $this->datetime(true),
                'review_notes' => ['type' => 'TEXT', 'null' => true],
                'created_by' => $this->userId(true),
                'created_at' => $this->datetime(),
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey(['notice_id', 'status']);
            $this->forge->addForeignKey('notice_id', 'business_compliance_notices', 'id', 'CASCADE', 'CASCADE');
            $this->forge->addForeignKey('establishment_id', 'business_establishments', 'id', 'CASCADE', 'CASCADE');
            $this->forge->addForeignKey('reviewed_by', 'users', 'id', 'SET NULL', 'CASCADE');
            $this->forge->addForeignKey('created_by', 'users', 'id', 'SET NULL', 'CASCADE');
            $this->forge->createTable('business_compliance_submissions', true, $options);
        }

        // 8. Seed granular permissions
        if ($this->db->tableExists('business_permissions')) {
            $permissions = [
                'inspections.view' => 'View post-issuance inspection orders and JIT findings',
                'inspections.manage' => 'Queue inspections and record field inspection findings',
                'inspections.verify' => 'Verify and lock department inspection findings (Dept Head)',
                'notices.approve' => 'Approve and issue official compliance notices and resolutions',
                'compliance.verify' => 'Review compliance proof submissions and clear findings',
                'enforcement.execute' => 'Record Closure Order execution and Unsealing returns',
            ];
            $hasRole1 = $this->db->tableExists('user_role') && $this->db->table('user_role')->where('id', 1)->countAllResults() > 0;
            foreach ($permissions as $code => $description) {
                $existing = $this->db->table('business_permissions')->where('permission_code', $code)->get()->getRowArray();
                if ($existing === null) {
                    $this->db->table('business_permissions')->insert([
                        'permission_code' => $code,
                        'description' => $description,
                    ]);
                    $permissionId = (int) $this->db->insertID();
                } else {
                    $permissionId = (int) $existing['id'];
                }

                if ($hasRole1) {
                    $hasGrant = $this->db->table('business_role_permissions')
                        ->where(['role_id' => 1, 'permission_id' => $permissionId])
                        ->countAllResults() > 0;
                    if (! $hasGrant) {
                        $this->db->table('business_role_permissions')->insert([
                            'role_id' => 1,
                            'permission_id' => $permissionId,
                            'created_at' => gmdate('Y-m-d H:i:s'),
                        ]);
                    }
                }
            }
        }
    }

    public function down()
    {
        foreach ([
            'business_compliance_submissions',
            'business_notice_service_logs',
            'business_compliance_notices',
            'business_inspection_findings',
            'business_inspection_departments',
            'business_inspection_orders',
        ] as $table) {
            if ($this->db->tableExists($table)) {
                $this->forge->dropTable($table, true);
            }
        }

        if ($this->db->tableExists('business_establishments')) {
            foreach (['next_audit_due_at', 'last_inspected_at', 'has_renewal_hold', 'permit_status', 'compliance_status', 'risk_level'] as $col) {
                if ($this->db->fieldExists($col, 'business_establishments')) {
                    $this->forge->dropColumn('business_establishments', $col);
                }
            }
        }

        if ($this->db->tableExists('business_permissions')) {
            $codes = ['inspections.view', 'inspections.manage', 'inspections.verify', 'notices.approve', 'compliance.verify', 'enforcement.execute'];
            $rows = $this->db->table('business_permissions')->whereIn('permission_code', $codes)->get()->getResultArray();
            $ids = array_map(static fn ($r) => (int) $r['id'], $rows);
            if ($ids !== [] && $this->db->tableExists('business_role_permissions')) {
                $this->db->table('business_role_permissions')->whereIn('permission_id', $ids)->delete();
            }
            $this->db->table('business_permissions')->whereIn('permission_code', $codes)->delete();
        }
    }

    private function id(): array { return ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true]; }
    private function refId(bool $nullable = false): array { return ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => $nullable]; }
    private function userId(bool $nullable = false): array { return ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => $nullable]; }
    private function datetime(bool $nullable = false): array { return ['type' => 'DATETIME', 'null' => $nullable]; }
}
