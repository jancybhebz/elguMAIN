<?php

namespace App\Controllers;

use App\Services\TransactionDocumentService;
use Throwable;

class TransactionDocumentController extends BaseController
{
    private TransactionDocumentService $tdms;
    public function __construct(){ $this->tdms=new TransactionDocumentService(); }
    private function page(string $view,string $title,array $data=[]){$permissions=db_connect()->table('tdms_role_permissions rp')->select('p.permission_code')->join('tdms_permissions p','p.id=rp.permission_id')->where('rp.role_id',(int)$this->session->get('role'))->get()->getResultArray();return view($view,array_merge($this->data,['title'=>$title,'tdmsPermissions'=>array_column($permissions,'permission_code')],$data));}
    private function actor(): int{return (int)$this->session->get('userID');}
    private function fail(Throwable $e): void{$this->session->setFlashdata('notif_error',$e->getMessage());}
    private function wantsJson(): bool{return $this->request->isAJAX()||str_contains($this->request->getHeaderLine('Accept'),'application/json');}
    private function csrfPayload(): array{return ['csrfToken'=>csrf_token(),'csrfHash'=>csrf_hash()];}
    public function dashboard(){return $this->page('tdms/dashboard','Transaction & Document Management',['stats'=>$this->tdms->dashboard()]);}
    public function transactions(){return $this->page('tdms/transactions','Transactions',['transactions'=>$this->tdms->transactions((string)$this->request->getGet('q')),'query'=>(string)$this->request->getGet('q'),'settings'=>$this->tdms->settings(),'requestTypes'=>$this->tdms->requestTypes(true),'offices'=>$this->tdms->offices(),'roles'=>$this->tdms->roles()]);}
    public function createTransaction(){try{$created=$this->tdms->createTransaction($this->request->getPost(),$this->actor(),$this->request->getFileMultiple('attachments')??[]);$this->session->setFlashdata('notif_success','Transaction '.$created['number'].' created. Citizen notification delivery is attempted using configured channels.');$this->session->setFlashdata('tdms_transaction_qr',$this->tdms->qr(site_url('transactions/verify/'.$created['token'])));return redirect()->to(base_url('transaction-documents/transactions/'.$created['id']));}catch(Throwable $e){$this->fail($e);return redirect()->back()->withInput();}}
    public function transaction(int $id){$record=$this->tdms->transaction($id);if(!$record)return $this->response->setStatusCode(404)->setBody('Transaction not found.');return $this->page('tdms/transaction','Transaction '.$record['transaction_number'],['record'=>$record,'qr'=>$this->session->getFlashdata('tdms_transaction_qr'),'offices'=>$this->tdms->offices(),'roles'=>$this->tdms->roles()]);}
    public function transactionView(int $id){$record=$this->tdms->transaction($id);if(!$record)return $this->response->setStatusCode(404)->setJSON(['error'=>'Transaction not found.']);$this->tdms->audit($this->actor(),'transaction.viewed','transaction',$id,[]);return $this->response->setJSON($record);}
    public function assignTransaction(int $id){try{$this->tdms->assignTransaction($id,(int)$this->request->getPost('office_id'),(int)$this->request->getPost('assigned_role_id'),$this->actor());if($this->wantsJson())return $this->response->setJSON(array_merge(['ok'=>true,'message'=>'Transaction assignment updated.','record'=>$this->tdms->transaction($id)],$this->csrfPayload()));$this->session->setFlashdata('notif_success','Transaction assignment updated.');}catch(Throwable $e){if($this->wantsJson())return $this->response->setStatusCode(422)->setJSON(array_merge(['error'=>$e->getMessage()],$this->csrfPayload()));$this->fail($e);}return redirect()->to(base_url('transaction-documents/transactions/'.$id));}
    public function updateStatus(int $id){try{$this->tdms->updateStatus($id,(string)$this->request->getPost('status'),(string)$this->request->getPost('remarks'),$this->actor());if($this->wantsJson())return $this->response->setJSON(array_merge(['ok'=>true,'message'=>'Transaction status updated.','record'=>$this->tdms->transaction($id)],$this->csrfPayload()));$this->session->setFlashdata('notif_success','Transaction status updated.');}catch(Throwable $e){if($this->wantsJson())return $this->response->setStatusCode(422)->setJSON(array_merge(['error'=>$e->getMessage()],$this->csrfPayload()));$this->fail($e);}return redirect()->to(base_url('transaction-documents/transactions/'.$id));}
    public function bulkUpdateStatus(){try{$count=$this->tdms->bulkUpdateStatus((array)$this->request->getPost('transaction_ids'),(string)$this->request->getPost('status'),$this->actor());$this->session->setFlashdata('notif_success',$count.' transaction statuses updated.');}catch(Throwable $e){$this->fail($e);}return redirect()->to(base_url('transaction-documents/transactions'));}
    public function documents(){return $this->page('tdms/documents','Documents',['documents'=>$this->tdms->documents((string)$this->request->getGet('q')),'transactions'=>$this->tdms->transactions('',300),'query'=>(string)$this->request->getGet('q'),'settings'=>$this->tdms->settings(),'documentTypes'=>$this->tdms->documentTypes(true)]);}
    public function exportTransactions(){return $this->exportCsv('transactions.csv',['Transaction number','Request type','Subject','Citizen','Email','Mobile','Assigned office','Assigned role','Status','Priority','SLA due','Created'],array_map(static fn($r)=>[$r['transaction_number'],$r['request_type'],$r['subject'],$r['citizen_name'],$r['citizen_email'],$r['citizen_mobile'],$r['office_name'],$r['role_name'],$r['status'],$r['priority'],$r['due_at'],$r['created_at']],$this->tdms->transactions('',10000)));}
    public function exportDocuments(){return $this->exportCsv('documents.csv',['Title','Direction','Type','Transaction','Filename','MIME type','Size bytes','Text extraction status','Text extraction error','Route status','Created'],array_map(static fn($r)=>[$r['title'],$r['direction'],$r['document_type'],$r['transaction_number'],$r['original_name'],$r['mime_type'],$r['file_size'],$r['text_extraction_status']??'not_requested',$r['text_extraction_error']??'',$r['route_status'],$r['created_at']],$this->tdms->documents('',10000)));}
    private function exportCsv(string $filename,array $header,array $rows){$path=WRITEPATH.bin2hex(random_bytes(12)).'.csv';$handle=fopen($path,'wb');fputcsv($handle,$header);foreach($rows as $row){$safe=array_map(static function($value){$text=(string)$value;return preg_match('/\A\s*[=+@-]/',$text)===1?"'".$text:$text;},$row);fputcsv($handle,$safe);}fclose($handle);return $this->response->download($path,null)->setFileName($filename)->setFileDelete(true);}
    public function uploadDocument(){try{$file=$this->request->getFile('document');if($file===null)throw new \InvalidArgumentException('Choose a document to upload.');$saved=$this->tdms->storeDocument((int)$this->request->getPost('transaction_id')?:null,(string)$this->request->getPost('direction'),(string)$this->request->getPost('document_type'),(string)$this->request->getPost('title'),(string)$this->request->getPost('description'),$this->actor(),$file);$this->session->setFlashdata('notif_success','Document archived.');$this->session->setFlashdata('tdms_document_qr_'.$saved['id'],$this->tdms->qr(site_url('documents/verify/'.$saved['token'])));}catch(Throwable $e){$this->fail($e);}return redirect()->to(base_url('transaction-documents/documents'));}
    public function documentView(int $id){$document=$this->tdms->documentDetails($id);if($document===null)return $this->response->setStatusCode(404)->setJSON(['error'=>'Document not found.']);$this->tdms->audit($this->actor(),'document.viewed','document',$id,[]);return $this->response->setJSON($document);}
    public function documentFile(int $id)
    {
        $document = $this->tdms->documentPath($id);
        if ($document === null) return $this->response->setStatusCode(404)->setBody('Document not found.');

        $row = $document['row'];
        $filename = basename((string) $row['original_name']);
        $download = $this->request->getGet('download') === '1';
        $preview = $this->request->getGet('preview') === '1';
        if ($download) {
            $this->tdms->audit($this->actor(), 'document.downloaded', 'document', $id, []);
            return $this->response->download($document['path'], null)->setFileName($filename);
        }
        if ($preview) {
            $this->response->getCSP()->clearDirective('frame-ancestors');
            $this->response->getCSP()->addFrameAncestor('self');
        }

        $mime = strtolower((string) $row['mime_type']);
        $inlineMime = in_array($mime, ['application/pdf', 'image/jpeg', 'image/png'], true);
        $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
        $inlineText = $preview && $extension === 'txt' && in_array($mime, ['text/plain', 'application/octet-stream'], true);
        if ($inlineMime || $inlineText) {
            $contents = file_get_contents($document['path']);
            if ($contents === false) return $this->response->setStatusCode(404)->setBody('Document file is unavailable.');
            $this->tdms->audit($this->actor(), 'document.previewed', 'document', $id, []);
            $fallback = preg_replace('/[^A-Za-z0-9._-]/', '_', $filename) ?: 'document';
            return $this->response
                ->setHeader('Content-Type', $inlineText ? 'text/plain; charset=UTF-8' : $mime)
                ->setHeader('Content-Disposition', 'inline; filename="' . $fallback . '"; filename*=UTF-8\'\'' . rawurlencode($filename))
                ->setHeader('X-Content-Type-Options', 'nosniff')
                ->setBody($contents);
        }

        if (!$preview) {
            $this->tdms->audit($this->actor(), 'document.downloaded', 'document', $id, []);
            return $this->response->download($document['path'], null)->setFileName($filename);
        }

        $this->tdms->audit($this->actor(), 'document.previewed', 'document', $id, []);
        return $this->response->setBody(view('tdms/file_preview', [
            'document' => $row,
            'downloadUrl' => base_url('transaction-documents/documents/' . $id . '/file?download=1'),
        ]));
    }
    public function reindexDocument(int $id){try{$method=$this->tdms->reindexDocument($id,$this->actor());$this->session->setFlashdata('notif_success',$method==='ocr'?'Document OCR completed and its text is searchable.':'Document text was extracted and is searchable.');}catch(Throwable $e){$this->fail($e);}return redirect()->to(base_url('transaction-documents/documents'));}
    public function routeDocument(int $id){try{$this->tdms->routeDocument($id,(string)$this->request->getPost('action'),$this->actor());$this->session->setFlashdata('notif_success','Document routing updated.');}catch(Throwable $e){$this->fail($e);}return redirect()->to(base_url('transaction-documents/documents'));}
    public function workflow(){return $this->page('tdms/workflow','Routing workflow designer',['steps'=>$this->tdms->workflow(),'offices'=>$this->tdms->offices(),'roles'=>$this->tdms->roles(),'requestTypes'=>$this->tdms->requestTypes(),'documentTypes'=>$this->tdms->documentTypes()]);}
    public function audit(){return $this->page('tdms/audit','Transaction & Document audit history',['logs'=>$this->tdms->auditLogs()]);}
    public function saveWorkflow(){try{$this->tdms->saveWorkflow($this->request->getPost(),$this->actor());$this->session->setFlashdata('notif_success','Routing workflow saved.');}catch(Throwable $e){$this->fail($e);}return redirect()->to(base_url('transaction-documents/workflow'));}
    public function permissions(){ $db=db_connect();$role=(int)($this->request->getGet('role')?:1);return $this->page('tdms/permissions','Module permissions',['roles'=>$db->table('user_role')->orderBy('role_name')->get()->getResultArray(),'permissions'=>$db->table('tdms_permissions')->get()->getResultArray(),'selectedRole'=>$role,'grants'=>array_column($db->table('tdms_role_permissions')->select('permission_id')->where('role_id',$role)->get()->getResultArray(),'permission_id')]);}
    public function savePermissions()
    {
        $db=db_connect();$role=(int)$this->request->getPost('role_id');
        if($role<1||$db->table('user_role')->where('id',$role)->countAllResults()!==1){$this->session->setFlashdata('notif_error','Choose a valid role.');return redirect()->back();}
        $ids=array_map('intval',(array)$this->request->getPost('permissions'));$selected=$db->table('tdms_permissions')->whereIn('id',$ids?:[0])->get()->getResultArray();$codes=array_column($selected,'permission_code');
        foreach(['transactions.manage'=>'transactions.view','documents.manage'=>'documents.view'] as $manage=>$view)if(in_array($manage,$codes,true)&&!in_array($view,$codes,true)){$dependency=$db->table('tdms_permissions')->where('permission_code',$view)->get()->getRowArray();if($dependency)$ids[]=(int)$dependency['id'];}
        $ids=array_values(array_unique($ids));$db->transStart();$db->table('tdms_role_permissions')->where('role_id',$role)->delete();
        foreach($ids as $id)if($db->table('tdms_permissions')->where('id',$id)->countAllResults()===1)$db->table('tdms_role_permissions')->insert(['role_id'=>$role,'permission_id'=>$id,'created_at'=>gmdate('Y-m-d H:i:s')]);
        $menu=$db->table('user_menu')->where('url','transaction-documents')->get()->getRowArray();
        if($menu){$has=$ids!==[];$exists=$db->table('user_access')->where(['role_id'=>$role,'menu_id'=>$menu['id']])->countAllResults()>0;if($has&&!$exists)$db->table('user_access')->insert(['role_id'=>$role,'menu_id'=>$menu['id']]);if(!$has&&$exists)$db->table('user_access')->where(['role_id'=>$role,'menu_id'=>$menu['id']])->delete();$categoryId=(int)$menu['menu_category'];$categoryAccess=$db->table('user_access')->where(['role_id'=>$role,'menu_category_id'=>$categoryId])->countAllResults()>0;if($has&&!$categoryAccess)$db->table('user_access')->insert(['role_id'=>$role,'menu_category_id'=>$categoryId]);}
        $db->transComplete();$this->session->setFlashdata('notif_success','Module permissions saved.');return redirect()->to(base_url('transaction-documents/permissions?role='.$role));
    }
    public function verifyTransaction(string $token){$record=$this->tdms->verifyTransaction($token);return view('tdms/verify',['title'=>'Transaction verification','record'=>$record,'kind'=>'transaction']);}
    public function verifyDocument(string $token){$record=$this->tdms->verifyDocument($token);return view('tdms/verify',['title'=>'Document verification','record'=>$record,'kind'=>'document']);}
}
