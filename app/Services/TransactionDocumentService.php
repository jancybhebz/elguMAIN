<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\Files\UploadedFile;
use DomainException;
use InvalidArgumentException;
use Throwable;

class TransactionDocumentService
{
    public function __construct(private ?BaseConnection $db = null) { $this->db ??= db_connect(); }

    public function settings(): array
    {
        $values = [];
        foreach ($this->db->table('tdms_settings')->get()->getResultArray() as $row) $values[$row['setting_key']] = $row['setting_value'];
        return $values + ['transaction_prefix'=>'TRX-','transaction_next'=>'1','default_sla_days'=>'5','notification_channel'=>'email','archive_retention_years'=>'7','max_document_mb'=>'10'];
    }

    public function requestTypes(bool $activeOnly = false): array { $builder=$this->db->table('tdms_request_types')->orderBy('name');if($activeOnly)$builder->where('active',1);return $builder->get()->getResultArray(); }
    public function documentTypes(bool $activeOnly = false): array { $builder=$this->db->table('tdms_document_types')->orderBy('name');if($activeOnly)$builder->where('active',1);return $builder->get()->getResultArray(); }

    public function saveSettings(array $input): void
    {
        $current = $this->settings();
        $values = [
            'transaction_prefix' => trim((string) ($input['transaction_prefix'] ?? '')),
            'transaction_next' => trim((string) ($input['transaction_next'] ?? '')),
            'default_sla_days' => trim((string) ($input['default_sla_days'] ?? '')),
            'notification_channel' => (string) ($input['notification_channel'] ?? ''),
            'archive_retention_years' => trim((string) ($input['archive_retention_years'] ?? '')),
            'max_document_mb' => trim((string) ($input['max_document_mb'] ?? '')),
        ];
        if ($values['transaction_prefix'] === '' || mb_strlen($values['transaction_prefix']) > 20 || preg_match('/\A[A-Za-z0-9._-]+\z/', $values['transaction_prefix']) !== 1) throw new InvalidArgumentException('Use a 1–20 character transaction prefix with letters, numbers, period, underscore, or hyphen.');
        foreach (['transaction_next'=>1,'default_sla_days'=>1,'archive_retention_years'=>1,'max_document_mb'=>1] as $key => $min) if (!ctype_digit($values[$key]) || (int)$values[$key] < $min || (int)$values[$key] > ($key === 'max_document_mb' ? 50 : 3650)) throw new InvalidArgumentException('Check transaction numbering, SLA, retention, and upload limit values.');
        if ((int)$values['transaction_next'] < (int)$current['transaction_next']) throw new InvalidArgumentException('The next transaction number cannot be moved backwards.');
        if (!in_array($values['notification_channel'], ['email','sms','both'], true)) throw new InvalidArgumentException('Choose email, SMS, or both for citizen notifications.');
        $this->db->transStart();
        foreach ($values as $key => $value) {$exists=$this->db->table('tdms_settings')->where('setting_key',$key)->countAllResults();if($exists)$this->db->table('tdms_settings')->where('setting_key', $key)->update(['setting_value'=>$value,'updated_at'=>gmdate('Y-m-d H:i:s')]);else $this->db->table('tdms_settings')->insert(['setting_key'=>$key,'setting_value'=>$value,'updated_at'=>gmdate('Y-m-d H:i:s')]);}
        $this->db->transComplete();
        if (!$this->db->transStatus()) throw new DomainException('Settings could not be saved.');
    }

    public function saveType(string $kind,int $id,string $name,bool $active,int $actor): int
    {
        $table=match($kind){'request'=>'tdms_request_types','document'=>'tdms_document_types',default=>throw new InvalidArgumentException('Unknown type catalog.')};
        $name=trim($name);if($name===''||mb_strlen($name)>100)throw new InvalidArgumentException('Enter a type name of 1 to 100 characters.');
        if($this->db->table($table)->where('name',$name)->where('id !=',$id)->countAllResults()>0)throw new InvalidArgumentException('That type name already exists.');
        $old=$id>0?$this->db->table($table)->where('id',$id)->get()->getRowArray():null;if($id>0&&!$old)throw new InvalidArgumentException('Type not found.');
        $now=gmdate('Y-m-d H:i:s');$payload=['name'=>$name,'active'=>$active?1:0,'updated_at'=>$now];
        if($id>0){$this->db->transStart();$this->db->table($table)->where('id',$id)->update($payload);if($old['name']!==$name){if($kind==='request'){$this->db->table('tdms_transactions')->where('request_type',$old['name'])->update(['request_type'=>$name]);$this->db->table('tdms_workflow_steps')->where('request_type',$old['name'])->update(['request_type'=>$name]);}else{$this->db->table('tdms_documents')->where('document_type',$old['name'])->update(['document_type'=>$name]);$this->db->table('tdms_workflow_steps')->where('document_type',$old['name'])->update(['document_type'=>$name]);}}$idResult=$id;}else{$payload['created_at']=$now;$this->db->table($table)->insert($payload);$idResult=(int)$this->db->insertID();}
        $this->audit($actor,'type.'.$kind.'.saved',$kind.'_type',$idResult,['name'=>$name,'active'=>$active]);if($id>0){$this->db->transComplete();if(!$this->db->transStatus())throw new DomainException('Type could not be saved.');}return $idResult;
    }

