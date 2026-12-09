<?php

namespace App\Services\Miso;

use App\Services\NotificationService;
use CodeIgniter\Database\BaseConnection;
use DateTimeImmutable;
use DateTimeZone;
use Throwable;

class MisoSlaService
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    public function attachInitialSla(int $ticketId, ?int $priorityId, ?int $categoryId, string $submittedAt): ?array
    {
        if (! $priorityId) {
            return null;
        }

        $policy = null;
        if ($categoryId) {
            $policy = $this->db->table('miso_sla_policies')
                ->where(['priority_id' => $priorityId, 'category_id' => $categoryId, 'active' => 1])
                ->get()
                ->getRowArray();
        }
        if ($policy === null) {
            $policy = $this->db->table('miso_sla_policies')
                ->where(['priority_id' => $priorityId, 'category_id' => null, 'active' => 1])
                ->get()
                ->getRowArray();
        }
        if ($policy === null) {
            return null;
        }

        $calendar = $this->getCalendar((int) $policy['calendar_id']);
        $start = new DateTimeImmutable($submittedAt, new DateTimeZone('UTC'));
        $responseDue = $this->addBusinessMinutes($start, (int) $policy['response_minutes'], $calendar);
        $resolutionDue = $this->addBusinessMinutes($start, (int) $policy['resolution_minutes'], $calendar);

        $instance = [
            'ticket_id' => $ticketId,
            'sla_policy_id' => (int) $policy['id'],
            'response_due_at' => $responseDue->format('Y-m-d H:i:s'),
            'resolution_due_at' => $resolutionDue->format('Y-m-d H:i:s'),
            'original_resolution_due_at' => $resolutionDue->format('Y-m-d H:i:s'),
            'paused_at' => null,
            'total_paused_minutes' => 0,
            'elapsed_response_minutes' => 0,
            'elapsed_resolution_minutes' => 0,
            'response_met' => null,
            'resolution_met' => null,
            'breached_at' => null,
            'last_evaluated_at' => gmdate('Y-m-d H:i:s'),
        ];

        $this->db->table('miso_sla_instances')->insert($instance);
        $instance['id'] = (int) $this->db->insertID();

        $this->logEvent($instance['id'], $ticketId, 'created', [
            'policy_id' => (int) $policy['id'],
            'response_due_at' => $instance['response_due_at'],
            'resolution_due_at' => $instance['resolution_due_at'],
        ]);

        return $instance;
    }

    public function handleStatusChange(int $ticketId, string $fromStatus, string $toStatus, ?int $actorId = null): void
    {
        $instance = $this->db->table('miso_sla_instances')->where('ticket_id', $ticketId)->get()->getRowArray();
        if ($instance === null) {
            return;
        }

        $policy = $this->db->table('miso_sla_policies')->where('id', $instance['sla_policy_id'])->get()->getRowArray();
        $pauseStatuses = json_decode((string) ($policy['pause_on_statuses_json'] ?? '["on_hold","awaiting_parts"]'), true) ?: ['on_hold', 'awaiting_parts'];
        $now = gmdate('Y-m-d H:i:s');

        // Pause SLA
        if (in_array($toStatus, $pauseStatuses, true) && empty($instance['paused_at'])) {
            $this->db->table('miso_sla_instances')->where('id', $instance['id'])->update([
                'paused_at' => $now,
                'last_evaluated_at' => $now,
            ]);
            $this->db->table('miso_tickets')->where('id', $ticketId)->update(['sla_status' => 'paused']);
            $this->logEvent((int) $instance['id'], $ticketId, 'paused', ['status' => $toStatus], $actorId);
            return;
        }

        // Resume SLA
        if (! in_array($toStatus, $pauseStatuses, true) && ! empty($instance['paused_at'])) {
            $pausedSeconds = max(0, strtotime($now) - strtotime((string) $instance['paused_at']));
            $pausedMinutes = (int) ceil($pausedSeconds / 60);
            $newDue = gmdate('Y-m-d H:i:s', strtotime((string) $instance['resolution_due_at']) + ($pausedMinutes * 60));

            $this->db->table('miso_sla_instances')->where('id', $instance['id'])->update([
                'paused_at' => null,
                'total_paused_minutes' => ((int) $instance['total_paused_minutes']) + $pausedMinutes,
                'resolution_due_at' => $newDue,
                'last_evaluated_at' => $now,
            ]);
            $newSlaStatus = strtotime($now) > strtotime($newDue) ? 'breached' : 'on_track';
            $this->db->table('miso_tickets')->where('id', $ticketId)->update(['sla_status' => $newSlaStatus]);
            $this->logEvent((int) $instance['id'], $ticketId, 'resumed', [
                'paused_minutes' => $pausedMinutes,
                'new_resolution_due_at' => $newDue,
            ], $actorId);
        }

        // Mark met/breached on resolution or closure
        if (in_array($toStatus, ['resolved', 'acknowledged', 'closed'], true)) {
            $met = strtotime($now) <= strtotime((string) $instance['resolution_due_at']) ? 1 : 0;
            $this->db->table('miso_sla_instances')->where('id', $instance['id'])->update([
                'resolution_met' => $met,
                'last_evaluated_at' => $now,
            ]);
            $this->db->table('miso_tickets')->where('id', $ticketId)->update([
                'sla_status' => $met === 1 ? 'met' : 'breached',
            ]);
        }
    }

    /**
     * Evaluate all active SLAs and trigger idempotent warnings/breaches/escalations.
     */
    public function evaluateAllActiveSlas(): array
    {
        $now = gmdate('Y-m-d H:i:s');
        $nowTs = strtotime($now);
        $summary = ['evaluated' => 0, 'warned_75' => 0, 'warned_90' => 0, 'breached' => 0];

        $rows = $this->db->table('miso_sla_instances si')
            ->select('si.*, t.ticket_number, t.subject, t.status, t.escalation_status, t.sla_status, t.assigned_technician_id, t.submitted_at, p.warning_percent, p.escalation_percent')
            ->join('miso_tickets t', 't.id = si.ticket_id')
            ->join('miso_sla_policies p', 'p.id = si.sla_policy_id')
            ->whereIn('t.status', ['submitted', 'under_review', 'assigned', 'in_progress', 'pending_approval', 'reopened'])
            ->where('si.paused_at', null)
            ->where('t.deleted_at', null)
            ->get()
            ->getResultArray();

        foreach ($rows as $row) {
            $summary['evaluated']++;
            $ticketId = (int) $row['ticket_id'];
            $instanceId = (int) $row['id'];
            $startTs = strtotime((string) $row['submitted_at']);
            $dueTs = strtotime((string) $row['resolution_due_at']);
            $totalSpan = max(60, $dueTs - $startTs);
            $elapsed = max(0, $nowTs - $startTs);
            $pct = ($elapsed / $totalSpan) * 100;

            if ($nowTs > $dueTs && empty($row['breached_at'])) {
                $this->db->table('miso_sla_instances')->where('id', $instanceId)->update([
                    'breached_at' => $now,
                    'resolution_met' => 0,
                    'last_evaluated_at' => $now,
                ]);
                $this->db->table('miso_tickets')->where('id', $ticketId)->update([
                    'sla_status' => 'breached',
                    'escalation_status' => 'escalated',
                ]);
                $this->logEvent($instanceId, $ticketId, 'breached', ['percent' => round($pct, 1)]);
                $this->triggerEscalation($ticketId, 'breach_100', $row);
                $summary['breached']++;
                continue;
            }

            $escPct = (int) ($row['escalation_percent'] ?? 90);
            $warnPct = (int) ($row['warning_percent'] ?? 75);

            if ($pct >= $escPct && ! in_array($row['escalation_status'], ['warned_90', 'escalated', 'prolonged'], true)) {
                $this->db->table('miso_tickets')->where('id', $ticketId)->update([
                    'sla_status' => 'warning',
                    'escalation_status' => 'warned_90',
                ]);
                $this->logEvent($instanceId, $ticketId, 'warned_90', ['percent' => round($pct, 1)]);
                $this->triggerEscalation($ticketId, 'warning_90', $row);
                $summary['warned_90']++;
            } elseif ($pct >= $warnPct && $row['escalation_status'] === 'none') {
                $this->db->table('miso_tickets')->where('id', $ticketId)->update([
                    'sla_status' => 'warning',
                    'escalation_status' => 'warned_75',
                ]);
                $this->logEvent($instanceId, $ticketId, 'warned_75', ['percent' => round($pct, 1)]);
                if (! empty($row['assigned_technician_id'])) {
                    $this->notifyIdempotent(
                        $ticketId,
                        'sla_warning_75',
                        [(int) $row['assigned_technician_id']],
                        "SLA Warning (75%): {$row['ticket_number']}",
                        "Ticket {$row['ticket_number']} ({$row['subject']}) has reached 75% of its resolution SLA."
                    );
                }
                $summary['warned_75']++;
            }

            $this->db->table('miso_sla_instances')->where('id', $instanceId)->update(['last_evaluated_at' => $now]);
        }

        // Prolonged breach (150%+) check on already-breached open tickets
        $prolongedRows = $this->db->table('miso_sla_instances si')
            ->select('si.*, t.ticket_number, t.subject, t.escalation_status, t.submitted_at')
            ->join('miso_tickets t', 't.id = si.ticket_id')
            ->whereIn('t.status', ['submitted', 'under_review', 'assigned', 'in_progress', 'pending_approval', 'reopened'])
            ->where('si.paused_at', null)
            ->where('si.breached_at IS NOT NULL', null, false)
            ->where('t.escalation_status !=', 'prolonged')
            ->where('t.deleted_at', null)
            ->get()
            ->getResultArray();

        foreach ($prolongedRows as $prow) {
            $pStart = strtotime((string) $prow['submitted_at']);
            $pDue = strtotime((string) $prow['resolution_due_at']);
            $pSpan = max(60, $pDue - $pStart);
            $pPct = (max(0, $nowTs - $pStart) / $pSpan) * 100;
            if ($pPct >= 150) {
                $tid = (int) $prow['ticket_id'];
                $this->db->table('miso_tickets')->where('id', $tid)->update(['escalation_status' => 'prolonged']);
                $this->logEvent((int) $prow['id'], $tid, 'prolonged_breach', ['percent' => round($pPct, 1)]);
                $this->triggerEscalation($tid, 'prolonged_breach', $prow);
                $summary['prolonged'] = ($summary['prolonged'] ?? 0) + 1;
            }
        }

        return $summary;
    }

    /**
     * Recalculate SLA deadlines when priority changes while preserving original_resolution_due_at.
     */
    public function recalculateForPriorityChange(int $ticketId, int $newPriorityId, ?int $categoryId, int $actorId): void
    {
        $instance = $this->db->table('miso_sla_instances')->where('ticket_id', $ticketId)->get()->getRowArray();
        $ticket = $this->db->table('miso_tickets')->where('id', $ticketId)->get()->getRowArray();
        if ($instance === null || $ticket === null) {
            return;
        }

        $policy = null;
        if ($categoryId) {
            $policy = $this->db->table('miso_sla_policies')->where(['priority_id' => $newPriorityId, 'category_id' => $categoryId, 'active' => 1])->get()->getRowArray();
        }
        if ($policy === null) {
            $policy = $this->db->table('miso_sla_policies')->where(['priority_id' => $newPriorityId, 'category_id' => null, 'active' => 1])->get()->getRowArray();
        }
        if ($policy === null) {
            return;
        }

        $calendar = $this->getCalendar((int) $policy['calendar_id']);
        $start = new DateTimeImmutable((string) $ticket['submitted_at'], new DateTimeZone('UTC'));
        $newResp = $this->addBusinessMinutes($start, (int) $policy['response_minutes'], $calendar);
        $newRes = $this->addBusinessMinutes($start, (int) $policy['resolution_minutes'], $calendar);
        $pausedSec = ((int) $instance['total_paused_minutes']) * 60;
        $newResTs = $newRes->getTimestamp() + $pausedSec;
        $newResStr = gmdate('Y-m-d H:i:s', $newResTs);

        $this->db->table('miso_sla_instances')->where('id', (int) $instance['id'])->update([
            'sla_policy_id' => (int) $policy['id'],
            'response_due_at' => $newResp->format('Y-m-d H:i:s'),
            'resolution_due_at' => $newResStr,
            'last_evaluated_at' => gmdate('Y-m-d H:i:s'),
        ]);

        $slaStatus = (! empty($instance['paused_at'])) ? 'paused' : (time() > $newResTs ? 'breached' : 'on_track');
        $this->db->table('miso_tickets')->where('id', $ticketId)->update(['sla_status' => $slaStatus]);
        $this->logEvent((int) $instance['id'], $ticketId, 'recalculated', [
            'new_priority_id' => $newPriorityId,
            'new_resolution_due_at' => $newResStr,
        ], $actorId);
    }

    /**
     * Add business minutes respecting operating hours, workdays, and holidays.
     */
    public function addBusinessMinutes(DateTimeImmutable $startUtc, int $minutes, array $calendar): DateTimeImmutable
    {
        $minutes = max(1, $minutes);
        $tz = new DateTimeZone((string) ($calendar['timezone'] ?? 'Asia/Manila'));
        $workDays = json_decode((string) ($calendar['work_days_json'] ?? '[1,2,3,4,5]'), true) ?: [1, 2, 3, 4, 5];
        $holidays = json_decode((string) ($calendar['holidays_json'] ?? '[]'), true) ?: [];
        $startStr = (string) ($calendar['work_start_time'] ?? '08:00');
        $endStr = (string) ($calendar['work_end_time'] ?? '17:00');

        $cursor = $startUtc->setTimezone($tz);
        $remaining = $minutes;
        $safety = 0;

        while ($remaining > 0 && $safety < 3650) {
            $safety++;
            $dow = (int) $cursor->format('N');
            $dateStr = $cursor->format('Y-m-d');

            if (! in_array($dow, $workDays, true) || in_array($dateStr, $holidays, true)) {
                $cursor = $cursor->modify('+1 day')->setTime(...$this->parseHm($startStr));
                continue;
            }

            $workStart = $cursor->setTime(...$this->parseHm($startStr));
            $workEnd = $cursor->setTime(...$this->parseHm($endStr));

            if ($cursor < $workStart) {
                $cursor = $workStart;
            }
            if ($cursor >= $workEnd) {
                $cursor = $cursor->modify('+1 day')->setTime(...$this->parseHm($startStr));
                continue;
            }

            $availMinutes = (int) floor(($workEnd->getTimestamp() - $cursor->getTimestamp()) / 60);
            if ($availMinutes >= $remaining) {
                $cursor = $cursor->modify('+' . $remaining . ' minutes');
                $remaining = 0;
            } else {
                $remaining -= $availMinutes;
                $cursor = $cursor->modify('+1 day')->setTime(...$this->parseHm($startStr));
            }
        }

        return $cursor->setTimezone(new DateTimeZone('UTC'));
    }

    private function parseHm(string $hm): array
    {
        $parts = explode(':', $hm);
        return [(int) ($parts[0] ?? 8), (int) ($parts[1] ?? 0), 0];
    }

    private function getCalendar(int $calendarId): array
    {
        return $this->db->table('miso_service_calendars')->where('id', $calendarId)->get()->getRowArray()
            ?: ['timezone' => 'Asia/Manila', 'work_days_json' => '[1,2,3,4,5]', 'work_start_time' => '08:00', 'work_end_time' => '17:00', 'holidays_json' => '[]'];
    }

    private function triggerEscalation(int $ticketId, string $triggerType, array $ticketRow): void
    {
        $rules = $this->db->table('miso_escalation_rules')
            ->where(['trigger_type' => $triggerType, 'active' => 1])
            ->get()
            ->getResultArray();

        $recipientIds = [];
        foreach ($rules as $rule) {
            if (! empty($rule['escalate_to_user_id'])) {
                $recipientIds[] = (int) $rule['escalate_to_user_id'];
            }
            if (! empty($rule['escalate_to_role_id'])) {
                $users = $this->db->table('users')->select('id')->where('role', (int) $rule['escalate_to_role_id'])->get()->getResultArray();
                foreach ($users as $u) {
                    $recipientIds[] = (int) $u['id'];
                }
            }
            $this->db->table('miso_escalation_events')->insert([
                'ticket_id' => $ticketId,
                'rule_id' => (int) $rule['id'],
                'escalation_level' => $triggerType === 'breach_100' ? 2 : 1,
                'notified_user_id' => $recipientIds[0] ?? null,
                'notes' => "Triggered {$triggerType} for {$ticketRow['ticket_number']}",
                'created_at' => gmdate('Y-m-d H:i:s'),
            ]);
        }

        $recipientIds = array_values(array_unique(array_filter($recipientIds)));
        if ($recipientIds !== []) {
            $this->notifyIdempotent(
                $ticketId,
                'sla_' . $triggerType,
                $recipientIds,
                "SLA Escalation ({$triggerType}): {$ticketRow['ticket_number']}",
                "Ticket {$ticketRow['ticket_number']} ({$ticketRow['subject']}) triggered {$triggerType}."
            );
        }
    }

    private function notifyIdempotent(int $ticketId, string $eventKey, array $userIds, string $title, string $message): void
    {
        foreach ($userIds as $uid) {
            $dedupeKey = "miso:{$ticketId}:{$eventKey}:u{$uid}";
            if ($this->db->table('miso_notifications')->where('dedupe_key', $dedupeKey)->countAllResults() > 0) {
                continue;
            }
            $user = $this->db->table('users')->select('id, email')->where('id', $uid)->get()->getRowArray();
            $this->db->table('miso_notifications')->insert([
                'ticket_id' => $ticketId,
                'event_key' => $eventKey,
                'recipient_user_id' => $uid,
                'recipient_email' => $user['email'] ?? null,
                'channel' => 'in_app',
                'status' => 'sent',
                'dedupe_key' => $dedupeKey,
                'sent_at' => gmdate('Y-m-d H:i:s'),
                'created_at' => gmdate('Y-m-d H:i:s'),
            ]);

            if (class_exists(NotificationService::class)) {
                try {
                    (new NotificationService($this->db))->dispatch('miso_' . $eventKey, [$uid], [], [
                        'title' => $title,
                        'message' => $message,
                        'category' => 'MISO Helpdesk',
                        'link_url' => 'miso/tickets/' . $ticketId,
                        'related_type' => 'miso_ticket',
                        'related_id' => $ticketId,
                        'send_email' => true,
                    ]);
                } catch (Throwable) {
                }
            }
        }
    }

    private function logEvent(int $instanceId, int $ticketId, string $eventType, array $details = [], ?int $actorId = null): void
    {
        $this->db->table('miso_sla_events')->insert([
            'sla_instance_id' => $instanceId,
            'ticket_id' => $ticketId,
            'event_type' => $eventType,
            'details_json' => json_encode($details, JSON_UNESCAPED_UNICODE),
            'actor_id' => $actorId && $actorId > 0 ? $actorId : null,
            'created_at' => gmdate('Y-m-d H:i:s'),
        ]);
    }
}
