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

    /**
     * Transmit an adopted/passed measure to the Municipal Mayor (10-day SLA).
     */
    public function transmitToMayor(int $measureId, int $actorUserId, string $ipAddress = '127.0.0.1'): array
    {
        $measure = $this->requireMeasure($measureId);
        $from    = (string) $measure['status'];

        try {
            if (! LegislativeRoleFilter::hasRole('SB_SECRETARY', $actorUserId)) {
                throw new AuthorizationException(LegislativeException::LEG_AUTH_002, 'Only the SB Secretary may transmit measures to the Mayor.');
            }
            if (! in_array($from, ['THIRD_READING', 'ADOPTED'], true)) {
                throw new StateLockException(LegislativeException::LEG_LOCK_013, 'Measure must be in THIRD_READING or ADOPTED to transmit to the Mayor.');
            }

            $receivedDate = date('Y-m-d');
            $deadlineDate = (new DateTimeImmutable($receivedDate))->modify('+10 days')->format('Y-m-d');

            $this->db->transException(true)->transStart();
            $this->measureModel->update($measureId, ['status' => 'TRANSMITTED_MAYOR']);

            $existing = $this->transmittalModel->where(['measure_id' => $measureId, 'target' => 'Mayor'])->first();
            if ($existing === null) {
                $this->transmittalModel->insert([
                    'measure_id'    => $measureId,
                    'target'        => 'Mayor',
                    'date_received' => $receivedDate,
                    'deadline_date' => $deadlineDate,
                    'action_taken'  => 'Pending',
                ]);
            }

            $this->auditLogModel->record($measureId, $from, 'TRANSMITTED_MAYOR', $actorUserId, [
                'deadline_date' => $deadlineDate,
            ], $ipAddress);
            $this->db->transComplete();

            return $this->requireMeasure($measureId);
        } catch (LegislativeException $e) {
            $this->logBlockedAttempt($measureId, $from, $actorUserId, $e, $ipAddress);
            throw $e;
        }
    }

    /**
     * MAYOR: Record approval or veto (requires written Veto Message PDF) within 10 days.
     */
    public function recordMayorAction(
        int $measureId,
        string $action,
        string $dateActed,
        ?string $vetoFilePath,
        ?string $referenceNo,
        ?string $remarks,
        int $actorUserId,
        string $ipAddress = '127.0.0.1'
    ): array {
        $measure = $this->requireMeasure($measureId);
        $from    = (string) $measure['status'];

        try {
            if (! LegislativeRoleFilter::hasRole('MAYOR', $actorUserId)) {
                throw new AuthorizationException(
                    LegislativeException::LEG_AUTH_002,
                    'Only the Municipal Mayor may record Mayoral approval or veto.'
                );
            }
            if ($from !== 'TRANSMITTED_MAYOR') {
                throw new StateLockException(LegislativeException::LEG_LOCK_013, 'Measure must be in TRANSMITTED_MAYOR.');
            }
            if ($action === 'Vetoed' && empty($vetoFilePath)) {
                throw new ValidationException(
                    LegislativeException::LEG_VAL_007,
                    'A written Veto Message PDF is required when vetoing a measure.'
                );
            }

            $toStatus = $action === 'Vetoed' ? 'VETOED' : 'MAYOR_APPROVED';

            $this->db->transException(true)->transStart();
            $this->measureModel->update($measureId, ['status' => $toStatus]);

            $tx = $this->transmittalModel->where(['measure_id' => $measureId, 'target' => 'Mayor'])->first();
            if ($tx !== null) {
                $this->transmittalModel->update((int) $tx['id'], [
                    'action_taken'    => $action,
                    'date_acted'      => $dateActed,
                    'reference_no'    => $referenceNo,
                    'attachment_file' => $vetoFilePath,
                    'remarks'         => $remarks,
                ]);
            }

            $this->auditLogModel->record($measureId, $from, $toStatus, $actorUserId, [
                'action'       => $action,
                'date_acted'   => $dateActed,
                'reference_no' => $referenceNo,
            ], $ipAddress);
            $this->db->transComplete();

            return $this->requireMeasure($measureId);
        } catch (LegislativeException $e) {
            $this->logBlockedAttempt($measureId, $from, $actorUserId, $e, $ipAddress);
            throw $e;
        }
    }

    /**
     * SB_SECRETARY: Transmit approved/lapsed/overridden ordinance to Sangguniang Panlalawigan (30-day SLA).
     */
    public function transmitToSp(int $measureId, int $actorUserId, string $ipAddress = '127.0.0.1'): array
    {
        $measure = $this->requireMeasure($measureId);
        $from    = (string) $measure['status'];

        try {
            if (! LegislativeRoleFilter::hasRole('SB_SECRETARY', $actorUserId)) {
                throw new AuthorizationException(LegislativeException::LEG_AUTH_002, 'Only the SB Secretary may transmit measures to the Sangguniang Panlalawigan.');
            }
            if (! in_array($from, ['MAYOR_APPROVED', 'VETO_OVERRIDE_PASSED', 'LAPSED_INTO_LAW'], true)) {
                throw new StateLockException(
                    LegislativeException::LEG_LOCK_013,
                    'Measure must be MAYOR_APPROVED, VETO_OVERRIDE_PASSED, or LAPSED_INTO_LAW before SP transmittal.'
                );
            }

            $receivedDate = date('Y-m-d');
            $deadlineDate = (new DateTimeImmutable($receivedDate))->modify('+30 days')->format('Y-m-d');

            $this->db->transException(true)->transStart();
            $this->measureModel->update($measureId, ['status' => 'TRANSMITTED_SP']);

            $existing = $this->transmittalModel->where(['measure_id' => $measureId, 'target' => 'Sangguniang_Panlalawigan'])->first();
            if ($existing === null) {
                $this->transmittalModel->insert([
                    'measure_id'    => $measureId,
                    'target'        => 'Sangguniang_Panlalawigan',
                    'date_received' => $receivedDate,
                    'deadline_date' => $deadlineDate,
                    'action_taken'  => 'Pending',
                ]);
            }

            $this->auditLogModel->record($measureId, $from, 'TRANSMITTED_SP', $actorUserId, [
                'deadline_date' => $deadlineDate,
            ], $ipAddress);
            $this->db->transComplete();

            return $this->requireMeasure($measureId);
        } catch (LegislativeException $e) {
            $this->logBlockedAttempt($measureId, $from, $actorUserId, $e, $ipAddress);
            throw $e;
        }
    }

    /**
     * SP_LIAISON: Record Sangguniang Panlalawigan review outcome within 30 days.
     */
    public function recordSpAction(
        int $measureId,
        string $action,
        string $dateActed,
        string $referenceNo,
        ?string $attachmentFile,
        ?string $remarks,
        int $actorUserId,
        string $ipAddress = '127.0.0.1'
    ): array {
        $measure = $this->requireMeasure($measureId);
        $from    = (string) $measure['status'];

        try {
            if (! LegislativeRoleFilter::hasRole('SP_LIAISON', $actorUserId)) {
                throw new AuthorizationException(LegislativeException::LEG_AUTH_002, 'Only the SP Liaison may record Sangguniang Panlalawigan review actions.');
            }
            if ($from !== 'TRANSMITTED_SP') {
                throw new StateLockException(LegislativeException::LEG_LOCK_013, 'Measure must be in TRANSMITTED_SP.');
            }

            $toStatus = $action === 'Returned_Invalidated' ? 'RETURNED_INVALIDATED' : 'SP_REVIEWED';

            $this->db->transException(true)->transStart();
            $this->measureModel->update($measureId, ['status' => $toStatus]);

            $tx = $this->transmittalModel->where(['measure_id' => $measureId, 'target' => 'Sangguniang_Panlalawigan'])->first();
            if ($tx !== null) {
                $this->transmittalModel->update((int) $tx['id'], [
                    'action_taken'    => $action,
                    'date_acted'      => $dateActed,
                    'reference_no'    => $referenceNo,
                    'attachment_file' => $attachmentFile,
                    'remarks'         => $remarks,
                ]);
            }

            $this->auditLogModel->record($measureId, $from, $toStatus, $actorUserId, [
                'action'       => $action,
                'reference_no' => $referenceNo,
                'date_acted'   => $dateActed,
            ], $ipAddress);
            $this->db->transComplete();

            return $this->requireMeasure($measureId);
        } catch (LegislativeException $e) {
            $this->logBlockedAttempt($measureId, $from, $actorUserId, $e, $ipAddress);
            throw $e;
        }
    }

    /**
     * SB_SECRETARY: Start 21-day bulletin posting period (and record newspaper publication if penal/tax).
     */
    public function startPostingPeriod(
        int $measureId,
        string $postingStartDate,
        ?string $newspaperName,
        ?string $publicationDate,
        int $actorUserId,
        string $ipAddress = '127.0.0.1'
    ): array {
        $measure = $this->requireMeasure($measureId);
        $from    = (string) $measure['status'];

        try {
            if (! LegislativeRoleFilter::hasRole('SB_SECRETARY', $actorUserId)) {
                throw new AuthorizationException(LegislativeException::LEG_AUTH_002, 'Only the SB Secretary may initiate the posting period.');
            }
            if (! in_array($from, ['SP_REVIEWED', 'VALID_BY_LAPSE', 'MAYOR_APPROVED', 'LAPSED_INTO_LAW', 'VETO_OVERRIDE_PASSED', 'ADOPTED'], true)) {
                throw new StateLockException(LegislativeException::LEG_LOCK_013, 'Measure is not eligible for POSTING_PERIOD.');
            }

            $requiresPublication = (int) $measure['is_penal'] === 1 || (int) $measure['is_tax'] === 1;
            if ($requiresPublication && (empty($newspaperName) || empty($publicationDate))) {
                throw new ValidationException(
                    LegislativeException::LEG_VAL_008,
                    'Newspaper name and publication date are mandatory under RA 7160 Sec. 59 for penal or tax ordinances.'
                );
            }

            $this->db->transException(true)->transStart();
            $this->measureModel->update($measureId, [
                'status'             => 'POSTING_PERIOD',
                'posting_start_date' => $postingStartDate,
                'newspaper_name'     => $newspaperName ?: null,
                'publication_date'   => $publicationDate ?: null,
            ]);

            $this->auditLogModel->record($measureId, $from, 'POSTING_PERIOD', $actorUserId, [
                'posting_start_date' => $postingStartDate,
                'newspaper_name'     => $newspaperName,
                'publication_date'   => $publicationDate,
            ], $ipAddress);
            $this->db->transComplete();

            return $this->requireMeasure($measureId);
        } catch (LegislativeException $e) {
            $this->logBlockedAttempt($measureId, $from, $actorUserId, $e, $ipAddress);
            throw $e;
        }
    }

    /**
     * SB_SECRETARY: Enact measure after 21-day posting + 10-day effectivity window.
     * Generates enacted_no, Final version, HMAC-SHA256 verification_hash, and short_token.
     */
    public function enactMeasure(int $measureId, int $actorUserId, string $ipAddress = '127.0.0.1'): array
    {
        $measure = $this->requireMeasure($measureId);
        $from    = (string) $measure['status'];

        try {
            if (! LegislativeRoleFilter::hasRole('SB_SECRETARY', $actorUserId)) {
                throw new AuthorizationException(LegislativeException::LEG_AUTH_002, 'Only the SB Secretary may finalize enactment.');
            }
            if ($from !== 'POSTING_PERIOD') {
                throw new StateLockException(LegislativeException::LEG_LOCK_013, 'Measure must be in POSTING_PERIOD before enactment.');
            }
            if (empty($measure['posting_start_date'])) {
                throw new ValidationException(LegislativeException::LEG_VAL_008, 'Posting start date is missing.');
            }

            $requiresPublication = (int) $measure['is_penal'] === 1 || (int) $measure['is_tax'] === 1;
            if ($requiresPublication && (empty($measure['newspaper_name']) || empty($measure['publication_date']))) {
                throw new ValidationException(
                    LegislativeException::LEG_VAL_008,
                    'Penal or tax ordinances require newspaper publication details before enactment.'
                );
            }

            $postingStart = new DateTimeImmutable((string) $measure['posting_start_date']);
            $today        = new DateTimeImmutable(date('Y-m-d'));
            $daysPosted   = (int) $postingStart->diff($today)->format('%r%a');
            if ($daysPosted < 21) {
                throw new \App\Exceptions\Legislative\StatutoryRuleException(
                    LegislativeException::LEG_RA7160_009,
                    "21-day bulletin posting period not yet completed ({$daysPosted} of 21 days elapsed)."
                );
            }

            $effectivityDate = $postingStart->modify('+21 days')->format('Y-m-d');
            if (! empty($measure['publication_date'])) {
                $pubEff = (new DateTimeImmutable((string) $measure['publication_date']))->modify('+10 days')->format('Y-m-d');
                if ($pubEff > $effectivityDate) {
                    $effectivityDate = $pubEff;
                }
            }

            $this->db->transException(true)->transStart();

            $enactedNo  = $measure['enacted_no'] ?: $this->docketGenerator->nextEnactedNo((string) $measure['type']);
            $shortToken = $measure['short_token'] ?: $this->docketGenerator->generateShortToken(16);
            $latest     = $this->versionModel->getLatestForMeasure($measureId);
            $bodyHtml   = (string) ($latest['body_html'] ?? '');

            $hash = $this->docketGenerator->computeVerificationHash([
                'measure_id'       => $measureId,
                'enacted_no'       => $enactedNo,
                'docket_no'        => $measure['docket_no'],
                'title'            => $measure['title'],
                'effectivity_date' => $effectivityDate,
                'body_sha256'      => hash('sha256', $bodyHtml),
            ]);

            $nextNo = $this->versionModel->getNextVersionNo($measureId);
            $this->versionModel->insert([
                'measure_id' => $measureId,
                'version_no' => $nextNo,
                'stage'      => 'Final',
                'body_html'  => $bodyHtml,
                'remarks'    => "Final enacted text ({$enactedNo})",
                'created_by' => $actorUserId,
                'created_at' => date('Y-m-d H:i:s'),
            ]);

            $this->measureModel->update($measureId, [
                'status'            => 'ENACTED_EFFECTIVE',
                'enacted_no'        => $enactedNo,
                'effectivity_date'  => $effectivityDate,
                'verification_hash' => $hash,
                'short_token'       => $shortToken,
            ]);

            $this->auditLogModel->record($measureId, $from, 'ENACTED_EFFECTIVE', $actorUserId, [
                'enacted_no'       => $enactedNo,
                'effectivity_date' => $effectivityDate,
                'short_token'      => $shortToken,
            ], $ipAddress);

            $this->db->transComplete();

            return $this->requireMeasure($measureId);
        } catch (LegislativeException $e) {
            $this->logBlockedAttempt($measureId, $from, $actorUserId, $e, $ipAddress);
            throw $e;
        }
    }

    /**
     * Evaluate SLA deadlines for Mayor (Day 7 warning / Day 11 auto-lapse),
     * SP (Day 25 warning / Day 31 auto-lapse), and 21-day posting milestones.
     *
     * @return array<string, list<array<string, mixed>>>
     */
    public function processSlaDeadlines(bool $dryRun = false, ?int $systemUserId = null): array
    {
        $today   = new DateTimeImmutable(date('Y-m-d'));
        $actorId = $systemUserId ?? $this->resolveSystemActorId();

        $report = [
            'mayor_day7_warnings' => [],
            'mayor_day11_lapsed'  => [],
            'sp_day25_warnings'   => [],
            'sp_day31_lapsed'     => [],
            'posting_ready'       => [],
        ];

        $mayorPending = $this->transmittalModel->getPendingByTarget('Mayor');
        foreach ($mayorPending as $tx) {
            $received = new DateTimeImmutable((string) $tx['date_received']);
            $elapsed  = (int) $received->diff($today)->format('%r%a');
            $deadline = new DateTimeImmutable((string) $tx['deadline_date']);

            if ($today > $deadline || $elapsed >= 11) {
                $report['mayor_day11_lapsed'][] = $tx;
                if (! $dryRun) {
                    $this->db->transException(true)->transStart();
                    $this->transmittalModel->update((int) $tx['id'], [
                        'action_taken' => 'Lapsed_Into_Law',
                        'date_acted'   => $today->format('Y-m-d'),
                        'remarks'      => 'Auto-transitioned on Day 11 under RA 7160 Sec. 54(b).',
                    ]);
                    $this->measureModel->update((int) $tx['measure_id'], ['status' => 'LAPSED_INTO_LAW']);
                    $this->auditLogModel->record((int) $tx['measure_id'], 'TRANSMITTED_MAYOR', 'LAPSED_INTO_LAW', $actorId, [
                        'cron'    => 'legislative:check-deadlines',
                        'elapsed' => $elapsed,
                    ]);
                    $this->db->transComplete();
                }
            } elseif ($elapsed >= 7) {
                $report['mayor_day7_warnings'][] = $tx;
            }
        }

        $spPending = $this->transmittalModel->getPendingByTarget('Sangguniang_Panlalawigan');
        foreach ($spPending as $tx) {
            $received = new DateTimeImmutable((string) $tx['date_received']);
            $elapsed  = (int) $received->diff($today)->format('%r%a');
            $deadline = new DateTimeImmutable((string) $tx['deadline_date']);

            if ($today > $deadline || $elapsed >= 31) {
                $report['sp_day31_lapsed'][] = $tx;
                if (! $dryRun) {
                    $this->db->transException(true)->transStart();
                    $this->transmittalModel->update((int) $tx['id'], [
                        'action_taken' => 'Valid_By_Lapse',
                        'date_acted'   => $today->format('Y-m-d'),
                        'remarks'      => 'Auto-transitioned on Day 31 under RA 7160 Sec. 56(d).',
                    ]);
                    $this->measureModel->update((int) $tx['measure_id'], ['status' => 'VALID_BY_LAPSE']);
                    $this->auditLogModel->record((int) $tx['measure_id'], 'TRANSMITTED_SP', 'VALID_BY_LAPSE', $actorId, [
                        'cron'    => 'legislative:check-deadlines',
                        'elapsed' => $elapsed,
                    ]);
                    $this->db->transComplete();
                }
            } elseif ($elapsed >= 25) {
                $report['sp_day25_warnings'][] = $tx;
            }
        }

        $postingMeasures = $this->measureModel->where('status', 'POSTING_PERIOD')->findAll();
        foreach ($postingMeasures as $pm) {
            if (empty($pm['posting_start_date'])) {
                continue;
            }
            $start   = new DateTimeImmutable((string) $pm['posting_start_date']);
            $elapsed = (int) $start->diff($today)->format('%r%a');
            if ($elapsed >= 21) {
                $pm['days_posted']         = $elapsed;
                $report['posting_ready'][] = $pm;
            }
        }

        return $report;
    }

    private function resolveSystemActorId(): int
    {
        $row = $this->db->table('users')->select('id')->orderBy('id', 'ASC')->limit(1)->get()->getRowArray();
        return (int) ($row['id'] ?? 1);
    }
}
