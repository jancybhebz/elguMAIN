<?php

namespace App\Controllers\Budget;

use App\Libraries\Budget\Exports\BudgetPdfExporter;

class BudgetInfoController extends BaseBudgetController
{
    /**
     * Render the Budget Management General Information, Documentation,
     * Instruction Manual, How-To Guides, FAQ, Knowledge Base, and Cap Sandbox.
     */
    public function index()
    {
        $fy = $this->resolveFiscalYear();
        $data = $this->baseViewData('Budget Management General Information & Documentation', $fy);

        $data += [
            'segment'        => 'budget',
            'subsegment'     => 'info',
            'roleChecklists' => $this->getRoleChecklists(),
            'moduleCatalog'  => $this->getModuleCatalog(),
            'statutoryCaps'  => $this->getStatutoryCaps(),
            'glossaryItems'  => $this->getGlossaryItems(),
            'faqItems'       => $this->getFaqItems(),
        ];

        return view('budget/info/index', $data);
    }

    /**
     * Export a print-ready PDF version of the Budget Management Manual.
     */
    public function exportPdf()
    {
        $fy = $this->resolveFiscalYear();
        $html = view('budget/info/pdf', [
            'activeFy'      => $fy,
            'moduleCatalog' => $this->getModuleCatalog(),
            'statutoryCaps' => $this->getStatutoryCaps(),
            'glossaryItems' => $this->getGlossaryItems(),
            'faqItems'      => $this->getFaqItems(),
        ]);

        $year = (int) ($fy['fiscal_year'] ?? date('Y'));
        (new BudgetPdfExporter())->renderHtmlToPdf(
            $html,
            "Budget_Management_Manual_FY{$year}.pdf",
            'a4',
            'portrait',
            true
        );
    }

