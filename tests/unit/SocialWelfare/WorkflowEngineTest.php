<?php

namespace Tests\Unit\SocialWelfare;

use CodeIgniter\Test\CIUnitTestCase;
use InvalidArgumentException;
use Modules\SocialWelfare\Models\AssistanceRequestModel;
use Modules\SocialWelfare\Models\AuditLogModel;
use Modules\SocialWelfare\Models\FundAllocationModel;
use Modules\SocialWelfare\Services\WorkflowEngine;
use RuntimeException;

class WorkflowEngineTest extends CIUnitTestCase
{
    public function testAllowedStateTransitions(): void
    {
        $engine = $this->makeEngineWithStubs([]);

        $this->assertTrue($engine->canTransition('Draft', 'Intake'));
        $this->assertTrue($engine->canTransition('Intake', 'Assessed'));
        $this->assertTrue($engine->canTransition('Assessed', 'Approved'));
        $this->assertTrue($engine->canTransition('Approved', 'Disbursed'));
        $this->assertFalse($engine->canTransition('Disbursed', 'Approved'));
        $this->assertFalse($engine->canTransition('Rejected', 'Intake'));
        $this->assertFalse($engine->canTransition('Draft', 'Disbursed'));
    }

    public function testDisbursedRecordIsLockedAgainstFurtherTransitions(): void
    {
        $engine = $this->makeEngineWithStubs([
            'id' => 1,
            'control_no' => '2026-12-AICS-00001',
            'beneficiary_id' => 10,
            'status' => 'Disbursed',
            'amount_approved' => '3000.00',
        ]);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('locked in Disbursed status');

        $engine->transition(1, 'Rejected', 1, ['sw.assistance.approve'], ['rejected_reason' => 'Test']);
    }

    public function testApprovalAbove5000RequiresScsrNarrative(): void
    {
        $engine = $this->makeEngineWithStubs([
            'id' => 2,
            'control_no' => '2026-12-AICS-00002',
            'beneficiary_id' => 10,
            'status' => 'Assessed',
            'amount_approved' => '6000.00',
            'scsr_narrative' => '',
            'fund_source' => 'General Fund - MOOE',
        ]);

        $this->expectException(InvalidArgumentException::class);
        $this->expectExceptionMessage('SCSR');

        $engine->transition(2, 'Approved', 1, ['sw.assistance.approve'], [
            'amount_approved' => '6000.00',
            'fund_source' => 'General Fund - MOOE',
        ]);
    }

    /**
     * @param array<string, mixed> $record
     */
    private function makeEngineWithStubs(array $record): WorkflowEngine
    {
        $reqModel = $this->createMock(AssistanceRequestModel::class);
        $reqModel->method('find')->willReturn($record === [] ? null : $record);

        $fundModel = $this->createMock(FundAllocationModel::class);
        $fundModel->method('getUtilizationLedger')->willReturn([]);

        $auditModel = $this->createMock(AuditLogModel::class);

        return new WorkflowEngine($reqModel, $fundModel, $auditModel);
    }
}
