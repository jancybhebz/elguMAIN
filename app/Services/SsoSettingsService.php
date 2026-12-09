<?php

namespace App\Services;

use DOMDocument;
use DOMXPath;
use RuntimeException;
use Throwable;

class SsoSettingsService
{
    public const DEFAULT_METADATA_URL = 'https://login.microsoftonline.com/610cf76e-5e71-4907-9772-95d8347fc8a5/federationmetadata/2007-06/federationmetadata.xml?appid=1d77cc88-e95c-4666-af8c-2b1978bcdb98';

    public function defaults(): array
    {
        return [
            'enabled'       => false,
            'provider'      => 'entra_saml',
            'button_label'  => 'Sign in with Microsoft',
            'metadata_url'  => self::DEFAULT_METADATA_URL,
            'idp_entity_id' => '',
            'idp_sso_url'   => '',
            'idp_slo_url'   => '',
            'idp_x509_cert' => '',
            'sp_entity_id'  => '',
        ];
    }

    public function get(): array
    {
        $defaults = $this->defaults();

        try {
            $db = db_connect();
            if (! $db->tableExists('system_sso_settings')) {
                return $defaults;
            }
            $row = $db->table('system_sso_settings')->where('id', 1)->get()->getRowArray();
        } catch (Throwable $error) {
            log_message('error', 'Unable to load SSO settings: {error}', ['error' => $error->getMessage()]);
            return $defaults;
        }

        if (! $row) {
            return $defaults;
        }

        try {
            $json = service('encrypter')->decrypt(base64_decode((string) $row['settings_encrypted'], true) ?: '');
            $decoded = json_decode($json, true, 32, JSON_THROW_ON_ERROR);
            if (! is_array($decoded)) {
                $decoded = [];
            }
        } catch (Throwable $error) {
            log_message('error', 'Could not decrypt SSO settings: {error}', ['error' => $error->getMessage()]);
            throw new RuntimeException('Saved SSO settings cannot be decrypted. Check the application encryption key.');
        }

        return array_merge($defaults, $decoded, [
            'enabled'  => ! empty($row['enabled']),
            'provider' => (string) ($row['provider'] ?? 'entra_saml'),
        ]);
    }

    public function isEnabled(): bool
    {
        try {
            $settings = $this->get();
            return ! empty($settings['enabled'])
                && $settings['idp_entity_id'] !== ''
                && $settings['idp_sso_url'] !== ''
                && $settings['idp_x509_cert'] !== '';
        } catch (Throwable) {
            return false;
        }
    }

    public function save(array $input): array
    {
        $enabled = ! empty($input['enabled']);
        $provider = trim((string) ($input['provider'] ?? 'entra_saml'));
        if (! in_array($provider, ['entra_saml', 'saml2'], true)) {
            $provider = 'entra_saml';
        }

        $buttonLabel = trim((string) ($input['button_label'] ?? ''));
        if ($buttonLabel === '') {
            $buttonLabel = 'Sign in with Microsoft';
        }

        $metadataUrl = trim((string) ($input['metadata_url'] ?? ''));
        $idpEntityId = trim((string) ($input['idp_entity_id'] ?? ''));
        $idpSsoUrl = trim((string) ($input['idp_sso_url'] ?? ''));
        $idpSloUrl = trim((string) ($input['idp_slo_url'] ?? ''));
        $idpCert = self::normalizeCertificate((string) ($input['idp_x509_cert'] ?? ''));
        $spEntityId = trim((string) ($input['sp_entity_id'] ?? ''));

        if ($metadataUrl !== '' && filter_var($metadataUrl, FILTER_VALIDATE_URL) === false) {
            throw new RuntimeException('Enter a valid Federation Metadata URL.');
        }

        if ($idpSsoUrl !== '' && ! $this->isValidHttpsUrl($idpSsoUrl)) {
            throw new RuntimeException('IdP SSO URL must be a valid HTTPS URL.');
        }

        if ($idpSloUrl !== '' && ! $this->isValidHttpsUrl($idpSloUrl)) {
            throw new RuntimeException('IdP SLO URL must be a valid HTTPS URL.');
        }

        if ($enabled) {
            if ($idpEntityId === '' || $idpSsoUrl === '' || $idpCert === '') {
                throw new RuntimeException('IdP Entity ID, IdP SSO URL, and IdP X.509 Certificate are required when SSO is enabled.');
            }
            if (@openssl_x509_read(self::formatPemCertificate($idpCert)) === false) {
                throw new RuntimeException('The IdP X.509 certificate is not a valid PEM/Base64 X.509 certificate.');
            }
        }

        $payload = [
            'button_label'  => mb_substr($buttonLabel, 0, 80),
            'metadata_url'  => $metadataUrl,
            'idp_entity_id' => $idpEntityId,
            'idp_sso_url'   => $idpSsoUrl,
            'idp_slo_url'   => $idpSloUrl,
            'idp_x509_cert' => $idpCert,
            'sp_entity_id'  => $spEntityId,
        ];

        $encrypted = base64_encode(service('encrypter')->encrypt(json_encode($payload, JSON_THROW_ON_ERROR)));
        $row = [
            'id'                 => 1,
            'enabled'            => $enabled ? 1 : 0,
            'provider'           => $provider,
            'settings_encrypted' => $encrypted,
            'updated_at'         => date('Y-m-d H:i:s'),
        ];

        $db = db_connect();
        $existing = $db->table('system_sso_settings')->where('id', 1)->countAllResults();
        if ($existing > 0) {
            $db->table('system_sso_settings')->where('id', 1)->update($row);
        } else {
            $db->table('system_sso_settings')->insert($row);
        }

        return $this->get();
    }