    /**
     * Role-personalized onboarding and operational checklists.
     *
     * @return array<string, array<string, mixed>>
     */
    private function getRoleChecklists(): array
    {
        return [
            'budget_officer' => [
                'label' => 'Municipal Budget Officer (LBO)',
                'badge' => 'bg-primary',
                'summary' => 'Coordinates the entire 5-phase budget lifecycle, enforces statutory caps, certifies CAFOA Box B, and consolidates LBP Forms 1–7 and SAAODB.',
                'tasks' => [
                    ['step' => 'Configure Fiscal Year, Income Class, NTA Share, UACS, and Cap Settings', 'url' => 'budget/settings'],
                    ['step' => 'Evaluate department proposals & run 9-cap compliance checks', 'url' => 'budget/preparation'],
                    ['step' => 'Manage SB transmittal & SP 90-day review actions', 'url' => 'budget/review'],
                    ['step' => 'Release AROs & process Sec. 336 same-class realignments', 'url' => 'budget/execution'],
                    ['step' => 'Certify CAFOA Box B (Allotment Availability)', 'url' => 'budget/cafoa'],
                    ['step' => 'Generate SAAODB & close the Fiscal Year', 'url' => 'budget/accountability'],
                ],
            ],
            'dept_head' => [
                'label' => 'Department Head',
                'badge' => 'bg-info text-dark',
                'summary' => 'Prepares department proposals, MFO targets (LBP Form 4), and line items; initiates CAFOA requests and signs Box A.',
                'tasks' => [
                    ['step' => 'Create department budget proposal & link AIP items', 'url' => 'budget/preparation'],
                    ['step' => 'Define MFOs & performance targets (LBP Form 4)', 'url' => 'budget/preparation'],
                    ['step' => 'Encode UACS line items & submit proposal to LFC', 'url' => 'budget/preparation'],
                    ['step' => 'Create CAFOA obligation requests & sign Box A', 'url' => 'budget/cafoa'],
                ],
            ],
            'mayor' => [
                'label' => 'Municipal Mayor (Local Chief Executive)',
                'badge' => 'bg-success',
                'summary' => 'Approves executive budget proposals, transmits LEP to Sangguniang Bayan on or before Oct 16, and oversees ARO/CAFOA execution.',
                'tasks' => [
                    ['step' => 'Review Executive Dashboard & statutory compliance gauges', 'url' => 'budget/overview'],
                    ['step' => 'Transmit Local Expenditure Program (LEP) to SB', 'url' => 'budget/authorization'],
                    ['step' => 'Monitor 90-day SP review status & disallowances', 'url' => 'budget/review'],
                    ['step' => 'Approve ARO releases & Sec. 336 realignments', 'url' => 'budget/execution'],
                ],
            ],
            'treasurer' => [
                'label' => 'Municipal Treasurer',
                'badge' => 'bg-warning text-dark',
                'summary' => 'Certifies income estimates (LBP Form 1), validates prior-year regular income, and tracks cash disbursements.',
                'tasks' => [
                    ['step' => 'Verify Prior-Year Regular Income & NTA in Dashboard', 'url' => 'budget/overview'],
                    ['step' => 'Review & export LBP Form 1 (Sources of Financing)', 'url' => 'budget/lbp-forms'],
                    ['step' => 'Monitor disbursement links & unpaid payables (SAAODB)', 'url' => 'budget/accountability'],
                ],
            ],
            'accountant' => [
                'label' => 'Municipal Accountant',
                'badge' => 'bg-secondary',
                'summary' => 'Maintains UACS codes, verifies CAFOA Box C, posts Disbursement Vouchers (DVs) with auto-deobligation, and reconciles SAAODB.',
                'tasks' => [
                    ['step' => 'Maintain UACS Object of Expenditure codes', 'url' => 'budget/settings'],
                    ['step' => 'Verify CAFOA Box C (Obligation Accounting)', 'url' => 'budget/cafoa'],
                    ['step' => 'Post partial/final DV liquidations on Box C CAFOAs', 'url' => 'budget/cafoa'],
                    ['step' => 'Reconcile & export SAAODB reports', 'url' => 'budget/accountability'],
                ],
            ],
            'mpdc' => [
                'label' => 'Municipal Planning & Dev. Coordinator (MPDC)',
                'badge' => 'bg-dark',
                'summary' => 'Manages the AIP Registry, verifies LBP Form 4 MFOs, and validates 20% Development Fund projects against DBM-DOF-DILG JMC No. 1.',
                'tasks' => [
                    ['step' => 'Register & maintain AIP items in Budget Settings', 'url' => 'budget/settings'],
                    ['step' => 'Verify department MFO targets (LBP Form 4)', 'url' => 'budget/preparation'],
                    ['step' => 'Monitor 20% DF compliance on Executive Dashboard', 'url' => 'budget/overview'],
                ],
            ],
            'sb_user' => [
                'label' => 'Sangguniang Bayan (SB) Member',
                'badge' => 'bg-purple',
                'summary' => 'Deliberates on the Executive Budget, enforces Sec. 326 ceiling rules, enacts the Appropriation Ordinance, and transmits to SP within 3 days.',
                'tasks' => [
                    ['step' => 'Review submitted LEP & LBP Forms 1–7', 'url' => 'budget/lbp-forms'],
                    ['step' => 'Encode SB-approved amounts (Sec. 326 ceiling enforced)', 'url' => 'budget/authorization'],
                    ['step' => 'Enact Appropriation Ordinance & transmit to SP (3-day rule)', 'url' => 'budget/authorization'],
                ],
            ],
            'administrator' => [
                'label' => 'System Administrator',
                'badge' => 'bg-danger',
                'summary' => 'Full administrative oversight across all Budget Management phases, settings, roles, and audit logs.',
                'tasks' => [
                    ['step' => 'Inspect Executive Dashboard & Audit Trail', 'url' => 'budget/overview'],
                    ['step' => 'Configure Fiscal Years, AIP, & UACS', 'url' => 'budget/settings'],
                    ['step' => 'Review LBP Forms 1–7 & SAAODB Exports', 'url' => 'budget/lbp-forms'],
                ],
            ],
        ];
    }

