<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class ExpandRbacAndPermissionScopes extends Migration
{
    private const ROLES = [
        'Super Administrator',
        'System Administrator',
        'Executive',
        'Municipal Mayor',
        'Municipal Vice Mayor',
        'Department Head',
        'Assistant Department Head',
        'Records Officer',
        'Transaction Officer',
        'Document Controller',
        'Approver',
        'Reviewer',
        'Encoder',
        'Employee',
        'Auditor',
        'Read-Only User',
    ];

    private const PERMISSIONS = [
        'transactions.create'            => 'Create transactions',
        'transactions.edit'              => 'Edit transaction metadata',
        'transactions.delete'            => 'Soft-delete transactions',
        'transactions.approve'           => 'Approve transactions',
        'transactions.reject'            => 'Reject or return transactions',
        'transactions.assign'            => 'Assign transactions to employees',
        'transactions.reassign'          => 'Reassign transactions',
        'transactions.route'             => 'Route transactions between departments',
        'transactions.release'           => 'Release completed transactions',
        'transactions.archive'           => 'Archive transactions',
        'transactions.restore'           => 'Restore archived transactions',
        'transactions.print'             => 'Print transaction and routing slips',
        'transactions.export'            => 'Export transactions (CSV/Excel/PDF)',
        'transactions.confidential.view' => 'View confidential transactions',
        'documents.create'               => 'Register and upload documents',
        'documents.edit'                 => 'Edit document metadata and versions',
        'documents.delete'               => 'Soft-delete documents',
        'documents.approve'              => 'Approve routed documents',
        'documents.reject'               => 'Reject or return documents',
        'documents.assign'               => 'Assign document custodian',
        'documents.route'                => 'Route documents (sequential/parallel)',
        'documents.release'              => 'Release approved documents',
        'documents.archive'              => 'Archive documents',
        'documents.restore'              => 'Restore archived documents',
        'documents.download'             => 'Download document files',
        'documents.print'                => 'Print document registry and routing slips',
        'documents.export'               => 'Export document registries',
        'documents.confidential.view'    => 'View confidential and restricted documents',
        'dashboard.executive'            => 'Access Executive Dashboard',
        'dashboard.department'           => 'Access Department Dashboard',
        'dashboard.records'              => 'Access Records Management Dashboard',
        'dashboard.monitoring'           => 'Access Transaction Monitoring Dashboard',
    ];

    public function up()
    {
        foreach (self::ROLES as $roleName) {
            if ($this->db->table('user_role')->where('role_name', $roleName)->countAllResults() === 0) {
                $this->db->table('user_role')->insert(['role_name' => $roleName]);
            }
        }

        if (! $this->db->tableExists('ops_role_scopes')) {
            $this->forge->addField([
                'id'                          => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'role_id'                     => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'module_key'                  => ['type' => 'VARCHAR', 'constraint' => 50],
                'scope_type'                  => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'department'],
                'selected_department_ids_json'=> ['type' => 'TEXT', 'null' => true],
                'updated_at'                  => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['role_id', 'module_key'], 'uq_ops_role_scopes_role_module');
            $this->forge->addForeignKey('role_id', 'user_role', 'id', 'CASCADE', 'CASCADE', 'fk_ops_role_scopes_role');
            $this->forge->createTable('ops_role_scopes', true);
        }

        if ($this->db->tableExists('tdms_permissions')) {
            $now = gmdate('Y-m-d H:i:s');
            $adminRoles = $this->db->table('user_role')
                ->whereIn('role_name', ['Super Administrator', 'System Administrator', 'Administrator'])
                ->get()->getResultArray();
            $adminRoleIds = array_unique(array_merge([1], array_map('intval', array_column($adminRoles, 'id'))));

            foreach (self::PERMISSIONS as $code => $description) {
                $perm = $this->db->table('tdms_permissions')->where('permission_code', $code)->get()->getRowArray();
                if ($perm === null) {
                    $this->db->table('tdms_permissions')->insert(['permission_code' => $code, 'description' => $description]);
                    $permId = (int) $this->db->insertID();
                } else {
                    $permId = (int) $perm['id'];
                }

                foreach ($adminRoleIds as $roleId) {
                    if ($this->db->table('user_role')->where('id', $roleId)->countAllResults() === 1
                        && $this->db->table('tdms_role_permissions')->where(['role_id' => $roleId, 'permission_id' => $permId])->countAllResults() === 0) {
                        $this->db->table('tdms_role_permissions')->insert([
                            'role_id'       => $roleId,
                            'permission_id' => $permId,
                            'created_at'    => $now,
                        ]);
                    }
                }
            }
        }
    }

    public function down()
    {
        $this->forge->dropTable('ops_role_scopes', true);
    }
}
