<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;
use RuntimeException;

class AddProductionIndexes extends Migration
{
    public function up()
    {
        $hasTimestampIndex = false;
        foreach ($this->db->getIndexData('sessions') as $index) {
            if (in_array('timestamp', $index->fields, true)) {
                $hasTimestampIndex = true;
                if ($index->type === 'UNIQUE') {
                    $this->forge->dropKey('sessions', $index->name, false);
                    $hasTimestampIndex = false;
                }
            }
        }
        if (! $hasTimestampIndex) {
            $this->forge->addKey('timestamp');
            $this->forge->processIndexes('sessions');
        }

        foreach ([
            ['user_menu_category', 'menu_category'],
            ['user_menu', 'title'],
            ['user_menu', 'url'],
            ['user_submenu', 'title'],
            ['user_submenu', 'url'],
            ['user_role', 'role_name'],
            ['users', 'username'],
        ] as [$table, $column]) {
            $this->assertUnique($table, [$column]);
        }

        // The old schema used zero as a sentinel for the three mutually
        // exclusive access types. NULL permits unique indexes per access type.
        foreach (['menu_category_id', 'menu_id', 'submenu_id'] as $column) {
            $this->db->table('user_access')->set($column, null)->where($column, 0)->update();
        }

        $this->forge->modifyColumn('user_access', [
            'menu_category_id' => ['name' => 'menu_category_id', 'type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'menu_id'           => ['name' => 'menu_id', 'type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
            'submenu_id'        => ['name' => 'submenu_id', 'type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => true],
        ]);

        foreach (['menu_category_id', 'menu_id', 'submenu_id'] as $column) {
            $this->assertUnique('user_access', ['role_id', $column], $column);
        }

        $this->forge->addUniqueKey('menu_category', 'uq_menu_category_name');
        $this->forge->processIndexes('user_menu_category');

        $this->forge->addUniqueKey('title', 'uq_user_menu_title');
        $this->forge->addUniqueKey('url', 'uq_user_menu_url');
        $this->forge->addKey('menu_category', false, false, 'idx_user_menu_category');
        $this->forge->processIndexes('user_menu');

        $this->forge->addUniqueKey('title', 'uq_user_submenu_title');
        $this->forge->addUniqueKey('url', 'uq_user_submenu_url');
        $this->forge->addKey('menu', false, false, 'idx_user_submenu_menu');
        $this->forge->processIndexes('user_submenu');

        $this->forge->addUniqueKey('role_name', 'uq_user_role_name');
        $this->forge->processIndexes('user_role');

        $this->forge->addUniqueKey('username', 'uq_users_username');
        $this->forge->addKey('role', false, false, 'idx_users_role');
        $this->forge->processIndexes('users');

        $this->forge->addUniqueKey(['role_id', 'menu_category_id'], 'uq_access_category');
        $this->forge->addUniqueKey(['role_id', 'menu_id'], 'uq_access_menu');
        $this->forge->addUniqueKey(['role_id', 'submenu_id'], 'uq_access_submenu');
        $this->forge->processIndexes('user_access');
    }

    public function down()
    {
        foreach ([
            ['user_access', 'uq_access_category'],
            ['user_access', 'uq_access_menu'],
            ['user_access', 'uq_access_submenu'],
            ['users', 'uq_users_username'],
            ['users', 'idx_users_role'],
            ['user_role', 'uq_user_role_name'],
            ['user_submenu', 'uq_user_submenu_title'],
            ['user_submenu', 'uq_user_submenu_url'],
            ['user_submenu', 'idx_user_submenu_menu'],
            ['user_menu', 'uq_user_menu_title'],
            ['user_menu', 'uq_user_menu_url'],
            ['user_menu', 'idx_user_menu_category'],
            ['user_menu_category', 'uq_menu_category_name'],
        ] as [$table, $key]) {
            $this->forge->dropKey($table, $key, false);
        }

        foreach (['menu_category_id', 'menu_id', 'submenu_id'] as $column) {
            $this->db->table('user_access')->set($column, 0)->where($column, null)->update();
        }
        $this->forge->modifyColumn('user_access', [
            'menu_category_id' => ['name' => 'menu_category_id', 'type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => false, 'default' => 0],
            'menu_id'           => ['name' => 'menu_id', 'type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => false, 'default' => 0],
            'submenu_id'        => ['name' => 'submenu_id', 'type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'null' => false, 'default' => 0],
        ]);
    }

    /** @param list<string> $columns */
    private function assertUnique(string $table, array $columns, ?string $notNullColumn = null): void
    {
        $tableSql = $this->db->escapeIdentifiers($this->db->prefixTable($table));
        $groupBy  = implode(', ', array_map(fn (string $column): string => $this->db->escapeIdentifiers($column), $columns));
        $where    = $notNullColumn === null ? '' : ' WHERE ' . $this->db->escapeIdentifiers($notNullColumn) . ' IS NOT NULL AND ' . $this->db->escapeIdentifiers($notNullColumn) . ' <> 0';
        $row     = $this->db->query(
            "SELECT {$groupBy} FROM {$tableSql}{$where} GROUP BY {$groupBy} HAVING COUNT(*) > 1 LIMIT 1"
        )->getRowArray();

        if ($row !== null) {
            throw new RuntimeException("Cannot add production indexes: duplicate values exist in {$table} (" . implode(', ', $columns) . ').');
        }
    }
}
