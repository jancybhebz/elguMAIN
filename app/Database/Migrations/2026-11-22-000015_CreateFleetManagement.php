<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateFleetManagement extends Migration
{
    private array $tables = [
        'fleet_permissions', 'fleet_role_permissions', 'fleet_audit_logs', 'fleet_numbering_series', 'fleet_print_templates',
        'fleet_cost_ledger', 'fleet_incident_reports', 'fleet_vehicle_documents', 'fleet_maintenance_records',
        'fleet_fuel_issuances', 'fleet_fuel_requests', 'fleet_trip_tickets', 'fleet_vehicle_assignments',
        'fleet_vehicles', 'fleet_drivers', 'fleet_settings',
    ];

    public function up()
    {
        $sql = file_get_contents(ROOTPATH . 'database/fleet_management.sql');
        foreach (explode(';', (string) $sql) as $statement) {
            $statement = trim($statement);
            if (str_starts_with($statement, 'CREATE TABLE IF NOT EXISTS `fleet_') || str_starts_with($statement, 'INSERT INTO `fleet_settings`')) {
                $this->db->query($statement);
            }
        }
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true],
            'series_code' => ['type' => 'VARCHAR', 'constraint' => 60], 'prefix' => ['type' => 'VARCHAR', 'constraint' => 30],
            'year_format' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'YYYYMM'], 'padding_length' => ['type' => 'INT', 'default' => 6],
            'current_number' => ['type' => 'INT', 'default' => 0], 'reset_frequency' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'monthly'],
            'status' => ['type' => 'VARCHAR', 'constraint' => 20, 'default' => 'active'], 'created_at' => ['type' => 'DATETIME', 'null' => true], 'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]); $this->forge->addKey('id', true); $this->forge->addUniqueKey('series_code'); $this->forge->createTable('fleet_numbering_series');
        $now = date('Y-m-d H:i:s');
        foreach ([['FLEET_VEHICLE','VEH','YYYY',6,'yearly'],['FLEET_DRIVER','DRV','YYYY',6,'yearly'],['FLEET_TRIP','TRIP','YYYYMM',6,'monthly'],['FLEET_FUEL_REQUEST','FREQ','YYYYMM',6,'monthly'],['FLEET_FUEL','FUEL','YYYYMM',6,'monthly'],['FLEET_MAINTENANCE','MNT','YYYYMM',6,'monthly'],['FLEET_INCIDENT','INC','YYYYMM',6,'monthly'],['FLEET_COST','FCOST','YYYYMM',6,'monthly']] as [$code,$prefix,$format,$length,$reset]) {
            $this->db->table('fleet_numbering_series')->insert(['series_code'=>$code,'prefix'=>$prefix,'year_format'=>$format,'padding_length'=>$length,'current_number'=>0,'reset_frequency'=>$reset,'status'=>'active','created_at'=>$now,'updated_at'=>$now]);
        }
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true], 'template_code' => ['type' => 'VARCHAR', 'constraint' => 80],
            'template_category' => ['type' => 'VARCHAR', 'constraint' => 80], 'template_name' => ['type' => 'VARCHAR', 'constraint' => 180],
            'header_html' => ['type' => 'TEXT', 'null' => true], 'body_html' => ['type' => 'LONGTEXT'], 'footer_html' => ['type' => 'TEXT', 'null' => true],
            'css' => ['type' => 'LONGTEXT', 'null' => true], 'status' => ['type' => 'VARCHAR', 'constraint' => 30, 'default' => 'approved'],
            'is_active' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1], 'created_at' => ['type' => 'DATETIME', 'null' => true], 'updated_at' => ['type' => 'DATETIME', 'null' => true],
        ]); $this->forge->addKey('id', true); $this->forge->addUniqueKey('template_code'); $this->forge->createTable('fleet_print_templates');
        $this->forge->addField([
            'id' => ['type' => 'BIGINT', 'unsigned' => true, 'auto_increment' => true], 'module' => ['type' => 'VARCHAR', 'constraint' => 40, 'default' => 'fleet'],
            'entity_type' => ['type' => 'VARCHAR', 'constraint' => 100], 'entity_id' => ['type' => 'BIGINT', 'unsigned' => true], 'action' => ['type' => 'VARCHAR', 'constraint' => 40],
            'old_values' => ['type' => 'JSON', 'null' => true], 'new_values' => ['type' => 'JSON', 'null' => true], 'remarks' => ['type' => 'TEXT', 'null' => true],
            'created_by' => ['type' => 'INT', 'unsigned' => true, 'null' => true], 'created_at' => ['type' => 'DATETIME', 'null' => true],
        ]); $this->forge->addKey('id', true); $this->forge->addKey(['entity_type','entity_id']); $this->forge->createTable('fleet_audit_logs');
        $this->forge->addField(['id'=>['type'=>'INT','unsigned'=>true,'auto_increment'=>true], 'permission_code'=>['type'=>'VARCHAR','constraint'=>100], 'permission_label'=>['type'=>'VARCHAR','constraint'=>180]]);
        $this->forge->addKey('id',true); $this->forge->addUniqueKey('permission_code'); $this->forge->createTable('fleet_permissions');
        $this->forge->addField(['id'=>['type'=>'BIGINT','unsigned'=>true,'auto_increment'=>true], 'role_id'=>['type'=>'INT','unsigned'=>true], 'permission_id'=>['type'=>'INT','unsigned'=>true]]);
        $this->forge->addKey('id',true); $this->forge->addUniqueKey(['role_id','permission_id']); $this->forge->addKey('role_id'); $this->forge->addKey('permission_id'); $this->forge->createTable('fleet_role_permissions');
        $permissions = [
            'dashboard.view'=>'View Fleet dashboard','vehicles.view'=>'View vehicles','vehicles.manage'=>'Manage vehicles','drivers.view'=>'View drivers','drivers.manage'=>'Manage drivers',
            'assignments.manage'=>'Manage vehicle assignments','trips.view'=>'View trip tickets','trips.manage'=>'Manage trip tickets','trips.approve'=>'Approve trip tickets','trips.dispatch'=>'Dispatch trips','trips.complete'=>'Complete trips',
            'fuel.view'=>'View fuel records','fuel.manage'=>'Manage fuel requests and issuance','maintenance.view'=>'View maintenance','maintenance.manage'=>'Manage maintenance','documents.manage'=>'Manage vehicle documents',
            'incidents.view'=>'View incidents','incidents.manage'=>'Manage incidents','costs.view'=>'View cost ledger','reports.view'=>'View reports','settings.manage'=>'Manage Fleet settings','permissions.manage'=>'Manage Fleet permissions'
        ];
        foreach ($permissions as $code=>$label) $this->db->table('fleet_permissions')->insert(['permission_code'=>$code,'permission_label'=>$label]);
        if ($this->db->table('user_role')->where('id',1)->countAllResults() > 0) {
            $rows=$this->db->table('fleet_permissions')->get()->getResultArray();
            foreach($rows as $row) $this->db->table('fleet_role_permissions')->insert(['role_id'=>1,'permission_id'=>$row['id']]);
        }
        $category=$this->db->table('user_menu_category')->where('menu_category','Fleet Management')->get()->getRowArray();
        if ($category===null) { $this->db->table('user_menu_category')->insert(['menu_category'=>'Fleet Management']); $categoryId=(int)$this->db->insertID(); }
        else $categoryId=(int)$category['id'];
        $menu=$this->db->table('user_menu')->where(['menu_category'=>$categoryId,'url'=>'fleet'])->get()->getRowArray();
        if ($menu===null) { $this->db->table('user_menu')->insert(['menu_category'=>$categoryId,'title'=>'Fleet Management','url'=>'fleet','icon'=>'truck','parent'=>0]); $menuId=(int)$this->db->insertID(); }
        else $menuId=(int)$menu['id'];
        if ($this->db->table('user_role')->where('id',1)->countAllResults()>0) {
            if ($this->db->table('user_access')->where(['role_id'=>1,'menu_category_id'=>$categoryId])->countAllResults()===0) $this->db->table('user_access')->insert(['role_id'=>1,'menu_category_id'=>$categoryId]);
            if ($this->db->table('user_access')->where(['role_id'=>1,'menu_id'=>$menuId])->countAllResults()===0) $this->db->table('user_access')->insert(['role_id'=>1,'menu_id'=>$menuId]);
        }
    }

    public function down()
    {
        $category=$this->db->table('user_menu_category')->where('menu_category','Fleet Management')->get()->getRowArray();
        if ($category!==null) {
            $menu=$this->db->table('user_menu')->where(['menu_category'=>$category['id'],'url'=>'fleet'])->get()->getRowArray();
            if ($menu!==null) { $this->db->table('user_access')->where('menu_id',$menu['id'])->delete(); $this->db->table('user_menu')->where('id',$menu['id'])->delete(); }
            $this->db->table('user_access')->where('menu_category_id',$category['id'])->delete(); $this->db->table('user_menu_category')->where('id',$category['id'])->delete();
        }
        foreach ($this->tables as $table) $this->forge->dropTable($table,true);
    }
}
