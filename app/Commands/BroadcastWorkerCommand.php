<?php

namespace App\Commands;

use App\Libraries\Freepbx\AmiOriginateClient;
use App\Models\PbxBroadcastCampaignModel;
use App\Models\PbxBroadcastRecipientModel;
use App\Models\PbxSettingModel;
use App\Models\PbxTtsPromptModel;
use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Config\Services;

class BroadcastWorkerCommand extends BaseCommand
{
    protected $group       = 'FreePBX';
    protected $name        = 'pbx:process-broadcasts';
    protected $description = 'Processes active TTS broadcast campaigns, dials pending recipients via AMI, and reconciles stale calls.';

    public function run(array $params)
    {
        $settings = new PbxSettingModel();
        if (! $settings->isMasterEnabled()) {
            CLI::write('FreePBX integration disabled (master_enabled = 0). Exiting cleanly.', 'yellow');
            return;
        }

        $cache = Services::cache();
        $lockKey = 'pbx_broadcast_worker_lock';
        if ($cache->get($lockKey)) {
            CLI::write('Broadcast worker already running (mutex locked).', 'yellow');
            return;
        }
        $cache->save($lockKey, date('c'), 55);

        try {
            $db = db_connect();
            $campaignsModel = new PbxBroadcastCampaignModel();
            $recipientModel = new PbxBroadcastRecipientModel();
            $promptModel    = new PbxTtsPromptModel();
            $ami            = new AmiOriginateClient($settings);

            $now = date('Y-m-d H:i:s');

            // 1. Activate scheduled campaigns whose scheduled_at <= now
            $campaignsModel->where('status', 'scheduled')
                ->where('scheduled_at <=', $now)
                ->set(['status' => 'running'])
                ->update();

            // 2. Reconcile stale 'dialing' rows older than 120 seconds
            $staleCutoff = date('Y-m-d H:i:s', time() - 120);
            $staleRows = $recipientModel->where('queue_status', 'dialing')
                ->where('updated_at <', $staleCutoff)
                ->findAll();
            foreach ($staleRows as $stale) {
                $campaign = $campaignsModel->find((int) $stale['campaign_id']);
                $maxRetries = (int) ($campaign['max_retries'] ?? 2);
                $delayMin   = max(1, (int) ($campaign['retry_delay_minutes'] ?? 10));
                if ((int) $stale['attempt_count'] <= $maxRetries) {
                    $recipientModel->update($stale['id'], [
                        'queue_status'    => 'pending',
                        'next_attempt_at' => date('Y-m-d H:i:s', time() + ($delayMin * 60)),
                        'last_error'      => 'Dialing timeout reconciled after 120s.',
                    ]);
                } else {
                    $recipientModel->update($stale['id'], [
                        'queue_status' => 'no_answer',
                        'completed_at' => $now,
                        'last_error'   => 'Dialing timeout reconciled after max retries.',
                    ]);
                }
                $campaignsModel->refreshCounters((int) $stale['campaign_id']);
            }

            // 3. Process running campaigns respecting global tts_max_trunk_channels & per-campaign max_concurrent_calls
            $globalMax = max(1, (int) $settings->getValue('tts_max_trunk_channels', 5));
            $activeGlobal = $recipientModel->where('queue_status', 'dialing')->countAllResults();
            $availableGlobal = max(0, $globalMax - $activeGlobal);

            if ($availableGlobal <= 0) {
                CLI::write("Global trunk channel cap ({$globalMax}) reached.", 'yellow');
                return;
            }

            $running = $campaignsModel->where('status', 'running')->orderBy('id', 'ASC')->findAll();
            $dialedCount = 0;

            foreach ($running as $campaign) {
                if ($availableGlobal <= 0) {
                    break;
                }

                $campaignId = (int) $campaign['id'];
                $prompt = $promptModel->find((int) $campaign['tts_prompt_id']);
                if ($prompt === null || empty($prompt['pbx_sound_path'])) {
                    CLI::error("Campaign {$campaign['campaign_code']} skipped: TTS prompt not deployed.");
                    continue;
                }

                $campMax = max(1, (int) $campaign['max_concurrent_calls']);
                $campActive = $recipientModel->where('campaign_id', $campaignId)
                    ->where('queue_status', 'dialing')
                    ->countAllResults();
                $slots = min($availableGlobal, max(0, $campMax - $campActive));

                if ($slots <= 0) {
                    continue;
                }

                // Lock pending rows using FOR UPDATE SKIP LOCKED
                $db->transStart();
                $sql = 'SELECT * FROM lgu_pbx_broadcast_recipients '
                    . 'WHERE campaign_id = ? AND queue_status = ? '
                    . 'AND (next_attempt_at IS NULL OR next_attempt_at <= ?) '
                    . 'ORDER BY id ASC LIMIT ' . (int) $slots . ' FOR UPDATE SKIP LOCKED';
                $batch = $db->query($sql, [$campaignId, 'pending', $now])->getResultArray();

                $ids = array_column($batch, 'id');
                if ($ids !== []) {
                    $db->table('lgu_pbx_broadcast_recipients')
                        ->whereIn('id', $ids)
                        ->update([
                            'queue_status' => 'dialing',
                            'updated_at'   => $now,
                        ]);
                }
                $db->transComplete();

                foreach ($batch as $rec) {
                    $recId = (int) $rec['id'];
                    $res = $ami->originateBroadcastCall(
                        (string) $rec['phone_number'],
                        (string) $prompt['pbx_sound_path'],
                        (int) $campaign['repeat_count'],
                        $campaign['callback_extension'],
                        $recId
                    );

                    if ($res['ok']) {
                        $recipientModel->update($recId, [
                            'attempt_count' => (int) $rec['attempt_count'] + 1,
                            'last_error'    => null,
                        ]);
                        $dialedCount++;
                        $availableGlobal--;
                    } else {
                        $recipientModel->update($recId, [
                            'queue_status'  => 'failed',
                            'attempt_count' => (int) $rec['attempt_count'] + 1,
                            'last_error'    => substr($res['message'], 0, 250),
                            'completed_at'  => $now,
                        ]);
                    }
                }

                $campaignsModel->refreshCounters($campaignId);
            }

            CLI::write("Broadcast worker finished. Originated {$dialedCount} call(s).", 'green');
        } catch (\Throwable $e) {
            log_message('error', '[PBX_BROADCAST] Worker exception: ' . $e->getMessage());
            CLI::error('Broadcast worker error: ' . $e->getMessage());
        } finally {
            $cache->delete($lockKey);
        }
    }
}
