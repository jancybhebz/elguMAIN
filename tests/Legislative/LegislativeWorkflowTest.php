<?php

namespace Tests\Legislative;

use App\Services\Legislative\LegislativeWorkflow;
use CodeIgniter\Test\CIUnitTestCase;

class LegislativeWorkflowTest extends CIUnitTestCase
{
    public function testNonUrgentMeasureCannotSkipCommitteeToSecondReading(): void
    {
        $measure = ['status' => 'CALENDARED_1ST', 'type' => 'ORDINANCE', 'is_urgent' => 0];
        [$ok, $msg] = LegislativeWorkflow::canTransition($measure, 'CALENDARED_2ND', false);
        $this->assertFalse($ok);
        $this->assertStringContainsString('urgent', strtolower($msg));
    }

    public function testUrgentMeasureCanSkipDirectlyToSecondReading(): void
    {
        $measure = ['status' => 'CALENDARED_1ST', 'type' => 'ORDINANCE', 'is_urgent' => 1];
        [$ok] = LegislativeWorkflow::canTransition($measure, 'CALENDARED_2ND', false);
        $this->assertTrue($ok);
    }

    public function testOrdinanceRequiresMayorTransmittalWhileResolutionEnactsDirectly(): void
    {
        $ordinance = ['status' => 'APPROVED_SB', 'type' => 'ORDINANCE', 'is_urgent' => 0];
        [$ordEnact] = LegislativeWorkflow::canTransition($ordinance, 'ENACTED', true);
        [$ordMayor] = LegislativeWorkflow::canTransition($ordinance, 'TRANSMITTED_MAYOR', true);
        $this->assertFalse($ordEnact);
        $this->assertTrue($ordMayor);

        $resolution = ['status' => 'APPROVED_SB', 'type' => 'RESOLUTION', 'is_urgent' => 0];
        [$resEnact] = LegislativeWorkflow::canTransition($resolution, 'ENACTED', true);
        [$resMayor] = LegislativeWorkflow::canTransition($resolution, 'TRANSMITTED_MAYOR', true);
        $this->assertTrue($resEnact);
        $this->assertFalse($resMayor);
    }

    public function testMayorTenDayDeemedApprovedAndQrHashDeterminism(): void
    {
        $oldMeasure = [
            'status'               => 'TRANSMITTED_MAYOR',
            'transmitted_mayor_at' => gmdate('Y-m-d H:i:s', time() - (11 * 86400)),
        ];
        $status = LegislativeWorkflow::getMayorActionStatus($oldMeasure, 10);
        $this->assertTrue($status['is_deemed_approved']);
        $this->assertSame(0, $status['days_remaining']);

        $hash1 = LegislativeWorkflow::generateQrHash(1, 'Mun. Ord. No. 2026-01');
        $hash2 = LegislativeWorkflow::generateQrHash(1, 'Mun. Ord. No. 2026-01');
        $this->assertSame(64, strlen($hash1));
        $this->assertSame($hash1, $hash2);
    }
}
