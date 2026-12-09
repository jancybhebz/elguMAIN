<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateLegAuditLogsTable extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => [
                'type'           => 'BIGINT',
                'unsigned'       => true,
                'auto_increment' => true,
            ],
            'measure_id' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'from_status' => [
                'type'       => 'VARCHAR',
                'constraint' => 40,
            ],
            'to_status' => [
                'type'       => 'VARCHAR',
                'constraint' => 40,
            ],
            'acted_by' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
            ],
            'context_json' => [
                'type' => 'JSON',
                'null' => true,
            ],
            'ip_address' => [
                'type'       => 'VARCHAR',
                'constraint' => 45,
            ],
            'created_at' => [
                'type' => 'DATETIME',
            ],
        ]);

        $this->forge->addKey('id', true);
        $this->forge->addKey('created_at', false, false, 'idx_leg_audit_logs_created');
        $this->forge->addForeignKey('measure_id', 'leg_measures', 'id', 'CASCADE', 'RESTRICT', 'fk_leg_audit_measure');
        $this->forge->addForeignKey('acted_by', 'users', 'id', 'CASCADE', 'RESTRICT', 'fk_leg_audit_acted_by');

        $this->forge->createTable('leg_audit_logs', true, [
            'ENGINE'          => 'InnoDB',
            'DEFAULT CHARSET' => 'utf8mb4',
            'COLLATE'         => 'utf8mb4_unicode_ci',
        ]);
    }

    public function down()
    {
        $this->forge->dropTable('leg_audit_logs', true);
    }
}
