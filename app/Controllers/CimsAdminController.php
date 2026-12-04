<?php

namespace App\Controllers;

use App\Models\CimsRegistryModel;
use App\Services\Cims\CimsRegistryService;
use App\Services\Cims\CimsDocumentService;
use App\Services\Cims\CimsIdentityWorkflowService;
use App\Services\Cims\CimsQrService;
use DomainException;
use Throwable;

class CimsAdminController extends BaseController
{
    private CimsRegistryModel $registry;
    private CimsRegistryService $service;

    public function __construct()
    {
        $this->registry = new CimsRegistryModel();
        $this->service = new CimsRegistryService();
    }

    public function dashboard()
    {
        return view('cims/dashboard', array_merge($this->data, [
            'title' => 'CIMS Dashboard', 'stats' => $this->registry->dashboardStats(),
            'canViewImports' => $this->hasPermission('cims.citizens.view'),
            'canViewCbms' => $this->hasPermission('cims.cbms.view'),
            'canViewDuplicates' => $this->hasPermission('cims.identity.duplicates.view'),
            'canViewCertificates' => $this->hasPermission('cims.certificates.view'),
            'canViewAppointments' => $this->hasPermission('cims.appointments.view'),
            'canManageNotifications' => $this->hasPermission('cims.notifications.manage'),
            'canReviewPortal' => $this->hasPermission('cims.portal.links.review') || $this->hasPermission('cims.portal.requests.review'),
            'canViewMapping' => $this->hasPermission('cims.gis.view'),
            'canViewReports' => $this->hasPermission('cims.reports.view'),
        ]));
    }

    public function citizens()
    {
        return view('cims/citizens', array_merge($this->data, [
            'title' => 'Citizen Registry', 'canCreate' => $this->hasPermission('cims.citizens.create'),
            'canUpdate' => $this->hasPermission('cims.citizens.update'), 'canArchive' => $this->hasPermission('cims.citizens.archive'),
            'canExport' => $this->hasPermission('cims.exports.manage'), 'canImport' => $this->hasPermission('cims.imports.manage'),
            'barangays' => $this->registry->barangays(),
        ]));
    }

    public function citizenForm(?int $id = null)
    {
        $citizen = $id === null ? null : $this->registry->citizen($id);
        if ($id !== null && ($citizen === null || $citizen['record_status'] !== 'active')) {
            return $this->notFound();
        }
        return view('cims/citizen_form', array_merge($this->data, [
            'title' => $id === null ? 'Register Citizen' : 'Edit Citizen', 'citizen' => $citizen,
            'barangays' => $this->registry->barangays(), 'action' => $id === null ? base_url('cims/citizens') : base_url('cims/citizens/' . $id),
        ]));
    }

    public function createCitizen()
    {
        try {
            $photo = $this->service->photoIdFromUpload($this->request->getFile('photo_id'));
            $id = $this->service->registerCitizen($this->request->getPost(), (int) $this->session->get('userID'), 'admin', $photo);
            $this->session->setFlashdata('notif_success', 'Citizen record registered.');
            return redirect()->to(base_url('cims/citizens/' . $id));
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
            return redirect()->back()->withInput();
        }
    }

    public function updateCitizen(int $id)
    {
        try {
            $photo = $this->service->photoIdFromUpload($this->request->getFile('photo_id'));
            $this->service->updateCitizen($id, $this->request->getPost(), (int) $this->session->get('userID'), $photo);
            $this->session->setFlashdata('notif_success', 'Citizen record updated.');
            return redirect()->to(base_url('cims/citizens/' . $id));
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
            return redirect()->back()->withInput();
        }
    }

    public function archiveCitizen(int $id)
    {
        try {
            $this->service->archiveCitizen($id, (int) $this->session->get('userID'));
            $this->session->setFlashdata('notif_success', 'Citizen record archived.');
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }
        return redirect()->to(base_url('cims/citizens'));
    }

    public function citizen(int $id)
    {
        $citizen = $this->registry->citizen($id);
        if ($citizen === null) {
            return $this->notFound();
        }
        $canViewClassifications = $this->hasPermission('cims.classifications.view');
        $canClassify = $this->hasPermission('cims.classifications.manage');
        if (! $canViewClassifications && ! $canClassify) {
            unset($citizen['classifications']);
        }
        return view('cims/citizen_profile', array_merge($this->data, [
            'title' => 'Citizen Profile', 'citizen' => $citizen,
            'barangays' => $this->registry->barangays(),
            'canUpdate' => $this->hasPermission('cims.citizens.update'),
            'canArchive' => $this->hasPermission('cims.citizens.archive'),
            'canClassify' => $canClassify,
            'canViewClassifications' => $canViewClassifications,
            'classifications' => ($canViewClassifications || $canClassify) ? $this->registry->classifications() : [],
            'canUploadDocument' => $this->hasPermission('cims.documents.upload'),
            'canViewDocuments' => $this->hasPermission('cims.documents.view'),
            'canAddIdentification' => $this->hasPermission('cims.identification.manage'),
            'canViewIdentification' => $this->hasPermission('cims.identification.view') || $this->hasPermission('cims.identification.manage'),
            'identifications' => $this->hasPermission('cims.identification.view') ? (new CimsIdentityWorkflowService())->identifiersForCitizen($id) : [],
            'documents' => $this->hasPermission('cims.documents.view') ? (new CimsDocumentService())->documentsForCitizen($id) : [],
            'canViewRelationships' => $this->hasPermission('cims.relationships.view'),
            'canManageQr' => $this->hasPermission('cims.qr.manage'),
            'qrCredential' => $this->hasPermission('cims.qr.manage') ? (new CimsQrService())->credentialForCitizen($id) : null,
        ]));
    }

