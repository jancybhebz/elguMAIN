<?php

namespace App\Controllers;

use App\Services\Ims\ImsService;
use Throwable;

class ImsController extends BaseController
{
    private ImsService $ims;

    public function __construct()
    {
        $this->ims = new ImsService();
    }

    private function actor(): int
    {
        return (int) $this->session->get('userID');
    }

    private function page(string $view, string $title, array $data = [])
    {
        $rows = db_connect()->table('ims_role_permissions rp')
            ->select('p.permission_code')
            ->join('ims_permissions p', 'p.id = rp.permission_id')
            ->where('rp.role_id', (int) $this->session->get('role'))
            ->get()
            ->getResultArray();

        return view($view, array_merge($this->data, [
            'title' => $title,
            'imsPermissions' => array_column($rows, 'permission_code'),
        ], $data));
    }

    private function fail(Throwable $e): void
    {
        $this->session->setFlashdata('notif_error', $e->getMessage());
    }

    public function index()
    {
        return $this->page('ims/index', 'Information Management Systems', [
            'summary' => $this->ims->dashboard(),
            'requests' => $this->ims->serviceRequests(),
            'equipment' => $this->ims->equipmentList(),
            'assignments' => $this->ims->equipmentAssignments(),
            'supplies' => $this->ims->suppliesList(),
            'activeSupplies' => $this->ims->suppliesList(true),
            'movements' => $this->ims->supplyMovements(),
            'maintenance' => $this->ims->maintenanceSchedules(),
            'offices' => $this->ims->offices(),
            'users' => $this->ims->users(),
        ]);
    }

    public function assignRequest(int $id)
    {
        try {
            $this->ims->assignRequest($id, $this->request->getPost(), $this->actor());
            $this->session->setFlashdata('notif_success', 'Service request assignment updated and synced to TDMS.');
        } catch (Throwable $e) {
            $this->fail($e);
        }

        return redirect()->to(base_url('ims#requests'));
    }

    public function updateRequestStatus(int $id)
    {
        try {
            $this->ims->updateRequestStatus($id, $this->request->getPost(), $this->actor());
            $this->session->setFlashdata('notif_success', 'Service request status updated and synced to TDMS.');
        } catch (Throwable $e) {
            $this->fail($e);
        }

        return redirect()->to(base_url('ims#requests'));
    }

    public function issueSupplyToRequest(int $id)
    {
        try {
            $this->ims->issueSupplyToRequest($id, $this->request->getPost(), $this->actor());
            $this->session->setFlashdata('notif_success', 'IT supply issued to service request and inventory deducted.');
        } catch (Throwable $e) {
            $this->fail($e);
        }

        return redirect()->to(base_url('ims#requests'));
    }

    public function printJobOrder(int $id)
    {
        $data = $this->ims->getJobOrderData($id);
        if ($data === null) {
            return $this->response->setStatusCode(404)->setBody('Service request not found.');
        }

        return view('ims/print_job_order', array_merge($this->data, $data, [
            'title' => 'Job Order ' . $data['request']['request_number'],
        ]));
    }

    public function saveEquipment()
    {
        try {
            $id = (int) $this->request->getPost('id');
            $this->ims->saveEquipment($id, $this->request->getPost(), $this->actor());
            $this->session->setFlashdata('notif_success', $id > 0 ? 'IT equipment updated.' : 'IT equipment registered.');
        } catch (Throwable $e) {
            $this->fail($e);
        }

        return redirect()->to(base_url('ims#equipment'));
    }

    public function assignEquipment(int $id)
    {
        try {
            $this->ims->assignEquipment($id, $this->request->getPost(), $this->actor());
            $this->session->setFlashdata('notif_success', 'IT equipment assigned and accountability logged.');
        } catch (Throwable $e) {
            $this->fail($e);
        }

        return redirect()->to(base_url('ims#equipment'));
    }

    public function returnEquipment(int $id)
    {
        try {
            $this->ims->returnEquipment($id, $this->request->getPost(), $this->actor());
            $this->session->setFlashdata('notif_success', 'IT equipment return recorded.');
        } catch (Throwable $e) {
            $this->fail($e);
        }

        return redirect()->to(base_url('ims#equipment'));
    }

