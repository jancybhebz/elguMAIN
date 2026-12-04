<?php

namespace App\Controllers\Miso;

use App\Services\Miso\MisoApprovalService;
use App\Services\Miso\MisoAuditService;
use App\Services\Miso\MisoInventoryService;
use App\Services\Miso\MisoMaintenanceService;
use App\Services\Miso\MisoReportService;
use App\Services\Miso\MisoTicketService;
use DomainException;
use InvalidArgumentException;
use Throwable;

class OperationsController extends BaseMisoController
{
    public function approvals()
    {
        return $this->renderMiso('miso/approvals/index', 'MISO Supervisory Approvals', [
            'approvals' => (new MisoApprovalService())->listPending(),
        ]);
    }

    public function apiApprovalDecision(int $id)
    {
        try {
            $payload = $this->request->getPost() ?: ($this->request->getJSON(true) ?? []);
            $decision = (string) ($payload['decision'] ?? '');
            $remarks = (string) ($payload['remarks'] ?? '');
            $row = (new MisoApprovalService())->decide($id, $decision, $remarks, $this->actorId(), $this->request->getIPAddress());
            return $this->jsonSuccess($row, 'Approval decision recorded.');
        } catch (InvalidArgumentException $e) {
            return $this->jsonError($e->getMessage(), 422);
        } catch (DomainException $e) {
            return $this->jsonError($e->getMessage(), 409);
        } catch (Throwable $e) {
            return $this->jsonError($e->getMessage(), 500);
        }
    }

    public function assets()
    {
        $inv = new MisoInventoryService();
        return $this->renderMiso('miso/assets/index', 'MISO IT Assets & Spare Parts', [
            'equipment' => $inv->listEquipment(),
            'supplies' => $inv->listSupplies(),
        ]);
    }

    public function apiAssets()
    {
        return $this->jsonSuccess((new MisoInventoryService())->listEquipment());
    }

    public function apiIssuePart(int $ticketId)
    {
        try {
            $payload = $this->request->getPost() ?: ($this->request->getJSON(true) ?? []);
            $supplyId = (int) ($payload['supply_id'] ?? 0);
            $qty = (int) ($payload['quantity'] ?? 1);
            $requireApproval = ! empty($payload['require_approval']);
            $row = (new MisoInventoryService())->issuePartToTicket($ticketId, $supplyId, $qty, $this->actorId(), $requireApproval, $this->request->getIPAddress());
            return $this->jsonSuccess($row, $requireApproval ? 'Parts request queued for approval.' : 'Spare part issued and stock deducted.', 201);
        } catch (InvalidArgumentException $e) {
            return $this->jsonError($e->getMessage(), 422);
        } catch (DomainException $e) {
            return $this->jsonError($e->getMessage(), 409);
        } catch (Throwable $e) {
            return $this->jsonError($e->getMessage(), 500);
        }
    }

    public function apiRecordCost(int $ticketId)
    {
        try {
            $payload = $this->request->getPost() ?: ($this->request->getJSON(true) ?? []);
            $row = (new MisoInventoryService())->recordCost($ticketId, $payload, $this->actorId());
            return $this->jsonSuccess($row, 'Repair cost recorded.', 201);
        } catch (InvalidArgumentException $e) {
            return $this->jsonError($e->getMessage(), 422);
        } catch (Throwable $e) {
            return $this->jsonError($e->getMessage(), 500);
        }
    }

    public function maintenance()
    {
        $maint = new MisoMaintenanceService();
        $db = db_connect();
        return $this->renderMiso('miso/maintenance/index', 'Preventive Maintenance & Infrastructure', [
            'plans' => $maint->listPlans(),
            'workOrders' => $maint->listWorkOrders(),
            'incidents' => $db->table('miso_network_incidents')->orderBy('started_at', 'DESC')->limit(50)->get()->getResultArray(),
            'remoteSessions' => $db->table('miso_remote_sessions rs')->select('rs.*, u.fullname AS technician_name')->join('users u', 'u.id = rs.technician_id', 'left')->orderBy('rs.session_started_at', 'DESC')->limit(50)->get()->getResultArray(),
            'lookups' => (new MisoTicketService())->lookups(),
        ]);
    }

