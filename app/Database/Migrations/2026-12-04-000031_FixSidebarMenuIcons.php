<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class FixSidebarMenuIcons extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('user_menu')) {
            return;
        }

        $this->db->table('user_menu')
            ->where('icon', 'landmark')
            ->update(['icon' => 'dollar-sign']);

        $this->db->table('user_menu')
            ->where('icon', 'files')
            ->update(['icon' => 'folder']);
    }

    public function down()
    {
        if (! $this->db->tableExists('user_menu')) {
            return;
        }

        $this->db->table('user_menu')
            ->where('url', 'treasury')
            ->where('icon', 'dollar-sign')
            ->update(['icon' => 'landmark']);

        $this->db->table('user_menu')
            ->where('url', 'transaction-documents')
            ->where('icon', 'folder')
            ->update(['icon' => 'files']);
    }
}
