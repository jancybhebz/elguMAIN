<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class Freepbx extends BaseConfig
{
    /**
     * Default FreePBX base URL (internal municipal LAN).
     */
    public string $baseUrl = 'http://192.168.10.45';

    /**
     * Default OAuth2 token endpoint.
     */
    public string $oauthTokenUrl = 'http://192.168.10.45/admin/api/api/token';

    /**
     * Default GraphQL endpoint.
     */
    public string $graphqlUrl = 'http://192.168.10.45/admin/api/api/gql';

    /**
     * Default space-delimited OAuth2 scopes.
     */
    public string $oauthScopes = 'gql:cdr:read gql:core:read gql:ringgroups:read gql:queues:read';

    /**
     * Strict HTTP/socket timeout in seconds.
     */
    public int $httpTimeout = 4;

    /**
     * SSL verification toggle (plain HTTP on municipal LAN by default).
     */
    public bool $verifySsl = false;

    /**
     * Default AMI host & port.
     */
    public string $amiHost = '192.168.10.45';
    public int $amiPort = 5038;
    public string $amiUser = 'lgu_ci4_originate';
    public int $amiTimeout = 3;

    /**
     * Default SFTP deployment target for TTS prompts.
     */
    public string $sftpHost = '192.168.10.45';
    public int $sftpPort = 22;
    public string $sftpUser = 'lgu-tts-deploy';
    public string $sftpRemotePath = '/var/lib/asterisk/sounds/en/custom/lgu';

    /**
     * Default timezone for FreePBX timestamps.
     */
    public string $pbxTimezone = 'Asia/Manila';

    /**
     * Allowed dial regex (PH mobile, +63, landline, 3-4 digit local extensions).
     */
    public string $allowedDialRegex = '^(09\d{9}|\+639\d{9}|0\d{7,9}|\d{3,4})$';

    /**
     * Cache keys & TTLs.
     */
    public string $settingsCacheKey = 'pbx_settings_all';
    public string $oauthTokenCacheKey = 'pbx_oauth_access_token';
    public int $oauthTokenTtl = 3000;
    public int $screenpopTtl = 45;

    /**
     * Canonical Paete, Laguna barangays for broadcast filtering.
     *
     * @var list<string>
     */
    public array $paeteBarangays = [
        'Bagumbayan',
        'Bangkusay',
        'Ermita',
        'Ibaba del Norte',
        'Ibaba del Sur',
        'Ilaya del Norte',
        'Ilaya del Sur',
        'Maytoong',
        'Quinale',
    ];
}
