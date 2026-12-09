<?php

namespace App\Controllers;

use App\Services\BusinessComplianceNoticeService;
use App\Services\BusinessInspectionService;
use App\Services\BusinessPermitService;
use Throwable;

class BusinessComplianceController extends BaseController
{
    private BusinessInspectionService $inspections;
    private BusinessComplianceNoticeService $notices;
    private BusinessPermitService $permits;

    public function __construct()
    {
        $this->inspections = new BusinessInspectionService();
        $this->notices = new BusinessComplianceNoticeService();
        $this->permits = new BusinessPermitService();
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

    private function page(string $view, string $title, array $data = [])
    {
        return view($view, array_merge($this->data, [
            'title' => $title,
            'businessPermissions' => $this->permissionCodes(),
        ], $data));
    }

    private function actor(): int
    {
        return (int) $this->session->get('userID');
    }

    private function notFound()
    {
        return $this->response->setStatusCode(404)->setBody(view('errors/html/error_404'));
    }

    public function dashboard()
    {
        return $this->page('business_permits/compliance_dashboard', 'Compliance Monitoring Dashboard', [
            'summary' => $this->inspections->dashboardSummary(),
            'statuses' => BusinessInspectionService::COMPLIANCE_STATUSES,
            'noticeTypes' => BusinessComplianceNoticeService::NOTICE_TYPES,
        ]);
    }

    public function runQueue(string $mode)
    {
        try {
            $count = $mode === 'periodic'
                ? $this->inspections->queuePeriodicRiskAudits($this->actor())
                : $this->inspections->queuePostAuditEstablishments($this->actor());
            $this->session->setFlashdata('notif_success', $count . ' establishment(s) queued for inspection.');
        } catch (Throwable $e) {
            $this->session->setFlashdata('notif_error', $e->getMessage());
        }
        return redirect()->to(base_url('business-permits/compliance-monitoring'));
    }

    public function runAlerts()
    {
        try {
            $result = $this->notices->processAutomatedAlerts();
            $this->session->setFlashdata(
                'notif_success',
                sprintf(
                    'Alerts processed: %d reminder(s) checked (%d emailed), %d notice(s) marked overdue.',
                    $result['reminders_processed'],
                    $result['emails_sent'],
                    $result['marked_overdue']
                )
            );
        } catch (Throwable $e) {
            $this->session->setFlashdata('notif_error', $e->getMessage());
        }
        return redirect()->to(base_url('business-permits/compliance-monitoring'));
    }

    public function inspections()
    {
        $status = trim((string) ($this->request->getGet('status') ?? ''));
        return $this->page('business_permits/inspections', 'Joint Field Inspections (JIT)', [
            'orders' => $this->inspections->orders($status !== '' ? $status : null),
            'establishments' => $this->permits->establishmentOptions(),
            'offices' => BusinessInspectionService::OFFICES,
            'triggerTypes' => BusinessInspectionService::TRIGGER_TYPES,
            'selectedStatus' => $status,
        ]);
    }

    public function createOrder()
    {
        try {
            $orderId = $this->inspections->createInspectionOrder($this->request->getPost(), $this->actor());
            $this->session->setFlashdata('notif_success', 'Inspection order created.');
            return redirect()->to(base_url('business-permits/inspections/' . $orderId));
        } catch (Throwable $e) {
            $this->session->setFlashdata('notif_error', $e->getMessage());
            return redirect()->to(base_url('business-permits/inspections'));
        }
    }

    public function inspectionDetail(int $orderId)
    {
        $order = $this->inspections->orderDetail($orderId);
        if ($order === null) {
            return $this->notFound();
        }
        return $this->page('business_permits/inspection_detail', 'Inspection Order ' . $order['order_no'], [
            'order' => $order,
            'offices' => BusinessInspectionService::OFFICES,
            'triggerTypes' => BusinessInspectionService::TRIGGER_TYPES,
            'noticeTypes' => BusinessComplianceNoticeService::NOTICE_TYPES,
        ]);
    }

    public function fieldExecute(int $deptId)
    {
        $dept = $this->inspections->departmentDetail($deptId);
        if ($dept === null) {
            return $this->notFound();
        }
        if ($this->request->getMethod() === 'POST') {
            try {
                $photos = $this->request->getFileMultiple('finding_photos') ?? [];
                $this->inspections->submitDepartmentFindings($deptId, $this->request->getPost(), $photos, $this->actor());
                $this->session->setFlashdata('notif_success', 'Field inspection findings submitted for department head verification.');
                return redirect()->to(base_url('business-permits/inspections/' . (int) $dept['order_id']));
            } catch (Throwable $e) {
                $this->session->setFlashdata('notif_error', $e->getMessage());
            }
        }
        return $this->page('business_permits/inspection_field_mobile', 'Field Inspection — ' . $dept['office_code'], [
            'dept' => $dept,
            'officeName' => BusinessInspectionService::OFFICES[$dept['office_code']] ?? $dept['office_code'],
        ]);
    }

    public function verifyDepartment(int $deptId)
    {
        $dept = $this->inspections->departmentDetail($deptId);
        if ($dept === null) {
            return $this->notFound();
        }
        try {
            $result = $this->inspections->verifyDepartmentFindings($deptId, $this->actor());
            if ($result['order_completed'] && ! $result['has_non_compliant']) {
                $this->notices->issueNotice([
                    'establishment_id' => $result['establishment_id'],
                    'inspection_order_id' => $result['order_id'],
                    'notice_type' => 'INSPECTION_REPORT',
                    'remarks' => 'All participating JIT offices verified compliant.',
                ], $this->actor(), is_array($this->data['SystemPreferences'] ?? null) ? $this->data['SystemPreferences'] : []);
            }
            $this->session->setFlashdata('notif_success', 'Department findings verified and locked.');
        } catch (Throwable $e) {
            $this->session->setFlashdata('notif_error', $e->getMessage());
        }
        return redirect()->to(base_url('business-permits/inspections/' . (int) $dept['order_id']));
    }

    public function notices()
    {
        $type = trim((string) ($this->request->getGet('type') ?? ''));
        $status = trim((string) ($this->request->getGet('status') ?? ''));
        return $this->page('business_permits/compliance_notices', 'Compliance Notices & Issuances', [
            'notices' => $this->notices->notices($type !== '' ? $type : null, $status !== '' ? $status : null),
            'establishments' => $this->permits->establishmentOptions(),
            'noticeTypes' => BusinessComplianceNoticeService::NOTICE_TYPES,
            'selectedType' => $type,
            'selectedStatus' => $status,
        ]);
    }

    public function issueNotice()
    {
        try {
            $prefs = is_array($this->data['SystemPreferences'] ?? null) ? $this->data['SystemPreferences'] : [];
            $noticeId = $this->notices->issueNotice($this->request->getPost(), $this->actor(), $prefs);
            $this->session->setFlashdata('notif_success', 'Official notice/issuance generated.');
            return redirect()->to(base_url('business-permits/compliance-notices/' . $noticeId . '/print'));
        } catch (Throwable $e) {
            $this->session->setFlashdata('notif_error', $e->getMessage());
            return redirect()->to(base_url('business-permits/compliance-notices'));
        }
    }

    public function printNotice(int $noticeId)
    {
        $notice = $this->notices->notice($noticeId);
        if ($notice === null) {
            return $this->notFound();
        }
        return view('pages/template_document', [
            'title' => $notice['notice_control_no'],
            'renderedTemplate' => [
                'html' => (string) $notice['rendered_html'],
                'css' => (string) $notice['rendered_css'],
            ],
        ]);
    }

    public function downloadNoticePdf(int $noticeId)
    {
        $notice = $this->notices->notice($noticeId);
        if ($notice === null) {
            return $this->notFound();
        }
        $pdf = $this->notices->getPdfBytes($notice);
        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . $notice['notice_control_no'] . '.pdf"')
            ->setBody($pdf);
    }

