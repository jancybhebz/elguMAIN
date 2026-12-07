<?php

namespace App\Services\Budget;

use App\Models\Budget\FiscalYearModel;
use App\Models\Budget\LineItemModel;
use App\Models\Budget\ObligationModel;
use App\Models\Budget\ProposalModel;

class LifecycleWorkflowService
{
    public const STAGES = ['Preparation', 'Authorization', 'Review', 'Execution', 'Accountability', 'Closed'];

    public function __construct(
        private readonly CapValidationService $capValidator = new CapValidationService(),
        private readonly BudgetAuditService $audit = new BudgetAuditService()
    ) {
    }

    /**
     * Phase 1 -> 2: Mayor transmits Executive Budget to Sangguniang Bayan (Oct 16 statutory deadline).
     */
    public function transmitToSb(int $fiscalYearId, int $userId): array
    {
        $fyModel = new FiscalYearModel();
        $fy = $fyModel->find($fiscalYearId);
        if ($fy === null) {
            throw new \RuntimeException('Fiscal year not found.');
        }
        if ($fy['current_stage'] !== 'Preparation') {
            throw new \RuntimeException('Executive Budget can only be transmitted from Preparation stage.');
        }

        $capCheck = $this->capValidator->evaluate($fiscalYearId, 'lfc_recommended');
        if (! $capCheck['passed']) {
            throw new \RuntimeException('Statutory cap validation failed: ' . implode(' ', $capCheck['blockers']));
        }

        $db = db_connect();
        $db->transException(true)->transStart();

        $fyModel->update($fiscalYearId, ['current_stage' => 'Authorization']);
        $db->table('budget_proposals')
            ->where('fiscal_year_id', $fiscalYearId)
            ->whereIn('status', ['Draft', 'Submitted_To_LFC', 'LFC_Evaluated'])
            ->update(['status' => 'Executive_Approved']);

        $this->audit->log($fiscalYearId, 'TRANSMIT_TO_SB', 'budget_fiscal_years', $fiscalYearId, $fy, ['current_stage' => 'Authorization'], $userId);

        $db->transComplete();

        return ['success' => true, 'stage' => 'Authorization'];
    }

    /**
     * Phase 2: SB Enactment (Sec. 326 RA 7160 ceiling check + statutory floors).
     */
    public function enactOrdinance(int $fiscalYearId, string $ordinanceNo, string $ordinanceDate, int $userId): array
    {
        $fyModel = new FiscalYearModel();
        $fy = $fyModel->find($fiscalYearId);
        if ($fy === null || $fy['current_stage'] !== 'Authorization') {
            throw new \RuntimeException('Fiscal year must be in Authorization stage to enact an Appropriation Ordinance.');
        }

        $db = db_connect();
        $sums = $db->table('budget_line_items li')
            ->select('COALESCE(SUM(li.lfc_recommended), 0) AS exec_total, COALESCE(SUM(li.sb_approved), 0) AS sb_total')
            ->join('budget_proposals p', 'p.id = li.proposal_id')
            ->where('p.fiscal_year_id', $fiscalYearId)
            ->where('p.proposal_type', 'ANNUAL')
            ->get()
            ->getRowArray();

        $execTotal = (float) ($sums['exec_total'] ?? 0);
        $sbTotal = (float) ($sums['sb_total'] ?? 0);

        if ($sbTotal > $execTotal) {
            throw new \RuntimeException(sprintf(
                'Sec. 326 RA 7160 Hard Block: SB Approved total (₱%s) cannot exceed Executive Proposed/LFC Recommended total (₱%s).',
                number_format($sbTotal, 2),
                number_format($execTotal, 2)
            ));
        }

        $capCheck = $this->capValidator->evaluate($fiscalYearId, 'sb_approved');
        if (! $capCheck['passed']) {
            throw new \RuntimeException('Statutory cap validation failed on SB Approved figures: ' . implode(' ', $capCheck['blockers']));
        }

        $db->transException(true)->transStart();

        $fyModel->update($fiscalYearId, [
            'ordinance_no'   => $ordinanceNo,
            'ordinance_date' => $ordinanceDate,
        ]);
        $db->table('budget_proposals')
            ->where('fiscal_year_id', $fiscalYearId)
            ->where('proposal_type', 'ANNUAL')
            ->update(['status' => 'SB_Enacted']);

        $this->audit->log($fiscalYearId, 'ENACT_ORDINANCE', 'budget_fiscal_years', $fiscalYearId, $fy, [
            'ordinance_no'   => $ordinanceNo,
            'ordinance_date' => $ordinanceDate,
        ], $userId);

        $db->transComplete();

        return ['success' => true, 'ordinance_no' => $ordinanceNo];
    }

