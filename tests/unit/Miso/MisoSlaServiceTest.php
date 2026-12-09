<?php

namespace Tests\Unit\Miso;

use App\Services\Miso\MisoSlaService;
use CodeIgniter\Test\CIUnitTestCase;
use DateTimeImmutable;
use DateTimeZone;

class MisoSlaServiceTest extends CIUnitTestCase
{
    public function testAddBusinessMinutesSkipsWeekendAndAfterHours(): void
    {
        $sla = new MisoSlaService();
        $calendar = [
            'timezone' => 'Asia/Manila',
            'work_days_json' => json_encode([1, 2, 3, 4, 5]),
            'work_start_time' => '08:00',
            'work_end_time' => '17:00',
            'holidays_json' => json_encode(['2026-12-07']),
        ];

        // Friday 2026-12-04 16:30 Asia/Manila (08:30 UTC) + 60 business minutes
        // 30 mins on Fri (16:30-17:00), Sat/Sun skipped, Mon 2026-12-07 holiday skipped -> Tue 2026-12-08 08:30 Asia/Manila (00:30 UTC)
        $startUtc = new DateTimeImmutable('2026-12-04 08:30:00', new DateTimeZone('UTC'));
        $dueUtc = $sla->addBusinessMinutes($startUtc, 60, $calendar);

        $this->assertSame('2026-12-08 00:30:00', $dueUtc->format('Y-m-d H:i:s'));
    }
}
