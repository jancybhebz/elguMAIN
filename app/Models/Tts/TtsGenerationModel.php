<?php

namespace App\Models\Tts;

use CodeIgniter\Model;

class TtsGenerationModel extends Model
{
    protected $table          = 'tts_generations';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useSoftDeletes = true;
    protected $useTimestamps  = true;
    protected $createdField   = 'created_at';
    protected $updatedField   = 'updated_at';
    protected $deletedField   = 'deleted_at';
    protected $allowedFields  = [
        'uuid',
        'user_id',
        'preset_id',
        'engine_driver',
        'voice_code',
        'input_text',
        'normalized_text',
        'text_sha256',
        'parameters_hash',
        'file_relative_path',
        'file_format',
        'file_size_bytes',
        'duration_seconds',
        'total_chunks',
        'completed_chunks',
        'status',
        'worker_locked_at',
        'error_message',
        'download_count',
    ];

    public function findByUuid(string $uuid): ?array
    {
        $row = $this->where('uuid', $uuid)->first();
        return is_array($row) ? $row : null;
    }

    public function findCacheHit(string $textSha256, string $parametersHash): ?array
    {
        $row = $this->where('text_sha256', $textSha256)
            ->where('parameters_hash', $parametersHash)
            ->where('status', 'completed')
            ->orderBy('id', 'DESC')
            ->first();

        return is_array($row) ? $row : null;
    }

    public function getUserDailyCharUsage(int $userId): int
    {
        $todayStart = date('Y-m-d 00:00:00');
        $row = $this->builder()
            ->select('COALESCE(SUM(CHAR_LENGTH(input_text)), 0) AS total_chars', false)
            ->where('user_id', $userId)
            ->where('created_at >=', $todayStart)
            ->whereNotIn('status', ['cancelled'])
            ->get()
            ->getRowArray();

        return (int) ($row['total_chars'] ?? 0);
    }

    public function getUserActiveJobCount(int $userId): int
    {
        return (int) $this->where('user_id', $userId)
            ->whereIn('status', ['queued', 'processing'])
            ->countAllResults();
    }
}
