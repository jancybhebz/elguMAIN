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
use App\Models\Legislative\SessionModel;
use App\Models\Legislative\TransmittalModel;
use CodeIgniter\Database\BaseConnection;
use DateTimeImmutable;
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
    private SessionModel $sessionModel;
    private TransmittalModel $transmittalModel;
    private DocketGenerator $docketGenerator;
    private QuorumVoteService $quorumVoteService;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db                   = $db ?? db_connect();
        $this->measureModel         = new MeasureModel();
        $this->versionModel         = new MeasureVersionModel();
        $this->authorModel          = new AuthorModel();
        $this->committeeModel       = new CommitteeModel();
        $this->committeeActionModel = new CommitteeActionModel();
        $this->auditLogModel        = new AuditLogModel();
        $this->sessionModel         = new SessionModel();
        $this->transmittalModel     = new TransmittalModel();
        $this->docketGenerator      = new DocketGenerator($this->db);
        $this->quorumVoteService    = new QuorumVoteService($this->db);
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

    /**
     * Evaluate RA 7160 3-Day Clean Copy rule for a target session date.
     *
     * @return array{satisfied:bool,days_elapsed:?int,is_urgent:bool,message:string}
     */
    public function evaluateThreeDayRule(array $measure, string $targetSessionDate): array
    {
        if ((int) ($measure['is_urgent'] ?? 0) === 1) {
            return [
                'satisfied'    => true,
                'days_elapsed' => null,
                'is_urgent'    => true,
                'message'      => 'Waived via Mayor Certification of Urgency.',
            ];
        }

        if (empty($measure['clean_copy_at'])) {
            return [
                'satisfied'    => false,
                'days_elapsed' => 0,
                'is_urgent'    => false,
                'message'      => 'Clean Copy has not been frozen yet.',
            ];
        }

        $cleanDate   = new DateTimeImmutable(substr((string) $measure['clean_copy_at'], 0, 10));
        $sessionDate = new DateTimeImmutable(substr($targetSessionDate, 0, 10));
        $days        = (int) $cleanDate->diff($sessionDate)->format('%r%a');

        return [
            'satisfied'    => $days >= 3,
            'days_elapsed' => $days,
            'is_urgent'    => false,
            'message'      => $days >= 3
                ? "3-Day Rule satisfied ({$days} days since Clean Copy)."
                : "3-Day Rule violation: only {$days} day(s) elapsed since Clean Copy (minimum 3 days required unless certified urgent).",
        ];
    }

    public function isSlottedInSession(array $session, int $measureId): bool
    {
        $oob = is_string($session['order_of_business_json'] ?? null)
            ? json_decode((string) $session['order_of_business_json'], true)
            : ($session['order_of_business_json'] ?? []);

        if (! is_array($oob) || empty($oob['sections']) || ! is_array($oob['sections'])) {
            return false;
        }

        foreach ($oob['sections'] as $items) {
            if (! is_array($items)) {
                continue;
            }
            foreach ($items as $item) {
                $id = is_array($item) ? (int) ($item['measure_id'] ?? 0) : (int) $item;
                if ($id === $measureId) {
                    return true;
                }
            }
        }

        return false;
    }

    /**
     * Save a 2nd Reading floor amendment snapshot.
     */
    public function saveFloorAmendment(
        int $sessionId,
        int $measureId,
        string $bodyHtml,
        string $remarks,
        int $actorUserId,
        string $ipAddress = '127.0.0.1'
    ): int {
        $measure = $this->requireMeasure($measureId);
        $session = $this->sessionModel->find($sessionId);

        try {
            if ($session === null || ! in_array($session['status'], ['IN_SESSION', 'VOTING_OPEN'], true)) {
                throw new StateLockException(LegislativeException::LEG_LOCK_014, 'Session must be IN_SESSION to record floor amendments.');
            }
            if ($measure['status'] !== 'SECOND_READING') {
                throw new StateLockException(LegislativeException::LEG_LOCK_013, 'Floor amendments are only allowed during SECOND_READING.');
            }
            if (! LegislativeRoleFilter::hasRole('SB_SECRETARY', $actorUserId) && ! LegislativeRoleFilter::hasRole('VICE_MAYOR', $actorUserId)) {
                throw new AuthorizationException(LegislativeException::LEG_AUTH_002, 'Only SB Secretary or Vice Mayor may commit floor amendments.');
            }

            $nextNo = $this->versionModel->getNextVersionNo($measureId);
            $versionId = (int) $this->versionModel->insert([
                'measure_id' => $measureId,
                'version_no' => $nextNo,
                'stage'      => '2nd_Reading',
                'body_html'  => $bodyHtml,
                'remarks'    => $remarks ?: 'Floor amendment during 2nd Reading',
                'created_by' => $actorUserId,
                'created_at' => date('Y-m-d H:i:s'),
            ]);

            $this->auditLogModel->record($measureId, 'SECOND_READING', 'SECOND_READING', $actorUserId, [
                'action'     => 'FLOOR_AMENDMENT',
                'session_id' => $sessionId,
                'version_no' => $nextNo,
            ], $ipAddress);

            return $versionId;
        } catch (LegislativeException $e) {
            $this->logBlockedAttempt($measureId, (string) $measure['status'], $actorUserId, $e, $ipAddress);
            throw $e;
        }
    }

    /**
     * Execute plenary floor state transitions under RA 7160.
     */
    public function executeFloorTransition(
        int $sessionId,
        int $measureId,
        string $targetStatus,
        int $actorUserId,
        string $ipAddress = '127.0.0.1'
    ): array {
        $measure = $this->requireMeasure($measureId);
        $session = $this->sessionModel->find($sessionId);
        $from    = (string) $measure['status'];

        try {
            if ($session === null) {
                throw new StateLockException(LegislativeException::LEG_LOCK_015, 'Session not found.');
            }

            if (! in_array($session['status'], ['IN_SESSION', 'VOTING_OPEN', 'VOTING_LOCKED'], true)) {
                throw new StateLockException(LegislativeException::LEG_LOCK_014, 'Session must be active (IN_SESSION) to execute floor transitions.');
            }

            $isSec = LegislativeRoleFilter::hasRole('SB_SECRETARY', $actorUserId);
            $isVm  = LegislativeRoleFilter::hasRole('VICE_MAYOR', $actorUserId);
            if (! $isSec && ! $isVm) {
                throw new AuthorizationException(
                    LegislativeException::LEG_AUTH_002,
                    'Only the Vice Mayor or SB Secretary may execute plenary floor transitions.'
                );
            }

            if (! $this->isSlottedInSession($session, $measureId)) {
                throw new StateLockException(
                    LegislativeException::LEG_LOCK_015,
                    'Measure must be slotted in the active session Order of Business.'
                );
            }

            $totalMembers   = $this->quorumVoteService->getTotalMembersCount($session);
            $presentMembers = $this->quorumVoteService->getPresentMembersCount($session);
            $quorum         = $this->quorumVoteService->computeQuorum($totalMembers, $presentMembers);
            if (! $quorum['has_quorum']) {
                throw new \App\Exceptions\Legislative\StatutoryRuleException(
                    LegislativeException::LEG_RA7160_010,
                    "Quorum not met (RA 7160 Sec. 53): {$presentMembers} present, {$quorum['quorum_required']} required."
                );
            }

            $this->db->transException(true)->transStart();

            if ($from === 'DOCKETED' && $targetStatus === 'FIRST_READING') {
                $this->measureModel->update($measureId, ['status' => 'FIRST_READING']);
            } elseif ($from === 'FIRST_READING' && $targetStatus === 'IN_COMMITTEE') {
                $refCount = $this->committeeActionModel->where('measure_id', $measureId)->countAllResults();
                if ($refCount < 1) {
                    throw new ValidationException(
                        LegislativeException::LEG_VAL_006,
                        'At least 1 committee referral is required to transition FIRST_READING -> IN_COMMITTEE.'
                    );
                }
                $this->measureModel->update($measureId, ['status' => 'IN_COMMITTEE']);
            } elseif ($from === 'CALENDARED_2ND' && $targetStatus === 'SECOND_READING') {
                $this->measureModel->update($measureId, ['status' => 'SECOND_READING']);
            } elseif ($from === 'SECOND_READING' && $targetStatus === 'ADOPTED') {
                if ($measure['type'] !== 'Resolution'
                    || (int) $measure['is_appropriation'] === 1
                    || (int) $measure['is_penal'] === 1) {
                    throw new \App\Exceptions\Legislative\StatutoryRuleException(
                        LegislativeException::LEG_RA7160_011,
                        'Direct 2nd Reading adoption is only permitted for non-appropriation, non-penal Resolutions.'
                    );
                }
                $eval = $this->quorumVoteService->evaluateVotes($sessionId, $measureId, '2nd');
                if (! $eval['passed']) {
                    throw new \App\Exceptions\Legislative\StatutoryRuleException(
                        LegislativeException::LEG_RA7160_011,
                        "2nd Reading vote threshold not met ({$eval['effective_yes']} Yes / {$eval['required_yes']} required)."
                    );
                }
                $this->quorumVoteService->lockVotes($sessionId, $measureId, '2nd', $actorUserId);
                $this->measureModel->update($measureId, ['status' => 'ADOPTED']);
            } elseif ($from === 'SECOND_READING' && $targetStatus === 'THIRD_READING') {
                $now    = date('Y-m-d H:i:s');
                $latest = $this->versionModel->getLatestForMeasure($measureId);
                $nextNo = $this->versionModel->getNextVersionNo($measureId);
                $this->versionModel->insert([
                    'measure_id' => $measureId,
                    'version_no' => $nextNo,
                    'stage'      => 'Clean_Copy',
                    'body_html'  => (string) ($latest['body_html'] ?? ''),
                    'remarks'    => 'Clean Copy frozen upon approval on 2nd Reading',
                    'created_by' => $actorUserId,
                    'created_at' => $now,
                ]);
                $this->measureModel->update($measureId, [
                    'status'        => 'THIRD_READING',
                    'clean_copy_at' => $now,
                ]);
            } elseif ($from === 'THIRD_READING' && $targetStatus === 'TRANSMITTED_MAYOR') {
                $threeDay = $this->evaluateThreeDayRule($measure, (string) $session['session_date']);
                if (! $threeDay['satisfied']) {
                    throw new \App\Exceptions\Legislative\StatutoryRuleException(
                        LegislativeException::LEG_RA7160_009,
                        $threeDay['message']
                    );
                }
                $eval = $this->quorumVoteService->evaluateVotes($sessionId, $measureId, '3rd');
                if (! $eval['passed']) {
                    throw new \App\Exceptions\Legislative\StatutoryRuleException(
                        LegislativeException::LEG_RA7160_011,
                        "3rd Reading vote threshold not met ({$eval['effective_yes']} Yes / {$eval['required_yes']} required)."
                    );
                }
                $this->quorumVoteService->lockVotes($sessionId, $measureId, '3rd', $actorUserId);
                $this->measureModel->update($measureId, ['status' => 'TRANSMITTED_MAYOR']);

                $receivedDate = date('Y-m-d');
                $deadlineDate = (new DateTimeImmutable($receivedDate))->modify('+10 days')->format('Y-m-d');
                $existingTx   = $this->transmittalModel->where(['measure_id' => $measureId, 'target' => 'Mayor'])->first();
                if ($existingTx === null) {
                    $this->transmittalModel->insert([
                        'measure_id'    => $measureId,
                        'target'        => 'Mayor',
                        'date_received' => $receivedDate,
                        'deadline_date' => $deadlineDate,
                        'action_taken'  => 'Pending',
                    ]);
                }
            } elseif ($from === 'VETOED' && $targetStatus === 'VETO_OVERRIDE_PASSED') {
                $eval = $this->quorumVoteService->evaluateVotes($sessionId, $measureId, 'Veto_Override');
                if (! $eval['passed']) {
                    throw new \App\Exceptions\Legislative\StatutoryRuleException(
                        LegislativeException::LEG_RA7160_011,
                        "2/3 Supermajority required to override veto ({$eval['effective_yes']} Yes / {$eval['required_yes']} required)."
                    );
                }
                $this->quorumVoteService->lockVotes($sessionId, $measureId, 'Veto_Override', $actorUserId);
                $this->measureModel->update($measureId, ['status' => 'VETO_OVERRIDE_PASSED']);
            } else {
                throw new StateLockException(
                    LegislativeException::LEG_LOCK_013,
                    "Transition {$from} -> {$targetStatus} is not permitted in plenary floor."
                );
            }

            $this->auditLogModel->record($measureId, $from, $targetStatus, $actorUserId, [
                'session_id' => $sessionId,
            ], $ipAddress);

            $this->db->transComplete();

            return $this->requireMeasure($measureId);
        } catch (LegislativeException $e) {
            $this->logBlockedAttempt($measureId, $from, $actorUserId, $e, $ipAddress);
            throw $e;
        }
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
