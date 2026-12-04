<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateMisoHelpdeskFoundation extends Migration
{
    private array $tables = [
        'miso_role_permissions',
        'miso_permissions',
        'miso_audit_logs',
        'miso_notifications',
        'miso_settings',
        'miso_service_catalog',
        'miso_public_tracking_tokens',
        'miso_approval_actions',
        'miso_approval_requests',
        'miso_escalation_events',
        'miso_escalation_rules',
        'miso_sla_events',
        'miso_sla_instances',
        'miso_ticket_feedback',
        'miso_ticket_acknowledgments',
        'miso_ticket_resolutions',
        'miso_ticket_diagnostics',
        'miso_ticket_attachments',
        'miso_ticket_comments',
        'miso_ticket_status_history',
        'miso_ticket_assignments',
        'miso_tickets',
        'miso_ticket_sequences',
        'miso_sla_policies',
        'miso_service_calendars',
        'miso_priorities',
        'miso_subcategories',
        'miso_categories',
    ];

    public function up()
    {
        $this->create('miso_categories', [
            'id' => $this->id(),
            'code' => ['type' => 'VARCHAR', 'constraint' => 40],
            'name' => ['type' => 'VARCHAR', 'constraint' => 120],
            'description' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'default_priority_code' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'normal'],
            'requires_approval' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'active' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'sort_order' => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'created_at' => $this->datetime(),
            'updated_at' => $this->datetime(true),
        ], [['active', 'sort_order']], [], [['code']]);

        $this->create('miso_subcategories', [
            'id' => $this->id(),
            'category_id' => $this->refId(),
            'code' => ['type' => 'VARCHAR', 'constraint' => 50],
            'name' => ['type' => 'VARCHAR', 'constraint' => 140],
            'active' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'sort_order' => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'created_at' => $this->datetime(),
        ], [['category_id', 'active']], [['category_id', 'miso_categories', 'id', 'CASCADE']], [['code']]);

        $this->create('miso_priorities', [
            'id' => $this->id(),
            'code' => ['type' => 'VARCHAR', 'constraint' => 30],
            'name' => ['type' => 'VARCHAR', 'constraint' => 60],
            'level_order' => ['type' => 'INT', 'constraint' => 11, 'default' => 2],
            'color_class' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'primary'],
            'response_minutes' => ['type' => 'INT', 'constraint' => 11, 'default' => 240],
            'resolution_minutes' => ['type' => 'INT', 'constraint' => 11, 'default' => 960],
            'active' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
        ], [['active', 'level_order']], [], [['code']]);

        $this->create('miso_service_calendars', [
            'id' => $this->id(),
            'name' => ['type' => 'VARCHAR', 'constraint' => 120],
            'timezone' => ['type' => 'VARCHAR', 'constraint' => 64, 'default' => 'Asia/Manila'],
            'work_days_json' => ['type' => 'TEXT'],
            'work_start_time' => ['type' => 'VARCHAR', 'constraint' => 8, 'default' => '08:00'],
            'work_end_time' => ['type' => 'VARCHAR', 'constraint' => 8, 'default' => '17:00'],
            'holidays_json' => ['type' => 'TEXT', 'null' => true],
            'is_default' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'active' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at' => $this->datetime(),
            'updated_at' => $this->datetime(true),
        ], [['is_default', 'active']]);

        $this->create('miso_sla_policies', [
            'id' => $this->id(),
            'name' => ['type' => 'VARCHAR', 'constraint' => 140],
            'priority_id' => $this->refId(),
            'category_id' => $this->refId(true),
            'calendar_id' => $this->refId(),
            'response_minutes' => ['type' => 'INT', 'constraint' => 11],
            'resolution_minutes' => ['type' => 'INT', 'constraint' => 11],
            'warning_percent' => ['type' => 'INT', 'constraint' => 11, 'default' => 75],
            'escalation_percent' => ['type' => 'INT', 'constraint' => 11, 'default' => 90],
            'pause_on_statuses_json' => ['type' => 'TEXT', 'null' => true],
            'active' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at' => $this->datetime(),
            'updated_at' => $this->datetime(true),
        ], [['priority_id', 'category_id', 'active']], [
            ['priority_id', 'miso_priorities', 'id', 'CASCADE'],
            ['category_id', 'miso_categories', 'id', 'SET NULL'],
            ['calendar_id', 'miso_service_calendars', 'id', 'RESTRICT'],
        ]);

        $this->create('miso_ticket_sequences', [
            'id' => $this->id(),
            'seq_year' => ['type' => 'INT', 'constraint' => 11],
            'last_number' => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'updated_at' => $this->datetime(),
        ], [], [], [['seq_year']]);

        $this->create('miso_tickets', [
            'id' => $this->id(),
            'ticket_number' => ['type' => 'VARCHAR', 'constraint' => 30],
            'tdms_transaction_id' => $this->refId(true),
            'ims_request_id' => $this->refId(true),
            'requester_user_id' => $this->intId(true),
            'requester_name' => ['type' => 'VARCHAR', 'constraint' => 200],
            'requester_position' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'requester_email' => ['type' => 'VARCHAR', 'constraint' => 254, 'null' => true],
            'requester_contact' => ['type' => 'VARCHAR', 'constraint' => 60, 'null' => true],
            'department_id' => $this->intId(true),
            'location' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'service_type' => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'Repair'],
            'service_id' => $this->refId(true),
            'category_id' => $this->refId(true),
            'subcategory_id' => $this->refId(true),
            'priority_id' => $this->refId(true),
            'equipment_id' => $this->refId(true),
            'unregistered_equipment_name' => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true],
            'unregistered_asset_tag' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'unregistered_brand_model' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'unregistered_serial_no' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'subject' => ['type' => 'VARCHAR', 'constraint' => 255],
            'description' => ['type' => 'TEXT'],
            'first_observed_at' => $this->datetime(true),
            'impacted_scope' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'occurrence_type' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'Continuous'],
            'troubleshooting_done' => ['type' => 'TEXT', 'null' => true],
            'requested_assistance' => ['type' => 'TEXT', 'null' => true],
            'impact_level' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'status' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'submitted'],
            'approval_status' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'not_required'],
            'escalation_status' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'none'],
            'sla_status' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'on_track'],
            'assigned_technician_id' => $this->intId(true),
            'reported_at' => $this->datetime(),
            'submitted_at' => $this->datetime(),
            'first_responded_at' => $this->datetime(true),
            'assigned_at' => $this->datetime(true),
            'started_at' => $this->datetime(true),
            'resolved_at' => $this->datetime(true),
            'acknowledged_at' => $this->datetime(true),
            'closed_at' => $this->datetime(true),
            'reopen_count' => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'created_by' => $this->intId(true),
            'updated_by' => $this->intId(true),
            'created_at' => $this->datetime(),
            'updated_at' => $this->datetime(true),
            'deleted_at' => $this->datetime(true),
        ], [
            ['status', 'created_at'],
            ['department_id', 'status'],
            ['assigned_technician_id', 'status'],
            ['priority_id', 'status'],
            ['sla_status', 'status'],
            ['equipment_id'],
        ], [
            ['tdms_transaction_id', 'tdms_transactions', 'id', 'SET NULL'],
            ['ims_request_id', 'ims_service_requests', 'id', 'SET NULL'],
            ['requester_user_id', 'users', 'id', 'SET NULL'],
            ['department_id', 'offices', 'id', 'SET NULL'],
            ['category_id', 'miso_categories', 'id', 'SET NULL'],
            ['subcategory_id', 'miso_subcategories', 'id', 'SET NULL'],
            ['priority_id', 'miso_priorities', 'id', 'SET NULL'],
            ['equipment_id', 'ims_equipment', 'id', 'SET NULL'],
            ['assigned_technician_id', 'users', 'id', 'SET NULL'],
            ['created_by', 'users', 'id', 'SET NULL'],
            ['updated_by', 'users', 'id', 'SET NULL'],
        ], [['ticket_number']]);

        $this->create('miso_ticket_assignments', [
            'id' => $this->id(),
            'ticket_id' => $this->refId(),
            'technician_id' => $this->intId(),
            'assigned_by' => $this->intId(true),
            'is_active' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'notes' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'assigned_at' => $this->datetime(),
            'unassigned_at' => $this->datetime(true),
        ], [['ticket_id', 'is_active'], ['technician_id', 'is_active']], [
            ['ticket_id', 'miso_tickets', 'id', 'CASCADE'],
            ['technician_id', 'users', 'id', 'CASCADE'],
            ['assigned_by', 'users', 'id', 'SET NULL'],
        ]);

        $this->create('miso_ticket_status_history', [
            'id' => $this->id(),
            'ticket_id' => $this->refId(),
            'from_status' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
            'to_status' => ['type' => 'VARCHAR', 'constraint' => 30],
            'reason' => ['type' => 'TEXT', 'null' => true],
            'changed_by' => $this->intId(true),
            'created_at' => $this->datetime(),
        ], [['ticket_id', 'created_at']], [
            ['ticket_id', 'miso_tickets', 'id', 'CASCADE'],
            ['changed_by', 'users', 'id', 'SET NULL'],
        ]);

        $this->create('miso_ticket_comments', [
            'id' => $this->id(),
            'ticket_id' => $this->refId(),
            'author_id' => $this->intId(true),
            'author_name' => ['type' => 'VARCHAR', 'constraint' => 180],
            'is_internal' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'body' => ['type' => 'TEXT'],
            'created_at' => $this->datetime(),
        ], [['ticket_id', 'created_at']], [
            ['ticket_id', 'miso_tickets', 'id', 'CASCADE'],
            ['author_id', 'users', 'id', 'SET NULL'],
        ]);

        $this->create('miso_ticket_attachments', [
            'id' => $this->id(),
            'ticket_id' => $this->refId(),
            'uploaded_by' => $this->intId(true),
            'original_name' => ['type' => 'VARCHAR', 'constraint' => 255],
            'stored_name' => ['type' => 'VARCHAR', 'constraint' => 255],
            'storage_path' => ['type' => 'VARCHAR', 'constraint' => 400],
            'mime_type' => ['type' => 'VARCHAR', 'constraint' => 120],
            'file_size' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'sha256_hash' => ['type' => 'VARCHAR', 'constraint' => 64],
            'is_public_safe' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'created_at' => $this->datetime(),
        ], [['ticket_id', 'created_at']], [
            ['ticket_id', 'miso_tickets', 'id', 'CASCADE'],
            ['uploaded_by', 'users', 'id', 'SET NULL'],
        ]);

        $this->create('miso_ticket_diagnostics', [
            'id' => $this->id(),
            'ticket_id' => $this->refId(),
            'technician_id' => $this->intId(true),
            'cycle_number' => ['type' => 'INT', 'constraint' => 11, 'default' => 1],
            'findings' => ['type' => 'TEXT'],
            'root_cause' => ['type' => 'TEXT', 'null' => true],
            'recommendation' => ['type' => 'TEXT', 'null' => true],
            'estimated_cost' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => '0.00'],
            'diagnosed_at' => $this->datetime(),
            'created_at' => $this->datetime(),
        ], [['ticket_id', 'cycle_number']], [
            ['ticket_id', 'miso_tickets', 'id', 'CASCADE'],
            ['technician_id', 'users', 'id', 'SET NULL'],
        ]);

        $this->create('miso_ticket_resolutions', [
            'id' => $this->id(),
            'ticket_id' => $this->refId(),
            'technician_id' => $this->intId(true),
            'cycle_number' => ['type' => 'INT', 'constraint' => 11, 'default' => 1],
            'work_performed' => ['type' => 'TEXT'],
            'root_cause' => ['type' => 'TEXT', 'null' => true],
            'resolution_classification' => ['type' => 'VARCHAR', 'constraint' => 80, 'default' => 'Repaired'],
            'recommendation' => ['type' => 'TEXT', 'null' => true],
            'actual_cost' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => '0.00'],
            'labor_hours' => ['type' => 'DECIMAL', 'constraint' => '8,2', 'default' => '0.00'],
            'work_started_at' => $this->datetime(true),
            'work_completed_at' => $this->datetime(),
            'created_at' => $this->datetime(),
        ], [['ticket_id', 'cycle_number']], [
            ['ticket_id', 'miso_tickets', 'id', 'CASCADE'],
            ['technician_id', 'users', 'id', 'SET NULL'],
        ]);

        $this->create('miso_ticket_acknowledgments', [
            'id' => $this->id(),
            'ticket_id' => $this->refId(),
            'acknowledged_by' => $this->intId(true),
            'acknowledger_name' => ['type' => 'VARCHAR', 'constraint' => 180],
            'decision' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'accepted'],
            'remarks' => ['type' => 'TEXT', 'null' => true],
            'requestor_signature_path' => ['type' => 'VARCHAR', 'constraint' => 300, 'null' => true],
            'technician_signature_path' => ['type' => 'VARCHAR', 'constraint' => 300, 'null' => true],
            'supervisor_signature_path' => ['type' => 'VARCHAR', 'constraint' => 300, 'null' => true],
            'acknowledged_at' => $this->datetime(),
        ], [['ticket_id', 'acknowledged_at']], [
            ['ticket_id', 'miso_tickets', 'id', 'CASCADE'],
            ['acknowledged_by', 'users', 'id', 'SET NULL'],
        ]);

        $this->create('miso_ticket_feedback', [
            'id' => $this->id(),
            'ticket_id' => $this->refId(),
            'submitted_by' => $this->intId(true),
            'responsiveness_rating' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 5],
            'resolution_rating' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 5],
            'professionalism_rating' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 5],
            'overall_rating' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 5],
            'comments' => ['type' => 'TEXT', 'null' => true],
            'followup_action' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'reviewed_by' => $this->intId(true),
            'reviewed_at' => $this->datetime(true),
            'created_at' => $this->datetime(),
        ], [['overall_rating']], [
            ['ticket_id', 'miso_tickets', 'id', 'CASCADE'],
            ['submitted_by', 'users', 'id', 'SET NULL'],
            ['reviewed_by', 'users', 'id', 'SET NULL'],
        ], [['ticket_id']]);

        $this->create('miso_sla_instances', [
            'id' => $this->id(),
            'ticket_id' => $this->refId(),
            'sla_policy_id' => $this->refId(),
            'response_due_at' => $this->datetime(),
            'resolution_due_at' => $this->datetime(),
            'original_resolution_due_at' => $this->datetime(),
            'paused_at' => $this->datetime(true),
            'total_paused_minutes' => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'elapsed_response_minutes' => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'elapsed_resolution_minutes' => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'response_met' => ['type' => 'TINYINT', 'constraint' => 1, 'null' => true],
            'resolution_met' => ['type' => 'TINYINT', 'constraint' => 1, 'null' => true],
            'breached_at' => $this->datetime(true),
            'last_evaluated_at' => $this->datetime(true),
        ], [['resolution_due_at', 'breached_at']], [
            ['ticket_id', 'miso_tickets', 'id', 'CASCADE'],
            ['sla_policy_id', 'miso_sla_policies', 'id', 'RESTRICT'],
        ], [['ticket_id']]);

        $this->create('miso_sla_events', [
            'id' => $this->id(),
            'sla_instance_id' => $this->refId(),
            'ticket_id' => $this->refId(),
            'event_type' => ['type' => 'VARCHAR', 'constraint' => 30],
            'details_json' => ['type' => 'TEXT', 'null' => true],
            'actor_id' => $this->intId(true),
            'created_at' => $this->datetime(),
        ], [['ticket_id', 'event_type', 'created_at']], [
            ['sla_instance_id', 'miso_sla_instances', 'id', 'CASCADE'],
            ['ticket_id', 'miso_tickets', 'id', 'CASCADE'],
            ['actor_id', 'users', 'id', 'SET NULL'],
        ]);

        $this->create('miso_escalation_rules', [
            'id' => $this->id(),
            'name' => ['type' => 'VARCHAR', 'constraint' => 140],
            'priority_id' => $this->refId(true),
            'trigger_type' => ['type' => 'VARCHAR', 'constraint' => 30],
            'threshold_percent' => ['type' => 'INT', 'constraint' => 11, 'default' => 90],
            'escalate_to_role_id' => $this->intId(true),
            'escalate_to_user_id' => $this->intId(true),
            'notify_email' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'active' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
        ], [['trigger_type', 'active']], [
            ['priority_id', 'miso_priorities', 'id', 'SET NULL'],
            ['escalate_to_role_id', 'user_role', 'id', 'SET NULL'],
            ['escalate_to_user_id', 'users', 'id', 'SET NULL'],
        ]);

        $this->create('miso_escalation_events', [
            'id' => $this->id(),
            'ticket_id' => $this->refId(),
            'rule_id' => $this->refId(true),
            'escalation_level' => ['type' => 'INT', 'constraint' => 11, 'default' => 1],
            'notified_user_id' => $this->intId(true),
            'notes' => ['type' => 'TEXT', 'null' => true],
            'created_at' => $this->datetime(),
        ], [['ticket_id', 'created_at']], [
            ['ticket_id', 'miso_tickets', 'id', 'CASCADE'],
            ['rule_id', 'miso_escalation_rules', 'id', 'SET NULL'],
            ['notified_user_id', 'users', 'id', 'SET NULL'],
        ]);

        $this->create('miso_approval_requests', [
            'id' => $this->id(),
            'ticket_id' => $this->refId(),
            'request_type' => ['type' => 'VARCHAR', 'constraint' => 40],
            'title' => ['type' => 'VARCHAR', 'constraint' => 180],
            'justification' => ['type' => 'TEXT'],
            'estimated_amount' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => '0.00'],
            'authority_limit' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'null' => true],
            'status' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'pending'],
            'requested_by' => $this->intId(true),
            'required_role_id' => $this->intId(true),
            'decided_by' => $this->intId(true),
            'decided_at' => $this->datetime(true),
            'remarks' => ['type' => 'TEXT', 'null' => true],
            'created_at' => $this->datetime(),
        ], [['ticket_id', 'status'], ['status', 'created_at']], [
            ['ticket_id', 'miso_tickets', 'id', 'CASCADE'],
            ['requested_by', 'users', 'id', 'SET NULL'],
            ['required_role_id', 'user_role', 'id', 'SET NULL'],
            ['decided_by', 'users', 'id', 'SET NULL'],
        ]);

        $this->create('miso_approval_actions', [
            'id' => $this->id(),
            'approval_request_id' => $this->refId(),
            'actor_id' => $this->intId(true),
            'decision' => ['type' => 'VARCHAR', 'constraint' => 30],
            'remarks' => ['type' => 'TEXT', 'null' => true],
            'created_at' => $this->datetime(),
        ], [['approval_request_id', 'created_at']], [
            ['approval_request_id', 'miso_approval_requests', 'id', 'CASCADE'],
            ['actor_id', 'users', 'id', 'SET NULL'],
        ]);

        $this->create('miso_public_tracking_tokens', [
            'id' => $this->id(),
            'ticket_id' => $this->refId(),
            'token_hash' => ['type' => 'VARCHAR', 'constraint' => 64],
            'expires_at' => $this->datetime(),
            'revoked_at' => $this->datetime(true),
            'created_by' => $this->intId(true),
            'created_at' => $this->datetime(),
        ], [['ticket_id', 'expires_at']], [
            ['ticket_id', 'miso_tickets', 'id', 'CASCADE'],
            ['created_by', 'users', 'id', 'SET NULL'],
        ], [['token_hash']]);

        $this->create('miso_service_catalog', [
            'id' => $this->id(),
            'code' => ['type' => 'VARCHAR', 'constraint' => 50],
            'name' => ['type' => 'VARCHAR', 'constraint' => 150],
            'category_id' => $this->refId(true),
            'description' => ['type' => 'TEXT', 'null' => true],
            'default_priority_id' => $this->refId(true),
            'estimated_sla_text' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'is_public' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'active' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'sort_order' => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'created_at' => $this->datetime(),
        ], [['active', 'is_public', 'sort_order']], [
            ['category_id', 'miso_categories', 'id', 'SET NULL'],
            ['default_priority_id', 'miso_priorities', 'id', 'SET NULL'],
        ], [['code']]);

        $this->create('miso_settings', [
            'id' => $this->id(),
            'setting_key' => ['type' => 'VARCHAR', 'constraint' => 80],
            'setting_value' => ['type' => 'TEXT', 'null' => true],
            'updated_by' => $this->intId(true),
            'updated_at' => $this->datetime(true),
        ], [], [['updated_by', 'users', 'id', 'SET NULL']], [['setting_key']]);

        $this->create('miso_notifications', [
            'id' => $this->id(),
            'ticket_id' => $this->refId(true),
            'event_key' => ['type' => 'VARCHAR', 'constraint' => 60],
            'recipient_user_id' => $this->intId(true),
            'recipient_email' => ['type' => 'VARCHAR', 'constraint' => 254, 'null' => true],
            'channel' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'in_app'],
            'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'sent'],
            'dedupe_key' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'error_message' => ['type' => 'TEXT', 'null' => true],
            'sent_at' => $this->datetime(true),
            'created_at' => $this->datetime(),
        ], [['ticket_id', 'event_key'], ['status', 'created_at']], [
            ['ticket_id', 'miso_tickets', 'id', 'CASCADE'],
            ['recipient_user_id', 'users', 'id', 'SET NULL'],
        ], [['dedupe_key']]);

        $this->create('miso_audit_logs', [
            'id' => $this->id(),
            'actor_id' => $this->intId(true),
            'action' => ['type' => 'VARCHAR', 'constraint' => 80],
            'target_type' => ['type' => 'VARCHAR', 'constraint' => 50],
            'target_id' => $this->refId(true),
            'old_values_json' => ['type' => 'TEXT', 'null' => true],
            'new_values_json' => ['type' => 'TEXT', 'null' => true],
            'ip_address' => ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true],
            'created_at' => $this->datetime(),
        ], [['target_type', 'target_id', 'created_at'], ['actor_id', 'created_at']], [
            ['actor_id', 'users', 'id', 'SET NULL'],
        ]);

        $this->create('miso_permissions', [
            'id' => $this->id(),
            'permission_code' => ['type' => 'VARCHAR', 'constraint' => 100],
            'permission_label' => ['type' => 'VARCHAR', 'constraint' => 180],
        ], [], [], [['permission_code']]);

        $this->create('miso_role_permissions', [
            'role_id' => $this->intId(),
            'permission_id' => $this->refId(),
            'created_at' => $this->datetime(),
        ], [['permission_id']], [
            ['role_id', 'user_role', 'id', 'CASCADE'],
            ['permission_id', 'miso_permissions', 'id', 'CASCADE'],
        ], [['role_id', 'permission_id']]);

        $permissions = [
            'miso.dashboard.view' => 'View MISO Admin & Supervisor Dashboard',
            'miso.portal.view' => 'Access Employee Self-Service Dashboard & Portal',
            'miso.ticket.create' => 'Submit maintenance and repair tickets',
            'miso.ticket.view_own' => 'View own submitted tickets',
            'miso.ticket.view_office' => 'View tickets within own department/office',
            'miso.ticket.view_all' => 'View all MISO helpdesk tickets',
            'miso.ticket.edit' => 'Edit ticket details and classifications',
            'miso.ticket.assign' => 'Assign and reassign technicians',
            'miso.ticket.change_priority' => 'Change ticket priority and SLA policy',
            'miso.ticket.resolve' => 'Record diagnostics, work performed, and resolve tickets',
            'miso.ticket.acknowledge' => 'Acknowledge and rate completed service',
            'miso.ticket.close' => 'Close or administratively close tickets',
            'miso.ticket.reopen' => 'Reopen resolved or closed tickets',
            'miso.ticket.cancel' => 'Cancel tickets with audit reason',
            'miso.ticket.escalate' => 'Escalate tickets to MISO Supervisor',
            'miso.approval.review' => 'Review and decide supervisory approval requests',
            'miso.sla.manage' => 'Configure SLA policies, calendars, and escalations',
            'miso.asset.manage' => 'Manage IT assets, components, and QR tags',
            'miso.parts.manage' => 'Reserve and issue spare parts and record repair costs',
            'miso.maintenance.manage' => 'Manage preventive maintenance plans and work orders',
            'miso.network.manage' => 'Log network incidents and remote support sessions',
            'miso.knowledge.manage' => 'Author and publish knowledge base articles',
            'miso.reports.view_all' => 'View analytics and export MISO reports',
            'miso.settings.manage' => 'Manage MISO module settings and service catalog',
            'miso.audit.view' => 'View MISO security and transaction audit logs',
        ];

        foreach ($permissions as $code => $label) {
            $this->db->table('miso_permissions')->ignore(true)->insert([
                'permission_code' => $code,
                'permission_label' => $label,
            ]);
        }

        // Seed operational roles if missing & grant default permissions
        $rolesToSeed = [
            'MISO Supervisor',
            'MISO Technician',
            'Department Head / Approver',
            'Department Employee',
        ];
        foreach ($rolesToSeed as $roleName) {
            if ($this->db->table('user_role')->where('role_name', $roleName)->countAllResults() === 0) {
                $this->db->table('user_role')->insert(['role_name' => $roleName]);
            }
        }

        $permRows = $this->db->table('miso_permissions')->get()->getResultArray();
        $permMap = [];
        foreach ($permRows as $r) {
            $permMap[$r['permission_code']] = (int) $r['id'];
        }

        // Admin (role_id = 1) gets all permissions
        if ($this->db->table('user_role')->where('id', 1)->countAllResults() === 1) {
            $this->grantPermissions(1, array_values($permMap));
        }

        $roleGrants = [
            'MISO Supervisor' => array_keys(array_diff_key($permMap, ['miso.settings.manage' => true])),
            'MISO Technician' => [
                'miso.dashboard.view', 'miso.portal.view', 'miso.ticket.create', 'miso.ticket.view_own',
                'miso.ticket.view_all', 'miso.ticket.edit', 'miso.ticket.resolve', 'miso.parts.manage',
                'miso.maintenance.manage', 'miso.network.manage', 'miso.asset.manage', 'miso.reports.view_all',
            ],
            'Department Head / Approver' => [
                'miso.portal.view', 'miso.ticket.create', 'miso.ticket.view_own', 'miso.ticket.view_office',
                'miso.ticket.acknowledge', 'miso.ticket.reopen', 'miso.approval.review',
            ],
            'Department Employee' => [
                'miso.portal.view', 'miso.ticket.create', 'miso.ticket.view_own',
                'miso.ticket.acknowledge', 'miso.ticket.reopen',
            ],
        ];

        foreach ($roleGrants as $roleName => $codes) {
            $roleRow = $this->db->table('user_role')->where('role_name', $roleName)->get()->getRowArray();
            if ($roleRow !== null) {
                $ids = array_values(array_filter(array_map(static fn ($c) => $permMap[$c] ?? null, $codes)));
                $this->grantPermissions((int) $roleRow['id'], $ids);
            }
        }

        // Register sidebar category & menus under Information Management
        $category = $this->db->table('user_menu_category')->where('menu_category', 'Information Management')->get()->getRowArray();
        if ($category === null) {
            $this->db->table('user_menu_category')->insert(['menu_category' => 'Information Management']);
            $categoryId = (int) $this->db->insertID();
        } else {
            $categoryId = (int) $category['id'];
        }

        $menus = [
            ['title' => 'MISO Helpdesk', 'url' => 'miso/dashboard', 'icon' => 'headphones'],
            ['title' => 'My IT Requests', 'url' => 'miso/my-dashboard', 'icon' => 'life-buoy'],
        ];
        foreach ($menus as $m) {
            $existing = $this->db->table('user_menu')->where('url', $m['url'])->get()->getRowArray();
            if ($existing === null) {
                $this->db->table('user_menu')->insert([
                    'menu_category' => $categoryId,
                    'title' => $m['title'],
                    'url' => $m['url'],
                    'icon' => $m['icon'],
                    'parent' => 0,
                ]);
                $menuId = (int) $this->db->insertID();
            } else {
                $menuId = (int) $existing['id'];
            }

            if ($this->db->table('user_role')->where('id', 1)->countAllResults() === 1) {
                if ($this->db->table('user_access')->where(['role_id' => 1, 'menu_category_id' => $categoryId])->countAllResults() === 0) {
                    $this->db->table('user_access')->insert(['role_id' => 1, 'menu_category_id' => $categoryId]);
                }
                if ($this->db->table('user_access')->where(['role_id' => 1, 'menu_id' => $menuId])->countAllResults() === 0) {
                    $this->db->table('user_access')->insert(['role_id' => 1, 'menu_id' => $menuId]);
                }
            }
        }
    }

    public function down()
    {
        foreach ($this->tables as $table) {
            $this->forge->dropTable($table, true);
        }

        foreach (['miso/dashboard', 'miso/my-dashboard'] as $url) {
            $menu = $this->db->table('user_menu')->where('url', $url)->get()->getRowArray();
            if ($menu !== null) {
                $this->db->table('user_access')->where('menu_id', $menu['id'])->delete();
                $this->db->table('user_menu')->where('id', $menu['id'])->delete();
            }
        }
    }

    private function grantPermissions(int $roleId, array $permissionIds): void
    {
        $now = gmdate('Y-m-d H:i:s');
        foreach ($permissionIds as $pid) {
            $this->db->table('miso_role_permissions')->ignore(true)->insert([
                'role_id' => $roleId,
                'permission_id' => (int) $pid,
                'created_at' => $now,
            ]);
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
