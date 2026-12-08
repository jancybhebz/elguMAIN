<?php

namespace App\Filters;

use App\Config\TtsConfig;
use App\Models\ApplicationModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Config\Database;

class TtsPermissionFilter implements FilterInterface
{
    public const ROLE_PERMISSIONS = [
        'TTS_VIEWER' => [
            'tts.studio.access',
            'tts.audio.download',
        ],
        'TTS_CREATOR' => [
            'tts.studio.access',
            'tts.audio.download',
            'tts.synthesize.sync',
            'tts.synthesize.queue',
            'tts.presets.personal',
            'tts.lexicon.personal',
            'tts.audio.delete',
        ],
        'TTS_EDITOR' => [
            'tts.studio.access',
            'tts.audio.download',
            'tts.synthesize.sync',
            'tts.synthesize.queue',
            'tts.presets.personal',
            'tts.presets.shared',
            'tts.lexicon.personal',
            'tts.lexicon.global',
            'tts.audio.delete',
        ],
        'TTS_ADMIN' => [
            'tts.studio.access',
            'tts.audio.download',
            'tts.synthesize.sync',
            'tts.synthesize.queue',
            'tts.presets.personal',
            'tts.presets.shared',
            'tts.lexicon.personal',
            'tts.lexicon.global',
            'tts.audio.delete',
            'tts.settings.manage',
            'tts.audit.view',
        ],
    ];

    public function before(RequestInterface $request, $arguments = null)
    {
        if (session()->get('isLoggedIn') !== true) {
            return $this->unauthenticated($request);
        }

        $required = array_values(array_filter(array_map('trim', (array) ($arguments ?? []))));
        if ($required === []) {
            return $this->denied($request);
        }

        $granted = self::resolveUserPermissions();
        foreach ($required as $perm) {
            if (in_array($perm, $granted, true)) {
                return null;
            }
        }

        return $this->denied($request);
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }

    public static function userHasPermission(string $permission): bool
    {
        return in_array($permission, self::resolveUserPermissions(), true);
    }

