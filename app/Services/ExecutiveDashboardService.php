<?php

namespace App\Services;

use CodeIgniter\Database\BaseConnection;

class ExecutiveDashboardService
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    public function resolveAccessMode(array $roleIds, ?string $requestedMode = null): string
    {
        $valid = ['system', 'executive', 'department', 'personal', 'records', 'monitoring'];
        if ($requestedMode !== null && in_array($requestedMode, $valid, true)) {
            return $requestedMode;
        }
        if (in_array(1, $roleIds, true)) {
            return 'system';
        }
        $roles = $this->db->table('user_role')->whereIn('id', $roleIds ?: [0])->get()->getResultArray();
        $names = array_map(static fn ($r) => strtolower((string) $r['role_name']), $roles);
        foreach ($names as $n) {
            if (str_contains($n, 'mayor') || str_contains($n, 'executive')) {
                return 'executive';
            }
            if (str_contains($n, 'department head')) {
                return 'department';
            }
            if (str_contains($n, 'records') || str_contains($n, 'document')) {
                return 'records';
            }
            if (str_contains($n, 'transaction') || str_contains($n, 'auditor')) {
                return 'monitoring';
            }
        }
        return 'personal';
    }

    public function getMetrics(array $filters, int $userId, int $userOfficeId, string $mode): array
    {
        $applyTxnFilters = function ($b) use ($filters, $userId, $userOfficeId, $mode): void {
            $b->where('deleted_at', null);
            if ($mode === 'personal') {
                $b->groupStart()->where('assigned_user_id', $userId)->orWhere('created_by', $userId)->groupEnd();
            } elseif ($mode === 'department' && $userOfficeId > 0) {
                $b->where('office_id', $userOfficeId);
            }
            if (! empty($filters['office_id'])) {
                $b->where('office_id', (int) $filters['office_id']);
            }
            if (! empty($filters['request_type'])) {
                $b->where('request_type', $filters['request_type']);
            }
            if (! empty($filters['service_category'])) {
                $b->where('service_category', $filters['service_category']);
            }
            if (! empty($filters['status'])) {
                $b->where('status', $filters['status']);
            }
            if (! empty($filters['priority'])) {
                $b->where('priority', $filters['priority']);
            }
            if (! empty($filters['assigned_user_id'])) {
                $b->where('assigned_user_id', (int) $filters['assigned_user_id']);
            }
            if (! empty($filters['client_classification'])) {
                $b->where('client_classification', $filters['client_classification']);
            }
            if (! empty($filters['date_from'])) {
                $b->where('created_at >=', $filters['date_from'] . ' 00:00:00');
            }
            if (! empty($filters['date_to'])) {
                $b->where('created_at <=', $filters['date_to'] . ' 23:59:59');
            }
        };

        $closed = ['completed', 'released', 'approved', 'cancelled', 'archived', 'rejected'];
        $now = gmdate('Y-m-d H:i:s');

        $b1 = $this->db->table('tdms_transactions');
        $applyTxnFilters($b1);
        $totalActive = (int) $b1->whereNotIn('status', ['cancelled', 'archived'])->countAllResults();

        $b2 = $this->db->table('tdms_transactions');
        $applyTxnFilters($b2);
        $pending = (int) $b2->whereNotIn('status', $closed)->countAllResults();

        $b3 = $this->db->table('tdms_transactions');
        $applyTxnFilters($b3);
        $completed = (int) $b3->whereIn('status', ['completed', 'released', 'approved'])->countAllResults();

        $b4 = $this->db->table('tdms_transactions');
        $applyTxnFilters($b4);
        $overdue = (int) $b4->where('due_at <', $now)->whereNotIn('status', $closed)->countAllResults();

        // Avg processing hours & SLA compliance
        $completedRows = $this->db->table('tdms_transactions')
            ->select('created_at, completed_at, due_at')
            ->where('deleted_at', null)
            ->where('completed_at !=', null)
            ->limit(500)
            ->get()->getResultArray();
        $totalHours = 0.0;
        $slaMet = 0;
        foreach ($completedRows as $cr) {
            $totalHours += max(0, (strtotime((string) $cr['completed_at']) - strtotime((string) $cr['created_at'])) / 3600);
            if ($cr['due_at'] === null || strtotime((string) $cr['completed_at']) <= strtotime((string) $cr['due_at'])) {
                $slaMet++;
            }
        }
        $avgProcessingHours = count($completedRows) > 0 ? round($totalHours / count($completedRows), 1) : 0.0;
        $slaCompliance = count($completedRows) > 0 ? round(($slaMet / count($completedRows)) * 100, 1) : 100.0;

        // Document stats
        $incomingDocs = (int) $this->db->table('tdms_documents')->where(['direction' => 'incoming', 'deleted_at' => null])->countAllResults();
        $outgoingDocs = (int) $this->db->table('tdms_documents')->where(['direction' => 'outgoing', 'deleted_at' => null])->countAllResults();
        $awaitingDocs = (int) $this->db->table('tdms_documents')->where('deleted_at', null)->whereIn('document_status', ['registered', 'routed', 'for_review', 'for_approval'])->countAllResults();

        // Breakdowns
        $byStatus = $this->db->table('tdms_transactions')->select('status, COUNT(*) AS cnt')->where('deleted_at', null)->groupBy('status')->get()->getResultArray();
        $byDepartment = $this->db->table('tdms_transactions t')->select('COALESCE(o.office_name, "Unassigned") AS label, COUNT(*) AS cnt', false)->join('offices o', 'o.id = t.office_id', 'left')->where('t.deleted_at', null)->groupBy('t.office_id')->orderBy('cnt', 'DESC')->limit(10)->get()->getResultArray();
        $byService = $this->db->table('tdms_transactions')->select('request_type AS label, COUNT(*) AS cnt')->where('deleted_at', null)->groupBy('request_type')->orderBy('cnt', 'DESC')->limit(10)->get()->getResultArray();
        $monthlyVolume = $this->db->table('tdms_transactions')->select("DATE_FORMAT(created_at, '%Y-%m') AS ym, COUNT(*) AS cnt", false)->where('deleted_at', null)->groupBy('ym')->orderBy('ym', 'ASC')->limit(12)->get()->getResultArray();

        $deptWorkload = $this->db->table('tdms_transactions t')
            ->select('o.office_name, COUNT(*) AS total_cnt, SUM(CASE WHEN t.due_at < "' . $now . '" AND t.status NOT IN ("completed","released","approved","cancelled","archived","rejected") THEN 1 ELSE 0 END) AS overdue_cnt', false)
            ->join('offices o', 'o.id = t.office_id', 'left')
            ->where('t.deleted_at', null)
            ->groupBy('t.office_id')
            ->orderBy('total_cnt', 'DESC')
            ->limit(10)
            ->get()->getResultArray();

        $userActivity = $this->db->table('tdms_audit_logs a')
            ->select('COALESCE(u.fullname, "System") AS fullname, COUNT(*) AS action_cnt', false)
            ->join('users u', 'u.id = a.actor_id', 'left')
            ->groupBy('a.actor_id')
            ->orderBy('action_cnt', 'DESC')
            ->limit(8)
            ->get()->getResultArray();

        $recentDocs = $this->db->table('tdms_documents')->select('id, document_number, title, direction, document_status, created_at')->where('deleted_at', null)->orderBy('created_at', 'DESC')->limit(6)->get()->getResultArray();
        $upcomingDeadlines = $this->db->table('tdms_transactions')->select('id, transaction_number, subject, due_at, priority, status')->where('deleted_at', null)->whereNotIn('status', $closed)->where('due_at !=', null)->orderBy('due_at', 'ASC')->limit(6)->get()->getResultArray();
        $recentActivities = $this->db->table('tdms_audit_logs a')->select('a.*, u.fullname')->join('users u', 'u.id = a.actor_id', 'left')->orderBy('a.created_at', 'DESC')->limit(8)->get()->getResultArray();

        return [
            'mode'                  => $mode,
            'kpis'                  => [
                'total_active'         => $totalActive,
                'pending'              => $pending,
                'completed'            => $completed,
                'overdue'              => $overdue,
                'incoming_docs'        => $incomingDocs,
                'outgoing_docs'        => $outgoingDocs,
                'awaiting_docs'        => $awaitingDocs,
                'unread_notifications' => (new NotificationService($this->db))->getUnreadCount($userId),
                'unread_messages'      => (new MessageService($this->db))->getUnreadCount($userId),
                'avg_processing_hours' => $avgProcessingHours,
                'sla_compliance'       => $slaCompliance,
            ],
            'recent_announcements'  => (new AnnouncementService($this->db))->listRecentPublished(5),
            'by_status'             => $byStatus,
            'by_department'         => $byDepartment,
            'by_service'            => $byService,
            'monthly_volume'        => $monthlyVolume,
            'department_workload'   => $deptWorkload,
            'user_activity'         => $userActivity,
            'recent_documents'      => $recentDocs,
            'upcoming_deadlines'    => $upcomingDeadlines,
            'recent_activities'     => $recentActivities,
        ];
    }
}
