<?php

namespace App\Controllers;

use App\Services\Waterworks\WaterworksService;
use Throwable;

class WaterworksController extends BaseController
{
    private WaterworksService $waterworks;
    public function __construct() { $this->waterworks = new WaterworksService(); }

    private function page(string $view, string $title, array $data = [])
    {
        $roleIds = \App\Models\ApplicationModel::resolveSessionRoleIds();
        $permissionRows = $roleIds === [] ? [] : db_connect()->table('waterworks_role_permissions rp')->select('p.permission_code')->join('waterworks_permissions p', 'p.id = rp.permission_id')
            ->whereIn('rp.role_id', $roleIds)->get()->getResultArray();
        $codes = array_values(array_unique(array_column($permissionRows, 'permission_code')));
        return view($view, array_merge($this->data, ['title' => $title, 'waterworksPermissions' => $codes], $data));
    }

    private function actor(): int { return (int) $this->session->get('userID'); }
    private function notFound() { return $this->response->setStatusCode(404)->setBody(view('errors/html/error_404')); }
    private function flash(Throwable $e): void { $this->session->setFlashdata('notif_error', $e->getMessage()); }

    public function dashboard() { return $this->page('waterworks/dashboard', 'Waterworks overview', ['stats' => $this->waterworks->dashboard(), 'requests' => array_slice($this->waterworks->requests(), 0, 8)]); }
    public function customers()
    {
        return $this->page('waterworks/customers', 'Consumer accounts', [
            'customers' => $this->waterworks->customers((string) $this->request->getGet('q')),
            'keyword' => (string) $this->request->getGet('q'),
            'openAccount' => trim((string) $this->request->getGet('open')),
            'barangays' => db_connect()->table('cims_barangays')->where('active', 1)->orderBy('name')->get()->getResultArray(),
            'areas' => $this->waterworks->areas(),
            'connectionTypes' => $this->waterworks->connectionTypes(),
            'citizens' => db_connect()->table('cims_citizens')->select('id, cid, first_name, last_name')->where('record_status', 'active')->orderBy('last_name')->get()->getResultArray(),
            'customer' => null,
            'customerFormTitle' => 'Register consumer account',
            'customerFormReturnTo' => 'customers',
        ]);
    }
    public function newCustomer()
    {
        return $this->page('waterworks/customer_form', 'Register consumer account', [
            'customer' => null,
            'customerFormTitle' => 'Register consumer account',
            'openOnLoad' => true,
            'isStandaloneForm' => true,
            'barangays' => db_connect()->table('cims_barangays')->where('active', 1)->orderBy('name')->get()->getResultArray(),
            'areas' => $this->waterworks->areas(),
            'connectionTypes' => $this->waterworks->connectionTypes(),
        ]);
    }
    public function saveCustomer()
    {
        try {
            $account = $this->waterworks->saveCustomer($this->request->getPost());
            $this->session->setFlashdata('notif_success', 'Consumer account saved.');
            $returnTo = (string) $this->request->getPost('return_to');
            if ($returnTo === 'customers') {
                return redirect()->to(base_url('waterworks/customers?open=' . rawurlencode($account)));
            }
            return redirect()->to(base_url('waterworks/customers/' . rawurlencode($account)));
        } catch (Throwable $e) {
            $this->flash($e);
            return redirect()->back()->withInput();
        }
    }
    public function editCustomer(string $account)
    {
        $customer = $this->waterworks->customer($account);
        return $customer === null ? $this->notFound() : $this->page('waterworks/customer_form', 'Edit consumer account', [
            'customer' => $customer,
            'customerFormTitle' => 'Edit consumer account',
            'openOnLoad' => true,
            'isStandaloneForm' => true,
            'barangays' => db_connect()->table('cims_barangays')->where('active', 1)->orderBy('name')->get()->getResultArray(),
            'areas' => $this->waterworks->areas(),
            'connectionTypes' => $this->waterworks->connectionTypes(),
        ]);
    }
    public function updateCustomer(string $account)
    {
        try {
            $this->waterworks->saveCustomer($this->request->getPost(), $account);
            $this->session->setFlashdata('notif_success', 'Consumer account updated.');
        } catch (Throwable $e) {
            $this->flash($e);
            return redirect()->back()->withInput();
        }
        $returnTo = (string) $this->request->getPost('return_to');
        if ($returnTo === 'customers') {
            return redirect()->to(base_url('waterworks/customers?open=' . rawurlencode($account)));
        }
        return redirect()->to(base_url('waterworks/customers/' . rawurlencode($account)));
    }
    public function customer(string $account)
    {
        try {
            $profile = $this->waterworks->ledger($account);
        } catch (Throwable) {
            if ($this->request->isAJAX()) {
                return $this->response->setStatusCode(404)->setJSON(['error' => 'Consumer account was not found.']);
            }
            return $this->notFound();
        }

        if ($this->request->isAJAX()) {
            return $this->response->setJSON(['customer' => $profile]);
        }

        return $this->page('waterworks/customer_profile', 'Consumer account', [
            'customer' => $profile,
            'customerFormTitle' => 'Edit consumer account',
            'barangays' => db_connect()->table('cims_barangays')->where('active', 1)->orderBy('name')->get()->getResultArray(),
            'areas' => $this->waterworks->areas(),
            'connectionTypes' => $this->waterworks->connectionTypes(),
            'citizens' => db_connect()->table('cims_citizens')->select('id, cid, first_name, last_name')->where('record_status', 'active')->orderBy('last_name')->get()->getResultArray(),
        ]);
    }

