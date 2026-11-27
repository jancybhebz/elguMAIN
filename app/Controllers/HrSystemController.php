<?php

namespace App\Controllers;

use App\Models\HrSystemModel;

class HrSystemController extends BaseController
{
    private HrSystemModel $hr;

    public function __construct()
    {
        $this->hr = new HrSystemModel();
    }

    public function dashboard(): string
    {
        return view('hr_system/dashboard', array_merge($this->data, [
            'title' => 'HR System',
            'summary' => $this->hr->getSummary(),
            'schemaReady' => $this->hr->hasEmployeeSchema(),
        ]));
    }

    public function employees(): string
    {
        $search = trim((string) $this->request->getGet('search'));
        $status = trim((string) ($this->request->getGet('status') ?? 'active')) ?: 'active';
        $department = trim((string) $this->request->getGet('department'));
        $employees = $this->hr->getEmployees($search, $status, $department);
        $departments = $this->hr->getDepartments();

        return view('hr_system/employees', array_merge($this->data, [
            'title' => 'Employee directory', 'employees' => $employees, 'search' => $search,
            'status' => $status, 'department' => $department, 'departments' => $departments,
            'schemaReady' => $this->hr->hasEmployeeSchema(),
        ]));
    }

    public function employee(string $employeeNumber)
    {
        $employee = $this->hr->getEmployee($employeeNumber);
        if ($employee === null) {
            return $this->response->setStatusCode(404)->setBody(view('errors/html/error_404', ['message' => 'Employee record not found.']));
        }

        return view('hr_system/employee', array_merge($this->data, [
            'title' => 'Employee record', 'employee' => $employee,
        ]));
    }

    public function employeeJson(string $employeeNumber)
    {
        $employee = $this->hr->getEmployee($employeeNumber);
        if ($employee === null) {
            return $this->response->setStatusCode(404)->setJSON(['ok' => false, 'message' => 'Employee record not found.']);
        }

        return $this->response->setJSON(['ok' => true, 'employee' => $employee]);
    }

    public function permissions(): string
    {
        $db = db_connect();
        $roles = $db->table('user_role')->orderBy('role_name')->get()->getResultArray();
        $permissions = $db->table('hr_system_permissions')->orderBy('permission_code')->get()->getResultArray();
        $grants = [];
        foreach ($db->table('hr_system_role_permissions')->get()->getResultArray() as $grant) {
            $grants[(int) $grant['role_id']][] = (int) $grant['permission_id'];
        }

        return view('hr_system/permissions', array_merge($this->data, [
            'title' => 'HR System permissions', 'roles' => $roles, 'permissions' => $permissions, 'grants' => $grants,
        ]));
    }

    public function savePermissions()
    {
        $db = db_connect();
        $roleId = (int) $this->request->getPost('role_id');
        $role = $db->table('user_role')->where('id', $roleId)->get()->getRowArray();
        if ($role === null) {
            $this->session->setFlashdata('notif_error', 'Select a valid role.');
            return redirect()->to(base_url('hr-system/permissions'));
        }

        $ids = array_values(array_unique(array_filter(array_map('intval', (array) $this->request->getPost('permission_ids')))));
        $validIds = array_map('intval', array_column($db->table('hr_system_permissions')->select('id')->get()->getResultArray(), 'id'));
        $ids = array_values(array_intersect($ids, $validIds));
        $menu = $db->table('user_menu')->where('url', 'hr-system')->get()->getRowArray();
        $category = $db->table('user_menu_category')->where('menu_category', 'Human Resources')->get()->getRowArray();

        $db->transStart();
        $db->table('hr_system_role_permissions')->where('role_id', $roleId)->delete();
        foreach ($ids as $permissionId) {
            $db->table('hr_system_role_permissions')->insert([
                'role_id' => $roleId, 'permission_id' => $permissionId, 'created_at' => date('Y-m-d H:i:s'),
            ]);
        }

        if ($menu !== null && $ids !== []) {
            if ($category !== null && $db->table('user_access')->where(['role_id' => $roleId, 'menu_category_id' => $category['id']])->countAllResults() === 0) {
                $db->table('user_access')->insert(['role_id' => $roleId, 'menu_category_id' => $category['id']]);
            }
            if ($db->table('user_access')->where(['role_id' => $roleId, 'menu_id' => $menu['id']])->countAllResults() === 0) {
                $db->table('user_access')->insert(['role_id' => $roleId, 'menu_id' => $menu['id']]);
            }
        } elseif ($menu !== null) {
            $db->table('user_access')->where(['role_id' => $roleId, 'menu_id' => $menu['id']])->delete();
        }
        $db->transComplete();

        $this->session->setFlashdata($db->transStatus() ? 'notif_success' : 'notif_error', $db->transStatus() ? 'HR System permissions saved.' : 'Unable to save HR System permissions.');
        return redirect()->to(base_url('hr-system/permissions'));
    }
}
