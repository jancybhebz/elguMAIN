<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateSharedDocumentTemplates extends Migration
{
    public function up()
    {
        $this->forge->addField([
            'id'=>['type'=>'BIGINT','unsigned'=>true,'auto_increment'=>true],
            'template_code'=>['type'=>'VARCHAR','constraint'=>100],
            'module_name'=>['type'=>'VARCHAR','constraint'=>80],
            'template_name'=>['type'=>'VARCHAR','constraint'=>120],
            'template_format'=>['type'=>'VARCHAR','constraint'=>20,'default'=>'document'],
            'content_html'=>['type'=>'MEDIUMTEXT'],
            'content_css'=>['type'=>'MEDIUMTEXT','null'=>true],
            'active'=>['type'=>'TINYINT','constraint'=>1,'default'=>1],
            'created_at'=>['type'=>'DATETIME'],
            'updated_at'=>['type'=>'DATETIME'],
        ]);
        $this->forge->addKey('id',true);
        $this->forge->addKey(['template_code','active']);
        $this->forge->createTable('document_templates');
        $category=$this->db->table('user_menu_category')->where('menu_category','Settings')->get()->getRowArray();
        if($category===null){$this->db->table('user_menu_category')->insert(['menu_category'=>'Settings']);$category=['id'=>(int)$this->db->insertID()];}
        if($category!==null){
            $menu=$this->db->table('user_menu')->where('url','template-designer')->get()->getRowArray();
            if($menu===null){$this->db->table('user_menu')->insert(['menu_category'=>$category['id'],'title'=>'Template Designer','url'=>'template-designer','icon'=>'file-text','parent'=>0]);$menuId=(int)$this->db->insertID();}
            else $menuId=(int)$menu['id'];
            if($this->db->tableExists('user_role')&&$this->db->table('user_role')->where('id',1)->countAllResults()>0&&$this->db->table('user_access')->where(['role_id'=>1,'menu_category_id'=>$category['id']])->countAllResults()===0)$this->db->table('user_access')->insert(['role_id'=>1,'menu_category_id'=>$category['id']]);
            if($this->db->tableExists('user_role')&&$this->db->table('user_role')->where('id',1)->countAllResults()>0&&$this->db->table('user_access')->where(['role_id'=>1,'menu_id'=>$menuId])->countAllResults()===0)$this->db->table('user_access')->insert(['role_id'=>1,'menu_id'=>$menuId]);
        }
    }

    public function down()
    {
        if($this->db->tableExists('user_menu')){$menu=$this->db->table('user_menu')->where('url','template-designer')->get()->getRowArray();if($menu){$this->db->table('user_access')->where('menu_id',$menu['id'])->delete();$this->db->table('user_menu')->where('id',$menu['id'])->delete();}}
        $this->forge->dropTable('document_templates',true);
    }
}