    public function deleteType(string $kind,int $id,int $actor): string
    {
        $table=match($kind){'request'=>'tdms_request_types','document'=>'tdms_document_types',default=>throw new InvalidArgumentException('Unknown type catalog.')};$row=$this->db->table($table)->where('id',$id)->get()->getRowArray();if(!$row)throw new InvalidArgumentException('Type not found.');
        $usage=$kind==='request'?($this->db->table('tdms_transactions')->where('request_type',$row['name'])->countAllResults()+$this->db->table('tdms_workflow_steps')->where('request_type',$row['name'])->countAllResults()):($this->db->table('tdms_documents')->where('document_type',$row['name'])->countAllResults()+$this->db->table('tdms_workflow_steps')->where('document_type',$row['name'])->countAllResults());
        if($usage>0){$this->db->table($table)->where('id',$id)->update(['active'=>0,'updated_at'=>gmdate('Y-m-d H:i:s')]);$result='deactivated';}else{$this->db->table($table)->where('id',$id)->delete();$result='deleted';}
        $this->audit($actor,'type.'.$kind.'.'.$result,$kind.'_type',$id,['name'=>$row['name'],'usage'=>$usage]);return $result;
    }

    public function dashboard(): array
    {
        return [
            'transactions' => (int)$this->db->table('tdms_transactions')->countAllResults(),
            'open' => (int)$this->db->table('tdms_transactions')->whereNotIn('status',['completed','rejected'])->countAllResults(),
            'overdue' => (int)$this->db->table('tdms_transactions')->where('due_at <',gmdate('Y-m-d H:i:s'))->whereNotIn('status',['completed','rejected'])->countAllResults(),
            'documents' => (int)$this->db->table('tdms_documents')->countAllResults(),
            'recent' => $this->transactions('', 8),
        ];
    }

    public function transactions(string $query = '', int $limit = 100): array
    {
        $builder = $this->db->table('tdms_transactions t')->select('t.*,o.office_name,r.role_name')->join('offices o','o.id=t.office_id','left')->join('user_role r','r.id=t.assigned_role_id','left')->orderBy('t.created_at','DESC')->limit($limit);
        if (trim($query) !== '') $builder->groupStart()->like('t.transaction_number',$query)->orLike('t.subject',$query)->orLike('t.citizen_name',$query)->orLike('t.request_type',$query)->orLike('o.office_name',$query)->orLike('r.role_name',$query)->groupEnd();
        return $builder->get()->getResultArray();
    }

