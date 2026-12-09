<?php

namespace App\Services\Legislative;

use App\Models\Legislative\AuditLogModel;
use App\Models\Legislative\MeasureModel;
use App\Models\Legislative\ReferralModel;
use DomainException;

class LegislativeWorkflow
{
    /** @var array<string, list<string>> */
    public const TRANSITIONS = [
        'DRAFT'              => ['CALENDARED_1ST', 'ARCHIVED'],
        'CALENDARED_1ST'     => ['IN_COMMITTEE', 'CALENDARED_2ND', 'ARCHIVED'],
        'IN_COMMITTEE'       => ['COMMITTEE_REPORTED', 'ARCHIVED'],
        'COMMITTEE_REPORTED' => ['CALENDARED_2ND', 'IN_COMMITTEE', 'ARCHIVED'],
        'CALENDARED_2ND'     => ['CALENDARED_3RD', 'IN_COMMITTEE', 'ARCHIVED'],
        'CALENDARED_3RD'     => ['APPROVED_SB', 'CALENDARED_2ND', 'ARCHIVED'],
        'APPROVED_SB'        => ['ENACTED', 'TRANSMITTED_MAYOR'],
        'TRANSMITTED_MAYOR'  => ['ENACTED', 'VETOED'],
        'VETOED'             => ['OVERRIDE_PASSED', 'ARCHIVED'],
        'OVERRIDE_PASSED'    => ['ENACTED'],
        'ENACTED'            => ['TRANSMITTED_SP', 'ARCHIVED'],
        'TRANSMITTED_SP'     => ['SP_APPROVED', 'ARCHIVED'],
        'SP_APPROVED'        => ['ARCHIVED'],
        'ARCHIVED'           => [],
    ];

    /** @var array<string, string> */
    public const STATUS_LABELS = [
        'DRAFT'              => 'Draft',
        'CALENDARED_1ST'     => 'Calendared (1st Reading)',
        'IN_COMMITTEE'       => 'In Committee',
        'COMMITTEE_REPORTED' => 'Committee Reported Out',
        'CALENDARED_2ND'     => 'Calendared (2nd Reading)',
        'CALENDARED_3RD'     => 'Calendared (3rd Reading)',
        'APPROVED_SB'        => 'Approved by SB',
        'TRANSMITTED_MAYOR'  => 'Transmitted to Mayor (10-Day Rule)',
        'ENACTED'            => 'Enacted',
        'VETOED'             => 'Vetoed by Mayor',
        'OVERRIDE_PASSED'    => 'Veto Overridden (2/3 Vote)',
        'TRANSMITTED_SP'     => 'Transmitted to SP (Review)',
        'SP_APPROVED'        => 'SP Reviewed / Approved',
        'ARCHIVED'           => 'Archived',
    ];

    public static function canTransition(array $measure, string $targetStatus, bool $hasReportedOutReferral = false): array
    {
        $current = (string) ($measure['status'] ?? '');
        $allowed = self::TRANSITIONS[$current] ?? [];

        if (! in_array($targetStatus, $allowed, true)) {
            return [false, "Transition from {$current} to {$targetStatus} is not permitted."];
        }

        $type = (string) ($measure['type'] ?? 'ORDINANCE');
        $isUrgent = ! empty($measure['is_urgent']);

        if ($current === 'CALENDARED_1ST' && $targetStatus === 'CALENDARED_2ND' && ! $isUrgent) {
            return [false, 'Only Mayor-certified urgent measures can skip committee referral directly to 2nd Reading.'];
        }

        if ($targetStatus === 'CALENDARED_2ND' && ! $isUrgent && $current !== 'CALENDARED_3RD' && ! $hasReportedOutReferral) {
            return [false, 'A measure cannot move to 2nd Reading unless a Committee Report is submitted (REPORTED_OUT) or the measure is certified urgent.'];
        }

        if ($current === 'APPROVED_SB') {
            if ($type === 'ORDINANCE' && $targetStatus === 'ENACTED') {
                return [false, 'Municipal Ordinances must be transmitted to the Municipal Mayor before enactment (RA 7160, Sec. 54).'];
            }
            if ($type === 'RESOLUTION' && $targetStatus === 'TRANSMITTED_MAYOR') {
                return [false, 'Resolutions do not require Municipal Mayor approval/veto and are enacted upon SB approval.'];
            }
        }

        if ($targetStatus === 'TRANSMITTED_SP' && $type !== 'ORDINANCE') {
            return [false, 'Only Municipal Ordinances require Sangguniang Panlalawigan review (RA 7160, Sec. 56).'];
        }

        return [true, ''];
    }

