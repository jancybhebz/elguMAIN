<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\Files\UploadedFile;
use DomainException;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Writer\PngWriter;
use InvalidArgumentException;
use RuntimeException;

class BusinessComplianceNoticeService
{
    public const NOTICE_TYPES = [
        'INSPECTION_REPORT' => ['label' => 'Inspection Findings Report', 'prefix' => 'IFR', 'default_days' => 0],
        'NTC' => ['label' => 'Notice to Comply (1st Notice)', 'prefix' => 'NTC', 'default_days' => 15],
        'NOV' => ['label' => 'Notice of Violation (2nd Notice)', 'prefix' => 'NOV', 'default_days' => 10],
        'SCO' => ['label' => 'Show Cause Order (SCO)', 'prefix' => 'SCO', 'default_days' => 5],
        'CLOSURE' => ['label' => 'Cease and Desist / Closure Order', 'prefix' => 'CDO', 'default_days' => 0],
        'CLEARANCE' => ['label' => 'Certificate of Compliance', 'prefix' => 'COC', 'default_days' => 0],
        'LIFTING' => ['label' => 'Order Lifting Closure', 'prefix' => 'LCO', 'default_days' => 0],
    ];

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    public function notices(?string $type = null, ?string $status = null): array
    {
        $builder = $this->db->table('business_compliance_notices n')
            ->select('n.id, n.notice_control_no, n.establishment_id, n.inspection_order_id, n.notice_type, n.status, n.issue_date, n.cure_deadline_date, n.fine_amount, n.created_at, e.business_name, e.trade_name, e.business_identification_number, e.permit_no, e.compliance_status, e.permit_status, e.has_renewal_hold')
            ->join('business_establishments e', 'e.id = n.establishment_id')
            ->orderBy('n.created_at', 'DESC')
            ->limit(500);
        if ($type !== null && $type !== '') {
            $builder->where('n.notice_type', $type);
        }
        if ($status !== null && $status !== '') {
            $builder->where('n.status', $status);
        }
        return $builder->get()->getResultArray();
    }

    public function notice(int $id): ?array
    {
        $row = $this->db->table('business_compliance_notices n')
            ->select('n.*, e.business_name, e.trade_name, e.business_identification_number, e.permit_no, e.business_address, e.barangay, e.first_name, e.middle_name, e.last_name, e.extension_name, e.email_address, e.contact_number, e.compliance_status, e.permit_status, e.has_renewal_hold, e.raw_data_json')
            ->join('business_establishments e', 'e.id = n.establishment_id')
            ->where('n.id', $id)
            ->get()->getRowArray();
        if ($row === null) {
            return null;
        }
        $row['service_logs'] = $this->db->table('business_notice_service_logs')
            ->where('notice_id', $id)
            ->orderBy('action_at', 'DESC')
            ->get()->getResultArray();
        $row['submissions'] = $this->db->table('business_compliance_submissions')
            ->where('notice_id', $id)
            ->orderBy('created_at', 'DESC')
            ->get()->getResultArray();
        return $row;
    }

