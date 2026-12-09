<?php

namespace App\Filters;

use App\Exceptions\Legislative\LegislativeException;
use App\Models\ApplicationModel;
use CodeIgniter\Filters\FilterInterface;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Throwable;

class LegislativeRoleFilter implements FilterInterface
{
    public const ROLES = [
        'SB_SECRETARY',
        'VICE_MAYOR',
        'COUNCILOR',
        'COMMITTEE_STAFF',
        'MAYOR',
        'SP_LIAISON',
    ];

    private const ROLE_ALIASES = [
        'SB_SECRETARY'         => 'SB_SECRETARY',
        'SB SECRETARY'         => 'SB_SECRETARY',
        'SECRETARY'            => 'SB_SECRETARY',
        'VICE_MAYOR'           => 'VICE_MAYOR',
        'VICE MAYOR'           => 'VICE_MAYOR',
        'MUNICIPAL VICE MAYOR' => 'VICE_MAYOR',
        'PRESIDING OFFICER'    => 'VICE_MAYOR',
        'COUNCILOR'            => 'COUNCILOR',
        'SB MEMBER'            => 'COUNCILOR',
        'COMMITTEE_STAFF'      => 'COMMITTEE_STAFF',
        'COMMITTEE STAFF'      => 'COMMITTEE_STAFF',
        'MAYOR'                => 'MAYOR',
        'MUNICIPAL MAYOR'      => 'MAYOR',
        'SP_LIAISON'           => 'SP_LIAISON',
        'SP LIAISON'           => 'SP_LIAISON',
    ];

    public function before(RequestInterface $request, $arguments = null)
    {
        if (session()->get('isLoggedIn') !== true) {
            return redirect()->to(base_url('login'));
        }

        $userRoles = self::resolveUserLegislativeRoles();
        $isAdmin   = self::isSystemAdmin();

        if (! $isAdmin && $userRoles === []) {
            return $this->denied($request, 'No legislative role assigned to your account.');
        }

        if (! empty($arguments)) {
            $allowed = array_map(static fn (string $r): string => strtoupper(trim($r)), $arguments);
            if (! $isAdmin && array_intersect($userRoles, $allowed) === []) {
                return $this->denied($request, 'Your legislative role is not permitted to access this resource.');
            }
        }

        return null;
    }

    public function after(RequestInterface $request, ResponseInterface $response, $arguments = null)
    {
    }

    /**
     * Resolve canonical RA 7160 legislative roles for the current session user.
     *
     * @return list<string>
     */
    public static function resolveUserLegislativeRoles(?int $userId = null): array
    {
        $roleIds = [];
        if ($userId !== null && $userId > 0) {
            $roleIds = self::fetchRoleIdsForUser($userId);
        } else {
            $roleIds = ApplicationModel::resolveSessionRoleIds();
        }

        if ($roleIds === []) {
            return [];
        }

        try {
            $rows = db_connect()->table('user_role')
                ->select('role_name')
                ->whereIn('id', $roleIds)
                ->get()
                ->getResultArray();
        } catch (Throwable) {
            return [];
        }

        $resolved = [];
        foreach ($rows as $row) {
            $key = strtoupper(trim((string) ($row['role_name'] ?? '')));
            if (isset(self::ROLE_ALIASES[$key])) {
                $canonical = self::ROLE_ALIASES[$key];
                if (! in_array($canonical, $resolved, true)) {
                    $resolved[] = $canonical;
                }
            }
        }

        return $resolved;
    }

    public static function hasRole(string $role, ?int $userId = null): bool
    {
        if (self::isSystemAdmin($userId)) {
            return true;
        }

        return in_array(strtoupper(trim($role)), self::resolveUserLegislativeRoles($userId), true);
    }

    public static function isSystemAdmin(?int $userId = null): bool
    {
        $roleIds = $userId !== null && $userId > 0
            ? self::fetchRoleIdsForUser($userId)
            : ApplicationModel::resolveSessionRoleIds();

        if ($roleIds === []) {
            return false;
        }

        try {
            $rows = db_connect()->table('user_role')
                ->select('role_name')
                ->whereIn('id', $roleIds)
                ->get()
                ->getResultArray();

            foreach ($rows as $row) {
                $name = strtoupper(trim((string) ($row['role_name'] ?? '')));
                if (in_array($name, ['ADMINISTRATOR', 'ADMIN', 'SUPERADMIN', 'DEVELOPER'], true)) {
                    return true;
                }
            }
        } catch (Throwable) {
            return false;
        }

        return false;
    }

    /**
     * @return list<int>
     */
    private static function fetchRoleIdsForUser(int $userId): array
    {
        try {
            $db = db_connect();
            $ids = [];
            if ($db->tableExists('user_roles')) {
                $rows = $db->table('user_roles')->select('role_id')->where('user_id', $userId)->get()->getResultArray();
                foreach ($rows as $r) {
                    $rid = (int) ($r['role_id'] ?? 0);
                    if ($rid > 0) {
                        $ids[] = $rid;
                    }
                }
            }
            if ($ids === []) {
                $user = $db->table('users')->select('role')->where('id', $userId)->get()->getRowArray();
                $rid  = (int) ($user['role'] ?? 0);
                if ($rid > 0) {
                    $ids[] = $rid;
                }
            }
            return array_values(array_unique($ids));
        } catch (Throwable) {
            return [];
        }
    }

    private function denied(RequestInterface $request, string $message): ResponseInterface
    {
        if (method_exists($request, 'isAJAX') && $request->isAJAX()) {
            return service('response')->setStatusCode(403)->setJSON([
                'success' => false,
                'code'    => LegislativeException::LEG_AUTH_001,
                'message' => $message,
            ]);
        }

        return service('response')->setStatusCode(403)->setBody(view('pages/commons/forbidden'));
    }
}
