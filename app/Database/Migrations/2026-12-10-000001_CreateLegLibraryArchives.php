<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateLegLibraryArchives extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
            'archive_no' => ['type' => 'VARCHAR', 'constraint' => 9, 'null' => true],
            'document_type' => ['type' => 'VARCHAR', 'constraint' => 40],
            'title' => ['type' => 'VARCHAR', 'constraint' => 255],
            'fulltext_body' => ['type' => 'LONGTEXT'],
            'pdf_path' => ['type' => 'VARCHAR', 'constraint' => 255],
            'created_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'updated_by' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'created_at' => ['type' => 'DATETIME', 'null' => true],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
            'deleted_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('archive_no', 'uq_leg_library_archive_no');
        $this->forge->addKey(['document_type', 'deleted_at'], false, false, 'idx_leg_library_type_deleted');
        $this->forge->addKey('created_at', false, false, 'idx_leg_library_created');
        $this->forge->addForeignKey('created_by', 'users', 'id', 'RESTRICT', 'RESTRICT', 'fk_leg_library_created_by');
        $this->forge->addForeignKey('updated_by', 'users', 'id', 'SET NULL', 'RESTRICT', 'fk_leg_library_updated_by');
        $this->forge->createTable('leg_library_archives', true, [
            'ENGINE' => 'InnoDB', 'DEFAULT CHARSET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci',
        ]);

        if (! $this->db->tableExists('legis_permissions') || ! $this->db->tableExists('legis_role_permissions')) return;
        $permissions = [
            'legis.library.view' => 'View Library Archives',
            'legis.library.manage' => 'Create, edit, and archive Library entries',
        ];
        $permissionIds = [];
        foreach ($permissions as $code => $label) {
            $row = $this->db->table('legis_permissions')->where('permission_code', $code)->get()->getRowArray();
            if ($row === null) {
                $this->db->table('legis_permissions')->insert([
                    'permission_code' => $code,
                    'permission_label' => $label,
                    'description' => $label . ' in the Sangguniang Bayan Library Archives.',
                    'created_at' => date('Y-m-d H:i:s'),
                ]);
                $permissionIds[$code] = (int) $this->db->insertID();
            } else {
                $permissionIds[$code] = (int) $row['id'];
            }
        }

        if (! $this->db->tableExists('user_role')) return;
        foreach ($this->db->table('user_role')->select('id, role_name')->get()->getResultArray() as $role) {
            $name = strtoupper(trim((string) $role['role_name']));
            $codes = match ($name) {
                'ADMIN', 'ADMINISTRATOR', 'SUPERADMIN', 'DEVELOPER', 'SB_SECRETARY', 'SB SECRETARY', 'SECRETARY', 'COMMITTEE_STAFF', 'COMMITTEE STAFF' => array_keys($permissions),
                'VICE_MAYOR', 'VICE MAYOR', 'MUNICIPAL VICE MAYOR', 'PRESIDING OFFICER', 'COUNCILOR', 'SB MEMBER', 'MAYOR', 'MUNICIPAL MAYOR', 'SP_LIAISON', 'SP LIAISON' => ['legis.library.view'],
                default => [],
            };
            foreach ($codes as $code) {
                $grant = ['role_id' => (int) $role['id'], 'permission_id' => $permissionIds[$code]];
                if ($this->db->table('legis_role_permissions')->where($grant)->countAllResults() === 0) {
                    $this->db->table('legis_role_permissions')->insert($grant + ['created_at' => date('Y-m-d H:i:s')]);
                }
            }
        }
    }

    public function down()
    {
        if ($this->db->tableExists('legis_role_permissions') && $this->db->tableExists('legis_permissions')) {
            $rows = $this->db->table('legis_permissions')->whereIn('permission_code', ['legis.library.view', 'legis.library.manage'])->get()->getResultArray();
            foreach ($rows as $row) {
                $this->db->table('legis_role_permissions')->where('permission_id', (int) $row['id'])->delete();
                $this->db->table('legis_permissions')->where('id', (int) $row['id'])->delete();
            }
        }
        $this->forge->dropTable('leg_library_archives', true);
    }
}
