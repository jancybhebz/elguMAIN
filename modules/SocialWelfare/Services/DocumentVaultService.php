<?php

namespace Modules\SocialWelfare\Services;

use CodeIgniter\HTTP\Files\UploadedFile;
use CodeIgniter\HTTP\ResponseInterface;
use InvalidArgumentException;
use Modules\SocialWelfare\Models\DocumentModel;
use RuntimeException;

class DocumentVaultService
{
    private const ALLOWED_MIME = [
        'application/pdf' => 'pdf',
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
    ];

    private const MAX_BYTES = 10 * 1024 * 1024; // 10 MB

    private DocumentModel $documents;

    public function __construct(?DocumentModel $documents = null)
    {
        $this->documents = $documents ?? new DocumentModel();
    }

    /**
     * Store an uploaded document privately under writable/uploads/welfare/.
     *
     * @return array<string, mixed>
     */
    public function store(
        UploadedFile $file,
        string $entityType,
        int $entityId,
        string $documentType,
        int $uploadedBy
    ): array {
        if (! in_array($entityType, ['beneficiary', 'assistance', 'case'], true)) {
            throw new InvalidArgumentException('Invalid document entity type.');
        }

        if (! $file->isValid() || $file->hasMoved()) {
            throw new InvalidArgumentException('Invalid or already moved upload.');
        }

        $size = (int) $file->getSize();
        if ($size <= 0 || $size > self::MAX_BYTES) {
            throw new InvalidArgumentException('File size must be between 1 byte and 10 MB.');
        }

        $mime = (string) $file->getMimeType();
        if (! isset(self::ALLOWED_MIME[$mime])) {
            throw new InvalidArgumentException('Only PDF, JPEG, and PNG files are allowed in the Document Vault.');
        }

        $relDir = 'uploads/welfare/' . $entityType . '/' . $entityId;
        $targetDir = rtrim(WRITEPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $relDir);
        if (! is_dir($targetDir) && ! mkdir($targetDir, 0750, true) && ! is_dir($targetDir)) {
            throw new RuntimeException('Unable to create welfare document vault directory.');
        }

        $newName = bin2hex(random_bytes(16)) . '.' . self::ALLOWED_MIME[$mime];
        $file->move($targetDir, $newName);

        $fullPath = $targetDir . DIRECTORY_SEPARATOR . $newName;
        $hash = hash_file('sha256', $fullPath) ?: '';

        $id = $this->documents->insert([
            'entity_type' => $entityType,
            'entity_id' => $entityId,
            'document_type' => $documentType,
            'original_name' => $file->getClientName(),
            'stored_path' => $relDir . '/' . $newName,
            'mime_type' => $mime,
            'file_size' => $size,
            'sha256_hash' => $hash,
            'uploaded_by' => $uploadedBy,
            'created_at' => gmdate('Y-m-d H:i:s'),
        ], true);

        return $this->documents->find($id) ?? [];
    }

    public function resolveAbsolutePath(array $doc): string
    {
        $rel = ltrim(str_replace(['..', '\\'], ['', '/'], (string) ($doc['stored_path'] ?? '')), '/');
        return rtrim(WRITEPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $rel);
    }

    public function streamDownload(int $documentId, ResponseInterface $response, bool $inline = false): ResponseInterface
    {
        $doc = $this->documents->find($documentId);
        if ($doc === null) {
            return $response->setStatusCode(404)->setBody('Document not found.');
        }

        $path = $this->resolveAbsolutePath($doc);
        if (! is_file($path)) {
            return $response->setStatusCode(404)->setBody('Stored document file is missing.');
        }

        $disposition = $inline ? 'inline' : 'attachment';
        $safeName = preg_replace('/[^A-Za-z0-9._-]/', '_', (string) $doc['original_name']) ?: 'document';

        return $response
            ->setHeader('Content-Type', (string) $doc['mime_type'])
            ->setHeader('Content-Disposition', $disposition . '; filename="' . $safeName . '"')
            ->setHeader('X-Content-Type-Options', 'nosniff')
            ->setBody((string) file_get_contents($path));
    }

    public function deleteDocument(int $documentId): bool
    {
        $doc = $this->documents->find($documentId);
        if ($doc === null) {
            return false;
        }
        $path = $this->resolveAbsolutePath($doc);
        if (is_file($path)) {
            @unlink($path);
        }
        return (bool) $this->documents->delete($documentId);
    }
}