    /**
     * Phase 2 -> 3: Mayor signs (or SB overrides veto) and transmits to Sangguniang Panlalawigan (3-day rule).
     */
    public function transmitToSp(int $fiscalYearId, string $submittedDate, int $userId, bool $isVetoOverride = false): array
    {
        $fyModel = new FiscalYearModel();
        $fy = $fyModel->find($fiscalYearId);
        if ($fy === null || $fy['current_stage'] !== 'Authorization') {
            throw new \RuntimeException('Fiscal year must be in Authorization stage.');
        }
        if (empty($fy['ordinance_no'])) {
            throw new \RuntimeException('Cannot transmit to SP without an enacted Appropriation Ordinance number.');
        }

        $db = db_connect();
        $db->transException(true)->transStart();

        $fyModel->update($fiscalYearId, [
            'current_stage'     => 'Review',
            'sp_submitted_date' => $submittedDate,
            'sp_action_status'  => 'Pending',
        ]);

        $this->audit->log(
            $fiscalYearId,
            $isVetoOverride ? 'SB_VETO_OVERRIDE_TRANSMIT_SP' : 'MAYOR_SIGN_TRANSMIT_SP',
            'budget_fiscal_years',
            $fiscalYearId,
            $fy,
            ['current_stage' => 'Review', 'sp_submitted_date' => $submittedDate],
            $userId
        );

        $db->transComplete();

        return ['success' => true, 'stage' => 'Review'];
    }

    /**
     * Phase 3 -> 4: Record SP 90-day Review action and optionally freeze disallowed line items.
     *
     * @param list<int> $disallowedLineItemIds
     */
    public function recordSpAction(int $fiscalYearId, string $spStatus, array $disallowedLineItemIds, int $userId): array
    {
        if (! in_array($spStatus, ['Operative', 'Operative_In_Part', 'Inoperative'], true)) {
            throw new \InvalidArgumentException('Invalid SP action status.');
        }

        $fyModel = new FiscalYearModel();
        $fy = $fyModel->find($fiscalYearId);
        if ($fy === null || $fy['current_stage'] !== 'Review') {
            throw new \RuntimeException('Fiscal year must be in Review stage.');
        }

        $db = db_connect();
        $db->transException(true)->transStart();

        $nextStage = $spStatus === 'Inoperative' ? 'Authorization' : 'Execution';

        $fyModel->update($fiscalYearId, [
            'sp_action_status' => $spStatus,
            'current_stage'    => $nextStage,
        ]);

        if ($disallowedLineItemIds !== []) {
            $db->table('budget_line_items')
                ->whereIn('id', array_map('intval', $disallowedLineItemIds))
                ->update(['is_sp_disallowed' => 1]);
        }

        if ($spStatus !== 'Inoperative') {
            $db->table('budget_proposals')
                ->where('fiscal_year_id', $fiscalYearId)
                ->where('proposal_type', 'ANNUAL')
                ->update(['status' => 'SP_Operative']);
        }

        $this->audit->log($fiscalYearId, 'RECORD_SP_ACTION', 'budget_fiscal_years', $fiscalYearId, $fy, [
            'sp_action_status'    => $spStatus,
            'current_stage'       => $nextStage,
            'disallowed_item_ids' => $disallowedLineItemIds,
        ], $userId);

        $db->transComplete();

        return ['success' => true, 'stage' => $nextStage, 'sp_action_status' => $spStatus];
    }

    /**
     * Phase 4 -> 5 -> Closed: Advance to Accountability or execute Year-End Closing.
     */
    public function closeFiscalYear(int $fiscalYearId, int $userId): array
    {
        $fyModel = new FiscalYearModel();
        $fy = $fyModel->find($fiscalYearId);
        if ($fy === null) {
            throw new \RuntimeException('Fiscal year not found.');
        }

        $db = db_connect();
        $db->transException(true)->transStart();

        // Flag unpaid certified CAFOAs as Continuing Accounts Payable (is_continuing_ap = 1)
        $db->table('budget_obligations')
            ->where('fiscal_year_id', $fiscalYearId)
            ->whereIn('status', ['BoxB_Certified', 'BoxC_Verified', 'Partially_Disbursed'])
            ->where('unliquidated_balance >', 0)
            ->update(['is_continuing_ap' => 1]);

        $fyModel->update($fiscalYearId, [
            'current_stage' => 'Closed',
            'is_locked'     => 1,
        ]);

        $this->audit->log($fiscalYearId, 'YEAR_END_CLOSE', 'budget_fiscal_years', $fiscalYearId, $fy, [
            'current_stage' => 'Closed',
            'is_locked'     => 1,
        ], $userId);

        $db->transComplete();

        return ['success' => true, 'stage' => 'Closed'];
    }
}