    public function createTransaction(array $data, int $actor, array $attachments = []): array
    {
        $attachments = array_values(array_filter($attachments, static fn($file) => $file instanceof UploadedFile && $file->getError() !== UPLOAD_ERR_NO_FILE));
        if (count($attachments) > 10) throw new InvalidArgumentException('Attach no more than 10 files to one transaction.');
        if (($data['attach_documents'] ?? '') === '1' && $attachments === []) throw new InvalidArgumentException('Choose at least one file or clear Attach Document.');
        $name=trim((string)($data['citizen_name']??'')); $subject=trim((string)($data['subject']??'')); $type=trim((string)($data['request_type']??''));
        $email=trim((string)($data['citizen_email']??'')); $mobile=trim((string)($data['citizen_mobile']??''));
        if ($name===''||$subject===''||$type===''||mb_strlen($name)>180||mb_strlen($subject)>240||mb_strlen($type)>120) throw new InvalidArgumentException('Enter a citizen name, request type, and subject within the allowed lengths.');
        if($this->db->table('tdms_request_types')->where(['name'=>$type,'active'=>1])->countAllResults()!==1)throw new InvalidArgumentException('Choose an active configured request type.');
        if ($email!=='' && filter_var($email,FILTER_VALIDATE_EMAIL)===false) throw new InvalidArgumentException('Enter a valid citizen email address.');
        if ($mobile!=='' && preg_match('/\A\+?[0-9]{7,18}\z/',$mobile)!==1) throw new InvalidArgumentException('Enter a valid citizen mobile number.');
        $channel=$this->settings()['notification_channel'];
        if (($channel==='email'&&$email==='')||($channel==='sms'&&$mobile==='')||($channel==='both'&&($email===''||$mobile===''))) throw new InvalidArgumentException('Enter contact details for each configured notification channel.');
        $officeId=(int)($data['office_id']??0);$roleId=(int)($data['assigned_role_id']??0);
        if($officeId>0&&$this->db->table('offices')->where(['id'=>$officeId,'status'=>'active'])->countAllResults()!==1)throw new InvalidArgumentException('Choose an active office from System Preferences.');
        if($roleId>0&&$this->db->table('user_role')->where('id',$roleId)->countAllResults()!==1)throw new InvalidArgumentException('Choose a defined staff role.');
        $settings=$this->settings(); $now=gmdate('Y-m-d H:i:s'); $token=bin2hex(random_bytes(32));
        $storedFiles = [];
        $this->db->transBegin();
        try {
            if ($this->db->DBDriver==='MySQLi') $row=$this->db->query("SELECT setting_value FROM tdms_settings WHERE setting_key='transaction_next' FOR UPDATE")->getRowArray();
            else $row=$this->db->table('tdms_settings')->where('setting_key','transaction_next')->get()->getRowArray();
            $number=(int)($row['setting_value']??1); $transactionNumber=$settings['transaction_prefix'].str_pad((string)$number,7,'0',STR_PAD_LEFT);
            $this->db->table('tdms_settings')->where('setting_key','transaction_next')->update(['setting_value'=>(string)($number+1),'updated_at'=>$now]);
            $sla=max(1,(int)$settings['default_sla_days']);
            $this->db->table('tdms_transactions')->insert(['transaction_number'=>$transactionNumber,'request_type'=>$type,'subject'=>$subject,'description'=>trim((string)($data['description']??'')),'citizen_name'=>$name,'citizen_email'=>$email?:null,'citizen_mobile'=>$mobile?:null,'status'=>'received','priority'=>in_array($data['priority']??'normal',['low','normal','high'],true)?$data['priority']:'normal','due_at'=>gmdate('Y-m-d H:i:s',time()+$sla*86400),'office_id'=>$officeId?:null,'assigned_role_id'=>$roleId?:null,'qr_token_hash'=>hash('sha256',$token),'created_by'=>$actor,'created_at'=>$now]);
            $id=(int)$this->db->insertID();
            $this->db->table('tdms_transaction_history')->insert(['transaction_id'=>$id,'status'=>'received','remarks'=>'Request registered.','actor_id'=>$actor,'created_at'=>$now]);
            $this->audit($actor,'transaction.created','transaction',$id,['transaction_number'=>$transactionNumber]);
            $imsRequest = null;
            if ($type === \App\Services\Ims\ImsService::TDMS_ITE_REQUEST_TYPE && $this->db->tableExists('ims_service_requests')) {
                $imsRequest = (new \App\Services\Ims\ImsService($this->db))->createServiceRequestFromTdms([
                    'id' => $id,
                    'transaction_number' => $transactionNumber,
                    'citizen_name' => $name,
                    'citizen_email' => $email ?: null,
                    'citizen_mobile' => $mobile ?: null,
                    'office_id' => $officeId ?: null,
                    'subject' => $subject,
                    'description' => trim((string) ($data['description'] ?? '')),
                    'priority' => in_array($data['priority'] ?? 'normal', ['low', 'normal', 'high'], true) ? $data['priority'] : 'normal',
                    'due_at' => gmdate('Y-m-d H:i:s', time() + $sla * 86400),
                ], $actor);

                if ($this->db->tableExists('miso_tickets')) {
                    $prioCode = in_array($data['priority'] ?? 'normal', ['low', 'normal', 'high'], true) ? $data['priority'] : 'normal';
                    $prioRow = $this->db->table('miso_priorities')->where('code', $prioCode)->get()->getRowArray();
                    (new \App\Services\Miso\MisoTicketService($this->db))->createTicket([
                        'tdms_transaction_id' => $id,
                        'ims_request_id' => $imsRequest['id'] ?? null,
                        'requester_name' => $name,
                        'requester_email' => $email ?: null,
                        'requester_contact' => $mobile ?: null,
                        'department_id' => $officeId ?: null,
                        'priority_id' => $prioRow ? (int) $prioRow['id'] : null,
                        'subject' => $subject,
                        'description' => trim((string) ($data['description'] ?? '')) ?: $subject,
                        'service_type' => 'Repair',
                    ], $actor);
                }
            }
            foreach ($attachments as $file) $storedFiles[] = $this->storeTransactionAttachment($id, $subject, $actor, $file);
            if (!$this->db->transStatus()) throw new DomainException('Transaction could not be created.');
            $this->db->transCommit();
        } catch(Throwable $e) { $this->db->transRollback(); foreach ($storedFiles as $storedPath) @unlink($storedPath); throw $e; }
        $this->notify($email,$mobile,'Transaction '.$transactionNumber.' received','Your request "'.$subject.'" was received. Track it at '.site_url('transactions/verify/'.$token),['template'=>'received','transaction_number'=>$transactionNumber,'subject'=>$subject,'citizen_name'=>$name,'verification_url'=>site_url('transactions/verify/'.$token)]);
        return ['id'=>$id,'number'=>$transactionNumber,'token'=>$token,'ims_request'=>$imsRequest];
    }

