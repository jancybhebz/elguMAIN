<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use Throwable;

class NotificationService
{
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

        $users = $this->db->table('users')->select('id, office_id, email')->whereIn('id', $userIds)->get()->getResultArray();
        foreach ($users as $u) {
            $this->db->table('sys_notification_recipients')->insert([
                'notification_id' => $notifId,
                'user_id'         => (int) $u['id'],
                'office_id'       => $u['office_id'] ?: null,
                'is_read'         => 0,
                'is_archived'     => 0,
            ]);

            if ($sendEmail === 1 && ! empty($u['email']) && class_exists(SmtpDeliveryService::class)) {
                try {
                    (new SmtpDeliveryService())->send((string) $u['email'], $title, '<p>' . esc($message) . '</p>');
                } catch (Throwable) {
                    // Log-only; do not fail in-app notification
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

    public function saveTemplate(int $id, array $data): void
    {
        $this->db->table('sys_notification_templates')->where('id', $id)->update([
            'title_template'   => trim((string) $data['title_template']),
            'body_template'    => trim((string) $data['body_template']),
            'email_subject'    => trim((string) ($data['email_subject'] ?? '')),
            'email_body'       => trim((string) ($data['email_body'] ?? '')),
            'sms_body'         => trim((string) ($data['sms_body'] ?? '')),
            'default_priority' => $data['default_priority'] ?? 'normal',
            'active'           => ! empty($data['active']) ? 1 : 0,
            'updated_at'       => gmdate('Y-m-d H:i:s'),
        ]);
    }
}
