<?php

namespace Modules\SocialWelfare\Services;

use InvalidArgumentException;
use Modules\SocialWelfare\Models\AssistanceRequestModel;
use Modules\SocialWelfare\Models\AuditLogModel;
use Modules\SocialWelfare\Models\FundAllocationModel;
use RuntimeException;

class WorkflowEngine
{
    public const TRANSITIONS = [
        'Draft' => ['Intake', 'Rejected'],
        'Intake' => ['Assessed', 'Rejected'],
        'Assessed' => ['Approved', 'Rejected'],
        'Approved' => ['Disbursed', 'Rejected'],
        'Disbursed' => [],
        'Rejected' => [],
    ];

    public const REQUIRED_PERMISSION = [
        'Intake' => 'sw.assistance.intake',
        'Assessed' => 'sw.assistance.assess',
        'Approved' => 'sw.assistance.approve',
        'Disbursed' => 'sw.assistance.disburse',
        'Rejected' => 'sw.assistance.approve',
    ];

    private AssistanceRequestModel $requests;
    private FundAllocationModel $funds;
    private AuditLogModel $audit;

    public function __construct(
        ?AssistanceRequestModel $requests = null,
        ?FundAllocationModel $funds = null,
        ?AuditLogModel $audit = null
    ) {
        $this->requests = $requests ?? new AssistanceRequestModel();
        $this->funds = $funds ?? new FundAllocationModel();
        $this->audit = $audit ?? new AuditLogModel();
    }

    /**
     * Validate whether a transition is structurally allowed.
     */
    public function canTransition(string $fromStatus, string $toStatus): bool
    {
        return in_array($toStatus, self::TRANSITIONS[$fromStatus] ?? [], true);
    }

    /**
     * Execute a state transition on an assistance request.
     *
     * @param array<string, mixed> $payload
     * @param list<string> $actorPermissions
     * @return array<string, mixed>
     */
    public function transition(
        int $requestId,
        string $targetStatus,
        int $actorId,
        array $actorPermissions,
        array $payload = [],
        ?string $ipAddress = null
    ): array {
        $record = $this->requests->find($requestId);
        if ($record === null) {
            throw new InvalidArgumentException('Assistance request not found.');
        }

        $currentStatus = (string) $record['status'];
        if (in_array($currentStatus, ['Disbursed', 'Rejected'], true)) {
            throw new RuntimeException("Request {$record['control_no']} is locked in {$currentStatus} status.");
        }

        if (! $this->canTransition($currentStatus, $targetStatus)) {
            throw new InvalidArgumentException("Invalid transition from {$currentStatus} to {$targetStatus}.");
        }

        $neededPerm = self::REQUIRED_PERMISSION[$targetStatus] ?? '';
        if ($neededPerm !== '' && ! in_array($neededPerm, $actorPermissions, true)) {
            throw new RuntimeException("Missing permission {$neededPerm} for transition to {$targetStatus}.");
        }

        $now = gmdate('Y-m-d H:i:s');
        $update = ['status' => $targetStatus];

        if ($targetStatus === 'Intake') {
            if (empty($payload['data_privacy_consented']) && empty($record['data_privacy_consented'])) {
                throw new InvalidArgumentException('Data Privacy consent (RA 10173) must be acknowledged before Intake.');
            }
            $this->enforceCooldown($record, $actorId, $actorPermissions, $payload, $update);
            $update['data_privacy_consented'] = 1;
            $update['intake_by'] = $record['intake_by'] ?: $actorId;
            if (empty($record['verification_hash'])) {
                $update['verification_hash'] = EncryptionService::generateVerificationHash((string) $record['control_no']);
            }
        } elseif ($targetStatus === 'Assessed') {
            $amountApproved = isset($payload['amount_approved']) ? (float) $payload['amount_approved'] : (float) $record['amount_requested'];
            if ($amountApproved <= 0) {
                throw new InvalidArgumentException('Recommended approved amount must be greater than zero.');
            }
            $update['amount_approved'] = number_format($amountApproved, 2, '.', '');
            $update['assessment_notes'] = trim((string) ($payload['assessment_notes'] ?? $record['assessment_notes'] ?? ''));
            if (isset($payload['scsr_narrative'])) {
                $update['scsr_narrative'] = trim((string) $payload['scsr_narrative']);
            }
            $update['assessed_by'] = $actorId;
            $update['assessed_at'] = $now;
        } elseif ($targetStatus === 'Approved') {
            $amountApproved = isset($payload['amount_approved']) && (float) $payload['amount_approved'] > 0
                ? (float) $payload['amount_approved']
                : (float) $record['amount_approved'];
            if ($amountApproved <= 0) {
                throw new InvalidArgumentException('Approved amount must be greater than zero.');
            }
            $scsrText = trim((string) ($payload['scsr_narrative'] ?? $record['scsr_narrative'] ?? ''));
            if ($amountApproved > 5000 && $scsrText === '') {
                throw new InvalidArgumentException('Social Case Study Report (SCSR) narrative is mandatory for requests exceeding ₱5,000.00.');
            }

            $fundSource = trim((string) ($payload['fund_source'] ?? $record['fund_source'] ?? ''));
            if ($fundSource === '') {
                throw new InvalidArgumentException('Fund source is required before approval.');
            }
            $this->assertFundAvailable($fundSource, $amountApproved);

            $update['amount_approved'] = number_format($amountApproved, 2, '.', '');
            $update['fund_source'] = $fundSource;
            if ($scsrText !== '') {
                $update['scsr_narrative'] = $scsrText;
            }
            $update['approved_by'] = $actorId;
            $update['approved_at'] = $now;
            if (empty($record['verification_hash'])) {
                $update['verification_hash'] = EncryptionService::generateVerificationHash((string) $record['control_no']);
            }
        } elseif ($targetStatus === 'Disbursed') {
            $voucherNo = trim((string) ($payload['voucher_no'] ?? ''));
            $dvNo = trim((string) ($payload['cash_advance_dv_no'] ?? $record['cash_advance_dv_no'] ?? ''));
            if ($voucherNo === '' && $dvNo === '') {
                throw new InvalidArgumentException('Voucher / Official Receipt or Cash Advance DV number is required for disbursement.');
            }
            $update['voucher_no'] = $voucherNo !== '' ? $voucherNo : $dvNo;
            if ($dvNo !== '') {
                $update['cash_advance_dv_no'] = $dvNo;
            }
            if (! empty($payload['or_refund_no'])) {
                $update['or_refund_no'] = trim((string) $payload['or_refund_no']);
            }
            $update['disbursed_by'] = $actorId;
            $update['disbursed_at'] = $now;
        } elseif ($targetStatus === 'Rejected') {
            $reason = trim((string) ($payload['rejected_reason'] ?? ''));
            if ($reason === '') {
                throw new InvalidArgumentException('Rejection reason is required.');
            }
            $update['rejected_by'] = $actorId;
            $update['rejected_reason'] = $reason;
        }

        $this->requests->update($requestId, $update);
        $updated = $this->requests->find($requestId);

        $this->audit->record(
            $actorId,
            'assistance_request',
            $requestId,
            'transition:' . $currentStatus . '->' . $targetStatus,
            ['status' => $currentStatus, 'amount_approved' => $record['amount_approved']],
            $update,
            $ipAddress
        );

        return $updated ?? $record;
    }

