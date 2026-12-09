<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\Files\UploadedFile;
use DomainException;
use InvalidArgumentException;
use RuntimeException;

class PublicMarketService
{
    public function __construct(private ?BaseConnection $db = null) { $this->db ??= db_connect(); }

    public function settings(): array
    {
        $defaults = [
            'market_name' => 'Paete Public Market',
            'market_address' => 'Paete, Laguna',
            'office_name' => 'Office of the Public Market Administrator',
            'market_administrator' => 'Public Market Administrator',
            'signatory_title' => 'Market Administrator',
            'currency_symbol' => '₱',
            'default_monthly_rent' => '0.00',
            'default_lease_term_months' => '12',
            'lease_expiry_notice_days' => '30',
            'document_max_mb' => (string) min(50, max(1, (int) env('PUBLIC_MARKET_DOCUMENT_MAX_MB', 10))),
            'allow_open_ended_leases' => '1',
            'default_lease_terms' => 'Lessee shall comply with all municipal public market ordinances, sanitation rules, and timely monthly stall rental payments.',
        ];
        if (! $this->db->tableExists('market_settings')) {
            return $defaults;
        }
        foreach ($this->db->table('market_settings')->get()->getResultArray() as $row) {
            $defaults[(string) $row['setting_key']] = (string) ($row['setting_value'] ?? '');
        }
        return $defaults;
    }

    public function saveSettings(array $data, int $actorId): void
    {
        if (! $this->db->tableExists('market_settings')) {
            throw new RuntimeException('Market settings table is unavailable. Run database migrations first.');
        }
        $marketName = trim((string) ($data['market_name'] ?? ''));
        if ($marketName === '' || mb_strlen($marketName) > 150) {
            throw new InvalidArgumentException('Enter a market name up to 150 characters.');
        }
        $currency = trim((string) ($data['currency_symbol'] ?? '₱'));
        if ($currency === '' || mb_strlen($currency) > 10) {
            throw new InvalidArgumentException('Enter a currency symbol up to 10 characters.');
        }
        $defaultRent = $data['default_monthly_rent'] ?? '0';
        if (! is_numeric($defaultRent) || (float) $defaultRent < 0) {
            throw new InvalidArgumentException('Default monthly rent must be zero or greater.');
        }
        $termMonths = filter_var($data['default_lease_term_months'] ?? '12', FILTER_VALIDATE_INT);
        if ($termMonths === false || $termMonths < 0 || $termMonths > 120) {
            throw new InvalidArgumentException('Default lease term must be between 0 and 120 months.');
        }
        $noticeDays = filter_var($data['lease_expiry_notice_days'] ?? '30', FILTER_VALIDATE_INT);
        if ($noticeDays === false || $noticeDays < 1 || $noticeDays > 365) {
            throw new InvalidArgumentException('Lease expiry notice window must be between 1 and 365 days.');
        }
        $maxMb = filter_var($data['document_max_mb'] ?? '10', FILTER_VALIDATE_INT);
        if ($maxMb === false || $maxMb < 1 || $maxMb > 50) {
            throw new InvalidArgumentException('Maximum document size must be between 1 and 50 MB.');
        }

        $values = [
            'market_name' => $marketName,
            'market_address' => mb_substr(trim((string) ($data['market_address'] ?? '')), 0, 255),
            'office_name' => mb_substr(trim((string) ($data['office_name'] ?? '')), 0, 180),
            'market_administrator' => mb_substr(trim((string) ($data['market_administrator'] ?? '')), 0, 150),
            'signatory_title' => mb_substr(trim((string) ($data['signatory_title'] ?? '')), 0, 120),
            'currency_symbol' => $currency,
            'default_monthly_rent' => number_format((float) $defaultRent, 2, '.', ''),
            'default_lease_term_months' => (string) $termMonths,
            'lease_expiry_notice_days' => (string) $noticeDays,
            'document_max_mb' => (string) $maxMb,
            'allow_open_ended_leases' => isset($data['allow_open_ended_leases']) ? '1' : '0',
            'default_lease_terms' => mb_substr(trim((string) ($data['default_lease_terms'] ?? '')), 0, 2000),
        ];

        $now = gmdate('Y-m-d H:i:s');
        foreach ($values as $key => $value) {
            $exists = $this->db->table('market_settings')->where('setting_key', $key)->countAllResults() === 1;
            if ($exists) {
                $this->db->table('market_settings')->where('setting_key', $key)->update(['setting_value' => $value, 'updated_at' => $now]);
            } else {
                $this->db->table('market_settings')->insert(['setting_key' => $key, 'setting_value' => $value, 'updated_at' => $now]);
            }
        }
        $this->audit($actorId, 'settings.updated', 'settings', null);
    }

