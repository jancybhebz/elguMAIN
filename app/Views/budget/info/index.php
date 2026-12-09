<?= $this->extend('layouts/main'); ?>

<?= $this->section('styles'); ?>
<style>
    .budget-info-toc {
        position: sticky;
        top: 1rem;
    }
    .budget-info-toc .nav-link {
        color: #495057;
        padding: 0.42rem 0.75rem;
        border-left: 2px solid transparent;
        font-size: 0.875rem;
    }
    .budget-info-toc .nav-link:hover,
    .budget-info-toc .nav-link.active {
        color: #3b7ddd;
        border-left-color: #3b7ddd;
        background-color: rgba(59, 125, 221, 0.06);
        font-weight: 600;
    }
    .budget-info-section {
        scroll-margin-top: 1.25rem;
    }
    .bg-purple {
        background-color: #6f42c1 !important;
        color: #fff !important;
    }
    @media print {
        .no-print,
        .admin-shell__header,
        .admin-footer,
        nav[aria-label="Breadcrumb"],
        .budget-info-toc-col {
            display: none !important;
        }
        .budget-info-main-col {
            width: 100% !important;
            max-width: 100% !important;
            flex: 0 0 100% !important;
        }
        .card {
            box-shadow: none !important;
            border: 1px solid #dee2e6 !important;
            break-inside: avoid;
        }
        .accordion-collapse {
            display: block !important;
        }
    }
</style>
<?= $this->endSection(); ?>

