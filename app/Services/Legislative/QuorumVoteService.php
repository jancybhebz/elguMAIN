<?php

namespace App\Services\Legislative;

use App\Exceptions\Legislative\AuthorizationException;
use App\Exceptions\Legislative\LegislativeException;
use App\Exceptions\Legislative\StateLockException;
use App\Exceptions\Legislative\StatutoryRuleException;
use App\Filters\LegislativeRoleFilter;
use App\Models\Legislative\AuditLogModel;
use App\Models\Legislative\MeasureModel;
use App\Models\Legislative\SessionModel;
use App\Models\Legislative\VoteModel;
use CodeIgniter\Database\BaseConnection;

class QuorumVoteService
{
    private BaseConnection $db;
    private VoteModel $voteModel;
    private SessionModel $sessionModel;
    private MeasureModel $measureModel;
    private AuditLogModel $auditLogModel;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db            = $db ?? db_connect();
        $this->voteModel     = new VoteModel();
        $this->sessionModel  = new SessionModel();
        $this->measureModel  = new MeasureModel();
        $this->auditLogModel = new AuditLogModel();
    }

    /**
     * Fetch all regular SB Councilors (excluding the Vice Mayor / Presiding Officer).
     *
     * @return list<array<string, mixed>>
     */
    public function getCouncilorMembers(): array
    {
        $rows = $this->db->table('users u')
            ->select('DISTINCT(u.id) AS id, u.fullname, u.username', false)
            ->join('user_roles ur', 'ur.user_id = u.id', 'left')
            ->join('user_role r1', 'r1.id = ur.role_id', 'left')
            ->join('user_role r2', 'r2.id = u.role', 'left')
            ->groupStart()
                ->whereIn('UPPER(r1.role_name)', ['COUNCILOR', 'SB MEMBER'])
                ->orWhereIn('UPPER(r2.role_name)', ['COUNCILOR', 'SB MEMBER'])
            ->groupEnd()
            ->orderBy('u.fullname', 'ASC')
            ->get()
            ->getResultArray();

        return array_values(array_filter($rows, static function (array $row): bool {
            $uid = (int) ($row['id'] ?? 0);
            return $uid > 0 && ! LegislativeRoleFilter::hasRole('VICE_MAYOR', $uid);
        }));
    }

    /**
     * Determine N_total (all regular SB Councilors; Vice Mayor excluded).
     */
    public function getTotalMembersCount(?array $session = null): int
    {
        if ($session !== null && ! empty($session['order_of_business_json'])) {
            $oob = is_string($session['order_of_business_json'])
                ? json_decode($session['order_of_business_json'], true)
                : $session['order_of_business_json'];
            if (is_array($oob) && ! empty($oob['roll_call']['total_members'])) {
                return max(1, (int) $oob['roll_call']['total_members']);
            }
        }

        return count($this->getCouncilorMembers());
    }

    /**
     * Determine N_present from session roll_call JSON (Vice Mayor excluded).
     */
    public function getPresentMembersCount(array $session): int
    {
        $oob = is_string($session['order_of_business_json'] ?? null)
            ? json_decode((string) $session['order_of_business_json'], true)
            : ($session['order_of_business_json'] ?? []);

        if (! is_array($oob) || empty($oob['roll_call']['present_user_ids'])) {
            return 0;
        }

        $presidingId = (int) ($session['presiding_officer_id'] ?? 0);
        $presentIds  = array_unique(array_map('intval', (array) $oob['roll_call']['present_user_ids']));
        $filtered    = array_filter($presentIds, static function (int $uid) use ($presidingId): bool {
            return $uid > 0 && $uid !== $presidingId && ! LegislativeRoleFilter::hasRole('VICE_MAYOR', $uid);
        });

        return count($filtered);
    }

    /**
     * RA 7160 Sec. 53 Quorum check: N_present >= floor(N_total / 2) + 1.
     */
    public function computeQuorum(int $totalMembers, int $presentMembers): array
    {
        $required = $totalMembers > 0 ? ((int) floor($totalMembers / 2) + 1) : 1;

        return [
            'total_members'   => $totalMembers,
            'present_members' => $presentMembers,
            'quorum_required' => $required,
            'has_quorum'      => $totalMembers > 0 && $presentMembers >= $required,
        ];
    }

    /**
     * Compute vote threshold and tally for a measure in a session at a reading stage.
     *
     * @return array<string, mixed>
     */
    public function evaluateVotes(int $sessionId, int $measureId, string $readingStage): array
    {
        $session = $this->sessionModel->find($sessionId);
        $measure = $this->measureModel->find($measureId);

        if ($session === null || $measure === null) {
            throw new StatutoryRuleException(LegislativeException::LEG_RA7160_010, 'Session or measure not found for vote tally.');
        }

        $totalMembers   = $this->getTotalMembersCount($session);
        $presentMembers = $this->getPresentMembersCount($session);
        $quorum         = $this->computeQuorum($totalMembers, $presentMembers);

        $votes = $this->voteModel->getForMeasureInSession($sessionId, $measureId, $readingStage);

        $yes = 0;
        $no = 0;
        $abstain = 0;
        $absent = 0;
        $tieBreakerCast = false;
        $tieBreakerVote = null;
        $isLocked = false;

        foreach ($votes as $v) {
            if ((int) $v['is_locked'] === 1) {
                $isLocked = true;
            }
            if ((int) $v['is_tie_breaker'] === 1) {
                $tieBreakerCast = true;
                $tieBreakerVote = $v['vote'];
                continue;
            }

            match ($v['vote']) {
                'Yes'     => $yes++,
                'No'      => $no++,
                'Abstain' => $abstain++,
                'Absent'  => $absent++,
                default   => null,
            };
        }

        $isSupermajority = $readingStage === 'Veto_Override' || (int) ($measure['is_tax'] ?? 0) === 1;
        $isAllMembers    = ! $isSupermajority && (int) ($measure['is_appropriation'] ?? 0) === 1;

        if ($isSupermajority) {
            $ruleLabel        = '2/3 Supermajority of All Members (RA 7160 Sec. 54(a)/55(c))';
            $requiredYes      = $totalMembers > 0 ? (int) ceil((2 * $totalMembers) / 3) : 1;
            $tieBreakerAllowed = false;
        } elseif ($isAllMembers) {
            $ruleLabel        = 'Majority of All Members (RA 7160 Sec. 54(a))';
            $requiredYes      = $totalMembers > 0 ? ((int) floor($totalMembers / 2) + 1) : 1;
            $tieBreakerAllowed = false;
        } else {
            $ruleLabel        = 'Simple Majority of Members Present';
            $effectivePresent = max($presentMembers, $yes + $no + $abstain);
            $requiredYes      = $effectivePresent > 0 ? ((int) floor($effectivePresent / 2) + 1) : 1;
            $tieBreakerAllowed = true;
        }

        $isTied = $tieBreakerAllowed && $yes > 0 && $yes === $no;
        $effectiveYes = $yes + ($tieBreakerCast && $tieBreakerVote === 'Yes' ? 1 : 0);

        $passed = $quorum['has_quorum'] && (
            $yes >= $requiredYes
            || ($isTied && $tieBreakerCast && $tieBreakerVote === 'Yes')
        );

        return [
            'quorum'              => $quorum,
            'rule_label'          => $ruleLabel,
            'is_supermajority'    => $isSupermajority,
            'is_all_members'      => $isAllMembers,
            'tie_breaker_allowed' => $tieBreakerAllowed,
            'is_tied'             => $isTied,
            'tie_breaker_cast'    => $tieBreakerCast,
            'tie_breaker_vote'    => $tieBreakerVote,
            'yes'                 => $yes,
            'no'                  => $no,
            'abstain'             => $abstain,
            'absent'              => $absent,
            'effective_yes'       => $effectiveYes,
            'required_yes'        => $requiredYes,
            'is_locked'           => $isLocked,
            'passed'              => $passed,
            'votes'               => $votes,
        ];
    }

    /**
     * Record a nominal vote (Councilor) or conditional Vice Mayor tie-breaker.
     */
    public function recordVote(
        int $sessionId,
        int $measureId,
        string $readingStage,
        int $voterUserId,
        string $voteValue,
        bool $isTieBreaker,
        int $actorUserId,
        string $ipAddress = '127.0.0.1'
    ): array {
        $session = $this->sessionModel->find($sessionId);
        $measure = $this->measureModel->find($measureId);

        if ($session === null || $measure === null) {
            throw new StatutoryRuleException(LegislativeException::LEG_RA7160_010, 'Session or measure not found.');
        }

        if ($session['status'] !== 'VOTING_OPEN') {
            throw new StateLockException(
                LegislativeException::LEG_LOCK_014,
                'Voting is not currently open in this session (status must be VOTING_OPEN).'
            );
        }

        $existingLocked = $this->voteModel
            ->where('session_id', $sessionId)
            ->where('measure_id', $measureId)
            ->where('reading_stage', $readingStage)
            ->where('is_locked', 1)
            ->countAllResults() > 0;

        if ($existingLocked) {
            throw new StateLockException(
                LegislativeException::LEG_LOCK_014,
                'Nominal votes for this measure stage are already locked.'
            );
        }

        $isSec       = LegislativeRoleFilter::hasRole('SB_SECRETARY', $actorUserId);
        $isViceMayor = LegislativeRoleFilter::hasRole('VICE_MAYOR', $actorUserId);
        $isCouncilor = LegislativeRoleFilter::hasRole('COUNCILOR', $actorUserId);

        if ($isTieBreaker) {
            if (! $isViceMayor && ! $isSec) {
                throw new AuthorizationException(
                    LegislativeException::LEG_AUTH_002,
                    'Only the Vice Mayor (Presiding Officer) may cast a tie-breaking vote.'
                );
            }

            $eval = $this->evaluateVotes($sessionId, $measureId, $readingStage);
            if (! $eval['tie_breaker_allowed']) {
                throw new StatutoryRuleException(
                    LegislativeException::LEG_RA7160_012,
                    'Vice Mayor tie-breaker is prohibited on Appropriation, Tax/Loan, and Veto Override votes.'
                );
            }
            if (! $eval['is_tied']) {
                throw new StatutoryRuleException(
                    LegislativeException::LEG_RA7160_012,
                    'Tie-breaking vote is only allowed when Yes == No.'
                );
            }
        } else {
            if (! $isSec && ! ($isCouncilor && $actorUserId === $voterUserId)) {
                throw new AuthorizationException(
                    LegislativeException::LEG_AUTH_002,
                    'You may only record your own vote unless acting as SB Secretary.'
                );
            }
        }

        $existing = $this->voteModel
            ->where([
                'session_id'    => $sessionId,
                'measure_id'    => $measureId,
                'reading_stage' => $readingStage,
                'user_id'       => $voterUserId,
            ])
            ->first();

        $payload = [
            'session_id'     => $sessionId,
            'measure_id'     => $measureId,
            'reading_stage'  => $readingStage,
            'user_id'        => $voterUserId,
            'vote'           => $voteValue,
            'is_tie_breaker' => $isTieBreaker ? 1 : 0,
            'is_locked'      => 0,
            'recorded_by'    => $actorUserId,
            'created_at'     => date('Y-m-d H:i:s'),
        ];

        if ($existing !== null) {
            $this->voteModel->update((int) $existing['id'], $payload);
        } else {
            $this->voteModel->insert($payload);
        }

        $this->auditLogModel->record(
            $measureId,
            (string) $measure['status'],
            (string) $measure['status'],
            $actorUserId,
            [
                'action'         => 'VOTE_RECORDED',
                'session_id'     => $sessionId,
                'reading_stage'  => $readingStage,
                'voter_user_id'  => $voterUserId,
                'vote'           => $voteValue,
                'is_tie_breaker' => $isTieBreaker,
            ],
            $ipAddress
        );

        return $this->evaluateVotes($sessionId, $measureId, $readingStage);
    }

    public function lockVotes(int $sessionId, int $measureId, string $readingStage, int $actorUserId): void
    {
        if (! LegislativeRoleFilter::hasRole('SB_SECRETARY', $actorUserId)
            && ! LegislativeRoleFilter::hasRole('VICE_MAYOR', $actorUserId)) {
            throw new AuthorizationException(LegislativeException::LEG_AUTH_002, 'Only SB Secretary or Vice Mayor may lock votes.');
        }

        $this->voteModel
            ->where('session_id', $sessionId)
            ->where('measure_id', $measureId)
            ->where('reading_stage', $readingStage)
            ->set(['is_locked' => 1])
            ->update();
    }
}