    /**
     * @param array<string, mixed> $record
     * @param list<string> $actorPermissions
     * @param array<string, mixed> $payload
     * @param array<string, mixed> $update
     */
    private function enforceCooldown(array $record, int $actorId, array $actorPermissions, array $payload, array &$update): void
    {
        $eligibility = $this->requests->checkCooldownEligibility((int) $record['beneficiary_id'], 90, (int) $record['id']);
        if ($eligibility['eligible']) {
            return;
        }

        $overrideRequested = ! empty($payload['cooldown_overridden']) || ! empty($record['cooldown_overridden']);
        if (! $overrideRequested) {
            throw new RuntimeException((string) $eligibility['reason']);
        }

        if (! in_array('sw.assistance.override_cooldown', $actorPermissions, true)) {
            throw new RuntimeException('90-day cooldown active. Supervisor override permission is required.');
        }

        $reason = trim((string) ($payload['cooldown_override_reason'] ?? $record['cooldown_override_reason'] ?? ''));
        if ($reason === '') {
            throw new InvalidArgumentException('Supervisor cooldown override requires a justification reason.');
        }

        $update['cooldown_overridden'] = 1;
        $update['cooldown_override_reason'] = $reason;
        $update['cooldown_overridden_by'] = $actorId;
    }

    private function assertFundAvailable(string $fundSource, float $amount): void
    {
        $ledger = $this->funds->getUtilizationLedger((int) date('Y'));
        foreach ($ledger as $row) {
            if (strcasecmp($row['fund_source'], $fundSource) === 0) {
                if ($row['available_balance'] < $amount) {
                    throw new RuntimeException(sprintf(
                        'Insufficient balance in %s (Available: ₱%s, Required: ₱%s).',
                        $fundSource,
                        number_format($row['available_balance'], 2),
                        number_format($amount, 2)
                    ));
                }
                return;
            }
        }
    }
}