    public function requests() { return $this->page('waterworks/requests', 'Service requests', ['requests' => $this->waterworks->requests((string) $this->request->getGet('status'), (string) $this->request->getGet('q')), 'types' => WaterworksService::REQUEST_TYPES]); }
    public function submitRequest()
    {
        try { $id = $this->waterworks->submitRequest((string) $this->request->getPost('account_number'), (string) $this->request->getPost('type_of_service'), $this->request->getPost(), $this->actor()); $this->session->setFlashdata('notif_success', 'Service request submitted.'); }
        catch (Throwable $e) { $this->flash($e); }
        return redirect()->to(base_url('waterworks/requests'));
    }
    public function decideRequest(int $id, string $stage, string $decision)
    {
        try { $this->waterworks->decideRequest($id, $this->actor(), $decision, $stage); $this->session->setFlashdata('notif_success', 'Service request updated.'); }
        catch (Throwable $e) { $this->flash($e); }
        return redirect()->to(base_url('waterworks/requests'));
    }
    public function completeRequest(int $id)
    {
        try { $date = trim((string) $this->request->getPost('work_schedule')); $this->waterworks->markComplete($id, $this->actor(), $date === '' ? null : $date); $this->session->setFlashdata('notif_success', $date === '' ? 'Service request marked complete.' : 'Work order scheduled.'); }
        catch (Throwable $e) { $this->flash($e); }
        return redirect()->to(base_url('waterworks/work-orders'));
    }

    public function ledger()
    {
        $account = trim((string) $this->request->getGet('account_number'));
        $data = [
            'batches' => $this->waterworks->billingBatches(), 'areas' => $this->waterworks->areas(),
            'barangays' => db_connect()->table('cims_barangays')->where('active', 1)->orderBy('name')->get()->getResultArray(),
        ];
        if ($account === '') return $this->page('waterworks/ledger', 'Billing and ledger', array_merge($data, ['customer' => null, 'preview' => null, 'suggestedPeriod' => '']));
        try { return $this->page('waterworks/ledger', 'Billing and ledger', array_merge($data, ['customer' => $this->waterworks->ledger($account), 'preview' => null, 'suggestedPeriod' => $this->waterworks->suggestedPeriod($account)])); }
        catch (Throwable $e) { $this->flash($e); return $this->page('waterworks/ledger', 'Billing and ledger', array_merge($data, ['customer' => null, 'preview' => null, 'suggestedPeriod' => ''])); }
    }

    public function printBill(int $transactionId)
    {
        $bill = $this->waterworks->billingTransaction($transactionId);
        if ($bill === null) return $this->notFound();
        $rendered = (new \App\Services\TemplateDesignerService())->render('waterworks.billing', $this->billTemplateTokens($bill));
        return view('pages/template_document', ['title' => 'Waterworks bill ' . ($bill['billing_number'] ?? $bill['id']), 'renderedTemplate' => $rendered]);
    }

