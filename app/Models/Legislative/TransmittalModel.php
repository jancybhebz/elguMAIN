<?php

namespace App\Models\Legislative;

use CodeIgniter\Model;

class TransmittalModel extends Model
{
    protected $table          = 'leg_transmittals';
    protected $primaryKey     = 'id';
    protected $returnType     = 'array';
    protected $useTimestamps  = true;
    protected $allowedFields  = [
        'measure_id',
        'target',
        'date_received',
        'deadline_date',
        'action_taken',
        'date_acted',
        'reference_no',
        'attachment_file',
        'remarks',
    ];

    /**
     * @return list<array<string, mixed>>
     */
    public function getPendingByTarget(string $target): array
    {
        return $this->select('leg_transmittals.*, m.docket_no, m.title, m.type, m.status')
            ->join('leg_measures m', 'm.id = leg_transmittals.measure_id', 'inner')
            ->where('leg_transmittals.target', $target)
            ->where('leg_transmittals.action_taken', 'Pending')
            ->where('m.deleted_at IS NULL', null, false)
            ->orderBy('leg_transmittals.deadline_date', 'ASC')
            ->findAll();
    }
}
