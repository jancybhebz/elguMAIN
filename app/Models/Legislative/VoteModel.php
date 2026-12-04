<?php

namespace App\Models\Legislative;

use CodeIgniter\Model;

class VoteModel extends Model
{
    protected $table         = 'legis_votes';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'session_id',
        'measure_id',
        'vote_context',
        'councilor_id',
        'is_tiebreaker',
        'vote',
        'voted_at',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function getVotesForMeasure(int $sessionId, int $measureId, string $context): array
    {
        return $this->db->table('legis_votes v')
            ->select('v.*, u.fullname AS councilor_name')
            ->join('users u', 'u.id = v.councilor_id', 'left')
            ->where([
                'v.session_id'   => $sessionId,
                'v.measure_id'   => $measureId,
                'v.vote_context' => $context,
            ])
            ->orderBy('v.is_tiebreaker', 'ASC')
            ->orderBy('u.fullname', 'ASC')
            ->get()
            ->getResultArray();
    }
}
