<?php

namespace App\Controllers\Miso;

use App\Services\Miso\MisoApprovalService;
use App\Services\Miso\MisoAttachmentService;
use App\Services\Miso\MisoPdfService;
use App\Services\Miso\MisoQrService;
use App\Services\Miso\MisoTicketService;
use DomainException;
use InvalidArgumentException;
use Throwable;

class TicketController extends BaseMisoController
{
    private MisoTicketService $tickets;

    public function __construct()
    {
        $this->tickets = new MisoTicketService();
    }

    public function index()
    {
        return $this->renderMiso('miso/tickets/index', 'MISO Tickets', [
            'lookups' => $this->tickets->lookups(),
        ]);
    }

    public function show(int $id)
    {
        $ticket = $this->tickets->getAuthorizedTicket($id, $this->actorId(), $this->actorOfficeId(), $this->misoPermissions());
        if ($ticket === null) {
            return $this->response->setStatusCode(404)->setBody(view('pages/commons/forbidden'));
        }

        return $this->renderMiso('miso/tickets/show', 'Ticket ' . $ticket['ticket_number'], [
            'ticket' => $ticket,
            'lookups' => $this->tickets->lookups(),
        ]);
    }

    public function apiList()
    {
        $params = $this->request->getGet();
        $result = $this->tickets->dataTableList($params, $this->actorId(), $this->actorOfficeId(), $this->misoPermissions());
        return $this->response->setJSON($result);
    }

    public function apiShow(int $id)
    {
        $ticket = $this->tickets->getAuthorizedTicket($id, $this->actorId(), $this->actorOfficeId(), $this->misoPermissions());
        if ($ticket === null) {
            return $this->jsonError('Ticket not found or access denied.', 404);
        }
        return $this->jsonSuccess($ticket);
    }

    public function apiUpdate(int $id)
    {
        try {
            $payload = $this->request->getPost() ?: ($this->request->getJSON(true) ?? []);
            $ticket = $this->tickets->updateTicket($id, $payload, $this->actorId(), $this->request->getIPAddress());
            return $this->jsonSuccess($ticket, 'Ticket updated.');
        } catch (InvalidArgumentException $e) {
            return $this->jsonError($e->getMessage(), 422);
        } catch (Throwable $e) {
            return $this->jsonError($e->getMessage(), 500);
        }
    }

    public function apiPriority(int $id)
    {
        try {
            $payload = $this->request->getPost() ?: ($this->request->getJSON(true) ?? []);
            $prioId = (int) ($payload['priority_id'] ?? 0);
            if ($prioId < 1) {
                return $this->jsonError('Valid priority_id is required.', 422);
            }
            $ticket = $this->tickets->changePriority($id, $prioId, (string) ($payload['reason'] ?? ''), $this->actorId(), $this->request->getIPAddress());
            return $this->jsonSuccess($ticket, 'Priority updated and SLA recalculated.');
        } catch (InvalidArgumentException $e) {
            return $this->jsonError($e->getMessage(), 422);
        } catch (Throwable $e) {
            return $this->jsonError($e->getMessage(), 500);
        }
    }

    public function apiEscalate(int $id)
    {
        try {
            $payload = $this->request->getPost() ?: ($this->request->getJSON(true) ?? []);
            $ticket = $this->tickets->escalateTicket($id, (string) ($payload['reason'] ?? ''), $this->actorId(), $this->request->getIPAddress());
            return $this->jsonSuccess($ticket, 'Ticket escalated to MISO Supervisor.');
        } catch (InvalidArgumentException $e) {
            return $this->jsonError($e->getMessage(), 422);
        } catch (Throwable $e) {
            return $this->jsonError($e->getMessage(), 500);
        }
    }

