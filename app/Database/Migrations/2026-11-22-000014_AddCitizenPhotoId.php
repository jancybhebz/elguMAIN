<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddCitizenPhotoId extends Migration
{
    public function up()
    {
        $this->forge->addColumn('cims_citizens', [
            'photo_id' => ['type' => 'MEDIUMBLOB', 'null' => true],
        ]);
    }

    public function down()
    {
        $this->forge->dropColumn('cims_citizens', 'photo_id');
    }
}
