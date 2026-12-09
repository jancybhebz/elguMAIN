<?php

namespace App\Controllers;

use App\Models\ApplicationModel;
use App\Services\Tdms\OperationsPlatformService;
use App\Services\TransactionDocumentService;
use Dompdf\Dompdf;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Throwable;

class TransactionDocumentController extends BaseController
{
    private TransactionDocumentService $tdms;
    private OperationsPlatformService $ops;
    public function __construct(){ $this->tdms=new TransactionDocumentService(); $this->ops=new OperationsPlatformService(); }
    private function page(string $view,string $title,array $data=[]){$roleIds=ApplicationModel::resolveSessionRoleIds();$permissions=$roleIds===[]?[]:db_connect()->table('tdms_role_permissions rp')->select('p.permission_code')->join('tdms_permissions p','p.id=rp.permission_id')->whereIn('rp.role_id',$roleIds)->get()->getResultArray();return view($view,array_merge($this->data,['title'=>$title,'tdmsPermissions'=>array_column($permissions,'permission_code')],$data));}
    private function actor(): int{return (int)$this->session->get('userID');}
    private function fail(Throwable $e): void{$this->session->setFlashdata('notif_error',$e->getMessage());}
    private function wantsJson(): bool{return $this->request->isAJAX()||str_contains($this->request->getHeaderLine('Accept'),'application/json');}
    private function csrfPayload(): array{return ['csrfToken'=>csrf_token(),'csrfHash'=>csrf_hash()];}
    public function dashboard(){return $this->page('tdms/dashboard','Transaction & Document Management',['stats'=>$this->tdms->dashboard()]);}
    public function transactions(){
        $filters = [
            'q'         => (string) $this->request->getGet('q'),
            'status'    => (string) $this->request->getGet('status'),
            'office_id' => (string) $this->request->getGet('office_id'),
            'priority'  => (string) $this->request->getGet('priority'),
            'category'  => (string) $this->request->getGet('category'),
            'date_from' => (string) $this->request->getGet('date_from'),
            'date_to'   => (string) $this->request->getGet('date_to'),
        ];
        $roleIds = ApplicationModel::resolveSessionRoleIds();
        $userOfficeId = (int) ($this->session->get('office_id') ?? ($this->data['user']['office_id'] ?? 0));
        $rows = $this->ops->queryTransactionsFiltered($filters, $this->actor(), $userOfficeId, $roleIds);
        return $this->page('tdms/transactions','Transactions',[
            'transactions' => $rows,
            'filters'      => $filters,
            'query'        => $filters['q'],
            'settings'     => $this->tdms->settings(),
            'requestTypes' => $this->tdms->requestTypes(true),
            'offices'      => $this->tdms->offices(),
            'roles'        => $this->tdms->roles(),
            'users'        => $this->ops->listUsers(),
        ]);
    }
    public function createTransaction(){try{$created=$this->ops->createExpandedTransaction($this->request->getPost(),$this->actor(),$this->request->getFileMultiple('attachments')??[]);if($this->wantsJson())return $this->response->setJSON(array_merge(['ok'=>true,'message'=>'Transaction '.$created['number'].' created.','created'=>$created],$this->csrfPayload()));$this->session->setFlashdata('notif_success','Transaction '.$created['number'].' created. Citizen notification delivery is attempted using configured channels.');$this->session->setFlashdata('tdms_transaction_qr',$this->tdms->qr(site_url('transactions/verify/'.$created['token'])));return redirect()->to(base_url('transaction-documents/transactions/'.$created['id']));}catch(Throwable $e){if($this->wantsJson())return $this->response->setStatusCode(422)->setJSON(array_merge(['error'=>$e->getMessage()],$this->csrfPayload()));$this->fail($e);return redirect()->back()->withInput();}}
    public function transaction(int $id){$record=$this->ops->getTransactionFull($id);if(!$record)return $this->response->setStatusCode(404)->setBody('Transaction not found.');return $this->page('tdms/transaction','Transaction '.$record['transaction_number'],['record'=>$record,'qr'=>$this->session->getFlashdata('tdms_transaction_qr'),'offices'=>$this->tdms->offices(),'roles'=>$this->tdms->roles(),'users'=>$this->ops->listUsers()]);}
    public function transactionView(int $id){$record=$this->ops->getTransactionFull($id);if(!$record)return $this->response->setStatusCode(404)->setJSON(['error'=>'Transaction not found.']);$this->tdms->audit($this->actor(),'transaction.viewed','transaction',$id,[]);return $this->response->setJSON($record);}
    public function assignTransaction(int $id){try{$this->tdms->assignTransaction($id,(int)$this->request->getPost('office_id'),(int)$this->request->getPost('assigned_role_id'),$this->actor());if($this->wantsJson())return $this->response->setJSON(array_merge(['ok'=>true,'message'=>'Transaction assignment updated.','record'=>$this->tdms->transaction($id)],$this->csrfPayload()));$this->session->setFlashdata('notif_success','Transaction assignment updated.');}catch(Throwable $e){if($this->wantsJson())return $this->response->setStatusCode(422)->setJSON(array_merge(['error'=>$e->getMessage()],$this->csrfPayload()));$this->fail($e);}return redirect()->to(base_url('transaction-documents/transactions/'.$id));}
    public function updateStatus(int $id){try{$this->tdms->updateStatus($id,(string)$this->request->getPost('status'),(string)$this->request->getPost('remarks'),$this->actor());if($this->wantsJson())return $this->response->setJSON(array_merge(['ok'=>true,'message'=>'Transaction status updated.','record'=>$this->tdms->transaction($id)],$this->csrfPayload()));$this->session->setFlashdata('notif_success','Transaction status updated.');}catch(Throwable $e){if($this->wantsJson())return $this->response->setStatusCode(422)->setJSON(array_merge(['error'=>$e->getMessage()],$this->csrfPayload()));$this->fail($e);}return redirect()->to(base_url('transaction-documents/transactions/'.$id));}
    public function bulkUpdateStatus(){try{$count=$this->tdms->bulkUpdateStatus((array)$this->request->getPost('transaction_ids'),(string)$this->request->getPost('status'),$this->actor());$this->session->setFlashdata('notif_success',$count.' transaction statuses updated.');}catch(Throwable $e){$this->fail($e);}return redirect()->to(base_url('transaction-documents/transactions'));}
    public function documents(){
        $filters = [
            'q'               => (string) $this->request->getGet('q'),
            'status'          => (string) $this->request->getGet('status'),
            'direction'       => (string) $this->request->getGet('direction'),
            'confidentiality' => (string) $this->request->getGet('confidentiality'),
        ];
        $roleIds = ApplicationModel::resolveSessionRoleIds();
        $userOfficeId = (int) ($this->session->get('office_id') ?? ($this->data['user']['office_id'] ?? 0));
        return $this->page('tdms/documents','Documents',[
            'documents'     => $this->ops->queryDocumentsFiltered($filters, $this->actor(), $userOfficeId, $roleIds),
            'filters'       => $filters,
            'transactions'  => $this->tdms->transactions('',300),
            'query'         => $filters['q'],
            'settings'      => $this->tdms->settings(),
            'documentTypes' => $this->tdms->documentTypes(true),
            'offices'       => $this->tdms->offices(),
            'users'         => $this->ops->listUsers(),
        ]);
    }
    public function exportTransactions(){return $this->exportCsv('transactions.csv',['Transaction number','Request type','Subject','Citizen','Email','Mobile','Assigned office','Assigned role','Status','Priority','SLA due','Created'],array_map(static fn($r)=>[$r['transaction_number'],$r['request_type'],$r['subject'],$r['citizen_name'],$r['citizen_email'],$r['citizen_mobile'],$r['office_name'],$r['role_name'],$r['status'],$r['priority'],$r['due_at'],$r['created_at']],$this->tdms->transactions('',10000)));}
    public function exportDocuments(){return $this->exportCsv('documents.csv',['Title','Direction','Type','Transaction','Filename','MIME type','Size bytes','Text extraction status','Text extraction error','Route status','Created'],array_map(static fn($r)=>[$r['title'],$r['direction'],$r['document_type'],$r['transaction_number'],$r['original_name'],$r['mime_type'],$r['file_size'],$r['text_extraction_status']??'not_requested',$r['text_extraction_error']??'',$r['route_status'],$r['created_at']],$this->tdms->documents('',10000)));}
    private function exportCsv(string $filename, array $header, array $rows)
    {
        $handle = fopen('php://temp', 'w+b');
        fputcsv($handle, $header);
        foreach ($rows as $row) {
            $safe = array_map(static function ($value) {
                $text = (string) $value;
                return preg_match('/\A\s*[=+@-]/', $text) === 1 ? "'" . $text : $text;
            }, $row);
            fputcsv($handle, $safe);
        }
        rewind($handle);
        $csv = (string) stream_get_contents($handle);
        fclose($handle);
        return $this->response->download($filename, $csv);
    }
    public function uploadDocument(){try{$file=$this->request->getFile('document');if($file===null)throw new \InvalidArgumentException('Choose a document to upload.');$saved=$this->ops->registerExpandedDocument($this->request->getPost(),$this->actor(),$file);if($this->wantsJson())return $this->response->setJSON(array_merge(['ok'=>true,'message'=>'Document '.$saved['number'].' archived.','saved'=>$saved],$this->csrfPayload()));$this->session->setFlashdata('notif_success','Document '.$saved['number'].' archived.');$this->session->setFlashdata('tdms_document_qr_'.$saved['id'],$this->tdms->qr(site_url('documents/verify/'.$saved['token'])));}catch(Throwable $e){if($this->wantsJson())return $this->response->setStatusCode(422)->setJSON(array_merge(['error'=>$e->getMessage()],$this->csrfPayload()));$this->fail($e);}return redirect()->to(base_url('transaction-documents/documents'));}
    public function documentView(int $id){$document=$this->ops->getDocumentFull($id);if($document===null)return $this->response->setStatusCode(404)->setJSON(['error'=>'Document not found.']);$this->tdms->audit($this->actor(),'document.viewed','document',$id,[]);return $this->response->setJSON($document);}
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

