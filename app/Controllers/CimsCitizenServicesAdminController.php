<?php

namespace App\Controllers;

use App\Services\Cims\CimsCitizenServicesService;
use App\Services\Cims\CimsPortalService;
use App\Services\Cims\CimsQrService;
use Throwable;

class CimsCitizenServicesAdminController extends BaseController
{
    private CimsCitizenServicesService $services;
    private CimsQrService $qr;

    public function __construct()
    {
        $this->services = new CimsCitizenServicesService();
        $this->qr = new CimsQrService();
    }

    public function portalLinks()
    {
        return view('cims/portal_links', array_merge($this->data, [
            'title' => 'Portal link review', 'requests' => (new CimsPortalService())->pendingLinkRequests(),
        ]));
    }

    public function reviewPortalLink(int $id, string $decision)
    {
        try {
            (new CimsPortalService())->reviewLink($id, (int) $this->session->get('userID'), $decision === 'approve', (string) $this->request->getPost('note'));
            $this->session->setFlashdata('notif_success', 'Portal account link decision recorded.');
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }
        return redirect()->to(base_url('cims/portal-links'));
    }

    public function portalRequests()
    {
        $portal = new CimsPortalService();
        return view('cims/portal_requests_admin', array_merge($this->data, [
            'title' => 'Portal review requests', 'profileRequests' => $portal->pendingProfileRequests(), 'dataRequests' => $portal->pendingDataRequests(),
        ]));
    }

    public function reviewProfileRequest(int $id, string $decision)
    {
        try {
            (new CimsPortalService())->reviewProfileRequest($id, (int) $this->session->get('userID'), $decision === 'approve', (string) $this->request->getPost('note'));
            $this->session->setFlashdata('notif_success', 'Portal profile request reviewed.');
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }
        return redirect()->to(base_url('cims/portal-requests'));
    }

    public function reviewDataRequest(int $id)
    {
        try {
            (new CimsPortalService())->reviewDataRequest($id, (int) $this->session->get('userID'), (string) $this->request->getPost('decision'), (string) $this->request->getPost('note'));
            $this->session->setFlashdata('notif_success', 'Privacy request review updated.');
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }
        return redirect()->to(base_url('cims/portal-requests'));
    }

    public function issueQr(int $citizenId)
    {
        try {
            $days = trim((string) $this->request->getPost('valid_days'));
            $this->qr->issue($citizenId, (int) $this->session->get('userID'), $days === '' ? null : (int) $days);
            $this->session->setFlashdata('notif_success', 'CIMS QR card issued.');
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }
        return redirect()->to(base_url('cims/citizens/' . $citizenId));
    }

    public function revokeQr(int $credentialId)
    {
        try {
            $this->qr->revoke($credentialId, (int) $this->session->get('userID'));
            $this->session->setFlashdata('notif_success', 'QR credential revoked.');
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }
        return redirect()->back();
    }

    public function downloadQrCard(int $credentialId)
    {
        $credential = db_connect()->table('cims_qr_credentials')->where(['id' => $credentialId, 'revoked_at' => null])->get()->getRowArray();
        if ($credential === null) {
            return $this->response->setStatusCode(404);
        }
        try {
            $pdf = $this->qr->pdfCard((int) $credential['citizen_id']);
            return $this->response->setHeader('Content-Type', 'application/pdf')->setHeader('Content-Disposition', 'attachment; filename="cims-card-' . (int) $credential['citizen_id'] . '.pdf"')->setBody($pdf);
        } catch (Throwable) {
            return $this->response->setStatusCode(404);
        }
    }

    public function certificates()
    {
        return view('cims/certificates_admin', array_merge($this->data, [
            'title' => 'Certificates', 'types' => $this->services->certificateTypes(), 'requests' => $this->services->certificateRequests(),
        ]));
    }

    public function saveCertificateType()
    {
        try {
            $input = $this->request->getPost();
            if (! $this->hasPermission('cims.certificates.activate')) {
                unset($input['activate']);
            }
            $this->services->saveCertificateType($input, (int) $this->session->get('userID'));
            $this->session->setFlashdata('notif_success', 'Certificate type and template saved.');
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }
        return redirect()->to(base_url('cims/certificates'));
    }