    public function emailNotice(int $noticeId)
    {
        try {
            $prefs = is_array($this->data['SystemPreferences'] ?? null) ? $this->data['SystemPreferences'] : [];
            $email = $this->notices->emailNotice($noticeId, $prefs);
            $this->session->setFlashdata('notif_success', 'Official notice PDF emailed to ' . $email . '.');
        } catch (Throwable $e) {
            $this->session->setFlashdata('notif_error', $e->getMessage());
        }
        return redirect()->to(base_url('business-permits/compliance-notices'));
    }

    public function logService(int $noticeId)
    {
        try {
            $this->notices->logServiceOrExecution($noticeId, $this->request->getPost(), $this->actor());
            $this->session->setFlashdata('notif_success', 'Service / enforcement return logged.');
        } catch (Throwable $e) {
            $this->session->setFlashdata('notif_error', $e->getMessage());
        }
        return redirect()->to(base_url('business-permits/compliance-notices'));
    }

    public function submitProof(int $noticeId)
    {
        try {
            $files = $this->request->getFileMultiple('proof_files') ?? [];
            $this->notices->submitComplianceProof($noticeId, $this->request->getPost(), $files, $this->actor());
            $this->session->setFlashdata('notif_success', 'Proof of compliance submitted; establishment tagged For Re-Inspection.');
        } catch (Throwable $e) {
            $this->session->setFlashdata('notif_error', $e->getMessage());
        }
        return redirect()->to(base_url('business-permits/compliance-notices'));
    }

    public function verifyQr(string $token)
    {
        $record = $this->notices->verifyByQrToken($token);
        return view('business_permits/verify_qr', [
            'record' => $record,
            'token' => $token,
            'noticeTypes' => BusinessComplianceNoticeService::NOTICE_TYPES,
            'statuses' => BusinessInspectionService::COMPLIANCE_STATUSES,
        ]);
    }
}
