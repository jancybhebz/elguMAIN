<?php

namespace App\Services\Budget;

use App\Models\Budget\FiscalYearModel;
use App\Models\Budget\IndebtednessModel;
use App\Models\Budget\PlantillaModel;

class LbpConsolidationService
{
    public function __construct(
        private readonly AipUacsValidationService $aipUacs = new AipUacsValidationService(),
        private readonly CapValidationService $capValidator = new CapValidationService()
    ) {
    }

    /**
     * LBP Form 1: Budget of Expenditures and Sources of Financing.
     */
    public function getLbpForm1(int $fiscalYearId): array
    {
        $fy = (new FiscalYearModel())->find($fiscalYearId);
        $sectors = $this->aipUacs->computeSectorRollup($fiscalYearId, 'budget_year_proposed');
        $sbSectors = $this->aipUacs->computeSectorRollup($fiscalYearId, 'sb_approved');

        $totalProposed = array_sum(array_column($sectors, 'TOTAL'));
        $totalSb = array_sum(array_column($sbSectors, 'TOTAL'));

        return [
            'fiscal_year'    => $fy,
            'receipts'       => [
                ['particulars' => 'Beginning Cash Balance / Unappropriated Surplus', 'uacs' => '3-01-01-010', 'past_year' => 0.0, 'sem1' => 0.0, 'sem2' => 0.0, 'proposed' => 0.0],
                ['particulars' => 'Real Property Tax (Basic + Special)', 'uacs' => '4-01-02-040', 'past_year' => (float) ($fy['prior_year_actual_rpt'] ?? 0), 'sem1' => 0.0, 'sem2' => 0.0, 'proposed' => (float) ($fy['prior_year_actual_rpt'] ?? 0)],
                ['particulars' => 'National Tax Allotment (NTA)', 'uacs' => '4-01-06-010', 'past_year' => (float) ($fy['nta_share_amount'] ?? 0), 'sem1' => 0.0, 'sem2' => 0.0, 'proposed' => (float) ($fy['nta_share_amount'] ?? 0)],
                ['particulars' => 'Other Local Taxes, Fees & Charges', 'uacs' => '4-02-01-010', 'past_year' => max(0.0, (float) ($fy['prior_year_regular_income'] ?? 0) - (float) ($fy['prior_year_actual_rpt'] ?? 0) - (float) ($fy['nta_share_amount'] ?? 0)), 'sem1' => 0.0, 'sem2' => 0.0, 'proposed' => max(0.0, (float) ($fy['prior_year_regular_income'] ?? 0) - (float) ($fy['prior_year_actual_rpt'] ?? 0) - (float) ($fy['nta_share_amount'] ?? 0))],
            ],
            'expenditure_sectors' => $sectors,
            'total_proposed'      => round($totalProposed, 2),
            'total_sb_approved'   => round($totalSb, 2),
        ];
    }

    /**
     * LBP Form 2 (Departmental) or 2-A (SPAs).
     */
    public function getLbpForm2(int $fiscalYearId, ?int $departmentId = null, bool $isSpa = false): array
    {
        $builder = db_connect()->table('budget_line_items li')
            ->select('li.*, ac.uacs_object_code, ac.account_title, ac.expense_class, aip.aip_reference_code, aip.ppa_description, o.office_name, p.department_id')
            ->join('budget_proposals p', 'p.id = li.proposal_id')
            ->join('offices o', 'o.id = p.department_id', 'left')
            ->join('budget_account_codes ac', 'ac.id = li.account_code_id')
            ->join('budget_aip_items aip', 'aip.id = li.aip_item_id', 'left')
            ->where('p.fiscal_year_id', $fiscalYearId)
            ->where('li.is_spa_item', $isSpa ? 1 : 0);

        if ($departmentId !== null && $departmentId > 0) {
            $builder->where('p.department_id', $departmentId);
        }

        return $builder->orderBy('o.office_name', 'ASC')
            ->orderBy('ac.expense_class', 'ASC')
            ->orderBy('ac.uacs_object_code', 'ASC')
            ->get()
            ->getResultArray();
    }