    public function apiCreate()
    {
        try {
            $payload = $this->request->getPost() ?: ($this->request->getJSON(true) ?? []);
            $ticket = $this->tickets->createTicket($payload, $this->actorId(), $this->request->getIPAddress());

            $files = $this->request->getFileMultiple('attachments');
            if (is_array($files)) {
                $attSvc = new MisoAttachmentService();
                foreach ($files as $file) {
                    if ($file && $file->isValid() && ! $file->hasMoved()) {
                        $attSvc->storeForTicket((int) $ticket['id'], $file, $this->actorId());
                    }
                }
            }

            return $this->jsonSuccess($ticket, 'Ticket submitted successfully.', 201);
        } catch (InvalidArgumentException $e) {
            return $this->jsonError($e->getMessage(), 422);
        } catch (Throwable $e) {
            return $this->jsonError($e->getMessage(), 500);
        }
    }

    public function apiAssign(int $id)
    {
        try {
            $payload = $this->request->getPost() ?: ($this->request->getJSON(true) ?? []);
            $techId = (int) ($payload['technician_id'] ?? 0);
            if ($techId < 1) {
                return $this->jsonError('Valid technician_id is required.', 422);
            }
            $ticket = $this->tickets->assignTechnician($id, $techId, $this->actorId(), (string) ($payload['notes'] ?? ''), $this->request->getIPAddress());
            return $this->jsonSuccess($ticket, 'Technician assigned.');
        } catch (InvalidArgumentException $e) {
            return $this->jsonError($e->getMessage(), 422);
        } catch (Throwable $e) {
            return $this->jsonError($e->getMessage(), 500);
        }
    }

    public function apiStatus(int $id)
    {
        try {
            $payload = $this->request->getPost() ?: ($this->request->getJSON(true) ?? []);
            $status = (string) ($payload['status'] ?? '');
            $reason = (string) ($payload['reason'] ?? '');
            $ticket = $this->tickets->transitionStatus($id, $status, $this->actorId(), $reason, $this->request->getIPAddress());
            return $this->jsonSuccess($ticket, 'Ticket status updated.');
        } catch (InvalidArgumentException $e) {
            return $this->jsonError($e->getMessage(), 422);
        } catch (DomainException $e) {
            return $this->jsonError($e->getMessage(), 409);
        } catch (Throwable $e) {
            return $this->jsonError($e->getMessage(), 500);
        }
    }

    public function apiDiagnosis(int $id)
    {
        try {
            $payload = $this->request->getPost() ?: ($this->request->getJSON(true) ?? []);
            $ticket = $this->tickets->recordDiagnosis($id, $payload, $this->actorId(), $this->request->getIPAddress());
            return $this->jsonSuccess($ticket, 'Diagnosis recorded.');
        } catch (InvalidArgumentException $e) {
            return $this->jsonError($e->getMessage(), 422);
        } catch (Throwable $e) {
            return $this->jsonError($e->getMessage(), 500);
        }
    }

    public function apiResolve(int $id)
    {
        try {
            $payload = $this->request->getPost() ?: ($this->request->getJSON(true) ?? []);
            $ticket = $this->tickets->resolveTicket($id, $payload, $this->actorId(), $this->request->getIPAddress());
            return $this->jsonSuccess($ticket, 'Ticket resolved.');
        } catch (InvalidArgumentException $e) {
            return $this->jsonError($e->getMessage(), 422);
        } catch (DomainException $e) {
            return $this->jsonError($e->getMessage(), 409);
        } catch (Throwable $e) {
            return $this->jsonError($e->getMessage(), 500);
        }
    }

    public function apiAcknowledge(int $id)
    {
        try {
            $payload = $this->request->getPost() ?: ($this->request->getJSON(true) ?? []);
            $ticket = $this->tickets->acknowledgeTicket($id, $payload, $this->actorId(), $this->request->getIPAddress());
            return $this->jsonSuccess($ticket, 'Service acknowledgment recorded.');
        } catch (InvalidArgumentException $e) {
            return $this->jsonError($e->getMessage(), 422);
        } catch (DomainException $e) {
            return $this->jsonError($e->getMessage(), 409);
        } catch (Throwable $e) {
            return $this->jsonError($e->getMessage(), 500);
        }
    }