    private function storeTransactionAttachment(int $transactionId, string $subject, int $actor, UploadedFile $file): string
    {
        $max=(int)$this->settings()['max_document_mb']*1024*1024;
        if(!$file->isValid()||$file->hasMoved()||$file->getSize()<1||$file->getSize()>$max)throw new InvalidArgumentException('Each attachment must be a valid file within the configured upload limit.');
        $original=mb_substr(basename(str_replace('\\','/',$file->getClientName())),0,200);
        $extension=strtolower(pathinfo($original,PATHINFO_EXTENSION));
        $extensions=['pdf','doc','docx','xlsx','txt','jpg','jpeg','png','tif','tiff'];
        if(!in_array($extension,$extensions,true))throw new InvalidArgumentException('Unsupported attachment type: '.$original);
        $temp=$file->getTempName();$mime=(new \finfo(FILEINFO_MIME_TYPE))->file($temp)?:'application/octet-stream';
        $expected=['pdf'=>['application/pdf'],'doc'=>['application/msword','application/x-ole-storage','application/octet-stream'],'docx'=>['application/vnd.openxmlformats-officedocument.wordprocessingml.document','application/zip','application/octet-stream'],'xlsx'=>['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet','application/zip','application/octet-stream'],'txt'=>['text/plain','application/octet-stream'],'jpg'=>['image/jpeg'],'jpeg'=>['image/jpeg'],'png'=>['image/png'],'tif'=>['image/tiff'],'tiff'=>['image/tiff']];
        if(!in_array($mime,$expected[$extension],true))throw new InvalidArgumentException('The file contents do not match the selected file type: '.$original);
        $header=file_get_contents($temp,false,null,0,8)?:'';
        if($extension==='pdf'&&!str_starts_with($header,'%PDF-'))throw new InvalidArgumentException('The PDF file signature is invalid.');
        if(in_array($extension,['doc','docx','xlsx'],true)&&!str_starts_with($header,"\xD0\xCF\x11\xE0")&&!str_starts_with($header,"PK\x03\x04"))throw new InvalidArgumentException('The Office document signature is invalid.');
        if(in_array($extension,['docx','xlsx'],true)) {
            if(!class_exists(\ZipArchive::class))throw new DomainException('PHP ZIP support is required to validate Office attachments.');
            $zip=new \ZipArchive();
            if($zip->open($temp)!==true)throw new InvalidArgumentException('The Office document archive is invalid.');
            $requiredEntry=$extension==='docx'?'word/document.xml':'xl/workbook.xml';
            $valid=$zip->locateName('[Content_Types].xml')!==false&&$zip->locateName($requiredEntry)!==false;
            $zip->close();
            if(!$valid)throw new InvalidArgumentException('The Office document is missing required content.');
        }
        if($extension==='doc'&&substr($header,0,8)!=="\xD0\xCF\x11\xE0\xA1\xB1\x1A\xE1")throw new InvalidArgumentException('The legacy Word document signature is invalid.');
        if(in_array($extension,['jpg','jpeg'],true)&&!str_starts_with($header,"\xFF\xD8\xFF"))throw new InvalidArgumentException('The image file signature is invalid.');
        if($extension==='png'&&!str_starts_with($header,"\x89PNG\r\n\x1A\n"))throw new InvalidArgumentException('The image file signature is invalid.');
        if(in_array($extension,['tif','tiff'],true)&&!in_array(substr($header,0,4),["II*\x00","MM\x00*"],true))throw new InvalidArgumentException('The image file signature is invalid.');
        if($extension==='txt'&&str_contains($header,"\0"))throw new InvalidArgumentException('The text file contains binary data.');
        $type=$this->db->table('tdms_document_types')->where('name','Supporting document')->where('active',1)->get()->getRowArray();
        if(!$type)$type=$this->db->table('tdms_document_types')->where('active',1)->orderBy('name')->get()->getRowArray();
        if(!$type)throw new DomainException('Activate a document type before attaching files to requests.');
        $directory=WRITEPATH.'tdms-archive'.DIRECTORY_SEPARATOR;
        if(!is_dir($directory)&&!mkdir($directory,0750,true)&&!is_dir($directory))throw new DomainException('Archive storage could not be prepared.');
        $key=bin2hex(random_bytes(24)).'.'.$extension;
        if(!$file->move($directory,$key))throw new DomainException('An attachment could not be stored.');
        $path=$directory.$key;
        $status='extracted';$extracted='';$error=null;
        try { $result=(new TdmsTextExtractor())->extract($path,$extension);$extracted=trim($result['text']);$status=$result['method']; }
        catch(\Throwable $e) { $status='failed';$error=mb_substr($e->getMessage(),0,1000); }
        $now=gmdate('Y-m-d H:i:s');$token=bin2hex(random_bytes(32));
        $searchText=trim($original.' '.$subject.' '.$type['name'].' '.$extracted);
        try {
            $this->db->table('tdms_documents')->insert(['transaction_id'=>$transactionId,'direction'=>'incoming','document_type'=>$type['name'],'title'=>$original,'description'=>'Attachment submitted with transaction request.','original_name'=>$original,'storage_key'=>$key,'mime_type'=>$mime,'file_size'=>(int)$file->getSize(),'checksum'=>hash_file('sha256',$path),'search_text'=>mb_strcut($searchText,0,60000,'UTF-8'),'text_extraction_status'=>$status,'text_extraction_error'=>$error,'text_extracted_at'=>$now,'qr_token_hash'=>hash('sha256',$token),'uploaded_by'=>$actor,'created_at'=>$now,'route_status'=>'unrouted']);
            $id=(int)$this->db->insertID();
            $this->audit($actor,'document.transaction_attachment_added','document',$id,['transaction_id'=>$transactionId,'type'=>$type['name'],'extraction_status'=>$status]);
            if(!$this->db->transStatus())throw new DomainException('Attachment metadata could not be saved.');
        } catch (\Throwable $e) { @unlink($path); throw $e; }
        return $path;
    }

    public function transaction(int $id): ?array { $row=$this->db->table('tdms_transactions t')->select('t.*,o.office_name,r.role_name')->join('offices o','o.id=t.office_id','left')->join('user_role r','r.id=t.assigned_role_id','left')->where('t.id',$id)->get()->getRowArray(); if(!$row)return null; $row['history']=$this->db->table('tdms_transaction_history')->where('transaction_id',$id)->orderBy('created_at','DESC')->get()->getResultArray(); $row['documents']=$this->db->table('tdms_documents')->select('id,title,original_name,mime_type,file_size,text_extraction_status,text_extraction_error,created_at')->where('transaction_id',$id)->orderBy('created_at','DESC')->get()->getResultArray(); $row['ims_request']=$this->db->tableExists('ims_service_requests')?($this->db->table('ims_service_requests')->where('tdms_transaction_id',$id)->get()->getRowArray()?:null):null; return $row; }