    private function hasPermission(string $permission): bool
    {
        $roleIds = \App\Models\ApplicationModel::resolveSessionRoleIds();
        if ($roleIds === []) {
            return false;
        }
        return db_connect()->table('cims_role_permissions rp')->join('cims_permissions p', 'p.id = rp.permission_id')
            ->whereIn('rp.role_id', $roleIds)->where('p.permission_code', $permission)->countAllResults() > 0;
    }

    public function reviewCertificate(int $id, string $decision)
    {
        try {
            $this->services->reviewCertificate($id, (int) $this->session->get('userID'), $decision === 'approve', (string) $this->request->getPost('note'));
            $this->session->setFlashdata('notif_success', 'Certificate request reviewed.');
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }
        return redirect()->to(base_url('cims/certificates'));
    }

    public function issueCertificate(int $id)
    {
        try {
            $certificateId = $this->services->issueCertificate($id, (int) $this->session->get('userID'));
            $this->session->setFlashdata('notif_success', 'Certificate issued and saved to private storage.');
            return redirect()->to(base_url('cims/certificates/' . $certificateId . '/download'));
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
            return redirect()->to(base_url('cims/certificates'));
        }
    }

    public function downloadCertificate(int $id)
    {
        $file = $this->services->certificateFile($id);
        if ($file === null) {
            return $this->response->setStatusCode(404);
        }
        return $this->response->download($file['absolute_path'], null)->setFileName($file['certificate_no'] . '.pdf');
    }

    public function revokeCertificate(int $id)
    {
        try {
            $this->services->revokeCertificate($id, (int) $this->session->get('userID'), (string) $this->request->getPost('reason'));
            $this->session->setFlashdata('notif_success', 'Certificate revoked.');
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }
        return redirect()->to(base_url('cims/certificates'));
    }

    public function appointments()
    {
        $db = db_connect();
        return view('cims/appointments_admin', array_merge($this->data, [
            'title' => 'Appointment operations',
            'services' => $db->table('cims_appointment_services')->orderBy('office_name')->orderBy('name')->get()->getResultArray(),
            'slots' => $this->services->availableSlots(),
            'appointments' => $this->services->appointments(),
        ]));
    }

    public function createAppointmentService()
    {
        try {
            $this->services->createAppointmentService($this->request->getPost(), (int) $this->session->get('userID'));
            $this->session->setFlashdata('notif_success', 'Appointment service created.');
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }
        return redirect()->to(base_url('cims/appointments'));
    }

    public function createAppointmentSlot()
    {
        try {
            $this->services->createAppointmentSlot((int) $this->request->getPost('service_id'), (string) $this->request->getPost('starts_at'), (string) $this->request->getPost('ends_at'), (int) $this->request->getPost('capacity'), (int) $this->session->get('userID'));
            $this->session->setFlashdata('notif_success', 'Appointment slot created.');
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }
        return redirect()->to(base_url('cims/appointments'));
    }

    public function appointmentStatus(int $id, string $status)
    {
        try {
            $this->services->changeAppointmentStatus($id, (int) $this->session->get('userID'), $status);
            $this->session->setFlashdata('notif_success', 'Appointment status updated.');
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }
        return redirect()->to(base_url('cims/appointments'));
    }

    public function checkIn()
    {
        try {
            $this->services->checkInByToken((string) $this->request->getPost('token'), (int) $this->session->get('userID'));
            $this->session->setFlashdata('notif_success', 'Appointment check-in recorded.');
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }
        return redirect()->to(base_url('cims/appointments'));
    }

    public function notifications()
    {
        $rows = db_connect()->table('cims_notification_queue q')->select('q.id, q.event_code, q.channel, q.status, q.attempts, q.last_error_code, q.created_at, q.sent_at, u.fullname')
            ->join('users u', 'u.id = q.user_id')->orderBy('q.id', 'DESC')->limit(300)->get()->getResultArray();
        return view('cims/notification_admin', array_merge($this->data, ['title' => 'Notification delivery', 'notifications' => $rows]));
    }
}
