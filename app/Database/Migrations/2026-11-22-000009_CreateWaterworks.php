<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Waterworks operations, service requests, account links, and role permissions. */
class CreateWaterworks extends Migration
{
    private array $tables = [
        'waterworks_role_permissions', 'waterworks_permissions', 'waterworks_import_runs',
        'waterworks_citizen_links', 'waterworks_audit_logs', 'waterworks_officers',
        'waterworks_surcharges', 'waterworks_rates', 'waterworks_work_order_payments',
        'waterworks_payments', 'waterworks_transactions', 'waterworks_services', 'waterworks_customers',
    ];

    public function up()
    {
        $this->create('waterworks_customers', [
            'account_number' => ['type' => 'VARCHAR', 'constraint' => 255],
            'first_name' => ['type' => 'VARCHAR', 'constraint' => 255],
            'middle_name' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'last_name' => ['type' => 'VARCHAR', 'constraint' => 255],
            'civil_status' => ['type' => 'VARCHAR', 'constraint' => 255],
            'purok' => ['type' => 'VARCHAR', 'constraint' => 255],
            'barangay' => ['type' => 'VARCHAR', 'constraint' => 255],
            'contact_number' => ['type' => 'VARCHAR', 'constraint' => 40],
            'connection_type' => ['type' => 'VARCHAR', 'constraint' => 255],
            'connection_status' => ['type' => 'VARCHAR', 'constraint' => 255, 'default' => 'inactive'],
            'purchase_option' => ['type' => 'VARCHAR', 'constraint' => 255],
            'organization_name' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'meter_number' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'created_at' => $this->datetime(), 'updated_at' => $this->datetime(true),
        ], [['last_name', 'first_name'], ['barangay', 'purok'], ['connection_status']]);

        $this->create('waterworks_services', [
            'id' => $this->id(), 'customer_id' => ['type' => 'VARCHAR', 'constraint' => 255],
            'type_of_service' => ['type' => 'VARCHAR', 'constraint' => 255],
            'remarks' => ['type' => 'TEXT', 'null' => true], 'landmarks' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'work_schedule' => ['type' => 'DATE', 'null' => true], 'date_completed' => ['type' => 'DATE', 'null' => true],
            'status' => ['type' => 'VARCHAR', 'constraint' => 50], 'start_status' => ['type' => 'VARCHAR', 'constraint' => 50],
            'request_number' => ['type' => 'VARCHAR', 'constraint' => 255], 'created_by' => $this->userId(true),
            'created_at' => $this->datetime(), 'updated_at' => $this->datetime(true),
        ], [['customer_id', 'status'], ['type_of_service', 'created_at'], ['request_number']], [
            ['customer_id', 'waterworks_customers', 'account_number', 'CASCADE', 'CASCADE'],
            ['created_by', 'users', 'id', 'SET NULL', 'CASCADE'],
        ], [['request_number']]);

        $this->create('waterworks_transactions', [
            'id' => $this->id(), 'customer_id' => ['type' => 'VARCHAR', 'constraint' => 255],
            'period_covered' => ['type' => 'VARCHAR', 'constraint' => 255], 'reading_date' => ['type' => 'DATE'],
            'previous_reading' => ['type' => 'DECIMAL', 'constraint' => '12,3', 'default' => 0],
            'reading_meter' => ['type' => 'DECIMAL', 'constraint' => '12,3'],
            'reading_consumption' => ['type' => 'DECIMAL', 'constraint' => '12,3'],
            'billing_amount' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'null' => true],
            'billing_surcharge' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'null' => true],
            'billing_meter_ips' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'billing_total' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'null' => true],
            'posted_by' => $this->userId(true), 'payment_or_no' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'payment_date' => ['type' => 'DATE', 'null' => true], 'payment_amount' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'null' => true],
            'balance' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0], 'user_id' => $this->userId(true),
            'created_at' => $this->datetime(), 'updated_at' => $this->datetime(true),
        ], [['customer_id', 'reading_date'], ['customer_id', 'id']], [
            ['customer_id', 'waterworks_customers', 'account_number', 'CASCADE', 'CASCADE'],
            ['posted_by', 'users', 'id', 'SET NULL', 'CASCADE'], ['user_id', 'users', 'id', 'SET NULL', 'CASCADE'],
        ]);

        $this->create('waterworks_payments', [
            'id' => $this->id(), 'transaction_id' => $this->refId(), 'customer_id' => ['type' => 'VARCHAR', 'constraint' => 255],
            'or_no' => ['type' => 'VARCHAR', 'constraint' => 255], 'payment_date' => ['type' => 'DATE', 'null' => true],
            'payment_amount' => ['type' => 'DECIMAL', 'constraint' => '12,2'], 'balance' => ['type' => 'DECIMAL', 'constraint' => '12,2'],
            'user_id' => $this->userId(true), 'created_at' => $this->datetime(), 'updated_at' => $this->datetime(true),
        ], [['customer_id', 'payment_date']], [
            ['transaction_id', 'waterworks_transactions', 'id', 'CASCADE', 'CASCADE'],
            ['customer_id', 'waterworks_customers', 'account_number', 'CASCADE', 'CASCADE'],
            ['user_id', 'users', 'id', 'SET NULL', 'CASCADE'],
        ], [['or_no']]);

        $this->create('waterworks_work_order_payments', [
            'id' => $this->id(), 'service_id' => $this->refId(), 'customer_id' => ['type' => 'VARCHAR', 'constraint' => 255],
            'or_no' => ['type' => 'VARCHAR', 'constraint' => 255], 'payment_amount' => ['type' => 'DECIMAL', 'constraint' => '12,2'],
            'remarks' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true], 'user_id' => $this->userId(true),
            'created_at' => $this->datetime(), 'updated_at' => $this->datetime(true),
        ], [['customer_id', 'created_at']], [
            ['service_id', 'waterworks_services', 'id', 'CASCADE', 'CASCADE'],
            ['customer_id', 'waterworks_customers', 'account_number', 'CASCADE', 'CASCADE'],
            ['user_id', 'users', 'id', 'SET NULL', 'CASCADE'],
        ], [['or_no']]);

        $this->create('waterworks_rates', [
            'id' => $this->id(), 'type' => ['type' => 'VARCHAR', 'constraint' => 255],
            'consumption_max_range' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'min_rate' => ['type' => 'DECIMAL', 'constraint' => '12,2'], 'excess_rate' => ['type' => 'DECIMAL', 'constraint' => '12,2'],
            'created_at' => $this->datetime(), 'updated_at' => $this->datetime(true),
        ], [['type', 'consumption_max_range']]);
        $this->create('waterworks_surcharges', [
            'id' => $this->id(), 'rate' => ['type' => 'DECIMAL', 'constraint' => '7,4'],
            'created_at' => $this->datetime(), 'updated_at' => $this->datetime(true),
        ]);
        $this->create('waterworks_officers', [
            'id' => $this->id(), 'fullname' => ['type' => 'VARCHAR', 'constraint' => 255],
            'position' => ['type' => 'VARCHAR', 'constraint' => 255], 'created_at' => $this->datetime(), 'updated_at' => $this->datetime(true),
        ], [['position']]);
        $this->create('waterworks_audit_logs', [
            'id' => $this->id(), 'actor_id' => $this->userId(true), 'action' => ['type' => 'VARCHAR', 'constraint' => 80],
            'subject_type' => ['type' => 'VARCHAR', 'constraint' => 60], 'subject_id' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
            'details_json' => ['type' => 'TEXT', 'null' => true], 'created_at' => $this->datetime(),
        ], [['subject_type', 'subject_id', 'created_at'], ['actor_id', 'created_at']], [['actor_id', 'users', 'id', 'SET NULL', 'CASCADE']]);
        $this->create('waterworks_citizen_links', [
            'id' => $this->id(), 'account_number' => ['type' => 'VARCHAR', 'constraint' => 255], 'citizen_id' => $this->refId(),
            'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'pending'], 'match_source' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'manual'],
            'review_note' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true], 'reviewed_by' => $this->userId(true),
            'reviewed_at' => $this->datetime(true), 'created_at' => $this->datetime(),
        ], [['status', 'created_at'], ['citizen_id', 'status']], [
            ['account_number', 'waterworks_customers', 'account_number', 'CASCADE', 'CASCADE'],
            ['citizen_id', 'cims_citizens', 'id', 'CASCADE', 'CASCADE'], ['reviewed_by', 'users', 'id', 'SET NULL', 'CASCADE'],
        ], [['account_number', 'citizen_id']]);
        $this->create('waterworks_import_runs', [
            'id' => $this->id(), 'source_hash' => ['type' => 'CHAR', 'constraint' => 64], 'status' => ['type' => 'VARCHAR', 'constraint' => 20],
            'summary_json' => ['type' => 'TEXT', 'null' => true], 'actor_id' => $this->userId(true),
            'created_at' => $this->datetime(), 'completed_at' => $this->datetime(true),
        ], [['source_hash'], ['status', 'created_at']], [['actor_id', 'users', 'id', 'SET NULL', 'CASCADE']]);
        $this->create('waterworks_permissions', [
            'id' => $this->id(), 'permission_code' => ['type' => 'VARCHAR', 'constraint' => 100],
            'description' => ['type' => 'VARCHAR', 'constraint' => 180],
        ], [], [], [['permission_code']]);
        $this->create('waterworks_role_permissions', [
            'id' => $this->id(), 'role_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'permission_id' => $this->refId(), 'created_at' => $this->datetime(),
        ], [['permission_id']], [
            ['role_id', 'user_role', 'id', 'CASCADE', 'CASCADE'], ['permission_id', 'waterworks_permissions', 'id', 'CASCADE', 'CASCADE'],
        ], [['role_id', 'permission_id']]);

        $permissions = [
            'dashboard.view' => 'View Waterworks dashboard', 'customers.view' => 'View Waterworks accounts',
            'customers.manage' => 'Create and update Waterworks accounts', 'requests.view' => 'View Waterworks service requests',
            'requests.submit' => 'Submit service requests', 'requests.review.building' => 'Review building inspections',
            'requests.review.waterworks' => 'Review Waterworks inspections', 'requests.review.engineer' => 'Review engineer approvals',
            'requests.complete' => 'Schedule and complete service work', 'billing.view' => 'View consumer ledgers',
            'billing.manage' => 'Post water bills and meter readings', 'payments.manage' => 'Post consumer and work order payments',
            'rates.manage' => 'Manage tariffs and officers', 'imports.manage' => 'Import legacy Waterworks data',
            'links.review' => 'Review citizen account links', 'permissions.manage' => 'Manage Waterworks permissions',
        ];
        foreach ($permissions as $code => $description) {
            $this->db->table('waterworks_permissions')->insert(['permission_code' => $code, 'description' => $description]);
        }

        // Role 1 is the application administrator in the existing Users seeder.
        $admin = $this->db->table('user_role')->where('id', 1)->countAllResults() === 1;
        if ($admin) {
            $rows = $this->db->table('waterworks_permissions')->get()->getResultArray();
            foreach ($rows as $row) {
                $this->db->table('waterworks_role_permissions')->insert([
                    'role_id' => 1, 'permission_id' => $row['id'], 'created_at' => gmdate('Y-m-d H:i:s'),
                ]);
            }
        }

        $category = $this->db->table('user_menu_category')->where('menu_category', 'Waterworks')->get()->getRowArray();
        if ($category === null) {
            $this->db->table('user_menu_category')->insert(['menu_category' => 'Waterworks']);
            $categoryId = (int) $this->db->insertID();
            if ($admin) $this->db->table('user_access')->insert(['role_id' => 1, 'menu_category_id' => $categoryId]);
        } else {
            $categoryId = (int) $category['id'];
        }
        if ($admin && $this->db->table('user_access')->where(['role_id' => 1, 'menu_category_id' => $categoryId])->countAllResults() === 0) {
            $this->db->table('user_access')->insert(['role_id' => 1, 'menu_category_id' => $categoryId]);
        }
        $menu = $this->db->table('user_menu')->where(['menu_category' => $categoryId, 'url' => 'waterworks'])->get()->getRowArray();
        if ($menu === null) {
            $this->db->table('user_menu')->insert(['menu_category' => $categoryId, 'title' => 'Waterworks', 'url' => 'waterworks', 'icon' => 'droplet', 'parent' => 0]);
            $menuId = (int) $this->db->insertID();
            if ($admin) $this->db->table('user_access')->insert(['role_id' => 1, 'menu_id' => $menuId]);
        } else {
            $menuId = (int) $menu['id'];
        }
        if ($admin && $this->db->table('user_access')->where(['role_id' => 1, 'menu_id' => $menuId])->countAllResults() === 0) {
            $this->db->table('user_access')->insert(['role_id' => 1, 'menu_id' => $menuId]);
        }
    }

    public function down()
    {
        foreach (['waterworks_import_runs', 'waterworks_citizen_links', 'waterworks_audit_logs', 'waterworks_officers', 'waterworks_surcharges', 'waterworks_rates', 'waterworks_work_order_payments', 'waterworks_payments', 'waterworks_transactions', 'waterworks_services', 'waterworks_customers'] as $table) {
            if ($this->db->table($table)->countAllResults() > 0) {
                throw new \RuntimeException('Waterworks rollback refused because ' . $table . ' contains data. Back up and reconcile it before removing the module.');
            }
        }
        foreach ($this->tables as $table) $this->forge->dropTable($table, true);
        $category = $this->db->table('user_menu_category')->where('menu_category', 'Waterworks')->get()->getRowArray();
        if ($category !== null) {
            $menu = $this->db->table('user_menu')->where(['menu_category' => $category['id'], 'url' => 'waterworks'])->get()->getRowArray();
            if ($menu !== null) {
                $this->db->table('user_access')->where('menu_id', $menu['id'])->delete();
                $this->db->table('user_menu')->where('id', $menu['id'])->delete();
            }
            $this->db->table('user_access')->where('menu_category_id', $category['id'])->delete();
            $this->db->table('user_menu_category')->where('id', $category['id'])->delete();
        }
    }

    private function create(string $table, array $fields, array $indexes = [], array $foreignKeys = [], array $unique = []): void
    {
        $this->forge->addField($fields);
        $this->forge->addKey($table === 'waterworks_customers' ? 'account_number' : 'id', true);
        foreach ($indexes as $index) $this->forge->addKey($index);
        foreach ($unique as $index) $this->forge->addUniqueKey($index, 'uq_' . substr($table, 0, 25) . '_' . substr(hash('sha1', $table . ':' . implode(':', $index)), 0, 10));
        foreach ($foreignKeys as [$column, $refTable, $refColumn, $onDelete, $onUpdate]) $this->forge->addForeignKey($column, $refTable, $refColumn, $onDelete, $onUpdate);
        $options = $this->db->DBDriver === 'MySQLi' ? ['ENGINE' => 'InnoDB', 'CHARACTER SET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'] : [];
        $this->forge->createTable($table, true, $options);
    }

    private function id(): array { return ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true]; }
    private function refId(bool $nullable = false): array { return ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => $nullable]; }
    private function userId(bool $nullable = false): array { return ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => $nullable]; }
    private function datetime(bool $nullable = false): array { return ['type' => 'DATETIME', 'null' => $nullable]; }
}