    /**
     * Resolves all granted `tts.*` permission keys for the current session user
     * by integrating with `ApplicationModel::resolveSessionRoleIds()`, `user_role`,
     * `tts_settings.tts_role_permission_map`, and `session('permissions')`.
     *
     * @return list<string>
     */
    public static function resolveUserPermissions(): array
    {
        $session = session();
        if ($session->get('isLoggedIn') !== true) {
            return [];
        }

        $roleIds = ApplicationModel::resolveSessionRoleIds();

        // Primary System Administrator (role_id = 1) always holds full TTS_ADMIN permissions.
        if (in_array(1, $roleIds, true)) {
            return self::ROLE_PERMISSIONS['TTS_ADMIN'];
        }

        $granted = [];

        // 1. Check database-backed tts_role_permissions grants (managed via Settings > Role Permissions).
        if ($roleIds !== []) {
            try {
                $db = Database::connect();
                if ($db->tableExists('tts_role_permissions') && $db->tableExists('tts_permissions')) {
                    $rows = $db->table('tts_role_permissions rp')
                        ->select('p.permission_code')
                        ->join('tts_permissions p', 'p.id = rp.permission_id')
                        ->whereIn('rp.role_id', $roleIds)
                        ->get()
                        ->getResultArray();

                    foreach ($rows as $row) {
                        $code = (string) ($row['permission_code'] ?? '');
                        if ($code !== '') {
                            $granted[] = $code;
                        }
                    }

                    return array_values(array_unique($granted));
                }
            } catch (\Throwable $e) {
                log_message('warning', '[TTS_RBAC] DB permission lookup failed: ' . $e->getMessage());
            }
        }

        // 2. Fallback: check session-cached permissions if populated by host RBAC layer.
        $sessionPerms = $session->get('permissions');
        if (is_array($sessionPerms)) {
            foreach ($sessionPerms as $perm) {
                if (is_string($perm) && str_starts_with($perm, 'tts.')) {
                    $granted[] = $perm;
                }
            }
        }

        // 2. Map existing user_role IDs & role names via tts_role_permission_map.
        $config  = new TtsConfig();
        $mapJson = (string) $config->getSetting('tts_role_permission_map', '');
        $map     = json_decode($mapJson, true);
        if (! is_array($map)) {
            $map = [
                'by_role_id'                 => ['1' => 'TTS_ADMIN'],
                'by_role_name'               => [
                    'Administrator'   => 'TTS_ADMIN',
                    'Super Admin'     => 'TTS_ADMIN',
                    'MISO Admin'      => 'TTS_ADMIN',
                    'MISO'            => 'TTS_ADMIN',
                    'Editor'          => 'TTS_EDITOR',
                    'PIO'             => 'TTS_EDITOR',
                    'Department Head' => 'TTS_EDITOR',
                    'Secretary'       => 'TTS_EDITOR',
                    'Creator'         => 'TTS_CREATOR',
                    'Staff'           => 'TTS_CREATOR',
                    'Encoder'         => 'TTS_CREATOR',
                    'Viewer'          => 'TTS_VIEWER',
                ],
                'default_authenticated_role' => 'TTS_CREATOR',
            ];
        }

        $byRoleId   = is_array($map['by_role_id'] ?? null) ? $map['by_role_id'] : [];
        $byRoleName = is_array($map['by_role_name'] ?? null) ? $map['by_role_name'] : [];
        $matchedTtsRoles = [];

        foreach ($roleIds as $rid) {
            $ridKey = (string) $rid;
            if (isset($byRoleId[$ridKey]) && isset(self::ROLE_PERMISSIONS[$byRoleId[$ridKey]])) {
                $matchedTtsRoles[] = $byRoleId[$ridKey];
            }
        }

        if ($roleIds !== []) {
            try {
                $db = Database::connect();
                if ($db->tableExists('user_role')) {
                    $rows = $db->table('user_role')
                        ->select('id, role_name')
                        ->whereIn('id', $roleIds)
                        ->get()
                        ->getResultArray();

                    // Case-insensitive lookup map
                    $lowerNameMap = [];
                    foreach ($byRoleName as $name => $ttsRole) {
                        $lowerNameMap[strtolower(trim((string) $name))] = $ttsRole;
                    }

                    foreach ($rows as $row) {
                        $roleName = strtolower(trim((string) ($row['role_name'] ?? '')));
                        if ($roleName !== '' && isset($lowerNameMap[$roleName])) {
                            $ttsRole = $lowerNameMap[$roleName];
                            if (isset(self::ROLE_PERMISSIONS[$ttsRole])) {
                                $matchedTtsRoles[] = $ttsRole;
                            }
                        }
                    }
                }
            } catch (\Throwable $e) {
                log_message('warning', '[TTS_RBAC] Role lookup failed: ' . $e->getMessage());
            }
        }

        if ($matchedTtsRoles === []) {
            $defaultRole = (string) ($map['default_authenticated_role'] ?? 'TTS_CREATOR');
            if (isset(self::ROLE_PERMISSIONS[$defaultRole])) {
                $matchedTtsRoles[] = $defaultRole;
            }
        }

        foreach (array_unique($matchedTtsRoles) as $ttsRole) {
            foreach (self::ROLE_PERMISSIONS[$ttsRole] ?? [] as $perm) {
                $granted[] = $perm;
            }
        }

        return array_values(array_unique($granted));
    }

    private function isApiRequest(RequestInterface $request): bool
    {
        $path = ltrim($request->getUri()->getPath(), '/');
        return str_starts_with($path, 'tts/api/')
            || str_contains($path, '/tts/api/')
            || $request->isAJAX()
            || str_contains($request->getHeaderLine('Accept'), 'application/json');
    }

    private function unauthenticated(RequestInterface $request): ResponseInterface
    {
        if ($this->isApiRequest($request)) {
            return service('response')->setStatusCode(401)->setJSON([
                'status' => 'error',
                'data'   => null,
                'meta'   => ['csrf_hash' => csrf_hash()],
                'errors' => [['code' => 'UNAUTHENTICATED', 'message' => 'Authentication required.']],
            ]);
        }

        return redirect()->to(base_url('login'));
    }

    private function denied(RequestInterface $request): ResponseInterface
    {
        if ($this->isApiRequest($request)) {
            return service('response')->setStatusCode(403)->setJSON([
                'status' => 'error',
                'data'   => null,
                'meta'   => ['csrf_hash' => csrf_hash()],
                'errors' => [['code' => 'FORBIDDEN', 'message' => 'You do not have permission to perform this TTS action.']],
            ]);
        }

        return service('response')->setStatusCode(403)->setBody(view('pages/commons/forbidden'));
    }
}
