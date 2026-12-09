<?php

namespace App\Libraries\Freepbx;

use App\Models\PbxBroadcastCampaignModel;
use App\Models\PbxBroadcastRecipientModel;
use App\Models\PbxCallLogModel;
use App\Models\PbxDepartmentMappingModel;
use App\Models\PbxSettingModel;
use App\Models\PbxUserExtensionModel;
use Config\Freepbx as FreepbxConfig;
use Config\Services;

class CallEventDispatcher
{
    private PbxSettingModel $settings;
    private PbxCallLogModel $callLogs;
    private PbxDepartmentMappingModel $deptMappings;
    private PbxUserExtensionModel $userExts;
    private PbxBroadcastRecipientModel $recipients;
    private PbxBroadcastCampaignModel $campaigns;
    private FreepbxConfig $config;

    public function __construct()
    {
        $this->settings     = new PbxSettingModel();
        $this->callLogs     = new PbxCallLogModel();
        $this->deptMappings = new PbxDepartmentMappingModel();
        $this->userExts     = new PbxUserExtensionModel();
        $this->recipients   = new PbxBroadcastRecipientModel();
        $this->campaigns    = new PbxBroadcastCampaignModel();
        $this->config       = config(FreepbxConfig::class);
    }

    /**
     * Normalizes an inbound AMI/FreePBX webhook payload (`DialBegin`, `BridgeEnter`, `Hangup`),
     * upserts provisional call logs, reconciles broadcast recipients, and writes screen-pop cache.
     *
     * @param array<string, mixed> $payload
     * @return array{ok: bool, event: string, uniqueid: string}
     */
    public function dispatch(array $payload): array
    {
        if (! $this->settings->isMasterEnabled()) {
            return ['ok' => false, 'event' => 'disabled', 'uniqueid' => ''];
        }

        $rawEvent  = trim((string) ($payload['Event'] ?? $payload['event'] ?? ''));
        $normEvent = $this->normalizeEventName($rawEvent);
        $uniqueid  = trim((string) ($payload['Uniqueid'] ?? $payload['uniqueid'] ?? ''));
        $linkedid  = trim((string) ($payload['Linkedid'] ?? $payload['linkedid'] ?? $uniqueid));

        if ($uniqueid === '') {
            return ['ok' => false, 'event' => $normEvent, 'uniqueid' => ''];
        }

        $callerNum = trim((string) ($payload['CallerIDNum'] ?? $payload['caller_number'] ?? $payload['src'] ?? ''));
        $callerName = trim((string) ($payload['CallerIDName'] ?? $payload['caller_name'] ?? ''));
        $dialedNum = trim((string) ($payload['DestCallerIDNum'] ?? $payload['Exten'] ?? $payload['dialed_number'] ?? $payload['dst'] ?? ''));
        $targetExt = trim((string) ($payload['DestExtension'] ?? $payload['extension'] ?? $dialedNum));
        $refType   = trim((string) ($payload['LGU_REF_TYPE'] ?? $payload['ref_type'] ?? ''));
        $refId     = isset($payload['LGU_REF_ID']) ? (int) $payload['LGU_REF_ID'] : (isset($payload['ref_id']) ? (int) $payload['ref_id'] : null);
        $userId    = isset($payload['LGU_USER_ID']) ? (int) $payload['LGU_USER_ID'] : null;

        $mapping = $this->deptMappings->resolveByNumber($dialedNum !== '' ? $dialedNum : $targetExt);
        $officeCode = $mapping['office_code'] ?? ($payload['office_code'] ?? null);

        $direction = $this->inferDirection($callerNum, $dialedNum, $payload);
        $disposition = $this->mapDisposition($normEvent, $payload);

        $existing = $this->callLogs->where('pbx_uniqueid', $uniqueid)->first();
        $now = date('Y-m-d H:i:s');

        $rowData = [
            'pbx_uniqueid'          => $uniqueid,
            'pbx_linkedid'          => $linkedid !== '' ? $linkedid : null,
            'call_direction'        => $direction,
            'caller_number'         => $callerNum !== '' ? $callerNum : 'UNKNOWN',
            'caller_name'           => $callerName !== '' ? $callerName : null,
            'dialed_number'         => $dialedNum !== '' ? $dialedNum : 'UNKNOWN',
            'office_code'           => $officeCode,
            'handled_by_user_id'    => $userId ?: ($existing['handled_by_user_id'] ?? null),
            'linked_reference_type' => $refType !== '' ? $refType : ($existing['linked_reference_type'] ?? null),
            'linked_reference_id'   => $refId ?: ($existing['linked_reference_id'] ?? null),
            'call_started_at'       => $existing['call_started_at'] ?? ($payload['timestamp'] ?? $now),
            'duration_sec'          => (int) ($payload['duration_sec'] ?? $existing['duration_sec'] ?? 0),
            'billsec'               => (int) ($payload['billsec'] ?? $existing['billsec'] ?? 0),
            'disposition'           => $disposition,
            'sync_source'           => 'webhook',
            'raw_payload'           => json_encode($payload, JSON_UNESCAPED_UNICODE),
        ];

        if ($existing !== null) {
            // Preserve higher-fidelity CDR values if already synced
            if (($existing['sync_source'] ?? '') === 'graphql_cdr') {
                $rowData['duration_sec'] = $existing['duration_sec'];
                $rowData['billsec']      = $existing['billsec'];
                $rowData['disposition']  = $existing['disposition'];
            }
            $this->callLogs->update($existing['id'], $rowData);
        } else {
            $this->callLogs->insert($rowData);
        }

        // Reconcile broadcast recipient if applicable
        if ($refType === 'broadcast_recipient' && $refId) {
            $this->reconcileBroadcastRecipient($refId, $normEvent, $uniqueid, $payload);
        } else {
            $byUniqueid = $this->recipients->where('last_pbx_uniqueid', $uniqueid)->first();
            if ($byUniqueid !== null) {
                $this->reconcileBroadcastRecipient((int) $byUniqueid['id'], $normEvent, $uniqueid, $payload);
            }
        }

        // Screen-pop cache management
        $this->updateScreenpopCache($normEvent, $targetExt, [
            'event'         => $normEvent,
            'uniqueid'      => $uniqueid,
            'linkedid'      => $linkedid,
            'caller_number' => $callerNum,
            'caller_name'   => $callerName,
            'dialed_number' => $dialedNum,
            'office_code'   => $officeCode,
            'office_name'   => $mapping['office_name'] ?? null,
            'timestamp'     => $now,
        ]);

        return ['ok' => true, 'event' => $normEvent, 'uniqueid' => $uniqueid];
    }

