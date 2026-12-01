<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class RemoveTdmsDownloadOtp extends Migration
{
    public function up()
    {
        $this->forge->dropColumn('tdms_documents', ['otp_hash', 'otp_expires_at', 'otp_attempts']);
        $this->db->table('tdms_settings')->where('setting_key', 'otp_minutes')->delete();
    }

    public function down()
    {
        $this->forge->addColumn('tdms_documents', [
            'otp_hash' => ['type' => 'CHAR', 'constraint' => 64, 'null' => true],
            'otp_expires_at' => ['type' => 'DATETIME', 'null' => true],
            'otp_attempts' => ['type' => 'TINYINT', 'constraint' => 3, 'default' => 0],
        ]);
        $exists = $this->db->table('tdms_settings')->where('setting_key', 'otp_minutes')->countAllResults();
        if ($exists === 0) $this->db->table('tdms_settings')->insert(['setting_key' => 'otp_minutes', 'setting_value' => '10', 'updated_at' => gmdate('Y-m-d H:i:s')]);
    }
}
