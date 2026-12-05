<?php

namespace App\Controllers;

use App\Filters\WaterworksApiAuth;
use App\Models\ApplicationModel;
use App\Services\Waterworks\WaterworksService;
use CodeIgniter\HTTP\ResponseInterface;

/** Stateless JSON API controller for the Waterworks Meter Reader mobile app. */
class WaterworksApiController extends BaseController
{
    private WaterworksService $waterworks;

    public function __construct()
    {
        $this->waterworks = new WaterworksService();
    }

    public function login(): ResponseInterface
    {
        if (! filter_var(env('WATERWORKS_ENABLED', true), FILTER_VALIDATE_BOOLEAN)) {
            return $this->jsonError(404, 'MODULE_UNAVAILABLE', 'Waterworks module is unavailable.');
        }

        $payload = $this->jsonPayload();
        $username = trim((string) ($payload['username'] ?? $payload['email'] ?? ''));
        $password = (string) ($payload['password'] ?? '');
        $deviceId = trim((string) ($payload['device_id'] ?? 'unknown-device'));
        $deviceName = trim((string) ($payload['device_name'] ?? 'Android Meter Reader'));

        if ($username === '' || $password === '') {
            return $this->jsonError(422, 'VALIDATION_ERROR', 'Username and password are required.');
        }

        $appModel = new ApplicationModel();
        $user = $appModel->getUser(username: $username);
        if ($user === null || ! password_verify($password, (string) ($user['password'] ?? ''))) {
            return $this->jsonError(401, 'INVALID_CREDENTIALS', 'Invalid username or password.');
        }

        $userId = (int) ($user['userID'] ?? $user['id'] ?? 0);
        if ($userId <= 0) {
            return $this->jsonError(401, 'INVALID_CREDENTIALS', 'Invalid user account.');
        }
        $roleIds = $appModel->getUserRoleIds($userId, isset($user['role']) ? (int) $user['role'] : null);
        if ($roleIds === []) {
            return $this->jsonError(403, 'FORBIDDEN', 'No roles assigned to this account.');
        }

        $db = db_connect();
        $hasBillingManage = $db->table('waterworks_role_permissions rp')
            ->join('waterworks_permissions p', 'p.id = rp.permission_id')
            ->whereIn('rp.role_id', $roleIds)
            ->where('p.permission_code', 'billing.manage')
            ->countAllResults() > 0;

        if (! $hasBillingManage) {
            return $this->jsonError(403, 'FORBIDDEN', 'Account lacks Waterworks billing.manage permission.');
        }

        $plainToken = bin2hex(random_bytes(32));
        $now = gmdate('Y-m-d H:i:s');
        $expiresAt = gmdate('Y-m-d H:i:s', time() + (30 * 86400));

        $db->table('waterworks_mobile_tokens')->insert([
            'user_id' => $userId,
            'device_id' => mb_substr($deviceId, 0, 100),
            'device_name' => mb_substr($deviceName, 0, 120),
            'token_hash' => hash('sha256', $plainToken),
            'last_used_at' => $now,
            'expires_at' => $expiresAt,
            'revoked_at' => null,
            'created_at' => $now,
        ]);

        return $this->response->setJSON([
            'token' => $plainToken,
            'expires_at' => $expiresAt,
            'user' => [
                'id' => $userId,
                'username' => (string) ($user['username'] ?? $username),
                'fullname' => (string) ($user['fullname'] ?? $username),
            ],
        ]);
    }

    public function logout(): ResponseInterface
    {
        $tokenId = WaterworksApiAuth::tokenId();
        if ($tokenId > 0) {
            db_connect()->table('waterworks_mobile_tokens')
                ->where('id', $tokenId)
                ->update(['revoked_at' => gmdate('Y-m-d H:i:s')]);
        }

        return $this->response->setJSON(['status' => 'logged_out']);
    }

    public function bootstrap(): ResponseInterface
    {
        return $this->response->setJSON($this->waterworks->mobileBootstrap());
    }

    public function accounts(): ResponseInterface
    {
        $filters = [
            'barangay_id' => $this->request->getGet('barangay_id'),
            'area_id' => $this->request->getGet('area_id'),
            'batch_id' => $this->request->getGet('batch_id'),
            'q' => $this->request->getGet('q'),
            'page' => $this->request->getGet('page'),
            'per_page' => $this->request->getGet('per_page'),
        ];

        return $this->response->setJSON($this->waterworks->mobileAccounts($filters));
    }

    public function syncReadings(): ResponseInterface
    {
        $payload = $this->jsonPayload();
        $readings = $payload['readings'] ?? null;
        if (! is_array($readings)) {
            return $this->jsonError(422, 'VALIDATION_ERROR', 'Expected readings array.');
        }

        $actorId = WaterworksApiAuth::userId();
        return $this->response->setJSON($this->waterworks->syncMobileReadings($readings, $actorId));
    }

    private function jsonPayload(): array
    {
        $raw = (string) $this->request->getBody();
        if ($raw !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }
        $post = $this->request->getPost();
        return is_array($post) ? $post : [];
    }

    private function jsonError(int $status, string $code, string $message): ResponseInterface
    {
        return $this->response
            ->setStatusCode($status)
            ->setJSON(['error' => ['code' => $code, 'message' => $message]]);
    }
}
