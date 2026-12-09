<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use DomainException;
use InvalidArgumentException;
use Throwable;

class TreasuryService
{
    public function __construct(private ?BaseConnection $db = null) { $this->db ??= db_connect(); }

    public function dashboard(): array
    {
        $today = date('Y-m-d');
        return [
            'today' => (float) $this->db->table('treasury_collections')->selectSum('amount')->where('status','posted')->where('collected_at >=',$today.' 00:00:00')->where('collected_at <',date('Y-m-d 00:00:00',strtotime('+1 day')))->get()->getRow('amount'),
            'month' => (float) $this->db->table('treasury_collections')->selectSum('amount')->where('status','posted')->where('collected_at >=',date('Y-m-01 00:00:00'))->get()->getRow('amount'),
            'unpaid' => (int) $this->db->table('treasury_assessments')->whereIn('status',['unpaid','partial','overdue'])->countAllResults(),
            'properties' => (int) $this->db->table('treasury_properties')->where('record_status','active')->countAllResults(),
            'open_shifts' => (int) $this->db->table('treasury_shifts')->where('status','open')->countAllResults(),
            'pending_payables' => (int) $this->db->table('treasury_payables')->where('status','pending')->countAllResults(),
            'recent' => $this->collections(10),
            'providers' => $this->settings(),
        ];
    }

    public function settings(): array
    {
        try { $rows = $this->db->table('treasury_settings')->get()->getResultArray(); } catch (Throwable) { $rows = []; }
        $values = [];
        foreach ($rows as $row) $values[$row['setting_key']] = $row['setting_value'];
        foreach (['receipt_prefix'=>'FORM51-','receipt_next'=>'1','receipt_header'=>'Municipal Treasury','discount_percent'=>'0','penalty_percent'=>'0','due_month'=>'3','due_day'=>'31','payment_provider'=>'','payment_endpoint'=>'','payment_merchant'=>'','payment_secret'=>'','gis_provider'=>'','gis_endpoint'=>'','gis_key'=>''] as $key=>$default) $values[$key] ??= $default;
        foreach (['payment_secret','gis_key'] as $secret) if (! empty($values[$secret])) { try { $values[$secret] = service('encrypter')->decrypt(base64_decode((string)$values[$secret],true) ?: ''); } catch (Throwable) { $values[$secret]=''; } }
        $values['payment_ready']=!empty($values['payment_provider'])&&!empty($values['payment_endpoint'])&&!empty($values['payment_merchant'])&&!empty($values['payment_secret']);
        $values['gis_ready']=!empty($values['gis_provider'])&&!empty($values['gis_endpoint']);
        return $values;
    }