    public function archiveEquipment(int $id)
    {
        try {
            $this->ims->archiveEquipment($id, $this->actor());
            $this->session->setFlashdata('notif_success', 'IT equipment archived.');
        } catch (Throwable $e) {
            $this->fail($e);
        }

        return redirect()->to(base_url('ims#equipment'));
    }

    public function saveSupply()
    {
        try {
            $id = (int) $this->request->getPost('id');
            $this->ims->saveSupply($id, $this->request->getPost(), $this->actor());
            $this->session->setFlashdata('notif_success', $id > 0 ? 'IT supply item updated.' : 'IT supply item added.');
        } catch (Throwable $e) {
            $this->fail($e);
        }

        return redirect()->to(base_url('ims#supplies'));
    }

    public function adjustSupplyStock(int $id)
    {
        try {
            $this->ims->adjustSupplyStock($id, $this->request->getPost(), $this->actor());
            $this->session->setFlashdata('notif_success', 'IT supply stock balance updated.');
        } catch (Throwable $e) {
            $this->fail($e);
        }

        return redirect()->to(base_url('ims#supplies'));
    }

    public function archiveSupply(int $id)
    {
        try {
            $this->ims->archiveSupply($id, $this->actor());
            $this->session->setFlashdata('notif_success', 'IT supply item archived.');
        } catch (Throwable $e) {
            $this->fail($e);
        }

        return redirect()->to(base_url('ims#supplies'));
    }

    public function saveMaintenance()
    {
        try {
            $id = (int) $this->request->getPost('id');
            $this->ims->saveMaintenance($id, $this->request->getPost(), $this->actor());
            $this->session->setFlashdata('notif_success', $id > 0 ? 'Preventive maintenance updated.' : 'Preventive maintenance scheduled.');
        } catch (Throwable $e) {
            $this->fail($e);
        }

        return redirect()->to(base_url('ims#maintenance'));
    }

    public function completeMaintenance(int $id)
    {
        try {
            $this->ims->completeMaintenance($id, $this->request->getPost(), $this->actor());
            $this->session->setFlashdata('notif_success', 'Preventive maintenance marked as completed.');
        } catch (Throwable $e) {
            $this->fail($e);
        }

        return redirect()->to(base_url('ims#maintenance'));
    }

    public function exportRequests()
    {
        return $this->exportCsv(
            'ims-service-requests.csv',
            ['Request No.', 'TDMS No.', 'Subject', 'Requester', 'Office', 'Equipment', 'Technician', 'Priority', 'Status', 'SLA Due', 'Resolved At', 'Created At'],
            array_map(static fn ($r) => [
                $r['request_number'],
                $r['tdms_transaction_number'],
                $r['subject'],
                $r['requester_name'],
                $r['office_name'] ?? '',
                $r['asset_code'] ? $r['asset_code'] . ' - ' . $r['equipment_name'] : '',
                $r['technician_name'] ?? 'Unassigned',
                $r['priority'],
                $r['status'],
                $r['due_at'] ?? '',
                $r['resolved_at'] ?? '',
                $r['created_at'],
            ], $this->ims->serviceRequests(5000))
        );
    }

    public function exportEquipment()
    {
        return $this->exportCsv(
            'ims-equipment.csv',
            ['Asset Code', 'Property No.', 'Serial No.', 'Equipment Name', 'Category', 'Brand', 'Model', 'Office', 'Assigned To', 'Status', 'Condition', 'Next Maintenance'],
            array_map(static fn ($e) => [
                $e['asset_code'],
                $e['property_number'] ?? '',
                $e['serial_number'] ?? '',
                $e['equipment_name'],
                $e['category'],
                $e['brand'] ?? '',
                $e['model'] ?? '',
                $e['office_name'] ?? '',
                $e['assigned_to_name'] ?? ($e['assigned_user_name'] ?? ''),
                $e['status'],
                $e['condition_status'],
                $e['next_maintenance_at'] ?? '',
            ], $this->ims->equipmentList(true))
        );
    }

