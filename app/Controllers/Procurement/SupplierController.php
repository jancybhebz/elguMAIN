<?php

namespace App\Controllers\Procurement;

use App\Models\Procurement\SupplierModel;
use Throwable;

class SupplierController extends BaseProcurementController
{
    private SupplierModel $supplierModel;

    public function __construct()
    {
        $this->supplierModel = new SupplierModel();
    }

    public function index()
    {
        $filters = [
            'search'      => $this->request->getGet('search') ?: '',
            'membership'  => $this->request->getGet('membership') ?: '',
            'blacklisted' => $this->request->getGet('blacklisted') ?? '',
        ];

        $suppliers = $this->supplierModel->getFilteredList($filters);

        $activeCount      = 0;
        $platinumCount    = 0;
        $blacklistedCount = 0;

        foreach ($suppliers as $row) {
            if ((int) ($row['is_blacklisted'] ?? 0) === 1) {
                $blacklistedCount++;
            } else {
                $activeCount++;
            }
            if ((string) ($row['philgeps_membership_type'] ?? '') === 'Platinum') {
                $platinumCount++;
            }
        }

        return view('procurement/suppliers/index', array_merge($this->data, [
            'title'                  => 'Suppliers Registry (PhilGEPS)',
            'suppliers'              => $suppliers,
            'filters'                => $filters,
            'activeCount'            => $activeCount,
            'platinumCount'          => $platinumCount,
            'blacklistedCount'       => $blacklistedCount,
            'procurementPermissions' => $this->currentProcurementPermissions(),
            'userRoles'              => $this->currentUserRoleSlugs(),
        ]));
    }

    public function store()
    {
        try {
            $payload = $this->extractPayload();
            $payload['is_blacklisted'] = 0;

            if (! $this->supplierModel->insert($payload)) {
                return redirect()->back()->withInput()->with('error', implode(' ', $this->supplierModel->errors()));
            }

            return redirect()->to(base_url('procurement/suppliers'))
                ->with('success', 'Supplier registered successfully.');
        } catch (Throwable $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function update(int $id)
    {
        try {
            $supplier = $this->supplierModel->find($id);
            if ($supplier === null) {
                return redirect()->to(base_url('procurement/suppliers'))->with('error', 'Supplier not found.');
            }

            $payload = $this->extractPayload();
            if (! $this->supplierModel->update($id, $payload)) {
                return redirect()->back()->withInput()->with('error', implode(' ', $this->supplierModel->errors()));
            }

            return redirect()->to(base_url('procurement/suppliers'))
                ->with('success', 'Supplier record updated.');
        } catch (Throwable $e) {
            return redirect()->back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function toggleBlacklist(int $id)
    {
        $supplier = $this->supplierModel->find($id);
        if ($supplier === null) {
            return redirect()->to(base_url('procurement/suppliers'))->with('error', 'Supplier not found.');
        }

        $newState = (int) ($supplier['is_blacklisted'] ?? 0) === 1 ? 0 : 1;
        $this->supplierModel->update($id, ['is_blacklisted' => $newState]);

        $msg = $newState === 1
            ? 'Supplier has been marked as BLACKLISTED and blocked from future awards.'
            : 'Supplier has been restored to Active status.';

        return redirect()->to(base_url('procurement/suppliers'))->with('success', $msg);
    }

    /**
     * @return array<string, mixed>
     */
    private function extractPayload(): array
    {
        return [
            'supplier_name'            => trim((string) $this->request->getPost('supplier_name')),
            'trade_name'               => trim((string) $this->request->getPost('trade_name')) ?: null,
            'philgeps_reg_no'          => trim((string) $this->request->getPost('philgeps_reg_no')) ?: null,
            'philgeps_membership_type' => (string) ($this->request->getPost('philgeps_membership_type') ?: 'Red'),
            'tin'                      => trim((string) $this->request->getPost('tin')) ?: null,
            'mayors_permit_no'         => trim((string) $this->request->getPost('mayors_permit_no')) ?: null,
            'address'                  => trim((string) $this->request->getPost('address')) ?: null,
            'contact_person'           => trim((string) $this->request->getPost('contact_person')) ?: null,
            'contact_designation'      => trim((string) $this->request->getPost('contact_designation')) ?: null,
            'contact_no'               => trim((string) $this->request->getPost('contact_no')) ?: null,
            'email'                    => trim((string) $this->request->getPost('email')) ?: null,
        ];
    }
}
