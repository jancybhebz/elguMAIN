<?php

namespace App\Models;

use CodeIgniter\Model;

class PbxBroadcastRecipientModel extends Model
{
    protected $table         = 'lgu_pbx_broadcast_recipients';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'campaign_id',
        'recipient_name',
        'barangay_code',
        'phone_number',
        'queue_status',
        'attempt_count',
        'next_attempt_at',
        'last_pbx_uniqueid',
        'dtmf_pressed',
        'last_error',
        'completed_at',
    ];

    /**
     * Returns barangay-level delivery breakdown for Executive After-Action reports.
     *
     * @return list<array<string, mixed>>
     */
    public function getBarangayBreakdown(int $campaignId): array
    {
        return $this->db->table($this->table)
            ->select(
                "COALESCE(NULLIF(barangay_code, ''), 'Unspecified') AS barangay, "
                . 'COUNT(*) AS total, '
                . "SUM(CASE WHEN queue_status = 'answered' THEN 1 ELSE 0 END) AS answered, "
                . "SUM(CASE WHEN queue_status IN ('no_answer','busy','voicemail_or_short','failed') THEN 1 ELSE 0 END) AS unreached, "
                . "SUM(CASE WHEN queue_status IN ('pending','dialing') THEN 1 ELSE 0 END) AS pending"
            )
            ->where('campaign_id', $campaignId)
            ->groupBy('barangay')
            ->orderBy('barangay', 'ASC')
            ->get()
            ->getResultArray();
    }
}
