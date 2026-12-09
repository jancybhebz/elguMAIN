<?php

namespace App\Services\Cims;

use CodeIgniter\Database\BaseConnection;
use DomainException;
use InvalidArgumentException;
use RuntimeException;

class CimsCitizenServicesService
{
    private CimsAuditService $audit;
    private CimsNotificationService $notifications;
    private CitizenNumberService $numbers;

    public function __construct(private ?BaseConnection $db = null)
    {
        $this->db ??= db_connect();
        $this->audit = new CimsAuditService($this->db);
        $this->notifications = new CimsNotificationService($this->db);
        $this->numbers = new CitizenNumberService($this->db);
    }

    public function saveCertificateType(array $input, int $actorId): int
    {
        $code = strtolower(trim((string) ($input['code'] ?? '')));
        $title = trim((string) ($input['title'] ?? ''));
        $office = trim((string) ($input['issuing_office'] ?? ''));
        $requirements = trim((string) ($input['requirements_text'] ?? ''));
        $template = $this->sanitizeTemplate((string) ($input['template_html'] ?? ''));
        if (preg_match('/^[a-z0-9_-]{3,50}$/', $code) !== 1 || $title === '' || mb_strlen($title) > 120 || $office === '' || mb_strlen($office) > 150 || mb_strlen($requirements) > 3000 || $template === '') {
            throw new InvalidArgumentException('Enter a valid certificate code, title, issuing office, requirements, and template.');
        }
        $validity = trim((string) ($input['validity_days'] ?? '')) === '' ? null : (int) $input['validity_days'];
        if ($validity !== null && ($validity < 1 || $validity > 3650)) {
            throw new InvalidArgumentException('Certificate validity must be from 1 to 3650 days, or left blank.');
        }
        $existing = $this->db->table('cims_certificate_types')->where('code', $code)->get()->getRowArray();
        if ($existing !== null) {
            $version = (int) $existing['template_version'] + 1;
            $this->db->table('cims_certificate_types')->where('id', $existing['id'])->update([
                'title' => $title, 'issuing_office' => $office, 'requirements_text' => $requirements ?: null,
                'template_html' => $template, 'template_version' => $version, 'validity_days' => $validity,
                'active' => (int) ! empty($input['activate']), 'updated_by' => $actorId, 'updated_at' => gmdate('Y-m-d H:i:s'),
            ]);
            $id = (int) $existing['id'];
        } else {
            $this->db->table('cims_certificate_types')->insert([
                'code' => $code, 'title' => $title, 'issuing_office' => $office, 'requirements_text' => $requirements ?: null,
                'template_html' => $template, 'template_version' => 1, 'validity_days' => $validity,
                'active' => (int) ! empty($input['activate']), 'created_by' => $actorId, 'created_at' => gmdate('Y-m-d H:i:s'),
            ]);
            $id = (int) $this->db->insertID();
        }
        $designer=new \App\Services\TemplateDesignerService($this->db);
        $designer->ensureDefaults();
        $shared=$this->db->table('document_templates')->where('template_code','cims.certificate.'.$code)->orderBy('id','DESC')->get()->getRowArray();
        if($shared!==null)$designer->save(['template_code'=>'cims.certificate.'.$code,'template_name'=>$shared['template_name'],'content_html'=>$template,'content_css'=>$shared['content_css'],'active'=>(string)$shared['active']],(int)$shared['id']);
        $this->audit->record($actorId, 'certificate.type_configured', 'certificate_type', $id, ['template_version' => $existing === null ? 1 : (int) $existing['template_version'] + 1, 'active' => (bool) ! empty($input['activate'])]);
        return $id;
    }

    public function certificateTypes(bool $activeOnly = false): array
    {
        $columns = 'id, code, title, issuing_office, requirements_text, template_version, validity_days, active, created_at';
        if (! $activeOnly) {
            $columns .= ', template_html';
        }
        $builder = $this->db->table('cims_certificate_types')->select($columns)->orderBy('title');
        if ($activeOnly) {
            $builder->where('active', 1);
        }
        $rows=$builder->get()->getResultArray();
        if(!$activeOnly&&$this->db->tableExists('document_templates'))foreach($rows as &$row){$shared=$this->db->table('document_templates')->where(['template_code'=>'cims.certificate.'.$row['code'],'active'=>1])->orderBy('id','DESC')->get()->getRowArray();if($shared)$row['template_html']=$shared['content_html'];}
        return $rows;
    }

    public function toggleCertificateType(int $id, int $actorId): void
    {
        $existing = $this->db->table('cims_certificate_types')->where('id', $id)->get()->getRowArray();
        if ($existing === null) {
            throw new DomainException('Certificate type not found.');
        }
        $newState = empty($existing['active']) ? 1 : 0;
        $this->db->table('cims_certificate_types')->where('id', $id)->update([
            'active'     => $newState,
            'updated_by' => $actorId,
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ]);
        $this->audit->record($actorId, 'certificate.type_toggled', 'certificate_type', $id, ['active' => (bool) $newState]);
    }

