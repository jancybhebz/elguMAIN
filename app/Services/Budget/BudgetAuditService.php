<?php

namespace App\Services\Budget;

use App\Models\Budget\AuditLogModel;

class BudgetAuditService
{
    public function log(
        ?int $fiscalYearId,
        string $action,
        string $entityType,
        ?int $entityId,
        ?array $before = null,
        ?array $after = null,
        ?int $userId = null,
        ?string $userRole = null
    ): void {
        $session = session();
        $resolvedUserId = $userId ?? (int) ($session->get('userID') ?? 0);
        $resolvedRole = $userRole ?? (string) ($session->get('role_name') ?? $session->get('role') ?? 'system');

        $ip = null;
        try {
            $request = service('request');
            if ($request !== null && method_exists($request, 'getIPAddress')) {
                $ip = (string) $request->getIPAddress();
            }
        } catch (\Throwable) {
            $ip = null;
        }

        $model = new AuditLogModel();
        $model->insert([
            'fiscal_year_id' => $fiscalYearId,
            'user_id'        => $resolvedUserId > 0 ? $resolvedUserId : null,
            'user_role'      => $resolvedRole,
            'action'         => $action,
            'entity_type'    => $entityType,
            'entity_id'      => $entityId,
            'before_json'    => $before !== null ? json_encode($before, JSON_UNESCAPED_UNICODE) : null,
            'after_json'     => $after !== null ? json_encode($after, JSON_UNESCAPED_UNICODE) : null,
            'ip_address'     => $ip,
            'created_at'     => date('Y-m-d H:i:s'),
        ]);
    }
}
