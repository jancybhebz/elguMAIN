<?php

namespace App\Controllers;

use App\Services\BusinessPermitService;
use App\Services\BusinessPermitTemplateService;
use Throwable;

class BusinessPermitController extends BaseController
{
    private BusinessPermitService $permits;
    private BusinessPermitTemplateService $templates;
    public function __construct()
    {
        $this->permits = new BusinessPermitService();
        $this->templates = new BusinessPermitTemplateService();
    }
    private function permissionCodes(): array
    {
        $roleIds = \App\Models\ApplicationModel::resolveSessionRoleIds();
        if ($roleIds === []) {
            return [];
        }
        return array_values(array_unique(array_column(
            db_connect()->table('business_role_permissions rp')
                ->select('p.permission_code')
                ->join('business_permissions p', 'p.id = rp.permission_id')
                ->whereIn('rp.role_id', $roleIds)
                ->get()->getResultArray(),
            'permission_code'
        )));
    }
    private function page(string $view, string $title, array $data = []) { return view($view, array_merge($this->data, ['title' => $title, 'businessPermissions' => $this->permissionCodes()], $data)); }
    private function actor(): int { return (int) $this->session->get('userID'); }
    private function fail(Throwable $e): void { $this->session->setFlashdata('notif_error', $e->getMessage()); }
    private function notFound() { return $this->response->setStatusCode(404)->setBody(view('errors/html/error_404')); }

    public function dashboard() { return $this->page('business_permits/dashboard', 'Business Permits overview', ['stats' => $this->permits->dashboard(), 'expiring' => $this->permits->expiringEstablishments(60, 8)]); }
    public function establishments()
    {
        return $this->page('business_permits/establishments', 'Business establishments', [
            'noticeTemplates' => $this->templates->templates('notice', true),
            'nextCaseNo' => $this->permits->nextRecordNumber('case'),
            'nextNoticeNo' => $this->permits->nextRecordNumber('notice'),
            'systemName' => (string) (($this->data['SystemPreferences']['application_name'] ?? '') ?: 'Municipal Government of Paete'),
        ]);
    }
    public function establishmentsData() { return $this->response->setJSON($this->permits->establishmentsData($this->request->getGet())); }
    public function establishmentRecordStatus(int $id) { return $this->response->setJSON($this->permits->establishmentRecordStatus($id)); }
    public function saveEstablishment(?int $id = null)
    {
        try { $saved = $this->permits->saveEstablishment($this->request->getPost(), $this->actor(), $id); $this->session->setFlashdata('notif_success', $id === null ? 'Business establishment saved.' : 'Business establishment updated.'); }
        catch (Throwable $e) { $this->fail($e); }
        return redirect()->to(base_url('business-permits/establishments'));
    }
    public function imports() { return $this->page('business_permits/imports', 'Business data imports', ['batches' => $this->permits->batches()]); }
    public function stageImport()
    {
        try { $file = $this->request->getFile('business_file'); if ($file === null || ! $file->isValid()) throw new \InvalidArgumentException('Choose a valid CSV or XLSX file.'); $id = $this->permits->stage($file->getTempName(), $file->getName(), $this->actor()); $this->session->setFlashdata('notif_success', 'Import staged for review.'); return redirect()->to(base_url('business-permits/imports/' . $id)); }
        catch (Throwable $e) { $this->fail($e); return redirect()->to(base_url('business-permits/imports')); }
    }
    public function importBatch(int $id)
    {
        $batch = $this->permits->batch($id, (int) $this->request->getGet('page')); if ($batch === null) return $this->notFound();
        return $this->page('business_permits/import_batch', 'Review business import', ['batch' => $batch]);
    }
    public function postImport(int $id)
    {
        try { $count = $this->permits->postBatch($id); $this->session->setFlashdata('notif_success', $count . ' business establishments imported successfully.'); }
        catch (Throwable $e) { $this->fail($e); }
        return redirect()->to(base_url('business-permits/imports/' . $id));
    }
    public function cancelImport(int $id)
    {
        try { $this->permits->cancelBatch($id); $this->session->setFlashdata('notif_success', 'Import batch cancelled.'); }
        catch (Throwable $e) { $this->fail($e); }
        return redirect()->to(base_url('business-permits/imports/' . $id));
    }
    public function records(string $type)
    {
        $titles = ['compliance' => 'Compliance monitoring', 'case' => 'Case management', 'notice' => 'Notices', 'issuance' => 'Issuances'];
        if (! isset($titles[$type])) return $this->notFound();
        $templates = in_array($type, BusinessPermitTemplateService::TYPES, true)
            ? $this->templates->templates($type, true)
            : [];
        return $this->page('business_permits/records', $titles[$type], [
            'recordType' => $type,
            'records' => $this->permits->records($type),
            'establishments' => $this->permits->establishments(),
            'templates' => $templates,
            'nextRecordNo' => in_array($type, ['case', 'notice'], true) ? $this->permits->nextRecordNumber($type) : '',
            'systemName' => (string) (($this->data['SystemPreferences']['application_name'] ?? '') ?: 'Municipal Government of Paete'),
        ]);
    }
    public function saveRecord(string $type, ?int $id = null)
    {
        try {
            $attachments = $type === 'case' ? ($this->request->getFileMultiple('attachments') ?? []) : [];
            $this->permits->saveRecord($type, $this->request->getPost(), $this->actor(), $id, $attachments);
            $this->session->setFlashdata('notif_success', ucfirst($type) . ' record saved.');
        } catch (Throwable $e) {
            $this->fail($e);
        }
        $path = $type === 'case' ? 'cases' : ($type === 'issuance' ? 'issuances' : $type);
        return redirect()->to(base_url('business-permits/' . $path));
    }

