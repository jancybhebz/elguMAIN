<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use Throwable;

class NotificationService
{
    private const TEMPLATE_CATEGORIES = [
        'Transactions',
        'Documents',
        'SLA',
        'Announcements',
        'Messages',
        'System',
    ];

    private const CATEGORY_VARIABLE_MAP = [
        'Transactions'  => ['{number}', '{subject}', '{assignee}', '{status}'],
        'Documents'     => ['{number}', '{title}'],
        'SLA'           => ['{number}', '{due_at}'],
        'Announcements' => ['{title}'],
        'Messages'      => ['{sender}', '{subject}'],
        'System'        => ['{username}', '{message}'],
    ];

    private BaseConnection $db;
    private ?SystemMessagingSettings $messagingSettings;
    private ?HuaweiSmsGateway $smsGateway;

    public function __construct(
        ?BaseConnection $db = null,
        ?SystemMessagingSettings $messagingSettings = null,
        ?HuaweiSmsGateway $smsGateway = null
    ) {
        $this->db = $db ?? db_connect();
        $this->messagingSettings = $messagingSettings;
        $this->smsGateway = $smsGateway;
    }

    public function dispatch(string $typeKey, array $userIds, array $tokens = [], array $options = []): int
    {
        $userIds = array_values(array_unique(array_filter(array_map('intval', $userIds), static fn (int $id): bool => $id > 0)));
        if ($userIds === []) {
            return 0;
        }

        $tpl = $this->db->table('sys_notification_templates')->where('template_key', $typeKey)->get()->getRowArray();
        $title = (string) ($options['title'] ?? ($tpl['title_template'] ?? 'System Notification'));
        $message = (string) ($options['message'] ?? ($tpl['body_template'] ?? ''));
        $category = (string) ($options['category'] ?? ($tpl['category'] ?? 'System'));
        $priority = (string) ($options['priority'] ?? ($tpl['default_priority'] ?? 'normal'));

        foreach ($tokens as $k => $v) {
            $title = str_replace('{' . $k . '}', (string) $v, $title);
            $message = str_replace('{' . $k . '}', (string) $v, $message);
        }

        $now = gmdate('Y-m-d H:i:s');
        $sendEmail = ! empty($options['send_email']) ? 1 : 0;
        $sendSms = ! empty($options['send_sms']) ? 1 : 0;

        $this->db->table('sys_notifications')->insert([
            'category'     => $category,
            'type_key'     => $typeKey,
            'priority'     => $priority,
            'title'        => mb_substr($title, 0, 240),
            'message'      => $message,
            'link_url'     => $options['link_url'] ?? null,
            'related_type' => $options['related_type'] ?? null,
            'related_id'   => ! empty($options['related_id']) ? (int) $options['related_id'] : null,
            'created_by'   => $options['created_by'] ?? null,
            'send_email'   => $sendEmail,
            'send_sms'     => $sendSms,
            'created_at'   => $now,
        ]);
        $notifId = (int) $this->db->insertID();

        $hasHrEmail = $this->db->fieldExists('emp_number', 'users') && $this->db->tableExists('tblemppersonal');
        $userBuilder = $this->db->table('users u');
        if ($hasHrEmail) {
            $userBuilder->select('u.id, u.office_id, u.username, p.email AS hr_email')
                ->join('tblemppersonal p', 'p.empNumber = u.emp_number', 'left');
        } else {
            $userBuilder->select('u.id, u.office_id, u.username');
        }
        $users = $userBuilder->whereIn('u.id', $userIds)->get()->getResultArray();

        $emailSettings = [];
        if ($sendEmail === 1 && class_exists(SmtpDeliveryService::class)) {
            try {
                $emailSettings = ($this->messagingSettings ?? new SystemMessagingSettings())->get('email');
            } catch (Throwable $e) {
                log_message('error', 'Notification email settings load failed: {error}', ['error' => $e->getMessage()]);
            }
        }
        $smtp = (! empty($emailSettings['provider']) && class_exists(SmtpDeliveryService::class)) ? new SmtpDeliveryService() : null;

        foreach ($users as $u) {
            $this->db->table('sys_notification_recipients')->insert([
                'notification_id' => $notifId,
                'user_id'         => (int) $u['id'],
                'office_id'       => $u['office_id'] ?: null,
                'is_read'         => 0,
                'is_archived'     => 0,
            ]);

            if ($smtp !== null) {
                $recipientEmail = '';
                foreach ([$u['hr_email'] ?? '', $u['username'] ?? ''] as $candidate) {
                    $candidate = trim((string) $candidate);
                    if ($candidate !== '' && filter_var($candidate, FILTER_VALIDATE_EMAIL) !== false) {
                        $recipientEmail = $candidate;
                        break;
                    }
                }
                if ($recipientEmail !== '') {
                    try {
                        $smtp->send($emailSettings, $recipientEmail, $title, '<p>' . esc($message) . '</p>', true);
                    } catch (Throwable $e) {
                        log_message('error', 'Notification email delivery failed: {error}', ['error' => $e->getMessage()]);
                    }
                }
            }
        }

        if ($sendSms === 1 && ! empty($options['sms_mobile'])) {
            $this->dispatchSms($options['sms_mobile'], $title, $message);
        }

        return $notifId;
    }

