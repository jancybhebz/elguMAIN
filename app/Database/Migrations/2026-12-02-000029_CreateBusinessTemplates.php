<?php

namespace App\Database\Migrations;

use App\Services\BusinessPermitTemplateService;
use CodeIgniter\Database\Migration;

/** Business Permits notice and issuance templates and template permissions. */
class CreateBusinessTemplates extends Migration
{
    public function up()
    {
        $options = $this->db->DBDriver === 'MySQLi'
            ? ['ENGINE' => 'InnoDB', 'CHARACTER SET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']
            : [];

        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'template_type' => ['type' => 'VARCHAR', 'constraint' => 30],
            'template_name' => ['type' => 'VARCHAR', 'constraint' => 150],
            'description' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
            'content_html' => ['type' => 'MEDIUMTEXT'],
            'content_css' => ['type' => 'MEDIUMTEXT', 'null' => true],
            'is_default' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'active' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
            'created_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'updated_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME'],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addKey(['template_type', 'active']);
        $this->forge->addKey(['template_type', 'is_default']);
        $this->forge->addForeignKey('created_by', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->addForeignKey('updated_by', 'users', 'id', 'SET NULL', 'CASCADE');
        $this->forge->createTable('business_templates', true, $options);

        if ($this->db->tableExists('business_permissions')) {
            $permissions = [
                'templates.view' => 'View business notice and issuance templates',
                'templates.manage' => 'Create, edit, and delete business notice and issuance templates',
            ];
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

                if ($this->db->tableExists('user_role') && $this->db->table('user_role')->where('id', 1)->countAllResults() > 0) {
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

        if ($this->db->table('business_templates')->countAllResults() === 0) {
            $now = gmdate('Y-m-d H:i:s');
            foreach (BusinessPermitTemplateService::starterTemplates() as $starter) {
                $this->db->table('business_templates')->insert([
                    'template_type' => $starter['template_type'],
                    'template_name' => $starter['template_name'],
                    'description' => $starter['description'],
                    'content_html' => $starter['content_html'],
                    'content_css' => $starter['content_css'],
                    'is_default' => 1,
                    'active' => 1,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down()
    {
        if ($this->db->tableExists('business_permissions')) {
            $codes = ['templates.view', 'templates.manage'];
            $rows = $this->db->table('business_permissions')->whereIn('permission_code', $codes)->get()->getResultArray();
            $ids = array_map(static fn ($r) => (int) $r['id'], $rows);
            if ($ids !== [] && $this->db->tableExists('business_role_permissions')) {
                $this->db->table('business_role_permissions')->whereIn('permission_id', $ids)->delete();
            }
            $this->db->table('business_permissions')->whereIn('permission_code', $codes)->delete();
        }
        $this->forge->dropTable('business_templates', true);
    }
}
