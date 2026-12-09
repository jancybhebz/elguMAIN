<?php

namespace Tests\Unit;

use App\Services\Tdms\SlaCalculatorService;
use CodeIgniter\Test\CIUnitTestCase;

class SlaCalculatorServiceTest extends CIUnitTestCase
{
    public function testAddWorkingDaysSkipsWeekends(): void
    {
        $sla = new SlaCalculatorService();
        // 2026-12-04 is Friday; +1 working day should be Monday 2026-12-07
        $due = $sla->addWorkingDays('2026-12-04 09:00:00', 1);
        $this->assertSame('2026-12-07 09:00:00', $due);
    }

    public function testEvaluateSlaDetectsMetAndOverdue(): void
    {
        $sla = new SlaCalculatorService();
        $this->assertSame('met', $sla->evaluateSla('2026-12-01 08:00:00', '2026-12-05 17:00:00', '2026-12-04 10:00:00', 'completed'));
        $this->assertSame('overdue', $sla->evaluateSla('2026-12-01 08:00:00', '2026-12-02 17:00:00', '2026-12-04 10:00:00', 'completed'));
    }
}
