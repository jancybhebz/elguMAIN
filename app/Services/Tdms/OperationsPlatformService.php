<?php

namespace App\Services\Tdms;

use App\Models\ApplicationModel;
use App\Services\Ims\ImsService;
use App\Services\TransactionDocumentService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\Files\UploadedFile;
use DomainException;
use InvalidArgumentException;
use Throwable;

class OperationsPlatformService
{
    public const TRANSACTION_STATUSES = [
        'draft', 'received', 'for_validation', 'for_assignment', 'assigned',
        'in_progress', 'for_review', 'for_approval', 'approved', 'returned',
        'on_hold', 'rejected', 'completed', 'released', 'cancelled', 'archived',
    ];

    public const WORKFLOW_STAGES = [
        'registration', 'initial_validation', 'department_assignment', 'employee_assignment',
        'processing', 'review', 'approval', 'completion', 'release', 'archiving',
    ];

    public const DOCUMENT_STATUSES = [
        'draft', 'registered', 'received', 'routed', 'for_review', 'for_approval',
        'approved', 'released', 'returned', 'archived', 'superseded', 'cancelled',
    ];

    public const CONFIDENTIALITY_LEVELS = [
        'public', 'internal', 'restricted', 'confidential', 'highly_confidential',
    ];

    private BaseConnection $db;
    private NumberSequenceService $sequences;
    private SlaCalculatorService $sla;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
        $this->sequences = new NumberSequenceService($this->db);
        $this->sla = new SlaCalculatorService();
    }

    public function listUsers(): array
    {
        return $this->db->table('users')
            ->select('id, fullname, username, office_id, role')
            ->where('is_active', 1)
            ->orderBy('fullname', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function findPotentialDuplicates(string $clientName, string $subject, int $excludeId = 0): array
    {
        $clientName = trim($clientName);
        $subject = trim($subject);
        if ($clientName === '' && $subject === '') {
            return [];
        }

        $builder = $this->db->table('tdms_transactions')
            ->select('id, transaction_number, subject, citizen_name, status, created_at')
            ->where('deleted_at', null)
            ->whereNotIn('status', ['cancelled', 'archived']);
        if ($excludeId > 0) {
            $builder->where('id !=', $excludeId);
        }
        $builder->groupStart();
        if ($clientName !== '') {
            $builder->like('citizen_name', $clientName);
        }
        if ($subject !== '') {
            $builder->orLike('subject', mb_substr($subject, 0, 40));
        }
        $builder->groupEnd();

        return $builder->orderBy('created_at', 'DESC')->limit(5)->get()->getResultArray();
    }

    public function createExpandedTransaction(array $data, int $actor, array $attachments = []): array
    {
        $base = new TransactionDocumentService($this->db);
        $attachments = array_values(array_filter($attachments, static fn ($f) => $f instanceof UploadedFile && $f->getError() !== UPLOAD_ERR_NO_FILE));
        if (count($attachments) > 10) {
            throw new InvalidArgumentException('Attach no more than 10 files to one transaction.');
        }

        $name = trim((string) ($data['citizen_name'] ?? ''));
        $subject = trim((string) ($data['subject'] ?? ''));
        $type = trim((string) ($data['request_type'] ?? ''));
        if ($name === '' || $subject === '' || $type === '') {
            throw new InvalidArgumentException('Client name, request type, and subject are required.');
        }

        $officeId = (int) ($data['office_id'] ?? 0);
        $origOfficeId = (int) ($data['originating_office_id'] ?? 0);
        $roleId = (int) ($data['assigned_role_id'] ?? 0);
        $assignedUserId = (int) ($data['assigned_user_id'] ?? 0);
        $priority = in_array($data['priority'] ?? 'normal', ['low', 'normal', 'high', 'urgent'], true) ? $data['priority'] : 'normal';
        $status = in_array($data['status'] ?? 'received', self::TRANSACTION_STATUSES, true) ? $data['status'] : 'received';
        $stage = in_array($data['current_stage'] ?? 'registration', self::WORKFLOW_STAGES, true) ? $data['current_stage'] : 'registration';
        $conf = in_array($data['confidentiality_level'] ?? 'internal', self::CONFIDENTIALITY_LEVELS, true) ? $data['confidentiality_level'] : 'internal';

        $settings = $base->settings();
        $slaDays = max(1, (int) ($data['sla_days'] ?? $settings['default_sla_days'] ?? 5));
        $now = gmdate('Y-m-d H:i:s');
        $dueAt = ! empty($data['due_at']) ? date('Y-m-d H:i:s', strtotime((string) $data['due_at'])) : $this->sla->addWorkingDays($now, $slaDays);
        $token = bin2hex(random_bytes(32));
        $txnNumber = $this->sequences->nextNumber('txn', $officeId > 0 ? $officeId : ($origOfficeId > 0 ? $origOfficeId : null));

        $this->db->transBegin();
        try {
            $this->db->table('tdms_transactions')->insert([
                'transaction_number'    => $txnNumber,
                'reference_number'      => trim((string) ($data['reference_number'] ?? '')) ?: null,
                'request_type'          => $type,
                'transaction_category'  => trim((string) ($data['transaction_category'] ?? 'Citizen requests')),
                'service_category'      => trim((string) ($data['service_category'] ?? '')) ?: null,
                'subject'               => $subject,
                'description'           => trim((string) ($data['description'] ?? '')),
                'citizen_name'          => $name,
                'client_classification' => trim((string) ($data['client_classification'] ?? '')) ?: null,
                'citizen_email'         => trim((string) ($data['citizen_email'] ?? '')) ?: null,
                'citizen_mobile'        => trim((string) ($data['citizen_mobile'] ?? '')) ?: null,
                'client_address'        => trim((string) ($data['client_address'] ?? '')) ?: null,
                'originating_office_id' => $origOfficeId > 0 ? $origOfficeId : null,
                'office_id'             => $officeId > 0 ? $officeId : null,
                'assigned_role_id'      => $roleId > 0 ? $roleId : null,
                'assigned_user_id'      => $assignedUserId > 0 ? $assignedUserId : null,
                'assigned_team'         => trim((string) ($data['assigned_team'] ?? '')) ?: null,
                'status'                => $status,
                'current_stage'         => $stage,
                'priority'              => $priority,
                'confidentiality_level' => $conf,
                'source_channel'        => trim((string) ($data['source_channel'] ?? 'walk_in')),
                'remarks'               => trim((string) ($data['remarks'] ?? '')) ?: null,
                'received_at'           => $now,
                'due_at'                => $dueAt,
                'qr_token_hash'         => hash('sha256', $token),
                'created_by'            => $actor,
                'created_at'            => $now,
            ]);
            $id = (int) $this->db->insertID();

            $this->db->table('tdms_transaction_history')->insert([
                'transaction_id'     => $id,
                'status'             => $status,
                'event_type'         => 'created',
                'to_office_id'       => $officeId > 0 ? $officeId : null,
                'remarks'            => 'Transaction registered (' . $txnNumber . ').',
                'is_internal_remark' => 0,
                'actor_id'           => $actor,
                'created_at'         => $now,
            ]);

            $base->audit($actor, 'transaction.created', 'transaction', $id, ['transaction_number' => $txnNumber]);

            if ($type === ImsService::TDMS_ITE_REQUEST_TYPE && $this->db->tableExists('ims_service_requests')) {
                (new ImsService($this->db))->createServiceRequestFromTdms([
                    'id'                 => $id,
                    'transaction_number' => $txnNumber,
                    'citizen_name'       => $name,
                    'citizen_email'      => trim((string) ($data['citizen_email'] ?? '')) ?: null,
                    'citizen_mobile'     => trim((string) ($data['citizen_mobile'] ?? '')) ?: null,
                    'office_id'          => $officeId > 0 ? $officeId : null,
                    'subject'            => $subject,
                    'description'        => trim((string) ($data['description'] ?? '')),
                    'priority'           => $priority === 'urgent' ? 'high' : $priority,
                    'due_at'             => $dueAt,
                ], $actor);
            }

            foreach ($attachments as $file) {
                $this->storeAttachment($id, $subject, $actor, $file, (int) ($settings['max_document_mb'] ?? 10));
            }

            if (! $this->db->transStatus()) {
                throw new DomainException('Transaction could not be created.');
            }
            $this->db->transCommit();
            return ['id' => $id, 'number' => $txnNumber, 'token' => $token];
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    private function storeAttachment(int $txnId, string $subject, int $actor, UploadedFile $file, int $maxMb): void
    {
        $max = max(1, $maxMb) * 1024 * 1024;
        if (! $file->isValid() || $file->hasMoved() || $file->getSize() > $max) {
            throw new InvalidArgumentException('Invalid attachment or exceeds max file size.');
        }
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file->getTempName());
        $ext = strtolower(pathinfo($file->getClientName(), PATHINFO_EXTENSION) ?: 'bin');
        $key = bin2hex(random_bytes(24)) . '.' . preg_replace('/[^a-z0-9]/', '', $ext);
        $dir = WRITEPATH . 'tdms-archive' . DIRECTORY_SEPARATOR;
        if (! is_dir($dir)) {
            mkdir($dir, 0750, true);
        }
        if (! $file->move($dir, $key)) {
            throw new DomainException('Attachment could not be stored.');
        }
        $now = gmdate('Y-m-d H:i:s');
        $docNum = $this->sequences->nextNumber('doc', null);
        $this->db->table('tdms_documents')->insert([
            'document_number' => $docNum,
            'transaction_id'  => $txnId,
            'direction'       => 'incoming',
            'document_type'   => 'Supporting document',
            'title'           => mb_substr($subject, 0, 240),
            'original_name'   => mb_substr(basename($file->getClientName()), 0, 200),
            'storage_key'     => $key,
            'mime_type'       => (string) $mime,
            'file_size'       => (int) $file->getSize(),
            'checksum'        => hash_file('sha256', $dir . $key),
            'qr_token_hash'   => hash('sha256', bin2hex(random_bytes(32))),
            'uploaded_by'     => $actor,
            'created_at'      => $now,
            'route_status'    => 'unrouted',
        ]);
    }

    public function updateTransactionMetadata(int $id, array $data, int $actor): void
    {
        $row = $this->db->table('tdms_transactions')->where('id', $id)->where('deleted_at', null)->get()->getRowArray();
        if (! $row) {
            throw new InvalidArgumentException('Transaction not found.');
        }
        $now = gmdate('Y-m-d H:i:s');
        $update = [
            'subject'               => trim((string) ($data['subject'] ?? $row['subject'])),
            'description'           => trim((string) ($data['description'] ?? $row['description'])),
            'transaction_category'  => trim((string) ($data['transaction_category'] ?? $row['transaction_category'])),
            'service_category'      => trim((string) ($data['service_category'] ?? $row['service_category'])) ?: null,
            'client_classification' => trim((string) ($data['client_classification'] ?? $row['client_classification'])) ?: null,
            'priority'              => in_array($data['priority'] ?? $row['priority'], ['low', 'normal', 'high', 'urgent'], true) ? $data['priority'] : $row['priority'],
            'confidentiality_level' => in_array($data['confidentiality_level'] ?? $row['confidentiality_level'], self::CONFIDENTIALITY_LEVELS, true) ? $data['confidentiality_level'] : $row['confidentiality_level'],
            'remarks'               => trim((string) ($data['remarks'] ?? $row['remarks'])) ?: null,
            'updated_at'            => $now,
        ];
        $this->db->table('tdms_transactions')->where('id', $id)->update($update);
        $this->db->table('tdms_transaction_history')->insert([
            'transaction_id'     => $id,
            'status'             => $row['status'],
            'event_type'         => 'updated',
            'remarks'            => 'Transaction details updated.',
            'is_internal_remark' => 0,
            'actor_id'           => $actor,
            'created_at'         => $now,
        ]);
        (new TransactionDocumentService($this->db))->audit($actor, 'transaction.updated', 'transaction', $id, []);
    }

    public function transitionTransaction(int $id, string $status, string $stage, string $remarks, bool $isInternal, int $actor, ?int $toOfficeId = null, ?int $assignedUserId = null): void
    {
        $row = $this->db->table('tdms_transactions')->where('id', $id)->where('deleted_at', null)->get()->getRowArray();
        if (! $row) {
            throw new InvalidArgumentException('Transaction not found.');
        }
        if (! in_array($status, self::TRANSACTION_STATUSES, true)) {
            throw new InvalidArgumentException('Invalid status.');
        }
        $now = gmdate('Y-m-d H:i:s');
        $update = ['status' => $status, 'updated_at' => $now];
        if (in_array($stage, self::WORKFLOW_STAGES, true)) {
            $update['current_stage'] = $stage;
        }
        if ($toOfficeId !== null && $toOfficeId > 0) {
            $update['office_id'] = $toOfficeId;
        }
        if ($assignedUserId !== null && $assignedUserId > 0) {
            $update['assigned_user_id'] = $assignedUserId;
        }
        if ($status === 'completed' && empty($row['completed_at'])) {
            $update['completed_at'] = $now;
        }
        if ($status === 'released' && empty($row['released_at'])) {
            $update['released_at'] = $now;
        }

        $eventType = match ($status) {
            'assigned'  => 'assigned',
            'approved'  => 'approved',
            'returned'  => 'returned',
            'rejected'  => 'rejected',
            'completed' => 'completed',
            'released'  => 'released',
            'archived'  => 'archived',
            default     => $toOfficeId ? 'routed' : 'updated',
        };

        $this->db->transStart();
        $this->db->table('tdms_transactions')->where('id', $id)->update($update);
        $this->db->table('tdms_transaction_history')->insert([
            'transaction_id'     => $id,
            'status'             => $status,
            'event_type'         => $eventType,
            'from_office_id'     => $row['office_id'],
            'to_office_id'       => $toOfficeId ?: $row['office_id'],
            'remarks'            => trim($remarks) ?: 'Status updated to ' . $status,
            'is_internal_remark' => $isInternal ? 1 : 0,
            'actor_id'           => $actor,
            'created_at'         => $now,
        ]);
        (new TransactionDocumentService($this->db))->audit($actor, 'transaction.' . $eventType, 'transaction', $id, ['status' => $status]);
        $this->db->transComplete();
    }

    public function softDeleteTransaction(int $id, string $reason, string $password, int $actor): void
    {
        $user = $this->db->table('users')->where('id', $actor)->get()->getRowArray();
        if (! $user || ! password_verify($password, (string) $user['password'])) {
            throw new InvalidArgumentException('Password confirmation failed.');
        }
        $reason = trim($reason);
        if ($reason === '') {
            throw new InvalidArgumentException('Deletion reason is required.');
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('tdms_transactions')->where('id', $id)->update([
            'deleted_at'      => $now,
            'deleted_by'      => $actor,
            'deletion_reason' => $reason,
            'updated_at'      => $now,
        ]);
        (new TransactionDocumentService($this->db))->audit($actor, 'transaction.soft_deleted', 'transaction', $id, ['reason' => $reason]);
    }

    public function addChecklistItem(int $txnId, string $label): void
    {
        $label = trim($label);
        if ($label === '') {
            throw new InvalidArgumentException('Checklist item label is required.');
        }
        $this->db->table('tdms_transaction_checklists')->insert([
            'transaction_id' => $txnId,
            'item_label'     => mb_substr($label, 0, 240),
            'is_completed'   => 0,
            'sort_order'     => 0,
        ]);
    }

    public function toggleChecklistItem(int $itemId, int $actor): void
    {
        $item = $this->db->table('tdms_transaction_checklists')->where('id', $itemId)->get()->getRowArray();
        if (! $item) {
            throw new InvalidArgumentException('Checklist item not found.');
        }
        $next = (int) $item['is_completed'] === 1 ? 0 : 1;
        $this->db->table('tdms_transaction_checklists')->where('id', $itemId)->update([
            'is_completed' => $next,
            'completed_by' => $next === 1 ? $actor : null,
            'completed_at' => $next === 1 ? gmdate('Y-m-d H:i:s') : null,
        ]);
    }

    public function linkTransactions(int $txnId, int $relatedId, string $linkType, int $actor): void
    {
        if ($txnId === $relatedId) {
            throw new InvalidArgumentException('Cannot link a transaction to itself.');
        }
        if ($this->db->table('tdms_transaction_links')->where(['transaction_id' => $txnId, 'related_transaction_id' => $relatedId])->countAllResults() === 0) {
            $this->db->table('tdms_transaction_links')->insert([
                'transaction_id'         => $txnId,
                'related_transaction_id' => $relatedId,
                'link_type'              => $linkType ?: 'related',
                'created_by'             => $actor,
                'created_at'             => gmdate('Y-m-d H:i:s'),
            ]);
        }
    }

    public function getTransactionFull(int $id): ?array
    {
        $row = (new TransactionDocumentService($this->db))->transaction($id);
        if ($row === null || ! empty($row['deleted_at'])) {
            return null;
        }
        $row['checklists'] = $this->db->table('tdms_transaction_checklists')->where('transaction_id', $id)->orderBy('id', 'ASC')->get()->getResultArray();
        $row['linked_transactions'] = $this->db->table('tdms_transaction_links l')
            ->select('l.link_type, t.id, t.transaction_number, t.subject, t.status')
            ->join('tdms_transactions t', 't.id = l.related_transaction_id')
            ->where('l.transaction_id', $id)
            ->get()
            ->getResultArray();
        $row['sla_status'] = $this->sla->evaluateSla($row['created_at'] ?? null, $row['due_at'] ?? null, $row['completed_at'] ?? null, (string) ($row['status'] ?? 'received'));
        return $row;
    }

    public function queryTransactionsFiltered(array $filters, int $userId, int $userOfficeId, array $roleIds): array
    {
        $scope = (new ApplicationModel())->resolveUserScope($roleIds, 'tdms');
        $builder = $this->db->table('tdms_transactions t')
            ->select('t.*, o.office_name, r.role_name, u.fullname AS assigned_user_name')
            ->join('offices o', 'o.id = t.office_id', 'left')
            ->join('user_role r', 'r.id = t.assigned_role_id', 'left')
            ->join('users u', 'u.id = t.assigned_user_id', 'left')
            ->where('t.deleted_at', null);

        if ($scope['scope_type'] === 'own') {
            $builder->where('t.created_by', $userId);
        } elseif ($scope['scope_type'] === 'assigned') {
            $builder->groupStart()->where('t.assigned_user_id', $userId)->orWhere('t.created_by', $userId)->groupEnd();
        } elseif ($scope['scope_type'] === 'department' && $userOfficeId > 0) {
            $builder->groupStart()->where('t.office_id', $userOfficeId)->orWhere('t.originating_office_id', $userOfficeId)->orWhere('t.created_by', $userId)->groupEnd();
        } elseif ($scope['scope_type'] === 'selected_departments' && $scope['department_ids'] !== []) {
            $builder->whereIn('t.office_id', $scope['department_ids']);
        }

        if (! empty($filters['q'])) {
            $q = trim((string) $filters['q']);
            $builder->groupStart()->like('t.transaction_number', $q)->orLike('t.subject', $q)->orLike('t.citizen_name', $q)->orLike('t.reference_number', $q)->groupEnd();
        }
        if (! empty($filters['status'])) {
            $builder->where('t.status', $filters['status']);
        }
        if (! empty($filters['office_id'])) {
            $builder->where('t.office_id', (int) $filters['office_id']);
        }
        if (! empty($filters['priority'])) {
            $builder->where('t.priority', $filters['priority']);
        }
        if (! empty($filters['category'])) {
            $builder->where('t.transaction_category', $filters['category']);
        }
        if (! empty($filters['date_from'])) {
            $builder->where('t.created_at >=', $filters['date_from'] . ' 00:00:00');
        }
        if (! empty($filters['date_to'])) {
            $builder->where('t.created_at <=', $filters['date_to'] . ' 23:59:59');
        }

        $rows = $builder->orderBy('t.created_at', 'DESC')->limit(500)->get()->getResultArray();
        foreach ($rows as &$r) {
            $r['sla_status'] = $this->sla->evaluateSla($r['created_at'] ?? null, $r['due_at'] ?? null, $r['completed_at'] ?? null, (string) ($r['status'] ?? 'received'));
        }
        unset($r);
        return $rows;
    }

    public function registerExpandedDocument(array $data, int $actor, UploadedFile $file): array
    {
        $base = new TransactionDocumentService($this->db);
        $settings = $base->settings();
        $max = max(1, (int) ($settings['max_document_mb'] ?? 10)) * 1024 * 1024;
        if (! $file->isValid() || $file->hasMoved() || $file->getSize() > $max) {
            throw new InvalidArgumentException('Choose a valid document within the configured upload limit.');
        }

        $officeId = (int) ($data['receiving_office_id'] ?? $data['originating_office_id'] ?? 0);
        $docNumber = $this->sequences->nextNumber('doc', $officeId > 0 ? $officeId : null);
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file->getTempName());
        $ext = strtolower(pathinfo($file->getClientName(), PATHINFO_EXTENSION) ?: 'bin');
        $key = bin2hex(random_bytes(24)) . '.' . preg_replace('/[^a-z0-9]/', '', $ext);
        $dir = WRITEPATH . 'tdms-archive' . DIRECTORY_SEPARATOR;
        if (! is_dir($dir)) {
            mkdir($dir, 0750, true);
        }
        if (! $file->move($dir, $key)) {
            throw new DomainException('Document could not be stored.');
        }

        $now = gmdate('Y-m-d H:i:s');
        $token = bin2hex(random_bytes(32));
        $checksum = hash_file('sha256', $dir . $key);
        $origName = mb_substr(basename($file->getClientName()), 0, 200);
        $conf = in_array($data['confidentiality_level'] ?? 'internal', self::CONFIDENTIALITY_LEVELS, true) ? $data['confidentiality_level'] : 'internal';
        $status = in_array($data['document_status'] ?? 'registered', self::DOCUMENT_STATUSES, true) ? $data['document_status'] : 'registered';

        $this->db->transBegin();
        try {
            $this->db->table('tdms_documents')->insert([
                'document_number'       => $docNumber,
                'transaction_id'        => ! empty($data['transaction_id']) ? (int) $data['transaction_id'] : null,
                'direction'             => in_array($data['direction'] ?? 'incoming', ['incoming', 'outgoing', 'internal'], true) ? $data['direction'] : 'incoming',
                'document_type'         => trim((string) ($data['document_type'] ?? 'Correspondence')),
                'document_category'     => trim((string) ($data['document_category'] ?? 'Incoming communications')),
                'title'                 => trim((string) ($data['title'] ?? $origName)),
                'description'           => trim((string) ($data['description'] ?? '')),
                'originating_office_id' => ! empty($data['originating_office_id']) ? (int) $data['originating_office_id'] : null,
                'receiving_office_id'   => ! empty($data['receiving_office_id']) ? (int) $data['receiving_office_id'] : null,
                'sender_name'           => trim((string) ($data['sender_name'] ?? '')) ?: null,
                'recipient_name'        => trim((string) ($data['recipient_name'] ?? '')) ?: null,
                'received_at'           => $now,
                'document_date'         => ! empty($data['document_date']) ? $data['document_date'] : date('Y-m-d'),
                'due_date'              => ! empty($data['due_date']) ? $data['due_date'] : null,
                'confidentiality_level' => $conf,
                'document_status'       => $status,
                'custodian_user_id'     => ! empty($data['custodian_user_id']) ? (int) $data['custodian_user_id'] : $actor,
                'physical_location'     => trim((string) ($data['physical_location'] ?? '')) ?: null,
                'keywords'              => trim((string) ($data['keywords'] ?? '')) ?: null,
                'tags'                  => trim((string) ($data['tags'] ?? '')) ?: null,
                'remarks'               => trim((string) ($data['remarks'] ?? '')) ?: null,
                'version_number'        => 1,
                'original_name'         => $origName,
                'storage_key'           => $key,
                'mime_type'             => (string) $mime,
                'file_size'             => (int) $file->getSize(),
                'checksum'              => $checksum,
                'search_text'           => trim(($data['title'] ?? '') . ' ' . ($data['keywords'] ?? '') . ' ' . ($data['description'] ?? '')),
                'qr_token_hash'         => hash('sha256', $token),
                'uploaded_by'           => $actor,
                'created_at'            => $now,
                'route_status'          => 'unrouted',
            ]);
            $docId = (int) $this->db->insertID();

            $this->db->table('tdms_document_versions')->insert([
                'document_id'      => $docId,
                'version_number'   => 1,
                'original_name'    => $origName,
                'storage_key'      => $key,
                'mime_type'        => (string) $mime,
                'file_size'        => (int) $file->getSize(),
                'checksum'         => $checksum,
                'revision_remarks' => 'Initial version.',
                'is_current'       => 1,
                'uploaded_by'      => $actor,
                'created_at'       => $now,
            ]);

            $base->audit($actor, 'document.registered', 'document', $docId, ['document_number' => $docNumber]);
            $this->db->transCommit();
            return ['id' => $docId, 'number' => $docNumber, 'token' => $token];
        } catch (Throwable $e) {
            $this->db->transRollback();
            @unlink($dir . $key);
            throw $e;
        }
    }

    public function createDocumentVersion(int $docId, string $remarks, int $actor, UploadedFile $file): int
    {
        $doc = $this->db->table('tdms_documents')->where('id', $docId)->where('deleted_at', null)->get()->getRowArray();
        if (! $doc) {
            throw new InvalidArgumentException('Document not found.');
        }
        $nextVer = ((int) ($doc['version_number'] ?? 1)) + 1;
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($file->getTempName());
        $ext = strtolower(pathinfo($file->getClientName(), PATHINFO_EXTENSION) ?: 'bin');
        $key = bin2hex(random_bytes(24)) . '.' . preg_replace('/[^a-z0-9]/', '', $ext);
        $dir = WRITEPATH . 'tdms-archive' . DIRECTORY_SEPARATOR;
        if (! $file->move($dir, $key)) {
            throw new DomainException('New version could not be stored.');
        }
        $now = gmdate('Y-m-d H:i:s');
        $origName = mb_substr(basename($file->getClientName()), 0, 200);
        $checksum = hash_file('sha256', $dir . $key);

        $this->db->transStart();
        $this->db->table('tdms_document_versions')->where('document_id', $docId)->update(['is_current' => 0]);
        $this->db->table('tdms_document_versions')->insert([
            'document_id'      => $docId,
            'version_number'   => $nextVer,
            'original_name'    => $origName,
            'storage_key'      => $key,
            'mime_type'        => (string) $mime,
            'file_size'        => (int) $file->getSize(),
            'checksum'         => $checksum,
            'revision_remarks' => trim($remarks) ?: 'Revised version ' . $nextVer,
            'is_current'       => 1,
            'uploaded_by'      => $actor,
            'created_at'       => $now,
        ]);
        $this->db->table('tdms_documents')->where('id', $docId)->update([
            'version_number' => $nextVer,
            'original_name'  => $origName,
            'storage_key'    => $key,
            'mime_type'      => (string) $mime,
            'file_size'      => (int) $file->getSize(),
            'checksum'       => $checksum,
            'updated_at'     => $now,
        ]);
        (new TransactionDocumentService($this->db))->audit($actor, 'document.version_created', 'document', $docId, ['version' => $nextVer]);
        $this->db->transComplete();
        return $nextVer;
    }

    public function dispatchDocumentRoutes(int $docId, string $mode, array $targets, string $instruction, ?string $deadline, int $actor): void
    {
        $doc = $this->db->table('tdms_documents')->where('id', $docId)->where('deleted_at', null)->get()->getRowArray();
        if (! $doc) {
            throw new InvalidArgumentException('Document not found.');
        }
        $mode = $mode === 'parallel' ? 'parallel' : 'sequential';
        $now = gmdate('Y-m-d H:i:s');
        $this->db->transStart();
        $step = 1;
        foreach ($targets as $target) {
            $officeId = (int) ($target['office_id'] ?? 0);
            $userId = (int) ($target['user_id'] ?? 0);
            if ($officeId <= 0 && $userId <= 0) {
                continue;
            }
            $this->db->table('tdms_document_routes')->insert([
                'document_id'      => $docId,
                'routing_mode'     => $mode,
                'step_order'       => $mode === 'parallel' ? 1 : $step++,
                'target_office_id' => $officeId > 0 ? $officeId : null,
                'target_user_id'   => $userId > 0 ? $userId : null,
                'instruction'      => trim($instruction) ?: null,
                'deadline_at'      => $deadline ? date('Y-m-d H:i:s', strtotime($deadline)) : null,
                'status'           => 'pending',
                'created_by'       => $actor,
                'created_at'       => $now,
            ]);
        }
        $this->db->table('tdms_documents')->where('id', $docId)->update([
            'document_status' => 'routed',
            'route_status'    => 'in_progress',
            'updated_at'      => $now,
        ]);
        (new TransactionDocumentService($this->db))->audit($actor, 'document.routed', 'document', $docId, ['mode' => $mode]);
        $this->db->transComplete();
    }

    public function actOnDocumentRoute(int $routeId, string $action, string $remarks, int $actor): void
    {
        $route = $this->db->table('tdms_document_routes')->where('id', $routeId)->get()->getRowArray();
        if (! $route) {
            throw new InvalidArgumentException('Routing step not found.');
        }
        $now = gmdate('Y-m-d H:i:s');
        $docId = (int) $route['document_id'];
        if ($action === 'acknowledge') {
            $this->db->table('tdms_document_routes')->where('id', $routeId)->update([
                'status'          => 'received',
                'acknowledged_at' => $now,
                'acknowledged_by' => $actor,
            ]);
            return;
        }
        $status = match ($action) {
            'approve' => 'approved',
            'reject'  => 'rejected',
            'return'  => 'returned',
            default   => throw new InvalidArgumentException('Invalid routing action.'),
        };
        $this->db->table('tdms_document_routes')->where('id', $routeId)->update([
            'status'         => $status,
            'action_remarks' => trim($remarks) ?: null,
            'acted_at'       => $now,
        ]);
        $pending = $this->db->table('tdms_document_routes')->where('document_id', $docId)->whereIn('status', ['pending', 'received'])->countAllResults();
        if ($status === 'rejected' || $status === 'returned') {
            $this->db->table('tdms_documents')->where('id', $docId)->update(['document_status' => $status, 'route_status' => $status, 'updated_at' => $now]);
        } elseif ($pending === 0) {
            $this->db->table('tdms_documents')->where('id', $docId)->update(['document_status' => 'approved', 'route_status' => 'completed', 'updated_at' => $now]);
        }
        (new TransactionDocumentService($this->db))->audit($actor, 'document.route_' . $status, 'document', $docId, ['route_id' => $routeId]);
    }

    public function softDeleteDocument(int $id, string $reason, string $password, int $actor): void
    {
        $user = $this->db->table('users')->where('id', $actor)->get()->getRowArray();
        if (! $user || ! password_verify($password, (string) $user['password'])) {
            throw new InvalidArgumentException('Password confirmation failed.');
        }
        $reason = trim($reason);
        if ($reason === '') {
            throw new InvalidArgumentException('Deletion reason is required.');
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('tdms_documents')->where('id', $id)->update([
            'deleted_at'      => $now,
            'deleted_by'      => $actor,
            'deletion_reason' => $reason,
            'updated_at'      => $now,
        ]);
        (new TransactionDocumentService($this->db))->audit($actor, 'document.soft_deleted', 'document', $id, ['reason' => $reason]);
    }

    public function getDocumentFull(int $id): ?array
    {
        $doc = $this->db->table('tdms_documents d')
            ->select('d.*, t.transaction_number, o1.office_name AS originating_office_name, o2.office_name AS receiving_office_name, u.fullname AS custodian_name')
            ->join('tdms_transactions t', 't.id = d.transaction_id', 'left')
            ->join('offices o1', 'o1.id = d.originating_office_id', 'left')
            ->join('offices o2', 'o2.id = d.receiving_office_id', 'left')
            ->join('users u', 'u.id = d.custodian_user_id', 'left')
            ->where('d.id', $id)
            ->where('d.deleted_at', null)
            ->get()
            ->getRowArray();
        if (! $doc) {
            return null;
        }
        $doc['versions'] = $this->db->table('tdms_document_versions v')
            ->select('v.*, u.fullname AS uploaded_by_name')
            ->join('users u', 'u.id = v.uploaded_by', 'left')
            ->where('v.document_id', $id)
            ->orderBy('v.version_number', 'DESC')
            ->get()->getResultArray();
        $doc['routes'] = $this->db->table('tdms_document_routes r')
            ->select('r.*, o.office_name, u.fullname AS target_user_name')
            ->join('offices o', 'o.id = r.target_office_id', 'left')
            ->join('users u', 'u.id = r.target_user_id', 'left')
            ->where('r.document_id', $id)
            ->orderBy('r.step_order', 'ASC')
            ->get()->getResultArray();
        $doc['shares'] = $this->db->table('tdms_document_shares s')
            ->select('s.*, o.office_name, u.fullname AS user_name')
            ->join('offices o', 'o.id = s.office_id', 'left')
            ->join('users u', 'u.id = s.user_id', 'left')
            ->where('s.document_id', $id)
            ->get()->getResultArray();
        return $doc;
    }

    public function queryDocumentsFiltered(array $filters, int $userId, int $userOfficeId, array $roleIds): array
    {
        $isAdmin = in_array(1, $roleIds, true);
        $builder = $this->db->table('tdms_documents d')
            ->select('d.*, t.transaction_number, o1.office_name AS originating_office_name, o2.office_name AS receiving_office_name')
            ->join('tdms_transactions t', 't.id = d.transaction_id', 'left')
            ->join('offices o1', 'o1.id = d.originating_office_id', 'left')
            ->join('offices o2', 'o2.id = d.receiving_office_id', 'left')
            ->where('d.deleted_at', null);

        if (! $isAdmin) {
            $builder->groupStart()
                ->whereIn('d.confidentiality_level', ['public', 'internal'])
                ->orWhere('d.uploaded_by', $userId)
                ->orWhere('d.custodian_user_id', $userId)
                ->orWhere('d.receiving_office_id', $userOfficeId)
                ->orWhere('d.originating_office_id', $userOfficeId)
                ->groupEnd();
        }
        if (! empty($filters['q'])) {
            $q = trim((string) $filters['q']);
            $builder->groupStart()->like('d.document_number', $q)->orLike('d.title', $q)->orLike('d.keywords', $q)->orLike('d.search_text', $q)->groupEnd();
        }
        if (! empty($filters['status'])) {
            $builder->where('d.document_status', $filters['status']);
        }
        if (! empty($filters['direction'])) {
            $builder->where('d.direction', $filters['direction']);
        }
        if (! empty($filters['confidentiality'])) {
            $builder->where('d.confidentiality_level', $filters['confidentiality']);
        }
        return $builder->orderBy('d.created_at', 'DESC')->limit(500)->get()->getResultArray();
    }
}
