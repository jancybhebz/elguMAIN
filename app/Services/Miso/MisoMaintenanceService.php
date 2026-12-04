<?php

namespace App\Services\Miso;

use CodeIgniter\Database\BaseConnection;
use InvalidArgumentException;

class MisoMaintenanceService
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    public function createPlan(array $input, int $actorId): array
    {
        $title = trim((string) ($input['title'] ?? ''));
        if ($title === '') {
            throw new InvalidArgumentException('Maintenance plan title is required.');
        }
        $freq = in_array($input['frequency'] ?? 'quarterly', ['daily', 'weekly', 'monthly', 'quarterly', 'annual'], true)
            ? $input['frequency']
            : 'quarterly';

        $now = gmdate('Y-m-d H:i:s');
        $code = 'PM-' . gmdate('Ymd') . '-' . strtoupper(bin2hex(random_bytes(2)));

        $this->db->transException(true)->transStart();
        $plan = [
            'plan_code' => $code,
            'title' => mb_substr($title, 0, 180),
            'frequency' => $freq,
            'asset_category_id' => ! empty($input['asset_category_id']) ? (int) $input['asset_category_id'] : null,
            'equipment_id' => ! empty($input['equipment_id']) ? (int) $input['equipment_id'] : null,
            'assigned_technician_id' => ! empty($input['assigned_technician_id']) ? (int) $input['assigned_technician_id'] : null,
            'next_run_date' => ! empty($input['next_run_date']) ? $input['next_run_date'] : gmdate('Y-m-d'),
            'active' => 1,
            'created_by' => $actorId > 0 ? $actorId : null,
            'created_at' => $now,
        ];
        $this->db->table('miso_maintenance_plans')->insert($plan);
        $planId = (int) $this->db->insertID();
        $plan['id'] = $planId;

        $tasks = array_filter(array_map('trim', explode("\n", (string) ($input['checklist_tasks'] ?? ''))));
        $order = 1;
        foreach ($tasks as $task) {
            $this->db->table('miso_maintenance_checklists')->insert([
                'plan_id' => $planId,
                'item_order' => $order++,
                'task_title' => mb_substr($task, 0, 200),
                'is_required' => 1,
            ]);
        }

        $this->db->transComplete();
        return $plan;
    }

    public function generateDueWorkOrders(?string $asOfDate = null): int
    {
        $today = $asOfDate ?: gmdate('Y-m-d');
        $plans = $this->db->table('miso_maintenance_plans')
            ->where('active', 1)
            ->where('next_run_date <=', $today)
            ->get()
            ->getResultArray();

        $created = 0;
        $now = gmdate('Y-m-d H:i:s');

        foreach ($plans as $plan) {
            $woNo = 'WO-' . gmdate('Ymd') . '-' . str_pad((string) $plan['id'], 4, '0', STR_PAD_LEFT) . '-' . str_replace('-', '', (string) $plan['next_run_date']);
            if ($this->db->table('miso_maintenance_work_orders')->where('work_order_no', $woNo)->countAllResults() > 0) {
                continue;
            }

            $this->db->transException(true)->transStart();
            $this->db->table('miso_maintenance_work_orders')->insert([
                'work_order_no' => mb_substr($woNo, 0, 40),
                'plan_id' => (int) $plan['id'],
                'equipment_id' => $plan['equipment_id'] ? (int) $plan['equipment_id'] : null,
                'technician_id' => $plan['assigned_technician_id'] ? (int) $plan['assigned_technician_id'] : null,
                'due_date' => $plan['next_run_date'],
                'status' => 'scheduled',
                'created_at' => $now,
            ]);

            $nextDate = match ($plan['frequency']) {
                'daily' => gmdate('Y-m-d', strtotime($plan['next_run_date'] . ' +1 day')),
                'weekly' => gmdate('Y-m-d', strtotime($plan['next_run_date'] . ' +7 days')),
                'monthly' => gmdate('Y-m-d', strtotime($plan['next_run_date'] . ' +1 month')),
                'annual' => gmdate('Y-m-d', strtotime($plan['next_run_date'] . ' +1 year')),
                default => gmdate('Y-m-d', strtotime($plan['next_run_date'] . ' +3 months')),
            };

            $this->db->table('miso_maintenance_plans')->where('id', (int) $plan['id'])->update([
                'last_run_date' => $plan['next_run_date'],
                'next_run_date' => $nextDate,
                'updated_at' => $now,
            ]);
            $this->db->transComplete();
            $created++;
        }

        return $created;
    }

    public function completeWorkOrder(int $workOrderId, string $summary, int $actorId): void
    {
        $wo = $this->db->table('miso_maintenance_work_orders')->where('id', $workOrderId)->get()->getRowArray();
        if ($wo === null) {
            throw new InvalidArgumentException('Work order not found.');
        }

        $now = gmdate('Y-m-d H:i:s');
        $this->db->transException(true)->transStart();

        $this->db->table('miso_maintenance_work_orders')->where('id', $workOrderId)->update([
            'status' => 'completed',
            'completed_at' => $now,
            'summary' => $summary,
        ]);

        if (! empty($wo['equipment_id'])) {
            $this->db->table('ims_equipment')->where('id', (int) $wo['equipment_id'])->update([
                'last_maintenance_at' => $now,
                'updated_at' => $now,
            ]);
            $this->db->table('miso_asset_service_history')->insert([
                'equipment_id' => (int) $wo['equipment_id'],
                'work_order_id' => $workOrderId,
                'service_date' => $now,
                'service_type' => 'Preventive Maintenance',
                'summary' => $summary ?: 'Scheduled preventive maintenance completed.',
                'cost' => 0.00,
                'performed_by' => $actorId > 0 ? $actorId : null,
            ]);
        }

        $this->db->transComplete();
    }

    public function listPlans(): array
    {
        return $this->db->table('miso_maintenance_plans mp')
            ->select('mp.*, e.asset_code, e.equipment_name, u.fullname AS technician_name')
            ->join('ims_equipment e', 'e.id = mp.equipment_id', 'left')
            ->join('users u', 'u.id = mp.assigned_technician_id', 'left')
            ->orderBy('mp.next_run_date', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function listWorkOrders(): array
    {
        return $this->db->table('miso_maintenance_work_orders wo')
            ->select('wo.*, mp.title AS plan_title, e.asset_code, e.equipment_name, u.fullname AS technician_name')
            ->join('miso_maintenance_plans mp', 'mp.id = wo.plan_id', 'left')
            ->join('ims_equipment e', 'e.id = wo.equipment_id', 'left')
            ->join('users u', 'u.id = wo.technician_id', 'left')
            ->orderBy('wo.due_date', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function recordNetworkIncident(array $input, int $actorId): array
    {
        $title = trim((string) ($input['title'] ?? ''));
        if ($title === '') {
            throw new InvalidArgumentException('Incident title is required.');
        }
        $now = gmdate('Y-m-d H:i:s');
        $record = [
            'incident_code' => 'NET-' . gmdate('Ymd') . '-' . strtoupper(bin2hex(random_bytes(2))),
            'ticket_id' => ! empty($input['ticket_id']) ? (int) $input['ticket_id'] : null,
            'infra_type' => mb_substr((string) ($input['infra_type'] ?? 'LAN'), 0, 40),
            'title' => mb_substr($title, 0, 200),
            'affected_location' => trim((string) ($input['affected_location'] ?? '')) ?: null,
            'severity' => in_array($input['severity'] ?? 'high', ['low', 'normal', 'high', 'critical'], true) ? $input['severity'] : 'high',
            'status' => 'investigating',
            'started_at' => $now,
            'root_cause' => trim((string) ($input['root_cause'] ?? '')) ?: null,
            'reported_by' => $actorId > 0 ? $actorId : null,
            'created_at' => $now,
        ];
        $this->db->table('miso_network_incidents')->insert($record);
        $record['id'] = (int) $this->db->insertID();
        return $record;
    }

    public function recordRemoteSession(array $input, int $actorId): array
    {
        $target = trim((string) ($input['target_user_name'] ?? ''));
        $tool = trim((string) ($input['tool_used'] ?? ''));
        $authBy = trim((string) ($input['authorized_by'] ?? ''));
        if ($target === '' || $tool === '' || $authBy === '') {
            throw new InvalidArgumentException('Target user, remote tool, and authorizing person are required.');
        }
        $now = gmdate('Y-m-d H:i:s');
        $record = [
            'ticket_id' => ! empty($input['ticket_id']) ? (int) $input['ticket_id'] : null,
            'technician_id' => $actorId > 0 ? $actorId : null,
            'target_user_name' => mb_substr($target, 0, 180),
            'tool_used' => mb_substr($tool, 0, 80),
            'authorized_by' => mb_substr($authBy, 0, 180),
            'session_started_at' => $now,
            'session_ended_at' => ! empty($input['session_ended_at']) ? $input['session_ended_at'] : $now,
            'diagnostic_findings' => trim((string) ($input['diagnostic_findings'] ?? '')) ?: null,
            'outcome' => trim((string) ($input['outcome'] ?? '')) ?: null,
            'created_at' => $now,
        ];
        $this->db->table('miso_remote_sessions')->insert($record);
        $record['id'] = (int) $this->db->insertID();
        return $record;
    }
}
