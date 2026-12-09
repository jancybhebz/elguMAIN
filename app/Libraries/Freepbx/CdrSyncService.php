<?php

namespace App\Libraries\Freepbx;

use App\Models\PbxCallLogModel;
use App\Models\PbxDepartmentMappingModel;
use App\Models\PbxSettingModel;
use CodeIgniter\Events\Events;
use Config\Freepbx as FreepbxConfig;
use Config\Services;

class CdrSyncService
{
    private PbxSettingModel $settings;
    private PbxCallLogModel $callLogs;
    private PbxDepartmentMappingModel $deptMappings;
    private FreepbxClient $client;
    private FreepbxConfig $config;

    public function __construct(?FreepbxClient $client = null)
    {
        $this->settings     = new PbxSettingModel();
        $this->callLogs     = new PbxCallLogModel();
        $this->deptMappings = new PbxDepartmentMappingModel();
        $this->client       = $client ?? new FreepbxClient($this->settings);
        $this->config       = config(FreepbxConfig::class);
    }

    /**
     * Synchronizes CDRs from FreePBX GraphQL using a cache mutex and lookback watermark.
     *
     * @return array{ok: bool, synced: int, missed_events: int, message: string}
     */
    public function sync(?string $overrideFrom = null): array
    {
        if (! $this->settings->isMasterEnabled()) {
            return ['ok' => false, 'synced' => 0, 'missed_events' => 0, 'message' => 'FreePBX integration is disabled (master_enabled = 0).'];
        }

        if (! (bool) $this->settings->getValue('cdr_sync_enabled', true)) {
            return ['ok' => false, 'synced' => 0, 'missed_events' => 0, 'message' => 'CDR sync is disabled.'];
        }

        $cache = Services::cache();
        $lockKey = 'pbx_cdr_sync_lock';
        if ($cache->get($lockKey)) {
            return ['ok' => false, 'synced' => 0, 'missed_events' => 0, 'message' => 'CDR sync already running (mutex locked).'];
        }
        $cache->save($lockKey, date('c'), 180);

        $synced = 0;
        $missedEvents = 0;

        try {
            $tz = new \DateTimeZone((string) $this->settings->getValue('pbx_timezone', $this->config->pbxTimezone));
            $nowDt = new \DateTimeImmutable('now', $tz);
            $lookback = max(1, (int) $this->settings->getValue('cdr_lookback_minutes', 5));

            if ($overrideFrom !== null && $overrideFrom !== '') {
                $fromDt = new \DateTimeImmutable($overrideFrom, $tz);
            } else {
                $lastSync = trim((string) $this->settings->getValue('last_cdr_sync_at', ''));
                $baseDt = $lastSync !== ''
                    ? new \DateTimeImmutable($lastSync, $tz)
                    : $nowDt->modify('-24 hours');
                $fromDt = $baseDt->modify("-{$lookback} minutes");
            }

            $fromDate = $fromDt->format('Y-m-d');
            $toDate   = $nowDt->format('Y-m-d');
            $fromTs   = $fromDt->format('Y-m-d H:i:s');
            $toTs     = $nowDt->format('Y-m-d H:i:s');

            $pageSize = 100;
            $offset   = 0;
            $reachedWindowStart = false;

            do {
                $res = $this->client->fetchAllCdrs($fromDate, $toDate, $pageSize, $offset);
                if (! $res['ok']) {
                    return ['ok' => false, 'synced' => $synced, 'missed_events' => $missedEvents, 'message' => (string) $res['error']];
                }

                $items = $res['items'];
                foreach ($items as $cdr) {
                    if (! is_array($cdr)) {
                        continue;
                    }
                    $cdrDate = trim((string) ($cdr['calldate'] ?? ''));
                    if ($cdrDate !== '' && $cdrDate < $fromTs) {
                        $reachedWindowStart = true;
                        continue;
                    }
                    $triggeredMissed = $this->upsertCdrRow($cdr);
                    $synced++;
                    if ($triggeredMissed) {
                        $missedEvents++;
                    }
                }

                $offset += count($items);
            } while (! $reachedWindowStart && count($items) === $pageSize && $offset < (int) $res['total']);

            $this->settings->setSetting('routing', 'last_cdr_sync_at', $toTs, 'string');

            return [
                'ok'            => true,
                'synced'        => $synced,
                'missed_events' => $missedEvents,
                'message'       => "Synced {$synced} CDR record(s) from {$fromTs} to {$toTs}.",
            ];
        } catch (\Throwable $e) {
            log_message('error', '[PBX_CDR] Sync exception: ' . $e->getMessage());
            return ['ok' => false, 'synced' => $synced, 'missed_events' => $missedEvents, 'message' => $e->getMessage()];
        } finally {
            $cache->delete($lockKey);
        }
    }

