<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateTransactionDocumentSystems extends Migration
{
    private array $tables = ['tdms_role_permissions', 'tdms_permissions', 'tdms_audit_logs', 'tdms_workflow_steps', 'tdms_documents', 'tdms_transaction_history', 'tdms_transactions', 'tdms_settings'];

    public function up()
    {
        $this->create('tdms_settings', ['setting_key' => ['type' => 'VARCHAR', 'constraint' => 80], 'setting_value' => ['type' => 'TEXT'], 'updated_at' => $this->datetime()], [], [], [['setting_key']]);
        $this->create('tdms_transactions', [
            'id' => $this->id(), 'transaction_number' => ['type' => 'VARCHAR', 'constraint' => 80], 'request_type' => ['type' => 'VARCHAR', 'constraint' => 120],
            'subject' => ['type' => 'VARCHAR', 'constraint' => 240], 'description' => ['type' => 'TEXT', 'null' => true], 'citizen_name' => ['type' => 'VARCHAR', 'constraint' => 180],
            'citizen_email' => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true], 'citizen_mobile' => ['type' => 'VARCHAR', 'constraint' => 40, 'null' => true],
            'status' => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'received'], 'priority' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'normal'],
            'due_at' => $this->datetime(true), 'office_id' => ['type'=>'INT','constraint'=>11,'unsigned'=>true,'null'=>true], 'assigned_role_id' => ['type'=>'INT','constraint'=>11,'unsigned'=>true,'null'=>true],
            'qr_token_hash' => ['type' => 'CHAR', 'constraint' => 64], 'created_by' => $this->userId(true),
            'created_at' => $this->datetime(), 'updated_at' => $this->datetime(true),
        ], [['status', 'created_at'], ['due_at', 'status'], ['office_id','status'], ['assigned_role_id','status']], [['created_by', 'users', 'id', 'SET NULL'],['office_id','offices','id','SET NULL'],['assigned_role_id','user_role','id','SET NULL']], [['transaction_number'], ['qr_token_hash']]);
        $this->create('tdms_transaction_history', [
            'id' => $this->id(), 'transaction_id' => $this->refId(), 'status' => ['type' => 'VARCHAR', 'constraint' => 40],
            'remarks' => ['type' => 'TEXT', 'null' => true], 'actor_id' => $this->userId(true), 'created_at' => $this->datetime(),
        ], [['transaction_id', 'created_at']], [['transaction_id', 'tdms_transactions', 'id', 'CASCADE'], ['actor_id', 'users', 'id', 'SET NULL']]);
        $this->create('tdms_documents', [
            'id' => $this->id(), 'transaction_id' => $this->refId(true), 'direction' => ['type' => 'VARCHAR', 'constraint' => 12], 'document_type' => ['type' => 'VARCHAR', 'constraint' => 100],
            'title' => ['type' => 'VARCHAR', 'constraint' => 240], 'description' => ['type' => 'TEXT', 'null' => true], 'original_name' => ['type' => 'VARCHAR', 'constraint' => 200],
            'storage_key' => ['type' => 'VARCHAR', 'constraint' => 80], 'mime_type' => ['type' => 'VARCHAR', 'constraint' => 100], 'file_size' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
            'checksum' => ['type' => 'CHAR', 'constraint' => 64], 'search_text' => ['type' => 'TEXT', 'null' => true], 'qr_token_hash' => ['type' => 'CHAR', 'constraint' => 64],
            'otp_hash' => ['type' => 'CHAR', 'constraint' => 64, 'null' => true], 'otp_expires_at' => $this->datetime(true), 'otp_attempts' => ['type' => 'TINYINT', 'constraint' => 3, 'default' => 0],
            'route_step' => ['type' => 'INT', 'constraint' => 10, 'default' => 0], 'route_status' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'unrouted'],
            'uploaded_by' => $this->userId(true), 'created_at' => $this->datetime(), 'updated_at' => $this->datetime(true),
        ], [['transaction_id', 'created_at'], ['direction', 'document_type'], ['route_status', 'created_at']], [['transaction_id', 'tdms_transactions', 'id', 'SET NULL'], ['uploaded_by', 'users', 'id', 'SET NULL']], [['storage_key'], ['qr_token_hash']]);
        $this->create('tdms_workflow_steps', [
            'id' => $this->id(), 'step_order' => ['type' => 'INT', 'constraint' => 10, 'unsigned' => true], 'step_name' => ['type' => 'VARCHAR', 'constraint' => 120],
            'office_id' => ['type'=>'INT','constraint'=>11,'unsigned'=>true,'null'=>true], 'role_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'document_type' => ['type' => 'VARCHAR', 'constraint' => 100, 'null' => true], 'active' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_at' => $this->datetime(), 'updated_at' => $this->datetime(true),
        ], [['step_order', 'active']], [['office_id', 'offices', 'id', 'SET NULL'], ['role_id', 'user_role', 'id', 'SET NULL']], [['step_order', 'document_type']]);
        $this->create('tdms_audit_logs', [
            'id' => $this->id(), 'actor_id' => $this->userId(true), 'action' => ['type' => 'VARCHAR', 'constraint' => 80],
            'subject_type' => ['type' => 'VARCHAR', 'constraint' => 40], 'subject_id' => $this->refId(true), 'details_json' => ['type' => 'TEXT', 'null' => true], 'created_at' => $this->datetime(),
        ], [['subject_type', 'subject_id', 'created_at'], ['actor_id', 'created_at']], [['actor_id', 'users', 'id', 'SET NULL']]);
        $this->create('tdms_permissions', ['id'=>$this->id(), 'permission_code' => ['type' => 'VARCHAR', 'constraint' => 100], 'description' => ['type' => 'VARCHAR', 'constraint' => 180]], [], [], [['permission_code']]);
        $this->create('tdms_role_permissions', ['role_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true], 'permission_id' => $this->refId(), 'created_at' => $this->datetime()], [['permission_id']], [['role_id', 'user_role', 'id', 'CASCADE'], ['permission_id', 'tdms_permissions', 'id', 'CASCADE']], [['role_id', 'permission_id']]);

        foreach (['transaction_prefix' => 'TRX-', 'transaction_next' => '1', 'default_sla_days' => '5', 'notification_channel' => 'email', 'otp_minutes' => '10', 'archive_retention_years' => '7', 'max_document_mb' => '10', 'request_types'=>'General request', 'document_types'=>'Application,Correspondence,Supporting document'] as $key => $value) $this->db->table('tdms_settings')->insert(['setting_key' => $key, 'setting_value' => $value, 'updated_at' => gmdate('Y-m-d H:i:s')]);
        $permissions = ['dashboard.view'=>'View module dashboards','transactions.view'=>'View transaction requests','transactions.manage'=>'Create and update transaction requests','documents.view'=>'View archived documents','documents.manage'=>'Upload and route documents','workflow.manage'=>'Configure document routing workflow','reports.view'=>'View reports and exports','audit.view'=>'View audit history','settings.manage'=>'Manage Transaction and Document settings','permissions.manage'=>'Manage module permissions'];
        foreach ($permissions as $code => $description) $this->db->table('tdms_permissions')->insert(['permission_code' => $code, 'description' => $description]);
        if ($this->db->table('user_role')->where('id', 1)->countAllResults() === 1) foreach ($this->db->table('tdms_permissions')->get()->getResultArray() as $row) $this->db->table('tdms_role_permissions')->insert(['role_id' => 1, 'permission_id' => $row['id'], 'created_at' => gmdate('Y-m-d H:i:s')]);
        $category = $this->db->table('user_menu_category')->where('menu_category', 'Transaction & Documents')->get()->getRowArray();
        if ($category === null) { $this->db->table('user_menu_category')->insert(['menu_category' => 'Transaction & Documents']); $categoryId = (int) $this->db->insertID(); }
        else $categoryId = (int) $category['id'];
        $menu = $this->db->table('user_menu')->where('url', 'transaction-documents')->get()->getRowArray();
        if ($menu === null) { $this->db->table('user_menu')->insert(['menu_category' => $categoryId, 'title' => 'Transaction & Documents', 'url' => 'transaction-documents', 'icon' => 'files', 'parent' => 0]); $menuId = (int) $this->db->insertID(); }
        else $menuId = (int) $menu['id'];
        if ($this->db->table('user_access')->where(['role_id' => 1, 'menu_category_id' => $categoryId])->countAllResults() === 0) $this->db->table('user_access')->insert(['role_id' => 1, 'menu_category_id' => $categoryId]);
        if ($this->db->table('user_access')->where(['role_id' => 1, 'menu_id' => $menuId])->countAllResults() === 0) $this->db->table('user_access')->insert(['role_id' => 1, 'menu_id' => $menuId]);
    }

    public function down()
    {
        foreach (['tdms_documents', 'tdms_transactions'] as $table) if ($this->db->table($table)->countAllResults() > 0) throw new \RuntimeException('Transaction and Document rollback refused because records exist. Back up and reconcile them first.');
        foreach ($this->tables as $table) $this->forge->dropTable($table, true);
        $menu = $this->db->table('user_menu')->where('url', 'transaction-documents')->get()->getRowArray();
        if ($menu !== null) { $this->db->table('user_access')->where('menu_id', $menu['id'])->delete(); $this->db->table('user_menu')->where('id', $menu['id'])->delete(); }
        $category = $this->db->table('user_menu_category')->where('menu_category', 'Transaction & Documents')->get()->getRowArray();
        if ($category !== null) { $this->db->table('user_access')->where('menu_category_id', $category['id'])->delete(); $this->db->table('user_menu_category')->where('id', $category['id'])->delete(); }
    }

    private function create(string $table, array $fields, array $indexes = [], array $foreignKeys = [], array $unique = []): void
    {
        $this->forge->addField($fields); if (isset($fields['id'])) $this->forge->addKey('id', true);
        foreach ($indexes as $index) $this->forge->addKey($index);
        foreach ($unique as $index) $this->forge->addUniqueKey($index, 'uq_' . substr($table, 0, 20) . '_' . substr(hash('sha1', $table . ':' . implode(':', $index)), 0, 10));
        foreach ($foreignKeys as $fk) $this->forge->addForeignKey(...$fk);
        $options = $this->db->DBDriver === 'MySQLi' ? ['ENGINE' => 'InnoDB', 'CHARACTER SET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci'] : [];
        $this->forge->createTable($table, true, $options);
    }
    private function id(): array { return ['type'=>'BIGINT','constraint'=>20,'unsigned'=>true,'auto_increment'=>true]; }
    private function refId(bool $nullable = false): array { return ['type'=>'BIGINT','constraint'=>20,'unsigned'=>true,'null'=>$nullable]; }
    private function userId(bool $nullable = false): array { return ['type'=>'INT','constraint'=>11,'unsigned'=>true,'null'=>$nullable]; }
    private function datetime(bool $nullable = false): array { return ['type'=>'DATETIME','null'=>$nullable]; }
}