    public function exportSupplies()
    {
        return $this->exportCsv(
            'ims-supplies.csv',
            ['Item Code', 'Item Name', 'Category', 'Unit', 'Current Stock', 'Reorder Level', 'Unit Cost', 'Location', 'Supplier', 'Status'],
            array_map(static fn ($s) => [
                $s['item_code'],
                $s['item_name'],
                $s['category'],
                $s['unit'],
                $s['current_stock'],
                $s['reorder_level'],
                $s['unit_cost'],
                $s['location'] ?? '',
                $s['supplier_name'] ?? '',
                $s['status'],
            ], $this->ims->suppliesList())
        );
    }

    public function permissions()
    {
        $db = db_connect();
        $role = (int) ($this->request->getGet('role') ?: 1);
        $assigned = array_column(
            $db->table('ims_role_permissions')->select('permission_id')->where('role_id', $role)->get()->getResultArray(),
            'permission_id'
        );

        return $this->page('ims/permissions', 'IMS Permissions', [
            'roles' => $db->table('user_role')->orderBy('role_name')->get()->getResultArray(),
            'permissions' => $db->table('ims_permissions')->orderBy('id')->get()->getResultArray(),
            'selectedRole' => $role,
            'assigned' => $assigned,
        ]);
    }

    public function savePermissions()
    {
        $db = db_connect();
        $role = (int) $this->request->getPost('role_id');
        if ($role < 1 || $db->table('user_role')->where('id', $role)->countAllResults() !== 1) {
            $this->session->setFlashdata('notif_error', 'Choose a valid role.');
            return redirect()->back();
        }

        $ids = array_map('intval', (array) $this->request->getPost('permissions'));
        $selected = $db->table('ims_permissions')->whereIn('id', $ids ?: [0])->get()->getResultArray();
        $codes = array_column($selected, 'permission_code');

        foreach ([
            'requests.manage' => 'requests.view',
            'equipment.manage' => 'equipment.view',
            'supplies.manage' => 'supplies.view',
            'maintenance.manage' => 'maintenance.view',
        ] as $manage => $view) {
            if (in_array($manage, $codes, true) && !in_array($view, $codes, true)) {
                $dep = $db->table('ims_permissions')->where('permission_code', $view)->get()->getRowArray();
                if ($dep) {
                    $ids[] = (int) $dep['id'];
                }
            }
        }

        $ids = array_values(array_unique($ids));
        $db->transStart();
        $db->table('ims_role_permissions')->where('role_id', $role)->delete();
        foreach ($ids as $id) {
            if ($db->table('ims_permissions')->where('id', $id)->countAllResults() === 1) {
                $db->table('ims_role_permissions')->insert([
                    'role_id' => $role,
                    'permission_id' => $id,
                    'created_at' => gmdate('Y-m-d H:i:s'),
                ]);
            }
        }

        $menu = $db->table('user_menu')->where('url', 'ims')->get()->getRowArray();
        if ($menu) {
            $has = $ids !== [];
            $exists = $db->table('user_access')->where(['role_id' => $role, 'menu_id' => $menu['id']])->countAllResults() > 0;
            if ($has && !$exists) {
                $db->table('user_access')->insert(['role_id' => $role, 'menu_id' => $menu['id']]);
            }
            if (!$has && $exists) {
                $db->table('user_access')->where(['role_id' => $role, 'menu_id' => $menu['id']])->delete();
            }
            $categoryId = (int) $menu['menu_category'];
            $catAccess = $db->table('user_access')->where(['role_id' => $role, 'menu_category_id' => $categoryId])->countAllResults() > 0;
            if ($has && !$catAccess) {
                $db->table('user_access')->insert(['role_id' => $role, 'menu_category_id' => $categoryId]);
            }
        }
        $db->transComplete();

        $this->session->setFlashdata('notif_success', 'IMS module permissions saved.');
        return redirect()->to(base_url('ims/permissions?role=' . $role));
    }

    private function exportCsv(string $filename, array $header, array $rows)
    {
        $path = WRITEPATH . bin2hex(random_bytes(12)) . '.csv';
        $handle = fopen($path, 'wb');
        fputcsv($handle, $header);
        foreach ($rows as $row) {
            $safe = array_map(static function ($value) {
                $text = (string) $value;
                return preg_match('/\A\s*[=+@-]/', $text) === 1 ? "'" . $text : $text;
            }, $row);
            fputcsv($handle, $safe);
        }
        fclose($handle);
        return $this->response->download($path, null)->setFileName($filename)->setFileDelete(true);
    }
}
