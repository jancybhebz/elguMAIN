<?php

namespace App\Services\Legislative;

use App\Exceptions\Legislative\AuthorizationException;
use App\Exceptions\Legislative\LegislativeException;
use App\Exceptions\Legislative\StateLockException;
use App\Exceptions\Legislative\ValidationException;
use App\Filters\LegislativeRoleFilter;
use App\Libraries\Legislative\DocketGenerator;
use App\Models\Legislative\AuditLogModel;
use App\Models\Legislative\AuthorModel;
use App\Models\Legislative\CommitteeActionModel;
use App\Models\Legislative\CommitteeModel;
use App\Models\Legislative\MeasureModel;
use App\Models\Legislative\MeasureVersionModel;
use CodeIgniter\Database\BaseConnection;
use Throwable;

class WorkflowEngineService
{
    private BaseConnection $db;
    private MeasureModel $measureModel;
    private MeasureVersionModel $versionModel;
    private AuthorModel $authorModel;
    private CommitteeModel $committeeModel;
    private CommitteeActionModel $committeeActionModel;
    private AuditLogModel $auditLogModel;
    private DocketGenerator $docketGenerator;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db                   = $db ?? db_connect();
        $this->measureModel         = new MeasureModel();
        $this->versionModel         = new MeasureVersionModel();
        $this->authorModel          = new AuthorModel();
        $this->committeeModel       = new CommitteeModel();
        $this->committeeActionModel = new CommitteeActionModel();
        $this->auditLogModel        = new AuditLogModel();
        $this->docketGenerator      = new DocketGenerator($this->db);
    }

    /**
     * DRAFT -> DOCKETED
     * Requires SB_SECRETARY, a Draft version, and a Principal (or Executive_Endorsement) author.
     * Atomically assigns ORD-YYYY-XXX or RES-YYYY-XXX via SELECT ... FOR UPDATE.
     */
    public function docketMeasure(int $measureId, int $actorUserId, string $ipAddress = '127.0.0.1'): array
    {
        $measure = $this->requireMeasure($measureId);

        try {
            if (! LegislativeRoleFilter::hasRole('SB_SECRETARY', $actorUserId)) {
                throw new AuthorizationException(
                    LegislativeException::LEG_AUTH_002,
                    'Only the SB Secretary may docket a legislative measure.'
                );
            }

            if ($measure['status'] !== 'DRAFT') {
                throw new StateLockException(
                    LegislativeException::LEG_LOCK_013,
                    'Only DRAFT measures can be docketed.'
                );
            }

            $draftVersion = $this->versionModel->getLatestForMeasure($measureId, 'Draft');
            if ($draftVersion === null) {
                throw new ValidationException(
                    LegislativeException::LEG_VAL_005,
                    'A Draft version is required before docketing.'
                );
            }

            if (! $this->authorModel->hasPrincipalOrExecutiveAuthor($measureId)) {
                throw new ValidationException(
                    LegislativeException::LEG_VAL_005,
                    'A Principal author or Executive Endorsement is required before docketing.'
                );
            }

            $this->db->transException(true)->transStart();

            $docketNo = $measure['docket_no'] ?: $this->docketGenerator->nextDocketNo((string) $measure['type']);

            $this->measureModel->update($measureId, [
                'docket_no' => $docketNo,
                'status'    => 'DOCKETED',
            ]);

            $this->auditLogModel->record($measureId, 'DRAFT', 'DOCKETED', $actorUserId, [
                'docket_no' => $docketNo,
            ], $ipAddress);

            $this->db->transComplete();

            return $this->requireMeasure($measureId);
        } catch (LegislativeException $e) {
            $this->logBlockedAttempt($measureId, (string) $measure['status'], $actorUserId, $e, $ipAddress);
            throw $e;
        }
    }

    /**
     * Attach Mayor's Certification of Urgency (sets is_urgent = 1).
     */
    public function attachUrgencyCertification(
        int $measureId,
        string $filePath,
        int $actorUserId,
        string $ipAddress = '127.0.0.1'
    ): array {
        $measure = $this->requireMeasure($measureId);

        try {
            if (! LegislativeRoleFilter::hasRole('MAYOR', $actorUserId)
                && ! LegislativeRoleFilter::hasRole('SB_SECRETARY', $actorUserId)) {
                throw new AuthorizationException(
                    LegislativeException::LEG_AUTH_002,
                    'Only the Municipal Mayor (or SB Secretary encoding on behalf) may attach a Certification of Urgency.'
                );
            }

            $this->measureModel->update($measureId, [
                'is_urgent'         => 1,
                'urgency_cert_file' => $filePath,
            ]);

            $this->auditLogModel->record(
                $measureId,
                (string) $measure['status'],
                (string) $measure['status'],
                $actorUserId,
                ['action' => 'URGENCY_CERTIFIED', 'file' => $filePath],
                $ipAddress
            );

            return $this->requireMeasure($measureId);
        } catch (LegislativeException $e) {
            $this->logBlockedAttempt($measureId, (string) $measure['status'], $actorUserId, $e, $ipAddress);
            throw $e;
        }
    }

    /**
     * Refer a measure to a standing/special committee (creates leg_committee_actions).
     */
    public function referToCommittee(
        int $measureId,
        int $committeeId,
        string $referralDate,
        ?string $remarks,
        int $actorUserId,
        string $ipAddress = '127.0.0.1'
    ): int {
        $measure   = $this->requireMeasure($measureId);
        $committee = $this->committeeModel->find($committeeId);

        try {
            if ($committee === null) {
                throw new ValidationException(LegislativeException::LEG_VAL_006, 'Target committee not found.');
            }

            if (! LegislativeRoleFilter::hasRole('SB_SECRETARY', $actorUserId)
                && ! LegislativeRoleFilter::hasRole('VICE_MAYOR', $actorUserId)) {
                throw new AuthorizationException(
                    LegislativeException::LEG_AUTH_002,
                    'Only the SB Secretary or Vice Mayor may refer measures to committees.'
                );
            }

            if (! in_array($measure['status'], ['DOCKETED', 'FIRST_READING', 'IN_COMMITTEE'], true)) {
                throw new StateLockException(
                    LegislativeException::LEG_LOCK_013,
                    'Measure must be DOCKETED, FIRST_READING, or IN_COMMITTEE to refer.'
                );
            }

            $actionId = (int) $this->committeeActionModel->insert([
                'measure_id'     => $measureId,
                'committee_id'   => $committeeId,
                'referral_date'  => $referralDate,
                'recommendation' => 'Pending',
                'remarks'        => $remarks,
                'submitted_by'   => $actorUserId,
            ]);

            $this->auditLogModel->record(
                $measureId,
                (string) $measure['status'],
                (string) $measure['status'],
                $actorUserId,
                ['action' => 'COMMITTEE_REFERRAL', 'committee_id' => $committeeId, 'committee_action_id' => $actionId],
                $ipAddress
            );

            return $actionId;
        } catch (LegislativeException $e) {
            $this->logBlockedAttempt($measureId, (string) $measure['status'], $actorUserId, $e, $ipAddress);
            throw $e;
        }
    }

    /**
     * IN_COMMITTEE -> CALENDARED_2ND
     * Blocked unless signed report_file is uploaded with Approve or Amend
     * (if Amend, requires Committee_Amended version in leg_measure_versions).
     * Allowed for chair_user_id of assigned committee (or SB_SECRETARY).
     */
    public function calendarSecondReading(
        int $committeeActionId,
        int $actorUserId,
        string $ipAddress = '127.0.0.1'
    ): array {
        $action = $this->committeeActionModel->find($committeeActionId);
        if ($action === null) {
            throw new ValidationException(LegislativeException::LEG_VAL_006, 'Committee action record not found.');
        }

        $measureId = (int) $action['measure_id'];
        $measure   = $this->requireMeasure($measureId);

        try {
            $isChair = $this->committeeModel->isChair((int) $action['committee_id'], $actorUserId);
            $isSec   = LegislativeRoleFilter::hasRole('SB_SECRETARY', $actorUserId);

            if (! $isChair && ! $isSec) {
                throw new AuthorizationException(
                    LegislativeException::LEG_AUTH_003,
                    'Only the assigned Committee Chair or SB Secretary may endorse a measure for 2nd Reading.'
                );
            }

            if ($measure['status'] !== 'IN_COMMITTEE') {
                throw new StateLockException(
                    LegislativeException::LEG_LOCK_013,
                    'Measure must be IN_COMMITTEE to calendar for 2nd Reading.'
                );
            }

            if (empty($action['report_file']) || ! in_array($action['recommendation'], ['Approve', 'Amend'], true)) {
                throw new ValidationException(
                    LegislativeException::LEG_VAL_006,
                    'A signed Committee Report PDF with Approve or Amend recommendation is required.'
                );
            }

            if ($action['recommendation'] === 'Amend') {
                $amendedVersion = $this->versionModel->getLatestForMeasure($measureId, 'Committee_Amended');
                if ($amendedVersion === null) {
                    throw new ValidationException(
                        LegislativeException::LEG_VAL_006,
                        'Committee recommendation is Amend; a Committee_Amended measure version must be saved first.'
                    );
                }
            }

            $this->db->transException(true)->transStart();

            $this->measureModel->update($measureId, ['status' => 'CALENDARED_2ND']);
            $this->auditLogModel->record($measureId, 'IN_COMMITTEE', 'CALENDARED_2ND', $actorUserId, [
                'committee_action_id' => $committeeActionId,
                'report_no'           => $action['report_no'],
                'recommendation'      => $action['recommendation'],
            ], $ipAddress);

            $this->db->transComplete();

            return $this->requireMeasure($measureId);
        } catch (LegislativeException $e) {
            $this->logBlockedAttempt($measureId, (string) $measure['status'], $actorUserId, $e, $ipAddress);
            throw $e;
        }
    }

    public function requireMeasure(int $measureId): array
    {
        $measure = $this->measureModel->find($measureId);
        if ($measure === null) {
            throw new ValidationException(LegislativeException::LEG_VAL_005, 'Legislative measure not found.');
        }

        return $measure;
    }

    protected function logBlockedAttempt(
        int $measureId,
        string $fromStatus,
        int $actorUserId,
        LegislativeException $exception,
        string $ipAddress
    ): void {
        try {
            $this->auditLogModel->record(
                $measureId,
                $fromStatus,
                'BLOCKED_ATTEMPT',
                $actorUserId > 0 ? $actorUserId : 1,
                [
                    'error_code' => $exception->getErrorCode(),
                    'message'    => $exception->getMessage(),
                    'context'    => $exception->getContext(),
                ],
                $ipAddress
            );
        } catch (Throwable) {
            // Do not mask the primary domain exception if audit logging fails.
        }
    }
}