    public function saveSettings(array $input): void
    {
        $allowed = ['receipt_prefix'=>100,'receipt_next'=>100,'receipt_header'=>180,'discount_percent'=>12,'penalty_percent'=>12,'due_month'=>2,'due_day'=>2,'payment_provider'=>30,'payment_endpoint'=>255,'payment_merchant'=>180,'payment_secret'=>4096,'gis_provider'=>40,'gis_endpoint'=>255,'gis_key'=>4096];
        $current = $this->settings(); $now = gmdate('Y-m-d H:i:s'); $values=[];
        foreach ($allowed as $key=>$max) {
            if (!array_key_exists($key,$input)) continue;
            $value = trim((string)$input[$key]);
            if ($value === '' && $key==='payment_secret' && (!array_key_exists('payment_provider',$input)||(string)$input['payment_provider']===(string)($current['payment_provider']??''))) $value=(string)($current[$key]??'');
            if ($value === '' && $key==='gis_key' && (!array_key_exists('gis_provider',$input)||(string)$input['gis_provider']===(string)($current['gis_provider']??''))) $value=(string)($current[$key]??'');
            if (mb_strlen($value)>$max) throw new InvalidArgumentException('A Treasury setting is longer than allowed.');
            if (in_array($key,['discount_percent','penalty_percent'],true) && (!is_numeric($value)||(float)$value<0||(float)$value>($key==='discount_percent'?100:1000))) throw new InvalidArgumentException('Discount rates must be 0–100 percent and penalty rates 0–1000 percent.');
            if ($key==='receipt_next' && (!ctype_digit($value)|| (int)$value<1)) throw new InvalidArgumentException('Enter a valid next receipt number.');
            if ($key==='receipt_next' && (int)$value<(int)$current['receipt_next']) throw new InvalidArgumentException('Receipt numbering cannot be moved backwards.');
            if (in_array($key,['receipt_prefix','receipt_header'],true) && $value==='') throw new InvalidArgumentException('Receipt prefix and header are required.');
            if ($key==='due_month' && (!ctype_digit($value)||(int)$value<1||(int)$value>12)) throw new InvalidArgumentException('Choose a valid assessment due month.');
            if ($key==='due_day' && (!ctype_digit($value)||(int)$value<1||(int)$value>31)) throw new InvalidArgumentException('Choose a valid assessment due day.');
            if (in_array($key,['payment_endpoint','gis_endpoint'],true) && $value!=='' && filter_var($value,FILTER_VALIDATE_URL)===false) throw new InvalidArgumentException('Provider endpoints must be valid URLs.');
            if ($key==='payment_provider' && !in_array($value,['','gcash','landbank','egovpay'],true)) throw new InvalidArgumentException('Choose GCash, LandBank, eGovPay, or no payment provider.');
            if ($key==='gis_provider' && !in_array($value,['','arcgis','geojson','other'],true)) throw new InvalidArgumentException('Choose a supported GIS provider option.');
            if (in_array($key,['payment_secret','gis_key'],true) && $value!=='') $value=base64_encode(service('encrypter')->encrypt($value));
            $values[$key]=$value;
        }
        $this->db->transBegin();
        try { foreach($values as $key=>$value){$exists=$this->db->table('treasury_settings')->where('setting_key',$key)->countAllResults();if($exists)$this->db->table('treasury_settings')->where('setting_key',$key)->update(['setting_value'=>$value,'updated_at'=>$now]);else $this->db->table('treasury_settings')->insert(['setting_key'=>$key,'setting_value'=>$value,'updated_at'=>$now]);}if(!$this->db->transStatus())throw new DomainException('Treasury settings could not be saved.');$this->db->transCommit(); }
        catch(Throwable $error){$this->db->transRollback();throw $error;}
    }

    public function taxClasses(): array { try{return $this->db->table('treasury_tax_classes')->orderBy('name')->get()->getResultArray();}catch(Throwable){return [];} }
    public function saveTaxClass(array $data, int $id=0): int
    {
        $name=trim((string)($data['name']??'')); $rate=$data['annual_rate']??'';
        if($name===''||mb_strlen($name)>120||!is_numeric($rate)||(float)$rate<0||(float)$rate>100) throw new InvalidArgumentException('Enter a tax class name and a rate from 0 to 100 percent.');
        $payload=['name'=>$name,'annual_rate'=>(float)$rate,'active'=>$id>0?(isset($data['active'])?1:0):1,'updated_at'=>gmdate('Y-m-d H:i:s')];
        if($id>0&&$this->db->table('treasury_tax_classes')->where('id',$id)->countAllResults()!==1)throw new InvalidArgumentException('Tax class not found.');
        if($id>0){$this->db->table('treasury_tax_classes')->where('id',$id)->update($payload);return $id;}
        $payload['created_at']=gmdate('Y-m-d H:i:s');$this->db->table('treasury_tax_classes')->insert($payload);return (int)$this->db->insertID();
    }

