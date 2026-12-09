<?php

namespace App\Models;

use CodeIgniter\Model;

class PbxBroadcastCampaignModel extends Model
{
    protected $table         = 'lgu_pbx_broadcast_campaigns';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'campaign_code',
        'office_code',
        'title',
        'tts_prompt_id',
        'callback_extension',
        'repeat_count',
        'max_concurrent_calls',
        'max_retries',
        'retry_delay_minutes',
        'status',
        'scheduled_at',
        'total_recipients',
        'completed_count',
        'answered_count',
        'failed_count',
        'created_by',
        'approved_by',
    ];

    /**
     * Recalculates and persists aggregate counters from lgu_pbx_broadcast_recipients.
     */
    public function refreshCounters(int $campaignId): void
    {
        $row = $this->db->table('lgu_pbx_broadcast_recipients')
            ->select(
                'COUNT(*) AS total, '
                . "SUM(CASE WHEN queue_status IN ('answered','voicemail_or_short','failed','cancelled') THEN 1 ELSE 0 END) AS completed, "
                . "SUM(CASE WHEN queue_status = 'answered' THEN 1 ELSE 0 END) AS answered, "
                . "SUM(CASE WHEN queue_status IN ('failed','voicemail_or_short') THEN 1 ELSE 0 END) AS failed"
            )
            ->where('campaign_id', $campaignId)
            ->get()
            ->getRowArray();

        $total     = (int) ($row['total'] ?? 0);
        $completed = (int) ($row['completed'] ?? 0);
        $answered  = (int) ($row['answered'] ?? 0);
        $failed    = (int) ($row['failed'] ?? 0);

        $update = [
            'total_recipients' => $total,
            'completed_count'  => $completed,
            'answered_count'   => $answered,
            'failed_count'     => $failed,
        ];

        $campaign = $this->find($campaignId);
        if ($campaign !== null && $campaign['status'] === 'running' && $total > 0 && $completed >= $total) {
            $update['status'] = 'completed';
        }

        $this->update($campaignId, $update);
    }
}
