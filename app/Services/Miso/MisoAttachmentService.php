<?php

namespace App\Services\Miso;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\Files\UploadedFile;
use InvalidArgumentException;
use RuntimeException;

class MisoAttachmentService
{
    private const ALLOWED_EXTENSIONS = ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'doc', 'docx', 'xlsx', 'txt'];
    private const ALLOWED_MIMES = [
        'image/jpeg',
        'image/png',
        'image/gif',
        'image/webp',
        'application/pdf',
        'application/msword',
        'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        'text/plain',
    ];

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    public function storeForTicket(int $ticketId, UploadedFile $file, int $actorId, bool $isPublicSafe = false): array
    {
        if (! $file->isValid() || $file->hasMoved()) {
            throw new InvalidArgumentException('Invalid or already processed file upload.');
        }

        $maxMb = $this->getMaxAttachmentMb();
        $size = (int) $file->getSize();
        if ($size <= 0 || $size > ($maxMb * 1024 * 1024)) {
            throw new InvalidArgumentException("File size must be between 1 byte and {$maxMb} MB.");
        }

        $ext = strtolower((string) $file->getExtension());
        if ($ext === '' || ! in_array($ext, self::ALLOWED_EXTENSIONS, true)) {
            throw new InvalidArgumentException('Unsupported file extension. Allowed: ' . implode(', ', self::ALLOWED_EXTENSIONS));
        }

        $mime = strtolower((string) $file->getMimeType());
        if (! in_array($mime, self::ALLOWED_MIMES, true)) {
            throw new InvalidArgumentException('Unsupported file MIME type: ' . $mime);
        }

        $subDir = gmdate('Y') . DIRECTORY_SEPARATOR . gmdate('m');
        $baseDir = rtrim(WRITEPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'miso-attachments' . DIRECTORY_SEPARATOR . $subDir;
        if (! is_dir($baseDir) && ! mkdir($baseDir, 0750, true) && ! is_dir($baseDir)) {
            throw new RuntimeException('Unable to create private attachment storage directory.');
        }

        $storedName = bin2hex(random_bytes(16)) . '.' . $ext;
        $file->move($baseDir, $storedName, true);
        $fullPath = $baseDir . DIRECTORY_SEPARATOR . $storedName;
        $relativePath = 'miso-attachments/' . str_replace(DIRECTORY_SEPARATOR, '/', $subDir) . '/' . $storedName;
        $hash = hash_file('sha256', $fullPath) ?: '';

        $record = [
            'ticket_id' => $ticketId,
            'uploaded_by' => $actorId > 0 ? $actorId : null,
            'original_name' => mb_substr((string) $file->getClientName(), 0, 255),
            'stored_name' => $storedName,
            'storage_path' => $relativePath,
            'mime_type' => $mime,
            'file_size' => $size,
            'sha256_hash' => $hash,
            'is_public_safe' => $isPublicSafe ? 1 : 0,
            'created_at' => gmdate('Y-m-d H:i:s'),
        ];
        $this->db->table('miso_ticket_attachments')->insert($record);
        $record['id'] = (int) $this->db->insertID();

        return $record;
    }

    public function findAttachment(int $attachmentId): ?array
    {
        return $this->db->table('miso_ticket_attachments')->where('id', $attachmentId)->get()->getRowArray() ?: null;
    }

    public function resolveAbsolutePath(array $attachment): string
    {
        $rel = str_replace(['..', '\\'], ['', '/'], (string) ($attachment['storage_path'] ?? ''));
        return rtrim(WRITEPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, ltrim($rel, '/'));
    }

    private function getMaxAttachmentMb(): int
    {
        if (! $this->db->tableExists('miso_settings')) {
            return 10;
        }
        $row = $this->db->table('miso_settings')->where('setting_key', 'max_attachment_mb')->get()->getRowArray();
        $val = (int) ($row['setting_value'] ?? 10);
        return $val > 0 && $val <= 50 ? $val : 10;
    }
}