    public function assignTransaction(int $id,int $officeId,int $roleId,int $actor): void
    {
        if($this->db->table('tdms_transactions')->where('id',$id)->countAllResults()!==1)throw new InvalidArgumentException('Transaction was not found.');
        if($officeId>0&&$this->db->table('offices')->where(['id'=>$officeId,'status'=>'active'])->countAllResults()!==1)throw new InvalidArgumentException('Choose an active office from System Preferences.');
        if($roleId>0&&$this->db->table('user_role')->where('id',$roleId)->countAllResults()!==1)throw new InvalidArgumentException('Choose a defined staff role.');
        $this->db->table('tdms_transactions')->where('id',$id)->update(['office_id'=>$officeId?:null,'assigned_role_id'=>$roleId?:null,'updated_at'=>gmdate('Y-m-d H:i:s')]);$this->audit($actor,'transaction.assignment_changed','transaction',$id,['office_id'=>$officeId?:null,'role_id'=>$roleId?:null]);
    }

    public function updateStatus(int $id, string $status, string $remarks, int $actor): void
    {
        if (!in_array($status,['received','in_review','pending_information','approved','completed','rejected'],true)) throw new InvalidArgumentException('Choose a valid transaction status.');
        $row=$this->db->table('tdms_transactions')->where('id',$id)->get()->getRowArray(); if(!$row)throw new InvalidArgumentException('Transaction was not found.');
        $now=gmdate('Y-m-d H:i:s'); $this->db->transStart();
        $this->db->table('tdms_transactions')->where('id',$id)->update(['status'=>$status,'updated_at'=>$now]);
        $this->db->table('tdms_transaction_history')->insert(['transaction_id'=>$id,'status'=>$status,'remarks'=>trim($remarks),'actor_id'=>$actor,'created_at'=>$now]);
        $this->audit($actor,'transaction.status_changed','transaction',$id,['status'=>$status]); $this->db->transComplete();
        if(!$this->db->transStatus())throw new DomainException('Status update could not be saved.');
        $this->notify((string)$row['citizen_email'],(string)$row['citizen_mobile'],'Transaction '.$row['transaction_number'].' updated','The status of your request "'.$row['subject'].'" is now '.str_replace('_',' ',$status).'.',['template'=>'updated','transaction_number'=>$row['transaction_number'],'subject'=>$row['subject'],'status'=>str_replace('_',' ',$status)]);
    }

    public function bulkUpdateStatus(array $ids,string $status,int $actor): int
    {
        if(!in_array($status,['in_review','pending_information','approved','completed','rejected'],true))throw new InvalidArgumentException('Choose a valid bulk status.');$ids=array_values(array_unique(array_filter(array_map('intval',$ids),static fn($id)=>$id>0)));if($ids===[]||count($ids)>100)throw new InvalidArgumentException('Select between 1 and 100 requests.');$rows=$this->db->table('tdms_transactions')->whereIn('id',$ids)->get()->getResultArray();if(count($rows)!==count($ids))throw new InvalidArgumentException('One or more selected transactions were not found.');$now=gmdate('Y-m-d H:i:s');$this->db->transStart();foreach($rows as $row){$this->db->table('tdms_transactions')->where('id',$row['id'])->update(['status'=>$status,'updated_at'=>$now]);$this->db->table('tdms_transaction_history')->insert(['transaction_id'=>$row['id'],'status'=>$status,'remarks'=>'Bulk status update.','actor_id'=>$actor,'created_at'=>$now]);$this->audit($actor,'transaction.bulk_status_changed','transaction',(int)$row['id'],['status'=>$status]);}$this->db->transComplete();if(!$this->db->transStatus())throw new DomainException('Bulk status update could not be saved.');foreach($rows as $row)$this->notify((string)$row['citizen_email'],(string)$row['citizen_mobile'],'Transaction '.$row['transaction_number'].' updated','The status of your request "'.$row['subject'].'" is now '.str_replace('_',' ',$status).'.',['template'=>'updated','transaction_number'=>$row['transaction_number'],'subject'=>$row['subject'],'status'=>str_replace('_',' ',$status)]);return count($rows);
    }

    public function documents(string $query='',int $limit=200): array
    {
        $builder=$this->db->table('tdms_documents d')->select('d.*, t.transaction_number, t.request_type, t.subject AS transaction_subject')->join('tdms_transactions t','t.id=d.transaction_id','left')->orderBy('d.created_at','DESC')->limit($limit);
        if(trim($query)!=='')$builder->groupStart()->like('d.title',$query)->orLike('d.document_type',$query)->orLike('d.search_text',$query)->orLike('t.transaction_number',$query)->groupEnd();
        $rows=$builder->get()->getResultArray();
        foreach($rows as &$row){$row['assigned_office']=null;$row['assigned_role']=null;$row['allow_approve']=0;$row['allow_reject']=0;if($row['route_status']==='unrouted')continue;if($row['route_status']!=='in_progress')continue;$steps=$this->matchingWorkflowSteps($row['request_type']!==null?(string)$row['request_type']:null,(string)$row['document_type'],true);$current=$steps[(int)$row['route_step']]??null;if($current){$row['assigned_office']=$current['office_name'];$row['assigned_role']=$current['role_name'];$row['allow_approve']=(int)$current['allow_approve'];$row['allow_reject']=(int)$current['allow_reject'];}}
        unset($row);return $rows;
    }