    /**
     * LBP Forms 3 & 3-A (Plantilla of Personnel).
     */
    public function getLbpForm3(int $fiscalYearId, ?int $departmentId = null): array
    {
        $builder = (new PlantillaModel())
            ->select('budget_plantilla.*, offices.office_name')
            ->join('offices', 'offices.id = budget_plantilla.department_id', 'left')
            ->where('budget_plantilla.fiscal_year_id', $fiscalYearId);

        if ($departmentId !== null && $departmentId > 0) {
            $builder->where('budget_plantilla.department_id', $departmentId);
        }

        return $builder->orderBy('offices.office_name', 'ASC')
            ->orderBy('budget_plantilla.item_no_new', 'ASC')
            ->findAll();
    }

    /**
     * LBP Form 4 (Mandate, Vision, Mission, Organizational Outcome & MFO Targets).
     */
    public function getLbpForm4(int $fiscalYearId, ?int $departmentId = null): array
    {
        $builder = db_connect()->table('budget_mfo_targets mfo')
            ->select('mfo.*, aip.aip_reference_code, aip.ppa_description, p.department_id, p.mandate, p.vision, p.mission, p.organizational_outcome, o.office_name')
            ->join('budget_proposals p', 'p.id = mfo.proposal_id')
            ->join('budget_aip_items aip', 'aip.id = mfo.aip_item_id')
            ->join('offices o', 'o.id = p.department_id', 'left')
            ->where('p.fiscal_year_id', $fiscalYearId);

        if ($departmentId !== null && $departmentId > 0) {
            $builder->where('p.department_id', $departmentId);
        }

        $mfos = $builder->orderBy('aip.aip_reference_code', 'ASC')->get()->getResultArray();

        // Attach PS / MOOE / CO / FE totals from linked line items
        $lineSums = db_connect()->table('budget_line_items li')
            ->select('li.mfo_target_id, ac.expense_class, SUM(li.budget_year_proposed) AS amt')
            ->join('budget_proposals p', 'p.id = li.proposal_id')
            ->join('budget_account_codes ac', 'ac.id = li.account_code_id')
            ->where('p.fiscal_year_id', $fiscalYearId)
            ->where('li.mfo_target_id IS NOT NULL')
            ->groupBy(['li.mfo_target_id', 'ac.expense_class'])
            ->get()
            ->getResultArray();

        $costMap = [];
        foreach ($lineSums as $ls) {
            $mfoId = (int) $ls['mfo_target_id'];
            $costMap[$mfoId][$ls['expense_class']] = (float) $ls['amt'];
        }

        foreach ($mfos as &$mfo) {
            $id = (int) $mfo['id'];
            $mfo['ps_amount'] = $costMap[$id]['PS'] ?? 0.0;
            $mfo['mooe_amount'] = $costMap[$id]['MOOE'] ?? 0.0;
            $mfo['co_amount'] = $costMap[$id]['CO'] ?? 0.0;
            $mfo['fe_amount'] = $costMap[$id]['FE'] ?? 0.0;
            $mfo['total_amount'] = $mfo['ps_amount'] + $mfo['mooe_amount'] + $mfo['co_amount'] + $mfo['fe_amount'];
        }

        return $mfos;
    }

    /**
     * LBP Form 5 (Statement of Indebtedness).
     */
    public function getLbpForm5(int $fiscalYearId): array
    {
        return (new IndebtednessModel())
            ->where('fiscal_year_id', $fiscalYearId)
            ->orderBy('date_contracted', 'ASC')
            ->findAll();
    }

    /**
     * LBP Form 6 (Statement of Statutory and Contractual Obligations).
     */
    public function getLbpForm6(int $fiscalYearId): array
    {
        $eval = $this->capValidator->evaluate($fiscalYearId, 'budget_year_proposed');
        $gauges = $eval['metrics']['gauges'] ?? [];
        $rows = [];
        foreach ($gauges as $g) {
            $rows[] = [
                'description' => $g['label'],
                'amount'      => $g['actual'],
                'target'      => $g['target'],
                'remarks'     => $g['formula'] . ($g['passed'] ? ' [COMPLIANT]' : ' [NON-COMPLIANT]'),
            ];
        }
        return $rows;
    }

