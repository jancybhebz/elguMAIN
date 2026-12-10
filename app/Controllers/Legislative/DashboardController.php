<?php

namespace App\Controllers\Legislative;

use App\Models\Legislative\CommitteeActionModel;
use App\Models\Legislative\MeasureModel;
use App\Models\Legislative\SessionModel;
use App\Models\Legislative\TransmittalModel;

class DashboardController extends BaseLegisController
{
    public function index(): string
    {
        $measureModel     = new MeasureModel();
        $sessionModel     = new SessionModel();
        $actionModel      = new CommitteeActionModel();
        $transmittalModel = new TransmittalModel();

        $measures = $measureModel->getListWithAuthor();
        $counts   = [
            'total'             => count($measures),
            'draft_docketed'    => 0,
            'in_committee'      => 0,
            'floor_reading'     => 0,
            'mayor_pending'     => 0,
            'sp_pending'        => 0,
            'enacted_effective' => 0,
        ];

        foreach ($measures as $m) {
            $status = (string) $m['status'];
            if (in_array($status, ['DRAFT', 'DOCKETED'], true)) {
                $counts['draft_docketed']++;
            } elseif ($status === 'IN_COMMITTEE') {
                $counts['in_committee']++;
            } elseif (in_array($status, ['FIRST_READING', 'CALENDARED_2ND', 'SECOND_READING', 'THIRD_READING', 'ADOPTED'], true)) {
                $counts['floor_reading']++;
            } elseif ($status === 'TRANSMITTED_MAYOR') {
                $counts['mayor_pending']++;
            } elseif ($status === 'TRANSMITTED_SP') {
                $counts['sp_pending']++;
            } elseif ($status === 'ENACTED_EFFECTIVE') {
                $counts['enacted_effective']++;
            }
        }

        return $this->renderLegis('legislative/dashboard/index', [
            'title'            => 'SB Legislative Dashboard',
            'counts'           => $counts,
            'recentMeasures'   => array_slice($measures, 0, 10),
            'upcomingSessions' => array_slice($sessionModel->getAllWithPresiding(), 0, 5),
            'upcomingHearings' => $actionModel->getUpcomingPublicHearings(),
            'mayorWatchlist'   => $transmittalModel->getPendingByTarget('Mayor'),
            'spWatchlist'      => $transmittalModel->getPendingByTarget('Sangguniang_Panlalawigan'),
            'canViewLibrary'   => $this->canViewLibrary(),
        ]);
    }

    private function canViewLibrary(): bool
    {
        $roleIds = \App\Models\ApplicationModel::resolveSessionRoleIds();
        if ($roleIds === []) return false;
        try {
            return db_connect()->table('legis_role_permissions rp')
                ->join('legis_permissions p', 'p.id = rp.permission_id')
                ->whereIn('rp.role_id', $roleIds)
                ->where('p.permission_code', 'legis.library.view')
                ->countAllResults() > 0;
        } catch (\Throwable) {
            return false;
        }
    }
}
