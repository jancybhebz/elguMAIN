<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/** Adds sort_order to user_menu_category for configurable sidebar category ordering. */
class AddSortOrderToUserMenuCategory extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('user_menu_category') || $this->db->fieldExists('sort_order', 'user_menu_category')) {
            return;
        }

        $this->forge->addColumn('user_menu_category', [
            'sort_order' => [
                'type'       => 'INT',
                'constraint' => 11,
                'unsigned'   => true,
                'default'    => 0,
                'after'      => 'menu_category',
            ],
        ]);

        $rows = $this->db->table('user_menu_category')
            ->select('id')
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $order = 1;
        foreach ($rows as $row) {
            $this->db->table('user_menu_category')
                ->where('id', (int) $row['id'])
                ->update(['sort_order' => $order++]);
        }
    }

    public function down()
    {
        if ($this->db->tableExists('user_menu_category') && $this->db->fieldExists('sort_order', 'user_menu_category')) {
            $this->forge->dropColumn('user_menu_category', 'sort_order');
        }
    }
}