    public function revealCitizenContact(int $id, int $contactId)
    {
        try {
            $contact = $this->service->revealContact($id, $contactId, (int) $this->session->get('userID'));
            return $this->response->setJSON(['success' => true, 'data' => $contact]);
        } catch (Throwable $exception) {
            return $this->response->setStatusCode(400)->setJSON(['success' => false, 'message' => $exception->getMessage()]);
        }
    }

    public function updateCitizenContact(int $id)
    {
        try {
            $this->service->upsertCitizenContact($id, (string) $this->request->getPost('contact_type'), (string) $this->request->getPost('contact_value'), (int) $this->session->get('userID'));
            $this->session->setFlashdata('notif_success', 'Contact information updated.');
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }
        return redirect()->to(base_url('cims/citizens/' . $id));
    }

    public function updateCitizenAddress(int $id)
    {
        try {
            $this->service->updateCitizenAddress($id, $this->request->getPost(), (int) $this->session->get('userID'));
            $this->session->setFlashdata('notif_success', 'Current address updated.');
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }
        return redirect()->to(base_url('cims/citizens/' . $id));
    }

    public function updateCitizenPhoto(int $id)
    {
        try {
            $photoId = $this->service->photoIdFromUpload($this->request->getFile('photo_id'));
            if ($photoId === null) {
                throw new \InvalidArgumentException('Select or capture a portrait photo.');
            }
            $this->service->updateCitizenPhoto($id, $photoId, (int) $this->session->get('userID'));
            $this->session->setFlashdata('notif_success', 'Citizen photo ID updated.');
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }
        return redirect()->to(base_url('cims/citizens/' . $id));
    }

    public function households()
    {
        $canManage = $this->hasPermission('cims.households.manage');
        $canTransfer = $this->hasPermission('cims.households.transfer');
        return view('cims/households', array_merge($this->data, [
            'title' => 'Households',
            'canManage' => $canManage,
            'canTransfer' => $canTransfer,
            'citizens' => ($canManage || $canTransfer) ? $this->registry->activeCitizens() : [],
            'barangays' => $canManage ? $this->registry->barangays() : [],
        ]));
    }

    public function householdForm()
    {
        return view('cims/household_form', array_merge($this->data, [
            'title' => 'Register Household', 'citizens' => $this->registry->activeCitizens(), 'barangays' => $this->registry->barangays(),
        ]));
    }

    public function createHousehold()
    {
        try {
            $id = $this->service->createHousehold($this->request->getPost(), (int) $this->session->get('userID'));
            $this->session->setFlashdata('notif_success', 'Household record registered.');
            if ($this->request->getPost('return_to') === 'households') {
                return redirect()->to(base_url('cims/households?view=' . $id));
            }
            return redirect()->to(base_url('cims/households/' . $id));
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
            return redirect()->back()->withInput();
        }
    }

    public function household(int $id)
    {
        $household = $this->registry->household($id);
        if ($household === null) {
            return $this->notFound();
        }
        return view('cims/household_profile', array_merge($this->data, [
            'title' => 'Household Profile', 'household' => $household, 'citizens' => $this->registry->activeCitizens(),
            'barangays' => $this->registry->barangays(),
            'canManage' => $this->hasPermission('cims.households.manage'), 'canTransfer' => $this->hasPermission('cims.households.transfer'),
        ]));
    }

    public function addHouseholdMember(int $id)
    {
        return $this->householdAction(fn () => $this->service->addHouseholdMember($id, (int) $this->request->getPost('citizen_id'), (string) $this->request->getPost('relationship_type'), (int) $this->session->get('userID')), $id);
    }

    public function removeHouseholdMember(int $id, int $citizenId)
    {
        return $this->householdAction(fn () => $this->service->removeHouseholdMember($id, $citizenId, (int) $this->session->get('userID')), $id);
    }

    public function transferHouseholdMember(int $id)
    {
        return $this->householdAction(fn () => $this->service->transferMember((int) $this->request->getPost('citizen_id'), $id, (string) $this->request->getPost('relationship_type'), (int) $this->session->get('userID')), $id);
    }

    public function changeHouseholdHead(int $id)
    {
        return $this->householdAction(fn () => $this->service->changeHouseholdHead($id, (int) $this->request->getPost('citizen_id'), (int) $this->session->get('userID')), $id);
    }

    public function updateHousehold(int $id)
    {
        return $this->householdAction(fn () => $this->service->updateHousehold($id, $this->request->getPost(), (int) $this->session->get('userID')), $id);
    }

