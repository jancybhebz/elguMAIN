<?php

namespace App\Models\Legislative;

use CodeIgniter\Model;

class SessionAgendaModel extends Model
{
    protected $table         = 'legis_session_agenda';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = false;
    protected $allowedFields = [
        'session_id',
        'measure_id',
        'order_section',
        'sequence_no',
        'floor_action_note',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function getBySession(int $sessionId): array
    {
        return $this->db->table('legis_session_agenda a')
            ->select('a.*, m.tracking_no, m.measure_no, m.type, m.title, m.status, m.is_urgent, u.fullname AS author_name')
            ->join('legis_measures m', 'm.id = a.measure_id', 'inner')
            ->join('users u', 'u.id = m.author_id', 'left')
            ->where('a.session_id', $sessionId)
            ->orderBy("FIELD(a.order_section, 'FIRST_READING', 'COMMITTEE_REPORTS', 'UNFINISHED_BUSINESS', 'SECOND_READING', 'THIRD_READING')", '', false)
            ->orderBy('a.sequence_no', 'ASC')
            ->get()
            ->getResultArray();
    }
}
