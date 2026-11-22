<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Business establishment registry, staged imports, and office tracking records. */
class CreateBusinessPermits extends Migration
{
    private array $tables = ['business_records', 'business_import_rows', 'business_import_batches', 'business_establishments', 'business_role_permissions', 'business_permissions'];

    public function up()
    {
        $this->create('business_establishments', [
            'id' => $this->id(), 'business_identification_number' => ['type' => 'VARCHAR', 'constraint' => 100],
            'permit_no' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'business_name' => ['type' => 'VARCHAR', 'constraint' => 255],
            'trade_name' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'last_name' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true], 'first_name' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'middle_name' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true], 'extension_name' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'sex' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true], 'business_address' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'owner_address' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true], 'barangay' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
            'application_date' => ['type' => 'DATE', 'null' => true], 'application_type' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'tax_year' => ['type' => 'VARCHAR', 'constraint' => 10, 'null' => true], 'nature_of_business' => ['type' => 'VARCHAR', 'constraint' => 2000, 'null' => true],
            'date_issued' => ['type' => 'DATE', 'null' => true], 'valid_until' => ['type' => 'DATE', 'null' => true],
            'contact_number' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true], 'email_address' => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true],
            'total_amount_paid' => ['type' => 'DECIMAL', 'constraint' => '14,2', 'null' => true],
            'raw_data_json' => ['type' => 'LONGTEXT'], 'source_batch_id' => $this->refId(true),
            'created_by' => $this->userId(true), 'updated_by' => $this->userId(true), 'created_at' => $this->datetime(), 'updated_at' => $this->datetime(true),
        ], [['business_name'], ['barangay'], ['valid_until'], ['tax_year']], [['created_by', 'users', 'id', 'SET NULL'], ['updated_by', 'users', 'id', 'SET NULL']], [['business_identification_number']]);

        $this->create('business_import_batches', [
            'id' => $this->id(), 'original_name' => ['type' => 'VARCHAR', 'constraint' => 255], 'sha256' => ['type' => 'CHAR', 'constraint' => 64],
            'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'staged'], 'row_count' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 0],
            'valid_count' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 0], 'invalid_count' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true, 'default' => 0],
            'created_by' => $this->userId(true), 'created_at' => $this->datetime(), 'posted_at' => $this->datetime(true),
        ], [['status', 'created_at'], ['sha256']], [['created_by', 'users', 'id', 'SET NULL']]);
        $this->create('business_import_rows', [
            'id' => $this->id(), 'batch_id' => $this->refId(), 'row_number' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true],
            'row_json' => ['type' => 'LONGTEXT'], 'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'valid'],
            'error_message' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true], 'establishment_id' => $this->refId(true), 'created_at' => $this->datetime(),
        ], [['batch_id', 'status'], ['establishment_id']], [['batch_id', 'business_import_batches', 'id', 'CASCADE'], ['establishment_id', 'business_establishments', 'id', 'SET NULL']], [['batch_id', 'row_number']]);
        $this->create('business_records', [
            'id' => $this->id(), 'record_type' => ['type' => 'VARCHAR', 'constraint' => 30], 'establishment_id' => $this->refId(),
            'title' => ['type' => 'VARCHAR', 'constraint' => 200], 'status' => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'open'],
            'start_date' => ['type' => 'DATE', 'null' => true], 'due_date' => ['type' => 'DATE', 'null' => true], 'closed_date' => ['type' => 'DATE', 'null' => true],
            'recipient' => ['type' => 'VARCHAR', 'constraint' => 200, 'null' => true], 'reference_no' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true],
            'notes' => ['type' => 'TEXT', 'null' => true], 'created_by' => $this->userId(true), 'updated_by' => $this->userId(true),
            'created_at' => $this->datetime(), 'updated_at' => $this->datetime(true),
        ], [['record_type', 'status'], ['establishment_id', 'record_type'], ['due_date']], [['establishment_id', 'business_establishments', 'id', 'CASCADE'], ['created_by', 'users', 'id', 'SET NULL'], ['updated_by', 'users', 'id', 'SET NULL']]);

        // Clear empty permission tables left by an interrupted first migration attempt.
        if ($this->db->tableExists('business_role_permissions') && $this->db->table('business_role_permissions')->countAllResults() === 0) $this->forge->dropTable('business_role_permissions', true);
        if ($this->db->tableExists('business_permissions') && $this->db->table('business_permissions')->countAllResults() === 0) $this->forge->dropTable('business_permissions', true);
        $this->create('business_permissions', [
            'id' => $this->id(), 'permission_code' => ['type' => 'VARCHAR', 'constraint' => 100], 'description' => ['type' => 'VARCHAR', 'constraint' => 180],
        ], [], [], [['permission_code']]);
        $this->create('business_role_permissions', [
            'id' => $this->id(), 'role_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true], 'permission_id' => $this->refId(), 'created_at' => $this->datetime(),
        ], [['permission_id']], [['role_id', 'user_role', 'id', 'CASCADE'], ['permission_id', 'business_permissions', 'id', 'CASCADE']], [['role_id', 'permission_id']]);

        $permissions = [
            'dashboard.view' => 'View Business Permits overview', 'establishments.view' => 'View business establishments',
            'establishments.manage' => 'Create and update business establishments', 'imports.manage' => 'Import and post business establishment data',
            'compliance.view' => 'View business compliance records', 'compliance.manage' => 'Create and update compliance records',
            'cases.view' => 'View business cases', 'cases.manage' => 'Create and update business cases',
            'notices.view' => 'View business notices', 'notices.manage' => 'Create and update business notices',
            'issuances.view' => 'View business permit issuances', 'issuances.manage' => 'Create and update business permit issuances',
        ];
        foreach ($permissions as $code => $description) $this->db->table('business_permissions')->insert(['permission_code' => $code, 'description' => $description]);
        if ($this->db->table('user_role')->where('id', 1)->countAllResults() > 0) {
            foreach ($this->db->table('business_permissions')->get()->getResultArray() as $permission) $this->db->table('business_role_permissions')->insert(['role_id' => 1, 'permission_id' => $permission['id'], 'created_at' => gmdate('Y-m-d H:i:s')]);
        }
        $category = $this->db->table('user_menu_category')->where('menu_category', 'Business Permits')->get()->getRowArray();
        if ($category === null) {
            $this->db->table('user_menu_category')->insert(['menu_category' => 'Business Permits']); $categoryId = (int) $this->db->insertID();
            if ($this->db->table('user_role')->where('id', 1)->countAllResults() > 0) $this->db->table('user_access')->insert(['role_id' => 1, 'menu_category_id' => $categoryId]);
        } else $categoryId = (int) $category['id'];
        $menu = $this->db->table('user_menu')->where(['menu_category' => $categoryId, 'url' => 'business-permits'])->get()->getRowArray();
        if ($menu === null) {
            $this->db->table('user_menu')->insert(['menu_category' => $categoryId, 'title' => 'Business Permits', 'url' => 'business-permits', 'icon' => 'briefcase', 'parent' => 0]);
            $menuId = (int) $this->db->insertID();
            if ($this->db->table('user_role')->where('id', 1)->countAllResults() > 0) $this->db->table('user_access')->insert(['role_id' => 1, 'menu_id' => $menuId]);
        }
    }

    public function down()
    {
        foreach (['business_records', 'business_establishments', 'business_import_rows', 'business_import_batches'] as $table) if ($this->db->table($table)->countAllResults() > 0) throw new \RuntimeException('Business Permits rollback refused because module data exists.');
        foreach ($this->tables as $table) $this->forge->dropTable($table, true);
        $category = $this->db->table('user_menu_category')->where('menu_category', 'Business Permits')->get()->getRowArray();
        if ($category !== null) {
            $menu = $this->db->table('user_menu')->where(['menu_category' => $category['id'], 'url' => 'business-permits'])->get()->getRowArray();
            if ($menu !== null) { $this->db->table('user_access')->where('menu_id', $menu['id'])->delete(); $this->db->table('user_menu')->where('id', $menu['id'])->delete(); }
            $this->db->table('user_access')->where('menu_category_id', $category['id'])->delete(); $this->db->table('user_menu_category')->where('id', $category['id'])->delete();
        }
    }
    private function create(string $table, array $fields, array $indexes = [], array $foreignKeys = [], array $unique = []): void
    {
        $this->forge->addField($fields); $this->forge->addKey('id', true);
        foreach ($indexes as $index) $this->forge->addKey($index);
        foreach ($unique as $index) $this->forge->addUniqueKey($index, 'uq_' . substr($table, 0, 20) . '_' . substr(hash('sha1', $table . ':' . implode(':', $index)), 0, 10));
        foreach ($foreignKeys as [$column, $refTable, $refColumn, $onDelete]) $this->forge->addForeignKey($column, $refTable, $refColumn, $onDelete, 'CASCADE');
        $options = $this->db->DBDriver === 'MySQLi' ? ['ENGINE' => 'InnoDB', 'CHARACTER SET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'] : [];
        $this->forge->createTable($table, true, $options);
    }
    private function id(): array { return ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true]; }
    private function refId(bool $nullable = false): array { return ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => $nullable]; }
    private function userId(bool $nullable = false): array { return ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => $nullable]; }
    private function datetime(bool $nullable = false): array { return ['type' => 'DATETIME', 'null' => $nullable]; }
}