    public function requestCertificate(int $userId, int $citizenId, int $typeId, string $purpose): int
    {
        $linked = $this->db->table('cims_portal_links')->where(['user_id' => $userId, 'citizen_id' => $citizenId, 'link_status' => 'active'])->countAllResults() === 1;
        $type = $this->db->table('cims_certificate_types')->where(['id' => $typeId, 'active' => 1])->get()->getRowArray();
        $purpose = trim($purpose);
        if (! $linked || $type === null || $purpose === '' || mb_strlen($purpose) > 250) {
            throw new InvalidArgumentException('Choose an approved certificate and enter a purpose from a linked citizen account.');
        }
        $this->db->table('cims_certificate_requests')->insert([
            'request_no' => $this->numbers->next('certificate_request', 'CRQ'), 'certificate_type_id' => $typeId,
            'citizen_id' => $citizenId, 'user_id' => $userId, 'purpose' => $purpose, 'status' => 'pending',
            'created_at' => gmdate('Y-m-d H:i:s'),
        ]);
        $id = (int) $this->db->insertID();
        $this->notifications->queueEmail($userId, 'certificate.request_received', 'Certificate request received', 'Your certificate request has been received. Sign in to the citizen portal to view its status.');
        $this->audit->record($userId, 'certificate.requested', 'certificate_request', $id, ['certificate_type_id' => $typeId]);
        return $id;
    }

    public function certificateRequests(?int $userId = null, ?string $status = null): array
    {
        $builder = $this->db->table('cims_certificate_requests r')->select('r.*, t.title AS certificate_title, t.issuing_office, c.cid, c.first_name, c.last_name, u.fullname AS requester_name')
            ->join('cims_certificate_types t', 't.id = r.certificate_type_id')->join('cims_citizens c', 'c.id = r.citizen_id')->join('users u', 'u.id = r.user_id')
            ->orderBy('r.created_at', 'DESC');
        if ($userId !== null) {
            $builder->where('r.user_id', $userId);
        }
        if ($status !== null) {
            $builder->where('r.status', $status);
        }
        return $builder->limit(250)->get()->getResultArray();
    }

    public function reviewCertificate(int $requestId, int $actorId, bool $approve, string $note): void
    {
        if (mb_strlen(trim($note)) < 5 || mb_strlen($note) > 500) {
            throw new InvalidArgumentException('Enter a review note between 5 and 500 characters.');
        }
        $request = $this->db->table('cims_certificate_requests')->where(['id' => $requestId, 'status' => 'pending'])->get()->getRowArray();
        if ($request === null || (int) $request['user_id'] === $actorId) {
            throw new DomainException('A different authorized officer must review this pending request.');
        }
        $this->db->table('cims_certificate_requests')->where('id', $requestId)->where('status', 'pending')->update([
            'status' => $approve ? 'approved' : 'rejected', 'reviewed_by' => $actorId, 'review_note' => trim($note),
            'reviewed_at' => gmdate('Y-m-d H:i:s'), 'updated_at' => gmdate('Y-m-d H:i:s'),
        ]);
        $this->notifications->queueEmail((int) $request['user_id'], 'certificate.request_decision', 'Certificate request update', 'Your certificate request has been reviewed. Sign in to the citizen portal to view its status.');
        $this->audit->record($actorId, 'certificate.request_' . ($approve ? 'approved' : 'rejected'), 'certificate_request', $requestId);
    }

