<?php

namespace App\Controllers;

use App\Services\NotificationService;
use App\Services\Tdms\OperationsPlatformService;

class NotificationController extends BaseController
{
    private NotificationService $notif;

    public function __construct()
    {
        $this->notif = new NotificationService();
    }

    private function actor(): int
    {
        return (int) $this->session->get('userID');
    }

    public function index()
    {
        $filters = [
            'category' => (string) $this->request->getGet('category'),
            'priority' => (string) $this->request->getGet('priority'),
            'status'   => (string) $this->request->getGet('status'),
            'archived' => (string) $this->request->getGet('archived'),
        ];
        $ops = new OperationsPlatformService();
        return view('notifications/index', array_merge($this->data, [
            'title'         => 'Notification Center',
            'notifications' => $this->notif->listForUser($this->actor(), $filters),
            'templates'     => $this->notif->listTemplates(),
            'filters'       => $filters,
            'users'         => $ops->listUsers(),
            'offices'       => $this->ApplicationModel->getOffices(true),
        ]));
    }

    public function dropdown()
    {
        $uid = $this->actor();
        return $this->response->setJSON([
            'unread' => $this->notif->getUnreadCount($uid),
            'items'  => $this->notif->getDropdownItems($uid, 8),
        ]);
    }

    public function markRead(int $recipientId)
    {
        $this->notif->markRead($recipientId, $this->actor());
        if ($this->request->isAJAX()) {
            return $this->response->setJSON(['ok' => true, 'csrfHash' => csrf_hash()]);
        }
        return redirect()->to(base_url('notifications'));
    }

    public function markAllRead()
    {
        $this->notif->markAllRead($this->actor());
        if ($this->request->isAJAX()) {
            return $this->response->setJSON(['ok' => true, 'csrfHash' => csrf_hash()]);
        }
        $this->session->setFlashdata('notif_success', 'All notifications marked as read.');
        return redirect()->to(base_url('notifications'));
    }

    public function archive(int $recipientId)
    {
        $this->notif->archive($recipientId, $this->actor());
        $this->session->setFlashdata('notif_success', 'Notification archived.');
        return redirect()->to(base_url('notifications'));
    }

    public function delete(int $recipientId)
    {
        $this->notif->delete($recipientId, $this->actor());
        $this->session->setFlashdata('notif_success', 'Notification removed.');
        return redirect()->to(base_url('notifications'));
    }

    public function send()
    {
        $targetType = (string) $this->request->getPost('target_type');
        $title = trim((string) $this->request->getPost('title'));
        $message = trim((string) $this->request->getPost('message'));
        $sendSms = (bool) $this->request->getPost('send_sms');
        $smsNumbers = [];
        if ($sendSms) {
            $smsNumbers = $this->parseSmsNumbers((string) $this->request->getPost('sms_mobile'));
            if ($smsNumbers === null) {
                $this->session->setFlashdata('notif_error', 'Enter a valid mobile number (7-18 digits, optional leading +).');
                return redirect()->to(base_url('notifications'))->withInput();
            }
        }
        $opts = [
            'title'      => $title,
            'message'    => $message,
            'category'   => (string) ($this->request->getPost('category') ?: 'System'),
            'priority'   => (string) ($this->request->getPost('priority') ?: 'normal'),
            'send_email' => (bool) $this->request->getPost('send_email'),
            'send_sms'   => $sendSms,
            'sms_mobile' => $smsNumbers,
            'created_by' => $this->actor(),
        ];

        if ($targetType === 'users') {
            $this->notif->dispatch('system_maintenance', (array) $this->request->getPost('user_ids'), ['message' => $message], $opts);
        } elseif ($targetType === 'departments') {
            $this->notif->sendToDepartments('system_maintenance', (array) $this->request->getPost('office_ids'), ['message' => $message], $opts);
        } else {
            $this->notif->sendSystemWide('system_maintenance', ['message' => $message], $opts);
        }

        $this->session->setFlashdata('notif_success', 'Notification dispatched.');
        return redirect()->to(base_url('notifications'));
    }

    /**
     * Parses and validates one or more comma-separated mobile numbers.
     *
     * @return list<string>|null
     */
    private function parseSmsNumbers(string $raw): ?array
    {
        $parts = array_values(array_filter(array_map('trim', explode(',', $raw)), static fn (string $v): bool => $v !== ''));
        if ($parts === []) {
            return null;
        }
        foreach ($parts as $number) {
            if (preg_match('/\A\+?[0-9]{7,18}\z/', $number) !== 1) {
                return null;
            }
        }
        return array_values(array_unique($parts));
    }

    public function saveTemplate(int $id)
    {
        $this->notif->saveTemplate($id, $this->request->getPost());
        $this->session->setFlashdata('notif_success', 'Notification template updated.');
        return redirect()->to(base_url('notifications') . '#templates');
    }
}