    public function printBillingBatch(int $batchId)
    {
        $page = max(1, (int) $this->request->getGet('page'));
        $result = $this->waterworks->billingBatchBills($batchId, $page);
        if ($result === null) return $this->notFound();
        if ($result['bills'] === []) {
            $this->session->setFlashdata('notif_error', 'No generated bills found in this batch.');
            return redirect()->to(base_url('waterworks/ledger'));
        }

        $designer = new \App\Services\TemplateDesignerService();
        $pages = [];
        $css = '';
        foreach ($result['bills'] as $bill) {
            $rendered = $designer->render('waterworks.billing', $this->billTemplateTokens($bill));
            if ($css === '') {
                $css = (string) ($rendered['css'] ?? '');
            }
            $pages[] = '<article class="batch-bill-page">' . ($rendered['html'] ?? '') . '</article>';
        }
        $css .= "\n.batch-bill-page{margin-bottom:24px;padding-bottom:24px;border-bottom:1px dashed #cbd5e1}"
            . "\n.batch-bill-page:last-child{margin-bottom:0;padding-bottom:0;border-bottom:none}"
            . "\n@media print{.batch-bill-page{margin-bottom:0;padding-bottom:0;border-bottom:none;page-break-after:always;break-after:page}.batch-bill-page:last-child{page-break-after:auto;break-after:auto}}";

        $pageCount = (int) ceil($result['total'] / $result['pageSize']);
        $page = $result['page'];
        return view('pages/template_document', [
            'title' => 'Waterworks batch bills #' . $batchId,
            'renderedTemplate' => ['html' => implode("\n", $pages), 'css' => $css],
            'batchPrint' => ['batchId' => $batchId, 'page' => $page, 'pageCount' => $pageCount, 'total' => $result['total']],
        ]);
    }

    private function billTemplateTokens(array $bill): array
    {
        $name = trim(implode(' ', array_filter([$bill['first_name'] ?? '', $bill['middle_name'] ?? '', $bill['last_name'] ?? '', $bill['organization_name'] ?? ''])));
        $address = trim(implode(', ', array_filter([$bill['house_no'] ?? '', $bill['street'] ?? '', $bill['purok'] ?? '', $bill['landmark'] ?? ''])));
        $payments = $bill['payments'] ?? [];
        $paid = array_sum(array_map(static fn($payment) => (float) $payment['payment_amount'], $payments));
        $last = $payments !== [] ? $payments[array_key_last($payments)] : [];
        $charge = (float) ($bill['billing_amount'] ?? 0);
        $surcharge = (float) ($bill['billing_surcharge'] ?? 0);
        $adjustments = (float) ($bill['billing_meter_ips'] ?? 0);
        $total = (float) ($bill['billing_total'] ?? ($charge + $surcharge + $adjustments));
        $previousBalance = max(0, $total - $charge - $surcharge - $adjustments);

        return [
            'billing_number' => $bill['billing_number'] ?? '',
            'account_number' => $bill['account_number'],
            'customer_name' => $name,
            'contact_number' => $bill['contact_number'] ?? '',
            'service_address' => $address,
            'barangay' => $bill['barangay'] ?? '',
            'area' => $bill['area'] ?? '',
            'period_covered' => $bill['period_covered'],
            'reading_date' => $bill['reading_date'],
            'previous_reading' => number_format((float) $bill['previous_reading'], 3),
            'current_reading' => number_format((float) $bill['reading_meter'], 3),
            'consumption' => number_format((float) $bill['reading_consumption'], 3),
            'water_charge' => number_format($charge, 2),
            'surcharge' => number_format($surcharge, 2),
            'adjustments' => number_format($adjustments, 2),
            'previous_balance' => number_format($previousBalance, 2),
            'total_amount' => number_format($total, 2),
            'paid_to_date' => number_format($paid, 2),
            'balance_due' => number_format((float) $bill['balance'], 2),
            'last_payment_receipt' => $last['or_no'] ?? '',
            'last_payment_date' => $last['payment_date'] ?? '',
            'system_name' => $this->data['SystemPreferences']['application_name'] ?? 'Municipal Waterworks',
            'payments' => array_map(static fn($payment) => [
                'receipt_number' => $payment['or_no'],
                'payment_date' => $payment['payment_date'] ?? '',
                'amount' => number_format((float) $payment['payment_amount'], 2),
                'remaining_balance' => number_format((float) $payment['balance'], 2),
            ], $payments),
        ];
    }