    public function issueCertificate(int $requestId, int $actorId): int
    {
        $this->db->transBegin();
        $path = null;
        try {
            $this->lockRow('cims_certificate_requests', $requestId);
            $request = $this->db->table('cims_certificate_requests')->where(['id' => $requestId, 'status' => 'approved'])->get()->getRowArray();
            if ($request === null || (int) ($request['reviewed_by'] ?? 0) === $actorId) {
                throw new DomainException('An authorized officer other than the approver must issue this certificate.');
            }
            $type = $this->db->table('cims_certificate_types')->where(['id' => $request['certificate_type_id'], 'active' => 1])->get()->getRowArray();
            $citizen = $this->db->table('cims_citizens c')->select('c.*, b.name AS barangay')
                ->join('cims_citizen_addresses ca', 'ca.citizen_id = c.id AND ca.is_current = 1', 'left')
                ->join('cims_addresses a', 'a.id = ca.address_id', 'left')->join('cims_barangays b', 'b.id = a.barangay_id', 'left')
                ->where(['c.id' => $request['citizen_id'], 'c.record_status' => 'active'])->get()->getRowArray();
            if ($type === null || $citizen === null) {
                throw new DomainException('The certificate type or citizen record is no longer active.');
            }
            $certificateNo = $this->numbers->next('certificate', 'CERT');
            $token = bin2hex(random_bytes(32));
            $issuedAt = gmdate('Y-m-d H:i:s');
            $expiresAt = empty($type['validity_days']) ? null : gmdate('Y-m-d H:i:s', time() + (int) $type['validity_days'] * 86400);
            $publicBase = rtrim((string) env('CIMS_PUBLIC_BASE_URL', base_url()), '/');
            if (ENVIRONMENT === 'production' && parse_url($publicBase, PHP_URL_SCHEME) !== 'https') {
                throw new DomainException('CIMS_PUBLIC_BASE_URL must use HTTPS before certificates are issued.');
            }
            $html = $this->renderCertificate($type['template_html'], $citizen, $request, $type, $certificateNo, $issuedAt);
            $verifyUrl = $publicBase . '/cims/certificates/verify/' . $token;
            $qrSvg = \Endroid\QrCode\Builder\Builder::create()->writer(new \Endroid\QrCode\Writer\SvgWriter())->data($verifyUrl)->size(160)->margin(5)->build()->getString();
            $html .= '<p style="font-size:9pt;color:#666">Certificate verification</p><img alt="Certificate verification QR code" width="120" height="120" src="data:image/svg+xml;base64,' . base64_encode($qrSvg) . '">';
            $options = new \Dompdf\Options();
            $options->setIsRemoteEnabled(false);
            $options->setIsPhpEnabled(false);
            $options->setChroot(WRITEPATH);
            $pdf = new \Dompdf\Dompdf($options);
            $pdf->loadHtml('<!doctype html><html><meta charset="utf-8"><style>body{font-family:DejaVu Sans,sans-serif;font-size:12pt;line-height:1.5}h1,h2{text-align:center}table{border-collapse:collapse}td,th{padding:4px}</style><body>' . $html . '</body></html>', 'UTF-8');
            $pdf->setPaper('A4', 'portrait');
            $pdf->render();
            $privateDirectory = rtrim((string) env('CIMS_PRIVATE_STORAGE_PATH', WRITEPATH . 'cims-private'), "\\/") . DIRECTORY_SEPARATOR . 'certificates';
            $privateRoot = realpath(dirname($privateDirectory));
            $publicRoot = realpath(FCPATH);
            if ($publicRoot !== false && $privateRoot !== false && str_starts_with(strtolower($privateRoot . DIRECTORY_SEPARATOR), strtolower(rtrim($publicRoot, "\\/") . DIRECTORY_SEPARATOR))) {
                throw new DomainException('Private certificate storage must be outside the public web directory.');
            }
            if (! is_dir($privateDirectory) && ! mkdir($privateDirectory, 0700, true) && ! is_dir($privateDirectory)) {
                throw new RuntimeException('Private certificate storage is unavailable.');
            }
            $key = 'cert-' . bin2hex(random_bytes(24)) . '.pdf';
            $path = $privateDirectory . DIRECTORY_SEPARATOR . $key;
            if (file_put_contents($path, $pdf->output(), LOCK_EX) === false) {
                throw new RuntimeException('Certificate PDF could not be stored.');
            }
            @chmod($path, 0600);
            $this->db->table('cims_certificates')->insert([
                'certificate_no' => $certificateNo, 'request_id' => $requestId, 'verification_token_hash' => hash('sha256', $token),
                'document_key' => 'certificates/' . $key, 'checksum' => hash_file('sha256', $path),
                'template_version' => $type['template_version'], 'issued_at' => $issuedAt, 'expires_at' => $expiresAt,
                'issued_by' => $actorId, 'created_at' => $issuedAt,
            ]);
            $certificateId = (int) $this->db->insertID();
            $this->db->table('cims_certificate_requests')->where('id', $requestId)->update(['status' => 'issued', 'issued_by' => $actorId, 'updated_at' => $issuedAt]);
            $this->notifications->queueEmail((int) $request['user_id'], 'certificate.issued', 'Certificate is ready', 'Your certificate request is ready. Sign in to the citizen portal to download the issued certificate.');
            $this->audit->record($actorId, 'certificate.issued', 'certificate', $certificateId, ['request_id' => $requestId, 'certificate_no' => $certificateNo]);
            if (! $this->db->transStatus()) {
                throw new RuntimeException('Certificate issuance could not be committed.');
            }
            $this->db->transCommit();
            return $certificateId;
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            if ($path !== null && is_file($path)) {
                @unlink($path);
            }
            throw $exception;
        }
    }

    public function certificateFile(int $certificateId, ?int $userId = null): ?array
    {
        $builder = $this->db->table('cims_certificates c')->select('c.*, r.user_id, r.citizen_id')
            ->join('cims_certificate_requests r', 'r.id = c.request_id')->where('c.id', $certificateId)
            ->where('c.revoked_at', null)->groupStart()->where('c.expires_at', null)->orWhere('c.expires_at >', gmdate('Y-m-d H:i:s'))->groupEnd();
        if ($userId !== null) {
            $builder->join('cims_portal_links l', 'l.user_id = r.user_id AND l.citizen_id = r.citizen_id AND l.link_status = "active"')
                ->where('r.user_id', $userId);
        }
        $certificate = $builder->get()->getRowArray();
        if ($certificate === null) {
            return null;
        }
        $path = $this->certificatePath($certificate['document_key']);
        if (! is_file($path) || ! hash_equals($certificate['checksum'], hash_file('sha256', $path))) {
            return null;
        }
        $certificate['absolute_path'] = $path;
        return $certificate;
    }