    /**
     * Complete catalog of Budget Management routes and features.
     *
     * @return list<array<string, string>>
     */
    private function getModuleCatalog(): array
    {
        return [
            [
                'name' => 'Executive Dashboard',
                'route' => 'budget/overview',
                'phase' => 'All Phases',
                'roles' => 'All 7 Budget Roles + Admin',
                'icon' => 'pie-chart',
                'description' => 'Displays 4 Executive KPI cards (Total Annual Budget, PS Cap Ratio, Submission/Obligation %, SPA/Liquidation), 9 live Statutory Compliance Gauges with detail drawer, Quick LBP downloads, Pending CAFOAs, and Audit Trail.',
            ],
            [
                'name' => 'Phase 1: Budget Preparation',
                'route' => 'budget/preparation',
                'phase' => 'Preparation',
                'roles' => 'Dept Head, Budget Officer, MPDC, Accountant, Treasurer',
                'icon' => 'edit-3',
                'description' => 'Department proposal encoding, LBP Form 4 MFO verification (MPDC), UACS line-item encoding with COA ₱50,000 CO threshold & Zero-Orphan MFO checks, LBP Form 3 Plantilla, LBP Form 5 Indebtedness, and LFC evaluation.',
            ],
            [
                'name' => 'Phase 2: Authorization (SB)',
                'route' => 'budget/authorization',
                'phase' => 'Authorization',
                'roles' => 'Mayor, Budget Officer, SB Member',
                'icon' => 'check-square',
                'description' => 'Executive transmittal of LEP to SB (Oct 16 statutory deadline), SB deliberation with RA 7160 Sec. 326 ceiling enforcement (SB cannot increase total executive budget), Appropriation Ordinance enactment, and 3-day SP transmittal.',
            ],
            [
                'name' => 'Phase 3: SP Review',
                'route' => 'budget/review',
                'phase' => 'Review',
                'roles' => 'Budget Officer (Action), All Roles (Read)',
                'icon' => 'clock',
                'description' => 'Tracks the 90-day Sangguniang Panlalawigan review window, records SP Operative/Deemed-Operative/Disallowed actions, and enforces automatic obligation freezes on disallowed items.',
            ],
            [
                'name' => 'Phase 4: Execution & ARO',
                'route' => 'budget/execution',
                'phase' => 'Execution',
                'roles' => 'Budget Officer, Mayor, Dept Head',
                'icon' => 'play-circle',
                'description' => 'Allotment Release Order (ARO) issuance against enacted appropriations and Sec. 336 same-class realignments (PS-to-PS, MOOE-to-MOOE, CO-to-CO) within authorized ceilings.',
            ],
            [
                'name' => 'CAFOA & Disbursements',
                'route' => 'budget/cafoa',
                'phase' => 'Execution',
                'roles' => 'Dept Head (Box A), Budget Officer (Box B), Accountant (Box C & DV)',
                'icon' => 'file-text',
                'description' => 'Atomic row-locked CAFOA numbering ([FUND]-[CLASS]-[YYYY]-[MM]-[SERIES]), Segregation-of-Duties Box A/B/C certifications, partial/final Disbursement Voucher (DV) liquidations with auto-deobligation, and QR-verified PDF export.',
            ],
            [
                'name' => 'Phase 5: Accountability & SAAODB',
                'route' => 'budget/accountability',
                'phase' => 'Accountability',
                'roles' => 'Budget Officer, Accountant, All Roles (Read)',
                'icon' => 'bar-chart-2',
                'description' => 'Real-time Statement of Appropriations, Allotments, Obligations, Disbursements, and Balances (SAAODB) with PDF/Excel export and Fiscal Year closing.',
            ],
            [
                'name' => 'LBP Forms 1–7 & Exporters',
                'route' => 'budget/lbp-forms',
                'phase' => 'All Phases',
                'roles' => 'Mayor, Budget Officer, Treasurer, Accountant, MPDC, SB',
                'icon' => 'printer',
                'description' => 'Generates official DBM Local Budget Preparation (LBP) Forms 1, 2, 2A, 3, 3A, 4, 5, 6, and 7 in Dompdf (with QR verification on certified forms) and multi-sheet PhpSpreadsheet Excel workbooks.',
            ],
            [
                'name' => 'Budget Settings',
                'route' => 'budget/settings',
                'phase' => 'Configuration',
                'roles' => 'Budget Officer, Accountant, MPDC',
                'icon' => 'settings',
                'description' => 'Manages Fiscal Years (income class, NTA share, prior-year regular income, active stage), AIP Registry (Sec. 305(i) ceilings), UACS Account Codes (dashless format), and statutory cap settings.',
            ],
        ];
    }