    public function updateTransaction(int $id)
    {
        try {
            $this->ops->updateTransactionMetadata($id, $this->request->getPost(), $this->actor());
            if ($this->wantsJson()) {
                return $this->response->setJSON(array_merge(['ok' => true, 'message' => 'Transaction updated.'], $this->csrfPayload()));
            }
            $this->session->setFlashdata('notif_success', 'Transaction updated.');
        } catch (Throwable $e) {
            if ($this->wantsJson()) {
                return $this->response->setStatusCode(422)->setJSON(array_merge(['error' => $e->getMessage()], $this->csrfPayload()));
            }
            $this->fail($e);
        }
        return redirect()->to(base_url('transaction-documents/transactions'));
    }

    public function transitionTransaction(int $id)
    {
        try {
            $this->ops->transitionTransaction(
                $id,
                (string) $this->request->getPost('status'),
                (string) $this->request->getPost('current_stage'),
                (string) $this->request->getPost('remarks'),
                $this->request->getPost('is_internal_remark') === '1',
                $this->actor(),
                $this->request->getPost('to_office_id') ? (int) $this->request->getPost('to_office_id') : null,
                $this->request->getPost('assigned_user_id') ? (int) $this->request->getPost('assigned_user_id') : null
            );
            if ($this->wantsJson()) {
                return $this->response->setJSON(array_merge(['ok' => true, 'message' => 'Transaction workflow updated.'], $this->csrfPayload()));
            }
            $this->session->setFlashdata('notif_success', 'Transaction workflow updated.');
        } catch (Throwable $e) {
            if ($this->wantsJson()) {
                return $this->response->setStatusCode(422)->setJSON(array_merge(['error' => $e->getMessage()], $this->csrfPayload()));
            }
            $this->fail($e);
        }
        return redirect()->to(base_url('transaction-documents/transactions'));
    }

