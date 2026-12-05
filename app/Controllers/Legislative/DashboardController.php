<?php

namespace App\Controllers\Legislative;

use App\Models\Legislative\MeasureModel;
use App\Models\Legislative\ReferralModel;
use App\Models\Legislative\SessionModel;
use App\Models\Legislative\SettingsModel;
use App\Services\Legislative\LegislativeWorkflow;

class DashboardController extends BaseLegisController
{
    public function index(): string
    {
        $measureModel = new MeasureModel();
        $sessionModel = new SessionModel();
        $referralModel = new ReferralModel();
        $settings = (new SettingsModel())->getAllMap();

        $measures = $measureModel->getListWithAuthor();
        $mayorWindow = (int) ($settings['mayor_action_days'] ?? 10);
        $spWindow = (int) ($settings['sp_transmittal_days'] ?? 3);

        $counts = [
            'total_measures'    => count($measures),
            'ordinances'        => 0,
            'resolutions'       => 0,
            'in_committee'      => 0,
            'for_mayor_action'  => 0,
            'enacted'           => 0,
            'deemed_approved'   => 0,
            'sp_overdue'        => 0,
        ];

        $mayorWatchlist = [];
        $spWatchlist = [];

        foreach ($measures as $m) {
            if ($m['type'] === 'ORDINANCE') {
                $counts['ordinances']++;
            } else {
                $counts['resolutions']++;
            }
            if ($m['status'] === 'IN_COMMITTEE') {
                $counts['in_committee']++;
            }
            if ($m['status'] === 'TRANSMITTED_MAYOR') {
                $counts['for_mayor_action']++;
                $mayorStatus = LegislativeWorkflow::getMayorActionStatus($m, $mayorWindow);
                if ($mayorStatus['is_deemed_approved']) {
                    $counts['deemed_approved']++;
                }
                $m['mayor_tracker'] = $mayorStatus;
                $mayorWatchlist[] = $m;
            }
            if (in_array($m['status'], ['ENACTED', 'TRANSMITTED_SP', 'SP_APPROVED'], true)) {
                $counts['enacted']++;
            }
            $spStatus = LegislativeWorkflow::getSpTransmittalStatus($m, $spWindow);
            if ($spStatus['is_overdue']) {
                $counts['sp_overdue']++;
                $m['sp_tracker'] = $spStatus;
                $spWatchlist[] = $m;
            }
        }

        $pendingReferrals = array_values(array_filter(
            $referralModel->getPendingForDashboard(),
            static fn (array $r) => ($r['report_status'] ?? '') !== 'REPORTED_OUT'
        ));

        $upcomingSessions = array_slice($sessionModel->getAllWithPresiding(), 0, 5);
        usort($spWatchlist, static fn (array $a, array $b): int =>
            (int) $b['sp_tracker']['days_since_enacted'] <=> (int) $a['sp_tracker']['days_since_enacted']
        );

        return $this->legisView('dashboard/index', [
            'title'            => 'Legislative Information System (SB)',
            'counts'           => $counts,
            'mayorWatchlist'   => $mayorWatchlist,
            'spWatchlist'      => $spWatchlist,
            'pendingReferrals' => array_slice($pendingReferrals, 0, 8),
            'upcomingSessions' => $upcomingSessions,
            'recentMeasures'   => array_slice($measures, 0, 8),
        ]);
    }
}