    public function apiCreateMaintenancePlan()
    {
        try {
            $payload = $this->request->getPost() ?: ($this->request->getJSON(true) ?? []);
            $plan = (new MisoMaintenanceService())->createPlan($payload, $this->actorId());
            return $this->jsonSuccess($plan, 'Preventive maintenance plan created.', 201);
        } catch (InvalidArgumentException $e) {
            return $this->jsonError($e->getMessage(), 422);
        } catch (Throwable $e) {
            return $this->jsonError($e->getMessage(), 500);
        }
    }

    public function apiCompleteWorkOrder(int $id)
    {
        try {
            $payload = $this->request->getPost() ?: ($this->request->getJSON(true) ?? []);
            (new MisoMaintenanceService())->completeWorkOrder($id, (string) ($payload['summary'] ?? ''), $this->actorId());
            return $this->jsonSuccess([], 'Work order completed.');
        } catch (Throwable $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function apiCreateNetworkIncident()
    {
        try {
            $payload = $this->request->getPost() ?: ($this->request->getJSON(true) ?? []);
            $row = (new MisoMaintenanceService())->recordNetworkIncident($payload, $this->actorId());
            return $this->jsonSuccess($row, 'Network incident logged.', 201);
        } catch (Throwable $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function apiCreateRemoteSession()
    {
        try {
            $payload = $this->request->getPost() ?: ($this->request->getJSON(true) ?? []);
            $row = (new MisoMaintenanceService())->recordRemoteSession($payload, $this->actorId());
            return $this->jsonSuccess($row, 'Remote support session logged.', 201);
        } catch (Throwable $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function reports()
    {
        $reports = new MisoReportService();
        return $this->renderMiso('miso/reports/index', 'MISO Reports & Analytics', [
            'performance' => $reports->performanceSummary(),
            'lookups' => (new MisoTicketService())->lookups(),
        ]);
    }

    public function apiPerformance()
    {
        return $this->jsonSuccess((new MisoReportService())->performanceSummary());
    }

    public function exportXlsx()
    {
        $bytes = (new MisoReportService())->exportTicketsXlsx($this->request->getGet());
        return $this->response
            ->setHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            ->setHeader('Content-Disposition', 'attachment; filename="miso-tickets-' . gmdate('Ymd') . '.xlsx"')
            ->setBody($bytes);
    }

    public function settings()
    {
        $db = db_connect();
        $settings = [];
        foreach ($db->table('miso_settings')->get()->getResultArray() as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }
        return $this->renderMiso('miso/settings/index', 'MISO Module Settings', [
            'settings' => $settings,
            'slaPolicies' => $db->table('miso_sla_policies sp')->select('sp.*, p.name AS priority_name')->join('miso_priorities p', 'p.id = sp.priority_id', 'left')->get()->getResultArray(),
            'auditLogs' => $db->table('miso_audit_logs al')->select('al.*, u.fullname AS actor_name')->join('users u', 'u.id = al.actor_id', 'left')->orderBy('al.created_at', 'DESC')->limit(50)->get()->getResultArray(),
        ]);
    }

    public function saveSettings()
    {
        $db = db_connect();
        $post = $this->request->getPost();
        $allowedKeys = [
            'ticket_prefix', 'lgu_header_office', 'lgu_header_municipality', 'document_control_code',
            'approval_cost_threshold', 'auto_close_days_after_resolve', 'public_portal_enabled',
            'entra_oidc_enabled', 'entra_tenant_id', 'entra_client_id', 'entra_client_secret', 'max_attachment_mb',
        ];
        $now = gmdate('Y-m-d H:i:s');
        foreach ($allowedKeys as $key) {
            if (! array_key_exists($key, $post)) {
                continue;
            }
            $val = trim((string) $post[$key]);
            if ($key === 'entra_client_secret' && $val === '') {
                continue;
            }
            $exists = $db->table('miso_settings')->where('setting_key', $key)->countAllResults() > 0;
            if ($exists) {
                $db->table('miso_settings')->where('setting_key', $key)->update([
                    'setting_value' => $val,
                    'updated_by' => $this->actorId(),
                    'updated_at' => $now,
                ]);
            } else {
                $db->table('miso_settings')->insert([
                    'setting_key' => $key,
                    'setting_value' => $val,
                    'updated_by' => $this->actorId(),
                    'updated_at' => $now,
                ]);
            }
        }

        (new MisoAuditService($db))->log($this->actorId(), 'settings.updated', 'miso_settings', null, [], ['keys' => array_keys($post)], $this->request->getIPAddress());
        $this->session->setFlashdata('notif_success', 'MISO module settings saved.');
        return redirect()->to(base_url('miso/settings'));
    }
}