    /**
     * Sends SMS to one or more defined mobile numbers when SMS is configured.
     *
     * @param string|array<int, string> $recipients
     */
    private function dispatchSms(string|array $recipients, string $title, string $message): void
    {
        $numbers = is_array($recipients)
            ? $recipients
            : array_map('trim', explode(',', $recipients));
        $numbers = array_values(array_unique(array_filter($numbers, static fn (string $n): bool => $n !== '')));
        if ($numbers === []) {
            return;
        }

        try {
            $settings = ($this->messagingSettings ?? new SystemMessagingSettings())->get('sms');
        } catch (Throwable $e) {
            log_message('error', 'Notification SMS settings load failed: {error}', ['error' => $e->getMessage()]);
            return;
        }

        if (empty($settings['provider'])) {
            return;
        }

        $smsText = trim($title) !== '' ? trim($title) . ': ' . $message : $message;
        $gateway = $this->smsGateway ?? new HuaweiSmsGateway();
        foreach ($numbers as $number) {
            try {
                $gateway->send($settings, $number, $smsText);
            } catch (Throwable $e) {
                log_message('error', 'Notification SMS delivery failed for {number}: {error}', [
                    'number' => $number,
                    'error'  => $e->getMessage(),
                ]);
            }
        }
    }

    public function sendToDepartments(string $typeKey, array $officeIds, array $tokens = [], array $options = []): int
    {
        $officeIds = array_values(array_unique(array_filter(array_map('intval', $officeIds))));
        if ($officeIds === []) {
            return 0;
        }
        $users = $this->db->table('users')->select('id')->whereIn('office_id', $officeIds)->get()->getResultArray();
        return $this->dispatch($typeKey, array_column($users, 'id'), $tokens, $options);
    }

    public function sendSystemWide(string $typeKey, array $tokens = [], array $options = []): int
    {
        $users = $this->db->table('users')->select('id')->get()->getResultArray();
        return $this->dispatch($typeKey, array_column($users, 'id'), $tokens, $options);
    }

    public function getUnreadCount(int $userId): int
    {
        if ($userId <= 0 || ! $this->db->tableExists('sys_notification_recipients')) {
            return 0;
        }
        return (int) $this->db->table('sys_notification_recipients')
            ->where(['user_id' => $userId, 'is_read' => 0, 'is_archived' => 0, 'deleted_at' => null])
            ->countAllResults();
    }

