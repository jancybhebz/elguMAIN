<?php

namespace Modules\SocialWelfare\Controllers;

use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Modules\SocialWelfare\Models\AuditLogModel;
use Modules\SocialWelfare\Models\BeneficiaryModel;
use Modules\SocialWelfare\Models\CaseLogModel;
use Modules\SocialWelfare\Models\CaseModel;
use Modules\SocialWelfare\Models\CaseReferralModel;
use Modules\SocialWelfare\Models\DocumentModel;
use Modules\SocialWelfare\Services\DocumentVaultService;
use Modules\SocialWelfare\Services\EncryptionService;
use Throwable;

class Cases extends BaseSwController
{
    public function index(): string
    {
        $canViewAll = $this->hasSwPermission('sw.cases.view_all');
        $cases = (new CaseModel())->getVisibleCases($this->currentUserId(), $canViewAll);
        $beneficiaries = (new BeneficiaryModel())->orderBy('last_name', 'ASC')->findAll();
        $users = db_connect()->table('users')
            ->select('id, fullname, username')
            ->orderBy('fullname', 'ASC')
            ->get()
            ->getResultArray();

        return $this->swView('cases/index', [
            'title' => 'Social Welfare Case Management',
            'cases' => $cases,
            'beneficiaries' => $beneficiaries,
            'socialWorkers' => $users,
            'canViewAll' => $canViewAll,
        ]);
    }

