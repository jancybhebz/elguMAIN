<?php

namespace App\Models\Tts;

use CodeIgniter\Model;

class TtsUserQuotaModel extends Model
{
    protected $table            = 'tts_user_quotas';
    protected $primaryKey       = 'user_id';
    protected $useAutoIncrement = false;
    protected $returnType       = 'array';
    protected $useTimestamps    = false;
    protected $allowedFields    = [
        'user_id',
        'daily_char_limit',
        'max_request_chars',
        'max_concurrent_jobs',
        'updated_by',
        'updated_at',
    ];
}