    public function getDropdownItems(int $userId, int $limit = 8): array
    {
        if ($userId <= 0 || ! $this->db->tableExists('sys_notification_recipients')) {
            return [];
        }
        return $this->db->table('sys_notification_recipients r')
            ->select('r.id AS recipient_id, r.is_read, n.id, n.category, n.priority, n.title, n.message, n.link_url, n.created_at')
            ->join('sys_notifications n', 'n.id = r.notification_id')
            ->where(['r.user_id' => $userId, 'r.is_archived' => 0, 'r.deleted_at' => null])
            ->orderBy('n.created_at', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }

    public function listForUser(int $userId, array $filters = []): array
    {
        $builder = $this->db->table('sys_notification_recipients r')
            ->select('r.id AS recipient_id, r.is_read, r.read_at, r.is_archived, n.*')
            ->join('sys_notifications n', 'n.id = r.notification_id')
            ->where('r.user_id', $userId)
            ->where('r.deleted_at', null);

        if (($filters['archived'] ?? '0') === '1') {
            $builder->where('r.is_archived', 1);
        } else {
            $builder->where('r.is_archived', 0);
        }
        if (! empty($filters['category'])) {
            $builder->where('n.category', $filters['category']);
        }
        if (! empty($filters['priority'])) {
            $builder->where('n.priority', $filters['priority']);
        }
        if (($filters['status'] ?? '') === 'unread') {
            $builder->where('r.is_read', 0);
        } elseif (($filters['status'] ?? '') === 'read') {
            $builder->where('r.is_read', 1);
        }

        return $builder->orderBy('n.created_at', 'DESC')->limit(200)->get()->getResultArray();
    }

    public function markRead(int $recipientId, int $userId): void
    {
        $this->db->table('sys_notification_recipients')
            ->where(['id' => $recipientId, 'user_id' => $userId])
            ->update(['is_read' => 1, 'read_at' => gmdate('Y-m-d H:i:s')]);
    }

    public function markAllRead(int $userId): void
    {
        $this->db->table('sys_notification_recipients')
            ->where(['user_id' => $userId, 'is_read' => 0])
            ->update(['is_read' => 1, 'read_at' => gmdate('Y-m-d H:i:s')]);
    }

    public function archive(int $recipientId, int $userId): void
    {
        $this->db->table('sys_notification_recipients')
            ->where(['id' => $recipientId, 'user_id' => $userId])
            ->update(['is_archived' => 1, 'archived_at' => gmdate('Y-m-d H:i:s')]);
    }

    public function delete(int $recipientId, int $userId): void
    {
        $this->db->table('sys_notification_recipients')
            ->where(['id' => $recipientId, 'user_id' => $userId])
            ->update(['deleted_at' => gmdate('Y-m-d H:i:s')]);
    }

    public function listTemplates(): array
    {
        return $this->db->table('sys_notification_templates')->orderBy('category', 'ASC')->orderBy('template_key', 'ASC')->get()->getResultArray();
    }

    /**
     * @return list<string>
     */
    public function getTemplateCategories(): array
    {
        return self::TEMPLATE_CATEGORIES;
    }

    /**
     * @return array<string, list<string>>
     */
    public function getTemplateVariableMap(): array
    {
        return self::CATEGORY_VARIABLE_MAP;
    }

    public function templateKeyExists(string $templateKey, ?int $excludeId = null): bool
    {
        $builder = $this->db->table('sys_notification_templates')->where('template_key', trim($templateKey));
        if ($excludeId !== null && $excludeId > 0) {
            $builder->where('id !=', $excludeId);
        }
        return $builder->countAllResults() > 0;
    }

    public function createTemplate(array $data): int
    {
        $this->db->table('sys_notification_templates')->insert($this->buildTemplatePayload($data, true));
        return (int) $this->db->insertID();
    }

    public function saveTemplate(int $id, array $data): void
    {
        $this->db->table('sys_notification_templates')->where('id', $id)->update($this->buildTemplatePayload($data, false));
    }

    public function deleteTemplate(int $id): void
    {
        $this->db->table('sys_notification_templates')->where('id', $id)->delete();
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function listUsersWithHrMobile(): array
    {
        $hasEmpNumber = $this->db->fieldExists('emp_number', 'users');
        $hasHrTable = $hasEmpNumber && $this->db->tableExists('tblemppersonal');

        $builder = $this->db->table('users u');
        if ($hasHrTable) {
            $builder->select('u.id, u.fullname, u.username, u.office_id, u.role, u.emp_number, p.Mobile AS hr_mobile')
                ->join('tblemppersonal p', 'p.empNumber = u.emp_number', 'left');
        } elseif ($hasEmpNumber) {
            $builder->select('u.id, u.fullname, u.username, u.office_id, u.role, u.emp_number');
        } else {
            $builder->select('u.id, u.fullname, u.username, u.office_id, u.role');
        }

        $rows = $builder->orderBy('u.fullname', 'ASC')->get()->getResultArray();
        foreach ($rows as &$row) {
            $row['emp_number'] = (string) ($row['emp_number'] ?? '');
            $row['hr_mobile'] = $this->normalizeMobileNumber($row['hr_mobile'] ?? '');
        }
        unset($row);

        return $rows;
    }

    /**
     * Resolves unique valid mobile numbers from attached HR employees for the given user IDs.
     *
     * @param array<int, int|string> $userIds
     * @return list<string>
     */
    public function resolveHrMobilesForUsers(array $userIds): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', $userIds), static fn (int $id): bool => $id > 0)));
        if ($ids === [] || ! $this->db->fieldExists('emp_number', 'users') || ! $this->db->tableExists('tblemppersonal')) {
            return [];
        }

        $rows = $this->db->table('users u')
            ->select('p.Mobile AS hr_mobile')
            ->join('tblemppersonal p', 'p.empNumber = u.emp_number', 'inner')
            ->whereIn('u.id', $ids)
            ->get()
            ->getResultArray();

        $numbers = [];
        foreach ($rows as $row) {
            $mobile = $this->normalizeMobileNumber($row['hr_mobile'] ?? '');
            if ($mobile !== '') {
                $numbers[] = $mobile;
            }
        }

        return array_values(array_unique($numbers));
    }

    public function normalizeMobileNumber(?string $raw): string
    {
        $cleaned = preg_replace('/[\s\-()]+/', '', trim((string) $raw));
        if (! is_string($cleaned) || $cleaned === '') {
            return '';
        }
        return preg_match('/\A\+?[0-9]{7,18}\z/', $cleaned) === 1 ? $cleaned : '';
    }

    /**
     * @return array<string, mixed>
     */
    private function buildTemplatePayload(array $data, bool $isCreate): array
    {
        $category = trim((string) ($data['category'] ?? 'System'));
        if (! in_array($category, self::TEMPLATE_CATEGORIES, true)) {
            $category = 'System';
        }
        $priority = trim((string) ($data['default_priority'] ?? 'normal'));
        if (! in_array($priority, ['normal', 'high', 'urgent'], true)) {
            $priority = 'normal';
        }

        $payload = [
            'title_template'   => trim((string) ($data['title_template'] ?? '')),
            'body_template'    => trim((string) ($data['body_template'] ?? '')),
            'email_subject'    => trim((string) ($data['email_subject'] ?? '')),
            'email_body'       => trim((string) ($data['email_body'] ?? '')),
            'sms_body'         => trim((string) ($data['sms_body'] ?? '')),
            'default_priority' => $priority,
            'active'           => ! empty($data['active']) ? 1 : 0,
            'updated_at'       => gmdate('Y-m-d H:i:s'),
        ];

        if ($isCreate || array_key_exists('template_key', $data)) {
            $payload['template_key'] = trim((string) ($data['template_key'] ?? ''));
        }
        if ($isCreate || array_key_exists('category', $data)) {
            $payload['category'] = $category;
        }

        return $payload;
    }
}
