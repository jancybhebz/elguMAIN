<?php

namespace App\Models\Legislative;

use CodeIgniter\Model;

class SessionModel extends Model
{
    protected $table          = 'leg_sessions';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'session_no',
        'session_date',
        'type',
        'status',
        'presiding_officer_id',
        'order_of_business_json',
        'minutes_file',
        'verification_hash',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function getAllWithPresiding(): array
    {
        return $this->select('leg_sessions.*, u.fullname AS presiding_officer_name')
            ->join('users u', 'u.id = leg_sessions.presiding_officer_id', 'left')
            ->orderBy('leg_sessions.session_date', 'DESC')
            ->orderBy('leg_sessions.id', 'DESC')
            ->findAll();
    }
}