    public function show(int $id): ResponseInterface
    {
        $caseModel = new CaseModel();
        $case = $caseModel->find($id);
        if ($case === null) {
            return $this->response->setStatusCode(404)->setJSON(['success' => false, 'message' => 'Case not found.']);
        }

        $canViewAll = $this->hasSwPermission('sw.cases.view_all');
        if (! $canViewAll && (int) $case['social_worker_id'] !== $this->currentUserId()) {
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'message' => 'Access denied: case is assigned to another social worker.']);
        }

        $beneficiary = (new BeneficiaryModel())->find((int) $case['beneficiary_id']);
        $rawLogs = (new CaseLogModel())->where('case_id', $id)->orderBy('logged_at', 'DESC')->findAll();

        $enc = new EncryptionService();
        $users = [];
        foreach (db_connect()->table('users')->select('id, fullname')->get()->getResultArray() as $u) {
            $users[(int) $u['id']] = $u['fullname'];
        }

        $logs = [];
        foreach ($rawLogs as $log) {
            $log['notes_decrypted'] = $enc->decryptNote((string) $log['notes']);
            unset($log['notes']);
            $log['author_name'] = $users[(int) ($log['author_id'] ?? 0)] ?? 'Staff';
            $log['attachments'] = json_decode((string) ($log['attachments'] ?? '[]'), true) ?: [];
            $logs[] = $log;
        }

        $referrals = (new CaseReferralModel())->where('case_id', $id)->orderBy('id', 'DESC')->findAll();
        $documents = (new DocumentModel())->getForEntity('case', $id);

        return $this->response->setJSON([
            'success' => true,
            'case' => $case,
            'beneficiary' => $beneficiary,
            'social_worker_name' => $users[(int) $case['social_worker_id']] ?? '',
            'logs' => $logs,
            'referrals' => $referrals,
            'documents' => $documents,
        ]);
    }

    public function save(): RedirectResponse
    {
        $id = (int) ($this->request->getPost('id') ?? 0);
        $beneficiaryId = (int) ($this->request->getPost('beneficiary_id') ?? 0);
        $socialWorkerId = (int) ($this->request->getPost('social_worker_id') ?: $this->currentUserId());

        if ($beneficiaryId <= 0) {
            return redirect()->back()->with('error', 'Beneficiary is required.');
        }

        $model = new CaseModel();
        $status = (string) ($this->request->getPost('status') ?: 'Open');
        $payload = [
            'beneficiary_id' => $beneficiaryId,
            'social_worker_id' => $socialWorkerId,
            'category' => (string) ($this->request->getPost('category') ?: 'Crisis'),
            'risk_level' => (string) ($this->request->getPost('risk_level') ?: 'Medium'),
            'status' => $status,
            'intake_summary' => trim((string) $this->request->getPost('intake_summary')) ?: null,
            'closed_at' => $status === 'Closed' ? gmdate('Y-m-d H:i:s') : null,
        ];

        $audit = new AuditLogModel();
        if ($id > 0) {
            $old = $model->find($id);
            $model->update($id, $payload);
            $audit->record($this->currentUserId(), 'case', $id, 'update', $old, $payload, $this->request->getIPAddress());
            return redirect()->to(base_url('social-welfare/cases'))->with('success', 'Case updated.');
        }

        $payload['case_no'] = $model->generateCaseNumber();
        $payload['opened_at'] = gmdate('Y-m-d H:i:s');
        $payload['created_by'] = $this->currentUserId();
        $newId = (int) $model->insert($payload, true);
        $audit->record($this->currentUserId(), 'case', $newId, 'create', null, $payload, $this->request->getIPAddress());

        return redirect()->to(base_url('social-welfare/cases'))->with('success', "Case {$payload['case_no']} opened.");
    }

    public function addLog(int $caseId): ResponseInterface
    {
        $case = (new CaseModel())->find($caseId);
        if ($case === null) {
            return $this->response->setStatusCode(404)->setJSON(['success' => false, 'message' => 'Case not found.']);
        }
        if ((int) $case['social_worker_id'] !== $this->currentUserId() && ! $this->hasSwPermission('sw.cases.view_all')) {
            return $this->response->setStatusCode(403)->setJSON(['success' => false, 'message' => 'Not authorized to log on this case.']);
        }

        $notes = trim((string) $this->request->getPost('notes'));
        $activityType = trim((string) ($this->request->getPost('activity_type') ?: 'Counseling'));
        if ($notes === '') {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'message' => 'Confidential notes are required.']);
        }

        $attachments = [];
        $file = $this->request->getFile('attachment');
        if ($file !== null && $file->isValid() && ! $file->hasMoved()) {
            try {
                $doc = (new DocumentVaultService())->store($file, 'case', $caseId, 'case_log_attachment', $this->currentUserId());
                $attachments[] = ['document_id' => $doc['id'], 'name' => $doc['original_name']];
            } catch (Throwable $e) {
                return $this->response->setStatusCode(422)->setJSON(['success' => false, 'message' => $e->getMessage()]);
            }
        }

        $encrypted = (new EncryptionService())->encryptNote($notes);
        $logModel = new CaseLogModel();
        $logModel->insert([
            'case_id' => $caseId,
            'author_id' => $this->currentUserId(),
            'activity_type' => $activityType,
            'notes' => $encrypted,
            'attachments' => json_encode($attachments),
            'logged_at' => gmdate('Y-m-d H:i:s'),
            'created_at' => gmdate('Y-m-d H:i:s'),
        ]);

        return $this->response->setJSON(['success' => true, 'message' => 'Encrypted case log recorded.']);
    }

    public function saveReferral(int $caseId): ResponseInterface
    {
        $agencyName = trim((string) $this->request->getPost('agency_name'));
        $reason = trim((string) $this->request->getPost('reason'));
        if ($agencyName === '' || $reason === '') {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'message' => 'Partner agency name and referral reason are required.']);
        }

        $model = new CaseReferralModel();
        $id = (int) $model->insert([
            'case_id' => $caseId,
            'referral_no' => $model->generateReferralNumber(),
            'agency_name' => $agencyName,
            'agency_address' => trim((string) $this->request->getPost('agency_address')) ?: null,
            'reason' => $reason,
            'follow_up_deadline' => trim((string) $this->request->getPost('follow_up_deadline')) ?: null,
            'status' => 'Pending',
            'created_by' => $this->currentUserId(),
        ], true);

        return $this->response->setJSON(['success' => true, 'referral' => $model->find($id)]);
    }
}
