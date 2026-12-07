<?php

namespace App\Services\Budget;

use App\Models\Budget\CapSettingModel;
use App\Models\Budget\FiscalYearModel;

class CapValidationService
{
    /**
     * Evaluates all 9 statutory ceilings & mandatory floors for a fiscal year.
     *
     * @param string $column 'budget_year_proposed' | 'lfc_recommended' | 'sb_approved'
     * @return array{passed: bool, blockers: list<string>, warnings: list<string>, metrics: array<string, mixed>}
     */
    public function evaluate(int $fiscalYearId, string $column = 'budget_year_proposed'): array
    {
        $allowedCols = ['budget_year_proposed', 'lfc_recommended', 'sb_approved'];
        if (! in_array($column, $allowedCols, true)) {
            $column = 'budget_year_proposed';
        }

        $fy = (new FiscalYearModel())->find($fiscalYearId);
        if ($fy === null) {
            return [
                'passed'   => false,
                'blockers' => ['Fiscal year record not found.'],
                'warnings' => [],
                'metrics'  => [],
            ];
        }

        $db = db_connect();
        $caps = (new CapSettingModel())->getEffectiveForFiscalYear($fiscalYearId);

        // Aggregate line items for this fiscal year
        $rows = $db->table('budget_line_items li')
            ->select('li.*, ac.expense_class, ac.is_waived_ps, aip.gad_attributed_amount, aip.is_gad_tagged')
            ->join('budget_proposals p', 'p.id = li.proposal_id')
            ->join('budget_account_codes ac', 'ac.id = li.account_code_id')
            ->join('budget_aip_items aip', 'aip.id = li.aip_item_id', 'left')
            ->where('p.fiscal_year_id', $fiscalYearId)
            ->where('p.proposal_type', 'ANNUAL')
            ->where('li.is_sp_disallowed', 0)
            ->get()
            ->getResultArray();

        $totalAppropriations = 0.0;
        $totalPs = 0.0;
        $waivedPs = 0.0;
        $df20Total = 0.0;
        $ldrrmfQrf = 0.0;
        $ldrrmfMit = 0.0;
        $scPwdTotal = 0.0;
        $lcpcTotal = 0.0;
        $aidBarangayTotal = 0.0;
        $discretionaryTotal = 0.0;

        foreach ($rows as $row) {
            $amt = (float) ($row[$column] ?? 0);
            $totalAppropriations += $amt;

            if (($row['expense_class'] ?? '') === 'PS') {
                $totalPs += $amt;
                if ((int) ($row['is_waived_ps'] ?? 0) === 1) {
                    $waivedPs += $amt;
                }
            }

            if ((int) ($row['is_discretionary'] ?? 0) === 1) {
                $discretionaryTotal += $amt;
            }

            switch ($row['spa_category'] ?? null) {
                case '20_DF':
                    $df20Total += $amt;
                    break;
                case 'LDRRMF_QRF':
                    $ldrrmfQrf += $amt;
                    break;
                case 'LDRRMF_MITIGATION':
                    $ldrrmfMit += $amt;
                    break;
                case 'SC_PWD':
                    $scPwdTotal += $amt;
                    break;
                case 'LCPC':
                    $lcpcTotal += $amt;
                    break;
                case 'AID_BARANGAY':
                    $aidBarangayTotal += $amt;
                    break;
            }
        }

        // GAD attributed amount across unique AIP items linked to this FY
        $gadRow = $db->table('budget_aip_items')
            ->selectSum('gad_attributed_amount', 'gad_sum')
            ->where('fiscal_year_id', $fiscalYearId)
            ->where('is_gad_tagged', 1)
            ->get()
            ->getRowArray();
        $gadTotal = (float) ($gadRow['gad_sum'] ?? 0);

        // Debt service from LBP Form 5
        $debtRow = $db->table('budget_indebtedness')
            ->select('COALESCE(SUM(due_principal + due_interest), 0) AS total_debt')
            ->where('fiscal_year_id', $fiscalYearId)
            ->get()
            ->getRowArray();
        $debtServiceTotal = (float) ($debtRow['total_debt'] ?? 0);

        $priorRegularIncome = (float) ($fy['prior_year_regular_income'] ?? 0);
        $priorRpt = (float) ($fy['prior_year_actual_rpt'] ?? 0);
        $ntaShare = (float) ($fy['nta_share_amount'] ?? 0);
        $barangayCount = (int) ($fy['barangay_count'] ?? 0);
        $incomeClass = (string) ($fy['income_class'] ?? '4th');

        $isUpperClass = in_array($incomeClass, ['1st', '2nd', '3rd'], true);
        $psCapPct = (float) ($caps[$isUpperClass ? 'PS_CAP_1_3' : 'PS_CAP_4_6']['threshold_value'] ?? ($isUpperClass ? 45.0 : 55.0));
        $df20Pct = (float) ($caps['DF_20']['threshold_value'] ?? 20.0);
        $ldrrmfPct = (float) ($caps['LDRRMF_5']['threshold_value'] ?? 5.0);
        $qrfMinPct = (float) ($caps['LDRRMF_QRF_30']['threshold_value'] ?? 30.0);
        $mitMaxPct = (float) ($caps['LDRRMF_MIT_70']['threshold_value'] ?? 70.0);
        $gadPct = (float) ($caps['GAD_5']['threshold_value'] ?? 5.0);
        $scPwdPct = (float) ($caps['SC_PWD_1']['threshold_value'] ?? 1.0);
        $lcpcPct = (float) ($caps['LCPC_1']['threshold_value'] ?? 1.0);
        $aidPerBrgy = (float) ($caps['AID_BARANGAY']['threshold_value'] ?? 1000.0);
        $debtCapPct = (float) ($caps['DEBT_SERVICE_20']['threshold_value'] ?? 20.0);
        $discCapPct = (float) ($caps['DISCRETIONARY_2']['threshold_value'] ?? 2.0);

        $netPs = max(0.0, $totalPs - $waivedPs);
        $psLimit = round($priorRegularIncome * ($psCapPct / 100), 2);
        $psRatio = $priorRegularIncome > 0 ? round(($netPs / $priorRegularIncome) * 100, 2) : 0.0;

        $df20Required = round($ntaShare * ($df20Pct / 100), 2);
        $ldrrmfTotal = $ldrrmfQrf + $ldrrmfMit;
        $ldrrmfRequired = round($priorRegularIncome * ($ldrrmfPct / 100), 2);
        $qrfSharePct = $ldrrmfTotal > 0 ? round(($ldrrmfQrf / $ldrrmfTotal) * 100, 2) : 0.0;
        $mitSharePct = $ldrrmfTotal > 0 ? round(($ldrrmfMit / $ldrrmfTotal) * 100, 2) : 0.0;

        $gadRequired = round($totalAppropriations * ($gadPct / 100), 2);
        $scPwdRequired = round($totalAppropriations * ($scPwdPct / 100), 2);
        $lcpcRequired = round($ntaShare * ($lcpcPct / 100), 2);
        $aidRequired = round($aidPerBrgy * $barangayCount, 2);
        $debtLimit = round($priorRegularIncome * ($debtCapPct / 100), 2);
        $discLimit = round($priorRpt * ($discCapPct / 100), 2);

        $blockers = [];
        $warnings = [];

        if ($priorRegularIncome > 0 && $netPs > $psLimit) {
            $blockers[] = sprintf('PS Cap Exceeded (Sec. 325(a)): Net PS ₱%s exceeds %s%% ceiling of ₱%s.', number_format($netPs, 2), $psCapPct, number_format($psLimit, 2));
        }
        if ($ntaShare > 0 && $df20Total < $df20Required) {
            $blockers[] = sprintf('20%% Development Fund Shortfall (Sec. 287): ₱%s is below required ₱%s.', number_format($df20Total, 2), number_format($df20Required, 2));
        }
        if ($priorRegularIncome > 0 && $ldrrmfTotal < $ldrrmfRequired) {
            $blockers[] = sprintf('5%% LDRRMF Shortfall (RA 10121): ₱%s is below required ₱%s.', number_format($ldrrmfTotal, 2), number_format($ldrrmfRequired, 2));
        }
        if ($ldrrmfTotal > 0 && ($qrfSharePct < $qrfMinPct || $mitSharePct > $mitMaxPct)) {
            $blockers[] = sprintf('LDRRMF 30/70 Split Violation (RA 10121): QRF is %.2f%% (min %.0f%%) and Mitigation is %.2f%% (max %.0f%%).', $qrfSharePct, $qrfMinPct, $mitSharePct, $mitMaxPct);
        }
        if ($totalAppropriations > 0 && $gadTotal < $gadRequired) {
            $blockers[] = sprintf('5%% GAD Budget Shortfall (RA 9710): ₱%s is below required ₱%s.', number_format($gadTotal, 2), number_format($gadRequired, 2));
        }
        if ($totalAppropriations > 0 && $scPwdTotal < $scPwdRequired) {
            $blockers[] = sprintf('1%% Senior Citizens & PWD Shortfall: ₱%s is below required ₱%s.', number_format($scPwdTotal, 2), number_format($scPwdRequired, 2));
        }
        if ($ntaShare > 0 && $lcpcTotal < $lcpcRequired) {
            $blockers[] = sprintf('1%% LCPC Shortfall (RA 9344): ₱%s is below required ₱%s.', number_format($lcpcTotal, 2), number_format($lcpcRequired, 2));
        }
        if ($barangayCount > 0 && $aidBarangayTotal < $aidRequired) {
            $blockers[] = sprintf('Aid to Barangays Shortfall (Sec. 324(c)): ₱%s is below ₱%s (%d barangays).', number_format($aidBarangayTotal, 2), number_format($aidRequired, 2), $barangayCount);
        }
        if ($priorRegularIncome > 0 && $debtServiceTotal > $debtLimit) {
            $blockers[] = sprintf('Debt Service Ceiling Exceeded (Sec. 324(b)): ₱%s exceeds 20%% ceiling of ₱%s.', number_format($debtServiceTotal, 2), number_format($debtLimit, 2));
        }
        if ($priorRpt > 0 && $discretionaryTotal > $discLimit) {
            $blockers[] = sprintf('Discretionary Fund Ceiling Exceeded (Sec. 325(h)): ₱%s exceeds 2%% RPT ceiling of ₱%s.', number_format($discretionaryTotal, 2), number_format($discLimit, 2));
        }
        if ($totalAppropriations <= 0) {
            $warnings[] = 'No budget line items encoded yet for this fiscal year.';
        }

        $gauges = [
            [
                'code' => 'PS_CAP', 'label' => 'Personal Services Cap', 'type' => 'CEILING',
                'actual' => $netPs, 'target' => $psLimit, 'pct' => $psRatio, 'limit_pct' => $psCapPct,
                'passed' => ($priorRegularIncome <= 0 || $netPs <= $psLimit),
                'formula' => sprintf('(Total PS ₱%s - Waived PS ₱%s) / Prior Regular Income ₱%s', number_format($totalPs, 2), number_format($waivedPs, 2), number_format($priorRegularIncome, 2)),
            ],
            [
                'code' => 'DEBT_SERVICE', 'label' => 'Debt Service Ceiling', 'type' => 'CEILING',
                'actual' => $debtServiceTotal, 'target' => $debtLimit,
                'pct' => $priorRegularIncome > 0 ? round(($debtServiceTotal / $priorRegularIncome) * 100, 2) : 0.0, 'limit_pct' => $debtCapPct,
                'passed' => ($priorRegularIncome <= 0 || $debtServiceTotal <= $debtLimit),
                'formula' => sprintf('LBP Form 5 (Principal + Interest) ₱%s <= 20%% Regular Income', number_format($debtServiceTotal, 2)),
            ],
            [
                'code' => 'DISCRETIONARY', 'label' => 'Mayor Discretionary Fund', 'type' => 'CEILING',
                'actual' => $discretionaryTotal, 'target' => $discLimit,
                'pct' => $priorRpt > 0 ? round(($discretionaryTotal / $priorRpt) * 100, 2) : 0.0, 'limit_pct' => $discCapPct,
                'passed' => ($priorRpt <= 0 || $discretionaryTotal <= $discLimit),
                'formula' => sprintf('Discretionary ₱%s <= 2%% Prior Year Actual RPT ₱%s', number_format($discretionaryTotal, 2), number_format($priorRpt, 2)),
            ],
            [
                'code' => 'DF_20', 'label' => '20% Development Fund', 'type' => 'FLOOR',
                'actual' => $df20Total, 'target' => $df20Required,
                'pct' => $ntaShare > 0 ? round(($df20Total / $ntaShare) * 100, 2) : 0.0, 'limit_pct' => $df20Pct,
                'passed' => ($ntaShare <= 0 || $df20Total >= $df20Required),
                'formula' => sprintf('20%% DF SPA ₱%s >= 20%% NTA Share ₱%s', number_format($df20Total, 2), number_format($ntaShare, 2)),
            ],
            [
                'code' => 'LDRRMF_5', 'label' => '5% LDRRMF (30/70 Split)', 'type' => 'FLOOR',
                'actual' => $ldrrmfTotal, 'target' => $ldrrmfRequired,
                'pct' => $priorRegularIncome > 0 ? round(($ldrrmfTotal / $priorRegularIncome) * 100, 2) : 0.0, 'limit_pct' => $ldrrmfPct,
                'qrf_pct' => $qrfSharePct, 'mit_pct' => $mitSharePct,
                'passed' => ($priorRegularIncome <= 0 || ($ldrrmfTotal >= $ldrrmfRequired && ($ldrrmfTotal == 0.0 || ($qrfSharePct >= $qrfMinPct && $mitSharePct <= $mitMaxPct)))),
                'formula' => sprintf('QRF ₱%s (%.1f%%) + Mitigation ₱%s (%.1f%%)', number_format($ldrrmfQrf, 2), $qrfSharePct, number_format($ldrrmfMit, 2), $mitSharePct),
            ],
            [
                'code' => 'GAD_5', 'label' => '5% GAD Attribution', 'type' => 'FLOOR',
                'actual' => $gadTotal, 'target' => $gadRequired,
                'pct' => $totalAppropriations > 0 ? round(($gadTotal / $totalAppropriations) * 100, 2) : 0.0, 'limit_pct' => $gadPct,
                'passed' => ($totalAppropriations <= 0 || $gadTotal >= $gadRequired),
                'formula' => sprintf('GAD-Tagged AIP ₱%s >= 5%% Total Appropriations ₱%s', number_format($gadTotal, 2), number_format($totalAppropriations, 2)),
            ],
            [
                'code' => 'SC_PWD_1', 'label' => '1% Senior Citizens & PWD', 'type' => 'FLOOR',
                'actual' => $scPwdTotal, 'target' => $scPwdRequired,
                'pct' => $totalAppropriations > 0 ? round(($scPwdTotal / $totalAppropriations) * 100, 2) : 0.0, 'limit_pct' => $scPwdPct,
                'passed' => ($totalAppropriations <= 0 || $scPwdTotal >= $scPwdRequired),
                'formula' => sprintf('SC/PWD SPA ₱%s >= 1%% Total Appropriations ₱%s', number_format($scPwdTotal, 2), number_format($totalAppropriations, 2)),
            ],
            [
                'code' => 'LCPC_AID', 'label' => '1% LCPC & Aid to Barangays', 'type' => 'FLOOR',
                'actual' => $lcpcTotal + $aidBarangayTotal, 'target' => $lcpcRequired + $aidRequired,
                'pct' => $ntaShare > 0 ? round(($lcpcTotal / $ntaShare) * 100, 2) : 0.0, 'limit_pct' => $lcpcPct,
                'passed' => (($ntaShare <= 0 || $lcpcTotal >= $lcpcRequired) && ($barangayCount <= 0 || $aidBarangayTotal >= $aidRequired)),
                'formula' => sprintf('LCPC ₱%s (>= 1%% NTA) + Aid to Barangays ₱%s (>= ₱%s)', number_format($lcpcTotal, 2), number_format($aidBarangayTotal, 2), number_format($aidRequired, 2)),
            ],
        ];

        return [
            'passed'   => $blockers === [],
            'blockers' => $blockers,
            'warnings' => $warnings,
            'metrics'  => [
                'total_appropriations' => round($totalAppropriations, 2),
                'total_ps'             => round($totalPs, 2),
                'waived_ps'            => round($waivedPs, 2),
                'net_ps'               => round($netPs, 2),
                'ps_cap_pct'           => $psCapPct,
                'ps_ratio_pct'         => $psRatio,
                'ps_limit'             => $psLimit,
                'ps_buffer'            => round($psLimit - $netPs, 2),
                'spa_total'            => round($df20Total + $ldrrmfTotal + $scPwdTotal + $lcpcTotal + $aidBarangayTotal, 2),
                'gauges'               => $gauges,
            ],
        ];
    }
}