    public function properties(string $query=''): array
    {
        $b=$this->db->table('treasury_properties p')->select('p.*, c.cid')->join('cims_citizens c','c.id=p.owner_citizen_id','left')->where('p.record_status','active')->orderBy('p.property_code');
        if($query!=='')$b->groupStart()->like('p.property_code',$query)->orLike('p.owner_name',$query)->orLike('p.address',$query)->orLike('p.gis_reference',$query)->groupEnd();
        return $b->get()->getResultArray();
    }
    public function citizens(): array { return $this->db->table('cims_citizens')->select('id,cid,first_name,middle_name,last_name')->where('record_status','active')->orderBy('last_name')->get()->getResultArray(); }
    public function saveProperty(array $d,int $actor,int $id=0):int
    {
        $code=trim((string)($d['property_code']??''));$owner=trim((string)($d['owner_name']??''));$address=trim((string)($d['address']??''));$citizen=(int)($d['owner_citizen_id']??0)?:null;
        if($code===''||$owner===''||$address===''||mb_strlen($code)>80||mb_strlen($owner)>180||mb_strlen($address)>500)throw new InvalidArgumentException('Property code, owner, and address are required.');
        foreach(['latitude'=>[-90,90],'longitude'=>[-180,180]] as $field=>[$min,$max]) { $v=trim((string)($d[$field]??'')); if($v!==''&&(!is_numeric($v)||(float)$v<$min||(float)$v>$max))throw new InvalidArgumentException('Enter valid property coordinates.'); }
        if($citizen!==null&&$this->db->table('cims_citizens')->where(['id'=>$citizen,'record_status'=>'active'])->countAllResults()!==1)throw new InvalidArgumentException('Choose an active CIMS citizen.');
        $payload=['property_code'=>$code,'owner_citizen_id'=>$citizen,'owner_name'=>$owner,'address'=>$address,'barangay'=>trim((string)($d['barangay']??''))?:null,'latitude'=>trim((string)($d['latitude']??''))?:null,'longitude'=>trim((string)($d['longitude']??''))?:null,'gis_reference'=>trim((string)($d['gis_reference']??''))?:null,'updated_at'=>gmdate('Y-m-d H:i:s')];
        if($id>0){$this->db->table('treasury_properties')->where('id',$id)->update($payload);$this->audit($actor,'property.updated','property',$id);return $id;}
        $payload+=['created_by'=>$actor,'created_at'=>gmdate('Y-m-d H:i:s')];$this->db->table('treasury_properties')->insert($payload);$new=(int)$this->db->insertID();$this->audit($actor,'property.created','property',$new);return $new;
    }

    public function importProperties(string $path,int $actor):int
    {
        $file=fopen($path,'rb');if(!$file)throw new InvalidArgumentException('Unable to read the CSV file.');
        $this->db->transBegin();
        try{$headers=fgetcsv($file);if(!$headers)throw new InvalidArgumentException('CSV needs a header row.');$headers=array_map(static fn($v)=>strtolower(trim((string)$v)), $headers);$headers[0]=ltrim($headers[0],"\xEF\xBB\xBF");if(count($headers)!==count(array_unique($headers)))throw new InvalidArgumentException('CSV column names must be unique.');$required=['property_code','owner_name','address'];if(array_diff($required,$headers))throw new InvalidArgumentException('CSV columns required: property_code, owner_name, address.');$count=0;$rowNo=1;while(($row=fgetcsv($file))!==false){$rowNo++;$record=array_combine($headers,array_pad(array_slice($row,0,count($headers)),count($headers),''));try{$this->saveProperty($record,$actor);}catch(Throwable $e){throw new InvalidArgumentException('CSV row '.$rowNo.': '.$e->getMessage());}$count++;}if(!$this->db->transStatus())throw new DomainException('Property import could not be completed.');$this->db->transCommit();return $count;}catch(Throwable $e){$this->db->transRollback();throw $e;}finally{fclose($file);}
    }

