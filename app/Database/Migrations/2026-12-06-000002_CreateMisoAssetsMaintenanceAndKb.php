<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateMisoAssetsMaintenanceAndKb extends Migration
{
    private array $tables = [
        'miso_knowledge_revisions',
        'miso_knowledge_articles',
        'miso_ticket_costs',
        'miso_parts_reservations',
        'miso_remote_sessions',
        'miso_network_incidents',
        'miso_maintenance_results',
        'miso_maintenance_work_orders',
        'miso_maintenance_checklists',
        'miso_maintenance_plans',
        'miso_asset_service_history',
        'miso_asset_components',
        'miso_asset_categories',
    ];

    public function up()
    {
        $this->create('miso_asset_categories', [
            'id' => $this->id(),
            'code' => ['type' => 'VARCHAR', 'constraint' => 40],
            'name' => ['type' => 'VARCHAR', 'constraint' => 120],
            'default_pm_days' => ['type' => 'INT', 'constraint' => 11, 'default' => 90],
            'active' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
        ], [['active']], [], [['code']]);

        // Additively extend ims_equipment without duplicating master asset registry
        if ($this->db->tableExists('ims_equipment')) {
            $newCols = [];
            if (! $this->db->fieldExists('qr_token', 'ims_equipment')) {
                $newCols['qr_token'] = ['type' => 'VARCHAR', 'constraint' => 64, 'null' => true];
            }
            if (! $this->db->fieldExists('ip_address', 'ims_equipment')) {
                $newCols['ip_address'] = ['type' => 'VARCHAR', 'constraint' => 45, 'null' => true];
            }
            if (! $this->db->fieldExists('mac_address', 'ims_equipment')) {
                $newCols['mac_address'] = ['type' => 'VARCHAR', 'constraint' => 32, 'null' => true];
            }
            if (! $this->db->fieldExists('physical_location', 'ims_equipment')) {
                $newCols['physical_location'] = ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true];
            }
            if (! $this->db->fieldExists('linked_property_ref', 'ims_equipment')) {
                $newCols['linked_property_ref'] = ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true];
            }
            if ($newCols !== []) {
                $this->forge->addColumn('ims_equipment', $newCols);
            }
        }

        $this->create('miso_asset_components', [
            'id' => $this->id(),
            'equipment_id' => $this->refId(),
            'ticket_id' => $this->refId(true),
            'component_name' => ['type' => 'VARCHAR', 'constraint' => 160],
            'serial_number' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'action_type' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'installed'],
            'cost' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => '0.00'],
            'installed_at' => $this->datetime(),
            'notes' => ['type' => 'TEXT', 'null' => true],
            'created_by' => $this->intId(true),
        ], [['equipment_id', 'installed_at']], [
            ['equipment_id', 'ims_equipment', 'id', 'CASCADE'],
            ['ticket_id', 'miso_tickets', 'id', 'SET NULL'],
            ['created_by', 'users', 'id', 'SET NULL'],
        ]);

        $this->create('miso_maintenance_plans', [
            'id' => $this->id(),
            'plan_code' => ['type' => 'VARCHAR', 'constraint' => 40],
            'title' => ['type' => 'VARCHAR', 'constraint' => 180],
            'frequency' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'quarterly'],
            'asset_category_id' => $this->refId(true),
            'equipment_id' => $this->refId(true),
            'assigned_technician_id' => $this->intId(true),
            'next_run_date' => ['type' => 'DATE'],
            'last_run_date' => ['type' => 'DATE', 'null' => true],
            'active' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_by' => $this->intId(true),
            'created_at' => $this->datetime(),
            'updated_at' => $this->datetime(true),
        ], [['active', 'next_run_date']], [
            ['asset_category_id', 'miso_asset_categories', 'id', 'SET NULL'],
            ['equipment_id', 'ims_equipment', 'id', 'SET NULL'],
            ['assigned_technician_id', 'users', 'id', 'SET NULL'],
            ['created_by', 'users', 'id', 'SET NULL'],
        ], [['plan_code']]);

        $this->create('miso_maintenance_checklists', [
            'id' => $this->id(),
            'plan_id' => $this->refId(),
            'item_order' => ['type' => 'INT', 'constraint' => 11, 'default' => 1],
            'task_title' => ['type' => 'VARCHAR', 'constraint' => 200],
            'criteria' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'is_required' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
        ], [['plan_id', 'item_order']], [
            ['plan_id', 'miso_maintenance_plans', 'id', 'CASCADE'],
        ]);

        $this->create('miso_maintenance_work_orders', [
            'id' => $this->id(),
            'work_order_no' => ['type' => 'VARCHAR', 'constraint' => 40],
            'plan_id' => $this->refId(true),
            'equipment_id' => $this->refId(true),
            'technician_id' => $this->intId(true),
            'due_date' => ['type' => 'DATE'],
            'completed_at' => $this->datetime(true),
            'status' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'scheduled'],
            'summary' => ['type' => 'TEXT', 'null' => true],
            'created_at' => $this->datetime(),
        ], [['status', 'due_date'], ['equipment_id', 'status']], [
            ['plan_id', 'miso_maintenance_plans', 'id', 'SET NULL'],
            ['equipment_id', 'ims_equipment', 'id', 'SET NULL'],
            ['technician_id', 'users', 'id', 'SET NULL'],
        ], [['work_order_no']]);

        $this->create('miso_maintenance_results', [
            'id' => $this->id(),
            'work_order_id' => $this->refId(),
            'checklist_id' => $this->refId(true),
            'task_title' => ['type' => 'VARCHAR', 'constraint' => 200],
            'passed' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'remarks' => ['type' => 'TEXT', 'null' => true],
            'checked_by' => $this->intId(true),
            'checked_at' => $this->datetime(),
        ], [['work_order_id']], [
            ['work_order_id', 'miso_maintenance_work_orders', 'id', 'CASCADE'],
            ['checklist_id', 'miso_maintenance_checklists', 'id', 'SET NULL'],
            ['checked_by', 'users', 'id', 'SET NULL'],
        ]);

        $this->create('miso_asset_service_history', [
            'id' => $this->id(),
            'equipment_id' => $this->refId(),
            'ticket_id' => $this->refId(true),
            'work_order_id' => $this->refId(true),
            'service_date' => $this->datetime(),
            'service_type' => ['type' => 'VARCHAR', 'constraint' => 40],
            'summary' => ['type' => 'TEXT'],
            'cost' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => '0.00'],
            'performed_by' => $this->intId(true),
        ], [['equipment_id', 'service_date']], [
            ['equipment_id', 'ims_equipment', 'id', 'CASCADE'],
            ['ticket_id', 'miso_tickets', 'id', 'SET NULL'],
            ['work_order_id', 'miso_maintenance_work_orders', 'id', 'SET NULL'],
            ['performed_by', 'users', 'id', 'SET NULL'],
        ]);

        $this->create('miso_network_incidents', [
            'id' => $this->id(),
            'incident_code' => ['type' => 'VARCHAR', 'constraint' => 40],
            'ticket_id' => $this->refId(true),
            'infra_type' => ['type' => 'VARCHAR', 'constraint' => 40],
            'title' => ['type' => 'VARCHAR', 'constraint' => 200],
            'affected_location' => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true],
            'affected_offices_json' => ['type' => 'TEXT', 'null' => true],
            'severity' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'high'],
            'status' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'investigating'],
            'started_at' => $this->datetime(),
            'resolved_at' => $this->datetime(true),
            'root_cause' => ['type' => 'TEXT', 'null' => true],
            'reported_by' => $this->intId(true),
            'created_at' => $this->datetime(),
        ], [['status', 'started_at'], ['infra_type', 'status']], [
            ['ticket_id', 'miso_tickets', 'id', 'SET NULL'],
            ['reported_by', 'users', 'id', 'SET NULL'],
        ], [['incident_code']]);

        $this->create('miso_remote_sessions', [
            'id' => $this->id(),
            'ticket_id' => $this->refId(true),
            'technician_id' => $this->intId(true),
            'target_user_name' => ['type' => 'VARCHAR', 'constraint' => 180],
            'tool_used' => ['type' => 'VARCHAR', 'constraint' => 80],
            'authorized_by' => ['type' => 'VARCHAR', 'constraint' => 180],
            'session_started_at' => $this->datetime(),
            'session_ended_at' => $this->datetime(true),
            'diagnostic_findings' => ['type' => 'TEXT', 'null' => true],
            'outcome' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'created_at' => $this->datetime(),
        ], [['ticket_id', 'session_started_at']], [
            ['ticket_id', 'miso_tickets', 'id', 'SET NULL'],
            ['technician_id', 'users', 'id', 'SET NULL'],
        ]);

        $this->create('miso_parts_reservations', [
            'id' => $this->id(),
            'ticket_id' => $this->refId(),
            'supply_id' => $this->refId(),
            'quantity' => ['type' => 'INT', 'constraint' => 11],
            'unit_cost' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => '0.00'],
            'status' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'reserved'],
            'approval_request_id' => $this->refId(true),
            'reserved_by' => $this->intId(true),
            'issued_by' => $this->intId(true),
            'issued_at' => $this->datetime(true),
            'created_at' => $this->datetime(),
        ], [['ticket_id', 'status'], ['supply_id', 'status']], [
            ['ticket_id', 'miso_tickets', 'id', 'CASCADE'],
            ['supply_id', 'ims_supplies', 'id', 'RESTRICT'],
            ['approval_request_id', 'miso_approval_requests', 'id', 'SET NULL'],
            ['reserved_by', 'users', 'id', 'SET NULL'],
            ['issued_by', 'users', 'id', 'SET NULL'],
        ]);

        $this->create('miso_ticket_costs', [
            'id' => $this->id(),
            'ticket_id' => $this->refId(),
            'cost_type' => ['type' => 'VARCHAR', 'constraint' => 30],
            'description' => ['type' => 'VARCHAR', 'constraint' => 240],
            'quantity' => ['type' => 'DECIMAL', 'constraint' => '10,2', 'default' => '1.00'],
            'unit_cost' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => '0.00'],
            'total_cost' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => '0.00'],
            'is_estimated' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'recorded_by' => $this->intId(true),
            'created_at' => $this->datetime(),
        ], [['ticket_id', 'cost_type']], [
            ['ticket_id', 'miso_tickets', 'id', 'CASCADE'],
            ['recorded_by', 'users', 'id', 'SET NULL'],
        ]);

        $this->create('miso_knowledge_articles', [
            'id' => $this->id(),
            'slug' => ['type' => 'VARCHAR', 'constraint' => 120],
            'title' => ['type' => 'VARCHAR', 'constraint' => 200],
            'category_id' => $this->refId(true),
            'audience' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'employee'],
            'content_html' => ['type' => 'LONGTEXT'],
            'tags' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'is_published' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'view_count' => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'author_id' => $this->intId(true),
            'created_at' => $this->datetime(),
            'updated_at' => $this->datetime(true),
        ], [['is_published', 'audience']], [
            ['category_id', 'miso_categories', 'id', 'SET NULL'],
            ['author_id', 'users', 'id', 'SET NULL'],
        ], [['slug']]);

        $this->create('miso_knowledge_revisions', [
            'id' => $this->id(),
            'article_id' => $this->refId(),
            'revision_no' => ['type' => 'INT', 'constraint' => 11, 'default' => 1],
            'content_html' => ['type' => 'LONGTEXT'],
            'edited_by' => $this->intId(true),
            'created_at' => $this->datetime(),
        ], [['article_id', 'revision_no']], [
            ['article_id', 'miso_knowledge_articles', 'id', 'CASCADE'],
            ['edited_by', 'users', 'id', 'SET NULL'],
        ]);
    }

    public function down()
    {
        foreach ($this->tables as $table) {
            $this->forge->dropTable($table, true);
        }

        if ($this->db->tableExists('ims_equipment')) {
            foreach (['qr_token', 'ip_address', 'mac_address', 'physical_location', 'linked_property_ref'] as $col) {
                if ($this->db->fieldExists($col, 'ims_equipment')) {
                    $this->forge->dropColumn('ims_equipment', $col);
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
