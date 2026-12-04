<?php

namespace Modules\SocialWelfare\Models;

use CodeIgniter\Model;

class DocumentModel extends Model
{
    protected $table = 'sw_documents';
    protected $primaryKey = 'id';
    protected $useAutoIncrement = true;
    protected $returnType = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'entity_type',
        'entity_id',
        'document_type',
        'original_name',
        'stored_path',
        'mime_type',
        'file_size',
        'sha256_hash',
        'uploaded_by',
        'created_at',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function getForEntity(string $entityType, int $entityId): array
    {
        return $this->where([
            'entity_type' => $entityType,
            'entity_id' => $entityId,
        ])->orderBy('id', 'DESC')->findAll();
    }
}