    public function softDeleteTransaction(int $id)
    {
        try {
            $this->ops->softDeleteTransaction($id, (string) $this->request->getPost('reason'), (string) $this->request->getPost('password'), $this->actor());
            if ($this->wantsJson()) {
                return $this->response->setJSON(array_merge(['ok' => true, 'message' => 'Transaction deleted.'], $this->csrfPayload()));
            }
            $this->session->setFlashdata('notif_success', 'Transaction soft-deleted.');
        } catch (Throwable $e) {
            if ($this->wantsJson()) {
                return $this->response->setStatusCode(422)->setJSON(array_merge(['error' => $e->getMessage()], $this->csrfPayload()));
            }
            $this->fail($e);
        }
        return redirect()->to(base_url('transaction-documents/transactions'));
    }

    public function checkDuplicates()
    {
        $matches = $this->ops->findPotentialDuplicates(
            (string) $this->request->getGet('client_name'),
            (string) $this->request->getGet('subject')
        );
        return $this->response->setJSON(['duplicates' => $matches]);
    }

    public function addChecklist(int $id)
    {
        $this->ops->addChecklistItem($id, (string) $this->request->getPost('item_label'));
        return $this->response->setJSON(array_merge(['ok' => true], $this->csrfPayload()));
    }

    public function toggleChecklist(int $itemId)
    {
        $this->ops->toggleChecklistItem($itemId, $this->actor());
        return $this->response->setJSON(array_merge(['ok' => true], $this->csrfPayload()));
    }

    public function printSlip(int $id, string $type = 'transaction')
    {
        $record = $this->ops->getTransactionFull($id);
        if (! $record) {
            return $this->response->setStatusCode(404)->setBody('Transaction not found.');
        }
        $html = view('tdms/print_slip', ['record' => $record, 'slipType' => $type, 'SystemPreferences' => $this->data['SystemPreferences'] ?? []]);
        $dompdf = new Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        return $this->response->setHeader('Content-Type', 'application/pdf')->setBody($dompdf->output());
    }

