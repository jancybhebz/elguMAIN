<?php

namespace App\Models;

use CodeIgniter\Database\BaseBuilder;
use CodeIgniter\Model;

class PbxCallLogModel extends Model
{
    protected $table         = 'lgu_pbx_call_logs';
    protected $primaryKey    = 'id';
    protected $returnType    = 'array';
    protected $useTimestamps = true;
    protected $allowedFields = [
        'pbx_uniqueid',
        'pbx_linkedid',
        'call_direction',
        'caller_number',
        'caller_name',
        'dialed_number',
        'office_code',
        'handled_by_user_id',
        'linked_reference_type',
        'linked_reference_id',
        'call_started_at',
        'duration_sec',
        'billsec',
        'disposition',
        'recording_file',
        'sync_source',
        'raw_payload',
    ];

    /**
     * Applies RBAC row-level visibility scope for the given user.
     */
    public function scopedForUser(int $userId, PbxPermissionModel $permModel): self
    {
        if ($permModel->userHasAny(['pbx.calls.view_all'])) {
            return $this;
        }

        if ($permModel->userHasAny(['pbx.calls.view_office'])) {
            $ext = (new PbxUserExtensionModel())->getForUser($userId);
            $officeCode = trim((string) ($ext['office_code'] ?? ''));

            if ($officeCode !== '') {
                $this->groupStart()
                    ->where('office_code', $officeCode)
                    ->orWhere('handled_by_user_id', $userId)
                    ->groupEnd();
                return $this;
            }
        }

        if ($permModel->userHasAny(['pbx.calls.view_own'])) {
            $this->where('handled_by_user_id', $userId);
            return $this;
        }

        // No view permission -> empty result set
        $this->where('1', '0', false);
        return $this;
    }

    /**
     * Returns KPI summary counts for the call logs viewer.
     *
     * @return array{total: int, answered: int, missed_unresolved: int, avg_billsec: int}
     */
    public function getKpiSummary(int $userId, PbxPermissionModel $permModel): array
    {
        $builder = $this->db->table($this->table);
        $this->applyScopeToBuilder($builder, $userId, $permModel);

        $row = $builder->select(
            'COUNT(*) AS total, '
            . "SUM(CASE WHEN disposition = 'ANSWERED' THEN 1 ELSE 0 END) AS answered, "
            . "SUM(CASE WHEN disposition IN ('NO ANSWER','BUSY') AND linked_reference_id IS NULL THEN 1 ELSE 0 END) AS missed_unresolved, "
            . 'COALESCE(ROUND(AVG(NULLIF(billsec, 0))), 0) AS avg_billsec'
        )->get()->getRowArray();

        return [
            'total'             => (int) ($row['total'] ?? 0),
            'answered'          => (int) ($row['answered'] ?? 0),
            'missed_unresolved' => (int) ($row['missed_unresolved'] ?? 0),
            'avg_billsec'       => (int) ($row['avg_billsec'] ?? 0),
        ];
    }

    private function applyScopeToBuilder(BaseBuilder $builder, int $userId, PbxPermissionModel $permModel): void
    {
        if ($permModel->userHasAny(['pbx.calls.view_all'])) {
            return;
        }

        if ($permModel->userHasAny(['pbx.calls.view_office'])) {
            $ext = (new PbxUserExtensionModel())->getForUser($userId);
            $officeCode = trim((string) ($ext['office_code'] ?? ''));
            if ($officeCode !== '') {
                $builder->groupStart()
                    ->where('office_code', $officeCode)
                    ->orWhere('handled_by_user_id', $userId)
                    ->groupEnd();
                return;
            }
        }

        if ($permModel->userHasAny(['pbx.calls.view_own'])) {
            $builder->where('handled_by_user_id', $userId);
            return;
        }

        $builder->where('1 = 0', null, false);
    }
}
