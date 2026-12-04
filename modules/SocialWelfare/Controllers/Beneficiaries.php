<?php

namespace Modules\SocialWelfare\Controllers;

use CodeIgniter\HTTP\RedirectResponse;
use CodeIgniter\HTTP\ResponseInterface;
use Modules\SocialWelfare\Models\AssistanceRequestModel;
use Modules\SocialWelfare\Models\AuditLogModel;
use Modules\SocialWelfare\Models\BeneficiaryModel;
use Modules\SocialWelfare\Models\DocumentModel;
use Modules\SocialWelfare\Models\HouseholdMemberModel;

class Beneficiaries extends BaseSwController
{
    public function index(): string
    {
        $beneficiaries = (new BeneficiaryModel())->getWithBarangay();
        $barangays = db_connect()->table('cims_barangays')
            ->where('active', 1)
            ->orderBy('name', 'ASC')
            ->get()
            ->getResultArray();

        return $this->swView('beneficiaries/index', [
            'title' => 'Social Welfare Beneficiaries',
            'beneficiaries' => $beneficiaries,
            'barangays' => $barangays,
        ]);
    }

    public function show(int $id): ResponseInterface
    {
        $model = new BeneficiaryModel();
        $beneficiary = $model->find($id);
        if ($beneficiary === null) {
            return $this->response->setStatusCode(404)->setJSON(['success' => false, 'message' => 'Beneficiary not found.']);
        }

        $barangay = null;
        if (! empty($beneficiary['barangay_id'])) {
            $barangay = db_connect()->table('cims_barangays')->where('id', $beneficiary['barangay_id'])->get()->getRowArray();
        }
        $beneficiary['barangay_name'] = $barangay['name'] ?? '';
        $beneficiary['vulnerability_tags'] = json_decode((string) ($beneficiary['vulnerability_tags'] ?? '[]'), true) ?: [];

        $household = (new HouseholdMemberModel())->getByBeneficiary($id);
        $documents = (new DocumentModel())->getForEntity('beneficiary', $id);
        $requests = (new AssistanceRequestModel())->where('beneficiary_id', $id)->orderBy('id', 'DESC')->findAll();
        $cooldown = (new AssistanceRequestModel())->checkCooldownEligibility($id, 90);

        return $this->response->setJSON([
            'success' => true,
            'beneficiary' => $beneficiary,
            'household_members' => $household,
            'documents' => $documents,
            'assistance_history' => $requests,
            'cooldown' => $cooldown,
        ]);
    }

    public function checkDuplicate(): ResponseInterface
    {
        $firstName = (string) $this->request->getPost('first_name');
        $lastName = (string) $this->request->getPost('last_name');
        $birthdate = (string) $this->request->getPost('birthdate');
        $uniqueIdNo = (string) $this->request->getPost('unique_id_no');
        $excludeId = $this->request->getPost('id') ? (int) $this->request->getPost('id') : null;

        $matches = (new BeneficiaryModel())->findPotentialDuplicates($firstName, $lastName, $birthdate, $uniqueIdNo, $excludeId);

        return $this->response->setJSON([
            'success' => true,
            'duplicates' => $matches,
        ]);
    }

    public function searchCimsCitizens(): ResponseInterface
    {
        $q = trim((string) $this->request->getGet('q'));
        if (strlen($q) < 2) {
            return $this->response->setJSON(['results' => []]);
        }

        $rows = db_connect()->table('cims_citizens')
            ->select('id, citizen_number, first_name, middle_name, last_name, suffix, birthdate, sex')
            ->groupStart()
                ->like('last_name', $q)
                ->orLike('first_name', $q)
                ->orLike('citizen_number', $q)
            ->groupEnd()
            ->limit(15)
            ->get()
            ->getResultArray();

        return $this->response->setJSON(['results' => $rows]);
    }