    /**
     * Upserts a single CDR row on pbx_uniqueid, preserving linked references & merging raw_payload.
     */
    private function upsertCdrRow(array $cdr): bool
    {
        $uniqueid = trim((string) ($cdr['uniqueid'] ?? $cdr['id'] ?? ''));
        if ($uniqueid === '') {
            return false;
        }

        $linkedid  = trim((string) ($cdr['linkedid'] ?? $uniqueid));
        $src       = trim((string) ($cdr['src'] ?? $cdr['cnum'] ?? ''));
        $dst       = trim((string) ($cdr['dst'] ?? ''));
        $cnam      = $this->resolveCallerName($cdr);
        $callDate  = trim((string) ($cdr['calldate'] ?? date('Y-m-d H:i:s')));
        $duration  = (int) ($cdr['duration'] ?? 0);
        $billsec   = (int) ($cdr['billsec'] ?? 0);
        $disp      = strtoupper(trim((string) ($cdr['disposition'] ?? 'UNKNOWN')));
        $recFile   = trim((string) ($cdr['recordingfile'] ?? ''));

        $existing = $this->callLogs->where('pbx_uniqueid', $uniqueid)->first();
        $mapping  = $this->deptMappings->resolveByNumber($dst);
        $officeCode = $existing['office_code'] ?? ($mapping['office_code'] ?? null);

        $existingPayload = [];
        if ($existing !== null && ! empty($existing['raw_payload'])) {
            $decoded = json_decode((string) $existing['raw_payload'], true);
            if (is_array($decoded)) {
                $existingPayload = $decoded;
            }
        }
        $mergedPayload = array_merge($existingPayload, ['graphql_cdr' => $cdr]);

        $direction = $existing['call_direction'] ?? $this->inferDirection($src, $dst, (string) ($cdr['dcontext'] ?? ''));

        $data = [
            'pbx_uniqueid'          => $uniqueid,
            'pbx_linkedid'          => $linkedid !== '' ? $linkedid : null,
            'call_direction'        => $direction,
            'caller_number'         => $src !== '' ? $src : ($existing['caller_number'] ?? 'UNKNOWN'),
            'caller_name'           => $cnam !== '' ? $cnam : ($existing['caller_name'] ?? null),
            'dialed_number'         => $dst !== '' ? $dst : ($existing['dialed_number'] ?? 'UNKNOWN'),
            'office_code'           => $officeCode,
            'handled_by_user_id'    => $existing['handled_by_user_id'] ?? null,
            'linked_reference_type' => $existing['linked_reference_type'] ?? null,
            'linked_reference_id'   => $existing['linked_reference_id'] ?? null,
            'call_started_at'       => $callDate,
            'duration_sec'          => $duration,
            'billsec'               => $billsec,
            'disposition'           => $disp,
            'recording_file'        => $recFile !== '' ? $recFile : ($existing['recording_file'] ?? null),
            'sync_source'           => 'graphql_cdr',
            'raw_payload'           => json_encode($mergedPayload, JSON_UNESCAPED_UNICODE),
        ];

        if ($existing !== null) {
            $this->callLogs->update($existing['id'], $data);
            $logId = (int) $existing['id'];
        } else {
            $this->callLogs->insert($data);
            $logId = (int) $this->callLogs->getInsertID();
        }

        // Fire lgu.hotline.missed_call event when disposition is NO ANSWER/BUSY, auto_create_ticket=1, and unlinked
        if (
            in_array($disp, ['NO ANSWER', 'BUSY'], true)
            && $mapping !== null
            && (int) ($mapping['auto_create_ticket'] ?? 0) === 1
            && empty($data['linked_reference_id'])
        ) {
            $data['id'] = $logId;
            Events::trigger('lgu.hotline.missed_call', $data, $mapping);
            return true;
        }

        return false;
    }

    /**
     * Resolves a caller display name from GraphQL CDR fields (`cnam`, `outbound_cnam`, or `clid`).
     *
     * @param array<string, mixed> $cdr
     */
    private function resolveCallerName(array $cdr): string
    {
        foreach (['cnam', 'outbound_cnam'] as $key) {
            $val = trim((string) ($cdr[$key] ?? ''));
            if ($val !== '') {
                return $val;
            }
        }

        $clid = trim((string) ($cdr['clid'] ?? ''));
        if ($clid !== '' && preg_match('/^"([^"]+)"\s*</', $clid, $m)) {
            return trim($m[1]);
        }

        return '';
    }

    private function inferDirection(string $src, string $dst, string $dcontext): string
    {
        if (str_contains($dcontext, 'from-trunk') || str_contains($dcontext, 'from-pstn')) {
            return 'inbound';
        }
        $sLen = strlen(preg_replace('/\D+/', '', $src) ?? '');
        $dLen = strlen(preg_replace('/\D+/', '', $dst) ?? '');
        if ($sLen <= 5 && $dLen <= 5) {
            return 'internal';
        }
        if ($sLen <= 5 && $dLen > 5) {
            return 'outbound';
        }
        return 'inbound';
    }
}
