<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateTdmsTypeCatalogs extends Migration
{
    public function up()
    {
        $this->createCatalog('tdms_request_types');
        $this->createCatalog('tdms_document_types');
        $settings = [];
        if ($this->db->tableExists('tdms_settings')) foreach ($this->db->table('tdms_settings')->whereIn('setting_key',['request_types','document_types'])->get()->getResultArray() as $row) $settings[$row['setting_key']] = $row['setting_value'];
        foreach (array_filter(array_map('trim', explode(',', (string)($settings['request_types'] ?? 'General request')))) as $name) $this->db->table('tdms_request_types')->ignore(true)->insert(['name'=>mb_substr($name,0,100),'active'=>1,'created_at'=>gmdate('Y-m-d H:i:s')]);
        foreach (array_filter(array_map('trim', explode(',', (string)($settings['document_types'] ?? 'Application,Correspondence,Supporting document')))) as $name) $this->db->table('tdms_document_types')->ignore(true)->insert(['name'=>mb_substr($name,0,100),'active'=>1,'created_at'=>gmdate('Y-m-d H:i:s')]);
    }

    public function down()
    {
        $this->forge->dropTable('tdms_document_types',true);$this->forge->dropTable('tdms_request_types',true);
    }

    private function createCatalog(string $table): void
    {
        $this->forge->addField(['id'=>['type'=>'BIGINT','constraint'=>20,'unsigned'=>true,'auto_increment'=>true],'name'=>['type'=>'VARCHAR','constraint'=>100],'active'=>['type'=>'TINYINT','constraint'=>1,'default'=>1],'created_at'=>['type'=>'DATETIME'],'updated_at'=>['type'=>'DATETIME','null'=>true]]);
        $this->forge->addKey('id',true);$this->forge->addKey('active');$this->forge->addUniqueKey('name','uq_'.$table.'_name');
        $options=$this->db->DBDriver==='MySQLi'?['ENGINE'=>'InnoDB','CHARACTER SET'=>'utf8mb4','COLLATE'=>'utf8mb4_unicode_ci']:[];
        $this->forge->createTable($table,true,$options);
    }
}
