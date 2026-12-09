<?php

namespace App\Services\Miso;

use App\Services\Ims\ImsService;
use CodeIgniter\Database\BaseConnection;
use DomainException;
use InvalidArgumentException;

class MisoInventoryService
{
    private BaseConnection $db;
    private MisoAuditService $audit;
    private ImsService $ims;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
        $this->audit = new MisoAuditService($this->db);
        $this->ims = new ImsService($this->db);
    }

    public function equipmentAssignments(int $limit = 300): array { return $this->ims->equipmentAssignments($limit); }
    public function supplyMovements(int $limit = 300): array { return $this->ims->supplyMovements($limit); }
    public function saveEquipment(int $id, array $data, int $actorId): int { return $this->ims->saveEquipment($id, $data, $actorId); }
    public function assignEquipment(int $equipmentId, array $data, int $actorId): void { $this->ims->assignEquipment($equipmentId, $data, $actorId); }
    public function returnEquipment(int $equipmentId, array $data, int $actorId): void { $this->ims->returnEquipment($equipmentId, $data, $actorId); }
    public function archiveEquipment(int $equipmentId, int $actorId): void { $this->ims->archiveEquipment($equipmentId, $actorId); }
    public function saveSupply(int $id, array $data, int $actorId): int { return $this->ims->saveSupply($id, $data, $actorId); }
    public function adjustSupplyStock(int $supplyId, array $data, int $actorId): void { $this->ims->adjustSupplyStock($supplyId, $data, $actorId); }
    public function archiveSupply(int $supplyId, int $actorId): void { $this->ims->archiveSupply($supplyId, $actorId); }

    /**
     * Reserve or directly issue a spare part from ims_supplies with row-level locking.
     */
    public function issuePartToTicket(int $ticketId, int $supplyId, int $quantity, int $actorId, bool $requireApproval = false, ?string $ip = null): array
    {
        if ($quantity < 1) {
            throw new InvalidArgumentException('Quantity must be at least 1.');
        }

        $now = gmdate('Y-m-d H:i:s');
        $this->db->transException(true)->transStart();
        try {
            $supply = $this->db->query(
                'SELECT id, item_code, item_name, current_stock, unit_cost, status FROM ims_supplies WHERE id = ? FOR UPDATE',
                [$supplyId]
            )->getRowArray();

            if ($supply === null || $supply['status'] !== 'active') {
                throw new InvalidArgumentException('Selected spare part is not available.');
            }

            $currentStock = (int) $supply['current_stock'];
            if ($currentStock < $quantity) {
                throw new DomainException("Insufficient stock for {$supply['item_name']}. Available: {$currentStock}, requested: {$quantity}.");
            }

            $unitCost = (float) $supply['unit_cost'];
            $totalCost = round($unitCost * $quantity, 2);

            if ($requireApproval) {
                $approvalId = (new MisoApprovalService($this->db))->requestApproval($ticketId, [
                    'request_type' => 'parts_issuance',
                    'title' => "Spare Parts Issuance: {$supply['item_name']} (x{$quantity})",
                    'justification' => "Requested for ticket #{$ticketId}",
                    'estimated_amount' => $totalCost,
                ], $actorId, $ip)['id'];

                $this->db->table('miso_parts_reservations')->insert([
                    'ticket_id' => $ticketId,
                    'supply_id' => $supplyId,
                    'quantity' => $quantity,
                    'unit_cost' => $unitCost,
                    'status' => 'reserved',
                    'approval_request_id' => $approvalId,
                    'reserved_by' => $actorId > 0 ? $actorId : null,
                    'created_at' => $now,
                ]);
                $resId = (int) $this->db->insertID();
                $this->db->transComplete();
                return $this->db->table('miso_parts_reservations')->where('id', $resId)->get()->getRowArray();
            }

            $newBalance = $currentStock - $quantity;
            $this->db->table('ims_supplies')->where('id', $supplyId)->update([
                'current_stock' => $newBalance,
                'updated_at' => $now,
            ]);

            $this->db->table('ims_supply_movements')->insert([
                'supply_id' => $supplyId,
                'movement_type' => 'stock_out',
                'quantity' => $quantity,
                'unit_cost' => $unitCost,
                'balance_after' => $newBalance,
                'service_request_id' => null,
                'reference_note' => "Issued to MISO Ticket #{$ticketId}",
                'actor_id' => $actorId > 0 ? $actorId : null,
                'created_at' => $now,
            ]);

            $this->db->table('miso_parts_reservations')->insert([
                'ticket_id' => $ticketId,
                'supply_id' => $supplyId,
                'quantity' => $quantity,
                'unit_cost' => $unitCost,
                'status' => 'issued',
                'reserved_by' => $actorId > 0 ? $actorId : null,
                'issued_by' => $actorId > 0 ? $actorId : null,
                'issued_at' => $now,
                'created_at' => $now,
            ]);
            $resId = (int) $this->db->insertID();

            $this->db->table('miso_ticket_costs')->insert([
                'ticket_id' => $ticketId,
                'cost_type' => 'material',
                'description' => "{$supply['item_code']} - {$supply['item_name']}",
                'quantity' => $quantity,
                'unit_cost' => $unitCost,
                'total_cost' => $totalCost,
                'is_estimated' => 0,
                'recorded_by' => $actorId > 0 ? $actorId : null,
                'created_at' => $now,
            ]);

            $this->audit->log($actorId, 'parts.issued', 'miso_parts_reservation', $resId, ['stock' => $currentStock], ['stock' => $newBalance, 'supply_id' => $supplyId, 'qty' => $quantity], $ip);
            $this->db->transComplete();

            return $this->db->table('miso_parts_reservations')->where('id', $resId)->get()->getRowArray();
        } catch (\Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function recordCost(int $ticketId, array $input, int $actorId): array
    {
        $costType = in_array($input['cost_type'] ?? 'material', ['material', 'labor', 'external_service'], true) ? $input['cost_type'] : 'material';
        $desc = trim((string) ($input['description'] ?? ''));
        if ($desc === '') {
            throw new InvalidArgumentException('Cost description is required.');
        }
        $qty = max(0.01, (float) ($input['quantity'] ?? 1));
        $unit = max(0, (float) ($input['unit_cost'] ?? 0));
        $record = [
            'ticket_id' => $ticketId,
            'cost_type' => $costType,
            'description' => mb_substr($desc, 0, 240),
            'quantity' => $qty,
            'unit_cost' => $unit,
            'total_cost' => round($qty * $unit, 2),
            'is_estimated' => ! empty($input['is_estimated']) ? 1 : 0,
            'recorded_by' => $actorId > 0 ? $actorId : null,
            'created_at' => gmdate('Y-m-d H:i:s'),
        ];
        $this->db->table('miso_ticket_costs')->insert($record);
        $record['id'] = (int) $this->db->insertID();
        return $record;
    }

    public function listEquipment(): array
    {
        if (! $this->db->tableExists('ims_equipment')) {
            return [];
        }
        return $this->db->table('ims_equipment e')
            ->select('e.*, o.office_name, u.fullname AS custodian_name')
            ->join('offices o', 'o.id = e.office_id', 'left')
            ->join('users u', 'u.id = e.assigned_to_user_id', 'left')
            ->where('e.status !=', 'archived')
            ->orderBy('e.equipment_name', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function getEquipmentDetail(int $equipmentId): ?array
    {
        $eq = $this->db->table('ims_equipment e')
            ->select('e.*, o.office_name, u.fullname AS custodian_name')
            ->join('offices o', 'o.id = e.office_id', 'left')
            ->join('users u', 'u.id = e.assigned_to_user_id', 'left')
            ->where('e.id', $equipmentId)
            ->get()
            ->getRowArray();

        if ($eq === null) {
            return null;
        }

        $eq['components'] = $this->db->table('miso_asset_components')->where('equipment_id', $equipmentId)->orderBy('installed_at', 'DESC')->get()->getResultArray();
        $eq['service_history'] = $this->db->table('miso_asset_service_history')->where('equipment_id', $equipmentId)->orderBy('service_date', 'DESC')->get()->getResultArray();
        $eq['tickets'] = $this->db->table('miso_tickets')->select('id, ticket_number, subject, status, submitted_at')->where('equipment_id', $equipmentId)->where('deleted_at', null)->orderBy('submitted_at', 'DESC')->get()->getResultArray();
        return $eq;
    }

    public function listSupplies(): array
    {
        if (! $this->db->tableExists('ims_supplies')) {
            return [];
        }
        return $this->db->table('ims_supplies')->where('status', 'active')->orderBy('item_name', 'ASC')->get()->getResultArray();
    }

    public function addComponent(int $equipmentId, array $input, int $actorId): array
    {
        $name = trim((string) ($input['component_name'] ?? ''));
        if ($name === '') {
            throw new InvalidArgumentException('Component name is required.');
        }
        $record = [
            'equipment_id' => $equipmentId,
            'ticket_id' => ! empty($input['ticket_id']) ? (int) $input['ticket_id'] : null,
            'component_name' => mb_substr($name, 0, 160),
            'serial_number' => trim((string) ($input['serial_number'] ?? '')) ?: null,
            'action_type' => in_array($input['action_type'] ?? 'installed', ['installed', 'replaced', 'removed'], true) ? $input['action_type'] : 'installed',
            'cost' => (float) ($input['cost'] ?? 0),
            'installed_at' => gmdate('Y-m-d H:i:s'),
            'notes' => trim((string) ($input['notes'] ?? '')) ?: null,
            'created_by' => $actorId > 0 ? $actorId : null,
        ];
        $this->db->table('miso_asset_components')->insert($record);
        $record['id'] = (int) $this->db->insertID();
        return $record;
    }
}