    public function declarations(): array { return $this->db->table('treasury_declarations d')->select('d.*, p.property_code, p.owner_name, tc.name AS tax_class')->join('treasury_properties p','p.id=d.property_id')->join('treasury_tax_classes tc','tc.id=d.tax_class_id')->where('d.status','active')->orderBy('d.declaration_number')->get()->getResultArray(); }
    public function saveDeclaration(array $d,int $actor,int $id=0):int
    {
        $property=(int)($d['property_id']??0);$class=(int)($d['tax_class_id']??0);$number=trim((string)($d['declaration_number']??''));$effective=(string)($d['effective_date']??'');
        if($number===''||!$this->validDate($effective)||$this->db->table('treasury_properties')->where(['id'=>$property,'record_status'=>'active'])->countAllResults()!==1||$this->db->table('treasury_tax_classes')->where(['id'=>$class,'active'=>1])->countAllResults()!==1)throw new InvalidArgumentException('Choose an active property and tax class and enter a declaration number and valid date.');
        $values=[];foreach(['land_value','improvement_value','exemption_amount'] as $key){$v=$d[$key]??0;if(!is_numeric($v)||(float)$v<0)throw new InvalidArgumentException('Property values and exemption must be zero or greater.');$values[$key]=(float)$v;}
        $payload=['property_id'=>$property,'declaration_number'=>$number,'tax_class_id'=>$class]+$values+['effective_date'=>$effective,'updated_at'=>gmdate('Y-m-d H:i:s')];
        if($id>0){if($this->db->table('treasury_declarations')->where('id',$id)->countAllResults()!==1)throw new InvalidArgumentException('Tax declaration not found.');if($this->db->table('treasury_assessments')->where('declaration_id',$id)->countAllResults()>0)throw new DomainException('A declaration with assessment history cannot be edited. Create a new declaration to preserve the assessed record.');$this->db->table('treasury_declarations')->where('id',$id)->update($payload);$this->audit($actor,'declaration.updated','declaration',$id);return $id;}
        $payload+=['created_by'=>$actor,'created_at'=>gmdate('Y-m-d H:i:s')];$this->db->table('treasury_declarations')->insert($payload);$new=(int)$this->db->insertID();$this->audit($actor,'declaration.created','declaration',$new);return $new;
    }
    public function assessments():array
    {
        $rows=$this->db->table('treasury_assessments a')->select('a.*, d.declaration_number,p.property_code,p.owner_name')->join('treasury_declarations d','d.id=a.declaration_id')->join('treasury_properties p','p.id=d.property_id')->orderBy('a.tax_year','DESC')->orderBy('p.property_code')->get()->getResultArray();$penaltyRate=(float)$this->settings()['penalty_percent'];
        foreach($rows as &$a){if(in_array($a['status'],['unpaid','partial','overdue'],true)&&$a['due_date']<date('Y-m-d')){$a['penalty']=round((float)$a['base_tax']*$penaltyRate/100,2);$a['amount_due']=max(0,(float)$a['base_tax']-(float)$a['discount']+(float)$a['penalty']);$a['status']=(float)$a['amount_paid']>0?'partial':'overdue';}}unset($a);return $rows;
    }
    public function createAssessment(array $d,int $actor):int
    {
        $decl=(int)($d['declaration_id']??0);$year=(int)($d['tax_year']??0);$declaration=$this->db->table('treasury_declarations d')->select('d.*,tc.annual_rate')->join('treasury_tax_classes tc','tc.id=d.tax_class_id')->where(['d.id'=>$decl,'d.status'=>'active'])->get()->getRowArray();
        if(!$declaration||$year<2000||$year>2200)throw new InvalidArgumentException('Choose an active declaration and valid tax year.');
        if($this->db->table('treasury_assessments')->where(['declaration_id'=>$decl,'tax_year'=>$year])->countAllResults()>0)throw new DomainException('This declaration already has an assessment for the selected year.');
        $settings=$this->settings();$taxable=max(0,(float)$declaration['land_value']+(float)$declaration['improvement_value']-(float)$declaration['exemption_amount']);$rate=(float)$declaration['annual_rate'];$base=round($taxable*$rate/100,2);$discount=round($base*(float)$settings['discount_percent']/100,2);$penalty=0.0;
        $month=(int)$settings['due_month'];$day=min((int)$settings['due_day'],cal_days_in_month(CAL_GREGORIAN,$month,$year));$due=sprintf('%04d-%02d-%02d',$year,$month,$day);if(date('Y-m-d')>$due)$penalty=round($base*(float)$settings['penalty_percent']/100,2);
        $this->db->table('treasury_assessments')->insert(['declaration_id'=>$decl,'tax_year'=>$year,'taxable_value'=>$taxable,'rate'=>$rate,'base_tax'=>$base,'discount'=>$discount,'penalty'=>$penalty,'amount_due'=>max(0,$base-$discount+$penalty),'due_date'=>$due,'status'=>'unpaid','assessed_by'=>$actor,'created_at'=>gmdate('Y-m-d H:i:s')]);$id=(int)$this->db->insertID();$this->audit($actor,'assessment.created','assessment',$id);return $id;
    }