    public function exportTransactionsXlsx()
    {
        $rows = $this->tdms->transactions('', 5000);
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray(['Transaction No', 'Category', 'Request Type', 'Subject', 'Client', 'Department', 'Status', 'Priority', 'SLA Due', 'Created'], null, 'A1');
        $rIdx = 2;
        foreach ($rows as $r) {
            $sheet->fromArray([
                $r['transaction_number'], $r['transaction_category'] ?? '', $r['request_type'],
                $r['subject'], $r['citizen_name'], $r['office_name'] ?? '',
                $r['status'], $r['priority'], $r['due_at'] ?? '', $r['created_at'],
            ], null, 'A' . $rIdx++);
        }
        $tmp = WRITEPATH . bin2hex(random_bytes(10)) . '.xlsx';
        try {
            (new Xlsx($spreadsheet))->save($tmp);
            $bytes = (string) file_get_contents($tmp);
        } finally {
            if (is_file($tmp)) {
                @unlink($tmp);
            }
        }
        return $this->response->download('transactions.xlsx', $bytes);
    }

    public function exportTransactionsPdf()
    {
        $rows = $this->tdms->transactions('', 500);
        $html = view('tdms/print_registry', ['kind' => 'transactions', 'rows' => $rows, 'SystemPreferences' => $this->data['SystemPreferences'] ?? []]);
        $dompdf = new Dompdf();
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();
        return $this->response->setHeader('Content-Type', 'application/pdf')->setBody($dompdf->output());
    }

    public function createDocumentVersion(int $id)
    {
        try {
            $file = $this->request->getFile('document');
            if (! $file) {
                throw new \InvalidArgumentException('Choose a file for the new version.');
            }
            $ver = $this->ops->createDocumentVersion($id, (string) $this->request->getPost('revision_remarks'), $this->actor(), $file);
            if ($this->wantsJson()) {
                return $this->response->setJSON(array_merge(['ok' => true, 'version' => $ver, 'message' => 'Version ' . $ver . ' uploaded.'], $this->csrfPayload()));
            }
            $this->session->setFlashdata('notif_success', 'Document version ' . $ver . ' uploaded.');
        } catch (Throwable $e) {
            if ($this->wantsJson()) {
                return $this->response->setStatusCode(422)->setJSON(array_merge(['error' => $e->getMessage()], $this->csrfPayload()));
            }
            $this->fail($e);
        }
        return redirect()->to(base_url('transaction-documents/documents'));
    }

    public function dispatchDocumentRoutes(int $id)
    {
        try {
            $officeIds = (array) $this->request->getPost('target_office_ids');
            $userIds = (array) $this->request->getPost('target_user_ids');
            $targets = [];
            foreach ($officeIds as $oid) {
                $targets[] = ['office_id' => (int) $oid];
            }
            foreach ($userIds as $uid) {
                $targets[] = ['user_id' => (int) $uid];
            }
            $this->ops->dispatchDocumentRoutes(
                $id,
                (string) $this->request->getPost('routing_mode'),
                $targets,
                (string) $this->request->getPost('instruction'),
                $this->request->getPost('deadline_at') ? (string) $this->request->getPost('deadline_at') : null,
                $this->actor()
            );
            if ($this->wantsJson()) {
                return $this->response->setJSON(array_merge(['ok' => true, 'message' => 'Document routed.'], $this->csrfPayload()));
            }
            $this->session->setFlashdata('notif_success', 'Document routed.');
        } catch (Throwable $e) {
            if ($this->wantsJson()) {
                return $this->response->setStatusCode(422)->setJSON(array_merge(['error' => $e->getMessage()], $this->csrfPayload()));
            }
            $this->fail($e);
        }
        return redirect()->to(base_url('transaction-documents/documents'));
    }

    public function actOnDocumentRoute(int $routeId)
    {
        try {
            $this->ops->actOnDocumentRoute($routeId, (string) $this->request->getPost('action'), (string) $this->request->getPost('remarks'), $this->actor());
            return $this->response->setJSON(array_merge(['ok' => true, 'message' => 'Routing action recorded.'], $this->csrfPayload()));
        } catch (Throwable $e) {
            return $this->response->setStatusCode(422)->setJSON(array_merge(['error' => $e->getMessage()], $this->csrfPayload()));
        }
    }

    public function softDeleteDocument(int $id)
    {
        try {
            $this->ops->softDeleteDocument($id, (string) $this->request->getPost('reason'), (string) $this->request->getPost('password'), $this->actor());
            if ($this->wantsJson()) {
                return $this->response->setJSON(array_merge(['ok' => true, 'message' => 'Document deleted.'], $this->csrfPayload()));
            }
            $this->session->setFlashdata('notif_success', 'Document soft-deleted.');
        } catch (Throwable $e) {
            if ($this->wantsJson()) {
                return $this->response->setStatusCode(422)->setJSON(array_merge(['error' => $e->getMessage()], $this->csrfPayload()));
            }
            $this->fail($e);
        }
        return redirect()->to(base_url('transaction-documents/documents'));
    }
}