    public function documentDetails(int $id): ?array
    {
        $document=$this->db->table('tdms_documents d')->select('d.id,d.transaction_id,d.direction,d.document_type,d.title,d.description,d.original_name,d.mime_type,d.file_size,d.search_text,d.text_extraction_status,d.text_extraction_error,d.text_extracted_at,d.route_status,d.created_at,t.transaction_number,t.request_type,t.subject AS transaction_subject,t.citizen_name')
            ->join('tdms_transactions t','t.id=d.transaction_id','left')->where('d.id',$id)->get()->getRowArray();
        if(!$document)return null;
        if($document['transaction_id']!==null){
            $attachments=$this->db->table('tdms_documents')->select('id,title,original_name,document_type,mime_type,file_size,text_extraction_status,created_at')->where('transaction_id',$document['transaction_id'])->orderBy('created_at','ASC')->get()->getResultArray();
        }else{
            $attachments=[$this->db->table('tdms_documents')->select('id,title,original_name,document_type,mime_type,file_size,text_extraction_status,created_at')->where('id',$id)->get()->getRowArray()];
        }
        $document['attachments']=$attachments;
        return $document;
    }

    private function matchingWorkflowSteps(?string $requestType, string $documentType, bool $withAssignments = false): array
    {
        $builder=$this->db->table('tdms_workflow_steps');
        if($withAssignments)$builder->select('tdms_workflow_steps.*,offices.office_name,user_role.role_name')->join('offices','offices.id=tdms_workflow_steps.office_id','left')->join('user_role','user_role.id=tdms_workflow_steps.role_id','left');
        $builder->where('active',1)->groupStart()->where('request_type',null);
        if($requestType!==null)$builder->orWhere('request_type',$requestType);
        $builder->groupEnd()->groupStart()->where('document_type',null)->orWhere('document_type',$documentType)->groupEnd()->orderBy('step_order');
        return $builder->get()->getResultArray();
    }

    public function storeDocument(?int $transactionId, string $direction, string $type, string $title, string $description, int $actor, UploadedFile $file): array
    {
        if(!in_array($direction,['incoming','outgoing'],true)||$type===''||$title===''||mb_strlen($title)>240||mb_strlen($type)>100)throw new InvalidArgumentException('Enter valid direction, document type, and title.');
        if($this->db->table('tdms_document_types')->where(['name'=>$type,'active'=>1])->countAllResults()!==1)throw new InvalidArgumentException('Choose an active configured document type.');
        if($transactionId!==null && $this->db->table('tdms_transactions')->where('id',$transactionId)->countAllResults()!==1)throw new InvalidArgumentException('The linked transaction was not found.');
        $max=(int)$this->settings()['max_document_mb']*1024*1024;
        if(!$file->isValid()||$file->hasMoved()||$file->getSize()>$max)throw new InvalidArgumentException('Choose a valid document within the configured upload limit.');
        $mime=(new \finfo(FILEINFO_MIME_TYPE))->file($file->getTempName()); $allowed=['application/pdf'=>'pdf','image/jpeg'=>'jpg','image/png'=>'png'];
        if(!isset($allowed[$mime]))throw new InvalidArgumentException('Only PDF, JPEG, and PNG documents are accepted.');
        $token=bin2hex(random_bytes(32)); $key=bin2hex(random_bytes(24)).'.'.$allowed[$mime]; $directory=WRITEPATH.'tdms-archive'.DIRECTORY_SEPARATOR;
        if(!is_dir($directory)&&!mkdir($directory,0750,true)&&!is_dir($directory))throw new DomainException('Archive storage could not be prepared.');
        if(!$file->move($directory,$key))throw new DomainException('Document could not be stored.');
        $now=gmdate('Y-m-d H:i:s'); $row=['transaction_id'=>$transactionId,'direction'=>$direction,'document_type'=>$type,'title'=>$title,'description'=>$description,'original_name'=>mb_substr(basename($file->getClientName()),0,200),'storage_key'=>$key,'mime_type'=>$mime,'file_size'=>(int)$file->getSize(),'checksum'=>hash_file('sha256',$directory.$key),'search_text'=>trim($title.' '.$type.' '.$description),'qr_token_hash'=>hash('sha256',$token),'uploaded_by'=>$actor,'created_at'=>$now,'route_status'=>'unrouted'];
        $this->db->table('tdms_documents')->insert($row); $id=(int)$this->db->insertID(); $this->audit($actor,'document.uploaded','document',$id,['direction'=>$direction,'type'=>$type]);
        return ['id'=>$id,'token'=>$token];
    }

    public function documentPath(int $id): ?array
    {
        $row=$this->db->table('tdms_documents')->where('id',$id)->get()->getRowArray(); if(!$row)return null;
        $path=WRITEPATH.'tdms-archive'.DIRECTORY_SEPARATOR.basename($row['storage_key']); if(!is_file($path))return null;
        return ['row'=>$row,'path'=>$path];
    }

