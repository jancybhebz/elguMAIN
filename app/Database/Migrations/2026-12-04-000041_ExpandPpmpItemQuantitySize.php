<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class ExpandPpmpItemQuantitySize extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('ppmp_items') && $this->db->fieldExists('quantity_size', 'ppmp_items')) {
            $this->forge->modifyColumn('ppmp_items', [
                'quantity_size' => [
                    'type' => 'TEXT',
                    'null' => false,
                ],
            ]);
        }
    }

    public function down()
    {
        if ($this->db->tableExists('ppmp_items') && $this->db->fieldExists('quantity_size', 'ppmp_items')) {
            $this->forge->modifyColumn('ppmp_items', [
                'quantity_size' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 255,
                    'null'       => false,
                ],
            ]);
        }
    }
}