    /**
     * 9 Statutory Caps and Mandatory Floors enforced by CapValidationService.
     *
     * @return list<array<string, string>>
     */
    private function getStatutoryCaps(): array
    {
        return [
            ['name' => 'Personal Services (PS) Cap', 'basis' => 'RA 7160 Sec. 325(a)', 'rule' => 'Max 45% (1st–3rd Class) or 55% (4th–6th Class) of Prior-Year Regular Income (excluding Waived PS).', 'type' => 'Ceiling'],
            ['name' => '20% Development Fund (DF)', 'basis' => 'RA 7160 Sec. 287 / JMC No. 1', 'rule' => 'Min 20% of National Tax Allotment (NTA) for eligible capital/development projects.', 'type' => 'Floor'],
            ['name' => '5% LDRRMF', 'basis' => 'RA 10121 Sec. 21', 'rule' => 'Min 5% of Estimated Regular Revenue, split 30% Quick Response Fund (QRF) & 70% Mitigation.', 'type' => 'Floor'],
            ['name' => '5% GAD Attribution', 'basis' => 'RA 9710 (Magna Carta of Women)', 'rule' => 'Min 5% of Total Annual Budget attributed to Gender and Development programs.', 'type' => 'Floor'],
            ['name' => '1% Senior Citizens & PWD', 'basis' => 'RA 9994 / GAA Mandate', 'rule' => 'Min 1% of Total Annual Budget for Senior Citizens and Persons with Disabilities.', 'type' => 'Floor'],
            ['name' => '1% LCPC', 'basis' => 'RA 9344 Sec. 15', 'rule' => 'Min 1% of NTA allocated for Local Council for the Protection of Children.', 'type' => 'Floor'],
            ['name' => 'Aid to Barangays', 'basis' => 'RA 7160 Sec. 324(c)', 'rule' => 'Mandatory minimum ₱1,000.00 per barangay within the municipality.', 'type' => 'Floor'],
            ['name' => '20% Debt Service Cap', 'basis' => 'RA 7160 Sec. 324(b)', 'rule' => 'Max 20% of Regular Income for annual debt amortization (principal + interest).', 'type' => 'Ceiling'],
            ['name' => '2% Discretionary Fund Cap', 'basis' => 'RA 7160 Sec. 325(h)', 'rule' => 'Max 2% of Actual Real Property Tax (RPT) collections of the next preceding year.', 'type' => 'Ceiling'],
        ];
    }

