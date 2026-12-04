<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSystemSsoSettings extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'default' => 1],
            'enabled' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 0],
            'provider' => ['type' => 'VARCHAR', 'constraint' => 32, 'default' => 'entra_saml'],
            'settings_encrypted' => ['type' => 'TEXT'],
            'updated_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->createTable('system_sso_settings', true, ['ENGINE' => 'InnoDB', 'CHARACTER SET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']);
    }

    public function down()
    {
        $this->forge->dropTable('system_sso_settings', true);
    }
}
