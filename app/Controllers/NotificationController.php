<?php

namespace App\Controllers;

use App\Services\NotificationService;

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
        return view('notifications/index', array_merge($this->data, [
            'title'               => 'Notification Center',
            'notifications'       => $this->notif->listForUser($this->actor(), $filters),
            'templates'           => $this->notif->listTemplates(),
            'templateCategories'  => $this->notif->getTemplateCategories(),
            'templateVariableMap' => $this->notif->getTemplateVariableMap(),
            'filters'             => $filters,
            'users'               => $this->notif->listUsersWithHrMobile(),
            'offices'             => $this->ApplicationModel->getOffices(true),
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
        $templateKey = trim((string) $this->request->getPost('template_key'));
        if ($templateKey === '' || preg_match('/\A[A-Za-z0-9_-]{2,60}\z/', $templateKey) !== 1 || ! $this->notif->templateKeyExists($templateKey)) {
            $templateKey = 'system_maintenance';
        }
        $title = trim((string) $this->request->getPost('title'));
        $message = trim((string) $this->request->getPost('message'));
        $sendSms = (bool) $this->request->getPost('send_sms');
        $smsNumbers = [];
        if ($sendSms) {
            $smsRaw = trim((string) $this->request->getPost('sms_mobile'));
            $manualNumbers = $smsRaw === '' ? [] : $this->parseSmsNumbers($smsRaw);
            if ($manualNumbers === null) {
                $this->session->setFlashdata('notif_error', 'Enter a valid mobile number (7-18 digits, optional leading +).');
                return redirect()->to(base_url('notifications'))->withInput();
            }
            $mappedNumbers = $targetType === 'users'
                ? $this->notif->resolveHrMobilesForUsers((array) $this->request->getPost('user_ids'))
                : [];
            $smsNumbers = array_values(array_unique(array_merge($mappedNumbers, $manualNumbers)));
            if ($smsNumbers === []) {
                $this->session->setFlashdata('notif_error', 'Enter a valid mobile number or select employees with an attached HR mobile number.');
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
            $this->notif->dispatch($templateKey, (array) $this->request->getPost('user_ids'), ['message' => $message], $opts);
        } elseif ($targetType === 'departments') {
            $this->notif->sendToDepartments($templateKey, (array) $this->request->getPost('office_ids'), ['message' => $message], $opts);
        } else {
            $this->notif->sendSystemWide($templateKey, ['message' => $message], $opts);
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
        $normalized = [];
        foreach ($parts as $number) {
            $clean = preg_replace('/[\s\-()]+/', '', $number);
            if (! is_string($clean) || preg_match('/\A\+?[0-9]{7,18}\z/', $clean) !== 1) {
                return null;
            }
            $normalized[] = $clean;
        }
        return array_values(array_unique($normalized));
    }

    public function createTemplate()
    {
        $post = (array) $this->request->getPost();
        $error = $this->validateTemplateInput($post, null);
        if ($error !== null) {
            $this->session->setFlashdata('notif_error', $error);
            return redirect()->to(base_url('notifications') . '#templates')->withInput();
        }

        $this->notif->createTemplate($post);
        $this->session->setFlashdata('notif_success', 'Notification template created.');
        return redirect()->to(base_url('notifications') . '#templates');
    }

    public function saveTemplate(int $id)
    {
        $post = (array) $this->request->getPost();
        $error = $this->validateTemplateInput($post, $id);
        if ($error !== null) {
            $this->session->setFlashdata('notif_error', $error);
            return redirect()->to(base_url('notifications') . '#templates')->withInput();
        }

        $this->notif->saveTemplate($id, $post);
        $this->session->setFlashdata('notif_success', 'Notification template updated.');
        return redirect()->to(base_url('notifications') . '#templates');
    }

    public function deleteTemplate(int $id)
    {
        $this->notif->deleteTemplate($id);
        $this->session->setFlashdata('notif_success', 'Notification template deleted.');
        return redirect()->to(base_url('notifications') . '#templates');
    }

    private function validateTemplateInput(array $post, ?int $excludeId): ?string
    {
        $key = trim((string) ($post['template_key'] ?? ''));
        $title = trim((string) ($post['title_template'] ?? ''));
        $body = trim((string) ($post['body_template'] ?? ''));
        $category = trim((string) ($post['category'] ?? ''));

        if ($key === '' || preg_match('/\A[A-Za-z0-9_-]{2,60}\z/', $key) !== 1) {
            return 'Template key must be 2-60 characters using letters, numbers, underscores, or hyphens.';
        }
        if ($this->notif->templateKeyExists($key, $excludeId)) {
            return 'Template key already exists.';
        }
        if (! in_array($category, $this->notif->getTemplateCategories(), true)) {
            return 'Choose a valid notification category.';
        }
        if ($title === '' || mb_strlen($title) > 240) {
            return 'Title template is required (max 240 characters).';
        }
        if ($body === '') {
            return 'Body template is required.';
        }

        return null;
    }
}