    public function archiveHousehold(int $id)
    {
        try {
            $this->service->archiveHousehold($id, (int) $this->session->get('userID'));
            $this->session->setFlashdata('notif_success', 'Household record archived.');
            return redirect()->to(base_url('cims/households'));
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
            return redirect()->to(base_url('cims/households/' . $id));
        }
    }

    public function classifications()
    {
        return view('cims/classifications', array_merge($this->data, [
            'title' => 'Classifications', 'groups' => $this->db()->table('cims_classification_groups')->where('active', 1)->orderBy('name')->get()->getResultArray(),
            'classifications' => $this->registry->classifications(),
        ]));
    }

    public function createClassification()
    {
        try {
            $this->service->createClassification((int) $this->request->getPost('group_id'), (string) $this->request->getPost('code'), (string) $this->request->getPost('name'), (int) $this->session->get('userID'));
            $this->session->setFlashdata('notif_success', 'Classification added.');
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }
        return redirect()->to(base_url('cims/classifications'));
    }

    public function assignClassification(int $id)
    {
        try {
            $this->service->assignClassification($id, (int) $this->request->getPost('classification_id'), (int) $this->session->get('userID'));
            $this->session->setFlashdata('notif_success', 'Classification assigned for verification.');
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }
        return redirect()->to(base_url('cims/citizens/' . $id));
    }

    public function permissions()
    {
        $roles = $this->registry->rolesWithPermissions();
        $definitions = $this->registry->permissionDefinitions();
        $rolePermissions = [];
        foreach ($roles as $role) {
            $rolePermissions[(int) $role['id']] = $this->registry->rolePermissionIds((int) $role['id']);
        }
        return view('cims/permissions', array_merge($this->data, [
            'title' => 'CIMS Role Permissions', 'roles' => $roles, 'permissions' => $definitions, 'rolePermissions' => $rolePermissions,
        ]));
    }

    public function saveRolePermissions()
    {
        $roleId = (int) $this->request->getPost('role_id');
        if ($roleId < 2 || $this->db()->table('user_role')->where('id', $roleId)->countAllResults() !== 1) {
            $this->session->setFlashdata('notif_error', 'Select a valid non-administrator role.');
            return redirect()->to(base_url('cims/permissions'));
        }
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) $this->request->getPost('permission_ids')), static fn ($id) => $id > 0)));
        $validIds = array_map('intval', array_column($this->db()->table('cims_permissions')->select('id')->get()->getResultArray(), 'id'));
        if (array_diff($ids, $validIds) !== []) {
            $this->session->setFlashdata('notif_error', 'One or more selected permissions are invalid.');
            return redirect()->to(base_url('cims/permissions'));
        }
        $this->db()->transBegin();
        $this->db()->table('cims_role_permissions')->where('role_id', $roleId)->delete();
        foreach ($ids as $permissionId) {
            $this->db()->table('cims_role_permissions')->insert([
                'role_id' => $roleId, 'permission_id' => $permissionId, 'created_at' => gmdate('Y-m-d H:i:s'),
            ]);
        }
        $this->db()->table('cims_audit_logs')->insert([
            'actor_id' => (int) $this->session->get('userID'), 'action' => 'permissions.role_updated',
            'subject_type' => 'role', 'subject_id' => $roleId, 'metadata_json' => json_encode(['permission_ids' => $ids]), 'created_at' => gmdate('Y-m-d H:i:s'),
        ]);
        if (! $this->db()->transStatus()) {
            $this->db()->transRollback();
            $this->session->setFlashdata('notif_error', 'Role permissions could not be updated.');
        } else {
            $this->db()->transCommit();
            $this->session->setFlashdata('notif_success', 'CIMS permissions updated.');
        }
        return redirect()->to(base_url('cims/permissions'));
    }

    public function audit()
    {
        $logs = $this->db()->table('cims_audit_logs')->select('cims_audit_logs.*, users.fullname AS actor_name')
            ->join('users', 'users.id = cims_audit_logs.actor_id', 'left')->orderBy('cims_audit_logs.created_at', 'DESC')->limit(250)->get()->getResultArray();
        return view('cims/audit', array_merge($this->data, ['title' => 'CIMS Audit Log', 'logs' => $logs]));
    }

    private function householdAction(callable $action, int $householdId)
    {
        try {
            $action();
            $this->session->setFlashdata('notif_success', 'Household record updated.');
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }
        if ($this->request->getPost('return_to') === 'households') {
            return redirect()->to(base_url('cims/households?view=' . $householdId));
        }
        return redirect()->to(base_url('cims/households/' . $householdId));
    }

    private function hasPermission(string $code): bool
    {
        return $this->db()->table('cims_role_permissions rp')->join('cims_permissions p', 'p.id = rp.permission_id')
            ->where('rp.role_id', (int) $this->session->get('role'))->where('p.permission_code', $code)->countAllResults() > 0;
    }

    private function db()
    {
        return db_connect();
    }

    private function notFound()
    {
        return $this->response->setStatusCode(404)->setBody(view('errors/html/error_404', ['message' => 'CIMS record not found.']));
    }
}