    public function downloadAttachment(int $attachmentId)
    {
        $doc = $this->permits->attachmentPath($attachmentId);
        if ($doc === null) {
            return $this->notFound();
        }
        return $this->response->download($doc['absolute_path'], null)->setFileName((string) $doc['original_name']);
    }

    public function sendNoticeEmail()
    {
        try {
            $preferences = $this->data['SystemPreferences'] ?? [];
            $recipientEmail = $this->permits->sendNoticeEmail(
                $this->request->getPost(),
                is_array($preferences) ? $preferences : []
            );
            return $this->response->setJSON([
                'ok' => true,
                'message' => 'Notice emailed as PDF to ' . $recipientEmail . '.',
                'csrfToken' => csrf_hash(),
            ]);
        } catch (Throwable $e) {
            return $this->response->setStatusCode(422)->setJSON([
                'ok' => false,
                'message' => $e->getMessage(),
                'csrfToken' => csrf_hash(),
            ]);
        }
    }

    public function templates()
    {
        $this->response->getCSP()->addStyleSrcAttr('unsafe-inline');
        return $this->page('business_permits/templates', 'Business templates', [
            'templates' => $this->templates->templates(),
            'tokenCatalog' => BusinessPermitTemplateService::tokenCatalog(),
            'sampleTokens' => BusinessPermitTemplateService::sampleTokens(),
            'starterTemplates' => BusinessPermitTemplateService::starterTemplates(),
        ]);
    }

    public function saveTemplate(?int $id = null)
    {
        try {
            $post = $this->request->getPost();
            $targetId = $id ?? (int) ($post['id'] ?? 0);
            $this->templates->save($post, $this->actor(), $targetId);
            $this->session->setFlashdata('notif_success', $targetId > 0 ? 'Business template updated.' : 'Business template created.');
        } catch (Throwable $e) {
            $this->fail($e);
        }
        return redirect()->to(base_url('business-permits/templates'));
    }

    public function deleteTemplate(int $id)
    {
        try {
            $this->templates->delete($id);
            $this->session->setFlashdata('notif_success', 'Business template deleted.');
        } catch (Throwable $e) {
            $this->fail($e);
        }
        return redirect()->to(base_url('business-permits/templates'));
    }

