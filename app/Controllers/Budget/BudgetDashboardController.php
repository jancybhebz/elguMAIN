<?php

namespace App\Controllers\Budget;

use App\Models\Budget\AuditLogModel;
use App\Models\Budget\ProposalModel;
use App\Services\Budget\CapValidationService;
use App\Services\Budget\LbpConsolidationService;

class BudgetDashboardController extends BaseBudgetController
{
    public function index()
    {
        $fy = $this->resolveFiscalYear();
        $fyId = (int) ($fy['id'] ?? 0);
        $roles = $this->policy->resolveCurrentUserRoles();
        $primaryRole = $this->policy->getPrimaryRoleSlug($roles);
        $scopedDeptId = ($primaryRole === 'dept_head') ? $this->getCurrentUserOfficeId() : null;

        $capEval = $fyId > 0
            ? (new CapValidationService())->evaluate($fyId, ($fy['current_stage'] === 'Authorization' ? 'sb_approved' : 'budget_year_proposed'))
            : ['passed' => true, 'blockers' => [], 'warnings' => [], 'metrics' => []];

        $consolidation = new LbpConsolidationService();
        $saaodb = $fyId > 0 ? $consolidation->getSaaodb($fyId, $scopedDeptId) : [];

        $proposals = $fyId > 0 ? (new ProposalModel())->getWithDepartment($fyId, $scopedDeptId) : [];
        $submittedCount = count(array_filter($proposals, static fn ($p) => $p['status'] !== 'Draft'));
        $totalDepts = max(1, count($this->getOffices()));

        $totalReleased = array_sum(array_column($saaodb, 'released_allotments'));
        $totalObligated = array_sum(array_column($saaodb, 'obligations_incurred'));
        $totalDisbursed = array_sum(array_column($saaodb, 'disbursements'));
        $totalUnpaidAp = array_sum(array_column($saaodb, 'unpaid_obligations'));

        $db = db_connect();
        $pendingCafoas = $fyId > 0
            ? $db->table('budget_obligations ob')
                ->select('ob.*, o.office_name')
                ->join('offices o', 'o.id = ob.department_id', 'left')
                ->where('ob.fiscal_year_id', $fyId)
                ->whereIn('ob.status', ['Draft', 'BoxA_Signed', 'BoxB_Certified'])
                ->orderBy('ob.created_at', 'DESC')
                ->limit(10)
                ->get()
                ->getResultArray()
            : [];

        $auditLogs = $fyId > 0
            ? (new AuditLogModel())->where('fiscal_year_id', $fyId)->orderBy('created_at', 'DESC')->limit(15)->findAll()
            : [];

        $data = $this->baseViewData('Budget Executive Dashboard', $fy);
        $data += [
            'capEval'        => $capEval,
            'proposals'      => $proposals,
            'submittedCount' => $submittedCount,
            'totalDepts'     => $totalDepts,
            'saaodb'         => $saaodb,
            'totalReleased'  => $totalReleased,
            'totalObligated' => $totalObligated,
            'totalDisbursed' => $totalDisbursed,
            'totalUnpaidAp'  => $totalUnpaidAp,
            'pendingCafoas'  => $pendingCafoas,
            'auditLogs'      => $auditLogs,
            'lbpForms'       => [
                ['code' => '1',  'name' => 'LBP Form 1 — Budget of Expenditures & Sources of Financing'],
                ['code' => '2',  'name' => 'LBP Form 2 — Programmed Appropriation (Departmental)'],
                ['code' => '2A', 'name' => 'LBP Form 2-A — Special Purpose Appropriations (SPAs)'],
                ['code' => '3',  'name' => 'LBP Form 3 — Personnel Schedule (Plantilla)'],
                ['code' => '3A', 'name' => 'LBP Form 3-A — Summary of Personnel Services'],
                ['code' => '4',  'name' => 'LBP Form 4 — Mandate, MFOs & Performance Targets'],
                ['code' => '5',  'name' => 'LBP Form 5 — Statement of Indebtedness'],
                ['code' => '6',  'name' => 'LBP Form 6 — Statutory & Contractual Obligations'],
                ['code' => '7',  'name' => 'LBP Form 7 — Fund Allocation by Sector'],
            ],
        ];

        return view('budget/dashboard/index', $data);
    }
}
