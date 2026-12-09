<?php

namespace App\Filters;

use App\Models\ApplicationModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;

/** Stateless Bearer-token authentication and Waterworks permission check for mobile API routes. */
class WaterworksApiAuth implements FilterInterface
{
    private static ?int $currentUserId = null;
    private static ?int $currentTokenId = null;

    public static function userId(): int
    {
        return self::$currentUserId ?? 0;
    }

    public static function tokenId(): int
    {
        return self::$currentTokenId ?? 0;
    }

    public static function resetContext(): void
    {
        self::$currentUserId = null;
        self::$currentTokenId = null;
    }

    public function before(RequestInterface $request, $arguments = null)
    {
        self::resetContext();

        if (! filter_var(env('WATERWORKS_ENABLED', true), FILTER_VALIDATE_BOOLEAN)) {
            return $this->jsonError(404, 'MODULE_UNAVAILABLE', 'Waterworks module is unavailable.');
        }

        $header = $request->getHeaderLine('Authorization');
        if (! preg_match('/^\s*Bearer\s+([A-Za-z0-9\-_]+)\s*$/i', $header, $matches)) {
            return $this->jsonError(401, 'UNAUTHORIZED', 'Missing or invalid Bearer token.');
        }

        $tokenHash = hash('sha256', $matches[1]);
        $db = db_connect();
        $now = gmdate('Y-m-d H:i:s');

        $tokenRow = $db->table('waterworks_mobile_tokens')
            ->where('token_hash', $tokenHash)
            ->where('revoked_at IS NULL', null, false)
            ->where('expires_at >', $now)
            ->get()
            ->getRowArray();

        if ($tokenRow === null) {
            return $this->jsonError(401, 'INVALID_TOKEN', 'Token is invalid, expired, or revoked.');
        }

        $userId = (int) $tokenRow['user_id'];
        $user = $db->table('users')->where('id', $userId)->get()->getRowArray();
        if ($user === null) {
            return $this->jsonError(401, 'INVALID_TOKEN', 'User account is no longer available.');
        }

        $permission = (string) ($arguments[0] ?? '');
        if ($permission !== '') {
            $appModel = new ApplicationModel();
            $roleIds = $appModel->getUserRoleIds($userId, isset($user['role']) ? (int) $user['role'] : null);
            if ($roleIds === []) {
                return $this->jsonError(403, 'FORBIDDEN', 'No roles assigned to this account.');
            }
            $allowed = $db->table('waterworks_role_permissions rp')
                ->join('waterworks_permissions p', 'p.id = rp.permission_id')
                ->whereIn('rp.role_id', $roleIds)
                ->where('p.permission_code', $permission)
                ->countAllResults() > 0;

            if (! $allowed) {
                return $this->jsonError(403, 'FORBIDDEN', 'You do not have permission to perform this action.');
            }
        }

        self::$currentUserId = $userId;
        self::$currentTokenId = (int) $tokenRow['id'];
        $db->table('waterworks_mobile_tokens')->where('id', self::$currentTokenId)->update(['last_used_at' => $now]);

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }

    private function jsonError(int $status, string $code, string $message): ResponseInterface
    {
        return service('response')
            ->setStatusCode($status)
            ->setJSON(['error' => ['code' => $code, 'message' => $message]]);
    }
}
