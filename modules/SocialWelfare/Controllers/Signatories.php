<?php

namespace Modules\SocialWelfare\Controllers;

use CodeIgniter\HTTP\RedirectResponse;
use Modules\SocialWelfare\Models\SignatoryModel;

class Signatories extends BaseSwController
{
    public function index(): string
    {
        $signatories = (new SignatoryModel())->orderBy('role_key', 'ASC')->findAll();
        return $this->swView('signatories/index', [
            'title' => 'LGU Signatories Configuration',
            'signatories' => $signatories,
        ]);
    }

    public function save(): RedirectResponse
    {
        $id = (int) ($this->request->getPost('id') ?? 0);
        $roleKey = trim((string) $this->request->getPost('role_key'));
        $fullName = trim((string) $this->request->getPost('full_name'));
        $positionTitle = trim((string) $this->request->getPost('position_title'));

        if ($roleKey === '' || $fullName === '' || $positionTitle === '') {
            return redirect()->back()->with('error', 'Role, full name, and position title are required.');
        }

        $model = new SignatoryModel();
        $isActive = $this->request->getPost('is_active') === '1' ? 1 : 0;
        if ($isActive === 1) {
            $model->where('role_key', $roleKey)->set(['is_active' => 0])->update();
        }

        $payload = [
            'role_key' => $roleKey,
            'full_name' => $fullName,
            'position_title' => $positionTitle,
            'prc_license_no' => trim((string) $this->request->getPost('prc_license_no')) ?: null,
            'is_active' => $isActive,
        ];

        if ($id > 0) {
            $model->update($id, $payload);
            return redirect()->to(base_url('social-welfare/signatories'))->with('success', 'Signatory updated.');
        }

        $model->insert($payload);
        return redirect()->to(base_url('social-welfare/signatories'))->with('success', 'Signatory added.');
    }
}
