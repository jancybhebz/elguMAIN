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

    public function index(): string
    {
        $allFeatures = [
            [
                'key'         => 'dashboard',
                'stage'       => '01 · Overview',
                'title'       => 'CIMS Dashboard',
                'description' => 'Monitor citizen totals, verification status, household counts, and barangay distribution.',
                'url'         => 'cims/dashboard',
                'tone'        => 'primary',
                'permission'  => 'cims.dashboard.view',
            ],
            [
                'key'         => 'citizens',
                'stage'       => '02 · Registry',
                'title'       => 'Citizen Registry',
                'description' => 'Search, register, update, and print identification cards for municipal citizen records.',
                'url'         => 'cims/citizens',
                'tone'        => 'primary',
                'permission'  => 'cims.citizens.view',
            ],
            [
                'key'         => 'households',
                'stage'       => '03 · Families',
                'title'       => 'Household Registry',
                'description' => 'Manage household profiles, family memberships, head-of-family changes, and transfers.',
                'url'         => 'cims/households',
                'tone'        => 'info',
                'permission'  => 'cims.households.view',
            ],
            [
                'key'         => 'classifications',
                'stage'       => '04 · Sectors',
                'title'       => 'Classifications',
                'description' => 'Organize and assign sectoral classifications such as senior citizen, PWD, and indigent groups.',
                'url'         => 'cims/classifications',
                'tone'        => 'secondary',
                'permission'  => 'cims.classifications.view',
            ],
            [
                'key'         => 'verification',
                'stage'       => '05 · Identity',
                'title'       => 'Identity Verification',
                'description' => 'Review submitted citizen identity verification requests and approve or reject applications.',
                'url'         => 'cims/verification',
                'tone'        => 'success',
                'permission'  => 'cims.verification.view',
            ],
            [
                'key'         => 'documents',
                'stage'       => '06 · Records',
                'title'       => 'Citizen Documents',
                'description' => 'Inspect uploaded supporting documents, scan statuses, and document approval workflows.',
                'url'         => 'cims/documents',
                'tone'        => 'info',
                'permission'  => 'cims.documents.view',
            ],
            [
                'key'         => 'duplicates',
                'stage'       => '07 · Integrity',
                'title'       => 'Duplicate Review',
                'description' => 'Scan citizen records for potential duplicate profiles and resolve flagged matches.',
                'url'         => 'cims/duplicates',
                'tone'        => 'warning',
                'permission'  => 'cims.identity.duplicates.view',
            ],
            [
                'key'         => 'merges',
                'stage'       => '08 · Consolidation',
                'title'       => 'Merge Requests',
                'description' => 'Approve and execute citizen record merge requests to keep registry identities unified.',
                'url'         => 'cims/merges',
                'tone'        => 'warning',
                'permission'  => 'cims.identity.merge.approve',
            ],
            [
                'key'         => 'cbms',
                'stage'       => '09 · Survey',
                'title'       => 'CBMS Rounds',
                'description' => 'Manage Community-Based Monitoring System survey rounds and review field observations.',
                'url'         => 'cims/cbms',
                'tone'        => 'primary',
                'permission'  => 'cims.cbms.view',
            ],
            [
                'key'         => 'imports',
                'stage'       => '10 · Ingestion',
                'title'       => 'Data Imports',
                'description' => 'Stage CSV and CBMS imports, sync connected modules, and post validated citizen batches.',
                'url'         => 'cims/imports',
                'tone'        => 'secondary',
                'permission'  => 'cims.citizens.view',
            ],
            [
                'key'         => 'reports',
                'stage'       => '11 · Analytics',
                'title'       => 'Reports & Exports',
                'description' => 'Generate demographic summaries, registry analytics, and exportable municipal reports.',
                'url'         => 'cims/reports',
                'tone'        => 'success',
                'permission'  => 'cims.reports.view',
            ],
            [
                'key'         => 'preferences',
                'stage'       => '12 · Configuration',
                'title'       => 'CIMS Preferences',
                'description' => 'Configure classification groups, certificate types, appointment services, and role access.',
                'url'         => 'cims/preferences',
                'tone'        => 'dark',
                'permission'  => null,
            ],
        ];

        $features = [];
        foreach ($allFeatures as $feature) {
            $permission = $feature['permission'];
            if ($permission === null || $this->hasPermission($permission)) {
                $features[] = $feature;
            }
        }

        return view('cims/index', array_merge($this->data, [
            'title'    => 'Citizens Information Management System',
            'features' => $features,
        ]));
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
            'canViewPreferences' => $this->hasPermission('cims.classifications.view')
                || $this->hasPermission('cims.permissions.manage')
                || $this->hasPermission('cims.audit.view')
                || $this->hasPermission('cims.certificates.manage')
                || $this->hasPermission('cims.appointments.configure'),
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
        return redirect()->to(base_url('cims/preferences?tab=classifications'));
    }

    public function createClassification()
    {
        try {
            $this->service->createClassification((int) $this->request->getPost('group_id'), (string) $this->request->getPost('code'), (string) $this->request->getPost('name'), (int) $this->session->get('userID'));
            $this->session->setFlashdata('notif_success', 'Classification added.');
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }
        return redirect()->to(base_url('cims/preferences?tab=classifications'));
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
        return redirect()->to(base_url('cims/preferences?tab=permissions'));
    }

    public function saveRolePermissions()
    {
        $roleId = (int) $this->request->getPost('role_id');
        if ($roleId < 2 || $this->db()->table('user_role')->where('id', $roleId)->countAllResults() !== 1) {
            $this->session->setFlashdata('notif_error', 'Select a valid non-administrator role.');
            return redirect()->to(base_url('cims/preferences?tab=permissions'));
        }
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) $this->request->getPost('permission_ids')), static fn ($id) => $id > 0)));
        $validIds = array_map('intval', array_column($this->db()->table('cims_permissions')->select('id')->get()->getResultArray(), 'id'));
        if (array_diff($ids, $validIds) !== []) {
            $this->session->setFlashdata('notif_error', 'One or more selected permissions are invalid.');
            return redirect()->to(base_url('cims/preferences?tab=permissions'));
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
        return redirect()->to(base_url('cims/preferences?tab=permissions'));
    }

    public function audit()
    {
        return redirect()->to(base_url('cims/preferences?tab=audit'));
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
        $roleIds = \App\Models\ApplicationModel::resolveSessionRoleIds();
        if ($roleIds === []) {
            return false;
        }
        return $this->db()->table('cims_role_permissions rp')->join('cims_permissions p', 'p.id = rp.permission_id')
            ->whereIn('rp.role_id', $roleIds)->where('p.permission_code', $code)->countAllResults() > 0;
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
