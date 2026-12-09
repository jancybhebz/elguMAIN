<?php

namespace App\Models\Tts;

use CodeIgniter\Model;

class TtsVoicePresetModel extends Model
{
    protected $table         = 'tts_voice_presets';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $allowedFields = [
        'user_id',
        'preset_name',
        'engine_driver',
        'voice_code',
        'language_code',
        'speech_rate',
        'pitch_shift',
        'silence_padding_ms',
        'is_shared',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function getAccessibleForUser(int $userId): array
    {
        return $this->groupStart()
            ->where('is_shared', 1)
            ->orWhere('user_id', $userId)
            ->groupEnd()
            ->orderBy('is_shared', 'DESC')
            ->orderBy('preset_name', 'ASC')
            ->findAll();
    }
}