    public function fetchMetadataFromUrl(string $url): array
    {
        $url = trim($url);
        if (! $this->isValidHttpsUrl($url)) {
            throw new RuntimeException('Federation Metadata URL must be a valid HTTPS URL.');
        }

        if (! function_exists('curl_init')) {
            throw new RuntimeException('PHP cURL extension is required to fetch metadata.');
        }

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_FOLLOWLOCATION => false,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_SSL_VERIFYHOST => 2,
            CURLOPT_HTTPHEADER     => ['Accept: application/xml, text/xml'],
        ]);
        if (defined('CURLSSLOPT_NATIVE_CA') && ini_get('curl.cainfo') === '') {
            curl_setopt($ch, CURLOPT_SSL_OPTIONS, CURLSSLOPT_NATIVE_CA);
        }

        $body = curl_exec($ch);
        $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($body === false || $body === '') {
            throw new RuntimeException('Failed to fetch federation metadata' . ($curlError !== '' ? ': ' . $curlError : '.'));
        }
        if ($status < 200 || $status >= 300) {
            throw new RuntimeException('Metadata endpoint returned HTTP ' . $status . '.');
        }

        return $this->parseMetadataXml($body);
    }

    public function parseMetadataXml(string $xmlContent): array
    {
        $dom = new DOMDocument();
        $previousErrors = libxml_use_internal_errors(true);
        $loaded = $dom->loadXML($xmlContent, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
        libxml_clear_errors();
        libxml_use_internal_errors($previousErrors);

        if (! $loaded) {
            throw new RuntimeException('Federation metadata response is not valid XML.');
        }

        $xpath = new DOMXPath($dom);
        $xpath->registerNamespace('md', 'urn:oasis:names:tc:SAML:2.0:metadata');
        $xpath->registerNamespace('ds', 'http://www.w3.org/2000/09/xmldsig#');

        $entityNode = $xpath->query('//md:EntityDescriptor')->item(0);
        if (! $entityNode) {
            throw new RuntimeException('Federation metadata does not contain an EntityDescriptor.');
        }

        $entityId = trim((string) $entityNode->attributes?->getNamedItem('entityID')?->nodeValue);

        $ssoUrl = '';
        foreach ($xpath->query('//md:IDPSSODescriptor/md:SingleSignOnService') as $node) {
            $binding = (string) $node->attributes?->getNamedItem('Binding')?->nodeValue;
            $location = trim((string) $node->attributes?->getNamedItem('Location')?->nodeValue);
            if ($location === '') {
                continue;
            }
            if ($binding === 'urn:oasis:names:tc:SAML:2.0:bindings:HTTP-Redirect') {
                $ssoUrl = $location;
                break;
            }
            if ($ssoUrl === '') {
                $ssoUrl = $location;
            }
        }

        $sloUrl = '';
        foreach ($xpath->query('//md:IDPSSODescriptor/md:SingleLogoutService') as $node) {
            $binding = (string) $node->attributes?->getNamedItem('Binding')?->nodeValue;
            $location = trim((string) $node->attributes?->getNamedItem('Location')?->nodeValue);
            if ($location === '') {
                continue;
            }
            if ($binding === 'urn:oasis:names:tc:SAML:2.0:bindings:HTTP-Redirect') {
                $sloUrl = $location;
                break;
            }
            if ($sloUrl === '') {
                $sloUrl = $location;
            }
        }

        $certNode = $xpath->query("//md:IDPSSODescriptor/md:KeyDescriptor[@use='signing']//ds:X509Certificate")->item(0)
            ?? $xpath->query('//md:IDPSSODescriptor/md:KeyDescriptor//ds:X509Certificate')->item(0);
        $cert = $certNode ? self::normalizeCertificate($certNode->textContent) : '';

        if ($entityId === '' || $ssoUrl === '' || $cert === '') {
            throw new RuntimeException('Federation metadata is missing required SAML 2.0 Entity ID, SSO URL, or signing certificate.');
        }

        return [
            'idp_entity_id' => $entityId,
            'idp_sso_url'   => $ssoUrl,
            'idp_slo_url'   => $sloUrl,
            'idp_x509_cert' => $cert,
        ];
    }

    public static function normalizeCertificate(string $cert): string
    {
        $stripped = str_replace(['-----BEGIN CERTIFICATE-----', '-----END CERTIFICATE-----'], '', $cert);
        return preg_replace('/\s+/', '', trim($stripped)) ?? '';
    }

    public static function formatPemCertificate(string $cert): string
    {
        $clean = self::normalizeCertificate($cert);
        return "-----BEGIN CERTIFICATE-----\n" . chunk_split($clean, 64, "\n") . "-----END CERTIFICATE-----\n";
    }

    private function isValidHttpsUrl(string $url): bool
    {
        return filter_var($url, FILTER_VALIDATE_URL) !== false
            && strtolower((string) parse_url($url, PHP_URL_SCHEME)) === 'https';
    }
}