    public function generateBillingBatch()
    {
        try {
            $result = $this->waterworks->generateBillingBatch(
                trim((string) $this->request->getPost('cycle_from')), trim((string) $this->request->getPost('cycle_to')),
                (int) $this->request->getPost('barangay_id'), (int) $this->request->getPost('area_id'), $this->actor()
            );
            $this->session->setFlashdata('notif_success', 'Batch billing generated: ' . $result['generated'] . ' bills, ' . $result['skipped'] . ' accounts skipped.');
        } catch (Throwable $e) { $this->flash($e); }
        return redirect()->to(base_url('waterworks/ledger'));
    }

    public function searchBillingBatchAccounts(int $batchId)
    {
        return $this->response->setJSON(['results' => $this->waterworks->searchBillingBatchAccounts($batchId, (string) $this->request->getGet('q'))]);
    }

    public function skippedBillingBatchAccounts(int $batchId)
    {
        return $this->response->setJSON(['results' => $this->waterworks->skippedBillingBatchAccounts($batchId)]);
    }

    public function replaceBatchReading(int $batchId)
    {
        $account = trim((string) $this->request->getPost('account_number'));
        try {
            $meter = $this->request->getPost('reading_meter');
            if (! is_numeric($meter)) throw new \InvalidArgumentException('Enter a valid meter reading.');
            $this->waterworks->replaceBatchReading($batchId, $account, (float) $meter, $this->actor());
            $this->session->setFlashdata('notif_success', 'Batch bill reading updated.');
        } catch (Throwable $e) { $this->flash($e); }
        return redirect()->to(base_url('waterworks/ledger'));
    }
    public function previewReading()
    {
        $account = trim((string) $this->request->getPost('account_number'));
        try {
            $preview = $this->waterworks->previewReading($account, (string) $this->request->getPost('reading_date'), (float) $this->request->getPost('reading_meter'), (string) $this->request->getPost('period_covered'));
            return $this->page('waterworks/ledger', 'Billing and ledger', [
                'customer' => $this->waterworks->ledger($account), 'preview' => $preview,
                'suggestedPeriod' => $this->waterworks->suggestedPeriod($account),
                'input' => $this->request->getPost(),
                'showPreviewModal' => true,
            ]);
        } catch (Throwable $e) {
            $this->flash($e);
            return redirect()->to(base_url('waterworks/ledger?account_number=' . rawurlencode($account)))->withInput();
        }
    }
    public function postReading()
    {
        try { $this->waterworks->postReading((string) $this->request->getPost('account_number'), (string) $this->request->getPost('reading_date'), (float) $this->request->getPost('reading_meter'), (string) $this->request->getPost('period_covered'), $this->actor()); $this->session->setFlashdata('notif_success', 'Water bill posted.'); }
        catch (Throwable $e) { $this->flash($e); }
        return redirect()->to(base_url('waterworks/ledger?account_number=' . rawurlencode((string) $this->request->getPost('account_number'))));
    }
    public function postPayment(int $id)
    {
        try { $this->waterworks->postPayment($id, trim((string) $this->request->getPost('or_no')), (float) $this->request->getPost('payment_amount'), (string) $this->request->getPost('payment_date'), $this->actor()); $this->session->setFlashdata('notif_success', 'Payment saved.'); }
        catch (Throwable $e) { $this->flash($e); }
        return redirect()->back();
    }
    public function workOrderPayment(int $id)
    {
        try { $this->waterworks->payWorkOrder($id, trim((string) $this->request->getPost('or_no')), (float) $this->request->getPost('payment_amount'), (string) $this->request->getPost('remarks'), $this->actor()); $this->session->setFlashdata('notif_success', 'Work order payment saved.'); }
        catch (Throwable $e) { $this->flash($e); }
        return redirect()->to(base_url('waterworks/requests'));
    }

