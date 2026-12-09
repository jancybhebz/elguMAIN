<?php

namespace App\Models;

use CodeIgniter\Model;

class HrSystemModel extends Model
{
    private const EMPLOYEE_TABLES = ['tblemppersonal', 'tblempposition', 'tblposition', 'tblappointment'];

    public function hasEmployeeSchema(): bool
    {
        foreach (self::EMPLOYEE_TABLES as $table) {
            if (! $this->db->tableExists($table)) {
                return false;
            }
        }

        return true;
    }

    /**
     * @param int|list<int> $roleId
     */
    public function roleHasPermission(int|array $roleId, string $permission): bool
    {
        $roleIds = array_values(array_unique(array_filter(
            array_map('intval', is_array($roleId) ? $roleId : [$roleId]),
            static fn (int $id): bool => $id > 0
        )));
        if ($roleIds === [] || $permission === '' || ! $this->db->tableExists('hr_system_permissions') || ! $this->db->tableExists('hr_system_role_permissions')) {
            return false;
        }

        return $this->db->table('hr_system_role_permissions rp')
            ->join('hr_system_permissions p', 'p.id = rp.permission_id')
            ->whereIn('rp.role_id', $roleIds)
            ->where('p.permission_code', $permission)
            ->countAllResults() > 0;
    }

    public function getSummary(): array
    {
        if (! $this->hasEmployeeSchema()) {
            return ['total' => 0, 'active' => 0, 'other' => 0];
        }

        $row = $this->db->table('tblemppersonal p')
            ->select('COUNT(DISTINCT p.empNumber) AS total, COUNT(DISTINCT CASE WHEN ep.statusOfAppointment = "In-Service" THEN p.empNumber END) AS active', false)
            ->join('tblempposition ep', 'ep.empNumber = p.empNumber', 'left')
            ->get()->getRowArray() ?? [];

        return [
            'total' => (int) ($row['total'] ?? 0),
            'active' => (int) ($row['active'] ?? 0),
            'other' => max(0, (int) ($row['total'] ?? 0) - (int) ($row['active'] ?? 0)),
        ];
    }

    public function getEmployees(string $search = '', string $status = 'active', string $department = ''): array
    {
        if (! $this->hasEmployeeSchema()) {
            return [];
        }

        $builder = $this->employeeQuery();
        if ($search !== '') {
            $builder->groupStart()
                ->like('p.empNumber', $search)->orLike('p.surname', $search)
                ->orLike('p.firstname', $search)->orLike('p.middlename', $search)
                ->orLike('pos.positionDesc', $search)->groupEnd();
        }
        if ($status === 'active') {
            $builder->where('ep.statusOfAppointment', 'In-Service');
        } elseif ($status !== 'all' && $status !== '') {
            $builder->where('ep.statusOfAppointment', $status);
        }
        $employees = $builder->orderBy('p.surname', 'ASC')->orderBy('p.firstname', 'ASC')->get()->getResultArray();
        $offices = $this->departmentOfficeNames();
        foreach ($employees as &$employee) {
            $employee['department'] = $this->resolveDepartmentOffice($employee, $offices);
        }
        unset($employee);

        return $department === '' ? $employees : array_values(array_filter($employees, static fn (array $employee): bool => $employee['department'] === $department));
    }

    public function getEmployeesPage(string $afterEmployeeNumber = '', int $limit = 50): array
    {
        if (! $this->hasEmployeeSchema()) return [];
        $builder = $this->employeeQuery();
        if ($afterEmployeeNumber !== '') $builder->where('p.empNumber >', $afterEmployeeNumber);
        return $builder->orderBy('p.empNumber', 'ASC')->limit(max(1, min(100, $limit)))->get()->getResultArray();
    }

    public function getEmployee(string $employeeNumber): ?array
    {
        if (! $this->hasEmployeeSchema()) {
            return null;
        }

        $employee = $this->employeeQuery()->where('p.empNumber', $employeeNumber)->get()->getRowArray();
        if ($employee !== null) {
            $employee['department'] = $this->resolveDepartmentOffice($employee, $this->departmentOfficeNames());
        }
        return $employee;
    }

    public function getDepartments(): array
    {
        $names = $this->departmentOfficeNames();
        $names[] = 'Office of the Mayor';
        $names = array_values(array_unique($names));
        sort($names, SORT_NATURAL | SORT_FLAG_CASE);
        return array_map(static fn (string $name): array => ['code' => $name], $names);
    }

    private function departmentOfficeNames(): array
    {
        if (! $this->db->tableExists('offices')) {
            return [];
        }
        return array_column($this->db->table('offices')->select('office_name')->where('status', 'active')->orderBy('office_name')->get()->getResultArray(), 'office_name');
    }

