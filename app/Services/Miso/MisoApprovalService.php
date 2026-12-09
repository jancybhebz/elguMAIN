<?php

namespace App\Services\Miso;

use CodeIgniter\Database\BaseConnection;
use DomainException;
use InvalidArgumentException;

class MisoApprovalService
{
    private BaseConnection $db;
    private MisoAuditService $audit;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
        $this->audit = new MisoAuditService($this->db);
    }

    public function requestApproval(int $ticketId, array $input, int $actorId, ?string $ip = null): array
    {
        $title = trim((string) ($input['title'] ?? ''));
        $justification = trim((string) ($input['justification'] ?? ''));
        $type = (string) ($input['request_type'] ?? 'major_repair');
        if ($title === '' || $justification === '') {
            throw new InvalidArgumentException('Approval title and justification are required.');
        }
        if (! in_array($type, ['major_repair', 'replacement', 'procurement', 'parts_issuance', 'admin_close'], true)) {
            throw new InvalidArgumentException('Invalid approval request type.');
        }

        $now = gmdate('Y-m-d H:i:s');
        $this->db->transException(true)->transStart();

        $record = [
            'ticket_id' => $ticketId,
            'request_type' => $type,
            'title' => mb_substr($title, 0, 180),
            'justification' => $justification,
            'estimated_amount' => (float) ($input['estimated_amount'] ?? 0),
            'authority_limit' => isset($input['authority_limit']) ? (float) $input['authority_limit'] : null,
            'status' => 'pending',
            'requested_by' => $actorId > 0 ? $actorId : null,
            'required_role_id' => ! empty($input['required_role_id']) ? (int) $input['required_role_id'] : null,
            'created_at' => $now,
        ];
        $this->db->table('miso_approval_requests')->insert($record);
        $approvalId = (int) $this->db->insertID();
        $record['id'] = $approvalId;

        $this->db->table('miso_tickets')->where('id', $ticketId)->update([
            'approval_status' => 'pending',
            'updated_at' => $now,
        ]);

        $this->audit->log($actorId, 'approval.requested', 'miso_approval_request', $approvalId, [], ['ticket_id' => $ticketId, 'type' => $type, 'amount' => $record['estimated_amount']], $ip);
        $this->db->transComplete();

        return $record;
    }

    public function decide(int $approvalId, string $decision, string $remarks, int $actorId, ?string $ip = null): array
    {
        $decision = strtolower(trim($decision));
        if (! in_array($decision, ['approved', 'rejected'], true)) {
            throw new InvalidArgumentException('Decision must be approved or rejected.');
        }

        $req = $this->db->table('miso_approval_requests')->where('id', $approvalId)->get()->getRowArray();
        if ($req === null) {
            throw new InvalidArgumentException('Approval request not found.');
        }
        if ($req['status'] !== 'pending') {
            throw new DomainException('This approval request has already been decided.');
        }

        $now = gmdate('Y-m-d H:i:s');
        $this->db->transException(true)->transStart();

        $this->db->table('miso_approval_requests')->where('id', $approvalId)->update([
            'status' => $decision,
            'decided_by' => $actorId > 0 ? $actorId : null,
            'decided_at' => $now,
            'remarks' => trim($remarks) !== '' ? $remarks : null,
        ]);

        $this->db->table('miso_approval_actions')->insert([
            'approval_request_id' => $approvalId,
            'actor_id' => $actorId > 0 ? $actorId : null,
            'decision' => $decision,
            'remarks' => trim($remarks) !== '' ? $remarks : null,
            'created_at' => $now,
        ]);

        $pendingLeft = $this->db->table('miso_approval_requests')
            ->where(['ticket_id' => (int) $req['ticket_id'], 'status' => 'pending'])
            ->countAllResults();

        $this->db->table('miso_tickets')->where('id', (int) $req['ticket_id'])->update([
            'approval_status' => $pendingLeft > 0 ? 'pending' : $decision,
            'updated_at' => $now,
        ]);

        // Auto-issue reserved spare parts when a parts_issuance approval is approved
        if ($decision === 'approved' && $req['request_type'] === 'parts_issuance') {
            $reserved = $this->db->table('miso_parts_reservations')
                ->where(['approval_request_id' => $approvalId, 'status' => 'reserved'])
                ->get()
                ->getResultArray();
            foreach ($reserved as $res) {
                $supply = $this->db->query(
                    'SELECT id, item_code, item_name, current_stock, unit_cost FROM ims_supplies WHERE id = ? FOR UPDATE',
                    [(int) $res['supply_id']]
                )->getRowArray();
                if ($supply === null || (int) $supply['current_stock'] < (int) $res['quantity']) {
                    throw new DomainException('Insufficient stock to fulfill approved spare parts reservation.');
                }
                $newBal = ((int) $supply['current_stock']) - ((int) $res['quantity']);
                $this->db->table('ims_supplies')->where('id', (int) $supply['id'])->update([
                    'current_stock' => $newBal,
                    'updated_at' => $now,
                ]);
                $this->db->table('ims_supply_movements')->insert([
                    'supply_id' => (int) $supply['id'],
                    'movement_type' => 'stock_out',
                    'quantity' => (int) $res['quantity'],
                    'unit_cost' => (float) $res['unit_cost'],
                    'balance_after' => $newBal,
                    'reference_note' => "Approved MISO Ticket #{$req['ticket_id']}",
                    'actor_id' => $actorId > 0 ? $actorId : null,
                    'created_at' => $now,
                ]);
                $this->db->table('miso_parts_reservations')->where('id', (int) $res['id'])->update([
                    'status' => 'issued',
                    'issued_by' => $actorId > 0 ? $actorId : null,
                    'issued_at' => $now,
                ]);
                $this->db->table('miso_ticket_costs')->insert([
                    'ticket_id' => (int) $req['ticket_id'],
                    'cost_type' => 'material',
                    'description' => "{$supply['item_code']} - {$supply['item_name']}",
                    'quantity' => (int) $res['quantity'],
                    'unit_cost' => (float) $res['unit_cost'],
                    'total_cost' => round(((float) $res['unit_cost']) * ((int) $res['quantity']), 2),
                    'is_estimated' => 0,
                    'recorded_by' => $actorId > 0 ? $actorId : null,
                    'created_at' => $now,
                ]);
            }
        }

        $this->audit->log($actorId, 'approval.' . $decision, 'miso_approval_request', $approvalId, ['status' => 'pending'], ['status' => $decision, 'remarks' => $remarks], $ip);
        $this->db->transComplete();

        return $this->db->table('miso_approval_requests')->where('id', $approvalId)->get()->getRowArray();
    }

    public function listPending(): array
    {
        return $this->db->table('miso_approval_requests ar')
            ->select('ar.*, t.ticket_number, t.subject, ru.fullname AS requester_name')
            ->join('miso_tickets t', 't.id = ar.ticket_id')
            ->join('users ru', 'ru.id = ar.requested_by', 'left')
            ->orderBy('ar.status', 'ASC')
            ->orderBy('ar.created_at', 'DESC')
            ->get()
            ->getResultArray();
    }
}
