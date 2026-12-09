<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateInformationManagementSystem extends Migration
{
    private array $tables = [
        'ims_role_permissions',
        'ims_permissions',
        'ims_audit_logs',
        'ims_preventive_maintenance',
        'ims_service_request_supplies',
        'ims_supply_movements',
        'ims_service_requests',
        'ims_supplies',
        'ims_equipment_assignments',
        'ims_equipment',
    ];

    public function up()
    {
        $this->create('ims_equipment', [
            'id' => $this->id(),
            'asset_code' => ['type' => 'VARCHAR', 'constraint' => 40],
            'property_number' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'serial_number' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'equipment_name' => ['type' => 'VARCHAR', 'constraint' => 180],
            'category' => ['type' => 'VARCHAR', 'constraint' => 60],
            'brand' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'model' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'specifications' => ['type' => 'TEXT', 'null' => true],
            'purchase_date' => ['type' => 'DATE', 'null' => true],
            'purchase_cost' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => '0.00'],
            'warranty_expiry' => ['type' => 'DATE', 'null' => true],
            'office_id' => $this->intId(true),
            'assigned_to_user_id' => $this->intId(true),
            'assigned_to_name' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'status' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'operational'],
            'condition_status' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'good'],
            'maintenance_interval_days' => ['type' => 'INT', 'constraint' => 11, 'default' => 90],
            'last_maintenance_at' => $this->datetime(true),
            'next_maintenance_at' => ['type' => 'DATE', 'null' => true],
            'remarks' => ['type' => 'TEXT', 'null' => true],
            'created_by' => $this->intId(true),
            'created_at' => $this->datetime(),
            'updated_at' => $this->datetime(true),
        ], [['status', 'category'], ['office_id', 'status']], [['office_id', 'offices', 'id', 'SET NULL'], ['assigned_to_user_id', 'users', 'id', 'SET NULL'], ['created_by', 'users', 'id', 'SET NULL']], [['asset_code']]);

        $this->create('ims_equipment_assignments', [
            'id' => $this->id(),
            'equipment_id' => $this->refId(),
            'office_id' => $this->intId(true),
            'assigned_to_user_id' => $this->intId(true),
            'assigned_to_name' => ['type' => 'VARCHAR', 'constraint' => 150],
            'assigned_by' => $this->intId(true),
            'assigned_at' => $this->datetime(),
            'returned_at' => $this->datetime(true),
            'return_condition' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'remarks' => ['type' => 'TEXT', 'null' => true],
        ], [['equipment_id', 'returned_at']], [['equipment_id', 'ims_equipment', 'id', 'CASCADE'], ['office_id', 'offices', 'id', 'SET NULL'], ['assigned_to_user_id', 'users', 'id', 'SET NULL'], ['assigned_by', 'users', 'id', 'SET NULL']]);

        $this->create('ims_supplies', [
            'id' => $this->id(),
            'item_code' => ['type' => 'VARCHAR', 'constraint' => 40],
            'item_name' => ['type' => 'VARCHAR', 'constraint' => 180],
            'category' => ['type' => 'VARCHAR', 'constraint' => 60],
            'unit' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'pcs'],
            'current_stock' => ['type' => 'INT', 'constraint' => 11, 'default' => 0],
            'reorder_level' => ['type' => 'INT', 'constraint' => 11, 'default' => 5],
            'unit_cost' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => '0.00'],
            'location' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'supplier_name' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'status' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'active'],
            'remarks' => ['type' => 'TEXT', 'null' => true],
            'created_by' => $this->intId(true),
            'created_at' => $this->datetime(),
            'updated_at' => $this->datetime(true),
        ], [['status', 'current_stock']], [['created_by', 'users', 'id', 'SET NULL']], [['item_code']]);

        $this->create('ims_service_requests', [
            'id' => $this->id(),
            'request_number' => ['type' => 'VARCHAR', 'constraint' => 40],
            'tdms_transaction_id' => $this->refId(),
            'tdms_transaction_number' => ['type' => 'VARCHAR', 'constraint' => 80],
            'equipment_id' => $this->refId(true),
            'requester_name' => ['type' => 'VARCHAR', 'constraint' => 180],
            'requester_email' => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true],
            'requester_mobile' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'office_id' => $this->intId(true),
            'subject' => ['type' => 'VARCHAR', 'constraint' => 240],
            'description' => ['type' => 'TEXT', 'null' => true],
            'priority' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'normal'],
            'status' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'pending'],
            'assigned_technician_id' => $this->intId(true),
            'diagnosis' => ['type' => 'TEXT', 'null' => true],
            'resolution_notes' => ['type' => 'TEXT', 'null' => true],
            'due_at' => $this->datetime(true),
            'started_at' => $this->datetime(true),
            'resolved_at' => $this->datetime(true),
            'closed_at' => $this->datetime(true),
            'created_by' => $this->intId(true),
            'created_at' => $this->datetime(),
            'updated_at' => $this->datetime(true),
        ], [['status', 'created_at'], ['assigned_technician_id', 'status']], [['tdms_transaction_id', 'tdms_transactions', 'id', 'CASCADE'], ['equipment_id', 'ims_equipment', 'id', 'SET NULL'], ['office_id', 'offices', 'id', 'SET NULL'], ['assigned_technician_id', 'users', 'id', 'SET NULL'], ['created_by', 'users', 'id', 'SET NULL']], [['request_number'], ['tdms_transaction_id']]);

        $this->create('ims_supply_movements', [
            'id' => $this->id(),
            'supply_id' => $this->refId(),
            'movement_type' => ['type' => 'VARCHAR', 'constraint' => 20],
            'quantity' => ['type' => 'INT', 'constraint' => 11],
            'unit_cost' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => '0.00'],
            'balance_after' => ['type' => 'INT', 'constraint' => 11],
            'service_request_id' => $this->refId(true),
            'reference_note' => ['type' => 'VARCHAR', 'constraint' => 240, 'null' => true],
            'actor_id' => $this->intId(true),
            'created_at' => $this->datetime(),
        ], [['supply_id', 'created_at'], ['service_request_id']], [['supply_id', 'ims_supplies', 'id', 'CASCADE'], ['service_request_id', 'ims_service_requests', 'id', 'SET NULL'], ['actor_id', 'users', 'id', 'SET NULL']]);

        $this->create('ims_service_request_supplies', [
            'id' => $this->id(),
            'service_request_id' => $this->refId(),
            'supply_id' => $this->refId(),
            'quantity' => ['type' => 'INT', 'constraint' => 11],
            'unit_cost' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => '0.00'],
            'total_cost' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => '0.00'],
            'issued_by' => $this->intId(true),
            'issued_at' => $this->datetime(),
            'notes' => ['type' => 'VARCHAR', 'constraint' => 240, 'null' => true],
        ], [['service_request_id']], [['service_request_id', 'ims_service_requests', 'id', 'CASCADE'], ['supply_id', 'ims_supplies', 'id', 'RESTRICT'], ['issued_by', 'users', 'id', 'SET NULL']]);

        $this->create('ims_preventive_maintenance', [
            'id' => $this->id(),
            'schedule_code' => ['type' => 'VARCHAR', 'constraint' => 40],
            'equipment_id' => $this->refId(),
            'title' => ['type' => 'VARCHAR', 'constraint' => 180],
            'maintenance_type' => ['type' => 'VARCHAR', 'constraint' => 60, 'default' => 'Routine Inspection'],
            'scheduled_date' => ['type' => 'DATE'],
            'completed_date' => ['type' => 'DATE', 'null' => true],
            'technician_id' => $this->intId(true),
            'checklist_notes' => ['type' => 'TEXT', 'null' => true],
            'findings' => ['type' => 'TEXT', 'null' => true],
            'status' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'scheduled'],
            'next_due_date' => ['type' => 'DATE', 'null' => true],
            'created_by' => $this->intId(true),
            'created_at' => $this->datetime(),
            'updated_at' => $this->datetime(true),
        ], [['status', 'scheduled_date'], ['equipment_id', 'status']], [['equipment_id', 'ims_equipment', 'id', 'CASCADE'], ['technician_id', 'users', 'id', 'SET NULL'], ['created_by', 'users', 'id', 'SET NULL']], [['schedule_code']]);

        $this->create('ims_audit_logs', [
            'id' => $this->id(),
            'actor_id' => $this->intId(true),
            'action' => ['type' => 'VARCHAR', 'constraint' => 80],
            'subject_type' => ['type' => 'VARCHAR', 'constraint' => 40],
            'subject_id' => $this->refId(true),
            'details_json' => ['type' => 'TEXT', 'null' => true],
            'created_at' => $this->datetime(),
        ], [['subject_type', 'subject_id', 'created_at'], ['actor_id', 'created_at']], [['actor_id', 'users', 'id', 'SET NULL']]);

        $this->create('ims_permissions', [
            'id' => $this->id(),
            'permission_code' => ['type' => 'VARCHAR', 'constraint' => 100],
            'permission_label' => ['type' => 'VARCHAR', 'constraint' => 180],
        ], [], [], [['permission_code']]);

        $this->create('ims_role_permissions', [
            'role_id' => $this->intId(),
            'permission_id' => $this->refId(),
            'created_at' => $this->datetime(),
        ], [['permission_id']], [['role_id', 'user_role', 'id', 'CASCADE'], ['permission_id', 'ims_permissions', 'id', 'CASCADE']], [['role_id', 'permission_id']]);

        $permissions = [
            'dashboard.view' => 'View IMS dashboard and SLA metrics',
            'requests.view' => 'View IT service requests and job orders',
            'requests.manage' => 'Assign technicians, update status, and issue IT supplies',
            'equipment.view' => 'View IT equipment registry and assignments',
            'equipment.manage' => 'Create, edit, assign, return, and archive IT equipment',
            'supplies.view' => 'View IT supplies inventory and stock ledger',
            'supplies.manage' => 'Create, edit, restock, adjust, and archive IT supplies',
            'maintenance.view' => 'View preventive maintenance schedules',
            'maintenance.manage' => 'Schedule and complete preventive maintenance',
            'reports.view' => 'Export IMS reports and CSV datasets',
            'permissions.manage' => 'Manage IMS role permissions',
        ];
        foreach ($permissions as $code => $label) {
            $this->db->table('ims_permissions')->ignore(true)->insert([
                'permission_code' => $code,
                'permission_label' => $label,
            ]);
        }

        if ($this->db->table('user_role')->where('id', 1)->countAllResults() === 1) {
            foreach ($this->db->table('ims_permissions')->get()->getResultArray() as $row) {
                $this->db->table('ims_role_permissions')->ignore(true)->insert([
                    'role_id' => 1,
                    'permission_id' => $row['id'],
                    'created_at' => gmdate('Y-m-d H:i:s'),
                ]);
            }
        }

        if ($this->db->tableExists('tdms_request_types')) {
            $this->db->table('tdms_request_types')->ignore(true)->insert([
                'name' => 'Repair and Maintenance - ITE',
                'active' => 1,
                'created_at' => gmdate('Y-m-d H:i:s'),
            ]);
        }

        $category = $this->db->table('user_menu_category')->where('menu_category', 'Information Management')->get()->getRowArray();
        if ($category === null) {
            $this->db->table('user_menu_category')->insert(['menu_category' => 'Information Management']);
            $categoryId = (int) $this->db->insertID();
        } else {
            $categoryId = (int) $category['id'];
        }

        $menu = $this->db->table('user_menu')->where('url', 'ims')->get()->getRowArray();
        if ($menu === null) {
            $this->db->table('user_menu')->insert([
                'menu_category' => $categoryId,
                'title' => 'IMS',
                'url' => 'ims',
                'icon' => 'monitor',
                'parent' => 0,
            ]);
            $menuId = (int) $this->db->insertID();
        } else {
            $menuId = (int) $menu['id'];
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

    public function down()
    {
        foreach ($this->tables as $table) {
            $this->forge->dropTable($table, true);
        }

        $menu = $this->db->table('user_menu')->where('url', 'ims')->get()->getRowArray();
        if ($menu !== null) {
            $this->db->table('user_access')->where('menu_id', $menu['id'])->delete();
            $this->db->table('user_menu')->where('id', $menu['id'])->delete();
        }

        $category = $this->db->table('user_menu_category')->where('menu_category', 'Information Management')->get()->getRowArray();
        if ($category !== null) {
            $this->db->table('user_access')->where('menu_category_id', $category['id'])->delete();
            $this->db->table('user_menu_category')->where('id', $category['id'])->delete();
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