    /**
     * LBP Form 7 (Statement of Fund Allocation by Sector).
     */
    public function getLbpForm7(int $fiscalYearId): array
    {
        $sectors = $this->aipUacs->computeSectorRollup($fiscalYearId, 'budget_year_proposed');
        $grandTotal = array_sum(array_column($sectors, 'TOTAL'));
        foreach ($sectors as $code => &$row) {
            $row['sector_code'] = $code;
            $row['pct_share'] = $grandTotal > 0 ? round(($row['TOTAL'] / $grandTotal) * 100, 2) : 0.0;
        }
        return ['sectors' => $sectors, 'grand_total' => round($grandTotal, 2)];
    }

    /**
     * SAAODB (Statement of Appropriations, Allotments, Obligations, Disbursements and Balances).
     */
    public function getSaaodb(int $fiscalYearId, ?int $departmentId = null): array
    {
        $db = db_connect();
        $builder = $db->table('budget_line_items li')
            ->select('li.id AS line_item_id, aip.aip_reference_code, ac.account_title, ac.uacs_object_code, ac.expense_class, o.office_name,
                li.sb_approved, li.lfc_recommended,
                COALESCE(SUM(DISTINCT a.released_amount), 0) AS released_allotments,
                COALESCE(SUM(DISTINCT a.obligated_amount), 0) AS obligations_incurred,
                COALESCE(SUM(DISTINCT a.disbursed_amount), 0) AS disbursements')
            ->join('budget_proposals p', 'p.id = li.proposal_id')
            ->join('offices o', 'o.id = p.department_id', 'left')
            ->join('budget_account_codes ac', 'ac.id = li.account_code_id')
            ->join('budget_aip_items aip', 'aip.id = li.aip_item_id', 'left')
            ->join('budget_allotments a', 'a.line_item_id = li.id', 'left')
            ->where('p.fiscal_year_id', $fiscalYearId)
            ->where('li.is_sp_disallowed', 0);

        if ($departmentId !== null && $departmentId > 0) {
            $builder->where('p.department_id', $departmentId);
        }

        $rows = $builder->groupBy('li.id')
            ->orderBy('o.office_name', 'ASC')
            ->orderBy('ac.uacs_object_code', 'ASC')
            ->get()
            ->getResultArray();

        // Fetch approved adjustments per line item
        $adjs = $db->table('budget_adjustments')
            ->where('fiscal_year_id', $fiscalYearId)
            ->where('status', 'Approved')
            ->get()
            ->getResultArray();

        $adjMap = [];
        foreach ($adjs as $adj) {
            $amt = (float) $adj['amount'];
            if (! empty($adj['source_line_item_id'])) {
                $sid = (int) $adj['source_line_item_id'];
                $adjMap[$sid] = ($adjMap[$sid] ?? 0.0) - $amt;
            }
            if (! empty($adj['target_line_item_id'])) {
                $tid = (int) $adj['target_line_item_id'];
                $adjMap[$tid] = ($adjMap[$tid] ?? 0.0) + $amt;
            }
        }

        foreach ($rows as &$r) {
            $lid = (int) $r['line_item_id'];
            $orig = (float) ($r['sb_approved'] > 0 ? $r['sb_approved'] : $r['lfc_recommended']);
            $suppRealign = round($adjMap[$lid] ?? 0.0, 2);
            $adjusted = round($orig + $suppRealign, 2);
            $released = round((float) $r['released_allotments'], 2);
            $obligated = round((float) $r['obligations_incurred'], 2);
            $disbursed = round((float) $r['disbursements'], 2);

            $r['original_appropriations'] = $orig;
            $r['supplemental_realignment'] = $suppRealign;
            $r['adjusted_appropriations'] = $adjusted;
            $r['unreleased_balance'] = round($adjusted - $released, 2);
            $r['unobligated_allotment'] = round($released - $obligated, 2);
            $r['unpaid_obligations'] = round($obligated - $disbursed, 2);
            $r['utilization_pct'] = $adjusted > 0 ? round(($obligated / $adjusted) * 100, 2) : 0.0;
        }

        return $rows;
    }
}
