<?php

namespace App\Services\Ims;

use CodeIgniter\Database\BaseConnection;
use DomainException;
use InvalidArgumentException;
use Throwable;

class ImsService
{
    public const TDMS_ITE_REQUEST_TYPE = 'Repair and Maintenance - ITE';

    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    public function dashboard(): array
    {
        $now = gmdate('Y-m-d H:i:s');
        $today = gmdate('Y-m-d');
        $reqTable = $this->db->table('ims_service_requests');

        $totalRequests = (clone $reqTable)->countAllResults();
        $openRequests = $this->db->table('ims_service_requests')
            ->whereIn('status', ['pending', 'assigned', 'in_progress', 'waiting_parts'])
            ->countAllResults();
        $resolvedRequests = $this->db->table('ims_service_requests')
            ->whereIn('status', ['resolved', 'closed'])
            ->countAllResults();
        $overdueRequests = $this->db->table('ims_service_requests')
            ->whereIn('status', ['pending', 'assigned', 'in_progress', 'waiting_parts'])
            ->where('due_at <', $now)
            ->countAllResults();

        $totalEquipment = $this->db->table('ims_equipment')->where('status !=', 'archived')->countAllResults();
        $operationalEquipment = $this->db->table('ims_equipment')->where('status', 'operational')->countAllResults();
        $underRepairEquipment = $this->db->table('ims_equipment')->where('status', 'under_repair')->countAllResults();

        $activeSupplies = $this->db->table('ims_supplies')->where('status', 'active')->countAllResults();
        $lowStockSupplies = $this->db->table('ims_supplies')
            ->where('status', 'active')
            ->where('current_stock <= reorder_level', null, false)
            ->orderBy('current_stock', 'ASC')
            ->get()
            ->getResultArray();

        $dueMaintenance = $this->db->table('ims_preventive_maintenance pm')
            ->select('pm.*, e.asset_code, e.equipment_name, u.fullname AS technician_name')
            ->join('ims_equipment e', 'e.id = pm.equipment_id', 'left')
            ->join('users u', 'u.id = pm.technician_id', 'left')
            ->where('pm.status', 'scheduled')
            ->where('pm.scheduled_date <=', gmdate('Y-m-d', strtotime('+7 days')))
            ->orderBy('pm.scheduled_date', 'ASC')
            ->get()
            ->getResultArray();

        $workload = $this->db->table('ims_service_requests r')
            ->select("COALESCE(u.fullname, 'Unassigned') AS technician_name,
                SUM(CASE WHEN r.status IN ('pending','assigned','in_progress','waiting_parts') THEN 1 ELSE 0 END) AS open_count,
                SUM(CASE WHEN r.status IN ('resolved','closed') THEN 1 ELSE 0 END) AS resolved_count,
                COUNT(r.id) AS total_count", false)
            ->join('users u', 'u.id = r.assigned_technician_id', 'left')
            ->groupBy('r.assigned_technician_id, u.fullname')
            ->orderBy('open_count', 'DESC')
            ->get()
            ->getResultArray();

        $slaMet = $this->db->table('ims_service_requests')
            ->whereIn('status', ['resolved', 'closed'])
            ->where('resolved_at IS NOT NULL', null, false)
            ->where('(due_at IS NULL OR resolved_at <= due_at)', null, false)
            ->countAllResults();
        $slaRate = $resolvedRequests > 0 ? round(($slaMet / $resolvedRequests) * 100, 1) : 100.0;

        $recentRequests = $this->serviceRequests(10);

        return [
            'total_requests' => $totalRequests,
            'open_requests' => $openRequests,
            'resolved_requests' => $resolvedRequests,
            'overdue_requests' => $overdueRequests,
            'sla_rate' => $slaRate,
            'total_equipment' => $totalEquipment,
            'operational_equipment' => $operationalEquipment,
            'under_repair_equipment' => $underRepairEquipment,
            'active_supplies' => $activeSupplies,
            'low_stock_count' => count($lowStockSupplies),
            'low_stock_supplies' => $lowStockSupplies,
            'due_maintenance_count' => count($dueMaintenance),
            'due_maintenance' => $dueMaintenance,
            'workload' => $workload,
            'recent_requests' => $recentRequests,
            'today' => $today,
        ];
    }

    public function serviceRequests(int $limit = 500): array
    {
        $rows = $this->db->table('ims_service_requests r')
            ->select('r.*, e.asset_code, e.equipment_name, o.office_name, u.fullname AS technician_name')
            ->join('ims_equipment e', 'e.id = r.equipment_id', 'left')
            ->join('offices o', 'o.id = r.office_id', 'left')
            ->join('users u', 'u.id = r.assigned_technician_id', 'left')
            ->orderBy('r.created_at', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();

        if ($rows === []) {
            return [];
        }

        $ids = array_column($rows, 'id');
        $suppliesRows = $this->db->table('ims_service_request_supplies srs')
            ->select('srs.*, s.item_code, s.item_name, s.unit')
            ->join('ims_supplies s', 's.id = srs.supply_id', 'left')
            ->whereIn('srs.service_request_id', $ids)
            ->orderBy('srs.issued_at', 'DESC')
            ->get()
            ->getResultArray();

        $byReq = [];
        foreach ($suppliesRows as $sr) {
            $byReq[(int) $sr['service_request_id']][] = $sr;
        }
        foreach ($rows as &$row) {
            $row['issued_supplies'] = $byReq[(int) $row['id']] ?? [];
        }

        return $rows;
    }

    public function findRequestByTdmsId(int $tdmsTransactionId): ?array
    {
        return $this->db->table('ims_service_requests')
            ->where('tdms_transaction_id', $tdmsTransactionId)
            ->get()
            ->getRowArray() ?: null;
    }

    /**
     * Automatically creates an IMS service request when a TDMS transaction is
     * registered with request_type = 'Repair and Maintenance - ITE'.
     */
    public function createServiceRequestFromTdms(array $tdmsRow, int $actor): array
    {
        $tdmsId = (int) ($tdmsRow['id'] ?? 0);
        if ($tdmsId < 1) {
            throw new InvalidArgumentException('Valid TDMS transaction ID is required to route to IMS.');
        }

        $existing = $this->findRequestByTdmsId($tdmsId);
        if ($existing !== null) {
            return $existing;
        }

        $now = gmdate('Y-m-d H:i:s');
        $nextNumber = $this->nextSequenceNumber('ims_service_requests', 'IMS-');

        $payload = [
            'request_number' => $nextNumber,
            'tdms_transaction_id' => $tdmsId,
            'tdms_transaction_number' => (string) ($tdmsRow['transaction_number'] ?? ''),
            'requester_name' => (string) ($tdmsRow['citizen_name'] ?? ''),
            'requester_email' => $tdmsRow['citizen_email'] ?? null,
            'requester_mobile' => $tdmsRow['citizen_mobile'] ?? null,
            'office_id' => !empty($tdmsRow['office_id']) ? (int) $tdmsRow['office_id'] : null,
            'subject' => (string) ($tdmsRow['subject'] ?? ''),
            'description' => $tdmsRow['description'] ?? null,
            'priority' => in_array($tdmsRow['priority'] ?? 'normal', ['low', 'normal', 'high'], true) ? $tdmsRow['priority'] : 'normal',
            'status' => 'pending',
            'due_at' => $tdmsRow['due_at'] ?? null,
            'created_by' => $actor > 0 ? $actor : null,
            'created_at' => $now,
        ];

        $this->db->table('ims_service_requests')->insert($payload);
        $id = (int) $this->db->insertID();

        $this->audit($actor, 'service_request.routed_from_tdms', 'service_request', $id, [
            'request_number' => $nextNumber,
            'tdms_transaction_id' => $tdmsId,
            'tdms_transaction_number' => $payload['tdms_transaction_number'],
        ]);

        return $this->db->table('ims_service_requests')->where('id', $id)->get()->getRowArray();
    }

    public function assignRequest(int $id, array $data, int $actor): void
    {
        $request = $this->db->table('ims_service_requests')->where('id', $id)->get()->getRowArray();
        if (!$request) {
            throw new InvalidArgumentException('Service request not found.');
        }

        $techId = (int) ($data['assigned_technician_id'] ?? 0);
        if ($techId > 0 && $this->db->table('users')->where('id', $techId)->countAllResults() !== 1) {
            throw new InvalidArgumentException('Selected technician account does not exist.');
        }

        $equipId = (int) ($data['equipment_id'] ?? 0);
        if ($equipId > 0 && $this->db->table('ims_equipment')->where('id', $equipId)->countAllResults() !== 1) {
            throw new InvalidArgumentException('Selected IT equipment does not exist.');
        }

        $now = gmdate('Y-m-d H:i:s');
        $newStatus = $request['status'] === 'pending' && $techId > 0 ? 'assigned' : $request['status'];

        $this->db->transBegin();
        try {
            $this->db->table('ims_service_requests')->where('id', $id)->update([
                'assigned_technician_id' => $techId ?: null,
                'equipment_id' => $equipId ?: null,
                'status' => $newStatus,
                'updated_at' => $now,
            ]);

            if ($equipId > 0 && in_array($newStatus, ['assigned', 'in_progress', 'waiting_parts'], true)) {
                $this->db->table('ims_equipment')->where('id', $equipId)->update([
                    'status' => 'under_repair',
                    'updated_at' => $now,
                ]);
            }

            $this->syncStatusToTdms((int) $request['tdms_transaction_id'], $newStatus, 'Assigned in IMS module.', $actor, $now);
            $this->audit($actor, 'service_request.assigned', 'service_request', $id, [
                'technician_id' => $techId ?: null,
                'equipment_id' => $equipId ?: null,
                'status' => $newStatus,
            ]);

            if (!$this->db->transStatus()) {
                throw new DomainException('Unable to assign service request.');
            }
            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function updateRequestStatus(int $id, array $data, int $actor): void
    {
        $request = $this->db->table('ims_service_requests')->where('id', $id)->get()->getRowArray();
        if (!$request) {
            throw new InvalidArgumentException('Service request not found.');
        }

        $status = trim((string) ($data['status'] ?? ''));
        $allowed = ['pending', 'assigned', 'in_progress', 'waiting_parts', 'resolved', 'closed', 'cancelled'];
        if (!in_array($status, $allowed, true)) {
            throw new InvalidArgumentException('Invalid service request status.');
        }

        $diagnosis = trim((string) ($data['diagnosis'] ?? ($request['diagnosis'] ?? '')));
        $resolution = trim((string) ($data['resolution_notes'] ?? ($request['resolution_notes'] ?? '')));
        $now = gmdate('Y-m-d H:i:s');

        $update = [
            'status' => $status,
            'diagnosis' => $diagnosis !== '' ? $diagnosis : null,
            'resolution_notes' => $resolution !== '' ? $resolution : null,
            'updated_at' => $now,
        ];
        if ($status === 'in_progress' && empty($request['started_at'])) {
            $update['started_at'] = $now;
        }
        if ($status === 'resolved' && empty($request['resolved_at'])) {
            $update['resolved_at'] = $now;
        }
        if ($status === 'closed') {
            if (empty($request['resolved_at'])) {
                $update['resolved_at'] = $now;
            }
            $update['closed_at'] = $now;
        }

        $this->db->transBegin();
        try {
            $this->db->table('ims_service_requests')->where('id', $id)->update($update);

            if (!empty($request['equipment_id'])) {
                if (in_array($status, ['resolved', 'closed', 'cancelled'], true)) {
                    $this->db->table('ims_equipment')->where('id', (int) $request['equipment_id'])->update([
                        'status' => 'operational',
                        'updated_at' => $now,
                    ]);
                } elseif (in_array($status, ['in_progress', 'waiting_parts'], true)) {
                    $this->db->table('ims_equipment')->where('id', (int) $request['equipment_id'])->update([
                        'status' => 'under_repair',
                        'updated_at' => $now,
                    ]);
                }
            }

            $remarks = 'IMS status updated to ' . ucwords(str_replace('_', ' ', $status)) . '.';
            if ($resolution !== '') {
                $remarks .= ' Resolution: ' . mb_substr($resolution, 0, 200);
            }
            $this->syncStatusToTdms((int) $request['tdms_transaction_id'], $status, $remarks, $actor, $now);
            $this->audit($actor, 'service_request.status_updated', 'service_request', $id, [
                'status' => $status,
            ]);

            if (!$this->db->transStatus()) {
                throw new DomainException('Unable to update service request status.');
            }
            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function issueSupplyToRequest(int $requestId, array $data, int $actor): void
    {
        $request = $this->db->table('ims_service_requests')->where('id', $requestId)->get()->getRowArray();
        if (!$request) {
            throw new InvalidArgumentException('Service request not found.');
        }
        if (in_array($request['status'], ['closed', 'cancelled'], true)) {
            throw new InvalidArgumentException('Cannot issue supplies to a closed or cancelled service request.');
        }

        $supplyId = (int) ($data['supply_id'] ?? 0);
        $qty = (int) ($data['quantity'] ?? 0);
        $notes = trim((string) ($data['notes'] ?? ''));
        if ($supplyId < 1 || $qty < 1) {
            throw new InvalidArgumentException('Choose an IT supply item and enter a positive quantity.');
        }

        $now = gmdate('Y-m-d H:i:s');
        $this->db->transBegin();
        try {
            $supply = $this->db->table('ims_supplies')->where(['id' => $supplyId, 'status' => 'active'])->get()->getRowArray();
            if (!$supply) {
                throw new InvalidArgumentException('Selected IT supply item is not active or not found.');
            }
            if ((int) $supply['current_stock'] < $qty) {
                throw new InvalidArgumentException('Insufficient stock for ' . $supply['item_name'] . ' (Available: ' . (int) $supply['current_stock'] . ').');
            }

            $newBalance = (int) $supply['current_stock'] - $qty;
            $unitCost = (float) $supply['unit_cost'];
            $totalCost = round($unitCost * $qty, 2);

            $this->db->table('ims_supplies')->where('id', $supplyId)->update([
                'current_stock' => $newBalance,
                'updated_at' => $now,
            ]);

            $this->db->table('ims_service_request_supplies')->insert([
                'service_request_id' => $requestId,
                'supply_id' => $supplyId,
                'quantity' => $qty,
                'unit_cost' => number_format($unitCost, 2, '.', ''),
                'total_cost' => number_format($totalCost, 2, '.', ''),
                'issued_by' => $actor > 0 ? $actor : null,
                'issued_at' => $now,
                'notes' => $notes !== '' ? mb_substr($notes, 0, 240) : null,
            ]);

            $this->db->table('ims_supply_movements')->insert([
                'supply_id' => $supplyId,
                'movement_type' => 'stock_out',
                'quantity' => $qty,
                'unit_cost' => number_format($unitCost, 2, '.', ''),
                'balance_after' => $newBalance,
                'service_request_id' => $requestId,
                'reference_note' => 'Issued to ' . $request['request_number'] . ($notes !== '' ? ': ' . $notes : ''),
                'actor_id' => $actor > 0 ? $actor : null,
                'created_at' => $now,
            ]);

            $this->audit($actor, 'service_request.supply_issued', 'service_request', $requestId, [
                'supply_id' => $supplyId,
                'quantity' => $qty,
                'balance_after' => $newBalance,
            ]);

            if (!$this->db->transStatus()) {
                throw new DomainException('Unable to issue IT supply to service request.');
            }
            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function getJobOrderData(int $id): ?array
    {
        $request = $this->db->table('ims_service_requests r')
            ->select('r.*, e.asset_code, e.equipment_name, e.brand, e.model, e.serial_number, o.office_name, u.fullname AS technician_name')
            ->join('ims_equipment e', 'e.id = r.equipment_id', 'left')
            ->join('offices o', 'o.id = r.office_id', 'left')
            ->join('users u', 'u.id = r.assigned_technician_id', 'left')
            ->where('r.id', $id)
            ->get()
            ->getRowArray();
        if (!$request) {
            return null;
        }

        $supplies = $this->db->table('ims_service_request_supplies srs')
            ->select('srs.*, s.item_code, s.item_name, s.unit, u.fullname AS issued_by_name')
            ->join('ims_supplies s', 's.id = srs.supply_id', 'left')
            ->join('users u', 'u.id = srs.issued_by', 'left')
            ->where('srs.service_request_id', $id)
            ->orderBy('srs.issued_at', 'ASC')
            ->get()
            ->getResultArray();

        $totalPartsCost = array_reduce($supplies, static fn ($carry, $row) => $carry + (float) $row['total_cost'], 0.0);

        return [
            'request' => $request,
            'supplies' => $supplies,
            'total_parts_cost' => $totalPartsCost,
        ];
    }

    public function equipmentList(bool $includeArchived = false): array
    {
        $builder = $this->db->table('ims_equipment e')
            ->select('e.*, o.office_name, u.fullname AS assigned_user_name')
            ->join('offices o', 'o.id = e.office_id', 'left')
            ->join('users u', 'u.id = e.assigned_to_user_id', 'left')
            ->orderBy('e.created_at', 'DESC');
        if (!$includeArchived) {
            $builder->where('e.status !=', 'archived');
        }
        return $builder->get()->getResultArray();
    }

    public function equipmentAssignments(int $limit = 300): array
    {
        return $this->db->table('ims_equipment_assignments a')
            ->select('a.*, e.asset_code, e.equipment_name, o.office_name, u.fullname AS assigned_by_name')
            ->join('ims_equipment e', 'e.id = a.equipment_id', 'left')
            ->join('offices o', 'o.id = a.office_id', 'left')
            ->join('users u', 'u.id = a.assigned_by', 'left')
            ->orderBy('a.assigned_at', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }

    public function saveEquipment(int $id, array $data, int $actor): int
    {
        $name = trim((string) ($data['equipment_name'] ?? ''));
        $category = trim((string) ($data['category'] ?? 'Desktop'));
        if ($name === '' || mb_strlen($name) > 180) {
            throw new InvalidArgumentException('Enter an equipment name (up to 180 characters).');
        }

        $now = gmdate('Y-m-d H:i:s');
        $assetCode = trim((string) ($data['asset_code'] ?? ''));
        if ($assetCode === '' && $id < 1) {
            $assetCode = $this->nextSequenceNumber('ims_equipment', 'ITE-');
        }
        if ($assetCode === '') {
            throw new InvalidArgumentException('Asset code is required.');
        }

        $dup = $this->db->table('ims_equipment')->where('asset_code', $assetCode);
        if ($id > 0) {
            $dup->where('id !=', $id);
        }
        if ($dup->countAllResults() > 0) {
            throw new InvalidArgumentException('Asset code "' . $assetCode . '" already exists.');
        }

        $interval = max(7, (int) ($data['maintenance_interval_days'] ?? 90));
        $status = trim((string) ($data['status'] ?? 'operational'));
        if (!in_array($status, ['operational', 'under_repair', 'for_disposal', 'retired', 'archived'], true)) {
            $status = 'operational';
        }
        $condition = trim((string) ($data['condition_status'] ?? 'good'));
        if (!in_array($condition, ['good', 'fair', 'poor', 'defective'], true)) {
            $condition = 'good';
        }

        $payload = [
            'asset_code' => $assetCode,
            'property_number' => trim((string) ($data['property_number'] ?? '')) ?: null,
            'serial_number' => trim((string) ($data['serial_number'] ?? '')) ?: null,
            'equipment_name' => $name,
            'category' => $category ?: 'Other',
            'brand' => trim((string) ($data['brand'] ?? '')) ?: null,
            'model' => trim((string) ($data['model'] ?? '')) ?: null,
            'specifications' => trim((string) ($data['specifications'] ?? '')) ?: null,
            'purchase_date' => trim((string) ($data['purchase_date'] ?? '')) ?: null,
            'purchase_cost' => number_format(max(0, (float) ($data['purchase_cost'] ?? 0)), 2, '.', ''),
            'warranty_expiry' => trim((string) ($data['warranty_expiry'] ?? '')) ?: null,
            'office_id' => (int) ($data['office_id'] ?? 0) ?: null,
            'status' => $status,
            'condition_status' => $condition,
            'maintenance_interval_days' => $interval,
            'next_maintenance_at' => trim((string) ($data['next_maintenance_at'] ?? '')) ?: gmdate('Y-m-d', strtotime('+' . $interval . ' days')),
            'remarks' => trim((string) ($data['remarks'] ?? '')) ?: null,
            'updated_at' => $now,
        ];

        if ($id > 0) {
            $this->db->table('ims_equipment')->where('id', $id)->update($payload);
            $this->audit($actor, 'equipment.updated', 'equipment', $id, ['asset_code' => $assetCode]);
            return $id;
        }

        $payload['created_by'] = $actor > 0 ? $actor : null;
        $payload['created_at'] = $now;
        $this->db->table('ims_equipment')->insert($payload);
        $newId = (int) $this->db->insertID();
        $this->audit($actor, 'equipment.created', 'equipment', $newId, ['asset_code' => $assetCode]);
        return $newId;
    }

    public function assignEquipment(int $equipmentId, array $data, int $actor): void
    {
        $equipment = $this->db->table('ims_equipment')->where('id', $equipmentId)->get()->getRowArray();
        if (!$equipment) {
            throw new InvalidArgumentException('Equipment not found.');
        }

        $officeId = (int) ($data['office_id'] ?? 0) ?: null;
        $userId = (int) ($data['assigned_to_user_id'] ?? 0) ?: null;
        $assigneeName = trim((string) ($data['assigned_to_name'] ?? ''));
        if ($userId && $assigneeName === '') {
            $user = $this->db->table('users')->select('fullname')->where('id', $userId)->get()->getRowArray();
            $assigneeName = (string) ($user['fullname'] ?? '');
        }
        if ($assigneeName === '') {
            throw new InvalidArgumentException('Specify an accountable person or staff member.');
        }

        $now = gmdate('Y-m-d H:i:s');
        $this->db->transBegin();
        try {
            $this->db->table('ims_equipment_assignments')
                ->where('equipment_id', $equipmentId)
                ->where('returned_at IS NULL', null, false)
                ->update(['returned_at' => $now, 'return_condition' => 'reassigned']);

            $this->db->table('ims_equipment_assignments')->insert([
                'equipment_id' => $equipmentId,
                'office_id' => $officeId,
                'assigned_to_user_id' => $userId,
                'assigned_to_name' => $assigneeName,
                'assigned_by' => $actor > 0 ? $actor : null,
                'assigned_at' => $now,
                'remarks' => trim((string) ($data['remarks'] ?? '')) ?: null,
            ]);

            $this->db->table('ims_equipment')->where('id', $equipmentId)->update([
                'office_id' => $officeId,
                'assigned_to_user_id' => $userId,
                'assigned_to_name' => $assigneeName,
                'updated_at' => $now,
            ]);

            $this->audit($actor, 'equipment.assigned', 'equipment', $equipmentId, ['assigned_to' => $assigneeName]);
            if (!$this->db->transStatus()) {
                throw new DomainException('Unable to assign equipment.');
            }
            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function returnEquipment(int $equipmentId, array $data, int $actor): void
    {
        $equipment = $this->db->table('ims_equipment')->where('id', $equipmentId)->get()->getRowArray();
        if (!$equipment) {
            throw new InvalidArgumentException('Equipment not found.');
        }

        $now = gmdate('Y-m-d H:i:s');
        $condition = trim((string) ($data['return_condition'] ?? 'good'));
        $this->db->transBegin();
        try {
            $this->db->table('ims_equipment_assignments')
                ->where('equipment_id', $equipmentId)
                ->where('returned_at IS NULL', null, false)
                ->update([
                    'returned_at' => $now,
                    'return_condition' => $condition,
                    'remarks' => trim((string) ($data['remarks'] ?? '')) ?: null,
                ]);

            $this->db->table('ims_equipment')->where('id', $equipmentId)->update([
                'assigned_to_user_id' => null,
                'assigned_to_name' => null,
                'condition_status' => in_array($condition, ['good', 'fair', 'poor', 'defective'], true) ? $condition : $equipment['condition_status'],
                'updated_at' => $now,
            ]);

            $this->audit($actor, 'equipment.returned', 'equipment', $equipmentId, ['return_condition' => $condition]);
            if (!$this->db->transStatus()) {
                throw new DomainException('Unable to record equipment return.');
            }
            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function archiveEquipment(int $equipmentId, int $actor): void
    {
        $this->db->table('ims_equipment')->where('id', $equipmentId)->update([
            'status' => 'archived',
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ]);
        $this->audit($actor, 'equipment.archived', 'equipment', $equipmentId, []);
    }

    public function suppliesList(bool $activeOnly = false): array
    {
        $builder = $this->db->table('ims_supplies')->orderBy('item_name', 'ASC');
        if ($activeOnly) {
            $builder->where('status', 'active');
        } else {
            $builder->where('status !=', 'archived');
        }
        return $builder->get()->getResultArray();
    }

    public function supplyMovements(int $limit = 300): array
    {
        return $this->db->table('ims_supply_movements m')
            ->select('m.*, s.item_code, s.item_name, s.unit, r.request_number, u.fullname AS actor_name')
            ->join('ims_supplies s', 's.id = m.supply_id', 'left')
            ->join('ims_service_requests r', 'r.id = m.service_request_id', 'left')
            ->join('users u', 'u.id = m.actor_id', 'left')
            ->orderBy('m.created_at', 'DESC')
            ->limit($limit)
            ->get()
            ->getResultArray();
    }

    public function saveSupply(int $id, array $data, int $actor): int
    {
        $name = trim((string) ($data['item_name'] ?? ''));
        if ($name === '' || mb_strlen($name) > 180) {
            throw new InvalidArgumentException('Enter an IT supply item name.');
        }

        $now = gmdate('Y-m-d H:i:s');
        $itemCode = trim((string) ($data['item_code'] ?? ''));
        if ($itemCode === '' && $id < 1) {
            $itemCode = $this->nextSequenceNumber('ims_supplies', 'ITS-');
        }
        if ($itemCode === '') {
            throw new InvalidArgumentException('Item code is required.');
        }

        $dup = $this->db->table('ims_supplies')->where('item_code', $itemCode);
        if ($id > 0) {
            $dup->where('id !=', $id);
        }
        if ($dup->countAllResults() > 0) {
            throw new InvalidArgumentException('Item code "' . $itemCode . '" already exists.');
        }

        $reorder = max(0, (int) ($data['reorder_level'] ?? 5));
        $unitCost = max(0, (float) ($data['unit_cost'] ?? 0));
        $payload = [
            'item_code' => $itemCode,
            'item_name' => $name,
            'category' => trim((string) ($data['category'] ?? 'Other')) ?: 'Other',
            'unit' => trim((string) ($data['unit'] ?? 'pcs')) ?: 'pcs',
            'reorder_level' => $reorder,
            'unit_cost' => number_format($unitCost, 2, '.', ''),
            'location' => trim((string) ($data['location'] ?? '')) ?: null,
            'supplier_name' => trim((string) ($data['supplier_name'] ?? '')) ?: null,
            'remarks' => trim((string) ($data['remarks'] ?? '')) ?: null,
            'updated_at' => $now,
        ];

        if ($id > 0) {
            $this->db->table('ims_supplies')->where('id', $id)->update($payload);
            $this->audit($actor, 'supply.updated', 'supply', $id, ['item_code' => $itemCode]);
            return $id;
        }

        $initialStock = max(0, (int) ($data['current_stock'] ?? 0));
        $payload['current_stock'] = $initialStock;
        $payload['status'] = 'active';
        $payload['created_by'] = $actor > 0 ? $actor : null;
        $payload['created_at'] = $now;

        $this->db->transBegin();
        try {
            $this->db->table('ims_supplies')->insert($payload);
            $newId = (int) $this->db->insertID();
            if ($initialStock > 0) {
                $this->db->table('ims_supply_movements')->insert([
                    'supply_id' => $newId,
                    'movement_type' => 'stock_in',
                    'quantity' => $initialStock,
                    'unit_cost' => number_format($unitCost, 2, '.', ''),
                    'balance_after' => $initialStock,
                    'reference_note' => 'Initial stock balance',
                    'actor_id' => $actor > 0 ? $actor : null,
                    'created_at' => $now,
                ]);
            }
            $this->audit($actor, 'supply.created', 'supply', $newId, ['item_code' => $itemCode, 'initial_stock' => $initialStock]);
            if (!$this->db->transStatus()) {
                throw new DomainException('Unable to save IT supply item.');
            }
            $this->db->transCommit();
            return $newId;
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function adjustSupplyStock(int $supplyId, array $data, int $actor): void
    {
        $type = trim((string) ($data['movement_type'] ?? 'stock_in'));
        if (!in_array($type, ['stock_in', 'stock_out', 'adjustment', 'return'], true)) {
            throw new InvalidArgumentException('Invalid stock movement type.');
        }

        $qty = (int) ($data['quantity'] ?? 0);
        if ($qty < 1) {
            throw new InvalidArgumentException('Quantity must be at least 1.');
        }

        $note = trim((string) ($data['reference_note'] ?? ''));
        $now = gmdate('Y-m-d H:i:s');

        $this->db->transBegin();
        try {
            $supply = $this->db->table('ims_supplies')->where('id', $supplyId)->get()->getRowArray();
            if (!$supply) {
                throw new InvalidArgumentException('Supply item not found.');
            }

            $current = (int) $supply['current_stock'];
            if ($type === 'stock_in' || $type === 'return') {
                $newBalance = $current + $qty;
            } elseif ($type === 'stock_out') {
                if ($current < $qty) {
                    throw new InvalidArgumentException('Insufficient stock (Available: ' . $current . ').');
                }
                $newBalance = $current - $qty;
            } else {
                // adjustment sets absolute stock level or adjusts; here we treat quantity as absolute new balance
                $newBalance = $qty;
            }

            $unitCost = isset($data['unit_cost']) && $data['unit_cost'] !== ''
                ? max(0, (float) $data['unit_cost'])
                : (float) $supply['unit_cost'];

            $this->db->table('ims_supplies')->where('id', $supplyId)->update([
                'current_stock' => $newBalance,
                'unit_cost' => number_format($unitCost, 2, '.', ''),
                'updated_at' => $now,
            ]);

            $this->db->table('ims_supply_movements')->insert([
                'supply_id' => $supplyId,
                'movement_type' => $type,
                'quantity' => $qty,
                'unit_cost' => number_format($unitCost, 2, '.', ''),
                'balance_after' => $newBalance,
                'reference_note' => $note !== '' ? mb_substr($note, 0, 240) : ucwords(str_replace('_', ' ', $type)),
                'actor_id' => $actor > 0 ? $actor : null,
                'created_at' => $now,
            ]);

            $this->audit($actor, 'supply.stock_' . $type, 'supply', $supplyId, [
                'quantity' => $qty,
                'balance_after' => $newBalance,
            ]);

            if (!$this->db->transStatus()) {
                throw new DomainException('Unable to update stock balance.');
            }
            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function archiveSupply(int $supplyId, int $actor): void
    {
        $this->db->table('ims_supplies')->where('id', $supplyId)->update([
            'status' => 'archived',
            'updated_at' => gmdate('Y-m-d H:i:s'),
        ]);
        $this->audit($actor, 'supply.archived', 'supply', $supplyId, []);
    }

    public function maintenanceSchedules(): array
    {
        return $this->db->table('ims_preventive_maintenance pm')
            ->select('pm.*, e.asset_code, e.equipment_name, u.fullname AS technician_name')
            ->join('ims_equipment e', 'e.id = pm.equipment_id', 'left')
            ->join('users u', 'u.id = pm.technician_id', 'left')
            ->orderBy('pm.scheduled_date', 'ASC')
            ->get()
            ->getResultArray();
    }

    public function saveMaintenance(int $id, array $data, int $actor): int
    {
        $equipmentId = (int) ($data['equipment_id'] ?? 0);
        $title = trim((string) ($data['title'] ?? ''));
        $scheduledDate = trim((string) ($data['scheduled_date'] ?? ''));
        if ($equipmentId < 1 || $title === '' || $scheduledDate === '') {
            throw new InvalidArgumentException('Select equipment, enter a title, and choose a scheduled date.');
        }

        $now = gmdate('Y-m-d H:i:s');
        $payload = [
            'equipment_id' => $equipmentId,
            'title' => mb_substr($title, 0, 180),
            'maintenance_type' => trim((string) ($data['maintenance_type'] ?? 'Routine Inspection')) ?: 'Routine Inspection',
            'scheduled_date' => $scheduledDate,
            'technician_id' => (int) ($data['technician_id'] ?? 0) ?: null,
            'checklist_notes' => trim((string) ($data['checklist_notes'] ?? '')) ?: null,
            'updated_at' => $now,
        ];

        if ($id > 0) {
            $this->db->table('ims_preventive_maintenance')->where('id', $id)->update($payload);
            $this->audit($actor, 'maintenance.updated', 'maintenance', $id, []);
            return $id;
        }

        $code = $this->nextSequenceNumber('ims_preventive_maintenance', 'PM-');
        $payload['schedule_code'] = $code;
        $payload['status'] = 'scheduled';
        $payload['created_by'] = $actor > 0 ? $actor : null;
        $payload['created_at'] = $now;
        $this->db->table('ims_preventive_maintenance')->insert($payload);
        $newId = (int) $this->db->insertID();
        $this->audit($actor, 'maintenance.scheduled', 'maintenance', $newId, ['schedule_code' => $code]);
        return $newId;
    }

    public function completeMaintenance(int $id, array $data, int $actor): void
    {
        $pm = $this->db->table('ims_preventive_maintenance')->where('id', $id)->get()->getRowArray();
        if (!$pm) {
            throw new InvalidArgumentException('Preventive maintenance schedule not found.');
        }

        $now = gmdate('Y-m-d H:i:s');
        $completedDate = trim((string) ($data['completed_date'] ?? gmdate('Y-m-d'))) ?: gmdate('Y-m-d');
        $findings = trim((string) ($data['findings'] ?? ''));

        $this->db->transBegin();
        try {
            $equipment = $this->db->table('ims_equipment')->where('id', (int) $pm['equipment_id'])->get()->getRowArray();
            $interval = max(7, (int) ($equipment['maintenance_interval_days'] ?? 90));
            $nextDue = trim((string) ($data['next_due_date'] ?? '')) ?: gmdate('Y-m-d', strtotime($completedDate . ' +' . $interval . ' days'));

            $this->db->table('ims_preventive_maintenance')->where('id', $id)->update([
                'status' => 'completed',
                'completed_date' => $completedDate,
                'findings' => $findings !== '' ? $findings : null,
                'next_due_date' => $nextDue,
                'updated_at' => $now,
            ]);

            if ($equipment) {
                $this->db->table('ims_equipment')->where('id', (int) $equipment['id'])->update([
                    'last_maintenance_at' => $now,
                    'next_maintenance_at' => $nextDue,
                    'updated_at' => $now,
                ]);
            }

            if (!empty($data['schedule_next'])) {
                $this->db->table('ims_preventive_maintenance')->insert([
                    'schedule_code' => $this->nextSequenceNumber('ims_preventive_maintenance', 'PM-'),
                    'equipment_id' => (int) $pm['equipment_id'],
                    'title' => $pm['title'],
                    'maintenance_type' => $pm['maintenance_type'],
                    'scheduled_date' => $nextDue,
                    'technician_id' => $pm['technician_id'],
                    'checklist_notes' => $pm['checklist_notes'],
                    'status' => 'scheduled',
                    'created_by' => $actor > 0 ? $actor : null,
                    'created_at' => $now,
                ]);
            }

            $this->audit($actor, 'maintenance.completed', 'maintenance', $id, ['next_due_date' => $nextDue]);
            if (!$this->db->transStatus()) {
                throw new DomainException('Unable to complete preventive maintenance.');
            }
            $this->db->transCommit();
        } catch (Throwable $e) {
            $this->db->transRollback();
            throw $e;
        }
    }

    public function offices(): array
    {
        return $this->db->table('offices')->where('status', 'active')->orderBy('office_name')->get()->getResultArray();
    }

    public function users(): array
    {
        return $this->db->table('users')->select('id, fullname, username')->orderBy('fullname')->get()->getResultArray();
    }

    private function syncStatusToTdms(int $tdmsId, string $imsStatus, string $remarks, int $actor, string $now): void
    {
        if ($tdmsId < 1 || !$this->db->tableExists('tdms_transactions')) {
            return;
        }

        $tdmsStatus = match ($imsStatus) {
            'pending' => 'received',
            'assigned', 'in_progress', 'waiting_parts' => 'in_progress',
            'resolved', 'closed' => 'completed',
            'cancelled' => 'cancelled',
            default => 'in_progress',
        };

        $this->db->table('tdms_transactions')->where('id', $tdmsId)->update([
            'status' => $tdmsStatus,
            'updated_at' => $now,
        ]);

        if ($this->db->tableExists('tdms_transaction_history')) {
            $this->db->table('tdms_transaction_history')->insert([
                'transaction_id' => $tdmsId,
                'status' => $tdmsStatus,
                'remarks' => $remarks,
                'actor_id' => $actor > 0 ? $actor : null,
                'created_at' => $now,
            ]);
        }
    }

    private function nextSequenceNumber(string $table, string $prefix): string
    {
        $row = $this->db->table($table)->select('MAX(id) AS max_id')->get()->getRowArray();
        $next = ((int) ($row['max_id'] ?? 0)) + 1;
        return $prefix . str_pad((string) $next, 6, '0', STR_PAD_LEFT);
    }

    private function audit(int $actor, string $action, string $subjectType, int $subjectId, array $details): void
    {
        $this->db->table('ims_audit_logs')->insert([
            'actor_id' => $actor > 0 ? $actor : null,
            'action' => $action,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'details_json' => json_encode($details, JSON_UNESCAPED_SLASHES),
            'created_at' => gmdate('Y-m-d H:i:s'),
        ]);
    }
}