    public function revokeCertificate(int $certificateId, int $actorId, string $reason): void
    {
        if (mb_strlen(trim($reason)) < 5 || mb_strlen($reason) > 300) {
            throw new InvalidArgumentException('Record a revocation reason between 5 and 300 characters.');
        }
        $this->db->table('cims_certificates')->where(['id' => $certificateId, 'revoked_at' => null])->update([
            'revoked_at' => gmdate('Y-m-d H:i:s'), 'revocation_reason' => trim($reason),
        ]);
        if ($this->db->affectedRows() !== 1) {
            throw new DomainException('An active certificate was not found.');
        }
        $this->audit->record($actorId, 'certificate.revoked', 'certificate', $certificateId);
    }

    public function verifyCertificate(string $token): array
    {
        if (! filter_var(env('CIMS_CERTIFICATE_VERIFY_ENABLED', false), FILTER_VALIDATE_BOOLEAN) || preg_match('/^[a-f0-9]{64}$/', $token) !== 1) {
            return ['valid' => false, 'status' => 'invalid'];
        }
        $signingKey = (string) env('CIMS_QR_SIGNING_KEY', '');
        if (strlen($signingKey) < 32) {
            return ['valid' => false, 'status' => 'unavailable'];
        }
        $ipHash = hash_hmac('sha256', (string) service('request')->getIPAddress(), $signingKey);
        $since = gmdate('Y-m-d H:i:s', time() - 60);
        if ($this->db->table('cims_certificate_verification_logs')->where('request_ip_hash', $ipHash)->where('verified_at >=', $since)->countAllResults() >= 20) {
            return ['valid' => false, 'status' => 'rate_limited'];
        }
        $tokenHash = hash('sha256', $token);
        $certificate = $this->db->table('cims_certificates c')->select('c.id, c.certificate_no, c.revoked_at, c.expires_at, r.status, t.title')
            ->join('cims_certificate_requests r', 'r.id = c.request_id')->join('cims_certificate_types t', 't.id = r.certificate_type_id')
            ->where('c.verification_token_hash', $tokenHash)->get()->getRowArray();
        $status = $certificate === null ? 'invalid' : (! empty($certificate['revoked_at']) ? 'revoked'
            : (! empty($certificate['expires_at']) && $certificate['expires_at'] <= gmdate('Y-m-d H:i:s') ? 'expired'
                : ($certificate['status'] === 'issued' ? 'valid' : 'invalid')));
        $this->db->table('cims_certificate_verification_logs')->insert([
            'certificate_id' => $certificate['id'] ?? null, 'token_hash' => $tokenHash,
            'result' => $status, 'request_ip_hash' => $ipHash, 'verified_at' => gmdate('Y-m-d H:i:s'),
        ]);
        $result = ['valid' => $status === 'valid', 'status' => $status];
        if ($certificate !== null) {
            $result['certificate_no'] = $certificate['certificate_no'];
            $result['title'] = $certificate['title'];
        }
        return $result;
    }

    public function createAppointmentService(array $input, int $actorId): int
    {
        $code = strtolower(trim((string) ($input['service_code'] ?? '')));
        $name = trim((string) ($input['name'] ?? ''));
        $office = trim((string) ($input['office_name'] ?? ''));
        $duration = (int) ($input['duration_minutes'] ?? 30);
        $capacity = (int) ($input['default_capacity'] ?? 1);
        if (preg_match('/^[a-z0-9_-]{3,50}$/', $code) !== 1 || $name === '' || mb_strlen($name) > 150 || $office === '' || mb_strlen($office) > 150 || $duration < 5 || $duration > 480 || $capacity < 1 || $capacity > 500) {
            throw new InvalidArgumentException('Enter a valid service name, office, duration, and slot capacity.');
        }
        if ($this->db->table('cims_appointment_services')->where('service_code', $code)->countAllResults() > 0) {
            throw new InvalidArgumentException('That appointment service code already exists.');
        }
        $this->db->table('cims_appointment_services')->insert([
            'service_code' => $code, 'name' => $name, 'office_name' => $office,
            'description' => mb_substr(trim((string) ($input['description'] ?? '')), 0, 500) ?: null,
            'duration_minutes' => $duration, 'default_capacity' => $capacity,
            'active' => (int) ! empty($input['active']), 'created_by' => $actorId, 'created_at' => gmdate('Y-m-d H:i:s'),
        ]);
        $id = (int) $this->db->insertID();
        $this->audit->record($actorId, 'appointment.service_created', 'appointment_service', $id, ['service_code' => $code]);
        return $id;
    }

    public function appointmentServices(bool $activeOnly = false): array
    {
        $builder = $this->db->table('cims_appointment_services')->orderBy('office_name')->orderBy('name');
        if ($activeOnly) {
            $builder->where('active', 1);
        }
        return $builder->get()->getResultArray();
    }

