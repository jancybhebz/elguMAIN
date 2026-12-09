<?php

namespace App\Controllers\Miso;

use App\Services\Miso\EntraOidcService;
use App\Services\Miso\MisoQrService;
use Throwable;

class PortalController extends BaseMisoController
{
    public function knowledge()
    {
        $db = db_connect();
        $articles = $db->table('miso_knowledge_articles a')
            ->select('a.*, c.name AS category_name')
            ->join('miso_categories c', 'c.id = a.category_id', 'left')
            ->where('a.is_published', 1)
            ->orderBy('a.updated_at', 'DESC')
            ->orderBy('a.created_at', 'DESC')
            ->get()
            ->getResultArray();

        return $this->renderMiso('miso/knowledge/index', 'MISO Knowledge Base', [
            'articles' => $articles,
            'categories' => $db->table('miso_categories')->where('active', 1)->get()->getResultArray(),
        ]);
    }

    public function saveArticle()
    {
        $title = trim((string) $this->request->getPost('title'));
        $content = trim((string) $this->request->getPost('content_html'));
        if ($title === '' || $content === '') {
            $this->session->setFlashdata('notif_error', 'Article title and content are required.');
            return redirect()->to(base_url('miso/knowledge'));
        }

        $slug = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $title), '-')) . '-' . substr(bin2hex(random_bytes(2)), 0, 4);
        $now = gmdate('Y-m-d H:i:s');
        $db = db_connect();
        $db->table('miso_knowledge_articles')->insert([
            'slug' => mb_substr($slug, 0, 120),
            'title' => mb_substr($title, 0, 200),
            'category_id' => $this->request->getPost('category_id') ?: null,
            'audience' => in_array($this->request->getPost('audience'), ['internal', 'employee', 'public'], true) ? $this->request->getPost('audience') : 'employee',
            'content_html' => $content,
            'tags' => trim((string) $this->request->getPost('tags')) ?: null,
            'is_published' => 1,
            'author_id' => $this->actorId() ?: null,
            'created_at' => $now,
        ]);

        $this->session->setFlashdata('notif_success', 'Knowledge base article published.');
        return redirect()->to(base_url('miso/knowledge'));
    }

    /**
     * Public limited-access QR tracking page (no internal diagnostics or PII).
     */
    public function trackPublic(string $token)
    {
        $ticket = (new MisoQrService())->resolvePublicTicket($token);
        return view('miso/portal/track', [
            'title' => 'MISO Ticket Status Tracker',
            'ticket' => $ticket,
        ]);
    }

    public function entraLogin()
    {
        try {
            $oidc = new EntraOidcService();
            $req = $oidc->buildAuthorizationRequest(site_url('auth/entra/callback'));
            $this->session->set('entra_oauth_state', $req['state']);
            $this->session->set('entra_pkce_verifier', $req['code_verifier']);
            return redirect()->to($req['url']);
        } catch (Throwable $e) {
            $this->session->setFlashdata('notif_error', $e->getMessage());
            return redirect()->to(base_url('login'));
        }
    }

    public function entraCallback()
    {
        $state = (string) $this->request->getGet('state');
        $code = (string) $this->request->getGet('code');
        $expectedState = (string) $this->session->get('entra_oauth_state');
        $verifier = (string) $this->session->get('entra_pkce_verifier');
        $this->session->remove(['entra_oauth_state', 'entra_pkce_verifier']);

        if ($state === '' || $state !== $expectedState || $code === '' || $verifier === '') {
            $this->session->setFlashdata('notif_error', 'Invalid Microsoft Entra ID authentication state.');
            return redirect()->to(base_url('login'));
        }

        try {
            $user = (new EntraOidcService())->authenticateCallback($code, $verifier, site_url('auth/entra/callback'));
            $roleIds = $this->ApplicationModel->getUserRoleIds((int) $user['id'], (int) $user['role']);
            $this->session->set([
                'userID' => (int) $user['id'],
                'role' => (int) $user['role'],
                'roles' => $roleIds,
                'fullname' => $user['fullname'],
                'username' => $user['username'],
                'isLoggedIn' => true,
                'auth_method' => 'entra_oidc',
            ]);
            return redirect()->to(base_url('miso/my-dashboard'));
        } catch (Throwable $e) {
            $this->session->setFlashdata('notif_error', 'Microsoft sign-in failed: ' . $e->getMessage());
            return redirect()->to(base_url('login'));
        }
    }
}
