<?php

namespace App\Controllers;

use App\Services\TreasuryService;
use Throwable;

class TreasuryController extends BaseController
{
    private TreasuryService $treasury;
    public function __construct() { $this->treasury = new TreasuryService(); }
    private function page(string $view,string $title,array $data=[]){return view($view,array_merge($this->data,['title'=>$title,'treasuryPermissions'=>$this->treasury->permissions()],$data));}
    private function actor():int{return (int)$this->session->get('userID');}
    private function error(Throwable $e):void{$this->session->setFlashdata('notif_error',$e->getMessage());}
    private function saved(string $message,string $path){$this->session->setFlashdata('notif_success',$message);return redirect()->to(base_url('treasury/'.$path));}

    public function dashboard(){return $this->page('treasury/dashboard','Treasury and Finance',['stats'=>$this->treasury->dashboard()]);}
    public function properties(){return $this->page('treasury/properties','RPTAS properties',['properties'=>$this->treasury->properties((string)$this->request->getGet('q')),'citizens'=>$this->treasury->citizens(),'keyword'=>(string)$this->request->getGet('q')]);}
    public function saveProperty(){try{$this->treasury->saveProperty($this->request->getPost(),$this->actor(),(int)$this->request->getPost('id'));return $this->saved('Property saved.','properties');}catch(Throwable $e){$this->error($e);return redirect()->to(base_url('treasury/properties'))->withInput();}}
    public function importProperties(){try{$file=$this->request->getFile('property_csv');if(!$file||!$file->isValid()||strtolower($file->getExtension())!=='csv')throw new \InvalidArgumentException('Choose a valid CSV file.');$count=$this->treasury->importProperties($file->getTempName(),$this->actor());$this->session->setFlashdata('notif_success',$count.' properties imported.');}catch(Throwable $e){$this->error($e);}return redirect()->to(base_url('treasury/properties'));}
    public function rptas(){return $this->page('treasury/rptas','RPTAS declarations and assessments',['properties'=>$this->treasury->properties(),'classes'=>$this->treasury->taxClasses(),'declarations'=>$this->treasury->declarations(),'assessments'=>$this->treasury->assessments()]);}
    public function saveDeclaration(){try{$this->treasury->saveDeclaration($this->request->getPost(),$this->actor(),(int)$this->request->getPost('id'));return $this->saved('Tax declaration saved.','rptas');}catch(Throwable $e){$this->error($e);return redirect()->to(base_url('treasury/rptas'))->withInput();}}
    public function createAssessment(){try{$id=$this->treasury->createAssessment($this->request->getPost(),$this->actor());$this->session->setFlashdata('notif_success','Assessment created.');}catch(Throwable $e){$this->error($e);}return redirect()->to(base_url('treasury/rptas'));}
    public function cashier(){return $this->page('treasury/cashier','Treasury cashier',['shifts'=>$this->treasury->shifts($this->actor()),'collections'=>$this->treasury->collections(30),'assessments'=>$this->treasury->assessments()]);}
    public function openShift(){try{$amount=$this->request->getPost('opening_cash');if(!is_numeric($amount)||(float)$amount<0)throw new \InvalidArgumentException('Enter a valid non-negative opening cash amount.');$this->treasury->openShift($this->actor(),(float)$amount);return $this->saved('Cashier shift opened.','cashier');}catch(Throwable $e){$this->error($e);return redirect()->to(base_url('treasury/cashier'))->withInput();}}
    public function closeShift(int $id){try{$amount=$this->request->getPost('counted_cash');if(!is_numeric($amount)||(float)$amount<0)throw new \InvalidArgumentException('Enter a valid non-negative counted cash amount.');$this->treasury->closeShift($id,$this->actor(),(float)$amount,(string)$this->request->getPost('remarks'));return $this->saved('Cashier shift balanced and closed.','cashier');}catch(Throwable $e){$this->error($e);return redirect()->to(base_url('treasury/cashier'));}}
    public function collect(){try{$id=$this->treasury->recordCollection($this->request->getPost(),$this->actor());return redirect()->to(base_url('treasury/receipt/'.$id));}catch(Throwable $e){$this->error($e);return redirect()->to(base_url('treasury/cashier'))->withInput();}}
    public function receipt(int $id){$receipt=$this->treasury->receipt($id);if(!$receipt)return $this->response->setStatusCode(404)->setBody('Receipt not found.');return $this->page('treasury/receipt','FORM-51 receipt',['receipt'=>$receipt,'settings'=>$this->treasury->settings()]);}
    public function finance(){return $this->page('treasury/finance','Payables and deposits',['payables'=>$this->treasury->payables(),'deposits'=>$this->treasury->deposits()]);}
    public function savePayable(){try{$this->treasury->savePayable($this->request->getPost(),$this->actor());return $this->saved('Payable recorded.','finance');}catch(Throwable $e){$this->error($e);return redirect()->to(base_url('treasury/finance'))->withInput();}}
    public function payPayable(int $id){try{$this->treasury->markPayablePaid($id,$this->actor());return $this->saved('Payable marked paid.','finance');}catch(Throwable $e){$this->error($e);return redirect()->to(base_url('treasury/finance'));}}
    public function saveDeposit(){try{$this->treasury->saveDeposit($this->request->getPost(),$this->actor());return $this->saved('Bank deposit recorded.','finance');}catch(Throwable $e){$this->error($e);return redirect()->to(base_url('treasury/finance'))->withInput();}}
    public function reconcileDeposit(int $id){try{$this->treasury->reconcileDeposit($id,$this->actor());return $this->saved('Bank deposit reconciled.','finance');}catch(Throwable $e){$this->error($e);return redirect()->to(base_url('treasury/finance'));}}
    public function reports(){ $from=(string)($this->request->getGet('from')??date('Y-m-01'));$to=(string)($this->request->getGet('to')??date('Y-m-d'));$rows=[];$insights=[];$error='';try{$rows=$this->treasury->revenueReport($from,$to);$insights=$this->treasury->revenueInsights($from,$to);}catch(Throwable $e){$error=$e->getMessage();}return $this->page('treasury/reports','Revenue reports',['rows'=>$rows,'insights'=>$insights,'from'=>$from,'to'=>$to,'reportError'=>$error]); }
    public function permissions(){if(!in_array('permissions.manage',$this->treasury->permissions(),true))return $this->response->setStatusCode(403)->setBody(view('pages/commons/forbidden'));$role=(int)($this->request->getGet('role')?:1);return $this->page('treasury/permissions','Treasury permissions',['permissionData'=>$this->treasury->permissionData($role),'selectedRole'=>$role]);}
    public function savePermissions(){ $role=(int)$this->request->getPost('role_id');try{if($role<1||db_connect()->table('user_role')->where('id',$role)->countAllResults()!==1)throw new \InvalidArgumentException('Choose a valid role.');$this->treasury->savePermissions($role,(array)$this->request->getPost('permissions'));$this->session->setFlashdata('notif_success','Treasury permissions saved.');}catch(Throwable $e){$this->error($e);}return redirect()->to(base_url('treasury/permissions?role='.$role)); }
}
