<?php

namespace App\Controllers;

class Auth extends BaseController
{
    public function index()
    {
        if ($this->session->get('isLoggedIn') === true) {
            return redirect()->to(base_url($this->homeForRole()));
        }

        if (! $this->request->is('post')) {
            $ssoService = new \App\Services\SsoSettingsService();
            $ssoSettings = $ssoService->get();

            return view('pages/commons/login', array_merge($this->data, [
                'title'            => 'Sign in',
                'ssoEnabled'       => $ssoService->isEnabled(),
                'ssoButtonLabel'   => $ssoSettings['button_label'] ?? 'Sign in with Microsoft',
                'entraOidcEnabled' => (new \App\Services\Miso\EntraOidcService())->isEnabled(),
            ]));
        }

        if (! $this->validate([
            'inputEmail'    => 'required|valid_email|max_length[255]',
            'inputPassword' => 'required|max_length[4096]',
        ])) {
            $this->session->setFlashdata('notif_error', 'Enter a valid email and password.');

            return redirect()->to(base_url('login'))->withInput();
        }

        $email    = trim((string) $this->request->getPost('inputEmail'));
        $password = (string) $this->request->getPost('inputPassword');
        $user     = $this->ApplicationModel->getUser(username: $email);

        if ($user === null || ! password_verify($password, $user['password'])) {
            $this->session->setFlashdata('notif_error', 'Your email or password is incorrect.');

            return redirect()->to(base_url('login'))->withInput();
        }

        $this->session->regenerate(true);
        $this->session->set([
            'userID'      => (int) $user['userID'],
            'username'    => $user['username'],
            'role'        => (int) $user['role'],
            'roles'       => $user['role_ids'] ?? [(int) $user['role']],
            'isLoggedIn'  => true,
        ]);

        return redirect()->to(base_url($this->homeForRole()));
    }

    public function logout()
    {
        $authMethod = (string) $this->session->get('auth_method');
        $ssoNameId  = (string) $this->session->get('sso_name_id');
        $this->session->destroy();

        if ($authMethod === 'sso' && $ssoNameId !== '') {
            try {
                $ssoService = new \App\Services\SsoSettingsService();
                $settings   = $ssoService->get();
                if (! empty($settings['enabled']) && ! empty($settings['idp_slo_url'])) {
                    $samlService = new \App\Services\SamlSsoService();
                    $spEntityId  = $this->resolveSpEntityId($settings);
                    $logoutUrl   = $samlService->buildLogoutRequestUrl(
                        $settings,
                        $spEntityId,
                        $ssoNameId,
                        $samlService->generateRequestId()
                    );
                    if ($logoutUrl !== null) {
                        return redirect()->to($logoutUrl);
                    }
                }
            } catch (\Throwable $error) {
                log_message('warning', 'SSO logout redirect skipped: {message}', ['message' => $error->getMessage()]);
            }
        }

        return redirect()->to(base_url('login'));
    }

    public function ssoLogin()
    {
        if ($this->session->get('isLoggedIn') === true) {
            return redirect()->to(base_url($this->homeForRole()));
        }

        $ssoService = new \App\Services\SsoSettingsService();
        if (! $ssoService->isEnabled()) {
            $this->session->setFlashdata('notif_error', 'Single Sign-On (SSO) is currently disabled.');
            return redirect()->to(base_url('login'));
        }

        try {
            $settings    = $ssoService->get();
            $samlService = new \App\Services\SamlSsoService();
            $requestId   = $samlService->generateRequestId();
            $this->session->set('sso_request_id', $requestId);

            $url = $samlService->buildAuthnRequestUrl(
                $settings,
                site_url('auth/sso/acs'),
                $this->resolveSpEntityId($settings),
                $requestId
            );

            return redirect()->to($url);
        } catch (\Throwable $error) {
            log_message('error', 'SSO login initiation failed: {message}', ['message' => $error->getMessage()]);
            $this->session->setFlashdata('notif_error', 'Unable to start SSO sign-in. Please try again or contact an administrator.');
            return redirect()->to(base_url('login'));
        }
    }

    public function ssoAcs()
    {
        $ssoService = new \App\Services\SsoSettingsService();
        if (! $ssoService->isEnabled()) {
            $this->session->setFlashdata('notif_error', 'Single Sign-On (SSO) is currently disabled.');
            return redirect()->to(base_url('login'));
        }

        $samlResponse = (string) $this->request->getPost('SAMLResponse');
        if ($samlResponse === '') {
            $this->session->setFlashdata('notif_error', 'Missing SAML response from identity provider.');
            return redirect()->to(base_url('login'));
        }

        $expectedRequestId = (string) $this->session->get('sso_request_id');
        $this->session->remove('sso_request_id');

        try {
            $settings    = $ssoService->get();
            $samlService = new \App\Services\SamlSsoService();
            $assertion   = $samlService->validateResponse(
                $samlResponse,
                $settings,
                site_url('auth/sso/acs'),
                $this->resolveSpEntityId($settings),
                $expectedRequestId !== '' ? $expectedRequestId : null
            );
        } catch (\Throwable $error) {
            log_message('warning', 'SSO ACS validation failed: {message}', ['message' => $error->getMessage()]);
            $this->session->setFlashdata('notif_error', 'SSO authentication could not be verified: ' . $error->getMessage());
            return redirect()->to(base_url('login'));
        }

        $user = $this->ApplicationModel->getUser(username: $assertion['email']);
        if ($user === null) {
            $this->session->setFlashdata('notif_error', 'No local account matches ' . $assertion['email'] . '. Ask an administrator to create your account first.');
            return redirect()->to(base_url('login'));
        }

        $this->session->regenerate(true);
        $this->session->set([
            'userID'      => (int) $user['userID'],
            'username'    => $user['username'],
            'role'        => (int) $user['role'],
            'roles'       => $user['role_ids'] ?? [(int) $user['role']],
            'isLoggedIn'  => true,
            'auth_method' => 'sso',
            'sso_name_id' => $assertion['nameId'],
        ]);

        return redirect()->to(base_url($this->homeForRole()));
    }

    public function ssoMetadata()
    {
        $settings    = (new \App\Services\SsoSettingsService())->get();
        $samlService = new \App\Services\SamlSsoService();
        $xml         = $samlService->buildSpMetadataXml(
            $this->resolveSpEntityId($settings),
            site_url('auth/sso/acs'),
            site_url('auth/sso/sls')
        );

        return $this->response
            ->setHeader('Content-Type', 'application/samlmetadata+xml; charset=UTF-8')
            ->setBody($xml);
    }

    public function ssoSls()
    {
        $this->session->destroy();
        $this->session->setFlashdata('notif_success', 'You have been signed out.');

        return redirect()->to(base_url('login'));
    }

    private function resolveSpEntityId(array $settings): string
    {
        $configured = trim((string) ($settings['sp_entity_id'] ?? ''));
        return $configured !== '' ? $configured : site_url('auth/sso/metadata');
    }

    public function forbiddenPage()
    {
        return $this->response->setStatusCode(403)->setBody(view('pages/commons/forbidden', array_merge($this->data, [
            'title' => 'Forbidden',
        ])));
    }

    private function homeForRole(): string
    {
        return 'dashboard';
    }
}