    private function resolveDepartmentOffice(array $employee, array $offices): string
    {
        $lookup = [];
        foreach ($offices as $office) {
            $lookup[mb_strtolower(trim($office))] = $office;
        }
        foreach (['group5', 'officeCode'] as $field) {
            $legacyValue = mb_strtolower(trim((string) ($employee[$field] ?? '')));
            if ($legacyValue !== '' && isset($lookup[$legacyValue])) {
                return $lookup[$legacyValue];
            }
        }
        return $lookup[mb_strtolower('Office of the Mayor')] ?? 'Office of the Mayor';
    }

    public function findEmployeeForAccount(string $email): ?array
    {
        if ($email === '' || ! $this->db->tableExists('tblemppersonal')) {
            return null;
        }

        $matches = $this->db->table('tblemppersonal')
            ->where('LOWER(email)', strtolower(trim($email)), false)
            ->get(2)->getResultArray();

        return count($matches) === 1 ? $matches[0] : null;
    }

    public function getEmployeeRequests(string $employeeNumber): array
    {
        if ($employeeNumber === '' || ! $this->db->tableExists('tblemprequest')) {
            return [];
        }

        return $this->db->table('tblemprequest')
            ->where('empNumber', $employeeNumber)
            ->where('requestCode', 'WA')
            ->orderBy('requestDate', 'DESC')
            ->orderBy('requestID', 'DESC')
            ->get()->getResultArray();
    }

    public function getEmployeeRequest(int $requestId, string $employeeNumber): ?array
    {
        if ($requestId < 1 || $employeeNumber === '' || ! $this->db->tableExists('tblemprequest')) {
            return null;
        }

        return $this->db->table('tblemprequest')
            ->where('requestID', $requestId)
            ->where('empNumber', $employeeNumber)
            ->where('requestCode', 'WA')
            ->get()->getRowArray();
    }

    public function submitWorkAuthorityRequest(string $employeeNumber, array $details): int
    {
        $data = [
            'requestDetails' => implode(';', [
                $details['date_from'], $details['date_to'], $details['time_from'], $details['time_to'],
                $details['location'], $details['output'], $details['purpose'], $details['remarks'],
            ]),
            'requestDate' => date('Y-m-d'),
            'requestStatus' => 'Filed Request',
            'requestCode' => 'WA',
            'empNumber' => $employeeNumber,
        ];
        $flow = $this->findActiveRequestFlow('WA') ?? $this->findActiveRequestFlow('Leave');
        if ($flow !== null && in_array('requestflowid', $this->db->getFieldNames('tblemprequest'), true)) {
            $data['requestflowid'] = (int) $flow['reqID'];
        }

        $this->db->transException(true)->transStart();
        $this->db->table('tblemprequest')->insert($data);
        $requestId = (int) $this->db->insertID();

        if ($requestId > 0 && $this->db->tableExists('tblemprequesthistory')) {
            $this->appendRequestHistory($requestId, $employeeNumber, 'FILED', '', 'Filed Request');
        }

        $this->db->transComplete();

        return $requestId;
    }

    public function getPendingWorkAuthorityForActor(string $actor): array
    {
        if ($actor === '' || ! $this->db->tableExists('tblemprequest')) {
            return [];
        }

        $requests = $this->db->table('tblemprequest')->where('requestCode', 'WA')
            ->whereNotIn('LOWER(requestStatus)', ['cancelled', 'disapproved', 'approved'], false)
            ->orderBy('requestDate', 'DESC')->get()->getResultArray();
        $pending = [];

        foreach ($requests as $request) {
            $step = $this->pendingWorkAuthorityStep($request);
            if ($step !== null && $step['action'] === 'CERTIFIED' && $step['assignee'] === $actor && (string) $request['empNumber'] !== $actor) {
                $request['workflow_step'] = $step['field'];
                $request['wa_details'] = array_pad(explode(';', (string) $request['requestDetails']), 8, '');
                $pending[] = $request;
            }
        }

        return $pending;
    }

    public function reviewWorkAuthorityRequest(int $requestId, string $actor, string $decision, string $remarks): bool
    {
        $request = $this->db->table('tblemprequest')->where('requestID', $requestId)->where('requestCode', 'WA')->get()->getRowArray();
        if ($request === null || $actor === '' || (string) $request['empNumber'] === $actor) {
            return false;
        }
        $status = strtolower(trim((string) $request['requestStatus']));
        if (in_array($status, ['cancelled', 'disapproved', 'approved'], true)) {
            return false;
        }

        $step = $this->pendingWorkAuthorityStep($request);
        if ($step === null || $step['action'] !== 'CERTIFIED' || $step['assignee'] !== $actor || ! in_array($decision, ['CERTIFIED', 'DISAPPROVED'], true)) {
            return false;
        }

        $now = date('Y-m-d H:i:s');
        $update = [
            'requestStatus' => $decision,
            'statusDate' => $now,
            'signatory' => $actor,
            $step['field'] => $actor,
            $step['date_field'] => $now,
            'remarks' => $remarks,
        ];
        $fields = array_flip($this->db->getFieldNames('tblemprequest'));
        $update = array_intersect_key($update, $fields);

        $this->db->transException(true)->transStart();
        $this->db->table('tblemprequest')->where('requestID', $requestId)->where('requestCode', 'WA')
            ->where('requestStatus', $request['requestStatus'])->update($update);
        $changed = $this->db->affectedRows() > 0;
        if ($changed && $this->db->tableExists('tblemprequesthistory')) {
            $this->appendRequestHistory($requestId, $actor, $decision, (string) $request['requestStatus'], $decision, $remarks);
        }
        $this->db->transComplete();

        return $changed;
    }

