<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddUserRoleAssignments extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('user_roles')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 11,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'user_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                ],
                'role_id' => [
                    'type'       => 'INT',
                    'constraint' => 11,
                    'unsigned'   => true,
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['user_id', 'role_id'], 'uniq_user_roles_user_role');
            $this->forge->addKey('role_id', false, false, 'idx_user_roles_role_id');
            $this->forge->createTable('user_roles', true);
        }

        if ($this->db->tableExists('users') && $this->db->tableExists('user_roles')) {
            $users = $this->db->table('users')
                ->select('id, role')
                ->where('role >', 0)
                ->get()
                ->getResultArray();

            $now = gmdate('Y-m-d H:i:s');
            foreach ($users as $user) {
                $userId = (int) ($user['id'] ?? 0);
                $roleId = (int) ($user['role'] ?? 0);
                if ($userId <= 0 || $roleId <= 0) {
                    continue;
                }
                $exists = $this->db->table('user_roles')
                    ->where(['user_id' => $userId, 'role_id' => $roleId])
                    ->countAllResults() > 0;
                if (! $exists) {
                    $this->db->table('user_roles')->insert([
                        'user_id'    => $userId,
                        'role_id'    => $roleId,
                        'created_at' => $now,
                    ]);
                }
            }
        }
    }

    public function down()
    {
        if ($this->db->tableExists('user_roles')) {
            $this->forge->dropTable('user_roles', true);
        }
    }
}
