<?php

namespace App\Models;

use CodeIgniter\Model;

class HrSystemModel extends Model
{
    private const EMPLOYEE_TABLES = ['tblEmpPersonal', 'tblEmpPosition', 'tblPosition', 'tblAppointment'];

    public function hasEmployeeSchema(): bool
    {
        foreach (self::EMPLOYEE_TABLES as $table) {
            if (! $this->db->tableExists($table)) {
                return false;
            }
        }

        return true;
    }

    public function getSummary(): array
    {
        if (! $this->hasEmployeeSchema()) {
            return ['total' => 0, 'active' => 0, 'other' => 0];
        }

        $row = $this->db->table('tblEmpPersonal p')
            ->select('COUNT(DISTINCT p.empNumber) AS total, COUNT(DISTINCT CASE WHEN ep.statusOfAppointment = "In-Service" THEN p.empNumber END) AS active', false)
            ->join('tblEmpPosition ep', 'ep.empNumber = p.empNumber', 'left')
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
        if ($department !== '') {
            $builder->where('ep.group5', $department);
        }

        return $builder->orderBy('p.surname', 'ASC')->orderBy('p.firstname', 'ASC')->get()->getResultArray();
    }

    public function getEmployee(string $employeeNumber): ?array
    {
        if (! $this->hasEmployeeSchema()) {
            return null;
        }

        return $this->employeeQuery()->where('p.empNumber', $employeeNumber)->get()->getRowArray();
    }

    public function getDepartments(): array
    {
        if (! $this->db->tableExists('tblEmpPosition')) {
            return [];
        }

        return $this->db->table('tblEmpPosition')->select('group5 AS code')
            ->where('group5 !=', '')->groupBy('group5')->orderBy('group5')->get()->getResultArray();
    }

    private function employeeQuery()
    {
        return $this->db->table('tblEmpPersonal p')
            ->select('p.empNumber, p.surname, p.firstname, p.middlename, p.middleInitial, p.nameExtension, p.sex, p.email, p.telephone1, p.telephone2, p.Mobile, ep.statusOfAppointment, ep.group5, ep.officeCode, pos.positionDesc, ap.appointmentDesc')
            ->join('tblEmpPosition ep', 'ep.empNumber = p.empNumber', 'left')
            ->join('tblPosition pos', 'pos.positionCode = ep.positionCode', 'left')
            ->join('tblAppointment ap', 'ap.appointmentCode = ep.appointmentCode', 'left');
    }
}
