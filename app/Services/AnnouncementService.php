<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\Files\UploadedFile;

class AnnouncementService
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    public function archiveExpired(): void
    {
        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('sys_announcements')
            ->where('status', 'published')
            ->where('expires_at <', $now)
            ->where('expires_at !=', null)
            ->update(['status' => 'archived', 'updated_at' => $now]);
    }

    public function listAll(array $filters = []): array
    {
        $this->archiveExpired();
        $builder = $this->db->table('sys_announcements a')
            ->select('a.*, u.fullname AS author_name')
            ->join('users u', 'u.id = a.created_by', 'left')
            ->where('a.deleted_at', null);

        if (! empty($filters['status'])) {
            $builder->where('a.status', $filters['status']);
        }
        if (! empty($filters['category'])) {
            $builder->where('a.category', $filters['category']);
        }
        if (! empty($filters['q'])) {
            $q = trim((string) $filters['q']);
            $builder->groupStart()->like('a.title', $q)->orLike('a.body', $q)->groupEnd();
        }

        return $builder->orderBy('a.is_pinned', 'DESC')->orderBy('a.is_featured', 'DESC')->orderBy('a.created_at', 'DESC')->limit(200)->get()->getResultArray();
    }

    public function listRecentPublished(int $limit = 5): array
    {
        if (! $this->db->tableExists('sys_announcements')) {
            return [];
        }
        $this->archiveExpired();
        return $this->db->table('sys_announcements a')
            ->select('a.*, u.fullname AS author_name')
            ->join('users u', 'u.id = a.created_by', 'left')
            ->where('a.status', 'published')
            ->where('a.deleted_at', null)
            ->orderBy('a.is_pinned', 'DESC')
            ->orderBy('a.publish_at', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }

    public function get(int $id): ?array
    {
        $row = $this->db->table('sys_announcements a')
            ->select('a.*, u.fullname AS author_name')
            ->join('users u', 'u.id = a.created_by', 'left')
            ->where('a.id', $id)
            ->where('a.deleted_at', null)
            ->get()
            ->getRowArray();
        if (! $row) {
            return null;
        }
        $row['reads'] = $this->db->table('sys_announcement_reads r')
            ->select('r.read_at, u.fullname, u.username')
            ->join('users u', 'u.id = r.user_id')
            ->where('r.announcement_id', $id)
            ->orderBy('r.read_at', 'DESC')
            ->get()->getResultArray();
        return $row;
    }

    public function save(?int $id, array $data, int $actor, ?UploadedFile $attachment = null): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $status = ($data['status'] ?? 'draft') === 'published' ? 'published' : 'draft';
        $targets = (array) ($data['audience_targets'] ?? []);

        $payload = [
            'title'                 => trim((string) $data['title']),
            'body'                  => trim((string) $data['body']),
            'category'              => trim((string) ($data['category'] ?? 'General')),
            'priority'              => in_array($data['priority'] ?? 'normal', ['low', 'normal', 'high', 'urgent'], true) ? $data['priority'] : 'normal',
            'audience_type'         => trim((string) ($data['audience_type'] ?? 'all')),
            'audience_targets_json' => json_encode(array_values($targets)),
            'publish_at'            => ! empty($data['publish_at']) ? date('Y-m-d H:i:s', strtotime((string) $data['publish_at'])) : ($status === 'published' ? $now : null),
            'expires_at'            => ! empty($data['expires_at']) ? date('Y-m-d H:i:s', strtotime((string) $data['expires_at'])) : null,
            'status'                => $status,
            'is_featured'           => ! empty($data['is_featured']) ? 1 : 0,
            'is_pinned'             => ! empty($data['is_pinned']) ? 1 : 0,
            'updated_at'            => $now,
        ];

        if ($attachment !== null && $attachment->isValid() && ! $attachment->hasMoved()) {
            $dir = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'announcements' . DIRECTORY_SEPARATOR;
            if (! is_dir($dir)) {
                mkdir($dir, 0750, true);
            }
            $key = bin2hex(random_bytes(16)) . '.' . $attachment->getExtension();
            $attachment->move($dir, $key);
            $payload['attachment_path'] = $key;
            $payload['attachment_name'] = mb_substr(basename($attachment->getClientName()), 0, 200);
        }

        if ($id !== null && $id > 0) {
            $this->db->table('sys_announcements')->where('id', $id)->update($payload);
            $annId = $id;
        } else {
            $payload['created_by'] = $actor;
            $payload['created_at'] = $now;
            if ($status === 'published') {
                $payload['published_by'] = $actor;
            }
            $this->db->table('sys_announcements')->insert($payload);
            $annId = (int) $this->db->insertID();
        }

        if ($status === 'published') {
            $this->notifyAudience($annId, $payload['title'], $payload['audience_type'], $targets, $actor);
        }

        return $annId;
    }

    private function notifyAudience(int $annId, string $title, string $audienceType, array $targets, int $actor): void
    {
        $notif = new NotificationService($this->db);
        $opts = ['link_url' => 'announcements', 'related_type' => 'announcement', 'related_id' => $annId, 'created_by' => $actor];
        if ($audienceType === 'departments' && $targets !== []) {
            $notif->sendToDepartments('new_announcement', $targets, ['title' => $title], $opts);
        } elseif ($audienceType === 'users' && $targets !== []) {
            $notif->dispatch('new_announcement', $targets, ['title' => $title], $opts);
        } else {
            $notif->sendSystemWide('new_announcement', ['title' => $title], $opts);
        }
    }

    public function setStatus(int $id, string $status, int $actor): void
    {
        $now = gmdate('Y-m-d H:i:s');
        $update = ['status' => $status, 'updated_at' => $now];
        if ($status === 'published') {
            $update['publish_at'] = $now;
            $update['published_by'] = $actor;
        }
        $this->db->table('sys_announcements')->where('id', $id)->update($update);
    }

    public function softDelete(int $id): void
    {
        $this->db->table('sys_announcements')->where('id', $id)->update(['deleted_at' => gmdate('Y-m-d H:i:s')]);
    }

    public function markRead(int $id, int $userId): void
    {
        if ($this->db->table('sys_announcement_reads')->where(['announcement_id' => $id, 'user_id' => $userId])->countAllResults() === 0) {
            $this->db->table('sys_announcement_reads')->insert(['announcement_id' => $id, 'user_id' => $userId, 'read_at' => gmdate('Y-m-d H:i:s')]);
        }
    }
}
