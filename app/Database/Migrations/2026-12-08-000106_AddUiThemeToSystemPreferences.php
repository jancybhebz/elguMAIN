<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddUiThemeToSystemPreferences extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('system_preferences')) {
            return;
        }

        $columns = [
            'ui_theme_preset' => [
                'type'       => 'VARCHAR',
                'constraint' => 64,
                'default'    => 'elgu-default',
                'null'       => true,
            ],
            'ui_theme_json' => [
                'type' => 'TEXT',
                'null' => true,
            ],
            'ui_custom_templates_json' => [
                'type' => 'TEXT',
                'null' => true,
            ],
        ];

        $toAdd = [];
        foreach ($columns as $name => $definition) {
            if (! $this->db->fieldExists($name, 'system_preferences')) {
                $toAdd[$name] = $definition;
            }
        }

        if ($toAdd !== []) {
            $this->forge->addColumn('system_preferences', $toAdd);
        }
    }

    public function down()
    {
        if (! $this->db->tableExists('system_preferences')) {
            return;
        }

        $columns = ['ui_theme_preset', 'ui_theme_json', 'ui_custom_templates_json'];
        $existing = array_filter(
            $columns,
            fn (string $column): bool => $this->db->fieldExists($column, 'system_preferences')
        );

        if ($existing !== []) {
            $this->forge->dropColumn('system_preferences', $existing);
        }
    }
}