    public function updateAppointmentService(int $id, array $input, int $actorId): void
    {
        $existing = $this->db->table('cims_appointment_services')->where('id', $id)->get()->getRowArray();
        if ($existing === null) {
            throw new DomainException('Appointment service not found.');
        }
        $code = strtolower(trim((string) ($input['service_code'] ?? '')));
        $name = trim((string) ($input['name'] ?? ''));
        $office = trim((string) ($input['office_name'] ?? ''));
        $duration = (int) ($input['duration_minutes'] ?? 30);
        $capacity = (int) ($input['default_capacity'] ?? 1);
        if (preg_match('/^[a-z0-9_-]{3,50}$/', $code) !== 1 || $name === '' || mb_strlen($name) > 150 || $office === '' || mb_strlen($office) > 150 || $duration < 5 || $duration > 480 || $capacity < 1 || $capacity > 500) {
            throw new InvalidArgumentException('Enter a valid service code, name, office, duration, and slot capacity.');
        }
        if ($this->db->table('cims_appointment_services')->where('service_code', $code)->where('id !=', $id)->countAllResults() > 0) {
            throw new InvalidArgumentException('That appointment service code already exists.');
        }
        $this->db->table('cims_appointment_services')->where('id', $id)->update([
            'service_code'     => $code,
            'name'             => $name,
            'office_name'      => $office,
            'description'      => mb_substr(trim((string) ($input['description'] ?? '')), 0, 500) ?: null,
            'duration_minutes' => $duration,
            'default_capacity' => $capacity,
            'active'           => (int) ! empty($input['active']),
        ]);
        $this->audit->record($actorId, 'appointment.service_updated', 'appointment_service', $id, ['service_code' => $code]);
    }

    public function toggleAppointmentService(int $id, int $actorId): void
    {
        $existing = $this->db->table('cims_appointment_services')->where('id', $id)->get()->getRowArray();
        if ($existing === null) {
            throw new DomainException('Appointment service not found.');
        }
        $newState = empty($existing['active']) ? 1 : 0;
        $this->db->table('cims_appointment_services')->where('id', $id)->update(['active' => $newState]);
        $this->audit->record($actorId, 'appointment.service_toggled', 'appointment_service', $id, ['active' => (bool) $newState]);
    }

    public function createAppointmentSlot(int $serviceId, string $startsAt, string $endsAt, int $capacity, int $actorId): int
    {
        try {
            $start = new \DateTimeImmutable($startsAt, new \DateTimeZone('Asia/Manila'));
            $end = new \DateTimeImmutable($endsAt, new \DateTimeZone('Asia/Manila'));
        } catch (\Throwable) {
            throw new InvalidArgumentException('Enter valid appointment start and end times.');
        }
        if ($start <= new \DateTimeImmutable('now', new \DateTimeZone('Asia/Manila')) || $end <= $start || ($end->getTimestamp() - $start->getTimestamp()) > 28800 || $capacity < 1 || $capacity > 500) {
            throw new InvalidArgumentException('Choose a future slot with a valid duration and capacity.');
        }
        $service = $this->db->table('cims_appointment_services')->where(['id' => $serviceId, 'active' => 1])->get()->getRowArray();
        if ($service === null) {
            throw new DomainException('An active appointment service is required.');
        }
        $this->db->table('cims_appointment_slots')->insert([
            'service_id' => $serviceId, 'starts_at' => $start->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s'),
            'ends_at' => $end->setTimezone(new \DateTimeZone('UTC'))->format('Y-m-d H:i:s'), 'capacity' => $capacity,
            'booked_count' => 0, 'status' => 'open', 'created_by' => $actorId, 'created_at' => gmdate('Y-m-d H:i:s'),
        ]);
        $id = (int) $this->db->insertID();
        $this->audit->record($actorId, 'appointment.slot_created', 'appointment_slot', $id, ['service_id' => $serviceId]);
        return $id;
    }

    public function availableSlots(): array
    {
        $slots = $this->db->table('cims_appointment_slots s')->select('s.id, s.starts_at, s.ends_at, s.capacity, s.booked_count, v.name AS service_name, v.office_name, v.description')
            ->join('cims_appointment_services v', 'v.id = s.service_id')->where(['v.active' => 1, 's.status' => 'open'])
            ->where('s.starts_at >', gmdate('Y-m-d H:i:s'))->where('s.booked_count < s.capacity', null, false)->orderBy('s.starts_at')->limit(500)->get()->getResultArray();
        return array_map([$this, 'localizeSchedule'], $slots);
    }