    public function dashboard(): array
    {
        $settings = $this->settings();
        $noticeDays = max(1, (int) ($settings['lease_expiry_notice_days'] ?? 30));
        return [
            'sections' => $this->db->table('market_sections')->where('active', 1)->countAllResults(),
            'stalls' => $this->db->table('market_stalls')->countAllResults(),
            'occupied' => $this->db->table('market_assignments')->where('active_stall', 1)->countAllResults(),
            'tenants' => $this->db->table('market_tenants')->where('active', 1)->countAllResults(),
            'expiring' => $this->db->table('market_assignments')->where('active_stall', 1)->where('lease_end IS NOT NULL', null, false)->where('lease_end <=', date('Y-m-d', strtotime('+' . $noticeDays . ' days')))->countAllResults(),
            'notice_days' => $noticeDays,
        ];
    }

    public function sections(): array
    {
        return $this->db->table('market_sections s')->select('s.*, COUNT(st.id) AS stall_count')
            ->join('market_stalls st', 'st.section_id = s.id', 'left')->groupBy('s.id')->orderBy('s.name')->get()->getResultArray();
    }

    public function saveSection(array $data, int $actorId, int $id = 0): int
    {
        $name = trim((string) ($data['name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 120) throw new InvalidArgumentException('Enter a section name up to 120 characters.');
        $payload = ['name' => $name, 'description' => trim((string) ($data['description'] ?? '')) ?: null, 'active' => isset($data['active']) ? 1 : 0, 'updated_at' => gmdate('Y-m-d H:i:s')];
        if ($id > 0) { $this->requireRow('market_sections', $id); $this->db->table('market_sections')->where('id', $id)->update($payload); $this->audit($actorId, 'section.updated', 'section', $id); return $id; }
        $payload['created_at'] = gmdate('Y-m-d H:i:s'); $this->db->table('market_sections')->insert($payload); $newId = (int) $this->db->insertID(); $this->audit($actorId, 'section.created', 'section', $newId); return $newId;
    }

    public function stalls(): array
    {
        return $this->db->table('market_stalls st')->select('st.*, s.name AS section_name, t.display_name AS tenant_name, a.id AS assignment_id, a.lease_end')
            ->join('market_sections s', 's.id = st.section_id')->join('market_assignments a', 'a.stall_id = st.id AND a.active_stall = 1', 'left')
            ->join('market_tenants t', 't.id = a.tenant_id', 'left')->orderBy('s.name')->orderBy('st.stall_number')->get()->getResultArray();
    }

    public function saveStall(array $data, int $actorId, int $id = 0): int
    {
        $section = (int) ($data['section_id'] ?? 0); $number = trim((string) ($data['stall_number'] ?? ''));
        $sectionValid = $this->db->table('market_sections')->where(['id' => $section, 'active' => 1])->countAllResults() === 1;
        if (! $sectionValid && ($id < 1 || $this->db->table('market_stalls')->where(['id' => $id, 'section_id' => $section])->countAllResults() !== 1)) throw new InvalidArgumentException('Choose an active section.');
        if ($number === '' || mb_strlen($number) > 60) throw new InvalidArgumentException('Enter a stall number up to 60 characters.');
        $area = trim((string) ($data['area_sqm'] ?? ''));
        if ($area !== '' && (! is_numeric($area) || (float) $area <= 0)) throw new InvalidArgumentException('Stall area must be a positive number.');
        $payload = ['section_id' => $section, 'stall_number' => $number, 'stall_type' => trim((string) ($data['stall_type'] ?? '')) ?: null, 'area_sqm' => $area === '' ? null : (float) $area, 'updated_at' => gmdate('Y-m-d H:i:s')];
        if ($id > 0) {
            $this->requireRow('market_stalls', $id);
            $current = $this->db->table('market_stalls')->select('section_id')->where('id', $id)->get()->getRowArray();
            if ((int) $current['section_id'] !== $section && $this->db->table('market_assignments')->where('stall_id', $id)->countAllResults() > 0) throw new DomainException('A stall with assignment history cannot be moved to another section.');
            $this->db->table('market_stalls')->where('id', $id)->update($payload); $this->audit($actorId, 'stall.updated', 'stall', $id); return $id;
        }
        $payload['created_at'] = gmdate('Y-m-d H:i:s'); $this->db->table('market_stalls')->insert($payload); $newId = (int) $this->db->insertID(); $this->audit($actorId, 'stall.created', 'stall', $newId); return $newId;
    }

    public function tenants(string $query = ''): array
    {
        $builder = $this->db->table('market_tenants t')->select('t.*, c.cid, c.first_name, c.last_name')
            ->join('cims_citizens c', 'c.id = t.citizen_id', 'left')->orderBy('t.display_name');
        if ($query !== '') $builder->groupStart()->like('t.display_name', $query)->orLike('t.business_name', $query)->orLike('t.contact_number', $query)->orLike('c.cid', $query)->groupEnd();
        return $builder->get()->getResultArray();
    }

    public function saveTenant(array $data, int $actorId, int $id = 0): int
    {
        $name = trim((string) ($data['display_name'] ?? '')); $type = (string) ($data['tenant_type'] ?? 'individual');
        if ($name === '' || mb_strlen($name) > 180 || ! in_array($type, ['individual', 'business'], true)) throw new InvalidArgumentException('Enter a valid tenant name and type.');
        $citizen = (int) ($data['citizen_id'] ?? 0) ?: null;
        if ($citizen !== null && $this->db->table('cims_citizens')->where(['id' => $citizen, 'record_status' => 'active'])->countAllResults() !== 1) throw new InvalidArgumentException('Choose an active CIMS citizen.');
        $payload = ['citizen_id' => $citizen, 'tenant_type' => $type, 'display_name' => $name, 'business_name' => trim((string) ($data['business_name'] ?? '')) ?: null,
            'contact_number' => trim((string) ($data['contact_number'] ?? '')) ?: null, 'email' => trim((string) ($data['email'] ?? '')) ?: null,
            'address' => trim((string) ($data['address'] ?? '')) ?: null, 'active' => isset($data['active']) ? 1 : 0, 'updated_at' => gmdate('Y-m-d H:i:s')];
        if ($id > 0) { $this->requireRow('market_tenants', $id); $this->db->table('market_tenants')->where('id', $id)->update($payload); $this->audit($actorId, 'tenant.updated', 'tenant', $id); return $id; }
        $payload['created_at'] = gmdate('Y-m-d H:i:s'); $this->db->table('market_tenants')->insert($payload); $newId = (int) $this->db->insertID(); $this->audit($actorId, 'tenant.created', 'tenant', $newId); return $newId;
    }

    public function citizens(): array
    {
        return $this->db->table('cims_citizens')->select('id, cid, first_name, middle_name, last_name')->where('record_status', 'active')->orderBy('last_name')->orderBy('first_name')->get()->getResultArray();
    }

    public function assignments(string $query = ''): array
    {
        $builder = $this->db->table('market_assignments a')->select('a.*, st.stall_number, s.name AS section_name, t.display_name AS tenant_name, t.business_name')
            ->join('market_stalls st', 'st.id = a.stall_id')->join('market_sections s', 's.id = st.section_id')->join('market_tenants t', 't.id = a.tenant_id')
            ->orderBy('a.active_stall', 'DESC')->orderBy('a.lease_start', 'DESC');
        if ($query !== '') $builder->groupStart()->like('st.stall_number', $query)->orLike('s.name', $query)->orLike('t.display_name', $query)->orLike('t.business_name', $query)->groupEnd();
        return $builder->get()->getResultArray();
    }

    public function saveAssignment(array $data, int $actorId): int
    {
        $settings = $this->settings();
        $stall = (int) ($data['stall_id'] ?? 0); $tenant = (int) ($data['tenant_id'] ?? 0);
        $start = trim((string) ($data['lease_start'] ?? '')); $end = trim((string) ($data['lease_end'] ?? ''));
        $rent = $data['monthly_rent'] ?? '';
        if (($settings['allow_open_ended_leases'] ?? '1') !== '1' && $end === '') throw new InvalidArgumentException('A lease end date is required by Market Settings.');
        if (! $this->validDate($start) || ($end !== '' && (! $this->validDate($end) || $end < $start))) throw new InvalidArgumentException('Enter valid lease dates; the end date must be on or after the start date.');
        if (! is_numeric($rent) || (float) $rent < 0) throw new InvalidArgumentException('Enter a non-negative monthly rent.');
        if ($this->db->table('market_tenants')->where(['id' => $tenant, 'active' => 1])->countAllResults() !== 1 || $this->db->table('market_stalls')->where('id', $stall)->countAllResults() !== 1) throw new InvalidArgumentException('Choose an active tenant and a valid stall.');
        $this->db->transBegin();
        try {
            $this->db->query('SELECT id FROM market_stalls WHERE id = ? FOR UPDATE', [$stall]);
            if ($this->db->table('market_assignments')->where(['stall_id' => $stall, 'active_stall' => 1])->countAllResults() > 0) throw new DomainException('This stall already has an active assignment. End it before assigning the stall again.');
            $now = gmdate('Y-m-d H:i:s');
            $this->db->table('market_assignments')->insert(['stall_id' => $stall, 'tenant_id' => $tenant, 'lease_start' => $start, 'lease_end' => $end ?: null, 'monthly_rent' => (float) $rent,
                'terms' => trim((string) ($data['terms'] ?? '')) ?: null, 'status' => 'active', 'active_stall' => 1, 'created_by' => $actorId, 'created_at' => $now]);
            $id = (int) $this->db->insertID();
            $this->db->table('market_stalls')->where('id', $stall)->update(['status' => 'occupied', 'updated_at' => $now]);
            $this->audit($actorId, 'assignment.created', 'assignment', $id);
            if ($this->db->transStatus() === false) throw new RuntimeException('Assignment could not be saved.');
            $this->db->transCommit(); return $id;
        } catch (\Throwable $e) { $this->db->transRollback(); throw $e; }
    }

    public function endAssignment(int $id, int $actorId): void
    {
        $this->db->transBegin();
        try {
            $assignment = $this->db->query('SELECT * FROM market_assignments WHERE id = ? FOR UPDATE', [$id])->getRowArray();
            if ($assignment === null || (int) $assignment['active_stall'] !== 1) throw new DomainException('Active assignment not found.');
            $now = gmdate('Y-m-d H:i:s');
            $this->db->table('market_assignments')->where('id', $id)->update(['status' => 'ended', 'active_stall' => null, 'ended_at' => $now, 'updated_at' => $now]);
            $this->db->table('market_stalls')->where('id', $assignment['stall_id'])->update(['status' => 'available', 'updated_at' => $now]);
            $this->audit($actorId, 'assignment.ended', 'assignment', $id);
            if ($this->db->transStatus() === false) throw new RuntimeException('Assignment could not be ended.');
            $this->db->transCommit();
        } catch (\Throwable $e) { $this->db->transRollback(); throw $e; }
    }

    public function documents(int $assignmentId): array
    {
        return $this->db->table('market_documents')->where('assignment_id', $assignmentId)->orderBy('created_at', 'DESC')->get()->getResultArray();
    }

    public function storeDocument(int $assignmentId, int $actorId, UploadedFile $file, string $type): int
    {
        if (! in_array($type, ['lease', 'permit', 'other'], true)) throw new InvalidArgumentException('Choose a valid document type.');
        if (! $file->isValid() || $file->hasMoved()) throw new InvalidArgumentException('Choose a valid document to upload.');
        $settings = $this->settings();
        $maximum = min(50, max(1, (int) ($settings['document_max_mb'] ?? env('PUBLIC_MARKET_DOCUMENT_MAX_MB', 10)))) * 1024 * 1024;
        if ($file->getSize() < 1 || $file->getSize() > $maximum) throw new InvalidArgumentException('The selected file is empty or exceeds the configured size limit.');
        if ($this->db->table('market_assignments')->where('id', $assignmentId)->countAllResults() !== 1) throw new DomainException('Assignment not found.');
        $tmp = $file->getTempName(); $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($tmp) ?: '';
        $signatures = ['application/pdf' => static fn ($b) => str_starts_with($b, '%PDF-'), 'image/jpeg' => static fn ($b) => str_starts_with($b, "\xFF\xD8\xFF"), 'image/png' => static fn ($b) => str_starts_with($b, "\x89PNG\r\n\x1A\n")];
        $head = file_get_contents($tmp, false, null, 0, 16) ?: '';
        if (! isset($signatures[$mime]) || ! $signatures[$mime]($head)) throw new InvalidArgumentException('Upload a PDF, JPEG, or PNG file with a matching file signature.');
        $directory = $this->documentDirectory();
        if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) throw new RuntimeException('Private document storage is unavailable.');
        $public = realpath(FCPATH); $resolvedDirectory = realpath($directory);
        if ($public !== false && $resolvedDirectory !== false && str_starts_with(strtolower(rtrim($resolvedDirectory, "\\/") . DIRECTORY_SEPARATOR), strtolower(rtrim($public, "\\/") . DIRECTORY_SEPARATOR))) throw new DomainException('Public Market documents must be stored outside the public web directory.');
        @chmod($directory, 0700);
        $key = bin2hex(random_bytes(24)) . '.' . match ($mime) { 'application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png' };
        $file->move($directory, $key, false); $path = $directory . DIRECTORY_SEPARATOR . $key; @chmod($path, 0600);
        try {
            $this->db->table('market_documents')->insert(['assignment_id' => $assignmentId, 'document_type' => $type, 'original_name' => mb_substr(basename($file->getClientName()), 0, 180), 'storage_key' => $key,
                'mime_type' => $mime, 'file_size' => filesize($path), 'checksum' => hash_file('sha256', $path), 'uploaded_by' => $actorId, 'created_at' => gmdate('Y-m-d H:i:s')]);
            $id = (int) $this->db->insertID(); $this->audit($actorId, 'document.uploaded', 'document', $id); return $id;
        } catch (\Throwable $e) { @unlink($path); throw $e; }
    }

    public function documentPath(int $id): ?array
    {
        $doc = $this->db->table('market_documents')->where('id', $id)->get()->getRowArray();
        if ($doc === null || preg_match('/^[a-f0-9]{48}\.(pdf|jpg|png)$/', $doc['storage_key']) !== 1) return null;
        $directory = $this->documentDirectory(); $path = $directory . DIRECTORY_SEPARATOR . $doc['storage_key'];
        if (! is_file($path) || ! hash_equals($doc['checksum'], hash_file('sha256', $path))) return null;
        $doc['absolute_path'] = $path; return $doc;
    }

    public function leaseAgreementData(int $assignmentId): ?array
    {
        $row = $this->db->table('market_assignments a')
            ->select('a.*, st.stall_number, st.stall_type, st.area_sqm, s.name AS section_name, t.display_name AS tenant_name, t.tenant_type, t.business_name, t.contact_number, t.email, t.address, c.cid AS citizen_cid')
            ->join('market_stalls st', 'st.id = a.stall_id')
            ->join('market_sections s', 's.id = st.section_id')
            ->join('market_tenants t', 't.id = a.tenant_id')
            ->join('cims_citizens c', 'c.id = t.citizen_id', 'left')
            ->where('a.id', $assignmentId)
            ->get()
            ->getRowArray();
        if ($row === null) {
            return null;
        }
        return ['assignment' => $row, 'settings' => $this->settings()];
    }

    public function recordAudit(int $actor, string $action, string $subject, ?int $id): void { $this->audit($actor, $action, $subject, $id); }
    private function audit(int $actor, string $action, string $subject, ?int $id): void { $this->db->table('market_audit_logs')->insert(['actor_id' => $actor ?: null, 'action' => $action, 'subject_type' => $subject, 'subject_id' => $id, 'created_at' => gmdate('Y-m-d H:i:s')]); }
    private function requireRow(string $table, int $id): void { if ($this->db->table($table)->where('id', $id)->countAllResults() !== 1) throw new DomainException('Record not found.'); }
    private function validDate(string $date): bool { $d = \DateTimeImmutable::createFromFormat('!Y-m-d', $date); return $d !== false && $d->format('Y-m-d') === $date; }
    private function documentDirectory(): string { $configured = trim((string) env('PUBLIC_MARKET_PRIVATE_STORAGE_PATH', '')); return rtrim($configured !== '' ? $configured : WRITEPATH . 'public-market-private', "\\/"); }
}
