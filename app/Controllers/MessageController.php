<?php

namespace App\Controllers;

use App\Services\MessageService;
use App\Services\Tdms\OperationsPlatformService;

class MessageController extends BaseController
{
    private MessageService $msg;

    public function __construct()
    {
        $this->msg = new MessageService();
    }

    private function actor(): int
    {
        return (int) $this->session->get('userID');
    }

    public function index()
    {
        $folder = (string) ($this->request->getGet('folder') ?: 'inbox');
        $q = (string) $this->request->getGet('q');
        return view('messages/index', array_merge($this->data, [
            'title'   => 'Internal Message Board',
            'folder'  => $folder,
            'q'       => $q,
            'threads' => $this->msg->listThreads($this->actor(), $folder, ['q' => $q]),
            'offices' => $this->ApplicationModel->getOffices(true),
            'users'   => (new OperationsPlatformService())->listUsers(),
        ]));
    }

    public function thread(int $threadId)
    {
        $thread = $this->msg->getThread($threadId, $this->actor());
        if (! $thread) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Thread not found.']);
        }
        return $this->response->setJSON($thread);
    }

    public function create()
    {
        try {
            $officeId = (int) ($this->data['user']['office_id'] ?? 0) ?: null;
            $this->msg->createThread($this->actor(), $officeId, $this->request->getPost(), $this->request->getFileMultiple('attachments') ?? []);
            $this->session->setFlashdata('notif_success', 'Message sent.');
        } catch (\Throwable $e) {
            $this->session->setFlashdata('notif_error', $e->getMessage());
        }
        return redirect()->to(base_url('messages'));
    }

    public function reply(int $threadId)
    {
        try {
            $officeId = (int) ($this->data['user']['office_id'] ?? 0) ?: null;
            $this->msg->reply($threadId, $this->actor(), $officeId, (string) $this->request->getPost('body'), $this->request->getFileMultiple('attachments') ?? []);
            $this->session->setFlashdata('notif_success', 'Reply sent.');
        } catch (\Throwable $e) {
            $this->session->setFlashdata('notif_error', $e->getMessage());
        }
        return redirect()->to(base_url('messages'));
    }

    public function move(int $threadId, string $folder)
    {
        $this->msg->moveToFolder($threadId, $this->actor(), $folder);
        $this->session->setFlashdata('notif_success', 'Thread moved to ' . $folder . '.');
        return redirect()->to(base_url('messages?folder=' . $folder));
    }
}
