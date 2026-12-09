<?php

namespace App\Services\Miso;

use App\Services\NotificationService;
use CodeIgniter\Database\BaseConnection;
use DomainException;
use InvalidArgumentException;
use Throwable;

class MisoTicketService
{
    public const STATUSES = [
        'submitted',
        'under_review',
        'assigned',
        'in_progress',
        'on_hold',
        'awaiting_parts',
        'pending_approval',
        'resolved',
        'acknowledged',
        'closed',
        'reopened',
        'cancelled',
    ];

    private const ALLOWED_TRANSITIONS = [
        'submitted' => ['under_review', 'assigned', 'in_progress', 'pending_approval', 'cancelled'],
        'under_review' => ['assigned', 'in_progress', 'on_hold', 'awaiting_parts', 'pending_approval', 'cancelled'],
        'assigned' => ['in_progress', 'on_hold', 'awaiting_parts', 'pending_approval', 'resolved', 'cancelled'],
        'in_progress' => ['on_hold', 'awaiting_parts', 'pending_approval', 'resolved', 'cancelled'],
        'on_hold' => ['in_progress', 'assigned', 'awaiting_parts', 'cancelled'],
        'awaiting_parts' => ['in_progress', 'pending_approval', 'resolved', 'cancelled'],
        'pending_approval' => ['assigned', 'in_progress', 'awaiting_parts', 'cancelled'],
        'resolved' => ['acknowledged', 'closed', 'reopened'],
        'acknowledged' => ['closed', 'reopened'],
        'reopened' => ['assigned', 'in_progress', 'on_hold', 'awaiting_parts', 'resolved', 'cancelled'],
        'closed' => ['reopened'],
        'cancelled' => [],
    ];