    public function issueNotice(array $input, int $actor, array $preferences = []): int
    {
        $establishmentId = (int) ($input['establishment_id'] ?? 0);
        $establishment = (new BusinessPermitService($this->db))->establishment($establishmentId);
        if ($establishment === null) {
            throw new InvalidArgumentException('Select a valid business establishment.');
        }

        $noticeType = strtoupper(trim((string) ($input['notice_type'] ?? '')));
        if (! isset(self::NOTICE_TYPES[$noticeType])) {
            throw new InvalidArgumentException('Invalid notice or issuance type.');
        }

        if ($noticeType === 'LIFTING' && ($establishment['permit_status'] ?? 'ACTIVE') === 'REVOKED') {
            throw new DomainException('A REVOKED permit cannot be restored via Lifting Order; a new permit application is required.');
        }

        $inspectionOrderId = ! empty($input['inspection_order_id']) ? (int) $input['inspection_order_id'] : null;
        $parentNoticeId = ! empty($input['parent_notice_id']) ? (int) $input['parent_notice_id'] : null;
        $issueDate = trim((string) ($input['issue_date'] ?? '')) ?: date('Y-m-d');
        $defaultDays = self::NOTICE_TYPES[$noticeType]['default_days'];
        $cureDays = isset($input['cure_period_days']) && $input['cure_period_days'] !== ''
            ? max(0, (int) $input['cure_period_days'])
            : $defaultDays;
        $cureDeadline = $cureDays > 0
            ? (trim((string) ($input['cure_deadline_date'] ?? '')) ?: date('Y-m-d', strtotime($issueDate . ' +' . $cureDays . ' days')))
            : null;

        $fineAmount = is_numeric($input['fine_amount'] ?? null) ? number_format((float) $input['fine_amount'], 2, '.', '') : '0.00';
        $closureAction = $noticeType === 'CLOSURE'
            ? (strtoupper(trim((string) ($input['closure_action'] ?? 'SUSPENDED'))) === 'REVOKED' ? 'REVOKED' : 'SUSPENDED')
            : null;

        $controlNo = $this->nextControlNumber($noticeType);
        $qrToken = bin2hex(random_bytes(16));
        $verifyUrl = base_url('business-permits/verify/' . $qrToken);
        $qrDataUri = $this->generateQrDataUri($verifyUrl);

        $templateService = new BusinessPermitTemplateService($this->db);
        $templateId = (int) ($input['template_id'] ?? 0);
        $template = $templateId > 0 ? $templateService->template($templateId) : $templateService->templateForNoticeType($noticeType);
        if ($template === null) {
            throw new DomainException('No matching Business Template is configured.');
        }

        $findings = $this->collectFindingsForOrder($inspectionOrderId);
        $tokens = $templateService->resolveTokens([
            'title' => self::NOTICE_TYPES[$noticeType]['label'],
            'status' => 'ISSUED',
            'reference_no' => $controlNo,
            'start_date' => $issueDate,
            'due_date' => $cureDeadline ?? '',
            'notes' => trim((string) ($input['remarks'] ?? '')),
        ], $establishment, $preferences);

        $tokens['notice_control_no'] = $controlNo;
        $tokens['notice_title'] = strtoupper(self::NOTICE_TYPES[$noticeType]['label']);
        $tokens['date_issued'] = $issueDate;
        $tokens['cure_period_days'] = (string) $cureDays;
        $tokens['compliance_deadline_date'] = $cureDeadline ?? '';
        $tokens['grace_period_days'] = (string) $cureDays;
        $tokens['nov_deadline_date'] = $cureDeadline ?? '';
        $tokens['total_fine_amount'] = number_format((float) $fineAmount, 2);
        $tokens['top_number'] = trim((string) ($input['top_number'] ?? ''));
        $tokens['or_number'] = trim((string) ($input['or_number'] ?? ($tokens['or_number'] ?? '')));
        $tokens['or_date'] = trim((string) ($input['or_date'] ?? ($tokens['or_date'] ?? '')));
        $tokens['hearing_date'] = trim((string) ($input['hearing_date'] ?? ''));
        $tokens['hearing_time'] = trim((string) ($input['hearing_time'] ?? ''));
        $tokens['hearing_venue'] = trim((string) ($input['hearing_venue'] ?? 'BPLO / Legal Office'));
        $tokens['revoked_or_suspended'] = $closureAction ?? 'SUSPENDED';
        $tokens['qr_verification_url'] = $verifyUrl;
        $tokens['qr_code_data_uri'] = $qrDataUri;
        $tokens['lead_inspector_name'] = trim((string) ($input['lead_inspector_name'] ?? 'BPLO Lead Inspector'));
        $tokens['bplo_head_name'] = trim((string) ($input['bplo_head_name'] ?? 'Head, BPLO'));
        $tokens['mayor_full_name'] = trim((string) ($input['mayor_full_name'] ?? 'Municipal Mayor'));
        $tokens['legal_officer_name'] = trim((string) ($input['legal_officer_name'] ?? 'Municipal Legal Officer'));

        if ($inspectionOrderId !== null) {
            $order = $this->db->table('business_inspection_orders')->where('id', $inspectionOrderId)->get()->getRowArray();
            if ($order !== null) {
                $tokens['inspection_order_no'] = (string) $order['order_no'];
                $tokens['inspection_date'] = (string) ($order['scheduled_date'] ?? substr((string) $order['created_at'], 0, 10));
            }
        }
        if ($parentNoticeId !== null) {
            $parent = $this->db->table('business_compliance_notices')->where('id', $parentNoticeId)->get()->getRowArray();
            if ($parent !== null) {
                $tokens['previous_notice_reference'] = self::NOTICE_TYPES[$parent['notice_type']]['label'] . ' No. ' . $parent['notice_control_no'] . ' dated ' . $parent['issue_date'];
                if ($parent['notice_type'] === 'NTC') {
                    $tokens['ntc_control_no'] = (string) $parent['notice_control_no'];
                    $tokens['ntc_issue_date'] = (string) $parent['issue_date'];
                } elseif ($parent['notice_type'] === 'NOV') {
                    $tokens['nov_control_no'] = (string) $parent['notice_control_no'];
                    $tokens['nov_issue_date'] = (string) $parent['issue_date'];
                } elseif ($parent['notice_type'] === 'SCO') {
                    $tokens['sco_control_no'] = (string) $parent['notice_control_no'];
                    $tokens['sco_issue_date'] = (string) $parent['issue_date'];
                } elseif ($parent['notice_type'] === 'CLOSURE') {
                    $tokens['closure_order_control_no'] = (string) $parent['notice_control_no'];
                    $tokens['closure_execution_date'] = (string) $parent['issue_date'];
                }
            }
        }

        $tokens['deficiencies_table'] = $this->buildDeficienciesTableHtml($findings, trim((string) ($input['remarks'] ?? '')));
        $tokens['violations_table'] = $this->buildViolationsTableHtml($findings, (float) $fineAmount, trim((string) ($input['remarks'] ?? '')));
        $tokens['clearance_control_no'] = $controlNo;
        $tokens['lifting_order_control_no'] = $controlNo;
        $tokens['reinspection_date'] = trim((string) ($input['reinspection_date'] ?? date('Y-m-d')));
        $tokens['cited_notices_list'] = $tokens['previous_notice_reference'] ?: 'Compliance Directives';
        $tokens['clearing_offices_list'] = trim((string) ($input['clearing_offices_list'] ?? 'BPLO, Sanitation, Engineering, Zoning, MENRO, BFP'));
        $tokens['violated_ordinances_summary'] = trim((string) ($input['violated_ordinances_summary'] ?? 'Local Revenue Code and Regulatory Ordinances'));
        $tokens['summary_of_resolved_violations'] = trim((string) ($input['summary_of_resolved_violations'] ?? 'cited regulatory deficiencies'));
        $tokens['compliance_submission_date'] = trim((string) ($input['compliance_submission_date'] ?? date('Y-m-d')));
        $tokens['total_paid_amount'] = $tokens['total_fine_amount'];

        $rendered = $templateService->renderWithTokens((int) $template['id'], $tokens);
        $fullHtml = '<!doctype html><html lang="en"><head><meta charset="utf-8"><style>' . $rendered['css'] . '</style></head><body>' . $rendered['html'] . '</body></html>';
        $pdfRelativePath = $this->storePdf($controlNo, $fullHtml);

        $now = gmdate('Y-m-d H:i:s');
        $this->db->transBegin();
        try {
            $this->db->table('business_compliance_notices')->insert([
                'notice_control_no' => $controlNo,
                'establishment_id' => $establishmentId,
                'inspection_order_id' => $inspectionOrderId,
                'parent_notice_id' => $parentNoticeId,
                'template_id' => (int) $template['id'],
                'notice_type' => $noticeType,
                'status' => $noticeType === 'CLEARANCE' ? 'COMPLIED' : 'ISSUED',
                'issue_date' => $issueDate,
                'cure_period_days' => $cureDays > 0 ? $cureDays : null,
                'cure_deadline_date' => $cureDeadline,
                'fine_amount' => $fineAmount,
                'top_number' => $tokens['top_number'] ?: null,
                'or_number' => $tokens['or_number'] ?: null,
                'or_date' => $tokens['or_date'] ?: null,
                'hearing_date' => $tokens['hearing_date'] ?: null,
                'hearing_time' => $tokens['hearing_time'] ?: null,
                'hearing_venue' => $tokens['hearing_venue'] ?: null,
                'closure_action' => $closureAction,
                'qr_token' => $qrToken,
                'rendered_html' => $rendered['html'],
                'rendered_css' => $rendered['css'],
                'pdf_path' => $pdfRelativePath,
                'signatory_name' => $tokens['bplo_head_name'],
                'approved_by' => $actor > 0 ? $actor : null,
                'approved_at' => $now,
                'created_by' => $actor > 0 ? $actor : null,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $noticeId = (int) $this->db->insertID();

            $this->applyStateTransitions($noticeType, $establishmentId, $parentNoticeId, $closureAction, $now);

            if (! $this->db->transStatus()) {
                throw new RuntimeException('Failed to save compliance notice.');
            }
            $this->db->transCommit();
            return $noticeId;
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    private function applyStateTransitions(string $noticeType, int $establishmentId, ?int $parentNoticeId, ?string $closureAction, string $now): void
    {
        if ($parentNoticeId !== null) {
            $parentStatus = match ($noticeType) {
                'CLEARANCE' => 'COMPLIED',
                'LIFTING' => 'LIFTED',
                'NOV', 'SCO', 'CLOSURE' => 'ESCALATED',
                default => null,
            };
            if ($parentStatus !== null) {
                $this->db->table('business_compliance_notices')
                    ->where('id', $parentNoticeId)
                    ->update(['status' => $parentStatus, 'updated_at' => $now]);
            }
        }

        $estUpdate = ['updated_at' => $now];
        switch ($noticeType) {
            case 'NTC':
                $estUpdate['compliance_status'] = 'WITH_NOTICE_TO_COMPLY';
                break;
            case 'NOV':
                $estUpdate['compliance_status'] = 'WITH_NOTICE_OF_VIOLATION';
                $estUpdate['has_renewal_hold'] = 1;
                break;
            case 'SCO':
                $estUpdate['compliance_status'] = 'FOR_HEARING_SHOW_CAUSE';
                $estUpdate['has_renewal_hold'] = 1;
                break;
            case 'CLOSURE':
                $estUpdate['compliance_status'] = 'SUSPENDED_OR_CLOSED';
                $estUpdate['permit_status'] = $closureAction === 'REVOKED' ? 'REVOKED' : 'SUSPENDED';
                $estUpdate['has_renewal_hold'] = 1;
                break;
            case 'CLEARANCE':
                $estUpdate['compliance_status'] = 'CLEARED';
                $estUpdate['has_renewal_hold'] = 0;
                $this->db->table('business_compliance_notices')
                    ->where('establishment_id', $establishmentId)
                    ->whereIn('status', ['ISSUED', 'OVERDUE'])
                    ->whereIn('notice_type', ['NTC', 'NOV', 'SCO'])
                    ->update(['status' => 'COMPLIED', 'updated_at' => $now]);
                break;
            case 'LIFTING':
                $estUpdate['compliance_status'] = 'CLEARED';
                $estUpdate['permit_status'] = 'ACTIVE';
                $estUpdate['has_renewal_hold'] = 0;
                $this->db->table('business_compliance_notices')
                    ->where('establishment_id', $establishmentId)
                    ->where('notice_type', 'CLOSURE')
                    ->where('status', 'ISSUED')
                    ->update(['status' => 'LIFTED', 'updated_at' => $now]);
                break;
        }

        if (count($estUpdate) > 1) {
            $this->db->table('business_establishments')->where('id', $establishmentId)->update($estUpdate);
        }
    }

    public function submitComplianceProof(int $noticeId, array $input, array $files, int $actor): int
    {
        $notice = $this->notice($noticeId);
        if ($notice === null) {
            throw new DomainException('Notice not found.');
        }
        $notes = trim((string) ($input['submission_notes'] ?? ''));
        if ($notes === '') {
            throw new InvalidArgumentException('Describe the corrective actions taken.');
        }

        $storedPaths = [];
        $dir = WRITEPATH . 'business-permits-submissions';
        if (! is_dir($dir)) {
            mkdir($dir, 0750, true);
        }
        foreach ($files as $file) {
            if ($file instanceof UploadedFile && $file->isValid() && ! $file->hasMoved()) {
                if ($file->getSize() > 10 * 1024 * 1024) {
                    throw new InvalidArgumentException('Attachment exceeds 10 MB limit.');
                }
                $safeName = $noticeId . '_' . bin2hex(random_bytes(8)) . '.' . ($file->guessExtension() ?: 'bin');
                $file->move($dir, $safeName, true);
                $storedPaths[] = [
                    'original_name' => $file->getClientName(),
                    'storage_name' => $safeName,
                ];
            }
        }

        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('business_compliance_submissions')->insert([
            'notice_id' => $noticeId,
            'establishment_id' => (int) $notice['establishment_id'],
            'submission_notes' => $notes,
            'attachment_paths_json' => $storedPaths !== [] ? json_encode($storedPaths, JSON_THROW_ON_ERROR) : null,
            'status' => 'PENDING_REVIEW',
            'created_by' => $actor > 0 ? $actor : null,
            'created_at' => $now,
        ]);
        $submissionId = (int) $this->db->insertID();

        $this->db->table('business_establishments')
            ->where('id', (int) $notice['establishment_id'])
            ->update(['compliance_status' => 'FOR_REINSPECTION', 'updated_at' => $now]);

        return $submissionId;
    }

    public function logServiceOrExecution(int $noticeId, array $input, int $actor): int
    {
        $notice = $this->notice($noticeId);
        if ($notice === null) {
            throw new DomainException('Notice not found.');
        }
        $actionType = strtoupper(trim((string) ($input['action_type'] ?? 'SERVED')));
        if (! in_array($actionType, ['SERVED', 'EXECUTED', 'UNSEALED', 'EMAILED', 'SMS_REMINDER'], true)) {
            throw new InvalidArgumentException('Invalid service log action type.');
        }

        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('business_notice_service_logs')->insert([
            'notice_id' => $noticeId,
            'action_type' => $actionType,
            'served_by' => trim((string) ($input['served_by'] ?? '')) ?: null,
            'received_by' => trim((string) ($input['received_by'] ?? '')) ?: null,
            'receiver_relation' => trim((string) ($input['receiver_relation'] ?? '')) ?: null,
            'pnp_witness' => trim((string) ($input['pnp_witness'] ?? '')) ?: null,
            'barangay_witness' => trim((string) ($input['barangay_witness'] ?? '')) ?: null,
            'remarks' => trim((string) ($input['remarks'] ?? '')) ?: null,
            'action_at' => trim((string) ($input['action_at'] ?? '')) ?: $now,
            'created_at' => $now,
        ]);
        return (int) $this->db->insertID();
    }

    public function emailNotice(int $noticeId, array $preferences = []): string
    {
        $notice = $this->notice($noticeId);
        if ($notice === null) {
            throw new DomainException('Notice not found.');
        }
        $email = BusinessPermitService::ownerEmail($notice);
        if ($email === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
            throw new InvalidArgumentException('The business owner does not have a valid email address.');
        }
        $settings = (new SystemMessagingSettings())->get('email');
        if (empty($settings['provider']) || empty($settings['host']) || empty($settings['from_email'])) {
            throw new RuntimeException('Email delivery is not configured in System Preferences.');
        }

        $pdfBytes = $this->getPdfBytes($notice);
        $fullHtml = '<!doctype html><html lang="en"><head><meta charset="utf-8"><style>' . $notice['rendered_css'] . '</style></head><body>' . $notice['rendered_html'] . '</body></html>';
        $subject = '[' . $notice['notice_control_no'] . '] ' . (self::NOTICE_TYPES[$notice['notice_type']]['label'] ?? 'Compliance Notice');

        (new SmtpDeliveryService())->send(
            $settings,
            $email,
            $subject,
            $fullHtml,
            true,
            [[
                'content' => $pdfBytes,
                'filename' => $notice['notice_control_no'] . '.pdf',
                'mime' => 'application/pdf',
            ]]
        );

        $this->logServiceOrExecution($noticeId, [
            'action_type' => 'EMAILED',
            'received_by' => $email,
            'remarks' => 'Official PDF sent via email.',
        ], 0);

        return $email;
    }

    public function getPdfBytes(array $notice): string
    {
        $path = WRITEPATH . 'business-permits-notices' . DIRECTORY_SEPARATOR . basename((string) ($notice['pdf_path'] ?? ''));
        if (! empty($notice['pdf_path']) && is_file($path)) {
            return (string) file_get_contents($path);
        }
        $html = '<!doctype html><html lang="en"><head><meta charset="utf-8"><style>' . $notice['rendered_css'] . '</style></head><body>' . $notice['rendered_html'] . '</body></html>';
        return $this->renderHtmlToPdf($html);
    }

    public function processAutomatedAlerts(): array
    {
        $today = date('Y-m-d');
        $reminderTarget = date('Y-m-d', strtotime('+3 days'));
        $now = gmdate('Y-m-d H:i:s');

        $dueSoon = $this->db->table('business_compliance_notices n')
            ->select('n.*, e.business_name, e.email_address, e.contact_number, e.raw_data_json')
            ->join('business_establishments e', 'e.id = n.establishment_id')
            ->where('n.status', 'ISSUED')
            ->where('n.reminder_sent_at IS NULL', null, false)
            ->where('n.cure_deadline_date <=', $reminderTarget)
            ->where('n.cure_deadline_date >=', $today)
            ->get()->getResultArray();

        $remindersSent = 0;
        $emailSettings = (new SystemMessagingSettings())->get('email');
        $emailReady = ! empty($emailSettings['provider']) && ! empty($emailSettings['host']) && ! empty($emailSettings['from_email']);

        foreach ($dueSoon as $row) {
            $sent = false;
            if ($emailReady) {
                $email = BusinessPermitService::ownerEmail($row);
                if ($email !== '' && filter_var($email, FILTER_VALIDATE_EMAIL) !== false) {
                    try {
                        $body = '<p>Reminder: Compliance deadline for <strong>' . esc((string) $row['notice_control_no']) . '</strong> (' . esc((string) $row['business_name']) . ') is on <strong>' . esc((string) $row['cure_deadline_date']) . '</strong>.</p>';
                        (new SmtpDeliveryService())->send($emailSettings, $email, '[Reminder] ' . $row['notice_control_no'], $body, true);
                        $sent = true;
                    } catch (\Throwable) {
                    }
                }
            }
            $this->db->table('business_compliance_notices')->where('id', (int) $row['id'])->update([
                'reminder_sent_at' => $now,
                'updated_at' => $now,
            ]);
            if ($sent) {
                $remindersSent++;
            }
        }

        $overdueRows = $this->db->table('business_compliance_notices')
            ->where('status', 'ISSUED')
            ->where('cure_deadline_date <', $today)
            ->whereIn('notice_type', ['NTC', 'NOV', 'SCO'])
            ->get()->getResultArray();

        foreach ($overdueRows as $row) {
            $this->db->table('business_compliance_notices')->where('id', (int) $row['id'])->update([
                'status' => 'OVERDUE',
                'updated_at' => $now,
            ]);
        }

        return [
            'reminders_processed' => count($dueSoon),
            'emails_sent' => $remindersSent,
            'marked_overdue' => count($overdueRows),
        ];
    }

    public function verifyByQrToken(string $token): ?array
    {
        $token = trim($token);
        if ($token === '' || preg_match('/^[a-f0-9]{32}$/i', $token) !== 1) {
            return null;
        }
        return $this->db->table('business_compliance_notices n')
            ->select('n.notice_control_no, n.notice_type, n.status, n.issue_date, n.cure_deadline_date, n.signatory_name, e.business_name, e.trade_name, e.permit_no, e.compliance_status, e.permit_status, e.has_renewal_hold')
            ->join('business_establishments e', 'e.id = n.establishment_id')
            ->where('n.qr_token', $token)
            ->get()->getRowArray() ?: null;
    }

    private function collectFindingsForOrder(?int $orderId): array
    {
        if ($orderId === null || $orderId <= 0) {
            return [];
        }
        return $this->db->table('business_inspection_findings f')
            ->select('f.*, d.office_code')
            ->join('business_inspection_departments d', 'd.id = f.department_inspection_id')
            ->where('d.order_id', $orderId)
            ->where('f.result', 'FAILED')
            ->orderBy('f.id', 'ASC')
            ->get()->getResultArray();
    }

    private function buildDeficienciesTableHtml(array $findings, string $fallbackRemarks): string
    {
        $rows = '';
        if ($findings !== []) {
            foreach ($findings as $i => $f) {
                $office = BusinessInspectionService::OFFICES[$f['office_code']] ?? $f['office_code'];
                $desc = trim((string) ($f['finding_description'] ?: $f['checklist_item']));
                $ord = trim((string) ($f['ordinance_reference'] ?: $f['violation_code'] ?: 'Local Revenue / Regulatory Code'));
                $rows .= '<tr><td class="text-center">' . ($i + 1) . '</td><td>' . esc($office) . '</td><td>' . esc($desc) . '</td><td>' . esc($ord) . '</td></tr>';
            }
        } else {
            $rows = '<tr><td class="text-center">1</td><td>BPLO / Joint Inspection Team</td><td>' . esc($fallbackRemarks ?: 'Regulatory compliance deficiency noted during post-issuance audit.') . '</td><td>RA 11032 / Local Revenue Code</td></tr>';
        }
        return '<table class="findings-table"><thead><tr><th>Item No.</th><th>Inspecting Office</th><th>Specific Finding / Requirement</th><th>Legal / Ordinance Reference</th></tr></thead><tbody>' . $rows . '</tbody></table>';
    }

    private function buildViolationsTableHtml(array $findings, float $fineAmount, string $fallbackRemarks): string
    {
        $rows = '';
        if ($findings !== []) {
            foreach ($findings as $i => $f) {
                $desc = trim((string) ($f['finding_description'] ?: $f['checklist_item']));
                $ord = trim((string) ($f['ordinance_reference'] ?: $f['violation_code'] ?: 'Local Ordinance'));
                $fineCol = $i === 0 && $fineAmount > 0 ? 'PHP ' . number_format($fineAmount, 2) : '—';
                $rows .= '<tr><td class="text-center">' . ($i + 1) . '</td><td>' . esc($desc) . '</td><td>' . esc($ord) . '</td><td class="text-right">' . $fineCol . '</td></tr>';
            }
        } else {
            $fineCol = $fineAmount > 0 ? 'PHP ' . number_format($fineAmount, 2) : '—';
            $rows = '<tr><td class="text-center">1</td><td>' . esc($fallbackRemarks ?: 'Unresolved regulatory violation.') . '</td><td>Local Revenue Code</td><td class="text-right">' . $fineCol . '</td></tr>';
        }
        return '<table class="findings-table"><thead><tr><th>Item No.</th><th>Violation Description</th><th>Ordinance / Code Violated</th><th class="text-right">Assessed Fine</th></tr></thead><tbody>' . $rows . '</tbody></table>';
    }

    private function nextControlNumber(string $noticeType): string
    {
        $prefix = self::NOTICE_TYPES[$noticeType]['prefix'] . '-' . date('Y') . '-';
        $max = 0;
        foreach ($this->db->table('business_compliance_notices')->select('notice_control_no')->like('notice_control_no', $prefix, 'after')->get()->getResultArray() as $row) {
            if (preg_match('/-(\d+)$/', (string) $row['notice_control_no'], $m) === 1) {
                $max = max($max, (int) $m[1]);
            }
        }
        return $prefix . str_pad((string) ($max + 1), 5, '0', STR_PAD_LEFT);
    }

    private function generateQrDataUri(string $url): string
    {
        $builder = Builder::create()
            ->writer(new PngWriter())
            ->data($url)
            ->size(220)
            ->margin(6)
            ->build();
        return $builder->getDataUri();
    }

    private function renderHtmlToPdf(string $html): string
    {
        $options = new \Dompdf\Options();
        $options->setIsRemoteEnabled(false);
        $options->setIsPhpEnabled(false);
        $options->setChroot(WRITEPATH);
        $dompdf = new \Dompdf\Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        return $dompdf->output();
    }

    private function storePdf(string $controlNo, string $html): string
    {
        $dir = WRITEPATH . 'business-permits-notices';
        if (! is_dir($dir)) {
            mkdir($dir, 0750, true);
        }
        $fileName = preg_replace('/[^A-Za-z0-9_-]/', '', $controlNo) . '.pdf';
        file_put_contents($dir . DIRECTORY_SEPARATOR . $fileName, $this->renderHtmlToPdf($html));
        return $fileName;
    }
}
