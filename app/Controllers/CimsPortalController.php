<?php

namespace App\Controllers;

use App\Services\Cims\CimsCitizenServicesService;
use App\Services\Cims\CimsPortalService;
use App\Services\Cims\CimsQrService;
use Throwable;

class CimsPortalController extends BaseController
{
    private CimsPortalService $portal;
    private CimsCitizenServicesService $services;

    public function __construct()
    {
        $this->portal = new CimsPortalService();
        $this->services = new CimsCitizenServicesService();
    }

    public function register()
    {
        if (! filter_var(env('CIMS_PUBLIC_PORTAL_ENABLED', false), FILTER_VALIDATE_BOOLEAN)) {
            return $this->notFound();
        }
        return view('citizen_portal/register', ['title' => 'Create citizen portal account']);
    }

    public function createAccount()
    {
        try {
            $this->portal->register($this->request->getPost());
            return view('citizen_portal/registration_submitted', ['title' => 'Check your email']);
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
            return redirect()->back()->withInput();
        }
    }

    public function verifyEmail(string $token)
    {
        $verified = $this->portal->verifyEmail($token);
        return view('citizen_portal/email_verified', ['title' => 'Email verification', 'verified' => $verified]);
    }

    public function index()
    {
        $userId = (int) $this->session->get('userID');
        $citizens = $this->portal->linkedCitizens($userId);
        $selectedId = (int) $this->request->getGet('citizen');
        $citizen = $this->chooseCitizen($userId, $citizens, $selectedId);
        return view('citizen_portal/dashboard', [
            'title' => 'Citizen Portal', 'citizens' => $citizens, 'citizen' => $citizen,
            'household' => $citizen === null ? null : $this->portal->householdSummary($userId, (int) $citizen['id']),
            'credential' => $citizen === null ? null : (new CimsQrService())->credentialForCitizen((int) $citizen['id']),
            'linkRequests' => $this->portal->myLinkRequests($userId),
            'appointments' => $citizen === null ? [] : $this->services->appointmentsForCitizen((int) $citizen['id'], $userId),
            'certificates' => $citizen === null ? [] : $this->services->certificateRequestsForCitizen((int) $citizen['id'], $userId),
        ]);
    }

    public function requestLink()
    {
        try {
            $this->portal->requestLink(
                (int) $this->session->get('userID'), (string) $this->request->getPost('cid'),
                (string) $this->request->getPost('relationship_type'), (string) $this->request->getPost('applicant_note')
            );
            $this->session->setFlashdata('notif_success', 'Your request was submitted for in-person identity review.');
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }
        return redirect()->to(base_url('citizen-portal'));
    }

    public function profile()
    {
        $userId = (int) $this->session->get('userID');
        $citizens = $this->portal->linkedCitizens($userId);
        $citizen = $this->chooseCitizen($userId, $citizens, (int) $this->request->getGet('citizen'));
        if ($citizen === null) {
            return redirect()->to(base_url('citizen-portal'));
        }
        return view('citizen_portal/profile', [
            'title' => 'My profile', 'citizens' => $citizens, 'citizen' => $citizen,
            'profileRequests' => $this->portal->myPortalRequests($userId, (int) $citizen['id'])['profile'],
            'documents' => (new \App\Services\Cims\CimsDocumentService())->documentsForCitizen((int) $citizen['id']),
            'credential' => (new CimsQrService())->credentialForCitizen((int) $citizen['id']),
        ]);
    }

    public function submitProfileRequest()
    {
        try {
            $this->portal->submitProfileRequest((int) $this->session->get('userID'), (int) $this->request->getPost('citizen_id'), $this->request->getPost());
            $this->session->setFlashdata('notif_success', 'Your profile change request is awaiting staff review.');
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }
        return redirect()->to(base_url('citizen-portal/profile'));
    }

    public function uploadDocument(int $citizenId)
    {
        try {
            if ($this->portal->citizenForUser((int) $this->session->get('userID'), $citizenId) === null) {
                return $this->notFound();
            }
            $file = $this->request->getFile('document');
            if ($file === null) {
                throw new \InvalidArgumentException('Choose a document to upload.');
            }
            (new \App\Services\Cims\CimsDocumentService())->storeCitizenUpload($citizenId, (int) $this->session->get('userID'), $file, (string) $this->request->getPost('document_type'));
            $this->session->setFlashdata('notif_success', 'Document submitted to the private scan and review queue.');
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }
        return redirect()->to(base_url('citizen-portal/profile'));
    }

    public function downloadDocument(int $documentId)
    {
        $userId = (int) $this->session->get('userID');
        $document = db_connect()->table('cims_documents d')->select('d.citizen_id, d.original_name')
            ->join('cims_portal_links l', 'l.citizen_id = d.citizen_id AND l.link_status = "active"')
            ->where(['l.user_id' => $userId, 'd.id' => $documentId])->get()->getRowArray();
        if ($document === null) {
            return $this->notFound();
        }
        $file = (new \App\Services\Cims\CimsDocumentService())->approvedDocumentPath($documentId);
        return $file === null ? $this->notFound() : $this->response->download($file['absolute_path'], null)->setFileName($file['original_name']);
    }

    public function appointments()
    {
        $userId = (int) $this->session->get('userID');
        $citizens = $this->portal->linkedCitizens($userId);
        $selectedId = (int) $this->request->getGet('citizen');
        $citizen = $this->chooseCitizen($userId, $citizens, $selectedId);
        return view('citizen_portal/appointments', [
            'title' => 'Appointments', 'citizens' => $citizens, 'citizen' => $citizen,
            'appointments' => $citizen === null ? [] : $this->services->appointmentsForCitizen((int) $citizen['id'], $userId),
            'slots' => $citizen === null ? [] : $this->services->availableSlots(),
            'qrByAppointment' => $citizen === null ? [] : $this->services->appointmentQrsForCitizen((int) $citizen['id'], $userId),
        ]);
    }