    public function save(): RedirectResponse
    {
        $id = (int) ($this->request->getPost('id') ?? 0);
        $firstName = trim((string) $this->request->getPost('first_name'));
        $lastName = trim((string) $this->request->getPost('last_name'));
        $birthdate = trim((string) $this->request->getPost('birthdate'));
        $uniqueIdNo = trim((string) $this->request->getPost('unique_id_no'));

        if ($firstName === '' || $lastName === '' || $birthdate === '') {
            return redirect()->back()->with('error', 'First name, last name, and birthdate are required.');
        }

        $model = new BeneficiaryModel();
        $forceSave = (bool) $this->request->getPost('confirm_duplicate');
        $duplicates = $model->findPotentialDuplicates($firstName, $lastName, $birthdate, $uniqueIdNo, $id > 0 ? $id : null);

        if ($duplicates !== [] && ! $forceSave) {
            return redirect()->back()->with('error', 'Potential duplicate beneficiary detected (' . $duplicates[0]['match_reason'] . '). Verify existing record or confirm to proceed.');
        }

        $tags = $this->request->getPost('vulnerability_tags');
        if (! is_array($tags)) {
            $tags = [];
        }

        $payload = [
            'cims_citizen_id' => $this->request->getPost('cims_citizen_id') ? (int) $this->request->getPost('cims_citizen_id') : null,
            'unique_id_no' => $uniqueIdNo !== '' ? $uniqueIdNo : null,
            'first_name' => $firstName,
            'middle_name' => trim((string) $this->request->getPost('middle_name')) ?: null,
            'last_name' => $lastName,
            'suffix' => trim((string) $this->request->getPost('suffix')) ?: null,
            'birthdate' => $birthdate,
            'sex' => (string) ($this->request->getPost('sex') ?: 'Female'),
            'civil_status' => (string) ($this->request->getPost('civil_status') ?: 'Single'),
            'contact_no' => trim((string) $this->request->getPost('contact_no')) ?: null,
            'barangay_id' => $this->request->getPost('barangay_id') ? (int) $this->request->getPost('barangay_id') : null,
            'address_line' => trim((string) $this->request->getPost('address_line')) ?: null,
            'occupation' => trim((string) $this->request->getPost('occupation')) ?: null,
            'monthly_income' => number_format((float) ($this->request->getPost('monthly_income') ?? 0), 2, '.', ''),
            'vulnerability_tags' => json_encode(array_values($tags)),
        ];

        $audit = new AuditLogModel();
        if ($id > 0) {
            $old = $model->find($id);
            $model->update($id, $payload);
            $audit->record($this->currentUserId(), 'beneficiary', $id, 'update', $old, $payload, $this->request->getIPAddress());
            return redirect()->to(base_url('social-welfare/beneficiaries'))->with('success', 'Beneficiary updated.');
        }

        $payload['created_by'] = $this->currentUserId();
        $newId = (int) $model->insert($payload, true);
        $audit->record($this->currentUserId(), 'beneficiary', $newId, 'create', null, $payload, $this->request->getIPAddress());

        return redirect()->to(base_url('social-welfare/beneficiaries'))->with('success', 'Beneficiary registered.');
    }

    public function saveHouseholdMember(int $beneficiaryId): ResponseInterface
    {
        $fullName = trim((string) $this->request->getPost('full_name'));
        $relationship = trim((string) $this->request->getPost('relationship'));
        if ($fullName === '' || $relationship === '') {
            return $this->response->setStatusCode(422)->setJSON(['success' => false, 'message' => 'Full name and relationship are required.']);
        }

        $hmModel = new HouseholdMemberModel();
        $id = (int) $hmModel->insert([
            'beneficiary_id' => $beneficiaryId,
            'full_name' => $fullName,
            'relationship' => $relationship,
            'age' => (int) ($this->request->getPost('age') ?? 0),
            'birthdate' => trim((string) $this->request->getPost('birthdate')) ?: null,
            'occupation' => trim((string) $this->request->getPost('occupation')) ?: null,
            'monthly_income' => number_format((float) ($this->request->getPost('monthly_income') ?? 0), 2, '.', ''),
            'created_at' => gmdate('Y-m-d H:i:s'),
        ], true);

        return $this->response->setJSON(['success' => true, 'member' => $hmModel->find($id)]);
    }

    public function deleteHouseholdMember(int $memberId): ResponseInterface
    {
        $hmModel = new HouseholdMemberModel();
        $hmModel->delete($memberId);
        return $this->response->setJSON(['success' => true]);
    }
}
