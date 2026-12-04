<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\Files\UploadedFile;
use DomainException;
use InvalidArgumentException;

class BusinessInspectionService
{
    public const OFFICES = [
        'BPLO' => 'Business Permit & Licensing Office (BPLO)',
        'SANITATION' => 'Health / Sanitation (CHO / MHO)',
        'ENGINEERING' => 'Office of the Building Official (Engineering)',
        'ZONING' => 'Zoning / Planning Office',
        'MENRO' => 'Environment & Natural Resources (MENRO)',
        'BFP' => 'Bureau of Fire Protection (BFP)',
    ];

    public const TRIGGER_TYPES = [
        'POST_AUDIT' => 'Mandatory Post-Audit (30–90 Days)',
        'PERIODIC_RISK' => 'Risk-Based Periodic Audit',
        'COMPLAINT_ADHOC' => 'Ad-Hoc / Complaint / Tax-Mapping',
        'REINSPECTION' => 'Compliance Re-Inspection',
    ];

    public const COMPLIANCE_STATUSES = [
        'NONE' => 'Not Yet Queued',
        'QUEUED_FOR_INSPECTION' => 'Queued for Inspection',
        'INSPECTED_COMPLIANT' => 'Inspected — Compliant',
        'WITH_NOTICE_TO_COMPLY' => 'With Notice to Comply (NTC)',
        'FOR_REINSPECTION' => 'For Re-Inspection',
        'WITH_NOTICE_OF_VIOLATION' => 'With Notice of Violation (NOV)',
        'FOR_HEARING_SHOW_CAUSE' => 'For Hearing (Show Cause Order)',
        'SUSPENDED_OR_CLOSED' => 'Suspended / Closed',
        'CLEARED' => 'Cleared',
    ];

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    public function dashboardSummary(): array
    {
        $today = date('Y-m-d');
        $statusCounts = [];
        foreach (array_keys(self::COMPLIANCE_STATUSES) as $status) {
            $statusCounts[$status] = 0;
        }

        foreach ($this->db->table('business_establishments')
            ->select('compliance_status, COUNT(*) AS total')
            ->groupBy('compliance_status')
            ->get()->getResultArray() as $row) {
            $statusCounts[(string) ($row['compliance_status'] ?: 'NONE')] = (int) $row['total'];
        }

        $overdueNotices = $this->db->table('business_compliance_notices n')
            ->select('n.*, e.business_name, e.business_identification_number, e.permit_no')
            ->join('business_establishments e', 'e.id = n.establishment_id')
            ->groupStart()
                ->where('n.status', 'OVERDUE')
                ->orGroupStart()
                    ->where('n.status', 'ISSUED')
                    ->where('n.cure_deadline_date <', $today)
                ->groupEnd()
            ->groupEnd()
            ->whereIn('n.notice_type', ['NTC', 'NOV', 'SCO'])
            ->orderBy('n.cure_deadline_date', 'ASC')
            ->limit(50)
            ->get()->getResultArray();

        return [
            'status_counts' => $statusCounts,
            'active_orders' => $this->db->table('business_inspection_orders')->whereIn('status', ['QUEUED', 'IN_PROGRESS'])->countAllResults(),
            'pending_verifications' => $this->db->table('business_inspection_departments')->where('status', 'SUBMITTED')->countAllResults(),
            'overdue_count' => count($overdueNotices),
            'overdue_notices' => $overdueNotices,
            'renewal_holds' => $this->db->table('business_establishments')->where('has_renewal_hold', 1)->countAllResults(),
        ];
    }

    public function queuePostAuditEstablishments(int $actor, int $minDays = 30, int $maxDays = 90): int
    {
        $fromDate = date('Y-m-d', strtotime('-' . max(1, $maxDays) . ' days'));
        $toDate = date('Y-m-d', strtotime('-' . max(0, $minDays) . ' days'));

        $candidates = $this->db->table('business_establishments')
            ->where('permit_status', 'ACTIVE')
            ->where('date_issued >=', $fromDate)
            ->where('date_issued <=', $toDate)
            ->whereIn('compliance_status', ['NONE', 'CLEARED'])
            ->limit(100)
            ->get()->getResultArray();

        $queued = 0;
        foreach ($candidates as $est) {
            $hasActive = $this->db->table('business_inspection_orders')
                ->where('establishment_id', (int) $est['id'])
                ->whereIn('status', ['QUEUED', 'IN_PROGRESS'])
                ->countAllResults() > 0;
            if ($hasActive) {
                continue;
            }
            $this->createInspectionOrder([
                'establishment_id' => (int) $est['id'],
                'trigger_type' => 'POST_AUDIT',
                'scheduled_date' => date('Y-m-d', strtotime('+3 days')),
                'offices' => ['BPLO', 'SANITATION', 'BFP'],
                'remarks' => 'Auto-queued under RA 11032 mandatory 30–90 day post-audit rule.',
            ], $actor);
            $queued++;
        }

        return $queued;
    }

