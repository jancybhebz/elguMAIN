<?php

namespace App\Controllers\Miso;

use App\Services\Miso\MisoApprovalService;
use App\Services\Miso\MisoAuditService;
use App\Services\Miso\MisoInventoryService;
use App\Services\Miso\MisoMaintenanceService;
use App\Services\Miso\MisoQrService;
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
        $lk = (new MisoTicketService())->lookups();
        return $this->renderMiso('miso/assets/index', 'MISO IT Assets & Spare Parts', [
            'equipment' => $inv->listEquipment(),
            'assignments' => $inv->equipmentAssignments(),
            'supplies' => $inv->listSupplies(),
            'movements' => $inv->supplyMovements(),
            'offices' => $lk['offices'],
            'users' => $lk['technicians'],
        ]);
    }

    public function apiSaveAsset()
    {
        try {
            $payload = $this->request->getPost() ?: ($this->request->getJSON(true) ?? []);
            $id = (int) ($payload['id'] ?? 0);
            $savedId = (new MisoInventoryService())->saveEquipment($id, $payload, $this->actorId());
            return $this->jsonSuccess(['id' => $savedId], $id > 0 ? 'IT equipment updated.' : 'IT equipment registered.', $id > 0 ? 200 : 201);
        } catch (Throwable $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function apiAssignAsset(int $id)
    {
        try {
            $payload = $this->request->getPost() ?: ($this->request->getJSON(true) ?? []);
            (new MisoInventoryService())->assignEquipment($id, $payload, $this->actorId());
            return $this->jsonSuccess([], 'IT equipment assigned.');
        } catch (Throwable $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function apiReturnAsset(int $id)
    {
        try {
            $payload = $this->request->getPost() ?: ($this->request->getJSON(true) ?? []);
            (new MisoInventoryService())->returnEquipment($id, $payload, $this->actorId());
            return $this->jsonSuccess([], 'IT equipment return recorded.');
        } catch (Throwable $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function apiArchiveAsset(int $id)
    {
        try {
            (new MisoInventoryService())->archiveEquipment($id, $this->actorId());
            return $this->jsonSuccess([], 'IT equipment archived.');
        } catch (Throwable $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function apiSaveSupply()
    {
        try {
            $payload = $this->request->getPost() ?: ($this->request->getJSON(true) ?? []);
            $id = (int) ($payload['id'] ?? 0);
            $savedId = (new MisoInventoryService())->saveSupply($id, $payload, $this->actorId());
            return $this->jsonSuccess(['id' => $savedId], $id > 0 ? 'IT supply item updated.' : 'IT supply item added.', $id > 0 ? 200 : 201);
        } catch (Throwable $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function apiAdjustSupplyStock(int $id)
    {
        try {
            $payload = $this->request->getPost() ?: ($this->request->getJSON(true) ?? []);
            (new MisoInventoryService())->adjustSupplyStock($id, $payload, $this->actorId());
            return $this->jsonSuccess([], 'IT supply stock balance updated.');
        } catch (Throwable $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function apiArchiveSupply(int $id)
    {
        try {
            (new MisoInventoryService())->archiveSupply($id, $this->actorId());
            return $this->jsonSuccess([], 'IT supply item archived.');
        } catch (Throwable $e) {
            return $this->jsonError($e->getMessage(), 422);
        }
    }

    public function apiAssets()
    {
        return $this->jsonSuccess((new MisoInventoryService())->listEquipment());
    }

    public function assetShow(int $id)
    {
        $eq = (new MisoInventoryService())->getEquipmentDetail($id);
        if ($eq === null) {
            return $this->response->setStatusCode(404)->setBody('Equipment not found.');
        }
        return $this->renderMiso('miso/assets/show', 'Asset ' . $eq['asset_code'], [
            'equipment' => $eq,
            'qrDataUri' => (new MisoQrService())->buildQrDataUri(base_url('miso/assets/' . $id), 130),
        ]);
    }

    public function assetQr(int $id)
    {
        $uri = (new MisoQrService())->buildQrDataUri(base_url('miso/assets/' . $id), 220);
        if ($uri === '' || ! str_contains($uri, 'base64,')) {
            return $this->response->setStatusCode(500)->setBody('Unable to render QR.');
        }
        $png = base64_decode(explode('base64,', $uri, 2)[1]);
        return $this->response->setHeader('Content-Type', 'image/png')->setBody($png);
    }

    public function apiAddComponent(int $id)
    {
        try {
            $payload = $this->request->getPost() ?: ($this->request->getJSON(true) ?? []);
            $row = (new MisoInventoryService())->addComponent($id, $payload, $this->actorId());
            return $this->jsonSuccess($row, 'Component recorded.', 201);
        } catch (InvalidArgumentException $e) {
            return $this->jsonError($e->getMessage(), 422);
        } catch (Throwable $e) {
            return $this->jsonError($e->getMessage(), 500);
        }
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

    public function apiResolveNetworkIncident(int $id)
    {
        try {
            $payload = $this->request->getPost() ?: ($this->request->getJSON(true) ?? []);
            db_connect()->table('miso_network_incidents')->where('id', $id)->update([
                'status' => 'resolved',
                'resolved_at' => gmdate('Y-m-d H:i:s'),
                'root_cause' => trim((string) ($payload['root_cause'] ?? '')) ?: null,
            ]);
            return $this->jsonSuccess([], 'Network incident marked resolved.');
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

    public function exportPdfReport()
    {
        $reports = new MisoReportService();
        $html = view('miso/pdf/management_report', [
            'summary' => (new MisoTicketService())->adminDashboard(),
            'performance' => $reports->performanceSummary(),
        ]);
        $options = new \Dompdf\Options();
        $options->set('isRemoteEnabled', false);
        $options->set('isHtml5ParserEnabled', true);
        $options->set('defaultFont', 'DejaVu Sans');
        $dompdf = new \Dompdf\Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('A4', 'portrait');
        $dompdf->render();
        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="miso-management-report-' . gmdate('Ymd') . '.pdf"')
            ->setBody($dompdf->output());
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
