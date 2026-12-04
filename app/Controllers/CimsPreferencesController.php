<?php

namespace App\Controllers;

use App\Models\ApplicationModel;
use App\Models\CimsRegistryModel;
use App\Models\CimsSettingsModel;
use App\Services\Cims\CimsCitizenServicesService;
use App\Services\Cims\CimsRegistryService;
use Throwable;

class CimsPreferencesController extends BaseController
{
    private CimsRegistryModel $registry;
    private CimsRegistryService $registryService;
    private CimsCitizenServicesService $services;
    private CimsSettingsModel $settingsModel;

    public function __construct()
    {
        $this->registry        = new CimsRegistryModel();
        $this->registryService = new CimsRegistryService();
        $this->services        = new CimsCitizenServicesService();
        $this->settingsModel   = new CimsSettingsModel();
    }

    public function index()
    {
        $canManageSettings        = $this->hasPermission('cims.permissions.manage') || $this->isAdministrator();
        $canViewClassifications   = $this->hasPermission('cims.classifications.view') || $this->hasPermission('cims.classifications.manage');
        $canManageClassifications = $this->hasPermission('cims.classifications.manage');
        $canManageCertificates    = $this->hasPermission('cims.certificates.manage') || $this->hasPermission('cims.certificates.view');
        $canActivateCertificates  = $this->hasPermission('cims.certificates.activate');
        $canManageAppointments    = $this->hasPermission('cims.appointments.configure') || $this->hasPermission('cims.appointments.manage');
        $canManagePermissions     = $this->hasPermission('cims.permissions.manage');
        $canViewAudit             = $this->hasPermission('cims.audit.view');

        if (
            ! $canManageSettings
            && ! $canViewClassifications
            && ! $canManageCertificates
            && ! $canManageAppointments
            && ! $canManagePermissions
            && ! $canViewAudit
        ) {
            return $this->response->setStatusCode(403)->setBody(view('errors/html/error_403', [
                'message' => 'You do not have permission to access CIMS Preferences.',
            ]));
        }

        $availableTabs = [];
        if ($canManageSettings) {
            $availableTabs[] = 'general';
        }
        if ($canViewClassifications) {
            $availableTabs[] = 'classifications';
        }
        if ($canManageCertificates) {
            $availableTabs[] = 'certificates';
        }
        if ($canManageAppointments) {
            $availableTabs[] = 'appointments';
        }
        if ($canManagePermissions) {
            $availableTabs[] = 'permissions';
        }
        if ($canViewAudit) {
            $availableTabs[] = 'audit';
        }

        $requestedTab = strtolower(trim((string) $this->request->getGet('tab')));
        $activeTab    = in_array($requestedTab, $availableTabs, true) ? $requestedTab : $availableTabs[0];

        $settings = $this->settingsModel->getAll();
        $auditLimit = max(50, min(1000, (int) ($settings['audit_log_limit'] ?? 250)));

        $roles           = [];
        $definitions     = [];
        $rolePermissions = [];
        if ($canManagePermissions) {
            $roles       = $this->registry->rolesWithPermissions();
            $definitions = $this->registry->permissionDefinitions();
            foreach ($roles as $role) {
                $rolePermissions[(int) $role['id']] = $this->registry->rolePermissionIds((int) $role['id']);
            }
        }

        $logs = [];
        if ($canViewAudit) {
            $logs = $this->db()->table('cims_audit_logs')
                ->select('cims_audit_logs.*, users.fullname AS actor_name')
                ->join('users', 'users.id = cims_audit_logs.actor_id', 'left')
                ->orderBy('cims_audit_logs.created_at', 'DESC')
                ->limit($auditLimit)
                ->get()
                ->getResultArray();
        }

        return view('cims/preferences', array_merge($this->data, [
            'title'                    => 'CIMS Preferences',
            'activeTab'                => $activeTab,
            'settings'                 => $settings,
            'canManageSettings'        => $canManageSettings,
            'canViewClassifications'   => $canViewClassifications,
            'canManageClassifications' => $canManageClassifications,
            'canManageCertificates'    => $canManageCertificates,
            'canActivateCertificates'  => $canActivateCertificates,
            'canManageAppointments'    => $canManageAppointments,
            'canManagePermissions'     => $canManagePermissions,
            'canViewAudit'             => $canViewAudit,
            'classificationGroups'     => $canViewClassifications ? $this->registry->allClassificationGroups() : [],
            'classifications'          => $canViewClassifications ? $this->registry->allClassifications() : [],
            'certificateTypes'         => $canManageCertificates ? $this->services->certificateTypes(false) : [],
            'appointmentServices'      => $canManageAppointments ? $this->services->appointmentServices(false) : [],
            'roles'                    => $roles,
            'permissions'              => $definitions,
            'rolePermissions'          => $rolePermissions,
            'logs'                     => $logs,
            'isAdmin'                  => $this->isAdministrator(),
        ]));
    }

    public function saveSettings()
    {
        try {
            $actorId = (int) $this->session->get('userID');
            $this->settingsModel->saveSettings($this->request->getPost(), $actorId > 0 ? $actorId : null);
            $this->session->setFlashdata('notif_success', 'CIMS preferences saved successfully.');
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }

        return redirect()->to(base_url('cims/preferences?tab=general'));
    }

    public function saveClassificationGroup()
    {
        try {
            $id         = (int) $this->request->getPost('id');
            $code       = (string) $this->request->getPost('code');
            $name       = (string) $this->request->getPost('name');
            $isMultiple = ! empty($this->request->getPost('is_multiple'));
            $actorId    = (int) $this->session->get('userID');

            if ($id > 0) {
                $this->registryService->updateClassificationGroup($id, $code, $name, $isMultiple, $actorId);
                $this->session->setFlashdata('notif_success', 'Classification group updated.');
            } else {
                $this->registryService->createClassificationGroup($code, $name, $isMultiple, $actorId);
                $this->session->setFlashdata('notif_success', 'Classification group created.');
            }
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }

        return redirect()->to(base_url('cims/preferences?tab=classifications'));
    }

