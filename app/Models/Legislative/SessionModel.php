<?php

namespace App\Models\Legislative;

use CodeIgniter\Model;

class SessionModel extends Model
{
    protected $table         = 'legis_sessions';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'session_no',
        'session_type',
        'session_date',
        'venue',
        'presiding_officer_id',
        'attendance',
        'quorum_count',
        'status',
        'active_measure_id',
        'active_vote_context',
        'voting_locked',
        'minutes_pdf_path',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function getAllWithPresiding(): array
    {
        return $this->db->table('legis_sessions s')
            ->select('s.*, u.fullname AS presiding_officer_name')
            ->join('users u', 'u.id = s.presiding_officer_id', 'left')
            ->orderBy('s.session_date', 'DESC')
            ->get()
            ->getResultArray();
    }
}
