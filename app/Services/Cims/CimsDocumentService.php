<?php

namespace App\Services\Cims;

use CodeIgniter\Database\BaseConnection;
use CodeIgniter\HTTP\Files\UploadedFile;
use DomainException;
use InvalidArgumentException;
use RuntimeException;

class CimsDocumentService
{
    private const TYPES = ['birth_certificate', 'residency_evidence', 'government_id_reference', 'senior_evidence', 'pwd_evidence', 'solo_parent_evidence', 'authorization', 'household_survey', 'other'];

    public function __construct(private ?BaseConnection $db = null)
    {
        $this->db ??= db_connect();
    }

    public function storeCitizenUpload(int $citizenId, int $actorId, UploadedFile $file, string $type): int
    {
        if (! in_array($type, self::TYPES, true)) {
            throw new InvalidArgumentException('Choose an approved document type.');
        }
        if (! $file->isValid() || $file->hasMoved()) {
            throw new InvalidArgumentException('Choose a valid document to upload.');
        }
        $maximum = min(50, max(1, (int) env('CIMS_DOCUMENT_MAX_MB', 10))) * 1024 * 1024;
        if ($file->getSize() < 1 || $file->getSize() > $maximum) {
            throw new InvalidArgumentException('The selected file is empty or exceeds the configured size limit.');
        }
        if ($this->db->table('cims_citizens')->where(['id' => $citizenId, 'record_status' => 'active'])->countAllResults() !== 1) {
            throw new DomainException('Active citizen record was not found.');
        }
        $tmp = $file->getTempName();
        $mime = (new \finfo(FILEINFO_MIME_TYPE))->file($tmp) ?: '';
        $signatures = [
            'application/pdf' => static fn (string $bytes): bool => str_starts_with($bytes, '%PDF-'),
            'image/jpeg' => static fn (string $bytes): bool => str_starts_with($bytes, "\xFF\xD8\xFF"),
            'image/png' => static fn (string $bytes): bool => str_starts_with($bytes, "\x89PNG\r\n\x1A\n"),
        ];
        $head = file_get_contents($tmp, false, null, 0, 16) ?: '';
        if (! isset($signatures[$mime]) || ! $signatures[$mime]($head)) {
            throw new InvalidArgumentException('Upload a PDF, JPEG, or PNG document with a matching file signature.');
        }
        $directory = rtrim((string) env('CIMS_PRIVATE_STORAGE_PATH', WRITEPATH . 'cims-private'), "\\/");
        $publicRoot = realpath(FCPATH);
        $parent = realpath(dirname($directory));
        if ($publicRoot !== false && $parent !== false && str_starts_with(strtolower($parent . DIRECTORY_SEPARATOR), strtolower($publicRoot . DIRECTORY_SEPARATOR))) {
            throw new DomainException('CIMS document storage must be outside the public web directory.');
        }
        if (! is_dir($directory) && ! mkdir($directory, 0700, true) && ! is_dir($directory)) {
            throw new RuntimeException('Private document storage is unavailable.');
        }
        @chmod($directory, 0700);
        $key = bin2hex(random_bytes(24)) . '.' . match ($mime) {
            'application/pdf' => 'pdf', 'image/jpeg' => 'jpg', 'image/png' => 'png',
        };
        $file->move($directory, $key, false);
        $absolute = $directory . DIRECTORY_SEPARATOR . $key;
        @chmod($absolute, 0600);
        try {
            $this->db->table('cims_documents')->insert([
                'citizen_id' => $citizenId, 'document_type' => $type, 'storage_key' => $key,
                'original_name' => mb_substr(basename($file->getClientName()), 0, 180), 'mime_type' => $mime,
                'file_size' => filesize($absolute), 'checksum' => hash_file('sha256', $absolute),
                'scan_status' => 'pending', 'review_status' => 'pending', 'uploaded_by' => $actorId,
                'created_at' => gmdate('Y-m-d H:i:s'),
            ]);
            $id = (int) $this->db->insertID();
            (new CimsAuditService($this->db))->record($actorId, 'document.uploaded', 'citizen', $citizenId, ['document_id' => $id, 'document_type' => $type, 'checksum' => hash_file('sha256', $absolute)]);
            return $id;
        } catch (\Throwable $exception) {
            @unlink($absolute);
            throw $exception;
        }
    }

    public function markScanResult(int $documentId, int $actorId, bool $clean, string $scanner): void
    {
        if (mb_strlen(trim($scanner)) < 3 || mb_strlen($scanner) > 100) {
            throw new InvalidArgumentException('Record the approved scanner or review tool used.');
        }
        $document = $this->db->table('cims_documents')->where('id', $documentId)->get()->getRowArray();
        if ($document === null || $document['scan_status'] !== 'pending') {
            throw new DomainException('This document is not awaiting a scan result.');
        }
        $path = $this->privateFilePath($document['storage_key']);
        if (! is_file($path) || ! hash_equals($document['checksum'], hash_file('sha256', $path))) {
            throw new DomainException('The private document is missing or its checksum no longer matches.');
        }
        $this->db->table('cims_documents')->where('id', $documentId)->where('scan_status', 'pending')->update([
            'scan_status' => $clean ? 'clean' : 'rejected',
        ]);
        (new CimsAuditService($this->db))->record($actorId, $clean ? 'document.scan_clean' : 'document.scan_rejected', 'document', $documentId, ['scanner' => trim($scanner)]);
    }

    public function review(int $documentId, int $actorId, bool $approve): void
    {
        $document = $this->db->table('cims_documents')->where(['id' => $documentId, 'scan_status' => 'clean', 'review_status' => 'pending'])->get()->getRowArray();
        if ($document === null) {
            throw new DomainException('Only clean, pending documents can be reviewed.');
        }
        $this->db->table('cims_documents')->where('id', $documentId)->update([
            'review_status' => $approve ? 'approved' : 'rejected', 'reviewed_by' => $actorId, 'reviewed_at' => gmdate('Y-m-d H:i:s'),
        ]);
        (new CimsAuditService($this->db))->record($actorId, $approve ? 'document.approved' : 'document.rejected', 'document', $documentId);
    }

    public function approvedDocumentPath(int $documentId): ?array
    {
        $document = $this->db->table('cims_documents')->where(['id' => $documentId, 'scan_status' => 'clean', 'review_status' => 'approved'])->get()->getRowArray();
        if ($document === null) {
            return null;
        }
        $path = $this->privateFilePath($document['storage_key']);
        if (! is_file($path) || ! hash_equals($document['checksum'], hash_file('sha256', $path))) {
            return null;
        }
        $document['absolute_path'] = $path;
        return $document;
    }

    public function documentsForCitizen(int $citizenId): array
    {
        return $this->db->table('cims_documents')->select('id, document_type, original_name, mime_type, file_size, scan_status, review_status, expires_at, created_at')
            ->where('citizen_id', $citizenId)->orderBy('created_at', 'DESC')->get()->getResultArray();
    }

    public function privateFilePath(string $storageKey): string
    {
        if (preg_match('/^[a-f0-9]{48}\.(pdf|jpg|png)$/', $storageKey) !== 1) {
            throw new DomainException('The document storage key is invalid.');
        }
        return rtrim((string) env('CIMS_PRIVATE_STORAGE_PATH', WRITEPATH . 'cims-private'), "\\/") . DIRECTORY_SEPARATOR . $storageKey;
    }
}