    public function apiReopen(int $id)
    {
        try {
            $payload = $this->request->getPost() ?: ($this->request->getJSON(true) ?? []);
            $reason = trim((string) ($payload['reason'] ?? 'Reopened by requester'));
            $ticket = $this->tickets->transitionStatus($id, 'reopened', $this->actorId(), $reason, $this->request->getIPAddress());
            return $this->jsonSuccess($ticket, 'Ticket reopened.');
        } catch (DomainException $e) {
            return $this->jsonError($e->getMessage(), 409);
        } catch (Throwable $e) {
            return $this->jsonError($e->getMessage(), 500);
        }
    }

    public function apiComment(int $id)
    {
        try {
            $payload = $this->request->getPost() ?: ($this->request->getJSON(true) ?? []);
            $isInternal = ! empty($payload['is_internal']) && in_array('miso.ticket.resolve', $this->misoPermissions(), true);
            $comment = $this->tickets->addComment($id, (string) ($payload['body'] ?? ''), $this->actorId(), $isInternal);
            return $this->jsonSuccess($comment, 'Comment added.', 201);
        } catch (InvalidArgumentException $e) {
            return $this->jsonError($e->getMessage(), 422);
        } catch (Throwable $e) {
            return $this->jsonError($e->getMessage(), 500);
        }
    }

    public function apiAttachment(int $id)
    {
        try {
            $file = $this->request->getFile('file');
            if (! $file) {
                return $this->jsonError('No file uploaded.', 422);
            }
            $record = (new MisoAttachmentService())->storeForTicket($id, $file, $this->actorId());
            return $this->jsonSuccess($record, 'Attachment uploaded.', 201);
        } catch (InvalidArgumentException $e) {
            return $this->jsonError($e->getMessage(), 422);
        } catch (Throwable $e) {
            return $this->jsonError($e->getMessage(), 500);
        }
    }

    public function downloadAttachment(int $attachmentId)
    {
        $attSvc = new MisoAttachmentService();
        $att = $attSvc->findAttachment($attachmentId);
        if ($att === null) {
            return $this->response->setStatusCode(404)->setBody('Attachment not found.');
        }
        $ticket = $this->tickets->getAuthorizedTicket((int) $att['ticket_id'], $this->actorId(), $this->actorOfficeId(), $this->misoPermissions());
        if ($ticket === null) {
            return $this->response->setStatusCode(403)->setBody('Access denied.');
        }
        $path = $attSvc->resolveAbsolutePath($att);
        if (! is_file($path)) {
            return $this->response->setStatusCode(404)->setBody('Stored file missing.');
        }
        return $this->response->download($path, null)->setFileName((string) $att['original_name']);
    }

    public function apiRequestApproval(int $id)
    {
        try {
            $payload = $this->request->getPost() ?: ($this->request->getJSON(true) ?? []);
            $approval = (new MisoApprovalService())->requestApproval($id, $payload, $this->actorId(), $this->request->getIPAddress());
            return $this->jsonSuccess($approval, 'Approval request submitted.', 201);
        } catch (InvalidArgumentException $e) {
            return $this->jsonError($e->getMessage(), 422);
        } catch (Throwable $e) {
            return $this->jsonError($e->getMessage(), 500);
        }
    }

    public function printSlip(int $id)
    {
        $ticket = $this->tickets->getAuthorizedTicket($id, $this->actorId(), $this->actorOfficeId(), $this->misoPermissions());
        if ($ticket === null) {
            return $this->response->setStatusCode(404)->setBody('Ticket not found.');
        }

        $qrSvc = new MisoQrService();
        $issued = $qrSvc->issueTrackingToken($id, $this->actorId());
        $qrUri = $qrSvc->buildQrDataUri($issued['url'], 110);

        $settings = [];
        foreach (db_connect()->table('miso_settings')->get()->getResultArray() as $row) {
            $settings[$row['setting_key']] = $row['setting_value'];
        }

        $pdf = (new MisoPdfService())->renderMaintenanceSlipPdf($ticket, $qrUri, $settings);

        return $this->response
            ->setHeader('Content-Type', 'application/pdf')
            ->setHeader('Content-Disposition', 'inline; filename="' . $ticket['ticket_number'] . '.pdf"')
            ->setBody($pdf);
    }
}
