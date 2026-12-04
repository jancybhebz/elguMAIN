<?php

namespace App\Services\Miso;

use CodeIgniter\Database\BaseConnection;
use League\OAuth2\Client\Provider\GenericProvider;
use RuntimeException;

class EntraOidcService
{
    private BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? db_connect();
    }

    public function isEnabled(): bool
    {
        return $this->getSetting('entra_oidc_enabled') === '1'
            && $this->getSetting('entra_tenant_id') !== ''
            && $this->getSetting('entra_client_id') !== '';
    }

    /**
     * Generate PKCE code verifier/challenge and Microsoft Entra authorization URL.
     */
    public function buildAuthorizationRequest(string $redirectUri): array
    {
        if (! $this->isEnabled()) {
            throw new RuntimeException('Microsoft Entra ID OIDC sign-in is not enabled.');
        }

        $verifier = rtrim(strtr(base64_encode(random_bytes(32)), '+/', '-_'), '=');
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');

        $provider = $this->createProvider($redirectUri);
        $authUrl = $provider->getAuthorizationUrl([
            'scope' => 'openid profile email',
            'code_challenge' => $challenge,
            'code_challenge_method' => 'S256',
        ]);

        return [
            'url' => $authUrl,
            'state' => $provider->getState(),
            'code_verifier' => $verifier,
        ];
    }

    /**
     * Exchange authorization code + PKCE verifier and resolve local CI4 user.
     */
    public function authenticateCallback(string $code, string $codeVerifier, string $redirectUri): array
    {
        $provider = $this->createProvider($redirectUri);
        $token = $provider->getAccessToken('authorization_code', [
            'code' => $code,
            'code_verifier' => $codeVerifier,
        ]);

        $owner = $provider->getResourceOwner($token)->toArray();
        $email = strtolower(trim((string) ($owner['email'] ?? $owner['preferred_username'] ?? $owner['upn'] ?? '')));
        if ($email === '') {
            throw new RuntimeException('Microsoft Entra ID did not return an email/UPN claim.');
        }

        $user = $this->db->table('users')
            ->groupStart()
            ->where('LOWER(email)', $email)
            ->orWhere('LOWER(username)', $email)
            ->groupEnd()
            ->where('is_active', 1)
            ->get()
            ->getRowArray();

        if ($user === null) {
            throw new RuntimeException("No active local account matches Entra identity '{$email}'.");
        }

        return $user;
    }

    private function createProvider(string $redirectUri): GenericProvider
    {
        $tenant = $this->getSetting('entra_tenant_id');
        return new GenericProvider([
            'clientId' => $this->getSetting('entra_client_id'),
            'clientSecret' => $this->getSetting('entra_client_secret'),
            'redirectUri' => $redirectUri,
            'urlAuthorize' => "https://login.microsoftonline.com/{$tenant}/oauth2/v2.0/authorize",
            'urlAccessToken' => "https://login.microsoftonline.com/{$tenant}/oauth2/v2.0/token",
            'urlResourceOwnerDetails' => 'https://graph.microsoft.com/oidc/userinfo',
        ]);
    }

    private function getSetting(string $key): string
    {
        if (! $this->db->tableExists('miso_settings')) {
            return '';
        }
        $row = $this->db->table('miso_settings')->where('setting_key', $key)->get()->getRowArray();
        return trim((string) ($row['setting_value'] ?? ''));
    }
}