    private BaseConnection $db;
    private MisoAuditService $audit;
    private MisoSlaService $sla;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
        $this->audit = new MisoAuditService($this->db);
        $this->sla = new MisoSlaService($this->db);
    }

    /**
     * Generate unique annual ticket number MISO-YYYY-00001 using row-level locking.
     */
    public function nextTicketNumber(?int $year = null): string
    {
        $year ??= (int) gmdate('Y');
        $prefix = $this->getSetting('ticket_prefix', 'MISO');
        $now = gmdate('Y-m-d H:i:s');

        $row = $this->db->query(
            'SELECT id, last_number FROM miso_ticket_sequences WHERE seq_year = ? FOR UPDATE',
            [$year]
        )->getRowArray();

        if ($row === null) {
            $next = 1;
            $this->db->table('miso_ticket_sequences')->insert([
                'seq_year' => $year,
                'last_number' => $next,
                'updated_at' => $now,
            ]);
        } else {
            $next = ((int) $row['last_number']) + 1;
            $this->db->table('miso_ticket_sequences')->where('id', $row['id'])->update([
                'last_number' => $next,
                'updated_at' => $now,
            ]);
        }

        return sprintf('%s-%04d-%05d', $prefix, $year, $next);
    }

    public function createTicket(array $input, int $actorId, ?string $ip = null): array
    {
        $subject = trim((string) ($input['subject'] ?? ''));
        $description = trim((string) ($input['description'] ?? ''));
        if ($subject === '' || $description === '') {
            throw new InvalidArgumentException('Subject and issue description are required.');
        }

        $requesterName = trim((string) ($input['requester_name'] ?? ''));
        if ($requesterName === '' && $actorId > 0) {
            $u = $this->db->table('users')->where('id', $actorId)->get()->getRowArray();
            $requesterName = (string) ($u['fullname'] ?? 'Staff User');
        }
        if ($requesterName === '') {
            throw new InvalidArgumentException('Requester name is required.');
        }

        $categoryId = ! empty($input['category_id']) ? (int) $input['category_id'] : null;
        $priorityId = ! empty($input['priority_id']) ? (int) $input['priority_id'] : $this->defaultPriorityId();
        $equipmentId = ! empty($input['equipment_id']) ? (int) $input['equipment_id'] : null;
        $departmentId = ! empty($input['department_id']) ? (int) $input['department_id'] : null;

        if (! $departmentId && $actorId > 0) {
            $u = $this->db->table('users')->select('office_id')->where('id', $actorId)->get()->getRowArray();
            $departmentId = ! empty($u['office_id']) ? (int) $u['office_id'] : null;
        }

        $now = gmdate('Y-m-d H:i:s');
        $this->db->transException(true)->transStart();

        $ticketNumber = $this->nextTicketNumber();
        $payload = [
            'ticket_number' => $ticketNumber,
            'tdms_transaction_id' => ! empty($input['tdms_transaction_id']) ? (int) $input['tdms_transaction_id'] : null,
            'ims_request_id' => ! empty($input['ims_request_id']) ? (int) $input['ims_request_id'] : null,
            'requester_user_id' => ! empty($input['requester_user_id']) ? (int) $input['requester_user_id'] : ($actorId > 0 ? $actorId : null),
            'requester_name' => mb_substr($requesterName, 0, 200),
            'requester_position' => $this->nullStr($input['requester_position'] ?? null, 120),
            'requester_email' => $this->nullStr($input['requester_email'] ?? null, 254),
            'requester_contact' => $this->nullStr($input['requester_contact'] ?? null, 60),
            'department_id' => $departmentId,
            'location' => $this->nullStr($input['location'] ?? null, 255),
            'service_type' => in_array($input['service_type'] ?? 'Repair', ['Maintenance', 'Repair', 'Technical Support', 'Inspection'], true) ? ($input['service_type'] ?? 'Repair') : 'Repair',
            'service_id' => ! empty($input['service_id']) ? (int) $input['service_id'] : null,
            'category_id' => $categoryId,
            'subcategory_id' => ! empty($input['subcategory_id']) ? (int) $input['subcategory_id'] : null,
            'priority_id' => $priorityId,
            'equipment_id' => $equipmentId,
            'unregistered_equipment_name' => $this->nullStr($input['unregistered_equipment_name'] ?? null, 180),
            'unregistered_asset_tag' => $this->nullStr($input['unregistered_asset_tag'] ?? null, 80),
            'unregistered_brand_model' => $this->nullStr($input['unregistered_brand_model'] ?? null, 150),
            'unregistered_serial_no' => $this->nullStr($input['unregistered_serial_no'] ?? null, 120),
            'subject' => mb_substr($subject, 0, 255),
            'description' => $description,
            'first_observed_at' => ! empty($input['first_observed_at']) ? $input['first_observed_at'] : null,
            'impacted_scope' => $this->nullStr($input['impacted_scope'] ?? null, 255),
            'occurrence_type' => in_array($input['occurrence_type'] ?? 'Continuous', ['Continuous', 'Intermittent'], true) ? ($input['occurrence_type'] ?? 'Continuous') : 'Continuous',
            'troubleshooting_done' => $this->nullStr($input['troubleshooting_done'] ?? null),
            'requested_assistance' => $this->nullStr($input['requested_assistance'] ?? null),
            'impact_level' => $this->nullStr($input['impact_level'] ?? null, 30),
            'status' => 'submitted',
            'approval_status' => 'not_required',
            'escalation_status' => 'none',
            'sla_status' => 'on_track',
            'reported_at' => ! empty($input['reported_at']) ? $input['reported_at'] : $now,
            'submitted_at' => $now,
            'created_by' => $actorId > 0 ? $actorId : null,
            'created_at' => $now,
        ];

        $this->db->table('miso_tickets')->insert($payload);
        $ticketId = (int) $this->db->insertID();

        $this->db->table('miso_ticket_status_history')->insert([
            'ticket_id' => $ticketId,
            'from_status' => null,
            'to_status' => 'submitted',
            'reason' => 'Initial ticket submission',
            'changed_by' => $actorId > 0 ? $actorId : null,
            'created_at' => $now,
        ]);

        $this->sla->attachInitialSla($ticketId, $priorityId, $categoryId, $now);
        (new MisoQrService($this->db))->issueTrackingToken($ticketId, $actorId);
        $this->audit->log($actorId, 'ticket.created', 'miso_ticket', $ticketId, [], ['ticket_number' => $ticketNumber, 'subject' => $subject], $ip);

        $this->db->transComplete();

        $this->notifyTicketEvent($ticketId, 'ticket_submitted', "Ticket Submitted: {$ticketNumber}", "Your request \"{$subject}\" ({$ticketNumber}) has been received.");

        return $this->findTicketRow($ticketId);
    }

    /**
     * Server-side DataTables query with strict RBAC department/own/assigned scoping.
     */
    public function dataTableList(array $params, int $actorId, ?int $actorOfficeId, array $perms): array
    {
        $builder = $this->db->table('miso_tickets t')
            ->select('t.id, t.ticket_number, t.subject, t.service_type, t.status, t.approval_status, t.escalation_status, t.sla_status, t.submitted_at, t.assigned_technician_id, t.requester_name, t.department_id, o.office_name, c.name AS category_name, p.name AS priority_name, p.color_class AS priority_color, u.fullname AS technician_name, si.resolution_due_at')
            ->join('offices o', 'o.id = t.department_id', 'left')
            ->join('miso_categories c', 'c.id = t.category_id', 'left')
            ->join('miso_priorities p', 'p.id = t.priority_id', 'left')
            ->join('users u', 'u.id = t.assigned_technician_id', 'left')
            ->join('miso_sla_instances si', 'si.ticket_id = t.id', 'left')
            ->where('t.deleted_at', null);

        $this->applyReadScope($builder, $actorId, $actorOfficeId, $perms);

        $recordsTotal = (clone $builder)->countAllResults(false);

        $statusFilter = trim((string) ($params['status_filter'] ?? ''));
        if ($statusFilter !== '' && $statusFilter !== 'all') {
            if ($statusFilter === 'overdue') {
                $builder->where('t.sla_status', 'breached');
            } elseif ($statusFilter === 'pending_approval') {
                $builder->groupStart()
                    ->where('t.status', 'pending_approval')
                    ->orWhere('t.approval_status', 'pending')
                    ->groupEnd();
            } else {
                $builder->where('t.status', $statusFilter);
            }
        }

        if (! empty($params['priority_id'])) {
            $builder->where('t.priority_id', (int) $params['priority_id']);
        }
        if (! empty($params['department_id'])) {
            $builder->where('t.department_id', (int) $params['department_id']);
        }

        $search = trim((string) ($params['search']['value'] ?? ''));
        if ($search !== '') {
            $builder->groupStart()
                ->like('t.ticket_number', $search)
                ->orLike('t.subject', $search)
                ->orLike('t.requester_name', $search)
                ->orLike('o.office_name', $search)
                ->orLike('u.fullname', $search)
                ->groupEnd();
        }

        $recordsFiltered = (clone $builder)->countAllResults(false);

        $start = max(0, (int) ($params['start'] ?? 0));
        $length = min(100, max(10, (int) ($params['length'] ?? 10)));
        $builder->orderBy('t.submitted_at', 'DESC')->limit($length, $start);

        $rows = $builder->get()->getResultArray();

        return [
            'draw' => (int) ($params['draw'] ?? 1),
            'recordsTotal' => $recordsTotal,
            'recordsFiltered' => $recordsFiltered,
            'data' => $rows,
        ];
    }

    public function getAuthorizedTicket(int $ticketId, int $actorId, ?int $actorOfficeId, array $perms): ?array
    {
        $builder = $this->db->table('miso_tickets t')
            ->select('t.*, o.office_name, c.name AS category_name, sc.name AS subcategory_name, p.name AS priority_name, p.code AS priority_code, p.color_class AS priority_color, u.fullname AS technician_name, e.asset_code, e.equipment_name, e.property_number, e.brand AS eq_brand, e.model AS eq_model, e.serial_number AS eq_serial, e.warranty_expiry, si.response_due_at, si.resolution_due_at, si.original_resolution_due_at, si.paused_at, si.total_paused_minutes')
            ->join('offices o', 'o.id = t.department_id', 'left')
            ->join('miso_categories c', 'c.id = t.category_id', 'left')
            ->join('miso_subcategories sc', 'sc.id = t.subcategory_id', 'left')
            ->join('miso_priorities p', 'p.id = t.priority_id', 'left')
            ->join('users u', 'u.id = t.assigned_technician_id', 'left')
            ->join('ims_equipment e', 'e.id = t.equipment_id', 'left')
            ->join('miso_sla_instances si', 'si.ticket_id = t.id', 'left')
            ->where('t.id', $ticketId)
            ->where('t.deleted_at', null);

        $this->applyReadScope($builder, $actorId, $actorOfficeId, $perms);
        $ticket = $builder->get()->getRowArray();
        if ($ticket === null) {
            return null;
        }

        $isMisoStaff = in_array('miso.ticket.view_all', $perms, true) || in_array('miso.ticket.resolve', $perms, true);

        $commentsQuery = $this->db->table('miso_ticket_comments')->where('ticket_id', $ticketId);
        if (! $isMisoStaff) {
            $commentsQuery->where('is_internal', 0);
        }

        $ticket['comments'] = $commentsQuery->orderBy('created_at', 'ASC')->get()->getResultArray();
        $ticket['history'] = $this->db->table('miso_ticket_status_history h')
            ->select('h.*, u.fullname AS actor_name')
            ->join('users u', 'u.id = h.changed_by', 'left')
            ->where('h.ticket_id', $ticketId)
            ->orderBy('h.created_at', 'DESC')
            ->get()
            ->getResultArray();
        $ticket['assignments'] = $this->db->table('miso_ticket_assignments a')
            ->select('a.*, u.fullname AS technician_name, ab.fullname AS assigned_by_name')
            ->join('users u', 'u.id = a.technician_id', 'left')
            ->join('users ab', 'ab.id = a.assigned_by', 'left')
            ->where('a.ticket_id', $ticketId)
            ->orderBy('a.assigned_at', 'DESC')
            ->get()
            ->getResultArray();
        $ticket['attachments'] = $this->db->table('miso_ticket_attachments')->where('ticket_id', $ticketId)->orderBy('created_at', 'DESC')->get()->getResultArray();
        $ticket['diagnostics'] = $this->db->table('miso_ticket_diagnostics d')
            ->select('d.*, u.fullname AS technician_name')
            ->join('users u', 'u.id = d.technician_id', 'left')
            ->where('d.ticket_id', $ticketId)
            ->orderBy('d.cycle_number', 'DESC')
            ->get()
            ->getResultArray();
        $ticket['resolutions'] = $this->db->table('miso_ticket_resolutions r')
            ->select('r.*, u.fullname AS technician_name')
            ->join('users u', 'u.id = r.technician_id', 'left')
            ->where('r.ticket_id', $ticketId)
            ->orderBy('r.cycle_number', 'DESC')
            ->get()
            ->getResultArray();
        $ticket['acknowledgments'] = $this->db->table('miso_ticket_acknowledgments')->where('ticket_id', $ticketId)->orderBy('acknowledged_at', 'DESC')->get()->getResultArray();
        $ticket['feedback'] = $this->db->table('miso_ticket_feedback')->where('ticket_id', $ticketId)->get()->getRowArray() ?: null;
        $ticket['approvals'] = $this->db->table('miso_approval_requests ar')
            ->select('ar.*, ru.fullname AS requester_name, du.fullname AS decider_name')
            ->join('users ru', 'ru.id = ar.requested_by', 'left')
            ->join('users du', 'du.id = ar.decided_by', 'left')
            ->where('ar.ticket_id', $ticketId)
            ->orderBy('ar.created_at', 'DESC')
            ->get()
            ->getResultArray();
        $ticket['parts'] = $this->db->table('miso_parts_reservations pr')
            ->select('pr.*, s.item_code, s.item_name, s.unit')
            ->join('ims_supplies s', 's.id = pr.supply_id', 'left')
            ->where('pr.ticket_id', $ticketId)
            ->orderBy('pr.created_at', 'DESC')
            ->get()
            ->getResultArray();
        $ticket['costs'] = $this->db->table('miso_ticket_costs')->where('ticket_id', $ticketId)->orderBy('created_at', 'DESC')->get()->getResultArray();
        $ticket['sla_events'] = $this->db->table('miso_sla_events')->where('ticket_id', $ticketId)->orderBy('created_at', 'DESC')->get()->getResultArray();
        $ticket['escalations'] = $this->db->table('miso_escalation_events')->where('ticket_id', $ticketId)->orderBy('created_at', 'DESC')->get()->getResultArray();

        return $ticket;
    }

    public function updateTicket(int $ticketId, array $input, int $actorId, ?string $ip = null): array
    {
        $ticket = $this->findTicketRow($ticketId);
        if ($ticket === null) {
            throw new InvalidArgumentException('Ticket not found.');
        }

        $update = ['updated_by' => $actorId > 0 ? $actorId : null, 'updated_at' => gmdate('Y-m-d H:i:s')];
        if (isset($input['subject']) && trim((string) $input['subject']) !== '') {
            $update['subject'] = mb_substr(trim((string) $input['subject']), 0, 255);
        }
        if (isset($input['description']) && trim((string) $input['description']) !== '') {
            $update['description'] = trim((string) $input['description']);
        }
        if (isset($input['service_type']) && in_array($input['service_type'], ['Maintenance', 'Repair', 'Technical Support', 'Inspection'], true)) {
            $update['service_type'] = $input['service_type'];
        }
        if (array_key_exists('category_id', $input)) {
            $update['category_id'] = ! empty($input['category_id']) ? (int) $input['category_id'] : null;
        }
        if (array_key_exists('equipment_id', $input)) {
            $update['equipment_id'] = ! empty($input['equipment_id']) ? (int) $input['equipment_id'] : null;
        }
        if (array_key_exists('location', $input)) {
            $update['location'] = $this->nullStr($input['location'], 255);
        }

        $this->db->table('miso_tickets')->where('id', $ticketId)->update($update);
        $this->audit->log($actorId, 'ticket.updated', 'miso_ticket', $ticketId, ['subject' => $ticket['subject'], 'category_id' => $ticket['category_id']], $update, $ip);

        return $this->findTicketRow($ticketId);
    }

    public function changePriority(int $ticketId, int $priorityId, string $reason, int $actorId, ?string $ip = null): array
    {
        $ticket = $this->findTicketRow($ticketId);
        if ($ticket === null) {
            throw new InvalidArgumentException('Ticket not found.');
        }
        $prio = $this->db->table('miso_priorities')->where('id', $priorityId)->get()->getRowArray();
        if ($prio === null) {
            throw new InvalidArgumentException('Invalid priority selected.');
        }

        $this->db->transException(true)->transStart();
        $this->db->table('miso_tickets')->where('id', $ticketId)->update([
            'priority_id' => $priorityId,
            'updated_by' => $actorId > 0 ? $actorId : null,
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ]);
        $this->sla->recalculateForPriorityChange($ticketId, $priorityId, $ticket['category_id'] ? (int) $ticket['category_id'] : null, $actorId);
        $this->audit->log($actorId, 'ticket.priority_changed', 'miso_ticket', $ticketId, ['priority_id' => $ticket['priority_id']], ['priority_id' => $priorityId, 'reason' => $reason], $ip);
        $this->db->transComplete();

        return $this->findTicketRow($ticketId);
    }

    public function escalateTicket(int $ticketId, string $reason, int $actorId, ?string $ip = null): array
    {
        $ticket = $this->findTicketRow($ticketId);
        if ($ticket === null) {
            throw new InvalidArgumentException('Ticket not found.');
        }
        $now = gmdate('Y-m-d H:i:s');
        $this->db->table('miso_tickets')->where('id', $ticketId)->update([
            'escalation_status' => 'escalated',
            'updated_by' => $actorId > 0 ? $actorId : null,
            'updated_at' => $now,
        ]);
        $this->db->table('miso_escalation_events')->insert([
            'ticket_id' => $ticketId,
            'rule_id' => null,
            'escalation_level' => 1,
            'notified_user_id' => null,
            'notes' => trim($reason) !== '' ? $reason : 'Manual escalation',
            'created_at' => $now,
        ]);
        $this->audit->log($actorId, 'ticket.escalated', 'miso_ticket', $ticketId, ['escalation_status' => $ticket['escalation_status']], ['escalation_status' => 'escalated', 'reason' => $reason], $ip);

        return $this->findTicketRow($ticketId);
    }

    public function assignTechnician(int $ticketId, int $technicianId, int $actorId, string $notes = '', ?string $ip = null): array
    {
        $ticket = $this->findTicketRow($ticketId);
        if ($ticket === null) {
            throw new InvalidArgumentException('Ticket not found.');
        }
        $tech = $this->db->table('users')->where('id', $technicianId)->get()->getRowArray();
        if ($tech === null) {
            throw new InvalidArgumentException('Selected technician does not exist.');
        }

        $now = gmdate('Y-m-d H:i:s');
        $this->db->transException(true)->transStart();

        $this->db->table('miso_ticket_assignments')
            ->where(['ticket_id' => $ticketId, 'is_active' => 1])
            ->update(['is_active' => 0, 'unassigned_at' => $now]);

        $this->db->table('miso_ticket_assignments')->insert([
            'ticket_id' => $ticketId,
            'technician_id' => $technicianId,
            'assigned_by' => $actorId > 0 ? $actorId : null,
            'is_active' => 1,
            'notes' => $this->nullStr($notes, 255),
            'assigned_at' => $now,
        ]);

        $fromStatus = (string) $ticket['status'];
        $toStatus = in_array($fromStatus, ['submitted', 'under_review', 'reopened'], true) ? 'assigned' : $fromStatus;

        $update = [
            'assigned_technician_id' => $technicianId,
            'assigned_at' => $ticket['assigned_at'] ?: $now,
            'first_responded_at' => $ticket['first_responded_at'] ?: $now,
            'status' => $toStatus,
            'updated_by' => $actorId > 0 ? $actorId : null,
            'updated_at' => $now,
        ];
        $this->db->table('miso_tickets')->where('id', $ticketId)->update($update);

        if ($fromStatus !== $toStatus) {
            $this->db->table('miso_ticket_status_history')->insert([
                'ticket_id' => $ticketId,
                'from_status' => $fromStatus,
                'to_status' => $toStatus,
                'reason' => 'Assigned to ' . $tech['fullname'],
                'changed_by' => $actorId > 0 ? $actorId : null,
                'created_at' => $now,
            ]);
        }

        $this->audit->log($actorId, 'ticket.assigned', 'miso_ticket', $ticketId, ['assigned_technician_id' => $ticket['assigned_technician_id']], ['assigned_technician_id' => $technicianId], $ip);
        $this->syncToTdmsAndIms($ticket, $toStatus, 'MISO assigned to ' . $tech['fullname'], $actorId);
        $this->db->transComplete();

        $this->notifyTicketEvent($ticketId, 'ticket_assigned', "Assigned: {$ticket['ticket_number']}", "You have been assigned to ticket {$ticket['ticket_number']} ({$ticket['subject']}).", [$technicianId]);

        return $this->findTicketRow($ticketId);
    }

    public function transitionStatus(int $ticketId, string $toStatus, int $actorId, string $reason = '', ?string $ip = null): array
    {
        $toStatus = strtolower(trim($toStatus));
        if (! in_array($toStatus, self::STATUSES, true)) {
            throw new InvalidArgumentException('Invalid ticket status.');
        }

        $ticket = $this->findTicketRow($ticketId);
        if ($ticket === null) {
            throw new InvalidArgumentException('Ticket not found.');
        }

        $fromStatus = (string) $ticket['status'];
        if ($fromStatus === $toStatus) {
            return $ticket;
        }

        $allowed = self::ALLOWED_TRANSITIONS[$fromStatus] ?? [];
        if (! in_array($toStatus, $allowed, true)) {
            throw new DomainException("Transition from '{$fromStatus}' to '{$toStatus}' is not allowed.");
        }

        if ($toStatus === 'resolved') {
            $hasRes = $this->db->table('miso_ticket_resolutions')->where('ticket_id', $ticketId)->countAllResults() > 0;
            if (! $hasRes) {
                throw new DomainException('Technical findings and work performed must be recorded before resolving a ticket.');
            }
        }

        if ($toStatus === 'cancelled' && trim($reason) === '') {
            throw new InvalidArgumentException('Cancellation reason is required.');
        }

        $now = gmdate('Y-m-d H:i:s');
        $this->db->transException(true)->transStart();

        $update = [
            'status' => $toStatus,
            'updated_by' => $actorId > 0 ? $actorId : null,
            'updated_at' => $now,
        ];
        if ($toStatus === 'in_progress' && empty($ticket['started_at'])) {
            $update['started_at'] = $now;
            $update['first_responded_at'] = $ticket['first_responded_at'] ?: $now;
        }
        if ($toStatus === 'resolved') {
            $update['resolved_at'] = $now;
        }
        if ($toStatus === 'closed') {
            $update['closed_at'] = $now;
        }
        if ($toStatus === 'reopened') {
            $update['reopen_count'] = ((int) $ticket['reopen_count']) + 1;
            $update['resolved_at'] = null;
            $update['closed_at'] = null;
        }

        $this->db->table('miso_tickets')->where('id', $ticketId)->update($update);
        $this->db->table('miso_ticket_status_history')->insert([
            'ticket_id' => $ticketId,
            'from_status' => $fromStatus,
            'to_status' => $toStatus,
            'reason' => $this->nullStr($reason),
            'changed_by' => $actorId > 0 ? $actorId : null,
            'created_at' => $now,
        ]);

        $this->sla->handleStatusChange($ticketId, $fromStatus, $toStatus, $actorId);
        $this->audit->log($actorId, 'ticket.status_changed', 'miso_ticket', $ticketId, ['status' => $fromStatus], ['status' => $toStatus, 'reason' => $reason], $ip);
        $this->syncToTdmsAndIms($ticket, $toStatus, $reason !== '' ? $reason : 'MISO status updated to ' . $toStatus, $actorId);

        $this->db->transComplete();

        return $this->findTicketRow($ticketId);
    }

    public function recordDiagnosis(int $ticketId, array $input, int $actorId, ?string $ip = null): array
    {
        $ticket = $this->findTicketRow($ticketId);
        if ($ticket === null) {
            throw new InvalidArgumentException('Ticket not found.');
        }

        $findings = trim((string) ($input['findings'] ?? ''));
        if ($findings === '') {
            throw new InvalidArgumentException('Diagnostic findings are required.');
        }

        $now = gmdate('Y-m-d H:i:s');
        $cycle = ((int) $ticket['reopen_count']) + 1;

        $this->db->table('miso_ticket_diagnostics')->insert([
            'ticket_id' => $ticketId,
            'technician_id' => $actorId > 0 ? $actorId : null,
            'cycle_number' => $cycle,
            'findings' => $findings,
            'root_cause' => $this->nullStr($input['root_cause'] ?? null),
            'recommendation' => $this->nullStr($input['recommendation'] ?? null),
            'estimated_cost' => (float) ($input['estimated_cost'] ?? 0),
            'diagnosed_at' => $now,
            'created_at' => $now,
        ]);

        $this->audit->log($actorId, 'ticket.diagnosis_recorded', 'miso_ticket', $ticketId, [], ['cycle' => $cycle], $ip);
        return $this->findTicketRow($ticketId);
    }

    public function resolveTicket(int $ticketId, array $input, int $actorId, ?string $ip = null): array
    {
        $ticket = $this->findTicketRow($ticketId);
        if ($ticket === null) {
            throw new InvalidArgumentException('Ticket not found.');
        }

        $workPerformed = trim((string) ($input['work_performed'] ?? ''));
        if ($workPerformed === '') {
            throw new InvalidArgumentException('Work performed is required to resolve a ticket.');
        }

        $now = gmdate('Y-m-d H:i:s');
        $cycle = ((int) $ticket['reopen_count']) + 1;

        $this->db->transException(true)->transStart();

        $this->db->table('miso_ticket_resolutions')->insert([
            'ticket_id' => $ticketId,
            'technician_id' => $actorId > 0 ? $actorId : null,
            'cycle_number' => $cycle,
            'work_performed' => $workPerformed,
            'root_cause' => $this->nullStr($input['root_cause'] ?? null),
            'resolution_classification' => mb_substr((string) ($input['resolution_classification'] ?? 'Repaired'), 0, 80),
            'recommendation' => $this->nullStr($input['recommendation'] ?? null),
            'actual_cost' => (float) ($input['actual_cost'] ?? 0),
            'labor_hours' => (float) ($input['labor_hours'] ?? 0),
            'work_started_at' => $ticket['started_at'] ?: $now,
            'work_completed_at' => $now,
            'created_at' => $now,
        ]);

        if (! empty($ticket['equipment_id'])) {
            $this->db->table('miso_asset_service_history')->insert([
                'equipment_id' => (int) $ticket['equipment_id'],
                'ticket_id' => $ticketId,
                'service_date' => $now,
                'service_type' => (string) $ticket['service_type'],
                'summary' => mb_substr($workPerformed, 0, 500),
                'cost' => (float) ($input['actual_cost'] ?? 0),
                'performed_by' => $actorId > 0 ? $actorId : null,
            ]);
        }

        $this->transitionStatus($ticketId, 'resolved', $actorId, 'Technical resolution recorded', $ip);
        $this->db->transComplete();

        $this->notifyTicketEvent($ticketId, 'ticket_resolved', "Resolved: {$ticket['ticket_number']}", "Ticket {$ticket['ticket_number']} has been resolved. Please acknowledge completion.");

        return $this->findTicketRow($ticketId);
    }

    public function acknowledgeTicket(int $ticketId, array $input, int $actorId, ?string $ip = null): array
    {
        $ticket = $this->findTicketRow($ticketId);
        if ($ticket === null) {
            throw new InvalidArgumentException('Ticket not found.');
        }

        $decision = in_array($input['decision'] ?? 'accepted', ['accepted', 'disputed', 'admin_closed'], true) ? $input['decision'] : 'accepted';
        $now = gmdate('Y-m-d H:i:s');
        $u = $actorId > 0 ? $this->db->table('users')->where('id', $actorId)->get()->getRowArray() : null;

        $this->db->transException(true)->transStart();

        $sigPath = null;
        if (! empty($input['requestor_signature_data']) && str_starts_with((string) $input['requestor_signature_data'], 'data:image/png;base64,')) {
            $raw = base64_decode(substr((string) $input['requestor_signature_data'], 22), true);
            if ($raw !== false && strlen($raw) > 100 && strlen($raw) < 512000) {
                $sigDir = rtrim(WRITEPATH, DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'miso-signatures';
                if (! is_dir($sigDir)) {
                    @mkdir($sigDir, 0750, true);
                }
                $sigFile = 'ack_' . $ticketId . '_' . bin2hex(random_bytes(6)) . '.png';
                if (file_put_contents($sigDir . DIRECTORY_SEPARATOR . $sigFile, $raw) !== false) {
                    $sigPath = 'miso-signatures/' . $sigFile;
                }
            }
        }

        $this->db->table('miso_ticket_acknowledgments')->insert([
            'ticket_id' => $ticketId,
            'acknowledged_by' => $actorId > 0 ? $actorId : null,
            'acknowledger_name' => (string) ($u['fullname'] ?? $ticket['requester_name']),
            'decision' => $decision,
            'remarks' => $this->nullStr($input['remarks'] ?? null),
            'requestor_signature_path' => $sigPath,
            'acknowledged_at' => $now,
        ]);

        if ($decision === 'disputed') {
            $this->transitionStatus($ticketId, 'reopened', $actorId, (string) ($input['remarks'] ?? 'Disputed by requester'), $ip);
        } else {
            $this->db->table('miso_tickets')->where('id', $ticketId)->update(['acknowledged_at' => $now]);
            $this->transitionStatus($ticketId, 'closed', $actorId, $decision === 'admin_closed' ? 'Administrative closure' : 'Acknowledged by requester', $ip);
        }

        if (! empty($input['overall_rating'])) {
            $this->submitFeedback($ticketId, $input, $actorId);
        }

        $this->db->transComplete();

        return $this->findTicketRow($ticketId);
    }

    public function submitFeedback(int $ticketId, array $input, int $actorId): void
    {
        $clamp = static fn ($v): int => max(1, min(5, (int) ($v ?: 5)));
        $exists = $this->db->table('miso_ticket_feedback')->where('ticket_id', $ticketId)->countAllResults() > 0;
        if ($exists) {
            return;
        }
        $this->db->table('miso_ticket_feedback')->insert([
            'ticket_id' => $ticketId,
            'submitted_by' => $actorId > 0 ? $actorId : null,
            'responsiveness_rating' => $clamp($input['responsiveness_rating'] ?? $input['overall_rating'] ?? 5),
            'resolution_rating' => $clamp($input['resolution_rating'] ?? $input['overall_rating'] ?? 5),
            'professionalism_rating' => $clamp($input['professionalism_rating'] ?? $input['overall_rating'] ?? 5),
            'overall_rating' => $clamp($input['overall_rating'] ?? 5),
            'comments' => $this->nullStr($input['feedback_comments'] ?? $input['comments'] ?? null),
            'created_at' => gmdate('Y-m-d H:i:s'),
        ]);
    }

    public function addComment(int $ticketId, string $body, int $actorId, bool $isInternal = false): array
    {
        $body = trim($body);
        if ($body === '') {
            throw new InvalidArgumentException('Comment cannot be empty.');
        }
        $u = $actorId > 0 ? $this->db->table('users')->where('id', $actorId)->get()->getRowArray() : null;
        $record = [
            'ticket_id' => $ticketId,
            'author_id' => $actorId > 0 ? $actorId : null,
            'author_name' => (string) ($u['fullname'] ?? 'User'),
            'is_internal' => $isInternal ? 1 : 0,
            'body' => $body,
            'created_at' => gmdate('Y-m-d H:i:s'),
        ];
        $this->db->table('miso_ticket_comments')->insert($record);
        $record['id'] = (int) $this->db->insertID();
        return $record;
    }

    public function adminDashboard(): array
    {
        $openStatuses = ['submitted', 'under_review', 'assigned', 'in_progress', 'on_hold', 'awaiting_parts', 'pending_approval', 'reopened'];
        $total = $this->db->table('miso_tickets')->where('deleted_at', null)->countAllResults();
        $open = $this->db->table('miso_tickets')->where('deleted_at', null)->whereIn('status', $openStatuses)->countAllResults();
        $overdue = $this->db->table('miso_tickets')->where('deleted_at', null)->whereIn('status', $openStatuses)->where('sla_status', 'breached')->countAllResults();
        $pendingApprovals = $this->db->table('miso_approval_requests')->where('status', 'pending')->countAllResults();
        $resolvedTotal = $this->db->table('miso_tickets')->where('deleted_at', null)->whereIn('status', ['resolved', 'acknowledged', 'closed'])->countAllResults();
        $slaMet = $this->db->table('miso_tickets')->where('deleted_at', null)->whereIn('status', ['resolved', 'acknowledged', 'closed'])->where('sla_status', 'met')->countAllResults();
        $slaCompliance = $resolvedTotal > 0 ? round(($slaMet / $resolvedTotal) * 100, 1) : 100.0;

        $workload = $this->db->table('miso_tickets t')
            ->select("COALESCE(u.fullname, 'Unassigned') AS technician_name, SUM(CASE WHEN t.status IN ('submitted','under_review','assigned','in_progress','on_hold','awaiting_parts','pending_approval','reopened') THEN 1 ELSE 0 END) AS open_count, SUM(CASE WHEN t.status IN ('resolved','acknowledged','closed') THEN 1 ELSE 0 END) AS resolved_count", false)
            ->join('users u', 'u.id = t.assigned_technician_id', 'left')
            ->where('t.deleted_at', null)
            ->groupBy('t.assigned_technician_id, u.fullname')
            ->orderBy('open_count', 'DESC')
            ->get()
            ->getResultArray();

        $recent = $this->db->table('miso_tickets t')
            ->select('t.id, t.ticket_number, t.subject, t.status, t.sla_status, t.submitted_at, p.name AS priority_name, p.color_class AS priority_color, o.office_name')
            ->join('miso_priorities p', 'p.id = t.priority_id', 'left')
            ->join('offices o', 'o.id = t.department_id', 'left')
            ->where('t.deleted_at', null)
            ->orderBy('t.submitted_at', 'DESC')
            ->limit(8)
            ->get()
            ->getResultArray();

        $totalEquipment = $this->db->tableExists('ims_equipment') ? $this->db->table('ims_equipment')->where('status !=', 'archived')->countAllResults() : 0;
        $operationalEquipment = $this->db->tableExists('ims_equipment') ? $this->db->table('ims_equipment')->where('status', 'operational')->countAllResults() : 0;
        $underRepairEquipment = $this->db->tableExists('ims_equipment') ? $this->db->table('ims_equipment')->where('status', 'under_repair')->countAllResults() : 0;
        $activeSupplies = $this->db->tableExists('ims_supplies') ? $this->db->table('ims_supplies')->where('status', 'active')->countAllResults() : 0;
        $lowStockSupplies = $this->db->tableExists('ims_supplies')
            ? $this->db->table('ims_supplies')->where('status', 'active')->where('current_stock <= reorder_level', null, false)->orderBy('current_stock', 'ASC')->get()->getResultArray()
            : [];
        $dueMaintenanceCount = $this->db->tableExists('miso_maintenance_work_orders')
            ? $this->db->table('miso_maintenance_work_orders')->whereIn('status', ['scheduled', 'overdue'])->where('due_date <=', gmdate('Y-m-d', strtotime('+7 days')))->countAllResults()
            : 0;

        return [
            'total_tickets' => $total,
            'open_tickets' => $open,
            'overdue_tickets' => $overdue,
            'pending_approvals' => $pendingApprovals,
            'sla_compliance' => $slaCompliance,
            'total_equipment' => $totalEquipment,
            'operational_equipment' => $operationalEquipment,
            'under_repair_equipment' => $underRepairEquipment,
            'active_supplies' => $activeSupplies,
            'low_stock_count' => count($lowStockSupplies),
            'low_stock_supplies' => $lowStockSupplies,
            'due_maintenance_count' => $dueMaintenanceCount,
            'workload' => $workload,
            'recent_tickets' => $recent,
        ];
    }

    public function employeeDashboard(int $userId, ?int $officeId, array $perms): array
    {
        $openStatuses = ['submitted', 'under_review', 'assigned', 'in_progress', 'on_hold', 'awaiting_parts', 'pending_approval', 'reopened'];
        $base = $this->db->table('miso_tickets t')->where('t.deleted_at', null);
        $this->applyReadScope($base, $userId, $officeId, $perms);

        $total = (clone $base)->countAllResults(false);
        $open = (clone $base)->whereIn('t.status', $openStatuses)->countAllResults(false);
        $awaitingAck = (clone $base)->where('t.status', 'resolved')->countAllResults(false);

        $catalog = $this->db->table('miso_service_catalog')->where(['active' => 1, 'is_public' => 1])->orderBy('sort_order', 'ASC')->get()->getResultArray();

        return [
            'total_tickets' => $total,
            'open_tickets' => $open,
            'awaiting_acknowledgment' => $awaitingAck,
            'catalog' => $catalog,
        ];
    }

    public function lookups(): array
    {
        return [
            'categories' => $this->db->table('miso_categories')->where('active', 1)->orderBy('sort_order', 'ASC')->get()->getResultArray(),
            'priorities' => $this->db->table('miso_priorities')->where('active', 1)->orderBy('level_order', 'ASC')->get()->getResultArray(),
            'offices' => $this->db->table('offices')->where('status', 'active')->orderBy('office_name', 'ASC')->get()->getResultArray(),
            'equipment' => $this->db->tableExists('ims_equipment') ? $this->db->table('ims_equipment')->where('status !=', 'archived')->orderBy('equipment_name', 'ASC')->get()->getResultArray() : [],
            'technicians' => $this->db->table('users')->select('id, fullname, username, office_id')->orderBy('fullname', 'ASC')->get()->getResultArray(),
            'supplies' => $this->db->tableExists('ims_supplies') ? $this->db->table('ims_supplies')->where('status', 'active')->orderBy('item_name', 'ASC')->get()->getResultArray() : [],
        ];
    }

    public function findTicketRow(int $ticketId): ?array
    {
        return $this->db->table('miso_tickets')->where('id', $ticketId)->where('deleted_at', null)->get()->getRowArray() ?: null;
    }

    private function applyReadScope($builder, int $actorId, ?int $actorOfficeId, array $perms): void
    {
        if (in_array('miso.ticket.view_all', $perms, true)) {
            return;
        }
        $builder->groupStart();
        $hasCondition = false;
        if (in_array('miso.ticket.view_office', $perms, true) && $actorOfficeId) {
            $builder->where('t.department_id', $actorOfficeId);
            $hasCondition = true;
        }
        if (in_array('miso.ticket.resolve', $perms, true)) {
            $hasCondition ? $builder->orWhere('t.assigned_technician_id', $actorId) : $builder->where('t.assigned_technician_id', $actorId);
            $hasCondition = true;
        }
        if (in_array('miso.ticket.view_own', $perms, true) || ! $hasCondition) {
            $hasCondition ? $builder->orWhere('t.requester_user_id', $actorId) : $builder->where('t.requester_user_id', $actorId);
        }
        $builder->groupEnd();
    }

    private function defaultPriorityId(): ?int
    {
        $row = $this->db->table('miso_priorities')->where('code', 'normal')->get()->getRowArray();
        return $row ? (int) $row['id'] : null;
    }

    private function getSetting(string $key, string $default = ''): string
    {
        $row = $this->db->table('miso_settings')->where('setting_key', $key)->get()->getRowArray();
        return $row && (string) $row['setting_value'] !== '' ? (string) $row['setting_value'] : $default;
    }

    private function nullStr($value, ?int $maxLen = null): ?string
    {
        $v = trim((string) ($value ?? ''));
        if ($v === '') {
            return null;
        }
        return $maxLen !== null ? mb_substr($v, 0, $maxLen) : $v;
    }

    private function notifyTicketEvent(int $ticketId, string $eventKey, string $title, string $message, array $explicitUserIds = []): void
    {
        $ticket = $this->findTicketRow($ticketId);
        if ($ticket === null) {
            return;
        }
        $recipients = $explicitUserIds;
        if ($recipients === [] && ! empty($ticket['requester_user_id'])) {
            $recipients[] = (int) $ticket['requester_user_id'];
        }
        $recipients = array_values(array_unique(array_filter($recipients)));
        if ($recipients === [] || ! class_exists(NotificationService::class)) {
            return;
        }
        try {
            (new NotificationService($this->db))->dispatch('miso_' . $eventKey, $recipients, [], [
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

    private function syncToTdmsAndIms(array $ticket, string $misoStatus, string $remarks, int $actorId): void
    {
        $now = gmdate('Y-m-d H:i:s');
        if (! empty($ticket['ims_request_id']) && $this->db->tableExists('ims_service_requests')) {
            $imsStatus = match ($misoStatus) {
                'submitted', 'under_review' => 'pending',
                'assigned' => 'assigned',
                'in_progress', 'on_hold', 'pending_approval', 'reopened' => 'in_progress',
                'awaiting_parts' => 'waiting_parts',
                'resolved' => 'resolved',
                'acknowledged', 'closed' => 'closed',
                'cancelled' => 'cancelled',
                default => 'in_progress',
            };
            $this->db->table('ims_service_requests')->where('id', (int) $ticket['ims_request_id'])->update([
                'status' => $imsStatus,
                'updated_at' => $now,
            ]);
        }

        if (! empty($ticket['tdms_transaction_id']) && $this->db->tableExists('tdms_transactions')) {
            $tdmsStatus = match ($misoStatus) {
                'resolved', 'acknowledged', 'closed' => 'completed',
                'cancelled' => 'cancelled',
                default => 'in_progress',
            };
            $this->db->table('tdms_transactions')->where('id', (int) $ticket['tdms_transaction_id'])->update([
                'status' => $tdmsStatus,
                'updated_at' => $now,
            ]);
            if ($this->db->tableExists('tdms_transaction_history')) {
                $this->db->table('tdms_transaction_history')->insert([
                    'transaction_id' => (int) $ticket['tdms_transaction_id'],
                    'status' => $tdmsStatus,
                    'remarks' => mb_substr($remarks, 0, 240),
                    'actor_id' => $actorId > 0 ? $actorId : null,
                    'created_at' => $now,
                ]);
            }
        }
    }
}
