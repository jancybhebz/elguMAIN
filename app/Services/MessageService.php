<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\Files\UploadedFile;
use InvalidArgumentException;

class MessageService
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    public function getUnreadCount(int $userId): int
    {
        if ($userId <= 0 || ! $this->db->tableExists('sys_message_participants')) {
            return 0;
        }
        $rows = $this->db->table('sys_message_participants p')
            ->select('p.thread_id, p.last_read_at, t.updated_at')
            ->join('sys_message_threads t', 't.id = p.thread_id')
            ->where(['p.user_id' => $userId, 'p.folder' => 'inbox', 'p.deleted_at' => null])
            ->get()->getResultArray();
        $unread = 0;
        foreach ($rows as $r) {
            if ($r['last_read_at'] === null || strtotime((string) $r['updated_at']) > strtotime((string) $r['last_read_at'])) {
                $unread++;
            }
        }
        return $unread;
    }

    public function listThreads(int $userId, string $folder = 'inbox', array $filters = []): array
    {
        $folder = in_array($folder, ['inbox', 'sent', 'drafts', 'archive', 'trash'], true) ? $folder : 'inbox';
        $builder = $this->db->table('sys_message_participants p')
            ->select('t.*, p.folder, p.last_read_at, u.fullname AS creator_name')
            ->join('sys_message_threads t', 't.id = p.thread_id')
            ->join('users u', 'u.id = t.created_by', 'left')
            ->where('p.user_id', $userId)
            ->where('p.folder', $folder)
            ->where('p.deleted_at', null);

        if (! empty($filters['q'])) {
            $builder->like('t.subject', trim((string) $filters['q']));
        }
        return $builder->orderBy('t.updated_at', 'DESC')->limit(100)->get()->getResultArray();
    }

    public function getThread(int $threadId, int $userId): ?array
    {
        $participant = $this->db->table('sys_message_participants')->where(['thread_id' => $threadId, 'user_id' => $userId, 'deleted_at' => null])->get()->getRowArray();
        if (! $participant) {
            return null;
        }
        $thread = $this->db->table('sys_message_threads')->where('id', $threadId)->get()->getRowArray();
        if (! $thread) {
            return null;
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('sys_message_participants')->where('id', $participant['id'])->update(['last_read_at' => $now]);

        $messages = $this->db->table('sys_messages m')
            ->select('m.*, u.fullname AS sender_name, o.office_name AS sender_office')
            ->join('users u', 'u.id = m.sender_id', 'left')
            ->join('offices o', 'o.id = m.sender_office_id', 'left')
            ->where('m.thread_id', $threadId)
            ->orderBy('m.created_at', 'ASC')
            ->get()->getResultArray();

        foreach ($messages as &$m) {
            if ((int) $m['sender_id'] !== $userId && $this->db->table('sys_message_receipts')->where(['message_id' => $m['id'], 'user_id' => $userId])->countAllResults() === 0) {
                $this->db->table('sys_message_receipts')->insert(['message_id' => $m['id'], 'user_id' => $userId, 'read_at' => $now]);
            }
            $m['attachments'] = $this->db->table('sys_message_attachments')->where('message_id', $m['id'])->get()->getResultArray();
            $m['receipts'] = $this->db->table('sys_message_receipts r')->select('r.read_at, u.fullname')->join('users u', 'u.id = r.user_id')->where('r.message_id', $m['id'])->get()->getResultArray();
        }
        unset($m);
        $thread['messages'] = $messages;
        return $thread;
    }

    public function createThread(int $senderId, ?int $senderOfficeId, array $data, array $attachments = []): int
    {
        $subject = trim((string) ($data['subject'] ?? ''));
        $body = trim((string) ($data['body'] ?? ''));
        if ($subject === '' || $body === '') {
            throw new InvalidArgumentException('Subject and message body are required.');
        }

        $recipientUserIds = array_map('intval', (array) ($data['recipient_user_ids'] ?? []));
        $recipientOfficeIds = array_map('intval', (array) ($data['recipient_office_ids'] ?? []));
        if ($recipientOfficeIds !== []) {
            $deptUsers = $this->db->table('users')->select('id')->where('is_active', 1)->whereIn('office_id', $recipientOfficeIds)->get()->getResultArray();
            $recipientUserIds = array_merge($recipientUserIds, array_column($deptUsers, 'id'));
        }
        $recipientUserIds = array_values(array_unique(array_filter($recipientUserIds, static fn (int $id): bool => $id > 0 && $id !== $senderId)));
        if ($recipientUserIds === []) {
            throw new InvalidArgumentException('Choose at least one recipient user or department.');
        }

        $isDraft = ! empty($data['is_draft']) ? 1 : 0;
        $now = gmdate('Y-m-d H:i:s');
        $type = $recipientOfficeIds !== [] ? 'department' : (count($recipientUserIds) > 1 ? 'group' : 'direct');

        $this->db->transStart();
        $this->db->table('sys_message_threads')->insert([
            'thread_type' => $type,
            'subject'     => $subject,
            'created_by'  => $senderId,
            'created_at'  => $now,
            'updated_at'  => $now,
        ]);
        $threadId = (int) $this->db->insertID();

        $this->db->table('sys_message_participants')->insert([
            'thread_id'    => $threadId,
            'user_id'      => $senderId,
            'office_id'    => $senderOfficeId,
            'folder'       => $isDraft ? 'drafts' : 'sent',
            'last_read_at' => $now,
        ]);

        if (! $isDraft) {
            foreach ($recipientUserIds as $uid) {
                $this->db->table('sys_message_participants')->insert([
                    'thread_id' => $threadId,
                    'user_id'   => $uid,
                    'folder'    => 'inbox',
                ]);
            }
        }

        $this->db->table('sys_messages')->insert([
            'thread_id'        => $threadId,
            'sender_id'        => $senderId,
            'sender_office_id' => $senderOfficeId,
            'body'             => $body,
            'is_draft'         => $isDraft,
            'created_at'       => $now,
        ]);
        $msgId = (int) $this->db->insertID();
        $this->saveAttachments($msgId, $attachments);
        $this->db->transComplete();

        if (! $isDraft) {
            $sender = $this->db->table('users')->select('fullname')->where('id', $senderId)->get()->getRowArray();
            (new NotificationService($this->db))->dispatch('new_message', $recipientUserIds, [
                'sender'  => $sender['fullname'] ?? 'Staff',
                'subject' => $subject,
            ], ['link_url' => 'messages', 'related_type' => 'message_thread', 'related_id' => $threadId, 'created_by' => $senderId]);
        }

        return $threadId;
    }

    public function reply(int $threadId, int $senderId, ?int $senderOfficeId, string $body, array $attachments = []): void
    {
        $body = trim($body);
        if ($body === '') {
            throw new InvalidArgumentException('Reply message cannot be empty.');
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('sys_messages')->insert([
            'thread_id'        => $threadId,
            'sender_id'        => $senderId,
            'sender_office_id' => $senderOfficeId,
            'body'             => $body,
            'is_draft'         => 0,
            'created_at'       => $now,
        ]);
        $msgId = (int) $this->db->insertID();
        $this->saveAttachments($msgId, $attachments);
        $this->db->table('sys_message_threads')->where('id', $threadId)->update(['updated_at' => $now]);
        $this->db->table('sys_message_participants')->where('thread_id', $threadId)->where('user_id !=', $senderId)->where('folder', 'sent')->update(['folder' => 'inbox']);
    }

    public function moveToFolder(int $threadId, int $userId, string $folder): void
    {
        if (! in_array($folder, ['inbox', 'archive', 'trash'], true)) {
            return;
        }
        $this->db->table('sys_message_participants')->where(['thread_id' => $threadId, 'user_id' => $userId])->update(['folder' => $folder]);
    }

    private function saveAttachments(int $msgId, array $attachments): void
    {
        $dir = WRITEPATH . 'uploads' . DIRECTORY_SEPARATOR . 'messages' . DIRECTORY_SEPARATOR;
        foreach ($attachments as $file) {
            if (! ($file instanceof UploadedFile) || ! $file->isValid() || $file->hasMoved()) {
                continue;
            }
            if (! is_dir($dir)) {
                mkdir($dir, 0750, true);
            }
            $key = bin2hex(random_bytes(16)) . '.' . ($file->getExtension() ?: 'bin');
            $mime = $file->getMimeType();
            $size = $file->getSize();
            $orig = mb_substr(basename($file->getClientName()), 0, 200);
            $file->move($dir, $key);
            $this->db->table('sys_message_attachments')->insert([
                'message_id'    => $msgId,
                'original_name' => $orig,
                'storage_key'   => $key,
                'mime_type'     => $mime,
                'file_size'     => $size,
                'created_at'    => gmdate('Y-m-d H:i:s'),
            ]);
        }
    }
}
