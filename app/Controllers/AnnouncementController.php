<?php

namespace App\Controllers;

use App\Services\AnnouncementService;
use App\Services\Tdms\OperationsPlatformService;

class AnnouncementController extends BaseController
{
    private AnnouncementService $ann;

    public function __construct()
    {
        $this->ann = new AnnouncementService();
    }

    private function actor(): int
    {
        return (int) $this->session->get('userID');
    }

    public function index()
    {
        $filters = [
            'status'   => (string) $this->request->getGet('status'),
            'category' => (string) $this->request->getGet('category'),
            'q'        => (string) $this->request->getGet('q'),
        ];
        return view('announcements/index', array_merge($this->data, [
            'title'         => 'Announcement Board',
            'announcements' => $this->ann->listAll($filters),
            'filters'       => $filters,
            'offices'       => $this->ApplicationModel->getOffices(true),
            'roles'         => $this->ApplicationModel->getUserRole(),
            'users'         => (new OperationsPlatformService())->listUsers(),
        ]));
    }

    public function view(int $id)
    {
        $row = $this->ann->get($id);
        if (! $row) {
            return $this->response->setStatusCode(404)->setJSON(['error' => 'Announcement not found.']);
        }
        $this->ann->markRead($id, $this->actor());
        return $this->response->setJSON($row);
    }

    public function save()
    {
        $id = (int) $this->request->getPost('id');
        $file = $this->request->getFile('attachment');
        $this->ann->save($id > 0 ? $id : null, $this->request->getPost(), $this->actor(), $file);
        $this->session->setFlashdata('notif_success', 'Announcement saved.');
        return redirect()->to(base_url('announcements'));
    }

    public function setStatus(int $id, string $status)
    {
        if (in_array($status, ['published', 'draft', 'archived'], true)) {
            $this->ann->setStatus($id, $status, $this->actor());
            $this->session->setFlashdata('notif_success', 'Announcement status updated to ' . $status . '.');
        }
        return redirect()->to(base_url('announcements'));
    }

    public function delete(int $id)
    {
        $this->ann->softDelete($id);
        $this->session->setFlashdata('notif_success', 'Announcement deleted.');
        return redirect()->to(base_url('announcements'));
    }
}
