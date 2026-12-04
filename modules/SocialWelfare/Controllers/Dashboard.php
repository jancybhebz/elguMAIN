<?php

namespace Modules\SocialWelfare\Controllers;

use Modules\SocialWelfare\Models\AssistanceRequestModel;
use Modules\SocialWelfare\Models\BeneficiaryModel;
use Modules\SocialWelfare\Models\CaseModel;
use Modules\SocialWelfare\Models\FundAllocationModel;

class Dashboard extends BaseSwController
{
    public function index(): string
    {
        $db = db_connect();
        $beneficiaries = new BeneficiaryModel();
        $requests = new AssistanceRequestModel();
        $cases = new CaseModel();
        $funds = new FundAllocationModel();

        $totalBeneficiaries = $beneficiaries->countAllResults();
        $pendingRequests = $db->table('sw_assistance_requests')
            ->whereIn('status', ['Draft', 'Intake', 'Assessed'])
            ->countAllResults();

        $totals = $db->table('sw_assistance_requests')
            ->select("
                SUM(CASE WHEN status = 'Approved' THEN amount_approved ELSE 0 END) AS obligated_total,
                SUM(CASE WHEN status = 'Disbursed' THEN amount_approved ELSE 0 END) AS disbursed_total
            ")
            ->where('YEAR(created_at)', (int) date('Y'))
            ->get()
            ->getRowArray();

        $activeHighRiskCases = $cases->whereIn('status', ['Open', 'Monitoring'])
            ->where('risk_level', 'High')
            ->countAllResults();

        $ledger = $funds->getUtilizationLedger((int) date('Y'));
        $totalAllocated = array_sum(array_column($ledger, 'allocated_amount'));
        $totalObligated = (float) ($totals['obligated_total'] ?? 0);
        $totalDisbursed = (float) ($totals['disbursed_total'] ?? 0);
        $utilizationPct = $totalAllocated > 0
            ? round((($totalObligated + $totalDisbursed) / $totalAllocated) * 100, 1)
            : 0.0;

        $recentRequests = array_slice($requests->getListWithBeneficiary(), 0, 8);

        return $this->swView('dashboard/index', [
            'title' => 'Social Welfare Dashboard',
            'summary' => [
                'total_beneficiaries' => $totalBeneficiaries,
                'pending_requests' => $pendingRequests,
                'obligated_total' => $totalObligated,
                'disbursed_total' => $totalDisbursed,
                'active_high_risk_cases' => $activeHighRiskCases,
                'total_allocated' => $totalAllocated,
                'utilization_pct' => $utilizationPct,
            ],
            'ledger' => $ledger,
            'recentRequests' => $recentRequests,
        ]);
    }
}