    public function printRecord(int $recordId)
    {
        $record = db_connect()->table('business_records')->where('id', $recordId)->get()->getRowArray();
        if ($record === null || ! in_array($record['record_type'], BusinessPermitTemplateService::TYPES, true)) {
            return $this->notFound();
        }
        $required = $record['record_type'] === 'notice' ? 'notices.view' : 'issuances.view';
        if (! in_array($required, $this->permissionCodes(), true)) {
            return $this->response->setStatusCode(403)->setBody(view('pages/commons/forbidden'));
        }
        $establishment = $this->permits->establishment((int) $record['establishment_id']);
        $templateId = (int) $this->request->getGet('template_id');
        if ($templateId <= 0 && ! empty($record['template_id'])) {
            $templateId = (int) $record['template_id'];
        }
        if ($templateId > 0) {
            $template = $this->templates->template($templateId);
            if ($template === null || $template['template_type'] !== $record['record_type']) {
                return $this->notFound();
            }
        } else {
            $template = $this->templates->defaultTemplate((string) $record['record_type']);
        }
        if ($template === null) {
            return $this->notFound();
        }
        $preferences = $this->data['SystemPreferences'] ?? [];
        $notes = (string) ($record['notes'] ?? '');
        if ($record['record_type'] === 'notice' && $notes !== '' && preg_match('/<[a-z][\s\S]*>/i', $notes) === 1) {
            $rendered = [
                'template' => $template,
                'html' => $notes,
                'css' => (string) ($template['content_css'] ?? ''),
            ];
        } else {
            $rendered = $this->templates->render((int) $template['id'], $record, $establishment, is_array($preferences) ? $preferences : []);
        }
        return view('pages/template_document', [
            'title' => (string) $record['title'],
            'renderedTemplate' => $rendered,
        ]);
    }

    public function permissions()
    {
        $db = db_connect();
        $roles = $db->table('user_role')->orderBy('role_name')->get()->getResultArray();
        $permissions = $db->table('business_permissions')->orderBy('permission_code')->get()->getResultArray();
        $grants = $db->table('business_role_permissions rp')->select('rp.role_id, p.permission_code')->join('business_permissions p', 'p.id = rp.permission_id')->get()->getResultArray();
        $byRole = [];
        foreach ($grants as $grant) $byRole[(int) $grant['role_id']][] = $grant['permission_code'];
        return $this->page('business_permits/permissions', 'Business Permits role access', ['roles' => $roles, 'permissions' => $permissions, 'roleGrants' => $byRole]);
    }

    public function savePermissions()
    {
        $db = db_connect(); $roleId = (int) $this->request->getPost('role_id');
        $role = $db->table('user_role')->where('id', $roleId)->get()->getRowArray();
        if ($role === null) { $this->fail(new \InvalidArgumentException('Select a valid role.')); return redirect()->to(base_url('business-permits/permissions')); }
        $selected = $this->request->getPost('permissions');
        $selected = is_array($selected) ? array_values(array_unique(array_filter(array_map('strval', $selected)))) : [];
        $allowed = array_column($db->table('business_permissions')->select('permission_code')->get()->getResultArray(), 'permission_code');
        $selected = array_values(array_intersect($selected, $allowed));
        if (in_array($roleId, \App\Models\ApplicationModel::resolveSessionRoleIds(), true) && ! in_array('dashboard.view', $selected, true)) {
            $this->fail(new \InvalidArgumentException('Your current role must retain Business Permits overview access.'));
            return redirect()->to(base_url('business-permits/permissions'));
        }
        $db->transBegin();
        try {
            $db->table('business_role_permissions')->where('role_id', $roleId)->delete();
            if ($selected !== []) {
                $permissionRows = $db->table('business_permissions')->whereIn('permission_code', $selected)->get()->getResultArray();
                foreach ($permissionRows as $permission) $db->table('business_role_permissions')->insert(['role_id' => $roleId, 'permission_id' => $permission['id'], 'created_at' => gmdate('Y-m-d H:i:s')]);
            }
            if (! $db->transStatus()) throw new \RuntimeException('The role permissions could not be saved.');
            $db->transCommit(); $this->session->setFlashdata('notif_success', 'Business Permits access updated for ' . $role['role_name'] . '.');
        } catch (Throwable $e) { $db->transRollback(); $this->fail($e); }
        return redirect()->to(base_url('business-permits/permissions'));
    }
}
