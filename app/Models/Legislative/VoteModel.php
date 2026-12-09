<?php

namespace App\Models\Legislative;

use CodeIgniter\Model;

class VoteModel extends Model
{
    protected $table          = 'leg_votes';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useTimestamps  = false;
    protected $allowedFields  = [
        'session_id',
        'measure_id',
        'reading_stage',
        'user_id',
        'vote',
        'is_tie_breaker',
        'is_locked',
        'recorded_by',
        'created_at',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function getForMeasureInSession(int $sessionId, int $measureId, string $readingStage): array
    {
        return $this->select('leg_votes.*, u.fullname')
            ->join('users u', 'u.id = leg_votes.user_id', 'left')
            ->where('leg_votes.session_id', $sessionId)
            ->where('leg_votes.measure_id', $measureId)
            ->where('leg_votes.reading_stage', $readingStage)
            ->orderBy('leg_votes.is_tie_breaker', 'ASC')
            ->orderBy('u.fullname', 'ASC')
            ->findAll();
    }
}
