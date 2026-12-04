<?php

namespace Modules\SocialWelfare\Controllers;

use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Modules\SocialWelfare\Models\AssistanceRequestModel;
use Modules\SocialWelfare\Models\AuditLogModel;
use Modules\SocialWelfare\Models\BeneficiaryModel;
use Modules\SocialWelfare\Models\DocumentModel;
use Modules\SocialWelfare\Models\FundAllocationModel;
use Modules\SocialWelfare\Services\EncryptionService;
use Modules\SocialWelfare\Services\WorkflowEngine;
use Throwable;

class Assistance extends BaseSwController
{
    public function index(): string
    {
        $requests = (new AssistanceRequestModel())->getListWithBeneficiary();
        $beneficiaries = (new BeneficiaryModel())->orderBy('last_name', 'ASC')->findAll();
        $ledger = (new FundAllocationModel())->getUtilizationLedger((int) date('Y'));

        return $this->swView('assistance/index', [
            'title' => 'Financial Assistance (AICS)',
            'requests' => $requests,
            'beneficiaries' => $beneficiaries,
            'ledger' => $ledger,
        ]);
    }

    public function show(int $id): ResponseInterface
    {
        $model = new AssistanceRequestModel();
        $request = $model->getFullDetail($id);
        if ($request === null) {
            return $this->response->setStatusCode(404)->setJSON(['success' => false, 'message' => 'Assistance request not found.']);
        }

        $request['checklist_items'] = json_decode((string) ($request['checklist_items'] ?? '{}'), true) ?: [];
        $documents = (new DocumentModel())->getForEntity('assistance', $id);
        $cooldown = $model->checkCooldownEligibility((int) $request['beneficiary_id'], 90, $id);

        return $this->response->setJSON([
            'success' => true,
            'request' => $request,
            'documents' => $documents,
            'cooldown' => $cooldown,
        ]);
    }

    public function save(): RedirectResponse
    {
        $beneficiaryId = (int) ($this->request->getPost('beneficiary_id') ?? 0);
        $assistanceType = trim((string) $this->request->getPost('assistance_type'));
        $amountRequested = (float) ($this->request->getPost('amount_requested') ?? 0);

        if ($beneficiaryId <= 0 || $assistanceType === '' || $amountRequested <= 0) {
            return redirect()->back()->with('error', 'Beneficiary, assistance type, and valid requested amount are required.');
        }

        $model = new AssistanceRequestModel();
        $submitIntake = $this->request->getPost('submit_intake') === '1';
        $consented = $this->request->getPost('data_privacy_consented') === '1';
        $cooldownOverridden = $this->request->getPost('cooldown_overridden') === '1';
        $overrideReason = trim((string) $this->request->getPost('cooldown_override_reason'));

        $cooldown = $model->checkCooldownEligibility($beneficiaryId, 90);
        if ($submitIntake && ! $cooldown['eligible'] && ! $cooldownOverridden) {
            return redirect()->back()->with('error', $cooldown['reason']);
        }

        if ($cooldownOverridden && ! $this->hasSwPermission('sw.assistance.override_cooldown')) {
            return redirect()->back()->with('error', 'Supervisor override permission is required to bypass the 90-day cooldown.');
        }

        $checklistKeys = ['valid_id', 'indigency', 'medical_abstract', 'hospital_bill', 'death_cert', 'school_reg'];
        $postedChecklist = $this->request->getPost('checklist_items');
        $checklist = [];
        foreach ($checklistKeys as $key) {
            $checklist[$key] = is_array($postedChecklist) && ! empty($postedChecklist[$key]);
        }

        $clientIsBeneficiary = $this->request->getPost('client_is_beneficiary') === '1' ? 1 : 0;
        $controlNo = $model->generateControlNumber('AICS');

        $data = [
            'control_no' => $controlNo,
            'beneficiary_id' => $beneficiaryId,
            'assistance_type' => $assistanceType,
            'client_is_beneficiary' => $clientIsBeneficiary,
            'client_name' => $clientIsBeneficiary ? null : (trim((string) $this->request->getPost('client_name')) ?: null),
            'client_relationship' => $clientIsBeneficiary ? 'Self' : (trim((string) $this->request->getPost('client_relationship')) ?: 'Representative'),
            'mode_of_admission' => (string) ($this->request->getPost('mode_of_admission') ?: 'Walk-in'),
            'checklist_items' => json_encode($checklist),
            'amount_requested' => number_format($amountRequested, 2, '.', ''),
            'amount_approved' => '0.00',
            'fund_source' => trim((string) $this->request->getPost('fund_source')) ?: null,
            'cash_advance_dv_no' => trim((string) $this->request->getPost('cash_advance_dv_no')) ?: null,
            'status' => 'Draft',
            'purpose_remarks' => trim((string) $this->request->getPost('purpose_remarks')) ?: null,
            'scsr_narrative' => trim((string) $this->request->getPost('scsr_narrative')) ?: null,
            'data_privacy_consented' => $consented ? 1 : 0,
            'verification_hash' => EncryptionService::generateVerificationHash($controlNo),
            'intake_by' => $this->currentUserId(),
        ];

        $newId = (int) $model->insert($data, true);
        (new AuditLogModel())->record($this->currentUserId(), 'assistance_request', $newId, 'create', null, $data, $this->request->getIPAddress());

        if ($submitIntake) {
            try {
                (new WorkflowEngine())->transition(
                    $newId,
                    'Intake',
                    $this->currentUserId(),
                    $this->getActorPermissions(),
                    [
                        'data_privacy_consented' => $consented,
                        'cooldown_overridden' => $cooldownOverridden,
                        'cooldown_override_reason' => $overrideReason,
                    ],
                    $this->request->getIPAddress()
                );
            } catch (Throwable $e) {
                return redirect()->to(base_url('social-welfare/assistance'))
                    ->with('warning', "Saved as Draft ({$controlNo}), but Intake submission failed: " . $e->getMessage());
            }
        }

        return redirect()->to(base_url('social-welfare/assistance'))
            ->with('success', "Assistance request {$controlNo} saved.");
    }

