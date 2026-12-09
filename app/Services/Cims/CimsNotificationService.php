<?php

namespace App\Services\Cims;

use CodeIgniter\Database\BaseConnection;
use Config\Encryption;
use RuntimeException;

class CimsNotificationService
{
    private const MAX_ATTEMPTS = 5;

    public function __construct(private ?BaseConnection $db = null, private ?Encryption $encryption = null)
    {
        $this->db ??= db_connect();
        $this->encryption ??= config('Encryption');
    }

    public function queueEmail(int $userId, string $eventCode, string $subject, string $body): ?int
    {
        if ($userId < 1 || ! preg_match('/^[a-z][a-z0-9_.-]{2,59}$/', $eventCode)) {
            throw new RuntimeException('The notification request is invalid.');
        }
        $this->assertEncryptionKey();
        $preference = $this->db->table('cims_notification_preferences')->where(['user_id' => $userId, 'channel' => 'email'])->get()->getRowArray();
        if ($preference !== null && (int) $preference['enabled'] !== 1) {
            return null;
        }
        $encrypted = base64_encode(service('encrypter')->encrypt(json_encode([
            'subject' => mb_substr(strip_tags($subject), 0, 180),
            'body' => mb_substr(strip_tags($body), 0, 5000),
        ], JSON_THROW_ON_ERROR)));
        $this->db->table('cims_notification_queue')->insert([
            'user_id' => $userId, 'event_code' => $eventCode, 'channel' => 'email',
            'payload_encrypted' => $encrypted, 'status' => 'pending', 'attempts' => 0,
            'next_attempt_at' => gmdate('Y-m-d H:i:s'), 'created_at' => gmdate('Y-m-d H:i:s'),
        ]);
        return (int) $this->db->insertID();
    }

    public function dispatchPending(int $limit = 50): array
    {
        if (! filter_var(env('CIMS_MAIL_ENABLED', false), FILTER_VALIDATE_BOOLEAN)) {
            return ['enabled' => false, 'sent' => 0, 'failed' => 0];
        }
        $limit = min(100, max(1, $limit));
        $now = gmdate('Y-m-d H:i:s');
        $staleLock = gmdate('Y-m-d H:i:s', time() - 900);
        $this->db->table('cims_notification_queue')->where('status', 'sending')->where('locked_at <=', $staleLock)->update([
            'status' => 'pending', 'locked_at' => null, 'last_error_code' => 'WORKER_RESTARTED',
        ]);
        $items = $this->db->table('cims_notification_queue')->where('channel', 'email')->where('status', 'pending')
            ->where('next_attempt_at <=', $now)->orderBy('id')->limit($limit)->get()->getResultArray();
        $sent = 0;
        $failed = 0;
        foreach ($items as $item) {
            $this->db->transBegin();
            $this->db->table('cims_notification_queue')->where(['id' => $item['id'], 'status' => 'pending'])->update([
                'status' => 'sending', 'locked_at' => $now,
            ]);
            if ($this->db->affectedRows() !== 1) {
                $this->db->transRollback();
                continue;
            }
            $this->db->transCommit();
            $result = $this->sendEmail($item);
            if ($result) {
                $sent++;
            } else {
                $failed++;
            }
        }
        return ['enabled' => true, 'sent' => $sent, 'failed' => $failed];
    }

    private function sendEmail(array $item): bool
    {
        $attempt = (int) $item['attempts'] + 1;
        $status = 'sent';
        $provider = 'configured-smtp';
        $code = null;
        try {
            $user = $this->db->table('users')->select('username')->where('id', $item['user_id'])->get()->getRowArray();
            if ($user === null || filter_var($user['username'], FILTER_VALIDATE_EMAIL) === false) {
                throw new RuntimeException('RECIPIENT_UNAVAILABLE');
            }
            $payload = json_decode(service('encrypter')->decrypt(base64_decode($item['payload_encrypted'], true)), true, 8, JSON_THROW_ON_ERROR);
            $settings = (new \App\Services\SystemMessagingSettings())->get('email');
            if (empty($settings['provider'])) throw new RuntimeException('EMAIL_PROVIDER_UNCONFIGURED');
            $body=(new \App\Services\TemplateDesignerService())->renderEmail('notification.cims.email',['subject'=>(string)($payload['subject']??''),'body'=>(string)($payload['body']??'')],(string)($payload['body']??'A new update is available in your citizen portal.'));
            (new \App\Services\SmtpDeliveryService())->send(
                $settings,
                $user['username'],
                (string) ($payload['subject'] ?? 'Municipal CIMS notification'),
                $body,
                true
            );
        } catch (\Throwable $exception) {
            $status = 'failed';
            $code = preg_match('/^[A-Z_]{3,60}$/', $exception->getMessage()) === 1 ? $exception->getMessage() : 'DELIVERY_FAILED';
        }
        $this->db->table('cims_notification_attempts')->insert([
            'queue_id' => $item['id'], 'channel' => 'email', 'provider' => $provider,
            'status' => $status, 'response_code' => $code, 'attempted_at' => gmdate('Y-m-d H:i:s'),
        ]);
        if ($status === 'sent') {
            $this->db->table('cims_notification_queue')->where('id', $item['id'])->update([
                'status' => 'sent', 'attempts' => $attempt, 'sent_at' => gmdate('Y-m-d H:i:s'), 'payload_encrypted' => '',
                'locked_at' => null,
            ]);
            return true;
        }
        $delay = min(3600, 60 * (2 ** min($attempt - 1, 6)));
        $this->db->table('cims_notification_queue')->where('id', $item['id'])->update([
            'status' => $attempt >= self::MAX_ATTEMPTS ? 'failed' : 'pending',
            'attempts' => $attempt, 'last_error_code' => $code,
            'next_attempt_at' => gmdate('Y-m-d H:i:s', time() + $delay),
            'locked_at' => null,
        ]);
        return false;
    }

    private function assertEncryptionKey(): void
    {
        if ($this->encryption->key === '') {
            throw new RuntimeException('Configure the CI4 encryption key before using portal notifications.');
        }
    }
}