<?= $this->section('content'); ?>
<div class="container-fluid px-0">
    <div class="no-print">
        <?= $this->include('budget/partials/_context_bar'); ?>
    </div>

    <!-- Header & Search / Actions Bar -->
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-start gap-3">
                <div>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle mb-2">
                        Municipal Budget Management System • Knowledge Hub
                    </span>
                    <h2 class="h4 fw-bold mb-1">Budget Management General Information &amp; Documentation</h2>
                    <p class="text-muted small mb-0">
                        Complete RA 7160, DBM BOM, and COA CAFOA reference manual, illustrated workflows, step-by-step How-To guides, live cap sandbox, FAQ, and glossary.
                    </p>
                </div>
                <div class="d-flex flex-wrap gap-2 no-print">
                    <a href="<?= base_url('budget/info/pdf'); ?>" target="_blank" rel="noopener" class="btn btn-sm btn-outline-danger d-inline-flex align-items-center gap-1">
                        <i data-feather="download" class="feather-sm"></i><span>Download PDF Manual</span>
                    </a>
                    <button type="button" id="btnPrintManual" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1">
                        <i data-feather="printer" class="feather-sm"></i><span>Print</span>
                    </button>
                </div>
            </div>

            <hr class="my-3 no-print">

            <div class="row g-2 align-items-center no-print">
                <div class="col-12 col-md-5">
                    <div class="input-group input-group-sm">
                        <span class="input-group-text bg-white"><i data-feather="search" class="feather-sm"></i></span>
                        <input type="search" id="budgetInfoSearch" class="form-control" placeholder="Search documentation, How-To guides, FAQ, UACS, CAFOA...">
                    </div>
                </div>
                <div class="col-12 col-md-7">
                    <div class="d-flex flex-wrap align-items-center gap-1" id="roleFilterGroup">
                        <span class="small text-muted me-1">Filter by Role:</span>
                        <button type="button" class="btn btn-xs btn-sm btn-primary role-filter-btn" data-role="all">All Roles</button>
                        <button type="button" class="btn btn-xs btn-sm btn-outline-secondary role-filter-btn" data-role="budget_officer">Budget Officer</button>
                        <button type="button" class="btn btn-xs btn-sm btn-outline-secondary role-filter-btn" data-role="dept_head">Dept Head</button>
                        <button type="button" class="btn btn-xs btn-sm btn-outline-secondary role-filter-btn" data-role="mayor">Mayor</button>
                        <button type="button" class="btn btn-xs btn-sm btn-outline-secondary role-filter-btn" data-role="treasurer">Treasurer</button>
                        <button type="button" class="btn btn-xs btn-sm btn-outline-secondary role-filter-btn" data-role="accountant">Accountant</button>
                        <button type="button" class="btn btn-xs btn-sm btn-outline-secondary role-filter-btn" data-role="mpdc">MPDC</button>
                        <button type="button" class="btn btn-xs btn-sm btn-outline-secondary role-filter-btn" data-role="sb_user">SB Member</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Mobile TOC Toggle -->
    <div class="d-lg-none mb-3 no-print">
        <button class="btn btn-outline-primary btn-sm w-100 d-flex justify-content-between align-items-center" type="button" data-bs-toggle="collapse" data-bs-target="#mobileTocCollapse">
            <span class="fw-semibold">Table of Contents</span>
            <i data-feather="list" class="feather-sm"></i>
        </button>
        <div class="collapse mt-2" id="mobileTocCollapse">
            <div class="card border-0 shadow-sm">
                <div class="card-body py-2">
                    <nav class="nav flex-column small">
                        <a class="nav-link py-1" href="#sec-checklist">1. Role Quick-Start Checklist</a>
                        <a class="nav-link py-1" href="#sec-overview">2. Overview &amp; RBAC Matrix</a>
                        <a class="nav-link py-1" href="#sec-workflows">3. Illustrated Workflows</a>
                        <a class="nav-link py-1" href="#sec-features">4. Feature Directory &amp; Caps</a>
                        <a class="nav-link py-1" href="#sec-manual">5. Instruction Manual &amp; How-To's</a>
                        <a class="nav-link py-1" href="#sec-calculator">6. Statutory Cap Calculator</a>
                        <a class="nav-link py-1" href="#sec-faq">7. Frequently Asked Questions</a>
                        <a class="nav-link py-1" href="#sec-glossary">8. Knowledge Base &amp; Glossary</a>
                    </nav>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-3">
        <!-- Sticky Left Table of Contents -->
        <div class="col-lg-3 d-none d-lg-block budget-info-toc-col">
            <div class="card border-0 shadow-sm budget-info-toc">
                <div class="card-header bg-white py-2">
                    <h6 class="mb-0 fw-bold text-uppercase small text-muted">Table of Contents</h6>
                </div>
                <div class="card-body p-2">
                    <nav class="nav flex-column" id="desktopTocNav">
                        <a class="nav-link active" href="#sec-checklist">1. Role Quick-Start Checklist</a>
                        <a class="nav-link" href="#sec-overview">2. Overview &amp; RBAC Matrix</a>
                        <a class="nav-link" href="#sec-workflows">3. Illustrated Workflows</a>
                        <a class="nav-link" href="#sec-features">4. Feature Directory &amp; Caps</a>
                        <a class="nav-link" href="#sec-manual">5. Instruction Manual &amp; How-To's</a>
                        <a class="nav-link" href="#sec-calculator">6. Statutory Cap Calculator</a>
                        <a class="nav-link" href="#sec-faq">7. Frequently Asked Questions</a>
                        <a class="nav-link" href="#sec-glossary">8. Knowledge Base &amp; Glossary</a>
                    </nav>
                    <hr class="my-2">
                    <div class="px-2 pb-1 small text-muted">
                        <div><strong>Active FY:</strong> <?= (int) ($activeFy['fiscal_year'] ?? date('Y')); ?></div>
                        <div><strong>Stage:</strong> <?= esc($activeFy['current_stage'] ?? 'Preparation'); ?></div>
                        <div><strong>Your Role:</strong> <?= esc($roleChecklists[$primaryRole]['label'] ?? ucfirst((string) $primaryRole)); ?></div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Main Documentation Content -->
        <div class="col-12 col-lg-9 budget-info-main-col">
            <!-- 1. Role-Personalized Quick-Start Checklist -->
            <?php
            $activeRoleKey = isset($roleChecklists[$primaryRole]) ? $primaryRole : 'budget_officer';
            $activeChecklist = $roleChecklists[$activeRoleKey];
            ?>
            <section id="sec-checklist" class="budget-info-section mb-4 searchable-block" data-roles="<?= esc($activeRoleKey, 'attr'); ?>">
                <div class="card border-0 shadow-sm border-start border-4 border-primary">
                    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <h5 class="mb-0 fw-semibold">1. Role-Personalized Quick-Start Checklist</h5>
                            <small class="text-muted">Tailored to your assigned role: <span class="badge <?= esc($activeChecklist['badge'], 'attr'); ?>"><?= esc($activeChecklist['label']); ?></span></small>
                        </div>
                        <a href="<?= base_url('budget/overview'); ?>" class="btn btn-sm btn-primary no-print">Open Executive Dashboard</a>
                    </div>
                    <div class="card-body">
                        <p class="small text-muted mb-3"><?= esc($activeChecklist['summary']); ?></p>
                        <div class="row g-2">
                            <?php foreach ($activeChecklist['tasks'] as $idx => $task): ?>
                                <div class="col-12 col-md-6">
                                    <div class="d-flex align-items-center justify-content-between p-2 border rounded bg-light h-100">
                                        <div class="d-flex align-items-center gap-2 small">
                                            <span class="badge bg-primary rounded-pill"><?= $idx + 1; ?></span>
                                            <span><?= esc($task['step']); ?></span>
                                        </div>
                                        <a href="<?= base_url($task['url']); ?>" class="btn btn-sm btn-outline-primary text-nowrap ms-2 no-print">Go</a>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 2. System Overview & RBAC Matrix -->
            <section id="sec-overview" class="budget-info-section mb-4 searchable-block" data-roles="all">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="mb-0 fw-semibold">2. System Overview, Legal Framework &amp; RBAC Matrix</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3 mb-3">
                            <div class="col-12 col-md-6">
                                <h6 class="fw-bold small text-uppercase text-primary">Statutory &amp; Regulatory Basis</h6>
                                <ul class="small mb-0 ps-3">
                                    <li><strong>RA 7160</strong> (Local Government Code of 1991) — Sec. 287, 305, 324, 325, 326, 336</li>
                                    <li><strong>DBM Budget Operations Manual (BOM)</strong> — LBP Forms 1–7 &amp; 5-phase lifecycle</li>
                                    <li><strong>COA CAFOA &amp; ₱50,000 Threshold</strong> — Box A/B/C certification &amp; CO capitalization</li>
                                    <li><strong>RA 10121</strong> (5% LDRRMF 30/70 split), <strong>RA 9710</strong> (5% GAD), <strong>DBM-DOF-DILG JMC No. 1</strong> (20% DF)</li>
                                </ul>
                            </div>
                            <div class="col-12 col-md-6">
                                <h6 class="fw-bold small text-uppercase text-primary">Supported Fund Clusters</h6>
                                <div class="d-flex flex-column gap-2 small">
                                    <div class="p-2 border rounded bg-light"><strong>100 — General Fund:</strong> Main municipal operations, PS, MOOE, CO, and mandatory SPAs.</div>
                                    <div class="p-2 border rounded bg-light"><strong>200 — Special Education Fund (SEF):</strong> 1% additional RPT allocated with the Local School Board.</div>
                                    <div class="p-2 border rounded bg-light"><strong>300 — Trust Fund:</strong> Dedicated grants, transfers, and fiduciary funds.</div>
                                </div>
                            </div>
                        </div>

                        <h6 class="fw-bold small text-uppercase text-primary mb-2">7-Role RBAC &amp; Segregation of Duties</h6>
                        <div class="table-responsive">
                            <table class="table table-sm table-bordered align-middle small mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th>Role</th>
                                        <th>Primary Responsibilities</th>
                                        <th>Exclusive / Segregated Authority</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <tr><td><strong>Budget Officer</strong></td><td>FY setup, LFC evaluation, ARO release, SAAODB</td><td>CAFOA <strong>Box B</strong> (Allotment Certification) &amp; SP Review Action</td></tr>
                                    <tr><td><strong>Department Head</strong></td><td>Department proposals, LBP 2 &amp; 4, CAFOA drafts</td><td>CAFOA <strong>Box A</strong> (Request Necessity)</td></tr>
                                    <tr><td><strong>Municipal Mayor</strong></td><td>Executive approval, LEP transmittal, ARO oversight</td><td>Executive Transmittal to SB &amp; Plantilla Approval</td></tr>
                                    <tr><td><strong>Municipal Treasurer</strong></td><td>Income certification, NTA &amp; prior-year regular income</td><td>LBP Form 1 Creation &amp; Certification</td></tr>
                                    <tr><td><strong>Municipal Accountant</strong></td><td>UACS maintenance, DV liquidation, SAAODB audit</td><td>CAFOA <strong>Box C</strong> (Obligation Verification) &amp; DV Posting</td></tr>
                                    <tr><td><strong>MPDC</strong></td><td>AIP Registry (Sec. 305(i)), 20% DF validation</td><td>LBP Form 4 MFO Target Verification</td></tr>
                                    <tr><td><strong>SB Member</strong></td><td>Budget deliberation (Sec. 326 ceiling), Appropriation Ord.</td><td>SB Authorization &amp; Enactment</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 3. Illustrated Workflows -->
            <section id="sec-workflows" class="budget-info-section mb-4 searchable-block" data-roles="all">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="mb-0 fw-semibold">3. Illustrated Budget Workflows</h5>
                    </div>
                    <div class="card-body">
                        <?= $this->include('budget/info/partials/_workflows'); ?>
                    </div>
                </div>
            </section>

            <!-- 4. Complete Feature Directory & Statutory Caps -->
            <section id="sec-features" class="budget-info-section mb-4 searchable-block" data-roles="all">
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-header bg-white">
                        <h5 class="mb-0 fw-semibold">4. Complete Feature Directory (All Budget Sub-Modules)</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <?php foreach ($moduleCatalog as $mod): ?>
                                <div class="col-12 col-md-6 searchable-item">
                                    <div class="border rounded p-3 h-100 d-flex flex-column justify-content-between bg-light-subtle">
                                        <div>
                                            <div class="d-flex justify-content-between align-items-start mb-1">
                                                <h6 class="fw-bold mb-0 d-inline-flex align-items-center gap-1">
                                                    <i data-feather="<?= esc($mod['icon'], 'attr'); ?>" class="text-primary feather-sm"></i>
                                                    <span><?= esc($mod['name']); ?></span>
                                                </h6>
                                                <span class="badge bg-secondary-subtle text-dark"><?= esc($mod['phase']); ?></span>
                                            </div>
                                            <p class="small text-muted mb-2"><?= esc($mod['description']); ?></p>
                                        </div>
                                        <div class="d-flex justify-content-between align-items-center pt-2 border-top small">
                                            <span class="text-muted"><code>/<?= esc($mod['route']); ?></code></span>
                                            <a href="<?= base_url($mod['route']); ?>" class="btn btn-sm btn-outline-primary py-0 px-2 no-print">Open</a>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white">
                        <h6 class="mb-0 fw-semibold">9 Statutory Caps &amp; Mandatory Floors (CapValidationService)</h6>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-sm table-hover align-middle small mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-3">Statutory Rule</th>
                                        <th>Legal Basis</th>
                                        <th>Type</th>
                                        <th class="pe-3">Enforcement Formula / Rule</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($statutoryCaps as $cap): ?>
                                        <tr class="searchable-item">
                                            <td class="ps-3 fw-semibold"><?= esc($cap['name']); ?></td>
                                            <td><span class="badge bg-light text-dark border"><?= esc($cap['basis']); ?></span></td>
                                            <td>
                                                <span class="badge <?= $cap['type'] === 'Ceiling' ? 'bg-danger-subtle text-danger' : 'bg-success-subtle text-success'; ?>">
                                                    <?= esc($cap['type']); ?>
                                                </span>
                                            </td>
                                            <td class="pe-3 text-muted"><?= esc($cap['rule']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 5. Step-by-Step Instruction Manual & How-To Guides -->
            <section id="sec-manual" class="budget-info-section mb-4">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="mb-0 fw-semibold">5. Instruction Manual &amp; Step-by-Step How-To Guides</h5>
                    </div>
                    <div class="card-body">
                        <div class="row g-3">
                            <div class="col-12 col-md-6 searchable-block searchable-item" data-roles="budget_officer accountant mpdc">
                                <div class="border rounded p-3 h-100">
                                    <span class="badge bg-dark mb-2">Setup • /budget/settings</span>
                                    <h6 class="fw-bold">How to Initialize a Fiscal Year, AIP &amp; UACS</h6>
                                    <ol class="small ps-3 mb-0 text-muted">
                                        <li>Open <strong>Budget Settings</strong> and create the new Fiscal Year with Income Class, NTA Share, and Prior-Year Regular Income.</li>
                                        <li>Register AIP items with approved Sec. 305(i) ceilings and 20% DF flags.</li>
                                        <li>Verify UACS Account Codes (dashless format) for PS, MOOE, and CO.</li>
                                    </ol>
                                </div>
                            </div>

                            <div class="col-12 col-md-6 searchable-block searchable-item" data-roles="dept_head budget_officer mpdc">
                                <div class="border rounded p-3 h-100">
                                    <span class="badge bg-primary mb-2">Phase 1 • /budget/preparation</span>
                                    <h6 class="fw-bold">How to Encode Proposals, MFOs &amp; Line Items</h6>
                                    <ol class="small ps-3 mb-0 text-muted">
                                        <li>Create a department proposal and link it to an approved AIP item.</li>
                                        <li>Add LBP Form 4 MFO targets (MPDC verifies MFOs before submission).</li>
                                        <li>Encode UACS line items (items ≥ ₱50,000 must use CO) and submit to LFC.</li>
                                    </ol>
                                </div>
                            </div>

                            <div class="col-12 col-md-6 searchable-block searchable-item" data-roles="mayor budget_officer sb_user">
                                <div class="border rounded p-3 h-100">
                                    <span class="badge bg-warning text-dark mb-2">Phase 2 • /budget/authorization</span>
                                    <h6 class="fw-bold">How to Transmit LEP &amp; Enact Appropriation Ordinance</h6>
                                    <ol class="small ps-3 mb-0 text-muted">
                                        <li>Mayor/LBO transmits the compliant LEP to SB (on or before Oct 16).</li>
                                        <li>SB encodes approved amounts (Sec. 326 blocks exceeding executive total).</li>
                                        <li>Enact the Appropriation Ordinance and transmit to SP within 3 days.</li>
                                    </ol>
                                </div>
                            </div>

                            <div class="col-12 col-md-6 searchable-block searchable-item" data-roles="budget_officer mayor">
                                <div class="border rounded p-3 h-100">
                                    <span class="badge bg-info text-dark mb-2">Phase 3 • /budget/review</span>
                                    <h6 class="fw-bold">How to Record 90-Day SP Review Actions</h6>
                                    <ol class="small ps-3 mb-0 text-muted">
                                        <li>Monitor the 90-day SP review countdown from the transmittal date.</li>
                                        <li>Record SP Action: <em>Operative</em>, <em>Deemed Operative</em>, or <em>Disallowed</em>.</li>
                                        <li>Disallowed items are automatically frozen from ARO/CAFOA execution.</li>
                                    </ol>
                                </div>
                            </div>

                            <div class="col-12 col-md-6 searchable-block searchable-item" data-roles="budget_officer mayor dept_head">
                                <div class="border rounded p-3 h-100">
                                    <span class="badge bg-success mb-2">Phase 4 • /budget/execution</span>
                                    <h6 class="fw-bold">How to Release AROs &amp; Process Sec. 336 Realignments</h6>
                                    <ol class="small ps-3 mb-0 text-muted">
                                        <li>In <strong>Execution &amp; ARO</strong>, release allotments per department/expense class.</li>
                                        <li>To realign savings, select source and target items within the <em>same</em> expense class.</li>
                                        <li>Audit trail records every ARO release and realignment automatically.</li>
                                    </ol>
                                </div>
                            </div>

                            <div class="col-12 col-md-6 searchable-block searchable-item" data-roles="dept_head budget_officer accountant">
                                <div class="border rounded p-3 h-100">
                                    <span class="badge bg-success mb-2">CAFOA • /budget/cafoa</span>
                                    <h6 class="fw-bold">How to Issue CAFOA, Certify Box A/B/C &amp; Post DVs</h6>
                                    <ol class="small ps-3 mb-0 text-muted">
                                        <li>Dept Head creates CAFOA request and signs <strong>Box A</strong>.</li>
                                        <li>Budget Officer certifies <strong>Box B</strong> (assigns atomic CAFOA number).</li>
                                        <li>Accountant verifies <strong>Box C</strong> and posts partial/final DV liquidations.</li>
                                    </ol>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 6. Live Statutory Cap & PS Ratio Sandbox Calculator -->
            <section id="sec-calculator" class="budget-info-section mb-4 searchable-block" data-roles="budget_officer mayor treasurer accountant">
                <?= $this->include('budget/info/partials/_cap_calculator'); ?>
            </section>

            <!-- 7. Frequently Asked Questions (FAQ) -->
            <section id="sec-faq" class="budget-info-section mb-4 searchable-block" data-roles="all">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="mb-0 fw-semibold">7. Frequently Asked Questions (FAQ)</h5>
                    </div>
                    <div class="card-body">
                        <div class="accordion" id="budgetFaqAccordion">
                            <?php foreach ($faqItems as $i => $faq): ?>
                                <div class="accordion-item searchable-item">
                                    <h2 class="accordion-header" id="faqHeading<?= $i; ?>">
                                        <button class="accordion-button <?= $i > 0 ? 'collapsed' : ''; ?> fw-semibold small" type="button" data-bs-toggle="collapse" data-bs-target="#faqCollapse<?= $i; ?>">
                                            <?= esc($faq['q']); ?>
                                        </button>
                                    </h2>
                                    <div id="faqCollapse<?= $i; ?>" class="accordion-collapse collapse <?= $i === 0 ? 'show' : ''; ?>" data-bs-parent="#budgetFaqAccordion">
                                        <div class="accordion-body small text-muted">
                                            <?= esc($faq['a']); ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </section>

            <!-- 8. Knowledge Base & Glossary -->
            <section id="sec-glossary" class="budget-info-section mb-4 searchable-block" data-roles="all">
                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white">
                        <h5 class="mb-0 fw-semibold">8. Knowledge Base &amp; LGU Budget Glossary</h5>
                    </div>
                    <div class="card-body p-0">
                        <div class="table-responsive">
                            <table class="table table-sm table-striped align-middle small mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th class="ps-3" style="width: 28%;">Term / Concept</th>
                                        <th class="pe-3">Definition &amp; System Rule</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($glossaryItems as $item): ?>
                                        <tr class="searchable-item">
                                            <td class="ps-3 fw-bold text-dark"><?= esc($item['term']); ?></td>
                                            <td class="pe-3 text-muted"><?= esc($item['definition']); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </section>
        </div>
    </div>
</div>
<?= $this->endSection(); ?>

<?= $this->section('scripts'); ?>
<script <?= csp_script_nonce() ?>>
(function () {
    // 1. Print Manual
    var btnPrint = document.getElementById('btnPrintManual');
    if (btnPrint) {
        btnPrint.addEventListener('click', function () {
            window.print();
        });
    }

    // 2. Keyword Search Filter
    var searchInput = document.getElementById('budgetInfoSearch');
    if (searchInput) {
        searchInput.addEventListener('input', function () {
            var q = (this.value || '').trim().toLowerCase();
            document.querySelectorAll('.searchable-item').forEach(function (el) {
                var text = (el.textContent || '').toLowerCase();
                el.style.display = (!q || text.indexOf(q) !== -1) ? '' : 'none';
            });
        });
    }

    // 3. Role Filter Pills
    var roleBtns = document.querySelectorAll('.role-filter-btn');
    roleBtns.forEach(function (btn) {
        btn.addEventListener('click', function () {
            var role = this.getAttribute('data-role') || 'all';
            roleBtns.forEach(function (b) {
                b.classList.remove('btn-primary');
                b.classList.add('btn-outline-secondary');
            });
            this.classList.remove('btn-outline-secondary');
            this.classList.add('btn-primary');

            document.querySelectorAll('.searchable-block').forEach(function (block) {
                var roles = (block.getAttribute('data-roles') || 'all').split(' ');
                if (role === 'all' || roles.indexOf('all') !== -1 || roles.indexOf(role) !== -1) {
                    block.style.display = '';
                } else {
                    block.style.display = 'none';
                }
            });
        });
    });

    // 4. TOC Active Link Highlight
    var tocLinks = document.querySelectorAll('#desktopTocNav .nav-link');
    tocLinks.forEach(function (link) {
        link.addEventListener('click', function () {
            tocLinks.forEach(function (l) { l.classList.remove('active'); });
            this.classList.add('active');
        });
    });

    // 5. Live Statutory Cap & PS Ratio Sandbox Calculator
    var ids = ['calcIncomeClass', 'calcPriorIncome', 'calcNta', 'calcTotalBudget', 'calcTotalPs', 'calcWaivedPs', 'calcDf', 'calcLdrrmf', 'calcGad', 'calcScPwd'];
    var defaults = {};
    ids.forEach(function (id) {
        var el = document.getElementById(id);
        if (el) defaults[id] = el.value;
    });

    function fmtPhp(num) {
        return '₱' + Number(num || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function recalcCaps() {
        var incomeClass = (document.getElementById('calcIncomeClass') || {}).value || '4th-6th';
        var priorIncome = parseFloat((document.getElementById('calcPriorIncome') || {}).value) || 0;
        var nta         = parseFloat((document.getElementById('calcNta') || {}).value) || 0;
        var totalBudget = parseFloat((document.getElementById('calcTotalBudget') || {}).value) || 0;
        var totalPs     = parseFloat((document.getElementById('calcTotalPs') || {}).value) || 0;
        var waivedPs    = parseFloat((document.getElementById('calcWaivedPs') || {}).value) || 0;
        var df          = parseFloat((document.getElementById('calcDf') || {}).value) || 0;
        var ldrrmf      = parseFloat((document.getElementById('calcLdrrmf') || {}).value) || 0;
        var gad         = parseFloat((document.getElementById('calcGad') || {}).value) || 0;
        var scPwd       = parseFloat((document.getElementById('calcScPwd') || {}).value) || 0;

        var psCapPct = incomeClass === '1st-3rd' ? 0.45 : 0.55;
        var netPs    = Math.max(0, totalPs - waivedPs);
        var psLimit  = priorIncome * psCapPct;
        var dfMin    = nta * 0.20;
        var ldrrmMin = totalBudget * 0.05;
        var gadMin   = totalBudget * 0.05;
        var scMin    = totalBudget * 0.01;
        var lcpcMin  = nta * 0.01;

        var rows = [
            { label: 'Net PS (Ceiling ' + Math.round(psCapPct * 100) + '%)', actual: netPs, limit: psLimit, pass: netPs <= psLimit },
            { label: '20% Development Fund (Floor)', actual: df, limit: dfMin, pass: df >= dfMin },
            { label: '5% LDRRMF (Floor)', actual: ldrrmf, limit: ldrrmMin, pass: ldrrmf >= ldrrmMin },
            { label: '5% GAD Attribution (Floor)', actual: gad, limit: gadMin, pass: gad >= gadMin },
            { label: '1% SC / PWD (Floor)', actual: scPwd, limit: scMin, pass: scPwd >= scMin }
        ];

        var tbody = document.getElementById('calcResultsBody');
        var badge = document.getElementById('calcOverallBadge');
        var note  = document.getElementById('calcLdrrmfSplitNote');
        if (!tbody) return;

        var allPass = true;
        tbody.innerHTML = rows.map(function (r) {
            if (!r.pass) allPass = false;
            var statusBadge = r.pass
                ? '<span class="badge bg-success-subtle text-success">PASS</span>'
                : '<span class="badge bg-danger-subtle text-danger">FAIL</span>';
            return '<tr><td>' + r.label + '</td><td class="text-end">' + fmtPhp(r.actual) + '</td><td class="text-end">' + fmtPhp(r.limit) + '</td><td class="text-center">' + statusBadge + '</td></tr>';
        }).join('');

        if (badge) {
            badge.className = 'badge ' + (allPass ? 'bg-success' : 'bg-danger');
            badge.textContent = allPass ? 'All Simulated Checks Passed' : 'Statutory Blocker Detected';
        }
        if (note) {
            note.textContent = 'LDRRMF 30/70 Split: QRF (30%) = ' + fmtPhp(ldrrmf * 0.30) + ' | Mitigation (70%) = ' + fmtPhp(ldrrmf * 0.70) + ' • 1% LCPC Floor = ' + fmtPhp(lcpcMin);
        }
    }

    ids.forEach(function (id) {
        var el = document.getElementById(id);
        if (el) {
            el.addEventListener('input', recalcCaps);
            el.addEventListener('change', recalcCaps);
        }
    });

    var btnReset = document.getElementById('btnResetCapCalc');
    if (btnReset) {
        btnReset.addEventListener('click', function () {
            ids.forEach(function (id) {
                var el = document.getElementById(id);
                if (el && defaults[id] !== undefined) el.value = defaults[id];
            });
            recalcCaps();
        });
    }

    recalcCaps();

    if (window.feather) {
        window.feather.replace();
    }
})();
</script>
<?= $this->endSection(); ?>
