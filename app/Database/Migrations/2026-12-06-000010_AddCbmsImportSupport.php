<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AddCbmsImportSupport extends Migration
{
    public function up()
    {
        if (! $this->db->tableExists('cims_cbms_household_links')) {
            $this->forge->addField([
                'id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true, 'auto_increment' => true],
                'cbms_household_uuid' => ['type' => 'VARCHAR', 'constraint' => 64],
                'household_id' => ['type' => 'BIGINT', 'constraint' => 20, 'unsigned' => true],
                'husn' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
                'hsn' => ['type' => 'VARCHAR', 'constraint' => 30, 'null' => true],
                'created_at' => ['type' => 'DATETIME'],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('cbms_household_uuid', 'uq_cims_cbms_hh_uuid');
            $this->forge->addKey('household_id');
            $this->forge->addForeignKey('household_id', 'cims_households', 'id', 'CASCADE', 'CASCADE');
            $options = $this->db->DBDriver === 'MySQLi'
                ? ['ENGINE' => 'InnoDB', 'CHARACTER SET' => 'utf8mb4', 'COLLATE' => 'utf8mb4_unicode_ci']
                : [];
            $this->forge->createTable('cims_cbms_household_links', true, $options);
        }

        $group = $this->db->table('cims_classification_groups')->where('code', 'source_module')->get()->getRowArray();
        if ($group === null) {
            $this->db->table('cims_classification_groups')->insert([
                'code' => 'source_module',
                'name' => 'Source module',
                'is_multiple' => 1,
                'active' => 1,
                'created_at' => gmdate('Y-m-d H:i:s'),
            ]);
            $groupId = (int) $this->db->insertID();
        } else {
            $groupId = (int) $group['id'];
        }

        if ($this->db->table('cims_classifications')->where(['group_id' => $groupId, 'code' => 'cbms_resident'])->countAllResults() === 0) {
            $this->db->table('cims_classifications')->insert([
                'group_id' => $groupId,
                'code' => 'cbms_resident',
                'name' => 'CBMS resident',
                'active' => 1,
                'created_at' => gmdate('Y-m-d H:i:s'),
            ]);
        }
    }

    public function down()
    {
        if ($this->db->tableExists('cims_cbms_household_links')) {
            $this->forge->dropTable('cims_cbms_household_links', true);
        }

        $group = $this->db->table('cims_classification_groups')->where('code', 'source_module')->get()->getRowArray();
        if ($group !== null) {
            $row = $this->db->table('cims_classifications')->select('id')
                ->where(['group_id' => $group['id'], 'code' => 'cbms_resident'])
                ->get()->getRowArray();
            if ($row !== null) {
                $this->db->table('cims_citizen_classifications')->where('classification_id', $row['id'])->delete();
                $this->db->table('cims_classifications')->where('id', $row['id'])->delete();
            }
        }
    }
}
