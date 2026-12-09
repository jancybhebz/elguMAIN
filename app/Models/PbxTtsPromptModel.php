<?php

namespace App\Models;

use CodeIgniter\Model;

class PbxTtsPromptModel extends Model
{
    protected $table         = 'lgu_pbx_tts_prompts';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'prompt_slug',
        'title',
        'office_code',
        'prompt_category',
        'language_code',
        'voice_id',
        'speaking_rate',
        'raw_script',
        'compiled_ssml',
        'text_hash',
        'local_cache_path',
        'pbx_sound_path',
        'pbx_recording_id',
        'deploy_status',
        'last_error',
        'created_by',
        'updated_by',
        'last_deployed_at',
    ];

    /**
     * Returns prompts ready for outbound broadcast selection.
     *
     * @return list<array<string, mixed>>
     */
    public function getDeployedPrompts(): array
    {
        return $this->whereIn('deploy_status', ['deployed', 'synthesized'])
            ->orderBy('title', 'ASC')
            ->findAll();
    }
}
