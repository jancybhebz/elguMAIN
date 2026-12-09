<?php

namespace App\Services\Miso;

use CodeIgniter\Database\BaseConnection;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class MisoReportService
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    public function performanceSummary(): array
    {
        $byOffice = $this->db->table('miso_tickets t')
            ->select('COALESCE(o.office_name, "Unassigned Office") AS office_name, COUNT(t.id) AS total_count, SUM(CASE WHEN t.sla_status = "breached" THEN 1 ELSE 0 END) AS breached_count', false)
            ->join('offices o', 'o.id = t.department_id', 'left')
            ->where('t.deleted_at', null)
            ->groupBy('t.department_id, o.office_name')
            ->orderBy('total_count', 'DESC')
            ->get()
            ->getResultArray();

        $monthly = $this->db->query(
            "SELECT DATE_FORMAT(submitted_at, '%Y-%m') AS ym,
                    COUNT(id) AS submitted_count,
                    SUM(CASE WHEN status IN ('resolved','acknowledged','closed') THEN 1 ELSE 0 END) AS resolved_count
             FROM miso_tickets
             WHERE deleted_at IS NULL
             GROUP BY ym
             ORDER BY ym DESC
             LIMIT 6"
        )->getResultArray();

        $avgRating = $this->db->table('miso_ticket_feedback')->selectAvg('overall_rating', 'avg_rating')->get()->getRowArray();
        $totalCosts = $this->db->table('miso_ticket_costs')->where('is_estimated', 0)->selectSum('total_cost', 'total_actual_cost')->get()->getRowArray();

        return [
            'by_office' => $byOffice,
            'monthly_trend' => array_reverse($monthly),
            'avg_rating' => round((float) ($avgRating['avg_rating'] ?? 0), 2),
            'total_actual_cost' => (float) ($totalCosts['total_actual_cost'] ?? 0),
        ];
    }

    public function exportTicketsXlsx(array $filters = []): string
    {
        $builder = $this->db->table('miso_tickets t')
            ->select('t.ticket_number, t.submitted_at, o.office_name, t.requester_name, t.service_type, c.name AS category_name, p.name AS priority_name, t.subject, t.status, t.sla_status, u.fullname AS technician_name, t.resolved_at, t.closed_at')
            ->join('offices o', 'o.id = t.department_id', 'left')
            ->join('miso_categories c', 'c.id = t.category_id', 'left')
            ->join('miso_priorities p', 'p.id = t.priority_id', 'left')
            ->join('users u', 'u.id = t.assigned_technician_id', 'left')
            ->where('t.deleted_at', null)
            ->orderBy('t.submitted_at', 'DESC');

        if (! empty($filters['status']) && $filters['status'] !== 'all') {
            $builder->where('t.status', $filters['status']);
        }
        if (! empty($filters['department_id'])) {
            $builder->where('t.department_id', (int) $filters['department_id']);
        }

        $rows = $builder->limit(5000)->get()->getResultArray();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('MISO Tickets');

        $headers = ['Ticket No.', 'Submitted At', 'Office', 'Requester', 'Service Type', 'Category', 'Priority', 'Subject', 'Status', 'SLA Status', 'Technician', 'Resolved At', 'Closed At'];
        $sheet->fromArray($headers, null, 'A1');

        $r = 2;
        foreach ($rows as $row) {
            $sheet->fromArray(array_values($row), null, 'A' . $r++);
        }

        $writer = new Xlsx($spreadsheet);
        ob_start();
        $writer->save('php://output');
        return (string) ob_get_clean();
    }
}
