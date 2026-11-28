<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateCimsModuleSync extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'source_module' => ['type' => 'VARCHAR', 'constraint' => 40],
            'source_id' => ['type' => 'VARCHAR', 'constraint' => 255],
            'citizen_id' => ['type' => 'BIGINT', 'unsigned' => true],
            'created_at' => ['type' => 'DATETIME'],
            'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]);
        $this->forge->addKey('id', true);
        $this->forge->addUniqueKey(['source_module', 'source_id']);
        $this->forge->addKey('citizen_id');
        $this->forge->addForeignKey('citizen_id', 'cims_citizens', 'id', 'CASCADE', 'CASCADE');
        $this->forge->createTable('cims_module_sync_links');

        $group = $this->db->table('cims_classification_groups')->where('code', 'source_module')->get()->getRowArray();
        if ($group === null) {
            $this->db->table('cims_classification_groups')->insert([
                'code' => 'source_module', 'name' => 'Source module', 'is_multiple' => 1, 'active' => 1, 'created_at' => gmdate('Y-m-d H:i:s'),
            ]);
            $groupId = (int) $this->db->insertID();
        } else {
            $groupId = (int) $group['id'];
        }
        foreach ([
            'waterworks_consumer' => 'Waterworks consumer',
            'business_establishment_owner' => 'Business establishment owner',
            'hr_employee' => 'HR employee',
        ] as $code => $name) {
            if ($this->db->table('cims_classifications')->where(['group_id' => $groupId, 'code' => $code])->countAllResults() === 0) {
                $this->db->table('cims_classifications')->insert(['group_id' => $groupId, 'code' => $code, 'name' => $name, 'active' => 1, 'created_at' => gmdate('Y-m-d H:i:s')]);
            }
        }
    }

    public function down()
    {
        $this->forge->dropTable('cims_module_sync_links', true);
        $group = $this->db->table('cims_classification_groups')->where('code', 'source_module')->get()->getRowArray();
        if ($group !== null) {
            $codes = ['waterworks_consumer', 'business_establishment_owner', 'hr_employee'];
            $ids = array_column($this->db->table('cims_classifications')->select('id')->where('group_id', $group['id'])->whereIn('code', $codes)->get()->getResultArray(), 'id');
            if ($ids !== []) {
                $this->db->table('cims_citizen_classifications')->whereIn('classification_id', $ids)->delete();
                $this->db->table('cims_classifications')->whereIn('id', $ids)->delete();
            }
            if ($this->db->table('cims_classifications')->where('group_id', $group['id'])->countAllResults() === 0) {
                $this->db->table('cims_classification_groups')->where('id', $group['id'])->delete();
            }
        }
    }
}