    public function bookAppointment(int $userId, int $citizenId, int $slotId, string $purpose = ''): int
    {
        if ($this->db->table('cims_portal_links')->where(['user_id' => $userId, 'citizen_id' => $citizenId, 'link_status' => 'active'])->countAllResults() !== 1) {
            throw new DomainException('A reviewed citizen record link is required to book an appointment.');
        }
        if (mb_strlen($purpose) > 250) {
            throw new InvalidArgumentException('Appointment purpose must be 250 characters or fewer.');
        }
        $this->db->transBegin();
        try {
            $this->lockRow('cims_appointment_slots', $slotId);
            $slot = $this->db->table('cims_appointment_slots s')->select('s.*, v.id AS active_service_id')
                ->join('cims_appointment_services v', 'v.id = s.service_id AND v.active = 1')
                ->where(['s.id' => $slotId, 's.status' => 'open'])->where('s.starts_at >', gmdate('Y-m-d H:i:s'))->get()->getRowArray();
            if ($slot === null) {
                throw new DomainException('The selected appointment time is no longer available.');
            }
            $duplicate = $this->db->table('cims_appointments')->where(['citizen_id' => $citizenId, 'slot_id' => $slotId])
                ->whereNotIn('status', ['cancelled', 'rescheduled'])->countAllResults() > 0;
            if ($duplicate) {
                throw new DomainException('This citizen already has an appointment in that time slot.');
            }
            $this->db->query('UPDATE ' . $this->table('cims_appointment_slots') . ' SET booked_count = booked_count + 1 WHERE id = ? AND status = ? AND booked_count < capacity', [$slotId, 'open']);
            if ($this->db->affectedRows() !== 1) {
                throw new DomainException('The selected appointment time has just filled.');
            }
            $token = bin2hex(random_bytes(32));
            $this->db->table('cims_appointments')->insert([
                'appointment_no' => $this->numbers->next('appointment', 'APT'), 'service_id' => $slot['service_id'], 'slot_id' => $slotId,
                'citizen_id' => $citizenId, 'user_id' => $userId, 'status' => 'booked', 'purpose' => trim($purpose) ?: null,
                'check_in_token_hash' => hash('sha256', $token), 'check_in_token_encrypted' => base64_encode(service('encrypter')->encrypt($token)),
                'booked_at' => gmdate('Y-m-d H:i:s'), 'created_at' => gmdate('Y-m-d H:i:s'),
            ]);
            $id = (int) $this->db->insertID();
            $this->history($id, 'booked', $userId, []);
            $this->notifications->queueEmail($userId, 'appointment.booked', 'Appointment booked', 'Your municipal service appointment has been booked. Sign in to the citizen portal to view its time and reference.');
            $this->audit->record($userId, 'appointment.booked', 'appointment', $id);
            if (! $this->db->transStatus()) {
                throw new RuntimeException('The appointment could not be committed.');
            }
            $this->db->transCommit();
            return $id;
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    public function appointments(?int $userId = null): array
    {
        $builder = $this->db->table('cims_appointments a')->select('a.id, a.appointment_no, a.status, a.purpose, a.booked_at, a.checked_in_at, s.starts_at, s.ends_at, v.name AS service_name, v.office_name, c.cid, c.first_name, c.last_name, u.fullname AS requester_name')
            ->join('cims_appointment_slots s', 's.id = a.slot_id')->join('cims_appointment_services v', 'v.id = a.service_id')
            ->join('cims_citizens c', 'c.id = a.citizen_id')->join('users u', 'u.id = a.user_id')->orderBy('s.starts_at', 'DESC')->limit(500);
        if ($userId !== null) {
            $builder->where('a.user_id', $userId);
        }
        return array_map([$this, 'localizeSchedule'], $builder->get()->getResultArray());
    }

    public function appointmentsForCitizen(int $citizenId, int $userId): array
    {
        $rows = $this->db->table('cims_appointments a')->select('a.id, a.appointment_no, a.status, a.purpose, a.booked_at, a.checked_in_at, s.starts_at, s.ends_at, v.name AS service_name, v.office_name')
            ->join('cims_appointment_slots s', 's.id = a.slot_id')->join('cims_appointment_services v', 'v.id = a.service_id')
            ->join('cims_portal_links l', 'l.user_id = a.user_id AND l.citizen_id = a.citizen_id AND l.link_status = "active"')
            ->where(['a.citizen_id' => $citizenId, 'a.user_id' => $userId])->orderBy('s.starts_at', 'DESC')->limit(100)->get()->getResultArray();
        return array_map([$this, 'localizeSchedule'], $rows);
    }

    public function appointmentQrsForCitizen(int $citizenId, int $userId): array
    {
        $qrs = [];
        foreach ($this->appointmentsForCitizen($citizenId, $userId) as $appointment) {
            if (! in_array($appointment['status'], ['cancelled', 'no_show', 'completed'], true)) {
                $qrs[(int) $appointment['id']] = $this->appointmentSvg((int) $appointment['id'], $userId);
            }
        }
        return $qrs;
    }

    public function certificateRequestsForCitizen(int $citizenId, int $userId): array
    {
        return $this->db->table('cims_certificate_requests r')->select('r.request_no, r.purpose, r.status, r.created_at, r.review_note, t.title')
            ->join('cims_certificate_types t', 't.id = r.certificate_type_id')
            ->join('cims_portal_links l', 'l.user_id = r.user_id AND l.citizen_id = r.citizen_id AND l.link_status = "active"')
            ->where(['r.citizen_id' => $citizenId, 'r.user_id' => $userId])->orderBy('r.created_at', 'DESC')->limit(100)->get()->getResultArray();
    }

    public function issuedCertificatesForCitizen(int $citizenId, int $userId): array
    {
        return $this->db->table('cims_certificates c')->select('c.id, c.certificate_no, c.issued_at, c.expires_at, t.title')
            ->join('cims_certificate_requests r', 'r.id = c.request_id')->join('cims_certificate_types t', 't.id = r.certificate_type_id')
            ->join('cims_portal_links l', 'l.user_id = r.user_id AND l.citizen_id = r.citizen_id AND l.link_status = "active"')
            ->where(['r.citizen_id' => $citizenId, 'r.user_id' => $userId, 'c.revoked_at' => null])
            ->groupStart()->where('c.expires_at', null)->orWhere('c.expires_at >', gmdate('Y-m-d H:i:s'))->groupEnd()
            ->orderBy('c.issued_at', 'DESC')->limit(100)->get()->getResultArray();
    }

    public function changeAppointmentStatus(int $appointmentId, int $actorId, string $status): void
    {
        $transitions = [
            'booked' => ['confirmed', 'cancelled'], 'confirmed' => ['checked_in', 'cancelled', 'no_show'],
            'checked_in' => ['served'], 'served' => ['completed'],
        ];
        $this->db->transBegin();
        try {
            $appointment = $this->db->table('cims_appointments')->where('id', $appointmentId)->get()->getRowArray();
            if ($appointment === null || ! in_array($status, $transitions[$appointment['status']] ?? [], true)) {
                throw new DomainException('This appointment status transition is not available.');
            }
            if ($status === 'checked_in' && ! empty($appointment['checked_in_at'])) {
                throw new DomainException('This appointment was already checked in.');
            }
            if ($status === 'cancelled') {
                $this->lockRow('cims_appointment_slots', (int) $appointment['slot_id']);
            }
            $now = gmdate('Y-m-d H:i:s');
            $updates = ['status' => $status, 'updated_at' => $now];
            if ($status === 'checked_in') {
                $updates['checked_in_at'] = $now;
                $updates['served_by'] = $actorId;
            }
            if ($status === 'cancelled') {
                $updates['cancelled_at'] = $now;
                $this->db->table('cims_appointment_slots')->where('id', $appointment['slot_id'])->where('booked_count >', 0)->set('booked_count', 'booked_count - 1', false)->update();
            }
            $this->db->table('cims_appointments')->where(['id' => $appointmentId, 'status' => $appointment['status']])->update($updates);
            if ($this->db->affectedRows() !== 1) {
                throw new DomainException('This appointment changed while it was being updated.');
            }
            $this->history($appointmentId, $status, $actorId, []);
            $this->audit->record($actorId, 'appointment.' . $status, 'appointment', $appointmentId);
            $this->db->transCommit();
        } catch (\Throwable $exception) {
            $this->db->transRollback();
            throw $exception;
        }
    }

    public function checkInByToken(string $token, int $actorId): void
    {
        $appointmentNo = null;
        if (str_contains($token, '|')) {
            [$appointmentNo, $token] = array_pad(explode('|', trim($token), 2), 2, '');
            if (preg_match('/^APT-[0-9]{4}-[0-9]{6}$/', $appointmentNo) !== 1) {
                throw new DomainException('Appointment check-in token is invalid.');
            }
        }
        if (preg_match('/^[a-f0-9]{64}$/', $token) !== 1) {
            throw new DomainException('Appointment check-in token is invalid.');
        }
        $appointment = $this->db->table('cims_appointments')->where('check_in_token_hash', hash('sha256', $token))->get()->getRowArray();
        if ($appointment === null || ($appointmentNo !== null && $appointment['appointment_no'] !== $appointmentNo)) {
            throw new DomainException('Appointment check-in token is invalid.');
        }
        $this->changeAppointmentStatus((int) $appointment['id'], $actorId, 'checked_in');
    }

    public function cancelOwnAppointment(int $appointmentId, int $userId): void
    {
        $appointment = $this->db->table('cims_appointments')->where(['id' => $appointmentId, 'user_id' => $userId])->get()->getRowArray();
        if ($appointment === null || ! in_array($appointment['status'], ['booked', 'confirmed'], true)) {
            throw new DomainException('This appointment cannot be cancelled.');
        }
        $slot = $this->db->table('cims_appointment_slots')->where('id', $appointment['slot_id'])->get()->getRowArray();
        if ($slot === null || $slot['starts_at'] <= gmdate('Y-m-d H:i:s')) {
            throw new DomainException('Appointments cannot be cancelled after their scheduled start.');
        }
        $this->changeAppointmentStatus($appointmentId, $userId, 'cancelled');
    }

    public function appointmentSvg(int $appointmentId, int $userId): ?string
    {
        $appointment = $this->db->table('cims_appointments')->where(['id' => $appointmentId, 'user_id' => $userId])
            ->whereNotIn('status', ['cancelled', 'no_show'])->get()->getRowArray();
        if ($appointment === null) {
            return null;
        }
        $token = service('encrypter')->decrypt(base64_decode($appointment['check_in_token_encrypted'], true));
        return \Endroid\QrCode\Builder\Builder::create()->writer(new \Endroid\QrCode\Writer\SvgWriter())
            ->data($appointment['appointment_no'] . '|' . $token)->size(220)->margin(8)->build()->getString();
    }

    private function renderCertificate(string $template, array $citizen, array $request, array $type, string $number, string $issuedAt): string
    {
        $replacements = [
            '{{citizen_name}}' => trim(implode(' ', array_filter([$citizen['first_name'], $citizen['middle_name'], $citizen['last_name'], $citizen['suffix']]))),
            '{{cid}}' => $citizen['cid'], '{{purpose}}' => $request['purpose'], '{{certificate_no}}' => $number,
            '{{issued_date}}' => date('F j, Y', strtotime($issuedAt)), '{{issuing_office}}' => $type['issuing_office'],
            '{{barangay}}' => (string) ($citizen['barangay'] ?? 'Municipality of Paete'),
        ];
        $tokens=[];
        foreach($replacements as $placeholder=>$value)$tokens[trim($placeholder,'{}')]=$value;
        $rendered=(new \App\Services\TemplateDesignerService())->render('cims.certificate.'.strtolower((string)$type['code']),$tokens,$template);
        return '<style>'.$rendered['css'].'</style>'.$rendered['html'];
    }

    private function sanitizeTemplate(string $html): string
    {
        $html = trim($html);
        if ($html === '' || mb_strlen($html) > 10000) {
            throw new InvalidArgumentException('Certificate template must contain 1 to 10,000 characters.');
        }
        preg_match_all('/\{\{[a-z_]+\}\}/', $html, $matches);
        $allowed = ['{{citizen_name}}', '{{cid}}', '{{purpose}}', '{{certificate_no}}', '{{issued_date}}', '{{issuing_office}}', '{{barangay}}'];
        if (array_diff($matches[0], $allowed) !== []) {
            throw new InvalidArgumentException('The certificate template contains an unsupported placeholder.');
        }
        $dom = new \DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?><div>' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);
        $allowedTags = ['div', 'p', 'br', 'strong', 'b', 'em', 'i', 'u', 'h1', 'h2', 'h3', 'ul', 'ol', 'li', 'table', 'thead', 'tbody', 'tr', 'th', 'td'];
        $sanitize = function (\DOMNode $node) use (&$sanitize, $allowedTags): void {
            for ($child = $node->firstChild; $child !== null;) {
                $next = $child->nextSibling;
                if ($child instanceof \DOMElement && ! in_array(strtolower($child->tagName), $allowedTags, true)) {
                    $child->parentNode?->removeChild($child);
                } else {
                    if ($child instanceof \DOMElement) {
                        while ($child->attributes->length > 0) {
                            $child->removeAttributeNode($child->attributes->item(0));
                        }
                    }
                    $sanitize($child);
                }
                $child = $next;
            }
        };
        $sanitize($dom);
        $output = '';
        foreach ($dom->documentElement?->childNodes ?? [] as $node) {
            $output .= $dom->saveHTML($node);
        }
        if (trim(strip_tags($output)) === '') {
            throw new InvalidArgumentException('Certificate template must contain text.');
        }
        return $output;
    }

    private function certificatePath(string $key): string
    {
        if (preg_match('~^certificates/cert-[a-f0-9]{48}\.pdf$~', $key) !== 1) {
            throw new DomainException('The certificate file reference is invalid.');
        }
        return rtrim((string) env('CIMS_PRIVATE_STORAGE_PATH', WRITEPATH . 'cims-private'), "\\/") . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $key);
    }

    private function history(int $appointmentId, string $event, int $actorId, array $metadata): void
    {
        $this->db->table('cims_appointment_history')->insert([
            'appointment_id' => $appointmentId, 'event_type' => $event, 'actor_id' => $actorId,
            'metadata_json' => $metadata === [] ? null : json_encode($metadata, JSON_THROW_ON_ERROR), 'event_at' => gmdate('Y-m-d H:i:s'),
        ]);
    }

    private function table(string $name): string
    {
        return $this->db->escapeIdentifiers($this->db->prefixTable($name));
    }

    private function lockRow(string $table, int $id): void
    {
        if ($this->db->DBDriver === 'MySQLi') {
            $this->db->query('SELECT id FROM ' . $this->table($table) . ' WHERE id = ? FOR UPDATE', [$id]);
        }
    }

    private function localizeSchedule(array $row): array
    {
        $zone = new \DateTimeZone('UTC');
        $local = new \DateTimeZone('Asia/Manila');
        foreach (['starts_at', 'ends_at'] as $field) {
            if (! empty($row[$field])) {
                $row[$field] = (new \DateTimeImmutable($row[$field], $zone))->setTimezone($local)->format('Y-m-d H:i:s');
            }
        }
        return $row;
    }
}
