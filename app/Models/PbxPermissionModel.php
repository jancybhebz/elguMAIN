<?php

namespace App\Models;

use CodeIgniter\Model;

class PbxPermissionModel extends Model
{
    protected $table         = 'lgu_pbx_role_permissions';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'role_id',
        'permission_key',
    ];

    public const ALL_PERMISSIONS = [
        'pbx.settings.view',
        'pbx.settings.manage',
        'pbx.routing.manage',
        'pbx.calls.view_own',
        'pbx.calls.view_office',
        'pbx.calls.view_all',
        'pbx.recordings.play',
        'pbx.calls.originate',
        'pbx.tts.manage',
        'pbx.broadcast.manage',
        'pbx.pii.unmask',
    ];

    /**
     * Checks if the current session's resolved role IDs hold any of the required permission keys.
     *
     * @param list<string> $required
     */
    public function userHasAny(array $required): bool
    {
        $roleIds = ApplicationModel::resolveSessionRoleIds();
        if ($roleIds === [] || $required === []) {
            return false;
        }

        // Primary System Administrator (role_id = 1) always retains full PBX access
        if (in_array(1, $roleIds, true)) {
            return true;
        }

        try {
            return $this->whereIn('role_id', $roleIds)
                ->whereIn('permission_key', $required)
                ->countAllResults() > 0;
        } catch (\Throwable $e) {
            log_message('error', '[PBX] Permission check failed: ' . $e->getMessage());
            return false;
        }
    }

    /**
     * Records an RA 10173 PII reveal, unmasked export, or telephony audit event.
     */
    public function logAudit(
        string $action,
        ?string $targetType = null,
        ?int $targetId = null,
        ?string $officeCode = null,
        ?string $details = null
    ): void {
        $session = session();
        $userId = (int) ($session->get('userID') ?? 0);
        $ip = null;
        try {
            $ip = service('request')->getIPAddress();
        } catch (\Throwable) {
            $ip = 'cli';
        }

        try {
            $this->db->table('lgu_pbx_audit_logs')->insert([
                'user_id'     => $userId > 0 ? $userId : null,
                'action'      => $action,
                'target_type' => $targetType,
                'target_id'   => $targetId,
                'office_code' => $officeCode,
                'details'     => $details,
                'ip_address'  => $ip,
                'created_at'  => date('Y-m-d H:i:s'),
            ]);
        } catch (\Throwable $e) {
            log_message('warning', '[PBX] Audit log DB insert failed: ' . $e->getMessage());
        }

        log_message('info', sprintf(
            '[PBX_AUDIT] user=%d action=%s target=%s:%s office=%s ip=%s %s',
            $userId,
            $action,
            (string) $targetType,
            (string) $targetId,
            (string) $officeCode,
            (string) $ip,
            (string) $details
        ));
    }
}
