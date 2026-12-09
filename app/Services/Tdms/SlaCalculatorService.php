<?php

namespace App\Services\Tdms;

use DateTimeImmutable;

class SlaCalculatorService
{
    /**
     * Add N working days (Mon-Fri) to a start timestamp.
     */
    public function addWorkingDays(string $startDatetime, int $workingDays): string
    {
        $workingDays = max(1, $workingDays);
        $dt = new DateTimeImmutable($startDatetime);
        $added = 0;

        while ($added < $workingDays) {
            $dt = $dt->modify('+1 day');
            $dow = (int) $dt->format('N'); // 1=Mon .. 7=Sun
            if ($dow <= 5) {
                $added++;
            }
        }

        return $dt->format('Y-m-d H:i:s');
    }

    /**
     * Determine SLA status: on_track, warning, overdue, or met.
     */
    public function evaluateSla(?string $createdAt, ?string $dueAt, ?string $completedAt, string $status, int $warningPercent = 75): string
    {
        $closed = ['completed', 'released', 'approved', 'cancelled', 'archived', 'rejected'];
        if (in_array(strtolower($status), $closed, true)) {
            if ($dueAt !== null && $completedAt !== null && strtotime($completedAt) > strtotime($dueAt)) {
                return 'overdue';
            }
            return 'met';
        }

        if ($dueAt === null || $dueAt === '') {
            return 'on_track';
        }

        $nowTs = time();
        $dueTs = strtotime($dueAt);
        if ($nowTs > $dueTs) {
            return 'overdue';
        }

        $startTs = $createdAt ? strtotime($createdAt) : $nowTs;
        $total = max(1, $dueTs - $startTs);
        $elapsed = max(0, $nowTs - $startTs);
        if (($elapsed / $total) * 100 >= $warningPercent) {
            return 'warning';
        }

        return 'on_track';
    }
}
