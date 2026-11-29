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
        $rows = db_connect()->table('market_role_permissions rp')->select('p.permission_code')->join('market_permissions p', 'p.id = rp.permission_id')->where('rp.role_id', (int) $this->session->get('role'))->get()->getResultArray();
        return view($view, array_merge($this->data, ['title' => $title, 'marketPermissions' => array_column($rows, 'permission_code')], $data));
    }
    private function actor(): int { return (int) $this->session->get('userID'); }
    private function fail(Throwable $e): void { $this->session->setFlashdata('notif_error', $e->getMessage()); }

    public function dashboard() { return $this->page('public_market/dashboard', 'Public Market', ['stats' => $this->market->dashboard()]); }
    public function sections() { return $this->page('public_market/sections', 'Market sections', ['sections' => $this->market->sections()]); }
    public function saveSection(int $id = 0) { try { $this->market->saveSection($this->request->getPost(), $this->actor(), $id); $this->session->setFlashdata('notif_success', 'Section saved.'); } catch (Throwable $e) { $this->fail($e); } return redirect()->to(base_url('public-market/sections'))->withInput(); }
    public function stalls() { return $this->page('public_market/stalls', 'Market stalls', ['stalls' => $this->market->stalls(), 'sections' => $this->market->sections()]); }
    public function saveStall(int $id = 0) { try { $this->market->saveStall($this->request->getPost(), $this->actor(), $id); $this->session->setFlashdata('notif_success', 'Stall saved.'); } catch (Throwable $e) { $this->fail($e); } return redirect()->to(base_url('public-market/stalls'))->withInput(); }
    public function tenants() { return $this->page('public_market/tenants', 'Market tenants', ['tenants' => $this->market->tenants((string) $this->request->getGet('q')), 'citizens' => $this->market->citizens(), 'keyword' => (string) $this->request->getGet('q')]); }
    public function saveTenant(int $id = 0) { try { $this->market->saveTenant($this->request->getPost(), $this->actor(), $id); $this->session->setFlashdata('notif_success', 'Tenant saved.'); } catch (Throwable $e) { $this->fail($e); } return redirect()->to(base_url('public-market/tenants'))->withInput(); }
    public function assignments() { $assignments = $this->market->assignments((string) $this->request->getGet('q')); $documents = []; foreach (db_connect()->table('market_documents')->orderBy('created_at', 'DESC')->get()->getResultArray() as $doc) $documents[$doc['assignment_id']][] = $doc; return $this->page('public_market/assignments', 'Stall assignments', ['assignments' => $assignments, 'documents' => $documents, 'stalls' => array_filter($this->market->stalls(), static fn ($s) => $s['assignment_id'] === null), 'tenants' => array_filter($this->market->tenants(), static fn ($t) => (int) $t['active'] === 1), 'keyword' => (string) $this->request->getGet('q')]); }
    public function saveAssignment() { try { $id = $this->market->saveAssignment($this->request->getPost(), $this->actor()); $this->session->setFlashdata('notif_success', 'Stall assignment created.'); } catch (Throwable $e) { $this->fail($e); } return redirect()->to(base_url('public-market/assignments')); }
    public function endAssignment(int $id) { try { $this->market->endAssignment($id, $this->actor()); $this->session->setFlashdata('notif_success', 'Assignment ended; its history was retained.'); } catch (Throwable $e) { $this->fail($e); } return redirect()->to(base_url('public-market/assignments')); }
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
