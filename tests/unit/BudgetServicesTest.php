<?php

namespace Tests\Unit;

use App\Models\Budget\AllotmentModel;
use App\Models\Budget\PlantillaModel;
use App\Services\Budget\AipUacsValidationService;
use App\Services\Budget\BudgetPolicyService;
use App\Services\Budget\CafoaNumberingService;
use CodeIgniter\Test\CIUnitTestCase;

final class BudgetServicesTest extends CIUnitTestCase
{
    public function testRoleNormalizationMapsMunicipalRoles(): void
    {
        $this->assertSame('budget_officer', BudgetPolicyService::normalizeRole('Municipal Budget Officer'));
        $this->assertSame('mayor', BudgetPolicyService::normalizeRole('Municipal Mayor'));
        $this->assertSame('sb_user', BudgetPolicyService::normalizeRole('SB Member'));
        $this->assertSame('mpdc', BudgetPolicyService::normalizeRole('MPDC'));
        $this->assertSame('dept_head', BudgetPolicyService::normalizeRole('Department Head'));
        $this->assertSame('treasurer', BudgetPolicyService::normalizeRole('Municipal Treasurer'));
        $this->assertSame('accountant', BudgetPolicyService::normalizeRole('Municipal Accountant'));
    }

    public function testDynamicStageLocksAndSegregationOfDuties(): void
    {
        $policy = new BudgetPolicyService();

        // Dept Head can edit own Draft LBP 2, but loses edit access once Submitted_To_LFC
        $this->assertTrue($policy->can('lbp2', 'U', [
            'roles'           => ['dept_head'],
            'user_office_id'  => 5,
            'department_id'   => 5,
            'proposal_status' => 'Draft',
        ]));
        $this->assertFalse($policy->can('lbp2', 'U', [
            'roles'           => ['dept_head'],
            'user_office_id'  => 5,
            'department_id'   => 5,
            'proposal_status' => 'Submitted_To_LFC',
        ]));

        // Closed FY blocks all writes
        $this->assertFalse($policy->can('lbp2', 'U', [
            'roles'              => ['budget_officer'],
            'fiscal_year_locked' => true,
        ]));

        // SoD: Initiator of Box A cannot certify Box B even if they hold budget_officer role
        $this->assertFalse($policy->canCertifyBoxB(42, [
            'status'          => 'BoxA_Signed',
            'box_a_signed_by' => 42,
        ], ['budget_officer']));

        $this->assertTrue($policy->canCertifyBoxB(99, [
            'status'          => 'BoxA_Signed',
            'box_a_signed_by' => 42,
        ], ['budget_officer']));
    }

    public function testDraftCafoaRefFormatAndPlantillaAllotmentCalculations(): void
    {
        $numbering = new CafoaNumberingService();
        $ref = $numbering->generateDraftRefNo(2027);
        $this->assertMatchesRegularExpression('/^TMP-2027-[A-F0-9]{5}$/', $ref);

        $plantilla = new PlantillaModel();
        $totalPs = $plantilla->computeTotalPsCost([
            'proposed_annual_salary' => 300000,
            'pera'                   => 24000,
            'clothing_allowance'     => 7000,
            'cash_gift'              => 5000,
            'pei'                    => 5000,
        ]);
        $this->assertSame(341000.00, $totalPs);

        $allotment = new AllotmentModel();
        $unob = $allotment->getUnobligatedBalance([
            'released_amount'  => 500000,
            'earmarked_amount' => 50000,
            'obligated_amount' => 125000,
        ]);
        $this->assertSame(325000.00, $unob);
        $this->assertSame(50000.00, AipUacsValidationService::COA_CAPITALIZATION_THRESHOLD);
    }
}
