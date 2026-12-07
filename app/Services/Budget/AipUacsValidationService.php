<?php

namespace App\Services\Budget;

use App\Models\Budget\AccountCodeModel;
use App\Models\Budget\AipItemModel;
use App\Models\Budget\LineItemModel;
use App\Models\Budget\MfoTargetModel;
use App\Models\Budget\PlantillaModel;
use App\Models\Budget\ProposalModel;

class AipUacsValidationService
{
    public const COA_CAPITALIZATION_THRESHOLD = 50000.00;

    /**
     * Validates a single budget line item payload before saving.
     *
     * @return array{valid: bool, errors: list<string>, warnings: list<string>, auto_is_spa: int}
     */
    public function validateLineItem(array $payload, ?int $excludeLineItemId = null): array
    {
        $errors = [];
        $warnings = [];
        $autoIsSpa = (int) ($payload['is_spa_item'] ?? 0);

        $proposal = (new ProposalModel())->find((int) ($payload['proposal_id'] ?? 0));
        if ($proposal === null) {
            return ['valid' => false, 'errors' => ['Parent budget proposal not found.'], 'warnings' => [], 'auto_is_spa' => $autoIsSpa];
        }

        $account = (new AccountCodeModel())->find((int) ($payload['account_code_id'] ?? 0));
        if ($account === null || (int) $account['is_active'] !== 1) {
            return ['valid' => false, 'errors' => ['Invalid or inactive UACS account code.'], 'warnings' => [], 'auto_is_spa' => $autoIsSpa];
        }

        $aipId = (int) ($payload['aip_item_id'] ?? 0);
        $aip = $aipId > 0 ? (new AipItemModel())->find($aipId) : null;

        // Rule 1: Mandatory AIP & Office Match (unless SPA item)
        if ($autoIsSpa === 0) {
            if ($aip === null) {
                $errors[] = 'Every LBP Form 2 line item must link to a valid AIP Reference Code.';
            } else {
                if ((int) $aip['fiscal_year_id'] !== (int) $proposal['fiscal_year_id']) {
                    $errors[] = 'AIP item belongs to a different fiscal year.';
                }
                if ((int) $aip['department_id'] !== (int) $proposal['department_id']) {
                    $errors[] = 'AIP item does not belong to the proposing department.';
                }
            }

            // Zero-Orphan: LBP Form 2 must link to an MFO target
            $mfoId = (int) ($payload['mfo_target_id'] ?? 0);
            $mfo = $mfoId > 0 ? (new MfoTargetModel())->find($mfoId) : null;
            if ($mfo === null || (int) $mfo['proposal_id'] !== (int) $proposal['id']) {
                $errors[] = 'Every LBP Form 2 line item must link to a valid LBP Form 4 MFO target in this proposal.';
            }
        }

        $proposedAmt = (float) ($payload['budget_year_proposed'] ?? 0);

        // Rule 2: AIP Ceiling Guardrail (Sec. 305(i), RA 7160)
        if ($aip !== null && (float) $aip['aip_total_amount'] > 0) {
            $db = db_connect();
            $builder = $db->table('budget_line_items')
                ->selectSum('budget_year_proposed', 'used_total')
                ->where('aip_item_id', $aip['id']);
            if ($excludeLineItemId !== null && $excludeLineItemId > 0) {
                $builder->where('id !=', $excludeLineItemId);
            }
            $used = (float) ($builder->get()->getRowArray()['used_total'] ?? 0);
            if (($used + $proposedAmt) > (float) $aip['aip_total_amount']) {
                $errors[] = sprintf(
                    'AIP Ceiling Exceeded (Sec. 305(i)): Proposed total ₱%s exceeds AIP ceiling ₱%s.',
                    number_format($used + $proposedAmt, 2),
                    number_format((float) $aip['aip_total_amount'], 2)
                );
            }
        }

        // Rule 3a: COA ₱50,000 Capitalization Threshold for CO (1-07-*)
        if ($account['expense_class'] === 'CO' && $proposedAmt > 0 && $proposedAmt < self::COA_CAPITALIZATION_THRESHOLD) {
            $errors[] = sprintf(
                'COA Capitalization Threshold: Capital Outlay (%s) under ₱%s must be reclassified to MOOE Semi-Expendable (5-02-03-210 / 5-02-03-220).',
                $account['uacs_object_code'],
                number_format(self::COA_CAPITALIZATION_THRESHOLD, 2)
            );
        }

        // Rule 3b: 20% DF auto-route to LBP 2-A & block PS / prohibited MOOE (JMC No. 1)
        if ($aip !== null && $aip['funding_source'] === '20_DF') {
            $autoIsSpa = 1;
            if ($account['expense_class'] === 'PS') {
                $errors[] = 'DBM-DOF-DILG JMC No. 1: Personal Services (PS) codes are strictly prohibited under the 20% Development Fund.';
            }
            if ((int) ($account['is_20df_prohibited'] ?? 0) === 1) {
                $errors[] = sprintf('DBM-DOF-DILG JMC No. 1: Account %s (%s) is prohibited under the 20%% Development Fund.', $account['uacs_object_code'], $account['account_title']);
            }
        }

        return [
            'valid'       => $errors === [],
            'errors'      => $errors,
            'warnings'    => $warnings,
            'auto_is_spa' => $autoIsSpa,
        ];
    }