    public function transition(int $measureId, string $targetStatus, int $actorId, string $actionLabel, ?string $remarks = null, array $extraFields = []): array
    {
        $measureModel = new MeasureModel();
        $referralModel = new ReferralModel();
        $auditModel = new AuditLogModel();

        $measure = $measureModel->find($measureId);
        if ($measure === null) {
            throw new DomainException('Legislative measure not found.');
        }

        $hasReportedOut = $referralModel
            ->where('measure_id', $measureId)
            ->where('report_status', 'REPORTED_OUT')
            ->countAllResults() > 0;

        [$allowed, $reason] = self::canTransition($measure, $targetStatus, $hasReportedOut);
        if (! $allowed) {
            throw new DomainException($reason);
        }

        $now = gmdate('Y-m-d H:i:s');
        $today = gmdate('Y-m-d');
        $update = array_merge($extraFields, ['status' => $targetStatus]);

        if ($targetStatus === 'TRANSMITTED_MAYOR' && empty($measure['transmitted_mayor_at'])) {
            $update['transmitted_mayor_at'] = $now;
        }
        if ($targetStatus === 'VETOED') {
            $update['vetoed_at'] = $now;
            $update['mayor_acted_at'] = $now;
        }
        if ($targetStatus === 'TRANSMITTED_SP' && empty($measure['transmitted_sp_at'])) {
            $update['transmitted_sp_at'] = $now;
        }
        if ($targetStatus === 'SP_APPROVED') {
            $update['sp_acted_at'] = $now;
        }
        if ($targetStatus === 'ENACTED') {
            if ($measure['status'] === 'TRANSMITTED_MAYOR' && empty($update['mayor_acted_at'])) {
                $update['mayor_acted_at'] = $now;
            }
            $update['enacted_date'] = $update['enacted_date'] ?? $today;
            if (empty($measure['measure_no'])) {
                $update['measure_no'] = $this->generateMeasureNo((string) $measure['type']);
            }
            if (empty($measure['qr_hash'])) {
                $update['qr_hash'] = self::generateQrHash($measureId, (string) $update['measure_no']);
            }
        }

        $db = db_connect();
        $db->transStart();
        $measureModel->update($measureId, $update);
        $auditModel->insert([
            'measure_id' => $measureId,
            'user_id'    => $actorId,
            'action'     => $actionLabel,
            'old_status' => $measure['status'],
            'new_status' => $targetStatus,
            'remarks'    => $remarks,
            'created_at' => $now,
        ]);
        $db->transComplete();

        if (! $db->transStatus()) {
            throw new DomainException('Failed to persist legislative state transition.');
        }

        $updated = $measureModel->find($measureId);

        if ($targetStatus === 'ENACTED' && $updated !== null) {
            $pdfService = new LegislativePdfService();
            $pdfPath = $pdfService->generateEnactedMeasurePdf($updated);
            if ($pdfPath !== null) {
                $measureModel->update($measureId, ['final_pdf_path' => $pdfPath]);
                $updated['final_pdf_path'] = $pdfPath;
            }
        }

        return $updated ?? $measure;
    }

    public function generateTrackingNo(): string
    {
        $year = gmdate('Y');
        $prefix = 'TRK-' . $year . '-';
        $count = (new MeasureModel())->like('tracking_no', $prefix, 'after')->countAllResults();

        return sprintf('%s%04d', $prefix, $count + 1);
    }

    public function generateMeasureNo(string $type): string
    {
        $year = gmdate('Y');
        $prefix = $type === 'ORDINANCE'
            ? 'Mun. Ord. No. ' . $year . '-'
            : 'Res. No. ' . $year . '-';

        $count = (new MeasureModel())
            ->where('type', $type)
            ->like('measure_no', $prefix, 'after')
            ->countAllResults();

        return sprintf('%s%02d', $prefix, $count + 1);
    }

    public static function generateQrHash(int $measureId, string $measureNo): string
    {
        $secret = (string) (env('encryption.key') ?: 'elgu-legislative-secret');

        return hash('sha256', $measureId . '|' . $measureNo . '|' . $secret);
    }

    /**
     * RA 7160 Sec. 54: 10-day Municipal Mayor approval/veto countdown.
     *
     * @return array{days_elapsed: int, days_remaining: int, is_deemed_approved: bool}
     */
    public static function getMayorActionStatus(array $measure, int $windowDays = 10): array
    {
        if (empty($measure['transmitted_mayor_at'])) {
            return ['days_elapsed' => 0, 'days_remaining' => $windowDays, 'is_deemed_approved' => false];
        }

        $start = strtotime((string) $measure['transmitted_mayor_at']);
        $elapsed = $start !== false ? max(0, (int) floor((time() - $start) / 86400)) : 0;
        $remaining = max(0, $windowDays - $elapsed);
        $deemed = ($measure['status'] ?? '') === 'TRANSMITTED_MAYOR' && $elapsed >= $windowDays;

        return [
            'days_elapsed'       => $elapsed,
            'days_remaining'     => $remaining,
            'is_deemed_approved' => $deemed,
        ];
    }

    /**
     * RA 7160 Sec. 56: 3-day Sangguniang Panlalawigan transmittal tracker.
     *
     * @return array{days_since_enacted: int, is_overdue: bool}
     */
    public static function getSpTransmittalStatus(array $measure, int $windowDays = 3): array
    {
        if (($measure['type'] ?? '') !== 'ORDINANCE' || ($measure['status'] ?? '') !== 'ENACTED' || empty($measure['enacted_date'])) {
            return ['days_since_enacted' => 0, 'is_overdue' => false];
        }

        $enacted = strtotime((string) $measure['enacted_date']);
        $days = $enacted !== false ? max(0, (int) floor((time() - $enacted) / 86400)) : 0;

        return [
            'days_since_enacted' => $days,
            'is_overdue'         => $days > $windowDays && empty($measure['transmitted_sp_at']),
        ];
    }
}