    private function normalizeEventName(string $raw): string
    {
        return match (strtolower($raw)) {
            'dialbegin', 'ringing'    => 'ringing',
            'bridgeenter', 'answered' => 'answered',
            'hangup'                  => 'hangup',
            default                   => strtolower($raw) ?: 'unknown',
        };
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function inferDirection(string $caller, string $dialed, array $payload): string
    {
        if (! empty($payload['call_direction']) && in_array($payload['call_direction'], ['inbound', 'outbound', 'internal'], true)) {
            return (string) $payload['call_direction'];
        }
        $cLen = strlen(preg_replace('/\D+/', '', $caller) ?? '');
        $dLen = strlen(preg_replace('/\D+/', '', $dialed) ?? '');
        if ($cLen <= 5 && $dLen <= 5) {
            return 'internal';
        }
        if ($cLen <= 5 && $dLen > 5) {
            return 'outbound';
        }
        return 'inbound';
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function mapDisposition(string $normEvent, array $payload): string
    {
        if (! empty($payload['disposition'])) {
            return strtoupper(trim((string) $payload['disposition']));
        }
        return match ($normEvent) {
            'ringing'  => 'RINGING',
            'answered' => 'ANSWERED',
            'hangup'   => strtoupper((string) ($payload['Cause-txt'] ?? 'HANGUP')),
            default    => 'UNKNOWN',
        };
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function reconcileBroadcastRecipient(int $recipientId, string $normEvent, string $uniqueid, array $payload): void
    {
        $recipient = $this->recipients->find($recipientId);
        if ($recipient === null) {
            return;
        }

        $campaign = $this->campaigns->find((int) $recipient['campaign_id']);
        $billsec  = (int) ($payload['billsec'] ?? 0);
        $cause    = strtoupper((string) ($payload['disposition'] ?? $payload['Cause-txt'] ?? ''));
        $dtmf     = isset($payload['dtmf_pressed']) ? substr(trim((string) $payload['dtmf_pressed']), 0, 5) : null;

        $update = [
            'last_pbx_uniqueid' => $uniqueid,
        ];
        if ($dtmf !== null && $dtmf !== '') {
            $update['dtmf_pressed'] = $dtmf;
        }

        if ($normEvent === 'answered') {
            $update['queue_status'] = 'answered';
            $update['completed_at'] = date('Y-m-d H:i:s');
        } elseif ($normEvent === 'hangup') {
            if ($recipient['queue_status'] === 'answered' || str_contains($cause, 'ANSWER')) {
                $update['queue_status'] = ($billsec > 0 && $billsec < 4) ? 'voicemail_or_short' : 'answered';
                $update['completed_at'] = date('Y-m-d H:i:s');
            } elseif (str_contains($cause, 'BUSY')) {
                $this->scheduleRetryOrFail($recipient, $campaign, 'busy', $update);
            } elseif (str_contains($cause, 'NO ANSWER') || str_contains($cause, 'NOANSWER')) {
                $this->scheduleRetryOrFail($recipient, $campaign, 'no_answer', $update);
            } else {
                $this->scheduleRetryOrFail($recipient, $campaign, 'failed', $update);
            }
        }

        $this->recipients->update($recipientId, $update);
        $this->campaigns->refreshCounters((int) $recipient['campaign_id']);
    }

    /**
     * @param array<string, mixed> $recipient
     * @param array<string, mixed>|null $campaign
     * @param array<string, mixed> $update
     */
    private function scheduleRetryOrFail(array $recipient, ?array $campaign, string $status, array &$update): void
    {
        $maxRetries = (int) ($campaign['max_retries'] ?? 2);
        $delayMin   = max(1, (int) ($campaign['retry_delay_minutes'] ?? 10));
        $attempts   = (int) ($recipient['attempt_count'] ?? 0);

        if ($attempts <= $maxRetries && in_array($status, ['no_answer', 'busy'], true)) {
            $update['queue_status']    = 'pending';
            $update['next_attempt_at'] = date('Y-m-d H:i:s', time() + ($delayMin * 60));
        } else {
            $update['queue_status'] = $status;
            $update['completed_at'] = date('Y-m-d H:i:s');
        }
    }

    /**
     * @param array<string, mixed> $screenpopData
     */
    private function updateScreenpopCache(string $normEvent, string $extension, array $screenpopData): void
    {
        if ($extension === '') {
            return;
        }

        $ttl = max(10, (int) $this->settings->getValue('screenpop_ttl_seconds', $this->config->screenpopTtl));
        $cache = Services::cache();
        $key = 'pbx_screenpop_ext_' . preg_replace('/[^A-Za-z0-9_\-]/', '', $extension);

        if ($normEvent === 'hangup') {
            $existing = $cache->get($key);
            if (is_array($existing) && ($existing['uniqueid'] ?? '') === $screenpopData['uniqueid']) {
                $cache->delete($key);
            }
            return;
        }

        if (in_array($normEvent, ['ringing', 'answered'], true)) {
            // Only push to cache if at least one user has screenpop enabled for this extension
            if ($this->userExts->getScreenpopUsersForExtension($extension) !== []) {
                $cache->save($key, $screenpopData, $ttl);
            }
        }
    }
}
