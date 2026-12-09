<?php

namespace App\Controllers\Procurement;

class ProcurementDashboardController extends BaseProcurementController
{
    public function index(): string
    {
        $roleSlugs = $this->currentUserRoleSlugs();
        $isAdmin = array_intersect($roleSlugs, ['administrator', 'superadmin', 'super_admin', 'admin']) !== [];

        $allFeatures = [
            [
                'key'         => 'ppmp',
                'stage'       => '01 · Planning',
                'title'       => 'PPMP Management',
                'description' => 'Prepare, submit, verify budget, approve, and export unit Project Procurement Management Plans.',
                'url'         => 'procurement/ppmp',
                'tone'        => 'primary',
                'roles'       => ['end_user', 'dept_head', 'budget_officer', 'bac_secretariat', 'hope'],
            ],
            [
                'key'         => 'app',
                'stage'       => '02 · Consolidation',
                'title'       => 'APP Consolidation',
                'description' => 'Consolidate approved departmental PPMPs into the municipal Annual Procurement Plan.',
                'url'         => 'procurement/app',
                'tone'        => 'info',
                'roles'       => ['bac_secretariat', 'budget_officer', 'hope'],
            ],
            [
                'key'         => 'pr',
                'stage'       => '03 · Requisition',
                'title'       => 'Purchase Requests',
                'description' => 'Create and route Purchase Requests tied to approved PPMP items with PDF and Excel export.',
                'url'         => 'procurement/pr',
                'tone'        => 'primary',
                'roles'       => ['end_user', 'dept_head', 'budget_officer', 'treasurer', 'bac_secretariat', 'hope'],
            ],
            [
                'key'         => 'suppliers',
                'stage'       => '04 · Directory',
                'title'       => 'Suppliers Registry',
                'description' => 'Maintain accredited vendor profiles, contact details, and supplier blacklist status.',
                'url'         => 'procurement/suppliers',
                'tone'        => 'secondary',
                'roles'       => ['end_user', 'dept_head', 'budget_officer', 'treasurer', 'bac_secretariat', 'hope'],
            ],
            [
                'key'         => 'awards',
                'stage'       => '05 · Awarding',
                'title'       => 'Notices of Award',
                'description' => 'Issue, conform, cancel, and print official Notices of Award (NOA) for winning bidders.',
                'url'         => 'procurement/awards',
                'tone'        => 'warning',
                'roles'       => ['end_user', 'dept_head', 'budget_officer', 'treasurer', 'bac_secretariat', 'hope'],
            ],
            [
                'key'         => 'po',
                'stage'       => '06 · Ordering',
                'title'       => 'Purchase Orders',
                'description' => 'Generate Purchase Orders from NOAs, certify fund availability, approve, and export PDF.',
                'url'         => 'procurement/po',
                'tone'        => 'success',
                'roles'       => ['end_user', 'dept_head', 'budget_officer', 'treasurer', 'bac_secretariat', 'hope'],
            ],
            [
                'key'         => 'ntp',
                'stage'       => '07 · Mobilization',
                'title'       => 'Notice to Proceed',
                'description' => 'Issue Notices to Proceed (NTP), log supplier receipt dates, and generate printable copies.',
                'url'         => 'procurement/ntp',
                'tone'        => 'info',
                'roles'       => ['end_user', 'dept_head', 'budget_officer', 'treasurer', 'bac_secretariat', 'hope'],
            ],
            [
                'key'         => 'preferences',
                'stage'       => '08 · Configuration',
                'title'       => 'Procurement Preferences',
                'description' => 'Configure official signatories, procurement thresholds, and custom document templates.',
                'url'         => 'procurement/preferences',
                'tone'        => 'dark',
                'roles'       => ['bac_secretariat', 'budget_officer', 'hope'],
            ],
        ];

        $features = [];
        foreach ($allFeatures as $feature) {
            if ($isAdmin || $roleSlugs === [] || array_intersect($roleSlugs, $feature['roles']) !== []) {
                $features[] = $feature;
            }
        }

        return view('procurement/index', array_merge($this->data, [
            'title'    => 'Procurement Management',
            'features' => $features,
        ]));
    }
}