    public function reindexDocument(int $id, int $actor): string
    {
        $row=$this->db->table('tdms_documents')->where('id',$id)->get()->getRowArray();
        if(!$row)throw new InvalidArgumentException('Document was not found.');
        if(($row['text_extraction_status']??'')!=='failed')throw new InvalidArgumentException('Only documents with failed text extraction can be reindexed.');
        $path=WRITEPATH.'tdms-archive'.DIRECTORY_SEPARATOR.basename($row['storage_key']);
        if(!is_file($path)) {
            $message='The archived source file is missing.';
            $this->db->table('tdms_documents')->where('id',$id)->update(['text_extraction_error'=>$message]);
            $this->audit($actor,'document.reindex_failed','document',$id,['error'=>$message]);
            throw new DomainException($message);
        }
        $extension=strtolower(pathinfo($row['storage_key'],PATHINFO_EXTENSION));
        try {
            $result=(new TdmsTextExtractor())->extract($path,$extension);
            $searchText=trim(($row['original_name']??'').' '.($row['title']??'').' '.($row['document_type']??'').' '.($row['description']??'').' '.trim($result['text']));
            $now=gmdate('Y-m-d H:i:s');
            $this->db->transStart();
            $this->db->table('tdms_documents')->where('id',$id)->update(['search_text'=>mb_strcut($searchText,0,60000,'UTF-8'),'text_extraction_status'=>$result['method'],'text_extraction_error'=>null,'text_extracted_at'=>$now,'updated_at'=>$now]);
            $this->audit($actor,'document.reindexed','document',$id,['method'=>$result['method']]);
            $this->db->transComplete();
            if(!$this->db->transStatus())throw new DomainException('Extracted text could not be saved to the archive.');
            return $result['method'];
        } catch(Throwable $e) {
            if($this->db->transStatus()===false)$this->db->transRollback();
            $message=mb_substr($e->getMessage(),0,1000);
            $this->db->table('tdms_documents')->where('id',$id)->update(['text_extraction_status'=>'failed','text_extraction_error'=>$message,'text_extracted_at'=>gmdate('Y-m-d H:i:s')]);
            $this->audit($actor,'document.reindex_failed','document',$id,['error'=>$message]);
            throw new DomainException('Reindex failed: '.$message,0,$e);
        }
    }

    public function workflow(): array { return $this->db->table('tdms_workflow_steps')->select('tdms_workflow_steps.*, offices.office_name, user_role.role_name')->join('offices','offices.id=tdms_workflow_steps.office_id','left')->join('user_role','user_role.id=tdms_workflow_steps.role_id','left')->orderBy('step_order')->get()->getResultArray(); }
    public function offices(): array { return $this->db->table('offices')->where('status','active')->orderBy('office_name')->get()->getResultArray(); }
    public function roles(): array { return $this->db->table('user_role')->orderBy('role_name')->get()->getResultArray(); }

    public function saveWorkflow(array $data, int $actor): void
    {
        $names=(array)($data['step_name']??[]); $offices=(array)($data['office_id']??[]); $roles=(array)($data['role_id']??[]); $requestTypes=(array)($data['request_type']??[]); $documentTypes=(array)($data['document_type']??[]); $allowApprove=(array)($data['allow_approve']??[]); $allowReject=(array)($data['allow_reject']??[]);
        if(count($names)>30)throw new InvalidArgumentException('A workflow can have up to 30 steps.');
        $existingRules=$this->db->table('tdms_workflow_steps')->select('request_type,document_type')->get()->getResultArray();
        $existingRequestRules=array_column($existingRules,'request_type');$existingDocumentRules=array_column($existingRules,'document_type');
        $normalized=[];
        foreach($names as $i=>$name){$name=trim((string)$name);if($name==='')continue;if(mb_strlen($name)>120)throw new InvalidArgumentException('Step names must be 120 characters or fewer.');$requestType=trim((string)($requestTypes[$i]??''));$documentType=trim((string)($documentTypes[$i]??''));$approve=isset($allowApprove[$i])?(int)$allowApprove[$i]===1:true;$reject=isset($allowReject[$i])?(int)$allowReject[$i]===1:true;if(!$approve&&!$reject)throw new InvalidArgumentException('Each workflow step must allow Approve, Reject, or both.');if($requestType!==''&&$this->db->table('tdms_request_types')->where(['name'=>$requestType,'active'=>1])->countAllResults()!==1&&!in_array($requestType,$existingRequestRules,true))throw new InvalidArgumentException('Choose an active request type or preserve an existing configured rule.');if($documentType!==''&&$this->db->table('tdms_document_types')->where(['name'=>$documentType,'active'=>1])->countAllResults()!==1&&!in_array($documentType,$existingDocumentRules,true))throw new InvalidArgumentException('Choose an active document type or preserve an existing configured rule.');$normalized[]=['step_name'=>$name,'office_id'=>(int)($offices[$i]??0)?:null,'role_id'=>(int)($roles[$i]??0)?:null,'request_type'=>$requestType!==''?$requestType:null,'document_type'=>$documentType!==''?$documentType:null,'allow_approve'=>$approve?1:0,'allow_reject'=>$reject?1:0];}
        $this->db->transStart(); $this->db->table('tdms_workflow_steps')->delete();
        foreach($normalized as $order=>$step)$this->db->table('tdms_workflow_steps')->insert(['step_order'=>$order+1,'step_name'=>$step['step_name'],'office_id'=>$step['office_id'],'role_id'=>$step['role_id'],'request_type'=>$step['request_type'],'document_type'=>$step['document_type'],'allow_approve'=>$step['allow_approve'],'allow_reject'=>$step['allow_reject'],'active'=>1,'created_at'=>gmdate('Y-m-d H:i:s')]);
        $this->audit($actor,'workflow.updated','workflow',null,['steps'=>count($normalized)]);$this->db->transComplete();if(!$this->db->transStatus())throw new DomainException('Workflow could not be saved.');
    }