    public function rates() { $settings = $this->waterworks->accountNumberSettings(); return $this->page('waterworks/rates', 'Rates and officers', array_merge($this->waterworks->rates(), ['accountNumberSettings' => $settings, 'accountNumberPreview' => $this->waterworks->previewAccountNumbers((string) $settings['format'])])); }
    public function saveAccountNumberFormat()
    {
        try {
            $count = $this->waterworks->saveAccountNumberFormatAndRenumber(trim((string) $this->request->getPost('account_number_format')), $this->actor());
            $this->session->setFlashdata('notif_success', "Account format saved and {$count} consumer accounts renumbered.");
        } catch (Throwable $e) { $this->flash($e); }
        return redirect()->to(base_url('waterworks/rates'));
    }
    public function saveRate()
    {
        try { $this->waterworks->saveRate($this->request->getPost()); $this->session->setFlashdata('notif_success', 'Tariff added.'); }
        catch (Throwable $e) { $this->flash($e); }
        return redirect()->to(base_url('waterworks/rates'));
    }
    public function updateRate(int $id)
    {
        try { $this->waterworks->updateRate($id, $this->request->getPost()); $this->session->setFlashdata('notif_success', 'Tariff updated.'); }
        catch (Throwable $e) { $this->flash($e); }
        return redirect()->to(base_url('waterworks/rates'));
    }
    public function saveArea()
    {
        try { $this->waterworks->saveArea($this->request->getPost()); $this->session->setFlashdata('notif_success', 'Area added.'); }
        catch (Throwable $e) { $this->flash($e); }
        return redirect()->to(base_url('waterworks/rates'));
    }
    public function updateArea(int $id)
    {
        try { $this->waterworks->saveArea($this->request->getPost(), $id); $this->session->setFlashdata('notif_success', 'Area updated.'); }
        catch (Throwable $e) { $this->flash($e); }
        return redirect()->to(base_url('waterworks/rates'));
    }
    public function deleteArea(int $id)
    {
        try { $this->waterworks->deleteArea($id); $this->session->setFlashdata('notif_success', 'Area deleted.'); }
        catch (Throwable $e) { $this->flash($e); }
        return redirect()->to(base_url('waterworks/rates'));
    }
    public function saveSurcharge()
    {
        try { $rate = $this->request->getPost('rate'); if (! is_numeric($rate)) throw new \InvalidArgumentException('Enter a numeric surcharge rate.'); $this->waterworks->saveSurcharge((float) $rate); $this->session->setFlashdata('notif_success', 'Surcharge rate updated.'); }
        catch (Throwable $e) { $this->flash($e); }
        return redirect()->to(base_url('waterworks/rates'));
    }
    public function saveOfficer()
    {
        try { $this->waterworks->officer($this->request->getPost()); $this->session->setFlashdata('notif_success', 'Officer added.'); }
        catch (Throwable $e) { $this->flash($e); }
        return redirect()->to(base_url('waterworks/rates'));
    }
    public function workOrders() { return $this->page('waterworks/work_orders', 'Work orders', ['requests' => $this->waterworks->requests('ready')]); }
    public function printWorkOrder(int $id)
    {
        $workOrder = $this->waterworks->workOrder($id);
        if($workOrder===null||!in_array($workOrder['status'],['ready','finished'],true))return $this->notFound();
        $name=trim(($workOrder['first_name']??'').' '.($workOrder['middle_name']??'').' '.($workOrder['last_name']??'').' '.($workOrder['organization_name']??''));
        $tokens=['request_number'=>$workOrder['request_number'],'status'=>ucwords(str_replace('_',' ',$workOrder['status'])),'account_number'=>$workOrder['account_number'],'consumer_name'=>$name,'service_address'=>trim(($workOrder['area']?:'Area not assigned').', '.$workOrder['barangay']),'contact_number'=>$workOrder['contact_number'],'type_of_service'=>ucwords(str_replace('_',' ',$workOrder['type_of_service'])),'connection_type'=>$workOrder['connection_type'],'meter_number'=>$workOrder['meter_number']??'','remarks'=>$workOrder['remarks']??'','landmarks'=>$workOrder['landmarks']??'','work_schedule'=>$workOrder['work_schedule']??'','date_completed'=>$workOrder['date_completed']??'','payments'=>$workOrder['payments'],'officers'=>$workOrder['officers']];
        $rendered=(new \App\Services\TemplateDesignerService())->render('waterworks.work-order',$tokens);
        return view('pages/template_document',['title'=>'Work order '.$workOrder['request_number'],'renderedTemplate'=>$rendered]);
    }
    public function imports() { return $this->page('waterworks/imports', 'Legacy data import', ['runs' => db_connect()->table('waterworks_import_runs')->orderBy('id', 'DESC')->limit(20)->get()->getResultArray()]); }
    public function links() { return $this->page('waterworks/links', 'Citizen account links', ['links' => $this->waterworks->pendingLinks()]); }
    public function reviewLink(int $id, string $decision)
    {
        try { $this->waterworks->reviewLink($id, $this->actor(), $decision === 'approve', (string) $this->request->getPost('review_note')); $this->session->setFlashdata('notif_success', 'Citizen account link reviewed.'); }
        catch (Throwable $e) { $this->flash($e); }
        return redirect()->to(base_url('waterworks/links'));
    }
    public function requestLink()
    {
        try { $this->waterworks->linkCustomerToCitizen((string) $this->request->getPost('account_number'), (int) $this->request->getPost('citizen_id'), $this->actor()); $this->session->setFlashdata('notif_success', 'Account link submitted for review.'); }
        catch (Throwable $e) { $this->flash($e); }
        return redirect()->back();
    }
    public function permissions()
    {
        return $this->page('waterworks/permissions', 'Waterworks permissions', [
            'roles' => db_connect()->table('user_role')->orderBy('id')->get()->getResultArray(),
            'permissions' => db_connect()->table('waterworks_permissions')->orderBy('id')->get()->getResultArray(),
            'selectedRole' => (int) $this->request->getGet('role'),
            'grants' => db_connect()->table('waterworks_role_permissions')->select('permission_id')->where('role_id', (int) $this->request->getGet('role'))->get()->getResultArray(),
        ]);
    }
    public function savePermissions()
    {
        $role = (int) $this->request->getPost('role_id');
        if ($role < 1 || db_connect()->table('user_role')->where('id', $role)->countAllResults() !== 1) return $this->notFound();
        $granted = array_map('intval', (array) $this->request->getPost('permissions'));
        $db = db_connect(); $db->transBegin();
        $db->table('waterworks_role_permissions')->where('role_id', $role)->delete();
        foreach (array_unique($granted) as $permissionId) if ($db->table('waterworks_permissions')->where('id', $permissionId)->countAllResults() === 1) $db->table('waterworks_role_permissions')->insert(['role_id' => $role, 'permission_id' => $permissionId, 'created_at' => gmdate('Y-m-d H:i:s')]);
        $menu = $db->table('user_menu')->where('url', 'waterworks')->get()->getRowArray();
        $menuAccess = $menu !== null && $granted !== [] && $db->table('waterworks_role_permissions rp')->join('waterworks_permissions p', 'p.id = rp.permission_id')->where('rp.role_id', $role)->countAllResults() > 0;
        if ($menu !== null) {
            $db->table('user_access')->where(['role_id' => $role, 'menu_id' => $menu['id']])->delete();
            if ($menuAccess) $db->table('user_access')->insert(['role_id' => $role, 'menu_id' => $menu['id']]);
            $categoryAccess = $db->table('user_access')->where(['role_id' => $role, 'menu_category_id' => $menu['menu_category']])->countAllResults() > 0;
            if ($menuAccess && ! $categoryAccess) $db->table('user_access')->insert(['role_id' => $role, 'menu_category_id' => $menu['menu_category']]);
            if (! $menuAccess && $categoryAccess) $db->table('user_access')->where(['role_id' => $role, 'menu_category_id' => $menu['menu_category']])->delete();
        }
        if ($db->transStatus()) $db->transCommit(); else $db->transRollback();
        return redirect()->to(base_url('waterworks/permissions?role=' . $role));
    }

    public function portalRequests()
    {
        $userId = $this->actor(); $portal = new \App\Services\Cims\CimsPortalService();
        return view('citizen_portal/waterworks', [
            'title' => 'Waterworks services', 'citizens' => $portal->linkedCitizens($userId),
            'accounts' => $this->waterworks->portalAccounts($userId), 'requests' => $this->waterworks->portalRequests($userId),
            'types' => WaterworksService::REQUEST_TYPES,
        ]);
    }
    public function portalSubmit()
    {
        try { $this->waterworks->submitPortalRequest($this->actor(), (int) $this->request->getPost('citizen_id'), (string) $this->request->getPost('type_of_service'), $this->request->getPost()); $this->session->setFlashdata('notif_success', 'Waterworks request submitted.'); }
        catch (Throwable $e) { $this->flash($e); }
        return redirect()->to(base_url('citizen-portal/waterworks'));
    }
}