    /**
     * Checks Zero-Orphan & MPDC verification before a proposal can be submitted to LFC.
     *
     * @return array{passed: bool, errors: list<string>}
     */
    public function validateProposalReadiness(int $proposalId): array
    {
        $errors = [];
        $mfos = (new MfoTargetModel())->where('proposal_id', $proposalId)->findAll();
        $lines = (new LineItemModel())->where('proposal_id', $proposalId)->where('is_spa_item', 0)->findAll();

        if ($mfos === []) {
            $errors[] = 'At least one LBP Form 4 MFO target is required.';
        }

        foreach ($mfos as $mfo) {
            if (($mfo['status'] ?? 'Draft') !== 'MPDC_Verified' && ($mfo['status'] ?? 'Draft') !== 'LFC_Reviewed' && ($mfo['status'] ?? 'Draft') !== 'SB_Approved') {
                $errors[] = sprintf('MFO %s must be MPDC_Verified before advancing to LFC.', $mfo['mfo_code']);
            }
            $linkedCount = 0;
            foreach ($lines as $line) {
                if ((int) ($line['mfo_target_id'] ?? 0) === (int) $mfo['id']) {
                    $linkedCount++;
                }
            }
            if ($linkedCount === 0) {
                $errors[] = sprintf('MFO %s has no linked UACS line items (Zero-Orphan rule).', $mfo['mfo_code']);
            }
        }

        foreach ($lines as $line) {
            if (empty($line['mfo_target_id'])) {
                $errors[] = sprintf('Line item #%d is not linked to any MFO target.', $line['id']);
            }
        }

        return ['passed' => $errors === [], 'errors' => $errors];
    }

    /**
     * Computes Plantilla PS totals per department for LBP Form 3-A -> Form 2 lock.
     */
    public function getPlantillaPsTotal(int $fiscalYearId, int $departmentId): float
    {
        $row = (new PlantillaModel())
            ->selectSum('total_ps_cost', 'ps_total')
            ->where('fiscal_year_id', $fiscalYearId)
            ->where('department_id', $departmentId)
            ->get()
            ->getRowArray();

        return round((float) ($row['ps_total'] ?? 0), 2);
    }

    /**
     * Dynamic Sector Rollup for LBP Form 7 (1000, 3000, 8000, 9000 x Expense Class).
     *
     * @return array<string, array<string, float>>
     */
    public function computeSectorRollup(int $fiscalYearId, string $column = 'budget_year_proposed'): array
    {
        $allowedCols = ['budget_year_proposed', 'lfc_recommended', 'sb_approved'];
        if (! in_array($column, $allowedCols, true)) {
            $column = 'budget_year_proposed';
        }

        $sectors = [
            '1000' => ['label' => 'General Public Services', 'PS' => 0.0, 'MOOE' => 0.0, 'CO' => 0.0, 'FE' => 0.0, 'TOTAL' => 0.0],
            '3000' => ['label' => 'Social Services', 'PS' => 0.0, 'MOOE' => 0.0, 'CO' => 0.0, 'FE' => 0.0, 'TOTAL' => 0.0],
            '8000' => ['label' => 'Economic Services', 'PS' => 0.0, 'MOOE' => 0.0, 'CO' => 0.0, 'FE' => 0.0, 'TOTAL' => 0.0],
            '9000' => ['label' => 'Other Services / Special Purpose', 'PS' => 0.0, 'MOOE' => 0.0, 'CO' => 0.0, 'FE' => 0.0, 'TOTAL' => 0.0],
        ];

        $rows = db_connect()->table('budget_line_items li')
            ->select("COALESCE(aip.sector_code, '9000') AS sector_code, ac.expense_class, SUM(li.{$column}) AS amt")
            ->join('budget_proposals p', 'p.id = li.proposal_id')
            ->join('budget_account_codes ac', 'ac.id = li.account_code_id')
            ->join('budget_aip_items aip', 'aip.id = li.aip_item_id', 'left')
            ->where('p.fiscal_year_id', $fiscalYearId)
            ->where('li.is_sp_disallowed', 0)
            ->groupBy(['sector_code', 'ac.expense_class'])
            ->get()
            ->getResultArray();

        foreach ($rows as $r) {
            $sec = (string) ($r['sector_code'] ?? '9000');
            if (! isset($sectors[$sec])) {
                $sec = '9000';
            }
            $cls = (string) ($r['expense_class'] ?? 'MOOE');
            $amt = (float) ($r['amt'] ?? 0);
            if (isset($sectors[$sec][$cls])) {
                $sectors[$sec][$cls] += $amt;
                $sectors[$sec]['TOTAL'] += $amt;
            }
        }

        return $sectors;
    }
}
