<?php

namespace Tests\Unit;

use App\Exceptions\Legislative\LegislativeException;
use App\Exceptions\Legislative\StateLockException;
use App\Libraries\Legislative\DocketGenerator;
use App\Models\Legislative\AuditLogModel;
use App\Services\Legislative\QuorumVoteService;
use App\Services\Legislative\WorkflowEngineService;
use CodeIgniter\Test\CIUnitTestCase;

final class LegislativeRa7160Test extends CIUnitTestCase
{
    public function testQuorumCalculationExcludesViceMayor(): void
    {
        $service = new QuorumVoteService();

        // 8 regular SB councilors -> floor(8 / 2) + 1 = 5
        $q8 = $service->computeQuorum(8, 4);
        $this->assertSame(5, $q8['quorum_required']);
        $this->assertFalse($q8['has_quorum']);

        $q8Pass = $service->computeQuorum(8, 5);
        $this->assertTrue($q8Pass['has_quorum']);

        // 9 regular SB councilors -> floor(9 / 2) + 1 = 5
        $q9 = $service->computeQuorum(9, 5);
        $this->assertSame(5, $q9['quorum_required']);
        $this->assertTrue($q9['has_quorum']);
    }

    public function testThreeDayCleanCopyRuleAndUrgencyWaiver(): void
    {
        $workflow = new WorkflowEngineService();

        $blocked = $workflow->evaluateThreeDayRule([
            'is_urgent'     => 0,
            'clean_copy_at' => '2026-12-05 10:00:00',
        ], '2026-12-07');
        $this->assertFalse($blocked['satisfied']);
        $this->assertSame(2, $blocked['days_elapsed']);

        $passed = $workflow->evaluateThreeDayRule([
            'is_urgent'     => 0,
            'clean_copy_at' => '2026-12-05 10:00:00',
        ], '2026-12-08');
        $this->assertTrue($passed['satisfied']);
        $this->assertSame(3, $passed['days_elapsed']);

        $urgent = $workflow->evaluateThreeDayRule([
            'is_urgent'     => 1,
            'clean_copy_at' => '2026-12-07 10:00:00',
        ], '2026-12-07');
        $this->assertTrue($urgent['satisfied']);
        $this->assertTrue($urgent['is_urgent']);
    }

    public function testHmacVerificationHashDetectsTampering(): void
    {
        $generator = new DocketGenerator();
        $payload   = [
            'measure_id'       => 1,
            'enacted_no'       => 'MO-2026-001',
            'docket_no'        => 'ORD-2026-001',
            'title'            => 'An Ordinance Regulating Traffic in Paete',
            'effectivity_date' => '2026-12-30',
            'body_sha256'      => hash('sha256', '<p>Section 1</p>'),
        ];

        $hash1 = $generator->computeVerificationHash($payload);
        $hash2 = $generator->computeVerificationHash($payload);
        $this->assertSame($hash1, $hash2);
        $this->assertSame(64, strlen($hash1));

        $payload['title'] = 'Tampered Title';
        $tamperedHash     = $generator->computeVerificationHash($payload);
        $this->assertNotSame($hash1, $tamperedHash);
    }

    public function testAuditLogModelIsStrictlyAppendOnly(): void
    {
        $audit = new AuditLogModel();

        try {
            $audit->update(1, ['to_status' => 'TAMPERED']);
            $this->fail('Expected StateLockException on AuditLogModel::update()');
        } catch (StateLockException $e) {
            $this->assertSame(LegislativeException::LEG_LOCK_016, $e->getErrorCode());
        }

        try {
            $audit->delete(1);
            $this->fail('Expected StateLockException on AuditLogModel::delete()');
        } catch (StateLockException $e) {
            $this->assertSame(LegislativeException::LEG_LOCK_016, $e->getErrorCode());
        }
    }
}