    /**
     * LGU Budget Knowledge Base & Glossary.
     *
     * @return list<array<string, string>>
     */
    private function getGlossaryItems(): array
    {
        return [
            ['term' => 'AIP (Annual Investment Program)', 'definition' => 'The yearly slice of the Local Development Investment Program (LDIP). Under RA 7160 Sec. 305(i), local budgets must operationalize the approved AIP; no project can exceed its AIP ceiling.'],
            ['term' => 'UACS (Unified Accounts Code Structure)', 'definition' => 'Government-wide coding framework for financial transactions (stored in dashless format in elguMAIN) classifying PS (5-01), MOOE (5-02), and CO (1-07 / 5-06).'],
            ['term' => 'NTA (National Tax Allotment)', 'definition' => 'Formerly IRA; the LGU\'s statutory share in national taxes, serving as the base for the 20% Development Fund and 1% LCPC floor.'],
            ['term' => 'Waived PS Items', 'definition' => 'Personal Services expenditures legally excluded from the 45%/55% PS cap computation (e.g., Magna Carta benefits for health workers, devolved personnel, hazard pay).'],
            ['term' => 'CAFOA', 'definition' => 'Certification on Appropriations, Funds and Obligation of Allotment — the mandatory control document with Box A (Dept Head), Box B (Budget Officer), and Box C (Accountant) before disbursement.'],
            ['term' => 'ARO (Allotment Release Order)', 'definition' => 'Formal authority issued during Execution phase releasing portions of enacted appropriations for obligation.'],
            ['term' => 'SAAODB', 'definition' => 'Statement of Appropriations, Allotments, Obligations, Disbursements, and Balances — the primary accountability report showing unobligated allotments and unpaid payables.'],
            ['term' => 'COA ₱50,000 CO Threshold', 'definition' => 'COA Circular capitalization rule requiring tangible items costing ₱50,000 or more to be classified under Capital Outlay (CO) rather than MOOE.'],
            ['term' => 'Sec. 326 SB Ceiling', 'definition' => 'RA 7160 rule prohibiting the Sangguniang Bayan from increasing the total amount proposed in the Executive Budget (LEP).'],
            ['term' => 'Sec. 336 Realignment', 'definition' => 'Augmentation/realignment of savings within the same expense class (PS→PS, MOOE→MOOE, CO→CO) authorized by ordinance or delegated authority.'],
        ];
    }

    /**
     * Frequently Asked Questions.
     *
     * @return list<array<string, string>>
     */
    private function getFaqItems(): array
    {
        return [
            [
                'q' => 'Why am I blocked from submitting or transmitting the budget to SB?',
                'a' => 'The system enforces all 9 statutory caps/floors via CapValidationService. Check the Executive Dashboard Statutory Compliance Gauges for any red blocker (e.g., PS Ratio exceeding 45%/55%, 20% DF below floor, or missing 5% LDRRMF 30/70 split) and resolve them in Budget Preparation.',
            ],
            [
                'q' => 'Why does encoding a Capital Outlay item under MOOE fail validation?',
                'a' => 'Per COA capitalization rules enforced by AipUacsValidationService, any single-unit item with a cost of ₱50,000.00 or above must use a Capital Outlay (CO) UACS code instead of MOOE.',
            ],
            [
                'q' => 'Why can\'t the same user sign Box A, Box B, and Box C on a CAFOA?',
                'a' => 'BudgetPolicyService enforces strict Segregation of Duties: Box A is signed by the Department Head/Requisitioner, Box B is certified by the Budget Officer (allotment availability), and Box C is verified by the Municipal Accountant (obligation accounting).',
            ],
            [
                'q' => 'How is a CAFOA number generated and formatted?',
                'a' => 'When Box B is certified, CafoaNumberingService uses an atomic database row lock to assign a gap-free series formatted as [FUND]-[EXPENSE_CLASS]-[YYYY]-[MM]-[SERIES] (e.g., 100-MOOE-2026-03-0001).',
            ],
            [
                'q' => 'What happens if the Sangguniang Panlalawigan (SP) disallows an item during Review?',
                'a' => 'Recording a Disallowed or Partially Disallowed SP action in /budget/review automatically flags and freezes the affected appropriation/line items so no ARO or CAFOA can be issued against disallowed amounts.',
            ],
            [
                'q' => 'Can I realign savings from Personal Services (PS) to MOOE?',
                'a' => 'Under RA 7160 Sec. 336, realignments are restricted to items within the same expense class (PS-to-PS, MOOE-to-MOOE, CO-to-CO). Cross-class transfers require a Supplemental Budget ordinance.',
            ],
        ];
    }
}
