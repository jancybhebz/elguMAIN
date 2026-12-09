<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Adds private profile-photo references to shared user accounts. */
class AddUserProfilePhotos extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('users') && ! $this->db->fieldExists('profile_photo_path', 'users')) {
            $this->forge->addColumn('users', [
                'profile_photo_path' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true, 'after' => 'office_id'],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->tableExists('users') && $this->db->fieldExists('profile_photo_path', 'users')) {
            $this->forge->dropColumn('users', 'profile_photo_path');
        }
    }
}