    public function bookAppointment()
    {
        try {
            $this->services->bookAppointment((int) $this->session->get('userID'), (int) $this->request->getPost('citizen_id'), (int) $this->request->getPost('slot_id'), (string) $this->request->getPost('purpose'));
            $this->session->setFlashdata('notif_success', 'Appointment booked. Check your portal for the reference and status.');
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }
        return redirect()->to(base_url('citizen-portal/appointments'));
    }

    public function cancelAppointment(int $id)
    {
        try {
            $this->services->cancelOwnAppointment($id, (int) $this->session->get('userID'));
            $this->session->setFlashdata('notif_success', 'Appointment cancelled.');
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }
        return redirect()->to(base_url('citizen-portal/appointments'));
    }

    public function certificates()
    {
        $userId = (int) $this->session->get('userID');
        $citizens = $this->portal->linkedCitizens($userId);
        $selectedId = (int) $this->request->getGet('citizen');
        $citizen = $this->chooseCitizen($userId, $citizens, $selectedId);
        return view('citizen_portal/certificates', [
            'title' => 'Certificates', 'citizens' => $citizens, 'citizen' => $citizen,
            'types' => $this->services->certificateTypes(true),
            'requests' => $citizen === null ? [] : $this->services->certificateRequestsForCitizen((int) $citizen['id'], $userId),
            'issued' => $citizen === null ? [] : $this->services->issuedCertificatesForCitizen((int) $citizen['id'], $userId),
        ]);
    }

    public function requestCertificate()
    {
        try {
            $this->services->requestCertificate((int) $this->session->get('userID'), (int) $this->request->getPost('citizen_id'), (int) $this->request->getPost('certificate_type_id'), (string) $this->request->getPost('purpose'));
            $this->session->setFlashdata('notif_success', 'Certificate request submitted for authorized office review.');
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }
        return redirect()->to(base_url('citizen-portal/certificates'));
    }

    public function downloadCertificate(int $id)
    {
        $file = $this->services->certificateFile($id, (int) $this->session->get('userID'));
        if ($file === null) {
            return $this->notFound();
        }
        return $this->response->download($file['absolute_path'], null)->setFileName($file['certificate_no'] . '.pdf');
    }

    public function notifications()
    {
        $userId = (int) $this->session->get('userID');
        $rows = db_connect()->table('cims_notification_queue')->select('event_code, status, created_at, sent_at, last_error_code')
            ->where('user_id', $userId)->where('channel', 'email')->orderBy('id', 'DESC')->limit(100)->get()->getResultArray();
        $preferences = db_connect()->table('cims_notification_preferences')->where('user_id', $userId)->get()->getResultArray();
        return view('citizen_portal/notifications', ['title' => 'Notification inbox', 'notifications' => $rows, 'preferences' => $preferences]);
    }

    public function saveNotificationPreferences()
    {
        $userId = (int) $this->session->get('userID');
        $emailEnabled = (int) ($this->request->getPost('email_enabled') === '1');
        db_connect()->table('cims_notification_preferences')->replace([
            'user_id' => $userId, 'channel' => 'email', 'enabled' => $emailEnabled, 'updated_at' => gmdate('Y-m-d H:i:s'),
        ]);
        $this->session->setFlashdata('notif_success', 'Email notification preferences updated.');
        return redirect()->to(base_url('citizen-portal/notifications'));
    }

    public function submitDataRequest()
    {
        try {
            $this->portal->submitDataRequest((int) $this->session->get('userID'), (int) $this->request->getPost('citizen_id'), (string) $this->request->getPost('request_type'), (string) $this->request->getPost('details'));
            $this->session->setFlashdata('notif_success', 'Your privacy request has been recorded for municipal review.');
        } catch (Throwable $exception) {
            $this->session->setFlashdata('notif_error', $exception->getMessage());
        }
        return redirect()->to(base_url('citizen-portal/requests'));
    }

    public function requests()
    {
        $userId = (int) $this->session->get('userID');
        $citizens = $this->portal->linkedCitizens($userId);
        $selectedId = (int) $this->request->getGet('citizen');
        $citizen = $this->chooseCitizen($userId, $citizens, $selectedId);
        return view('citizen_portal/requests', [
            'title' => 'My requests', 'citizens' => $citizens, 'citizen' => $citizen,
            'requests' => $citizen === null ? ['profile' => [], 'data' => []] : $this->portal->myPortalRequests($userId, (int) $citizen['id']),
            'linkRequests' => $this->portal->myLinkRequests($userId),
        ]);
    }

    public function card(int $citizenId)
    {
        if ($this->portal->citizenForUser((int) $this->session->get('userID'), $citizenId) === null) {
            return $this->notFound();
        }
        try {
            $pdf = (new CimsQrService())->pdfCard($citizenId);
            return $this->response->setHeader('Content-Type', 'application/pdf')->setHeader('Content-Disposition', 'attachment; filename="cims-card.pdf"')->setBody($pdf);
        } catch (Throwable) {
            return $this->notFound();
        }
    }

    private function chooseCitizen(int $userId, array $citizens, int $selectedId): ?array
    {
        if ($citizens === []) {
            return null;
        }
        $id = $selectedId > 0 ? $selectedId : (int) $citizens[0]['id'];
        return $this->portal->citizenForUser($userId, $id);
    }

    private function notFound()
    {
        return $this->response->setStatusCode(404)->setBody('<h1>Not found</h1>');
    }
}