    public function queuePeriodicRiskAudits(int $actor): int
    {
        $today = date('Y-m-d');
        $candidates = $this->db->table('business_establishments')
            ->where('permit_status', 'ACTIVE')
            ->whereIn('risk_level', ['high', 'medium'])
            ->groupStart()
                ->where('next_audit_due_at <=', $today)
                ->orWhere('next_audit_due_at IS NULL', null, false)
            ->groupEnd()
            ->limit(100)
            ->get()->getResultArray();

        $queued = 0;
        foreach ($candidates as $est) {
            $hasActive = $this->db->table('business_inspection_orders')
                ->where('establishment_id', (int) $est['id'])
                ->whereIn('status', ['QUEUED', 'IN_PROGRESS'])
                ->countAllResults() > 0;
            if ($hasActive) {
                continue;
            }
            $this->createInspectionOrder([
                'establishment_id' => (int) $est['id'],
                'trigger_type' => 'PERIODIC_RISK',
                'scheduled_date' => date('Y-m-d', strtotime('+5 days')),
                'offices' => array_keys(self::OFFICES),
                'remarks' => 'Scheduled periodic audit for ' . strtoupper((string) ($est['risk_level'] ?? 'high')) . '-risk establishment.',
            ], $actor);
            $queued++;
        }

        return $queued;
    }