    public function transition(int $id): RedirectResponse
    {
        $targetStatus = (string) $this->request->getPost('target_status');
        $payload = [
            'amount_approved' => $this->request->getPost('amount_approved'),
            'assessment_notes' => $this->request->getPost('assessment_notes'),
            'scsr_narrative' => $this->request->getPost('scsr_narrative'),
            'fund_source' => $this->request->getPost('fund_source'),
            'voucher_no' => $this->request->getPost('voucher_no'),
            'cash_advance_dv_no' => $this->request->getPost('cash_advance_dv_no'),
            'or_refund_no' => $this->request->getPost('or_refund_no'),
            'rejected_reason' => $this->request->getPost('rejected_reason'),
            'data_privacy_consented' => $this->request->getPost('data_privacy_consented') === '1',
            'cooldown_overridden' => $this->request->getPost('cooldown_overridden') === '1',
            'cooldown_override_reason' => $this->request->getPost('cooldown_override_reason'),
        ];

        try {
            $updated = (new WorkflowEngine())->transition(
                $id,
                $targetStatus,
                $this->currentUserId(),
                $this->getActorPermissions(),
                $payload,
                $this->request->getIPAddress()
            );
            return redirect()->to(base_url('social-welfare/assistance'))
                ->with('success', "Request {$updated['control_no']} transitioned to {$updated['status']}.");
        } catch (Throwable $e) {
            return redirect()->to(base_url('social-welfare/assistance'))
                ->with('error', $e->getMessage());
        }
    }

    public function saveFundAllocation(): RedirectResponse
    {
        $fiscalYear = (int) ($this->request->getPost('fiscal_year') ?: date('Y'));
        $fundSource = trim((string) $this->request->getPost('fund_source'));
        $amount = (float) ($this->request->getPost('allocated_amount') ?? 0);

        if ($fundSource === '' || $amount < 0) {
            return redirect()->back()->with('error', 'Valid fund source and allocated amount are required.');
        }

        $model = new FundAllocationModel();
        $existing = $model->where(['fiscal_year' => $fiscalYear, 'fund_source' => $fundSource])->first();
        $data = [
            'fiscal_year' => $fiscalYear,
            'fund_source' => $fundSource,
            'allocated_amount' => number_format($amount, 2, '.', ''),
            'remarks' => trim((string) $this->request->getPost('remarks')) ?: null,
            'created_by' => $this->currentUserId(),
        ];

        if ($existing !== null) {
            $model->update((int) $existing['id'], $data);
        } else {
            $model->insert($data);
        }

        return redirect()->to(base_url('social-welfare/assistance'))
            ->with('success', "Fund allocation for {$fundSource} ({$fiscalYear}) saved.");
    }
}
