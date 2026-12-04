<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Bearer tokens for Waterworks Meter Reader mobile clients and idempotent reading UUIDs. */
class CreateWaterworksMobileTokens extends Migration
{
    public function up()
    {
        $options = $this->db->DBDriver === 'MySQLi'
            ? ['ENGINE' => 'InnoDB', 'CHARACTER SET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']
            : [];

        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
            'user_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
            'device_id' => ['type' => 'VARCHAR', 'constraint' => 100],
            'device_name' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
            'token_hash' => ['type' => 'CHAR', 'constraint' => 64],
            'last_used_at' => ['type' => 'DATETIME', 'null' => true],
            'expires_at' => ['type' => 'DATETIME'],
            'revoked_at' => ['type' => 'DATETIME', 'null' => true],
            'created_at' => ['type' => 'DATETIME'],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey('token_hash', 'uq_ww_mobile_token_hash');
        $this->forge->addKey(['user_id', 'revoked_at']);
        $this->forge->addForeignKey('user_id', 'users', 'id', 'CASCADE', 'CASCADE', 'fk_ww_mobile_token_user');
        $this->forge->createTable('waterworks_mobile_tokens', true, $options);

        if (! $this->db->fieldExists('client_uuid', 'waterworks_transactions')) {
            $this->forge->addColumn('waterworks_transactions', [
                'client_uuid' => ['type' => 'CHAR', 'constraint' => 36, 'null' => true, 'after' => 'billing_number'],
            ]);
            $this->forge->addKey('client_uuid', false, true, 'uq_waterworks_transaction_client_uuid');
            $this->forge->processIndexes('waterworks_transactions');
        }
    }

    public function down()
    {
        $this->forge->dropTable('waterworks_mobile_tokens', true);
        if ($this->db->fieldExists('client_uuid', 'waterworks_transactions')) {
            $this->forge->dropColumn('waterworks_transactions', 'client_uuid');
        }
    }
}