    public function createInspectionOrder(array $input, int $actor): int
    {
        $establishmentId = (int) ($input['establishment_id'] ?? 0);
        if ($establishmentId < 1 || $this->db->table('business_establishments')->where('id', $establishmentId)->countAllResults() === 0) {
            throw new InvalidArgumentException('Select a valid business establishment.');
        }

        $triggerType = strtoupper(trim((string) ($input['trigger_type'] ?? 'COMPLAINT_ADHOC')));
        if (! array_key_exists($triggerType, self::TRIGGER_TYPES)) {
            throw new InvalidArgumentException('Invalid inspection trigger type.');
        }

        $offices = $input['offices'] ?? array_keys(self::OFFICES);
        if (! is_array($offices) || $offices === []) {
            $offices = ['BPLO'];
        }
        $offices = array_values(array_intersect(array_map('strval', $offices), array_keys(self::OFFICES)));
        if ($offices === []) {
            $offices = ['BPLO'];
        }

        $scheduledDate = trim((string) ($input['scheduled_date'] ?? '')) ?: date('Y-m-d');
        $now = gmdate('Y-m-d H:i:s');
        $orderNo = $this->nextOrderNumber();

        $this->db->transBegin();
        try {
            $this->db->table('business_inspection_orders')->insert([
                'order_no' => $orderNo,
                'establishment_id' => $establishmentId,
                'trigger_type' => $triggerType,
                'status' => 'QUEUED',
                'scheduled_date' => $scheduledDate,
                'assigned_team_json' => json_encode($offices, JSON_THROW_ON_ERROR),
                'complaint_source' => trim((string) ($input['complaint_source'] ?? '')) ?: null,
                'remarks' => trim((string) ($input['remarks'] ?? '')) ?: null,
                'parent_order_id' => ! empty($input['parent_order_id']) ? (int) $input['parent_order_id'] : null,
                'created_by' => $actor > 0 ? $actor : null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $orderId = (int) $this->db->insertID();

            foreach ($offices as $officeCode) {
                $this->db->table('business_inspection_departments')->insert([
                    'order_id' => $orderId,
                    'office_code' => $officeCode,
                    'status' => 'PENDING',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            if ($triggerType !== 'REINSPECTION') {
                $this->db->table('business_establishments')
                    ->where('id', $establishmentId)
                    ->update(['compliance_status' => 'QUEUED_FOR_INSPECTION', 'updated_at' => $now]);
            }

            if (! $this->db->transStatus()) {
                throw new DomainException('Could not create inspection order.');
            }
            $this->db->transCommit();
            return $orderId;
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function orders(?string $status = null): array
    {
        $builder = $this->db->table('business_inspection_orders o')
            ->select('o.*, e.business_name, e.trade_name, e.business_identification_number, e.permit_no, e.barangay, e.compliance_status, e.risk_level')
            ->join('business_establishments e', 'e.id = o.establishment_id')
            ->orderBy('o.created_at', 'DESC')
            ->limit(500);
        if ($status !== null && $status !== '') {
            $builder->where('o.status', $status);
        }
        $rows = $builder->get()->getResultArray();
        if ($rows === []) {
            return [];
        }

        $orderIds = array_map(static fn (array $r): int => (int) $r['id'], $rows);
        $deptsByOrder = [];
        foreach ($this->db->table('business_inspection_departments')
            ->whereIn('order_id', $orderIds)
            ->orderBy('id', 'ASC')
            ->get()->getResultArray() as $dept) {
            $deptsByOrder[(int) $dept['order_id']][] = $dept;
        }
        foreach ($rows as &$row) {
            $row['departments'] = $deptsByOrder[(int) $row['id']] ?? [];
        }
        unset($row);

        return $rows;
    }

    public function orderDetail(int $orderId): ?array
    {
        $order = $this->db->table('business_inspection_orders o')
            ->select('o.*, e.business_name, e.trade_name, e.business_identification_number, e.permit_no, e.business_address, e.barangay, e.nature_of_business, e.first_name, e.middle_name, e.last_name, e.extension_name, e.compliance_status, e.permit_status, e.risk_level, e.raw_data_json')
            ->join('business_establishments e', 'e.id = o.establishment_id')
            ->where('o.id', $orderId)
            ->get()->getRowArray();
        if ($order === null) {
            return null;
        }

        $departments = $this->db->table('business_inspection_departments')
            ->where('order_id', $orderId)
            ->orderBy('id', 'ASC')
            ->get()->getResultArray();
        $deptIds = array_map(static fn (array $d): int => (int) $d['id'], $departments);
        $findingsByDept = [];
        if ($deptIds !== []) {
            foreach ($this->db->table('business_inspection_findings')
                ->whereIn('department_inspection_id', $deptIds)
                ->orderBy('id', 'ASC')
                ->get()->getResultArray() as $finding) {
                $findingsByDept[(int) $finding['department_inspection_id']][] = $finding;
            }
        }
        foreach ($departments as &$dept) {
            $dept['findings'] = $findingsByDept[(int) $dept['id']] ?? [];
        }
        unset($dept);

        $order['departments'] = $departments;
        $order['notices'] = $this->db->table('business_compliance_notices')
            ->where('inspection_order_id', $orderId)
            ->orderBy('created_at', 'DESC')
            ->get()->getResultArray();

        return $order;
    }

    public function departmentDetail(int $deptId): ?array
    {
        $dept = $this->db->table('business_inspection_departments d')
            ->select('d.*, o.order_no, o.establishment_id, o.scheduled_date, o.trigger_type, e.business_name, e.trade_name, e.business_identification_number, e.permit_no, e.business_address, e.nature_of_business, e.raw_data_json')
            ->join('business_inspection_orders o', 'o.id = d.order_id')
            ->join('business_establishments e', 'e.id = o.establishment_id')
            ->where('d.id', $deptId)
            ->get()->getRowArray();
        if ($dept === null) {
            return null;
        }
        $dept['findings'] = $this->db->table('business_inspection_findings')
            ->where('department_inspection_id', $deptId)
            ->orderBy('id', 'ASC')
            ->get()->getResultArray();

        return $dept;
    }

    public function submitDepartmentFindings(int $deptId, array $input, array $photos, int $actor): void
    {
        $dept = $this->departmentDetail($deptId);
        if ($dept === null) {
            throw new DomainException('Department inspection record not found.');
        }
        if ($dept['status'] === 'VERIFIED') {
            throw new DomainException('This department assessment is already verified and locked.');
        }

        $overall = strtoupper(trim((string) ($input['overall_result'] ?? 'COMPLIANT')));
        if (! in_array($overall, ['COMPLIANT', 'NON_COMPLIANT'], true)) {
            throw new InvalidArgumentException('Choose Compliant or Non-Compliant.');
        }

        $items = $input['checklist_item'] ?? [];
        $results = $input['result'] ?? [];
        $codes = $input['violation_code'] ?? [];
        $ordinances = $input['ordinance_reference'] ?? [];
        $descriptions = $input['finding_description'] ?? [];
        $latitudes = $input['latitude'] ?? [];
        $longitudes = $input['longitude'] ?? [];

        $inspectorSigPath = $this->saveSignatureDataUri((string) ($input['inspector_signature'] ?? ''), 'insp_' . $deptId);
        $repSigPath = $this->saveSignatureDataUri((string) ($input['rep_signature'] ?? ''), 'rep_' . $deptId);
        $now = gmdate('Y-m-d H:i:s');

        $this->db->transBegin();
        try {
            $this->db->table('business_inspection_findings')->where('department_inspection_id', $deptId)->delete();

            if (is_array($items)) {
                foreach ($items as $idx => $itemLabel) {
                    $label = trim((string) $itemLabel);
                    if ($label === '') {
                        continue;
                    }
                    $res = strtoupper(trim((string) ($results[$idx] ?? 'PASSED')));
                    if (! in_array($res, ['PASSED', 'FAILED', 'NA'], true)) {
                        $res = 'PASSED';
                    }
                    if ($res === 'FAILED') {
                        $overall = 'NON_COMPLIANT';
                    }

                    $photoPath = null;
                    if (isset($photos[$idx]) && $photos[$idx] instanceof UploadedFile && $photos[$idx]->isValid() && ! $photos[$idx]->hasMoved()) {
                        $photoPath = $this->storePhoto($photos[$idx], $deptId);
                    }

                    $lat = isset($latitudes[$idx]) && is_numeric($latitudes[$idx]) ? (string) $latitudes[$idx] : null;
                    $lng = isset($longitudes[$idx]) && is_numeric($longitudes[$idx]) ? (string) $longitudes[$idx] : null;

                    $this->db->table('business_inspection_findings')->insert([
                        'department_inspection_id' => $deptId,
                        'checklist_item' => mb_substr($label, 0, 255),
                        'result' => $res,
                        'violation_code' => trim((string) ($codes[$idx] ?? '')) ?: null,
                        'ordinance_reference' => trim((string) ($ordinances[$idx] ?? '')) ?: null,
                        'finding_description' => trim((string) ($descriptions[$idx] ?? '')) ?: null,
                        'photo_path' => $photoPath,
                        'latitude' => $lat,
                        'longitude' => $lng,
                        'created_at' => $now,
                    ]);
                }
            }

            $update = [
                'inspector_user_id' => $actor > 0 ? $actor : $dept['inspector_user_id'],
                'status' => 'SUBMITTED',
                'overall_result' => $overall,
                'actual_line_of_business' => trim((string) ($input['actual_line_of_business'] ?? '')) ?: null,
                'actual_floor_area' => is_numeric($input['actual_floor_area'] ?? null) ? (string) $input['actual_floor_area'] : null,
                'actual_employees' => is_numeric($input['actual_employees'] ?? null) ? (int) $input['actual_employees'] : null,
                'remarks' => trim((string) ($input['remarks'] ?? '')) ?: null,
                'rep_name' => trim((string) ($input['rep_name'] ?? '')) ?: null,
                'submitted_at' => $now,
                'updated_at' => $now,
            ];
            if ($inspectorSigPath !== null) {
                $update['inspector_signature_path'] = $inspectorSigPath;
            }
            if ($repSigPath !== null) {
                $update['rep_signature_path'] = $repSigPath;
            }

            $this->db->table('business_inspection_departments')->where('id', $deptId)->update($update);
            $this->db->table('business_inspection_orders')
                ->where('id', (int) $dept['order_id'])
                ->where('status', 'QUEUED')
                ->update(['status' => 'IN_PROGRESS', 'updated_at' => $now]);

            if (! $this->db->transStatus()) {
                throw new DomainException('Could not save inspection findings.');
            }
            $this->db->transCommit();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function verifyDepartmentFindings(int $deptId, int $actor): array
    {
        $dept = $this->departmentDetail($deptId);
        if ($dept === null) {
            throw new DomainException('Department inspection record not found.');
        }
        if ($dept['status'] === 'PENDING') {
            throw new DomainException('Field inspector findings must be submitted before department head verification.');
        }
        if ($dept['status'] === 'VERIFIED') {
            throw new DomainException('This department assessment is already verified.');
        }

        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('business_inspection_departments')->where('id', $deptId)->update([
            'status' => 'VERIFIED',
            'verified_by' => $actor > 0 ? $actor : null,
            'verified_at' => $now,
            'updated_at' => $now,
        ]);

        $orderId = (int) $dept['order_id'];
        $allDepts = $this->db->table('business_inspection_departments')->where('order_id', $orderId)->get()->getResultArray();
        $allVerified = true;
        $hasNonCompliant = false;
        foreach ($allDepts as $d) {
            if ($d['status'] !== 'VERIFIED') {
                $allVerified = false;
            }
            if ($d['overall_result'] === 'NON_COMPLIANT') {
                $hasNonCompliant = true;
            }
        }

        if ($allVerified) {
            $this->db->table('business_inspection_orders')->where('id', $orderId)->update([
                'status' => 'COMPLETED',
                'updated_at' => $now,
            ]);
            $est = $this->db->table('business_establishments')->where('id', (int) $dept['establishment_id'])->get()->getRowArray();
            $risk = (string) ($est['risk_level'] ?? 'low');
            $nextAudit = match ($risk) {
                'high' => date('Y-m-d', strtotime('+3 months')),
                'medium' => date('Y-m-d', strtotime('+6 months')),
                default => date('Y-m-d', strtotime('+1 year')),
            };

            $estUpdate = [
                'last_inspected_at' => $now,
                'next_audit_due_at' => $nextAudit,
                'updated_at' => $now,
            ];
            if (! $hasNonCompliant) {
                $estUpdate['compliance_status'] = 'INSPECTED_COMPLIANT';
            }
            $this->db->table('business_establishments')->where('id', (int) $dept['establishment_id'])->update($estUpdate);
        }

        return [
            'order_completed' => $allVerified,
            'has_non_compliant' => $hasNonCompliant,
            'order_id' => $orderId,
            'establishment_id' => (int) $dept['establishment_id'],
        ];
    }

    private function nextOrderNumber(): string
    {
        $year = date('Y');
        $prefix = 'IO-' . $year . '-';
        $max = 0;
        foreach ($this->db->table('business_inspection_orders')->select('order_no')->like('order_no', $prefix, 'after')->get()->getResultArray() as $row) {
            if (preg_match('/^IO-\d{4}-(\d+)$/', (string) $row['order_no'], $m) === 1) {
                $max = max($max, (int) $m[1]);
            }
        }
        return $prefix . str_pad((string) ($max + 1), 5, '0', STR_PAD_LEFT);
    }

    private function storePhoto(UploadedFile $file, int $deptId): string
    {
        $mime = (string) $file->getMimeType();
        if (! in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            throw new InvalidArgumentException('Inspection photos must be JPG, PNG, or WEBP.');
        }
        if ($file->getSize() > 8 * 1024 * 1024) {
            throw new InvalidArgumentException('Inspection photo exceeds 8 MB limit.');
        }
        $dir = WRITEPATH . 'business-permits-inspections' . DIRECTORY_SEPARATOR . 'photos';
        if (! is_dir($dir)) {
            mkdir($dir, 0750, true);
        }
        $ext = $mime === 'image/png' ? 'png' : ($mime === 'image/webp' ? 'webp' : 'jpg');
        $name = 'dept_' . $deptId . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
        $file->move($dir, $name, true);
        return 'photos/' . $name;
    }

    private function saveSignatureDataUri(string $dataUri, string $prefix): ?string
    {
        $dataUri = trim($dataUri);
        if ($dataUri === '' || ! str_starts_with($dataUri, 'data:image/png;base64,')) {
            return null;
        }
        $raw = base64_decode(substr($dataUri, strlen('data:image/png;base64,')), true);
        if ($raw === false || strlen($raw) < 64 || strlen($raw) > 512 * 1024) {
            return null;
        }
        $dir = WRITEPATH . 'business-permits-inspections' . DIRECTORY_SEPARATOR . 'signatures';
        if (! is_dir($dir)) {
            mkdir($dir, 0750, true);
        }
        $name = $prefix . '_' . bin2hex(random_bytes(6)) . '.png';
        file_put_contents($dir . DIRECTORY_SEPARATOR . $name, $raw);
        return 'signatures/' . $name;
    }
}
