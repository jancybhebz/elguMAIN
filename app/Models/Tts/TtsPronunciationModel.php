<?php

namespace App\Models\Tts;

use CodeIgniter\Model;

class TtsPronunciationModel extends Model
{
    protected $table         = 'tts_pronunciations';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
    protected $allowedFields = [
        'user_id',
        'term_pattern',
        'phonetic_replacement',
        'is_regex',
        'priority_order',
        'is_active',
    ];

    /**
     * Returns active pronunciation rules ordered so personal rules precede global rules,
     * then by priority_order ASC, then LENGTH(term_pattern) DESC.
     *
     * @return list<array<string, mixed>>
     */
    public function getOrderedActiveRules(?int $userId = null): array
    {
        $builder = $this->builder();
        $builder->where('is_active', 1);

        if ($userId !== null && $userId > 0) {
            $builder->groupStart()
                ->where('user_id', $userId)
                ->orWhere('user_id', null)
                ->groupEnd();
            $builder->orderBy('CASE WHEN user_id IS NOT NULL THEN 0 ELSE 1 END', 'ASC', false);
        } else {
            $builder->where('user_id', null);
        }

        $builder->orderBy('priority_order', 'ASC');
        $builder->orderBy('CHAR_LENGTH(term_pattern)', 'DESC', false);

        return $builder->get()->getResultArray();
    }
}
