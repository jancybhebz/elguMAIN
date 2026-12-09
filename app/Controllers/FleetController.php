<?php

namespace App\Controllers;

use App\Services\Fleet\FleetService;
use Throwable;

class FleetController extends BaseController
{
    private FleetService $fleet;
    public function __construct() { $this->fleet=new FleetService(); }
    private function actor(): int { return (int)$this->session->get('userID'); }
    private function page(array $data=[])
    {
        $roleIds=\App\Models\ApplicationModel::resolveSessionRoleIds();
        $rows=$roleIds===[]?[]:db_connect()->table('fleet_role_permissions rp')->select('p.permission_code')->join('fleet_permissions p','p.id=rp.permission_id')->whereIn('rp.role_id',$roleIds)->get()->getResultArray();
        return view('fleet/index',array_merge($this->data,['title'=>'Fleet Management','fleetPermissions'=>array_values(array_unique(array_column($rows,'permission_code')))],$data));
    }
    private function result(array $result,string $ok,string $fail): void { $this->session->setFlashdata(!empty($result['success'])?'notif_success':'notif_error',$result['message']??(!empty($result['success'])?$ok:$fail)); }
    private function fields(array $names): array { $data=[]; foreach($names as $name)$data[$name]=$this->request->getPost($name); return $data; }
    public function index()
    {
        $this->fleet->ensure_schema();
        $search=trim((string)$this->request->getGet('search'));
        return $this->page(['search'=>$search,'summary'=>$this->fleet->get_dashboard_summary(),'vehicles'=>$this->fleet->get_vehicles($search),'assignments'=>$this->fleet->get_assignments(),'drivers'=>$this->fleet->get_drivers(),'active_drivers'=>$this->fleet->get_drivers(true),'offices'=>$this->fleet->get_offices(),'citizens'=>$this->fleet->get_citizens_for_select(),'trips'=>$this->fleet->get_trip_tickets(),'fuel_requests'=>$this->fleet->get_fuel_requests(),'fuel_issuances'=>$this->fleet->get_fuel_issuances(),'maintenance_records'=>$this->fleet->get_maintenance_records(),'vehicle_documents'=>$this->fleet->get_vehicle_documents(),'incidents'=>$this->fleet->get_incidents(),'cost_ledger'=>$this->fleet->get_cost_ledger(),'settings'=>$this->fleet->get_settings(),'vehicle_types'=>$this->fleet->get_setting_options('vehicle_type'),'fuel_types'=>$this->fleet->get_setting_options('fuel_type'),'maintenance_types'=>$this->fleet->get_setting_options('maintenance_type'),'document_types'=>$this->fleet->get_setting_options('document_type'),'trip_purposes'=>$this->fleet->get_setting_options('trip_purpose'),'reports'=>$this->fleet->get_reports(),'charts'=>$this->fleet->get_chart_data()]);
    }
    public function saveVehicle() { $r=$this->fleet->save_vehicle((int)$this->request->getPost('id'),$this->fields(['vehicle_code','plate_number','conduction_sticker','property_number','vehicle_type','make','model','year_model','engine_number','chassis_number','fuel_type','acquisition_date','acquisition_cost','assigned_office_id','assigned_driver_id','odometer_reading','status','remarks']),$this->actor()); $this->result($r,'Vehicle saved.','Unable to save vehicle.'); return redirect()->to(base_url('fleet#vehicles')); }
    public function archiveVehicle(int $id) { $r=$this->fleet->archive_vehicle($id,$this->actor()); $this->result($r,'Vehicle archived.','Unable to archive vehicle.'); return redirect()->to(base_url('fleet#vehicles')); }
    public function saveDriver() { $r=$this->fleet->save_driver((int)$this->request->getPost('id'),$this->fields(['driver_code','citizen_id','user_id','full_name','license_number','license_type','license_expiry_date','contact_number','assigned_office_id','employment_status','status','remarks']),$this->actor()); $this->result($r,'Driver saved.','Unable to save driver.'); return redirect()->to(base_url('fleet#drivers')); }
    public function saveAssignment() { $r=$this->fleet->save_assignment($this->fields(['vehicle_id','driver_id','office_id','assignment_purpose']),$this->actor()); $this->result($r,'Assignment saved.','Unable to save assignment.'); return redirect()->to(base_url('fleet#vehicles')); }
    public function saveTrip() { $r=$this->fleet->save_trip_ticket((int)$this->request->getPost('id'),$this->fields(['trip_ticket_number','requested_by','office_id','vehicle_id','driver_id','destination','purpose','passenger_count','passenger_names','start_odometer','departure_datetime','status','remarks']),$this->actor()); $this->result($r,'Trip ticket saved.','Unable to save trip ticket.'); return redirect()->to(base_url('fleet#trips')); }
    public function approveTrip(int $id) { $r=$this->fleet->approve_trip($id,$this->actor()); $this->result($r,'Trip ticket approved.','Unable to approve trip ticket.'); return redirect()->to(base_url('fleet#trips')); }
    public function dispatchTrip(int $id) { $r=$this->fleet->dispatch_trip($id,$this->actor()); $this->result($r,'Trip dispatched.','Unable to dispatch trip.'); return redirect()->to(base_url('fleet#trips')); }
    public function completeTrip() { $r=$this->fleet->complete_trip((int)$this->request->getPost('id'),$this->request->getPost('end_odometer'),$this->request->getPost('arrival_datetime'),$this->actor()); $this->result($r,'Trip completed.','Unable to complete trip.'); return redirect()->to(base_url('fleet#trips')); }
    public function cancelTrip(int $id) { $r=$this->fleet->cancel_trip($id,$this->actor()); $this->result($r,'Trip cancelled.','Unable to cancel trip.'); return redirect()->to(base_url('fleet#trips')); }
    public function saveFuelRequest() { $r=$this->fleet->save_fuel_request($this->fields(['vehicle_id','driver_id','trip_ticket_id','fuel_type','requested_liters','purpose','remarks']),$this->actor()); $this->result($r,'Fuel request saved.','Unable to save fuel request.'); return redirect()->to(base_url('fleet#fuel')); }
    public function issueFuel() { $r=$this->fleet->issue_fuel($this->fields(['fuel_reference_number','fuel_request_id','vehicle_id','driver_id','trip_ticket_id','fuel_type','liters_issued','unit_cost','odometer_reading','issued_at','vendor_name','receipt_number','remarks']),$this->actor()); $this->result($r,'Fuel issued.','Unable to issue fuel.'); return redirect()->to(base_url('fleet#fuel')); }
    public function saveMaintenance() { $r=$this->fleet->save_maintenance((int)$this->request->getPost('id'),$this->fields(['maintenance_number','vehicle_id','maintenance_type','service_date','odometer_reading','service_provider','parts_used','labor_cost','parts_cost','next_service_date','next_service_odometer','status','remarks']),$this->actor()); $this->result($r,'Maintenance record saved.','Unable to save maintenance.'); return redirect()->to(base_url('fleet#maintenance')); }
    public function completeMaintenance(int $id) { $r=$this->fleet->complete_maintenance($id,$this->actor()); $this->result($r,'Maintenance completed.','Unable to complete maintenance.'); return redirect()->to(base_url('fleet#maintenance')); }
    public function saveDocument() { $r=$this->fleet->save_vehicle_document((int)$this->request->getPost('id'),$this->fields(['vehicle_id','document_type','document_number','issue_date','expiry_date','file_attachment_id','status','remarks']),$this->actor()); $this->result($r,'Document saved.','Unable to save document.'); return redirect()->to(base_url('fleet#documents')); }
    public function saveIncident() { $r=$this->fleet->save_incident((int)$this->request->getPost('id'),$this->fields(['incident_number','vehicle_id','driver_id','trip_ticket_id','incident_date','location','description','damage_description','estimated_cost','reported_by','status','remarks']),$this->actor()); $this->result($r,'Incident saved.','Unable to save incident.'); return redirect()->to(base_url('fleet#incidents')); }
    public function saveSetting() { $r=$this->fleet->save_setting($this->fields(['setting_group','setting_key','setting_label','sort_order','status'])); $this->result($r,'Setting saved.','Unable to save setting.'); return redirect()->to(base_url('fleet#settings')); }
    public function printTrip(int $id) { $doc=$this->fleet->get_trip_ticket_print_document($id); return $doc===null?$this->response->setStatusCode(404):view('fleet/print_document',$doc); }
    public function printFuel(int $id) { $doc=$this->fleet->get_fuel_print_document($id); return $doc===null?$this->response->setStatusCode(404):view('fleet/print_document',$doc); }
    public function verifyVehicle(string $code='') { return $this->verify('vehicle',$code); }
    public function verifyTrip(string $code='') { return $this->verify('trip',$code); }
    public function verifyFuel(string $code='') { return $this->verify('fuel',$code); }
    private function verify(string $type,string $code) { return view('fleet/verify',['record'=>$this->fleet->verify_record($type,$code),'type'=>$type]); }
    public function permissions()
    {
        $roles=db_connect()->table('user_role')->orderBy('role_name')->get()->getResultArray();
        $items=db_connect()->table('fleet_permissions')->orderBy('id')->get()->getResultArray();
        $selected=(int)$this->request->getGet('role') ?: (int)($roles[0]['id']??0);
        $assigned=array_column(db_connect()->table('fleet_role_permissions')->select('permission_id')->where('role_id',$selected)->get()->getResultArray(),'permission_id');
        return view('fleet/permissions',array_merge($this->data,['title'=>'Fleet permissions','roles'=>$roles,'permissions'=>$items,'selectedRole'=>$selected,'assigned'=>$assigned]));
    }
    public function savePermissions()
    {
        $role=(int)$this->request->getPost('role_id'); $db=db_connect(); $db->transBegin();
        $db->table('fleet_role_permissions')->where('role_id',$role)->delete();
        foreach((array)$this->request->getPost('permissions') as $id) if($db->table('fleet_permissions')->where('id',(int)$id)->countAllResults()>0) $db->table('fleet_role_permissions')->insert(['role_id'=>$role,'permission_id'=>(int)$id]);
        if(!$db->transStatus()) { $db->transRollback(); $this->session->setFlashdata('notif_error','Unable to save permissions.'); }
        else { $db->transCommit(); $this->session->setFlashdata('notif_success','Fleet permissions saved.'); }
        return redirect()->to(base_url('fleet/permissions?role='.$role));
    }
}