    public function shifts(int $actor=0):array{$b=$this->db->table('treasury_shifts s')->select('s.*,u.username')->join('users u','u.id=s.cashier_id','left')->orderBy('s.opened_at','DESC');if($actor>0)$b->where('s.cashier_id',$actor);return $b->get()->getResultArray();}
    public function openShift(int $actor,float $opening):int
    {
        if($opening<0)throw new InvalidArgumentException('Opening cash cannot be negative.');$this->db->transBegin();if($this->db->DBDriver==='MySQLi')$this->db->query('SELECT id FROM users WHERE id = ? FOR UPDATE',[$actor]);
        if($this->db->table('treasury_shifts')->where(['cashier_id'=>$actor,'status'=>'open'])->countAllResults()>0){$this->db->transRollback();throw new DomainException('Close your current shift before opening another.');}
        $this->db->table('treasury_shifts')->insert(['cashier_id'=>$actor,'opened_at'=>gmdate('Y-m-d H:i:s'),'opening_cash'=>$opening,'status'=>'open']);$id=(int)$this->db->insertID();$this->audit($actor,'shift.opened','shift',$id);if(!$this->db->transStatus()){$this->db->transRollback();throw new DomainException('Cashier shift could not be opened.');}$this->db->transCommit();return $id;
    }
    public function closeShift(int $id,int $actor,float $counted,string $remarks=''):void
    {
        if($counted<0)throw new InvalidArgumentException('Counted cash cannot be negative.');$this->db->transBegin();if($this->db->DBDriver==='MySQLi')$shift=$this->db->query('SELECT * FROM treasury_shifts WHERE id = ? AND cashier_id = ? AND status = ? FOR UPDATE',[$id,$actor,'open'])->getRowArray();else $shift=$this->db->table('treasury_shifts')->where(['id'=>$id,'cashier_id'=>$actor,'status'=>'open'])->get()->getRowArray();if(!$shift){$this->db->transRollback();throw new DomainException('Open cashier shift not found.');}
        $cash=(float)$this->db->table('treasury_collections')->selectSum('amount')->where(['shift_id'=>$id,'payment_method'=>'cash','status'=>'posted'])->get()->getRow('amount');$expected=(float)$shift['opening_cash']+$cash;$variance=round($counted-$expected,2);
        $this->db->table('treasury_shifts')->where('id',$id)->update(['closed_at'=>gmdate('Y-m-d H:i:s'),'expected_cash'=>$expected,'counted_cash'=>$counted,'variance'=>$variance,'remarks'=>trim($remarks)?:null,'status'=>'closed']);$this->audit($actor,'shift.closed','shift',$id);
        if(!$this->db->transStatus()){$this->db->transRollback();throw new DomainException('Shift could not be balanced.');}$this->db->transCommit();
    }
    public function collections(int $limit=0):array{$b=$this->db->table('treasury_collections c')->select('c.*,r.serial_number')->join('treasury_receipts r','r.collection_id=c.id','left')->orderBy('c.collected_at','DESC');if($limit>0)$b->limit($limit);return $b->get()->getResultArray();}
    public function recordCollection(array $d,int $actor):int
    {
        $shiftId=(int)($d['shift_id']??0);$payer=trim((string)($d['payer_name']??''));$source=trim((string)($d['source']??''));$method=(string)($d['payment_method']??'');$amount=$d['amount']??'';$cheque=trim((string)($d['cheque_reference']??''));$paymentRef=trim((string)($d['payment_reference']??''));
        if($payer===''||$source===''||mb_strlen($payer)>180||mb_strlen($source)>120||!is_numeric($amount)||(float)$amount<=0||!in_array($method,['cash','cheque','epayment'],true)||mb_strlen($cheque)>120||mb_strlen($paymentRef)>160)throw new InvalidArgumentException('Enter a payer, source, valid payment method, positive amount, and references within their length limits.');
        if($method==='cheque'&&$cheque==='')throw new InvalidArgumentException('Enter the cheque reference.');
        $assessmentId=(int)($d['assessment_id']??0)?:null;$this->db->transBegin();
        if($this->db->DBDriver==='MySQLi')$shift=$this->db->query('SELECT * FROM treasury_shifts WHERE id = ? AND cashier_id = ? AND status = ? FOR UPDATE',[$shiftId,$actor,'open'])->getRowArray();else $shift=$this->db->table('treasury_shifts')->where(['id'=>$shiftId,'cashier_id'=>$actor,'status'=>'open'])->get()->getRowArray();if(!$shift){$this->db->transRollback();throw new DomainException('Open cashier shift not found.');}
        $a=null;if($assessmentId!==null){if($this->db->DBDriver==='MySQLi')$a=$this->db->query('SELECT * FROM treasury_assessments WHERE id = ? FOR UPDATE',[$assessmentId])->getRowArray();else $a=$this->db->table('treasury_assessments')->where('id',$assessmentId)->get()->getRowArray();if(!$a||!in_array($a['status'],['unpaid','partial','overdue'],true)){$this->db->transRollback();throw new InvalidArgumentException('Choose an unpaid assessment.');}if($a['due_date']<date('Y-m-d')){$penalty=round((float)$a['base_tax']*(float)$this->settings()['penalty_percent']/100,2);$due=max(0,(float)$a['base_tax']-(float)$a['discount']+$penalty);$a['penalty']=$penalty;$a['amount_due']=$due;$a['status']=(float)$a['amount_paid']>0?'partial':'overdue';$this->db->table('treasury_assessments')->where('id',$assessmentId)->update(['penalty'=>$penalty,'amount_due'=>$due,'status'=>$a['status']]);}if((float)$amount>(float)$a['amount_due']-(float)$a['amount_paid']+0.00001){$this->db->transRollback();throw new InvalidArgumentException('Collection amount exceeds the assessment balance.');}}
        $this->db->table('treasury_collections')->insert(['shift_id'=>$shiftId,'reference_number'=>'PENDING','payer_name'=>$payer,'source'=>$source,'assessment_id'=>$assessmentId,'payment_method'=>$method,'amount'=>(float)$amount,'cheque_reference'=>$cheque?:null,'payment_reference'=>$paymentRef?:null,'status'=>'posted','collected_by'=>$actor,'collected_at'=>gmdate('Y-m-d H:i:s')]);$id=(int)$this->db->insertID();$receipt=$this->nextReceiptNumber($id);$this->db->table('treasury_collections')->where('id',$id)->update(['reference_number'=>$receipt]);$this->db->table('treasury_receipts')->insert(['collection_id'=>$id,'serial_number'=>$receipt,'created_at'=>gmdate('Y-m-d H:i:s')]);
        if($assessmentId!==null){$paid=(float)$a['amount_paid']+(float)$amount;$status=$paid >= (float)$a['amount_due']?'paid':((string)$a['status']==='overdue'?'overdue':'partial');$this->db->table('treasury_assessments')->where('id',$assessmentId)->update(['amount_paid'=>$paid,'status'=>$status]);}
        $this->audit($actor,'collection.posted','collection',$id);if(!$this->db->transStatus()){$this->db->transRollback();throw new DomainException('Collection could not be posted.');}$this->db->transCommit();return $id;
    }
    private function nextReceiptNumber(int $id):string
    {
        if($this->db->DBDriver==='MySQLi')$row=$this->db->query("SELECT setting_value FROM treasury_settings WHERE setting_key = 'receipt_next' FOR UPDATE")->getRowArray();else $row=$this->db->table('treasury_settings')->where('setting_key','receipt_next')->get()->getRowArray();
        $settings=$this->settings();$number=(int)($row['setting_value']??$settings['receipt_next']);$prefix=(string)$settings['receipt_prefix'];$now=gmdate('Y-m-d H:i:s');if($row===null)$this->db->table('treasury_settings')->insert(['setting_key'=>'receipt_next','setting_value'=>(string)($number+1),'updated_at'=>$now]);else $this->db->table('treasury_settings')->where('setting_key','receipt_next')->update(['setting_value'=>(string)($number+1),'updated_at'=>$now]);return $prefix.str_pad((string)$number,7,'0',STR_PAD_LEFT);
    }
    public function receipt(int $id):?array{return $this->db->table('treasury_collections c')->select('c.*,r.serial_number,s.opened_at,u.username')->join('treasury_receipts r','r.collection_id=c.id')->join('treasury_shifts s','s.id=c.shift_id')->join('users u','u.id=c.collected_by','left')->where('c.id',$id)->get()->getRowArray();}

