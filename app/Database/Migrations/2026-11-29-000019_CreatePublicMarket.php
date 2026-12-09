<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreatePublicMarket extends Migration
{
    private array $tables = ['market_role_permissions', 'market_permissions', 'market_audit_logs', 'market_documents', 'market_assignments', 'market_tenants', 'market_stalls', 'market_sections'];

    public function up()
    {
        $this->create('market_sections', [
            'id' => $this->id(), 'name' => ['type' => 'VARCHAR', 'constraint' => 120],
            'description' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true],
            'active' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at' => $this->datetime(), 'updated_at' => $this->datetime(true),
        ], [['active']], [], [['name']]);
        $this->create('market_stalls', [
            'id' => $this->id(), 'section_id' => $this->refId(), 'stall_number' => ['type' => 'VARCHAR', 'constraint' => 60],
            'stall_type' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true], 'area_sqm' => ['type' => 'DECIMAL', 'constraint' => '10,2', 'null' => true],
            'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'available'],
            'created_at' => $this->datetime(), 'updated_at' => $this->datetime(true),
        ], [['section_id', 'status']], [['section_id', 'market_sections', 'id', 'RESTRICT', 'CASCADE']], [['section_id', 'stall_number']]);
        $this->create('market_tenants', [
            'id' => $this->id(), 'citizen_id' => $this->refId(true), 'tenant_type' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'individual'],
            'display_name' => ['type' => 'VARCHAR', 'constraint' => 180], 'business_name' => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true],
            'contact_number' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true], 'email' => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true],
            'address' => ['type' => 'VARCHAR', 'constraint' => 500, 'null' => true], 'active' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at' => $this->datetime(), 'updated_at' => $this->datetime(true),
        ], [['display_name'], ['business_name'], ['active']], [['citizen_id', 'cims_citizens', 'id', 'SET NULL', 'CASCADE']]);
        $this->create('market_assignments', [
            'id' => $this->id(), 'stall_id' => $this->refId(), 'tenant_id' => $this->refId(),
            'lease_start' => ['type' => 'DATE'], 'lease_end' => ['type' => 'DATE', 'null' => true],
            'monthly_rent' => ['type' => 'DECIMAL', 'constraint' => '12,2', 'default' => 0],
            'terms' => ['type' => 'TEXT', 'null' => true], 'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'],
            'active_stall' => ['type' => 'TINYINT', 'constraint' => 1, 'null' => true, 'default' => 1],
            'ended_at' => $this->datetime(true), 'created_by' => $this->userId(true), 'created_at' => $this->datetime(), 'updated_at' => $this->datetime(true),
        ], [['tenant_id', 'status'], ['lease_end', 'status']], [
            ['stall_id', 'market_stalls', 'id', 'RESTRICT', 'CASCADE'], ['tenant_id', 'market_tenants', 'id', 'RESTRICT', 'CASCADE'], ['created_by', 'users', 'id', 'SET NULL', 'CASCADE'],
        ], [['stall_id', 'active_stall']]);
        $this->create('market_documents', [
            'id' => $this->id(), 'assignment_id' => $this->refId(), 'document_type' => ['type' => 'VARCHAR', 'constraint' => 40],
            'original_name' => ['type' => 'VARCHAR', 'constraint' => 180], 'storage_key' => ['type' => 'VARCHAR', 'constraint' => 60],
            'mime_type' => ['type' => 'VARCHAR', 'constraint' => 80], 'file_size' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'checksum' => ['type' => 'CHAR', 'constraint' => 64], 'uploaded_by' => $this->userId(true), 'created_at' => $this->datetime(),
        ], [['assignment_id', 'created_at']], [['assignment_id', 'market_assignments', 'id', 'CASCADE', 'CASCADE'], ['uploaded_by', 'users', 'id', 'SET NULL', 'CASCADE']], [['storage_key']]);
        $this->create('market_audit_logs', [
            'id' => $this->id(), 'actor_id' => $this->userId(true), 'action' => ['type' => 'VARCHAR', 'constraint' => 80],
            'subject_type' => ['type' => 'VARCHAR', 'constraint' => 40], 'subject_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => true],
            'details_json' => ['type' => 'TEXT', 'null' => true], 'created_at' => $this->datetime(),
        ], [['subject_type', 'subject_id', 'created_at'], ['actor_id', 'created_at']], [['actor_id', 'users', 'id', 'SET NULL', 'CASCADE']]);
        $this->create('market_permissions', ['id' => $this->id(), 'permission_code' => ['type' => 'VARCHAR', 'constraint' => 100], 'description' => ['type' => 'VARCHAR', 'constraint' => 180]], [], [], [['permission_code']]);
        $this->create('market_role_permissions', ['id' => $this->id(), 'role_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true], 'permission_id' => $this->refId(), 'created_at' => $this->datetime()], [['permission_id']], [['role_id', 'user_role', 'id', 'CASCADE', 'CASCADE'], ['permission_id', 'market_permissions', 'id', 'CASCADE', 'CASCADE']], [['role_id', 'permission_id']]);

        $permissions = [
            'dashboard.view' => 'View Public Market overview', 'stalls.view' => 'View sections and stalls',
            'stalls.manage' => 'Manage sections and stalls', 'tenants.view' => 'View tenant records',
            'tenants.manage' => 'Manage tenant records', 'assignments.view' => 'View stall assignments and history',
            'assignments.manage' => 'Create and end stall assignments', 'documents.view' => 'View lease and permit documents',
            'documents.manage' => 'Upload lease and permit documents', 'permissions.manage' => 'Manage Public Market permissions',
        ];
        foreach ($permissions as $code => $description) $this->db->table('market_permissions')->insert(['permission_code' => $code, 'description' => $description]);
        $admin = $this->db->table('user_role')->where('id', 1)->countAllResults() === 1;
        if ($admin) foreach ($this->db->table('market_permissions')->get()->getResultArray() as $row) $this->db->table('market_role_permissions')->insert(['role_id' => 1, 'permission_id' => $row['id'], 'created_at' => gmdate('Y-m-d H:i:s')]);
        $category = $this->db->table('user_menu_category')->where('menu_category', 'Public Market')->get()->getRowArray();
        if ($category === null) {
            $this->db->table('user_menu_category')->insert(['menu_category' => 'Public Market']);
            $categoryId = (int) $this->db->insertID();
            if ($admin) $this->db->table('user_access')->insert(['role_id' => 1, 'menu_category_id' => $categoryId]);
        } else $categoryId = (int) $category['id'];
        if ($admin && $this->db->table('user_access')->where(['role_id' => 1, 'menu_category_id' => $categoryId])->countAllResults() === 0) $this->db->table('user_access')->insert(['role_id' => 1, 'menu_category_id' => $categoryId]);
        $menu = $this->db->table('user_menu')->where(['menu_category' => $categoryId, 'url' => 'public-market'])->get()->getRowArray();
        if ($menu === null) {
            $this->db->table('user_menu')->insert(['menu_category' => $categoryId, 'title' => 'Public Market', 'url' => 'public-market', 'icon' => 'shopping-cart', 'parent' => 0]);
            $menuId = (int) $this->db->insertID();
            if ($admin) $this->db->table('user_access')->insert(['role_id' => 1, 'menu_id' => $menuId]);
        } else $menuId = (int) $menu['id'];
        if ($admin && $this->db->table('user_access')->where(['role_id' => 1, 'menu_id' => $menuId])->countAllResults() === 0) $this->db->table('user_access')->insert(['role_id' => 1, 'menu_id' => $menuId]);
    }

    public function down()
    {
        foreach (['market_documents', 'market_assignments', 'market_tenants', 'market_stalls', 'market_sections', 'market_audit_logs'] as $table) {
            if ($this->db->table($table)->countAllResults() > 0) throw new \RuntimeException('Public Market rollback refused because ' . $table . ' contains data. Back up and reconcile it first.');
        }
        foreach ($this->tables as $table) $this->forge->dropTable($table, true);
        $category = $this->db->table('user_menu_category')->where('menu_category', 'Public Market')->get()->getRowArray();
        if ($category !== null) {
            $menu = $this->db->table('user_menu')->where(['menu_category' => $category['id'], 'url' => 'public-market'])->get()->getRowArray();
            if ($menu !== null) { $this->db->table('user_access')->where('menu_id', $menu['id'])->delete(); $this->db->table('user_menu')->where('id', $menu['id'])->delete(); }
            $this->db->table('user_access')->where('menu_category_id', $category['id'])->delete();
            $this->db->table('user_menu_category')->where('id', $category['id'])->delete();
        }
    }

    private function create(string $table, array $fields, array $indexes = [], array $foreignKeys = [], array $unique = []): void
    {
        $this->forge->addField($fields); $this->forge->addKey('id', true);
        foreach ($indexes as $index) $this->forge->addKey($index);
        foreach ($unique as $index) $this->forge->addUniqueKey($index, 'uq_' . substr($table, 0, 20) . '_' . substr(hash('sha1', $table . ':' . implode(':', $index)), 0, 10));
        foreach ($foreignKeys as [$column, $refTable, $refColumn, $onDelete, $onUpdate]) $this->forge->addForeignKey($column, $refTable, $refColumn, $onDelete, $onUpdate);
        $options = $this->db->DBDriver === 'MySQLi' ? ['ENGINE' => 'InnoDB', 'CHARACTER SET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'] : [];
        $this->forge->createTable($table, true, $options);
    }
    private function id(): array { return ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true]; }
    private function refId(bool $nullable = false): array { return ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'null' => $nullable]; }
    private function userId(bool $nullable = false): array { return ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => $nullable]; }
    private function datetime(bool $nullable = false): array { return ['type' => 'DATETIME', 'null' => $nullable]; }
}
