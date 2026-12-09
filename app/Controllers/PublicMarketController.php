<?php

namespace App\Controllers;

use App\Services\PublicMarketService;
use Throwable;

class PublicMarketController extends BaseController
{
    private PublicMarketService $market;
    public function __construct() { $this->market = new PublicMarketService(); }

    private function page(string $view, string $title, array $data = [])
    {
        $roleIds = \App\Models\ApplicationModel::resolveSessionRoleIds();
        $rows = $roleIds === [] ? [] : db_connect()->table('market_role_permissions rp')->select('p.permission_code')->join('market_permissions p', 'p.id = rp.permission_id')->whereIn('rp.role_id', $roleIds)->get()->getResultArray();
        return view($view, array_merge($this->data, ['title' => $title, 'marketPermissions' => array_values(array_unique(array_column($rows, 'permission_code')))], $data));
    }
    private function actor(): int { return (int) $this->session->get('userID'); }
    private function fail(Throwable $e): void { $this->session->setFlashdata('notif_error', $e->getMessage()); }

    public function dashboard() { return $this->page('public_market/dashboard', 'Public Market', ['stats' => $this->market->dashboard(), 'settings' => $this->market->settings()]); }
    public function sections() { return redirect()->to(base_url('public-market/settings?tab=sections')); }
    public function saveSection(int $id = 0) { try { $this->market->saveSection($this->request->getPost(), $this->actor(), $id); $this->session->setFlashdata('notif_success', 'Section saved.'); } catch (Throwable $e) { $this->fail($e); } return redirect()->to(base_url('public-market/settings?tab=sections'))->withInput(); }
    public function stalls() { return redirect()->to(base_url('public-market/settings?tab=stalls')); }
    public function saveStall(int $id = 0) { try { $this->market->saveStall($this->request->getPost(), $this->actor(), $id); $this->session->setFlashdata('notif_success', 'Stall saved.'); } catch (Throwable $e) { $this->fail($e); } return redirect()->to(base_url('public-market/settings?tab=stalls'))->withInput(); }
    public function settings()
    {
        $tab = (string) ($this->request->getGet('tab') ?: 'general');
        if (! in_array($tab, ['general', 'sections', 'stalls'], true)) {
            $tab = 'general';
        }
        return $this->page('public_market/settings', 'Market Settings', [
            'settings' => $this->market->settings(),
            'sections' => $this->market->sections(),
            'stalls' => $this->market->stalls(),
            'activeTab' => $tab,
            'isAdmin' => in_array(1, \App\Models\ApplicationModel::resolveSessionRoleIds(), true),
        ]);
    }
    public function saveSettings()
    {
        try {
            $this->market->saveSettings($this->request->getPost(), $this->actor());
            $this->session->setFlashdata('notif_success', 'Market settings saved.');
        } catch (Throwable $e) {
            $this->fail($e);
        }
        return redirect()->to(base_url('public-market/settings?tab=general'))->withInput();
    }
    public function tenants() { return $this->page('public_market/tenants', 'Market tenants', ['tenants' => $this->market->tenants((string) $this->request->getGet('q')), 'citizens' => $this->market->citizens(), 'keyword' => (string) $this->request->getGet('q')]); }
    public function saveTenant(int $id = 0) { try { $this->market->saveTenant($this->request->getPost(), $this->actor(), $id); $this->session->setFlashdata('notif_success', 'Tenant saved.'); } catch (Throwable $e) { $this->fail($e); } return redirect()->to(base_url('public-market/tenants'))->withInput(); }
    public function assignments() { $assignments = $this->market->assignments((string) $this->request->getGet('q')); $documents = []; foreach (db_connect()->table('market_documents')->orderBy('created_at', 'DESC')->get()->getResultArray() as $doc) $documents[$doc['assignment_id']][] = $doc; return $this->page('public_market/assignments', 'Stall assignments', ['assignments' => $assignments, 'documents' => $documents, 'stalls' => array_filter($this->market->stalls(), static fn ($s) => $s['assignment_id'] === null), 'tenants' => array_filter($this->market->tenants(), static fn ($t) => (int) $t['active'] === 1), 'keyword' => (string) $this->request->getGet('q'), 'settings' => $this->market->settings()]); }
    public function saveAssignment() { try { $id = $this->market->saveAssignment($this->request->getPost(), $this->actor()); $this->session->setFlashdata('notif_success', 'Stall assignment created.'); } catch (Throwable $e) { $this->fail($e); } return redirect()->to(base_url('public-market/assignments')); }
    public function endAssignment(int $id) { try { $this->market->endAssignment($id, $this->actor()); $this->session->setFlashdata('notif_success', 'Assignment ended; its history was retained.'); } catch (Throwable $e) { $this->fail($e); } return redirect()->to(base_url('public-market/assignments')); }
    public function leaseAgreement(int $id)
    {
        $data = $this->market->leaseAgreementData($id);
        if ($data === null) {
            return $this->response->setStatusCode(404)->setBody('Stall assignment not found.');
        }
        $a = $data['assignment'];
        $s = $data['settings'];
        $prefs = $this->data['SystemPreferences'] ?? [];
        $systemName = trim((string) ($prefs['system_name'] ?? $prefs['municipality_name'] ?? 'Municipality of Paete'));
        $lguName = trim((string) ($prefs['lgu_name'] ?? $prefs['municipality_name'] ?? $systemName));
        $agreementNumber = 'PM-' . str_pad((string) $a['id'], 5, '0', STR_PAD_LEFT);
        $tokens = [
            'agreement_number' => $agreementNumber,
            'assignment_id' => (string) $a['id'],
            'status' => ucfirst((string) ($a['status'] ?? 'active')),
            'issued_date' => date('F j, Y'),
            'market_name' => (string) ($s['market_name'] ?? 'Paete Public Market'),
            'market_address' => (string) ($s['market_address'] ?? ''),
            'office_name' => (string) ($s['office_name'] ?? 'Office of the Public Market Administrator'),
            'market_administrator' => (string) ($s['market_administrator'] ?? 'Public Market Administrator'),
            'signatory_title' => (string) ($s['signatory_title'] ?? 'Market Administrator'),
            'lgu_name' => $lguName,
            'system_name' => $systemName,
            'section_name' => (string) ($a['section_name'] ?? ''),
            'stall_number' => (string) ($a['stall_number'] ?? ''),
            'stall_type' => trim((string) ($a['stall_type'] ?? '')) !== '' ? (string) $a['stall_type'] : 'Standard',
            'area_sqm' => $a['area_sqm'] !== null && $a['area_sqm'] !== '' ? number_format((float) $a['area_sqm'], 2) . ' m²' : '—',
            'tenant_name' => (string) ($a['tenant_name'] ?? ''),
            'tenant_type' => ucfirst((string) ($a['tenant_type'] ?? 'individual')),
            'business_name' => trim((string) ($a['business_name'] ?? '')) !== '' ? (string) $a['business_name'] : '—',
            'contact_number' => trim((string) ($a['contact_number'] ?? '')) !== '' ? (string) $a['contact_number'] : '—',
            'email' => trim((string) ($a['email'] ?? '')) !== '' ? (string) $a['email'] : '—',
            'address' => trim((string) ($a['address'] ?? '')) !== '' ? (string) $a['address'] : '—',
            'citizen_cid' => trim((string) ($a['citizen_cid'] ?? '')) !== '' ? (string) $a['citizen_cid'] : '—',
            'lease_start' => (string) ($a['lease_start'] ?? ''),
            'lease_end' => trim((string) ($a['lease_end'] ?? '')) !== '' ? (string) $a['lease_end'] : 'Open ended',
            'monthly_rent' => number_format((float) ($a['monthly_rent'] ?? 0), 2),
            'currency_symbol' => (string) ($s['currency_symbol'] ?? '₱'),
            'terms' => trim((string) ($a['terms'] ?? '')) !== '' ? (string) $a['terms'] : (string) ($s['default_lease_terms'] ?? '—'),
        ];
        $rendered = (new \App\Services\TemplateDesignerService())->render('public-market.lease-agreement', $tokens);
        return view('pages/template_document', [
            'title' => 'Lease Agreement · ' . $agreementNumber,
            'renderedTemplate' => $rendered,
        ]);
    }
    public function uploadDocument(int $assignmentId) { try { $file = $this->request->getFile('document'); if ($file === null) throw new \InvalidArgumentException('Choose a document to upload.'); $this->market->storeDocument($assignmentId, $this->actor(), $file, (string) $this->request->getPost('document_type')); $this->session->setFlashdata('notif_success', 'Document uploaded.'); } catch (Throwable $e) { $this->fail($e); } return redirect()->to(base_url('public-market/assignments')); }
    public function downloadDocument(int $id)
    {
        $doc = $this->market->documentPath($id);
        if ($doc === null) return $this->response->setStatusCode(404)->setBody('Document not found.');
        return $this->response->download($doc['absolute_path'], null)->setFileName($doc['original_name']);
    }
    public function permissions()
    {
        $db = db_connect(); $role = (int) ($this->request->getGet('role') ?: 1);
        return $this->page('public_market/permissions', 'Public Market permissions', [
            'roles' => $db->table('user_role')->orderBy('role_name')->get()->getResultArray(), 'permissions' => $db->table('market_permissions')->orderBy('id')->get()->getResultArray(),
            'selectedRole' => $role, 'grants' => array_column($db->table('market_role_permissions')->select('permission_id')->where('role_id', $role)->get()->getResultArray(), 'permission_id'),
        ]);
    }
    public function savePermissions()
    {
        $db = db_connect(); $role = (int) $this->request->getPost('role_id'); $granted = array_map('intval', (array) $this->request->getPost('permissions'));
        if ($role < 1 || $db->table('user_role')->where('id', $role)->countAllResults() !== 1) { $this->session->setFlashdata('notif_error', 'Choose a valid role.'); return redirect()->back(); }
        $db->transStart(); $db->table('market_role_permissions')->where('role_id', $role)->delete();
        $valid = [];
        foreach (array_unique($granted) as $id) if ($db->table('market_permissions')->where('id', $id)->countAllResults() === 1) { $valid[] = $id; $db->table('market_role_permissions')->insert(['role_id' => $role, 'permission_id' => $id, 'created_at' => gmdate('Y-m-d H:i:s')]); }
        $menu = $db->table('user_menu')->where('url', 'public-market')->get()->getRowArray();
        if ($menu !== null) {
            $hasAccess = $valid !== [];
            $existing = $db->table('user_access')->where(['role_id' => $role, 'menu_id' => $menu['id']])->countAllResults();
            if ($hasAccess && $existing === 0) $db->table('user_access')->insert(['role_id' => $role, 'menu_id' => $menu['id']]);
            if (! $hasAccess && $existing > 0) $db->table('user_access')->where(['role_id' => $role, 'menu_id' => $menu['id']])->delete();
            $category = $db->table('user_menu_category')->where('id', $menu['menu_category'])->get()->getRowArray();
            if ($category !== null) {
                $categoryAccess = $db->table('user_access')->where(['role_id' => $role, 'menu_category_id' => $category['id']])->countAllResults();
                if ($hasAccess && $categoryAccess === 0) $db->table('user_access')->insert(['role_id' => $role, 'menu_category_id' => $category['id']]);
            }
        }
        $db->transComplete(); $this->session->setFlashdata('notif_success', 'Public Market permissions saved.');
        return redirect()->to(base_url('public-market/permissions?role=' . $role));
    }
}