    public function cancelWorkAuthorityRequest(int $requestId, string $employeeNumber): bool
    {
        $request = $this->getEmployeeRequest($requestId, $employeeNumber);
        if ($request === null || strtolower(trim((string) $request['requestStatus'])) !== 'filed request') {
            return false;
        }

        $this->db->transException(true)->transStart();
        $this->db->table('tblemprequest')->where('requestID', $requestId)->where('empNumber', $employeeNumber)
            ->where('requestCode', 'WA')->where('requestStatus', 'Filed Request')->update([
                'requestStatus' => 'Cancelled', 'statusDate' => date('Y-m-d H:i:s'), 'signatory' => $employeeNumber,
            ]);
        $changed = $this->db->affectedRows() > 0;

        if ($changed && $this->db->tableExists('tblemprequesthistory')) {
            $this->appendRequestHistory($requestId, $employeeNumber, 'CANCELLED', 'Filed Request', 'Cancelled');
        }

        $this->db->transComplete();

        return $changed;
    }

    private function appendRequestHistory(int $requestId, string $actor, string $action, string $previous, string $next, string $remarks = ''): void
    {
        $table = $this->db->table('tblemprequesthistory');
        $fields = $this->db->getFieldNames('tblemprequesthistory');
        $candidate = [
            'requestID' => $requestId, 'requestCode' => 'WA', 'actor' => $actor,
            'action' => $action, 'previousStatus' => $previous, 'newStatus' => $next,
            'requestStatus' => $next, 'empNumber' => $actor, 'remarks' => $remarks,
            'createdAt' => date('Y-m-d H:i:s'), 'created_at' => date('Y-m-d H:i:s'),
            'actionDate' => date('Y-m-d H:i:s'),
        ];
        $row = array_intersect_key($candidate, array_flip($fields));
        if ($row !== []) {
            $table->insert($row);
        }
    }

    private function pendingWorkAuthorityStep(array $request): ?array
    {
        $flow = null;
        $flowId = (int) ($request['requestflowid'] ?? 0);
        if ($flowId > 0 && $this->db->tableExists('tblrequestflow')) {
            $flow = $this->db->table('tblrequestflow')->where('reqID', $flowId)->where('isactive', 1)->get()->getRowArray();
        }
        $flow ??= $this->findActiveRequestFlow('WA') ?? $this->findActiveRequestFlow('Leave');
        if ($flow === null) {
            return null;
        }

        foreach ([
            'Signatory1' => 'Sig1DateTime', 'Signatory2' => 'Sig2DateTime',
            'Signatory3' => 'Sig3DateTime', 'SignatoryFin' => 'SigFinDateTime',
        ] as $field => $dateField) {
            $value = trim((string) ($flow[$field] ?? ''));
            if ($value === '' || trim((string) ($request[$field] ?? '')) !== '') {
                continue;
            }
            $parts = array_pad(explode(';', $value), 3, '');
            $action = strtoupper(trim($parts[0]));
            $action = match ($action) {
                'CERTIFY' => 'CERTIFIED', 'APPROVE' => 'APPROVED', 'RECOMMEND' => 'RECOMMENDED', default => $action,
            };
            $assignee = trim($parts[2]);
            if ($assignee !== '') {
                return ['field' => $field, 'date_field' => $dateField, 'action' => $action, 'assignee' => $assignee];
            }
        }

        return null;
    }

    private function findActiveRequestFlow(string $type): ?array
    {
        if (! $this->db->tableExists('tblrequestflow')) {
            return null;
        }

        return $this->db->table('tblrequestflow')->where('RequestType', $type)->where('isactive', 1)
            ->orderBy('reqID', 'DESC')->get(1)->getRowArray();
    }

    private function employeeQuery()
    {
        return $this->db->table('tblemppersonal p')
            ->select('p.empNumber, p.surname, p.firstname, p.middlename, p.middleInitial, p.nameExtension, p.sex, p.email, p.telephone1, p.telephone2, p.Mobile, ep.statusOfAppointment, ep.group5, ep.officeCode, pos.positionDesc, ap.appointmentDesc')
            ->join('tblempposition ep', 'ep.empNumber = p.empNumber', 'left')
            ->join('tblposition pos', 'pos.positionCode = ep.positionCode', 'left')
            ->join('tblappointment ap', 'ap.appointmentCode = ep.appointmentCode', 'left');
    }
}