    public function payables():array{return $this->db->table('treasury_payables')->orderBy('created_at','DESC')->get()->getResultArray();}
    public function savePayable(array $d,int $actor):void{$payee=trim((string)($d['payee']??''));$desc=trim((string)($d['description']??''));$amount=$d['amount']??'';$date=trim((string)($d['due_date']??''));if($payee===''||$desc===''||!is_numeric($amount)||(float)$amount<=0||($date!==''&&!$this->validDate($date)))throw new InvalidArgumentException('Payee, description, positive amount, and a valid due date are required.');$this->db->table('treasury_payables')->insert(['payee'=>$payee,'description'=>$desc,'invoice_number'=>trim((string)($d['invoice_number']??''))?:null,'amount'=>(float)$amount,'due_date'=>$date?:null,'status'=>'pending','recorded_by'=>$actor,'created_at'=>gmdate('Y-m-d H:i:s'),'updated_at'=>gmdate('Y-m-d H:i:s')]);$this->audit($actor,'payable.created','payable',(int)$this->db->insertID());}
    public function markPayablePaid(int $id,int $actor):void{if($this->db->table('treasury_payables')->where(['id'=>$id,'status'=>'pending'])->countAllResults()!==1)throw new DomainException('Pending payable not found.');$this->db->table('treasury_payables')->where('id',$id)->update(['status'=>'paid','updated_at'=>gmdate('Y-m-d H:i:s')]);$this->audit($actor,'payable.paid','payable',$id);}
    public function deposits():array{$rows=$this->db->table('treasury_deposits')->orderBy('deposit_date','DESC')->get()->getResultArray();foreach($rows as &$row)$row['expected_amount']=$this->collectionDepositTotal($row['collection_start'],$row['collection_end']);return $rows;}
    public function saveDeposit(array $d,int $actor):void{$date=(string)($d['deposit_date']??'');$start=(string)($d['collection_start']??'');$end=(string)($d['collection_end']??'');$ref=trim((string)($d['bank_reference']??''));$amount=$d['amount']??'';if(!$this->validDate($date)||!$this->validDate($start)||!$this->validDate($end)||$start>$end||$ref===''||!is_numeric($amount)||(float)$amount<=0)throw new InvalidArgumentException('Enter a valid deposit, collection period, reference, and positive amount.');$this->db->table('treasury_deposits')->insert(['deposit_date'=>$date,'bank_reference'=>$ref,'amount'=>(float)$amount,'collection_start'=>$start,'collection_end'=>$end,'status'=>'pending','recorded_by'=>$actor,'created_at'=>gmdate('Y-m-d H:i:s'),'updated_at'=>gmdate('Y-m-d H:i:s')]);$this->audit($actor,'deposit.created','deposit',(int)$this->db->insertID());}
    public function reconcileDeposit(int $id,int $actor):void{$row=$this->db->table('treasury_deposits')->where(['id'=>$id,'status'=>'pending'])->get()->getRowArray();if(!$row)throw new DomainException('Pending deposit not found.');$expected=$this->collectionDepositTotal($row['collection_start'],$row['collection_end']);if(round((float)$row['amount'],2)!==$expected)throw new DomainException('Deposit amount does not match posted cash and cheque collections for the selected period (₱'.number_format($expected,2).').');$this->db->table('treasury_deposits')->where('id',$id)->update(['status'=>'reconciled','updated_at'=>gmdate('Y-m-d H:i:s')]);$this->audit($actor,'deposit.reconciled','deposit',$id);}
    public function revenueReport(string $from,string $to):array{if(!$this->validDate($from)||!$this->validDate($to)||$from>$to)throw new InvalidArgumentException('Choose a valid report date range.');return $this->db->table('treasury_collections')->select('DATE(collected_at) AS collection_date, payment_method, SUM(amount) AS total, COUNT(*) AS count',false)->where('status','posted')->where('DATE(collected_at) >=',$from)->where('DATE(collected_at) <=',$to)->groupBy(['DATE(collected_at)','payment_method'])->orderBy('collection_date')->get()->getResultArray();}
    public function revenueInsights(string $from,string $to):array
    {
        if(!$this->validDate($from)||!$this->validDate($to)||$from>$to)throw new InvalidArgumentException('Choose a valid report date range.');$start=new \DateTimeImmutable($from);$end=new \DateTimeImmutable($to);$days=(int)$start->diff($end)->format('%a')+1;$previousEnd=$start->modify('-1 day')->format('Y-m-d');$previousStart=$start->modify('-'.$days.' days')->format('Y-m-d');
        $sum=fn(string $a,string $b)=>(float)($this->db->table('treasury_collections')->selectSum('amount')->where('status','posted')->where('DATE(collected_at) >=',$a)->where('DATE(collected_at) <=',$b)->get()->getRow('amount')??0);
        $current=$sum($from,$to);$previous=$sum($previousStart,$previousEnd);$monthTotal=$sum(date('Y-m-01'),date('Y-m-d'));$day=(int)date('j');$monthDays=(int)date('t');
        return ['current'=>$current,'previous'=>$previous,'change'=>$previous>0?round(($current-$previous)/$previous*100,1):null,'forecast'=>round($monthTotal/max(1,$day)*$monthDays,2),'forecast_basis'=>$monthTotal,'elapsed_days'=>$day,'month_days'=>$monthDays];
    }
    public function permissions():array{$db=$this->db;$roles=\App\Models\ApplicationModel::resolveSessionRoleIds();if($roles===[])return [];return array_values(array_unique(array_column($db->table('treasury_role_permissions rp')->select('p.permission_code')->join('treasury_permissions p','p.id=rp.permission_id')->whereIn('rp.role_id',$roles)->get()->getResultArray(),'permission_code')));}
    public function permissionData(int $role):array{return ['roles'=>$this->db->table('user_role')->orderBy('role_name')->get()->getResultArray(),'permissions'=>$this->db->table('treasury_permissions')->orderBy('id')->get()->getResultArray(),'grants'=>array_column($this->db->table('treasury_role_permissions')->select('permission_id')->where('role_id',$role)->get()->getResultArray(),'permission_id')];}
    public function savePermissions(int $role,array $ids):void{$this->db->transBegin();$this->db->table('treasury_role_permissions')->where('role_id',$role)->delete();$valid=[];foreach(array_unique(array_map('intval',$ids)) as $id)if($this->db->table('treasury_permissions')->where('id',$id)->countAllResults()===1){$valid[]=$id;$this->db->table('treasury_role_permissions')->insert(['role_id'=>$role,'permission_id'=>$id,'created_at'=>gmdate('Y-m-d H:i:s')]);}$menu=$this->db->table('user_menu')->where('url','treasury')->get()->getRowArray();if($menu){$has=$valid!==[];$exists=$this->db->table('user_access')->where(['role_id'=>$role,'menu_id'=>$menu['id']])->countAllResults()>0;if($has&&!$exists)$this->db->table('user_access')->insert(['role_id'=>$role,'menu_id'=>$menu['id']]);if(!$has&&$exists)$this->db->table('user_access')->where(['role_id'=>$role,'menu_id'=>$menu['id']])->delete();$category=(int)$menu['menu_category'];if($has&&$this->db->table('user_access')->where(['role_id'=>$role,'menu_category_id'=>$category])->countAllResults()===0)$this->db->table('user_access')->insert(['role_id'=>$role,'menu_category_id'=>$category]);}if(!$this->db->transStatus()){$this->db->transRollback();throw new DomainException('Permissions could not be saved.');}$this->db->transCommit();}
    private function audit(int $actor,string $action,string $entity,int $id):void{$this->db->table('treasury_audit_logs')->insert(['actor_id'=>$actor,'action'=>$action,'entity_type'=>$entity,'entity_id'=>$id,'created_at'=>gmdate('Y-m-d H:i:s')]);}
    private function collectionDepositTotal(string $start,string $end):float{return round((float)$this->db->table('treasury_collections')->selectSum('amount')->where('status','posted')->whereIn('payment_method',['cash','cheque'])->where('DATE(collected_at) >=',$start)->where('DATE(collected_at) <=',$end)->get()->getRow('amount'),2);}
    private function validDate(string $date):bool{$d=\DateTimeImmutable::createFromFormat('!Y-m-d',$date);return $d!==false&&$d->format('Y-m-d')===$date;}
}
