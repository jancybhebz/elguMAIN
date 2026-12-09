<?php

namespace App\Models\Tts;

use CodeIgniter\Model;

class TtsJobChunkModel extends Model
{
    protected $table         = 'tts_job_chunks';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'generation_id',
        'chunk_index',
        'chunk_text',
        'pause_after_ms',
        'chunk_file_path',
        'status',
        'attempt_count',
        'updated_at',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function getByGeneration(int $generationId): array
    {
        return $this->where('generation_id', $generationId)
            ->orderBy('chunk_index', 'ASC')
            ->findAll();
    }
}
