<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class FixSessionsPrimaryKey extends Migration
{
    public function up(): void
    {
        if (! $this->db->tableExists('sessions')) {
            return;
        }

        $tableName = $this->db->escapeIdentifiers($this->db->prefixTable('sessions'));
        $indexes   = $this->db->getIndexData('sessions');

        $primaryFields     = [];
        $hasTimestampIndex = false;

        foreach ($indexes as $index) {
            if ($index->name === 'PRIMARY' || $index->type === 'PRIMARY') {
                $primaryFields = $index->fields;
            } elseif (in_array('timestamp', $index->fields, true)) {
                $hasTimestampIndex = true;
            }
        }

        if ($primaryFields !== ['id']) {
            // Deduplicate any rows sharing the same session id, keeping the newest timestamp.
            if (in_array('timestamp', $primaryFields, true)) {
                $this->db->query(
                    "DELETE s1 FROM {$tableName} s1
                     INNER JOIN {$tableName} s2
                        ON s1.id = s2.id AND s1.timestamp < s2.timestamp"
                );
            }

            $alterParts = [];
            if ($primaryFields !== []) {
                $alterParts[] = 'DROP PRIMARY KEY';
            }
            $alterParts[] = 'ADD PRIMARY KEY (`id`)';

            if (! $hasTimestampIndex) {
                $alterParts[] = 'ADD INDEX `idx_sessions_timestamp` (`timestamp`)';
                $hasTimestampIndex = true;
            }

            $this->db->query("ALTER TABLE {$tableName} " . implode(', ', $alterParts));
        }

        if (! $hasTimestampIndex) {
            $this->db->query("ALTER TABLE {$tableName} ADD INDEX `idx_sessions_timestamp` (`timestamp`)");
        }
    }

    public function down(): void
    {
        // Intentionally left as no-op to preserve valid PRIMARY KEY (`id`) on sessions.
    }
}
