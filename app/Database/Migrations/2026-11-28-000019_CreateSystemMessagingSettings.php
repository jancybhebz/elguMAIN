<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSystemMessagingSettings extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'channel' => ['type' => 'VARCHAR', 'constraint' => 16],
            'provider' => ['type' => 'VARCHAR', 'constraint' => 32],
            'settings_encrypted' => ['type' => 'TEXT'],
            'updated_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('channel', true);
        $this->forge->createTable('system_messaging_settings', true, ['ENGINE' => 'InnoDB', 'CHARACTER SET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);
    }

    public function down()
    {
        $this->forge->dropTable('system_messaging_settings', true);
    }
}