    public function toggleClassificationGroup(int $id)
    {
        try {
            $this->registryService->toggleClassificationGroup($id, (int) $this->session->get('userID'));
            $this->session->setFlashdata('notif_success', 'Classification group status updated.');
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }

        return redirect()->to(base_url('cims/preferences?tab=classifications'));
    }

    public function saveClassification()
    {
        try {
            $id      = (int) $this->request->getPost('id');
            $groupId = (int) $this->request->getPost('group_id');
            $code    = (string) $this->request->getPost('code');
            $name    = (string) $this->request->getPost('name');
            $actorId = (int) $this->session->get('userID');

            if ($id > 0) {
                $this->registryService->updateClassification($id, $groupId, $code, $name, $actorId);
                $this->session->setFlashdata('notif_success', 'Classification updated.');
            } else {
                $this->registryService->createClassification($groupId, $code, $name, $actorId);
                $this->session->setFlashdata('notif_success', 'Classification added.');
            }
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }

        return redirect()->to(base_url('cims/preferences?tab=classifications'));
    }

    public function toggleClassification(int $id)
    {
        try {
            $this->registryService->toggleClassification($id, (int) $this->session->get('userID'));
            $this->session->setFlashdata('notif_success', 'Classification status updated.');
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }

        return redirect()->to(base_url('cims/preferences?tab=classifications'));
    }

    public function saveCertificateType()
    {
        try {
            $input = $this->request->getPost();
            if (! $this->hasPermission('cims.certificates.activate')) {
                unset($input['activate']);
            }
            $this->services->saveCertificateType($input, (int) $this->session->get('userID'));
            $this->session->setFlashdata('notif_success', 'Certificate type saved.');
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }

        return redirect()->to(base_url('cims/preferences?tab=certificates'));
    }

    public function toggleCertificateType(int $id)
    {
        try {
            $this->services->toggleCertificateType($id, (int) $this->session->get('userID'));
            $this->session->setFlashdata('notif_success', 'Certificate type status updated.');
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }

        return redirect()->to(base_url('cims/preferences?tab=certificates'));
    }

    public function saveAppointmentService()
    {
        try {
            $id      = (int) $this->request->getPost('id');
            $input   = $this->request->getPost();
            $actorId = (int) $this->session->get('userID');

            if ($id > 0) {
                $this->services->updateAppointmentService($id, $input, $actorId);
                $this->session->setFlashdata('notif_success', 'Appointment service updated.');
            } else {
                $this->services->createAppointmentService($input, $actorId);
                $this->session->setFlashdata('notif_success', 'Appointment service created.');
            }
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }

        return redirect()->to(base_url('cims/preferences?tab=appointments'));
    }

    public function toggleAppointmentService(int $id)
    {
        try {
            $this->services->toggleAppointmentService($id, (int) $this->session->get('userID'));
            $this->session->setFlashdata('notif_success', 'Appointment service status updated.');
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }

        return redirect()->to(base_url('cims/preferences?tab=appointments'));
    }

    public function saveRolePermissions()
    {
        $roleId = (int) $this->request->getPost('role_id');
        if ($roleId < 2 || $this->db()->table('user_role')->where('id', $roleId)->countAllResults() !== 1) {
            $this->session->setFlashdata('notif_error', 'Select a valid non-administrator role.');
            return redirect()->to(base_url('cims/preferences?tab=permissions'));
        }

        $ids = array_values(array_unique(array_filter(
            array_map('intval', (array) $this->request->getPost('permission_ids')),
            static fn ($id) => $id > 0
        )));
        $validIds = array_map('intval', array_column(
            $this->db()->table('cims_permissions')->select('id')->get()->getResultArray(),
            'id'
        ));
        if (array_diff($ids, $validIds) !== []) {
            $this->session->setFlashdata('notif_error', 'One or more selected permissions are invalid.');
            return redirect()->to(base_url('cims/preferences?tab=permissions'));
        }

        $this->db()->transBegin();
        $this->db()->table('cims_role_permissions')->where('role_id', $roleId)->delete();
        foreach ($ids as $permissionId) {
            $this->db()->table('cims_role_permissions')->insert([
                'role_id'       => $roleId,
                'permission_id' => $permissionId,
                'created_at'    => gmdate('Y-m-d H:i:s'),
            ]);
        }
        $this->db()->table('cims_audit_logs')->insert([
            'actor_id'      => (int) $this->session->get('userID'),
            'action'        => 'permissions.role_updated',
            'subject_type'  => 'role',
            'subject_id'    => $roleId,
            'metadata_json' => json_encode(['permission_ids' => $ids]),
            'created_at'    => gmdate('Y-m-d H:i:s'),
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

    private function hasPermission(string $code): bool
    {
        $roleIds = ApplicationModel::resolveSessionRoleIds();
        if ($roleIds === []) {
            return false;
        }
        return $this->db()->table('cims_role_permissions rp')
            ->join('cims_permissions p', 'p.id = rp.permission_id')
            ->whereIn('rp.role_id', $roleIds)
            ->where('p.permission_code', $code)
            ->countAllResults() > 0;
    }

    private function isAdministrator(): bool
    {
        return in_array(1, ApplicationModel::resolveSessionRoleIds(), true);
    }

    private function db()
    {
        return db_connect();
    }
}