    public function routeDocument(int $id, string $action, int $actor): void
    {
        $doc=$this->db->table('tdms_documents d')->select('d.*,t.request_type')->join('tdms_transactions t','t.id=d.transaction_id','left')->where('d.id',$id)->get()->getRowArray();if(!$doc)throw new InvalidArgumentException('Document was not found.');
        $steps=$this->matchingWorkflowSteps($doc['request_type']!==null?(string)$doc['request_type']:null,(string)$doc['document_type']);
        if($action==='start'){if($steps===[])throw new DomainException('Configure at least one matching workflow step first.');$step=0;$status='in_progress';}
        elseif($action==='approve'||$action==='reject'){$current=(int)$doc['route_step'];if(!isset($steps[$current]))throw new DomainException('There is no active workflow step for this document.');$assignment=$steps[$current];if((int)$assignment['allow_'.$action]!==1)throw new DomainException('This action is not enabled for the current workflow step.');$staff=$this->db->table('users')->select('id,role,office_id')->where('id',$actor)->get()->getRowArray();if(!$staff)throw new DomainException('Staff account was not found.');$staffRoles=(new \App\Models\ApplicationModel($this->db))->getUserRoleIds((int)$staff['id'],(int)$staff['role']);if($assignment['role_id']!==null&&!in_array((int)$assignment['role_id'],$staffRoles,true))throw new DomainException('This workflow step is assigned to another role.');if($assignment['office_id']!==null&&(int)$assignment['office_id']!==(int)$staff['office_id'])throw new DomainException('This workflow step is assigned to another office.');if($action==='reject'){$step=$current;$status='rejected';}else{$step=$current+1;$status=$step>=count($steps)?'completed':'in_progress';}}
        else throw new InvalidArgumentException('Choose a valid routing action.');
        $this->db->table('tdms_documents')->where('id',$id)->update(['route_step'=>$step,'route_status'=>$status,'updated_at'=>gmdate('Y-m-d H:i:s')]);$this->audit($actor,'document.routed','document',$id,['action'=>$action,'step'=>$step]);
    }

    public function verifyTransaction(string $token): ?array { if(strlen($token)!==64)return null;return $this->db->table('tdms_transactions')->select('transaction_number,request_type,subject,status,created_at,updated_at')->where('qr_token_hash',hash('sha256',$token))->get()->getRowArray() ?: null; }
    public function auditLogs(): array { return $this->db->table('tdms_audit_logs a')->select('a.*,u.fullname')->join('users u','u.id=a.actor_id','left')->orderBy('a.created_at','DESC')->limit(300)->get()->getResultArray(); }
    public function verifyDocument(string $token): ?array { if(strlen($token)!==64)return null;return $this->db->table('tdms_documents')->select('title,document_type,direction,route_status,created_at')->where('qr_token_hash',hash('sha256',$token))->get()->getRowArray() ?: null; }

    public function qr(string $url): string
    {
        $builder=\Endroid\QrCode\Builder\Builder::create()->writer(new \Endroid\QrCode\Writer\PngWriter())->data($url)->size(240)->margin(8)->build();return $builder->getDataUri();
    }

    public function audit(?int $actor,string $action,string $type,?int $id,array $details): void { $this->db->table('tdms_audit_logs')->insert(['actor_id'=>$actor,'action'=>$action,'subject_type'=>$type,'subject_id'=>$id,'details_json'=>json_encode($details,JSON_UNESCAPED_SLASHES),'created_at'=>gmdate('Y-m-d H:i:s')]); }

    private function notify(string $email,string $mobile,string $subject,string $message,array $tokens=[]): void
    {
        $channel=$this->settings()['notification_channel'];$store=new SystemMessagingSettings();
        $designer=new \App\Services\TemplateDesignerService();$isReceived=($tokens['template']??'')==='received';$emailCode=$isReceived?'notification.tdms.received':'notification.tdms.updated';unset($tokens['template']);
        if(in_array($channel,['email','both'],true)&&$email!=='')try{$settings=$store->get('email');if(!empty($settings['provider']))(new SmtpDeliveryService())->send($settings,$email,$subject,$designer->renderEmail($emailCode,$tokens,$subject."\n\n".$message),true);}catch(Throwable $e){log_message('error','TDMS email delivery failed: {error}',['error'=>$e->getMessage()]);}
        if(in_array($channel,['sms','both'],true)&&$mobile!=='')try{$settings=$store->get('sms');if(!empty($settings['provider']))(new HuaweiSmsGateway())->send($settings,$mobile,$designer->renderMessage('notification.tdms.sms',$tokens,$subject.': '.$message));}catch(Throwable $e){log_message('error','TDMS SMS delivery failed: {error}',['error'=>$e->getMessage()]);}
    }
}
