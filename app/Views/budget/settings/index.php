<?= $this->extend('layouts/main'); ?>

<?= $this->section('content'); ?>
<div class="container-fluid px-0">
    <?= $this->include('budget/partials/_context_bar'); ?>

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <h4 class="mb-0 fw-bold">Budget Settings, AIP Registry & UACS Chart</h4>
        <div class="d-flex gap-2">
            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#modalNewFy">New Fiscal Year</button>
            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalNewAip">Register AIP Item</button>
            <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modalNewUacs">Add UACS Code</button>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-12 col-xl-6" id="aip">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-semibold">AIP Registry (<?= count($aipItems); ?>)</div>
                <div class="card-body table-responsive">
                    <table class="table table-sm data-table">
                        <thead><tr><th>AIP Code</th><th>Office / PPA</th><th>Source</th><th class="text-end">Ceiling</th></tr></thead>
                        <tbody style="font-variant-numeric: tabular-nums;">
                            <?php foreach ($aipItems as $a): ?>
                                <tr>
                                    <td><strong><?= esc($a['aip_reference_code']); ?></strong></td>
                                    <td><small><?= esc($a['office_name'] ?? ''); ?></small><br><?= esc($a['ppa_description']); ?></td>
                                    <td><span class="badge bg-light text-dark border"><?= esc($a['funding_source']); ?></span></td>
                                    <td class="text-end">₱<?= number_format((float) $a['aip_total_amount'], 2); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-6" id="uacs">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-semibold">UACS Object Codes (<?= count($accountCodes); ?>)</div>
                <div class="card-body table-responsive">
                    <table class="table table-sm data-table">
                        <thead><tr><th>UACS Code</th><th>Title</th><th>Class</th><th>Flags</th></tr></thead>
                        <tbody>
                            <?php foreach ($accountCodes as $ac): ?>
                                <tr>
                                    <td><strong><?= esc($ac['uacs_object_code']); ?></strong></td>
                                    <td><?= esc($ac['account_title']); ?></td>
                                    <td><span class="badge bg-primary-subtle text-primary"><?= esc($ac['expense_class']); ?></span></td>
                                    <td>
                                        <?= (int) $ac['is_waived_ps'] === 1 ? '<span class="badge bg-success">Waived PS</span>' : ''; ?>
                                        <?= (int) $ac['is_20df_prohibited'] === 1 ? '<span class="badge bg-danger">20%DF Blocked</span>' : ''; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal: New Fiscal Year -->
<div class="modal fade app-form-modal" id="modalNewFy" tabindex="-1" aria-labelledby="modalNewFyLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-md-down">
        <form method="post" action="<?= base_url('budget/settings/fiscal-year/store'); ?>" class="modal-content">
            <?= csrf_field(); ?>
            <div class="modal-header"><h5 class="modal-title" id="modalNewFyLabel">Create Fiscal Year</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-3">
                <div class="col-md-4"><label class="form-label">Fiscal Year</label><input type="number" name="fiscal_year" class="form-control" value="<?= date('Y') + 1; ?>" required></div>
                <div class="col-md-4"><label class="form-label">Income Class</label><select name="income_class" class="form-select"><option value="1st">1st</option><option value="2nd">2nd</option><option value="3rd">3rd</option><option value="4th" selected>4th</option><option value="5th">5th</option><option value="6th">6th</option></select></div>
                <div class="col-md-4"><label class="form-label">Barangay Count</label><input type="number" name="barangay_count" class="form-control" value="9" required></div>
                <div class="col-md-4"><label class="form-label">Prior Year Regular Income</label><input type="number" step="0.01" name="prior_year_regular_income" class="form-control" required></div>
                <div class="col-md-4"><label class="form-label">Prior Year Actual RPT</label><input type="number" step="0.01" name="prior_year_actual_rpt" class="form-control" required></div>
                <div class="col-md-4"><label class="form-label">NTA Share Amount</label><input type="number" step="0.01" name="nta_share_amount" class="form-control" required></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Save Fiscal Year</button></div>
        </form>
    </div>
</div>

<!-- Modal: New AIP (Single Entry + Bulk Excel Import) -->
<div class="modal fade app-form-modal" id="modalNewAip" tabindex="-1" aria-labelledby="modalNewAipLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable modal-fullscreen-md-down">
        <div class="modal-content">
            <div class="modal-header flex-column align-items-stretch pb-0">
                <div class="d-flex justify-content-between align-items-center mb-2">
                    <h5 class="modal-title" id="modalNewAipLabel">Register AIP Item</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <ul class="nav nav-tabs border-bottom-0" id="aipModalTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active" id="tabBtnAipSingle" data-bs-toggle="tab" data-bs-target="#tabPaneAipSingle" type="button" role="tab" aria-controls="tabPaneAipSingle" aria-selected="true">
                            Single Entry
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link" id="tabBtnAipImport" data-bs-toggle="tab" data-bs-target="#tabPaneAipImport" type="button" role="tab" aria-controls="tabPaneAipImport" aria-selected="false">
                            Import Excel (All AIP Items)
                        </button>
                    </li>
                </ul>
            </div>

            <div class="modal-body">
                <div class="tab-content" id="aipModalTabContent">
                    <!-- Tab 1: Single Entry -->
                    <div class="tab-pane fade show active" id="tabPaneAipSingle" role="tabpanel" aria-labelledby="tabBtnAipSingle">
                        <form id="formSingleAip" method="post" action="<?= base_url('budget/settings/aip/store'); ?>" class="row g-3">
                            <?= csrf_field(); ?>
                            <div class="col-md-6">
                                <label class="form-label">Department</label>
                                <select name="department_id" class="form-select" required>
                                    <?php foreach ($offices as $o): ?>
                                        <option value="<?= (int) $o['id']; ?>"><?= esc($o['office_name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">AIP Reference Code</label>
                                <input type="text" name="aip_reference_code" class="form-control" required placeholder="1000-1011-001">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Sector Code</label>
                                <select name="sector_code" class="form-select">
                                    <option value="1000">1000 - General Public</option>
                                    <option value="3000">3000 - Social</option>
                                    <option value="8000">8000 - Economic</option>
                                    <option value="9000">9000 - Other</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Funding Source</label>
                                <select name="funding_source" class="form-select">
                                    <option value="GF">General Fund</option>
                                    <option value="20_DF">20% Development Fund</option>
                                    <option value="LDRRMF">LDRRMF</option>
                                    <option value="SEF">SEF</option>
                                    <option value="TF">Trust Fund / NGA</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">PPA Type</label>
                                <select name="ppa_type" class="form-select">
                                    <option value="PROGRAM">PROGRAM</option>
                                    <option value="PROJECT">PROJECT</option>
                                    <option value="ACTIVITY" selected>ACTIVITY</option>
                                </select>
                            </div>
                            <div class="col-12">
                                <label class="form-label">PPA Description</label>
                                <input type="text" name="ppa_description" class="form-control" required>
                            </div>
                            <div class="col-md-6">
                                <label class="form-label">Expected Output</label>
                                <input type="text" name="expected_output" class="form-control" placeholder="Expected deliverable / output">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Starting Date</label>
                                <input type="text" name="start_date" class="form-control" placeholder="January 2027">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">Completion Date</label>
                                <input type="text" name="completion_date" class="form-control" placeholder="December 2027">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">PS Ceiling</label>
                                <input type="number" step="0.01" name="aip_ps_ceiling" class="form-control" value="0">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">MOOE Ceiling</label>
                                <input type="number" step="0.01" name="aip_mooe_ceiling" class="form-control" value="0">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">CO Ceiling</label>
                                <input type="number" step="0.01" name="aip_co_ceiling" class="form-control" value="0">
                            </div>
                            <div class="col-md-3">
                                <div class="form-check mt-4">
                                    <input class="form-check-input" type="checkbox" name="is_gad_tagged" value="1" id="chkGad">
                                    <label class="form-check-label" for="chkGad">GAD Tagged</label>
                                </div>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label">GAD Attributed Amount</label>
                                <input type="number" step="0.01" name="gad_attributed_amount" class="form-control" value="0">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">CC Adaptation</label>
                                <input type="number" step="0.01" name="cc_adaptation_amount" class="form-control" value="0">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">CC Mitigation</label>
                                <input type="number" step="0.01" name="cc_mitigation_amount" class="form-control" value="0">
                            </div>
                            <div class="col-md-2">
                                <label class="form-label">CC Typology Code</label>
                                <input type="text" name="cc_typology_code" class="form-control" placeholder="A414-05">
                            </div>
                        </form>
                    </div>

                    <!-- Tab 2: Bulk Excel Import -->
                    <div class="tab-pane fade" id="tabPaneAipImport" role="tabpanel" aria-labelledby="tabBtnAipImport">
                        <div class="alert alert-info py-2 mb-3 small">
                            Upload a single AIP Excel workbook (e.g., <code>AIP 2027 - Final.xlsx</code>). Sector sheets (<strong>GENERAL PUBLIC</strong>, <strong>SOCIAL</strong>, <strong>ECONOMIC</strong>, <strong>OTHER with NGA's</strong>) are detected automatically, headers/sub-totals are skipped, and vertically merged ceilings are kept on the top row only to prevent double counting.
                        </div>

                        <form id="formAipImportPreview" class="row g-3 align-items-end mb-3" enctype="multipart/form-data">
                            <div class="col-md-5">
                                <label class="form-label fw-semibold" for="aipExcelFile">AIP Excel File (.xlsx / .xls)</label>
                                <input type="file" id="aipExcelFile" name="aip_excel" class="form-control" accept=".xlsx,.xls" required>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label fw-semibold" for="aipFallbackDept">Fallback Department (for External / Blank)</label>
                                <select id="aipFallbackDept" name="fallback_department_id" class="form-select">
                                    <?php foreach ($offices as $o): ?>
                                        <?php $isMayorDefault = strtoupper((string) ($o['department_abbreviation'] ?? '')) === 'MO'; ?>
                                        <option value="<?= (int) $o['id']; ?>" <?= $isMayorDefault ? 'selected' : ''; ?>><?= esc($o['office_name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-3">
                                <label class="form-label fw-semibold" for="aipDuplicateMode">Existing AIP Code Action</label>
                                <select id="aipDuplicateMode" name="duplicate_mode" class="form-select">
                                    <option value="upsert" selected>Update existing (Upsert)</option>
                                    <option value="skip">Skip existing</option>
                                    <option value="insert_all">Insert all as new</option>
                                </select>
                            </div>
                            <div class="col-12 d-flex gap-2 align-items-center">
                                <button type="button" id="btnParseAipExcel" class="btn btn-outline-primary btn-sm">
                                    <span class="spinner-border spinner-border-sm me-1 d-none" role="status" aria-hidden="true"></span>
                                    Parse &amp; Preview Workbook
                                </button>
                                <span id="aipImportStatusText" class="small text-muted"></span>
                            </div>
                        </form>

                        <div id="aipImportErrorBox" class="alert alert-danger py-2 small d-none"></div>

                        <div id="aipImportPreviewContainer" class="d-none">
                            <div id="aipImportSummaryBar" class="d-flex flex-wrap gap-2 mb-2"></div>
                            <div id="aipUnmappedOffices" class="alert alert-warning py-2 mb-2 small d-none">
                                <div class="fw-semibold mb-1">Add an office for these implementing-office labels</div>
                                <div id="aipUnmappedOfficeActions" class="d-flex flex-wrap gap-2"></div>
                            </div>

                            <div class="row g-2 mb-2 align-items-center">
                                <div class="col-md-4">
                                    <select id="aipPreviewSectorFilter" class="form-select form-select-sm">
                                        <option value="">All Sectors</option>
                                        <option value="1000">1000 - General Public</option>
                                        <option value="3000">3000 - Social</option>
                                        <option value="8000">8000 - Economic</option>
                                        <option value="9000">9000 - Other with NGA's</option>
                                    </select>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-check form-check-sm">
                                        <input class="form-check-input" type="checkbox" id="aipPreviewWarningsOnly">
                                        <label class="form-check-label small" for="aipPreviewWarningsOnly">Show warnings / auto-mapped rows only</label>
                                    </div>
                                </div>
                                <div class="col-md-4 text-md-end small text-muted" id="aipPreviewVisibleCount"></div>
                            </div>

                            <div class="table-responsive border rounded" style="max-height: 360px; overflow-y: auto;">
                                <table class="table table-sm table-hover align-middle mb-0 small" id="aipPreviewTable">
                                    <thead class="table-light sticky-top">
                                        <tr>
                                            <th>Sheet / Row</th>
                                            <th style="min-width: 140px;">AIP Code</th>
                                            <th style="min-width: 110px;">Sector</th>
                                            <th style="min-width: 190px;">Department</th>
                                            <th style="min-width: 240px;">PPA Description</th>
                                            <th style="min-width: 110px;">Source</th>
                                            <th class="text-end">Total Ceiling</th>
                                            <th>Flags</th>
                                        </tr>
                                    </thead>
                                    <tbody id="aipPreviewTbody" style="font-variant-numeric: tabular-nums;"></tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" form="formSingleAip" id="btnSaveSingleAip" class="btn btn-primary">
                    <span class="spinner-border spinner-border-sm me-1 d-none" role="status" aria-hidden="true"></span>
                    Save AIP
                </button>
                <button type="button" id="btnCommitAipImport" class="btn btn-success d-none" disabled>
                    <span class="spinner-border spinner-border-sm me-1 d-none" role="status" aria-hidden="true"></span>
                    Import All AIP Items
                </button>
                <div id="aipImportProgress" class="flex-grow-1 ms-2 d-none" aria-live="polite">
                    <div class="d-flex justify-content-between small mb-1">
                        <span id="aipImportProgressLabel">Importing</span>
                        <span id="aipImportProgressPercent">0%</span>
                    </div>
                    <div class="progress" role="progressbar" aria-label="AIP import progress" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0" style="height: 8px;">
                        <div id="aipImportProgressBar" class="progress-bar" style="width: 0%"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Add AIP Implementing Office -->
<div class="modal fade app-form-modal" id="modalAipImplementingOffice" tabindex="-1" aria-labelledby="modalAipImplementingOfficeLabel" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <form id="formAipImplementingOffice" class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalAipImplementingOfficeLabel">Add Implementing Office</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="aipOfficeFormError" class="alert alert-danger py-2 small d-none"></div>
                <div class="mb-3">
                    <label class="form-label" for="aipOfficeName">Office name</label>
                    <input type="text" class="form-control" id="aipOfficeName" name="office_name" maxlength="150" required>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-sm-6"><label class="form-label" for="aipOfficeAbbr">Department abbreviation</label><input type="text" class="form-control" id="aipOfficeAbbr" name="department_abbreviation" maxlength="20" placeholder="COA"></div>
                    <div class="col-sm-6"><label class="form-label" for="aipOfficeCode">Department code</label><input type="text" class="form-control" id="aipOfficeCode" name="department_code" maxlength="30" placeholder="DEPT-COA"></div>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="aipOfficeClass">Office classification</label>
                    <select class="form-select" id="aipOfficeClass" name="office_classification" required>
                        <option>External</option><option>National Attached Agencies</option><option>Economic</option><option>Social Services</option><option>Administrative</option><option>Others</option>
                    </select>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-sm-6"><label class="form-label" for="aipOfficeContact">Contact number</label><input type="text" class="form-control" id="aipOfficeContact" name="contact_number" maxlength="50"></div>
                    <div class="col-sm-6"><label class="form-label" for="aipOfficeEmail">Email address</label><input type="email" class="form-control" id="aipOfficeEmail" name="email_address" maxlength="150"></div>
                </div>
                <div><label class="form-label" for="aipOfficeLocation">Physical location</label><input type="text" class="form-control" id="aipOfficeLocation" name="physical_location" maxlength="180"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="btnSaveAipOffice"><span class="spinner-border spinner-border-sm me-1 d-none" role="status" aria-hidden="true"></span>Save office</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: New UACS -->
<div class="modal fade app-form-modal" id="modalNewUacs" tabindex="-1" aria-labelledby="modalNewUacsLabel" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <form method="post" action="<?= base_url('budget/settings/uacs/store'); ?>" class="modal-content">
            <?= csrf_field(); ?>
            <div class="modal-header"><h5 class="modal-title" id="modalNewUacsLabel">Add UACS Object Code</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2"><label class="form-label">UACS Object Code</label><input type="text" name="uacs_object_code" class="form-control" required placeholder="50299990"></div>
                <div class="mb-2"><label class="form-label">Account Title</label><input type="text" name="account_title" class="form-control" required></div>
                <div class="mb-2"><label class="form-label">Expense Class</label><select name="expense_class" class="form-select"><option value="PS">PS</option><option value="MOOE">MOOE</option><option value="CO">CO</option><option value="FE">FE</option></select></div>
                <div class="mb-2"><label class="form-label">Major Account Group</label><input type="text" name="major_account_group" class="form-control" required></div>
                <div class="form-check"><input class="form-check-input" type="checkbox" name="is_waived_ps" value="1" id="chkWaived"><label class="form-check-label" for="chkWaived">Waived PS (excluded from 45%/55% cap)</label></div>
                <div class="form-check"><input class="form-check-input" type="checkbox" name="is_20df_prohibited" value="1" id="chk20df"><label class="form-check-label" for="chk20df">Prohibited under 20% DF (JMC No. 1)</label></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Save UACS</button></div>
        </form>
    </div>
</div>
<?= $this->endSection(); ?>

<?= $this->section('javascript'); ?>
<script <?= csp_script_nonce() ?>>
(function () {
    const csrfName = '<?= esc(csrf_token()); ?>';
    let csrfToken = '<?= esc(csrf_hash()); ?>';
    const previewUrl = '<?= base_url('budget/settings/aip/import-preview'); ?>';
    const commitUrl = '<?= base_url('budget/settings/aip/import-commit'); ?>';
    const csrfTokenUrl = '<?= base_url('budget/settings/aip/import-csrf-token'); ?>';
    const createOfficeUrl = '<?= base_url('budget/settings/aip/implementing-office'); ?>';
    const officesList = <?= json_encode(array_map(static fn ($o) => [
        'id'                    => (int) $o['id'],
        'name'                  => (string) $o['office_name'],
        'department_abbreviation' => (string) ($o['department_abbreviation'] ?? ''),
    ], $offices), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;

    let parsedRows = [];
    let parsedSummary = {};

    const tabSingle = document.getElementById('tabBtnAipSingle');
    const tabImport = document.getElementById('tabBtnAipImport');
    const btnSaveSingle = document.getElementById('btnSaveSingleAip');
    const btnCommitImport = document.getElementById('btnCommitAipImport');
    const formSingle = document.getElementById('formSingleAip');
    const formPreview = document.getElementById('formAipImportPreview');
    const btnParse = document.getElementById('btnParseAipExcel');
    const statusText = document.getElementById('aipImportStatusText');
    const errorBox = document.getElementById('aipImportErrorBox');
    const previewContainer = document.getElementById('aipImportPreviewContainer');
    const summaryBar = document.getElementById('aipImportSummaryBar');
    const tbody = document.getElementById('aipPreviewTbody');
    const sectorFilter = document.getElementById('aipPreviewSectorFilter');
    const warningsOnlyChk = document.getElementById('aipPreviewWarningsOnly');
    const visibleCountEl = document.getElementById('aipPreviewVisibleCount');
    const importProgress = document.getElementById('aipImportProgress');
    const importProgressLabel = document.getElementById('aipImportProgressLabel');
    const importProgressPercent = document.getElementById('aipImportProgressPercent');
    const importProgressBar = document.getElementById('aipImportProgressBar');
    const unmappedOffices = document.getElementById('aipUnmappedOffices');
    const unmappedOfficeActions = document.getElementById('aipUnmappedOfficeActions');
    const officeForm = document.getElementById('formAipImplementingOffice');
    const officeModalEl = document.getElementById('modalAipImplementingOffice');
    const officeFormError = document.getElementById('aipOfficeFormError');
    const btnSaveOffice = document.getElementById('btnSaveAipOffice');
    let pendingOfficeLabel = '';

    function setLoading(btn, loading) {
        if (!btn) return;
        btn.disabled = loading;
        const spinner = btn.querySelector('.spinner-border');
        if (spinner) {
            spinner.classList.toggle('d-none', !loading);
        }
    }

    function escapeHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function formatMoney(num) {
        return '₱' + Number(num || 0).toLocaleString('en-PH', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2,
        });
    }

    async function readJsonResponse(response) {
        const body = await response.text();
        try {
            return JSON.parse(body);
        } catch (error) {
            throw new Error(response.status
                ? 'The server returned an unexpected response (HTTP ' + response.status + '). Please try again or contact support.'
                : 'The server returned an unexpected response. Please try again.');
        }
    }

    if (tabSingle && tabImport) {
        tabSingle.addEventListener('shown.bs.tab', function () {
            btnSaveSingle.classList.remove('d-none');
            btnCommitImport.classList.add('d-none');
        });
        tabImport.addEventListener('shown.bs.tab', function () {
            btnSaveSingle.classList.add('d-none');
            btnCommitImport.classList.remove('d-none');
        });
    }

    if (formSingle) {
        formSingle.addEventListener('submit', function () {
            setLoading(btnSaveSingle, true);
        });
    }

    function renderSummary(summary) {
        const badges = [
            '<span class="badge bg-primary-subtle text-primary border">Rows: ' + summary.total_rows + '</span>',
            '<span class="badge bg-success-subtle text-success border">Total Ceiling: ' + formatMoney(summary.total_ceiling) + '</span>',
            '<span class="badge bg-light text-dark border">Sheets: ' + escapeHtml((summary.sheets_detected || []).join(', ')) + '</span>',
        ];
        if (summary.auto_generated_codes > 0) {
            badges.push('<span class="badge bg-warning-subtle text-dark border">Auto-Codes: ' + summary.auto_generated_codes + '</span>');
        }
        if (summary.duplicate_suffixed > 0) {
            badges.push('<span class="badge bg-warning-subtle text-dark border">Duplicate Suffixed: ' + summary.duplicate_suffixed + '</span>');
        }
        if (summary.fallback_office_rows > 0) {
            badges.push('<span class="badge bg-info-subtle text-dark border">Fallback Office: ' + summary.fallback_office_rows + '</span>');
        }
        if (summary.merged_ceiling_children > 0) {
            badges.push('<span class="badge bg-secondary-subtle text-dark border">Merged Ceiling Children (₱0): ' + summary.merged_ceiling_children + '</span>');
        }
        summaryBar.innerHTML = badges.join(' ');
    }

    function normalizeOfficeLabel(label) {
        return String(label ?? '').trim().toUpperCase().replace(/\s+/g, ' ');
    }

    function getAddableUnmappedOffices() {
        const supportedLabels = new Set(['COA', 'DILG', 'DEPED', 'PNP', 'BFP', 'DPWH', 'NHA / DHSUD', 'WWS', 'LYDO', 'BAC', '']);
        const labels = new Map();
        parsedRows.forEach(function (row) {
            const rawLabel = String(row.implementing_office_label ?? '').trim();
            const key = normalizeOfficeLabel(rawLabel);
            if (!row.used_fallback_department || !supportedLabels.has(key)) return;
            const current = labels.get(key) || { label: rawLabel, count: 0 };
            current.count++;
            labels.set(key, current);
        });
        return labels;
    }

    function renderUnmappedOfficeActions() {
        const labels = getAddableUnmappedOffices();
        unmappedOfficeActions.innerHTML = Array.from(labels.entries()).map(function ([key, item]) {
            const label = item.label || 'Blank implementing office';
            const raw = escapeHtml(item.label);
            return '<button type="button" class="btn btn-sm btn-outline-warning aip-add-office" data-office-label="' + raw + '">Add ' + escapeHtml(label) + ' office <span class="badge bg-warning text-dark">' + item.count + '</span></button>';
        }).join('');
        unmappedOffices.classList.toggle('d-none', labels.size === 0);
    }

    function buildOfficeOptions(selectedId) {
        return officesList.map(function (o) {
            const sel = Number(o.id) === Number(selectedId) ? ' selected' : '';
            return '<option value="' + o.id + '"' + sel + '>' + escapeHtml(o.name) + '</option>';
        }).join('');
    }

    function buildSectorOptions(selected) {
        const opts = [
            ['1000', '1000 - General Public'],
            ['3000', '3000 - Social'],
            ['8000', '8000 - Economic'],
            ['9000', '9000 - Other'],
        ];
        return opts.map(function (item) {
            const sel = item[0] === String(selected) ? ' selected' : '';
            return '<option value="' + item[0] + '"' + sel + '>' + item[1] + '</option>';
        }).join('');
    }

    function buildSourceOptions(selected) {
        const opts = [
            ['GF', 'GF'],
            ['20_DF', '20_DF'],
            ['LDRRMF', 'LDRRMF'],
            ['SEF', 'SEF'],
            ['TF', 'TF'],
        ];
        return opts.map(function (item) {
            const sel = item[0] === String(selected) ? ' selected' : '';
            return '<option value="' + item[0] + '"' + sel + '>' + item[1] + '</option>';
        }).join('');
    }

    function renderPreviewTable() {
        const sectorVal = sectorFilter ? sectorFilter.value : '';
        const warningsOnly = warningsOnlyChk ? warningsOnlyChk.checked : false;
        let visibleCount = 0;

        const html = [];
        parsedRows.forEach(function (row, idx) {
            if (sectorVal !== '' && String(row.sector_code) !== sectorVal) {
                return;
            }
            const hasFlags = (row.warnings && row.warnings.length > 0) || row.is_merged_ceiling_child;
            if (warningsOnly && !hasFlags) {
                return;
            }
            visibleCount++;

            const flagBadges = [];
            if (row.auto_generated_code) {
                flagBadges.push('<span class="badge bg-warning text-dark">Auto Code</span>');
            }
            if (row.duplicate_auto_suffixed) {
                flagBadges.push('<span class="badge bg-warning text-dark">Dup Suffixed</span>');
            }
            if (row.used_fallback_department) {
                flagBadges.push('<span class="badge bg-info text-dark" title="' + escapeHtml(row.implementing_office_label || 'Blank') + '">Fallback: ' + escapeHtml(row.implementing_office_label || 'Blank') + '</span>');
            }
            if (row.is_merged_ceiling_child) {
                flagBadges.push('<span class="badge bg-secondary">Merged Ceiling</span>');
            }
            if (row.is_gad_tagged) {
                flagBadges.push('<span class="badge bg-success">GAD</span>');
            }
            if (row.is_climate_change_tagged) {
                flagBadges.push('<span class="badge bg-primary">CC</span>');
            }

            html.push(
                '<tr data-row-idx="' + idx + '">' +
                    '<td><span class="text-muted">' + escapeHtml(row.sheet_name) + ' #' + row.excel_row + '</span></td>' +
                    '<td><input type="text" class="form-control form-control-sm aip-edit-code" value="' + escapeHtml(row.aip_reference_code) + '"></td>' +
                    '<td><select class="form-select form-select-sm aip-edit-sector">' + buildSectorOptions(row.sector_code) + '</select></td>' +
                    '<td><select class="form-select form-select-sm aip-edit-dept">' + buildOfficeOptions(row.department_id) + '</select></td>' +
                    '<td><div class="text-wrap" style="max-width: 280px;">' + escapeHtml(row.ppa_description) + '</div></td>' +
                    '<td><select class="form-select form-select-sm aip-edit-source">' + buildSourceOptions(row.funding_source) + '</select>' +
                        (row.funding_source_label ? '<div class="text-muted" style="font-size: 0.7rem;">Excel: ' + escapeHtml(row.funding_source_label) + '</div>' : '') +
                    '</td>' +
                    '<td class="text-end fw-semibold">' + formatMoney(row.aip_total_amount) + '</td>' +
                    '<td>' + flagBadges.join(' ') + '</td>' +
                '</tr>'
            );
        });

        tbody.innerHTML = html.join('');
        if (visibleCountEl) {
            visibleCountEl.textContent = 'Showing ' + visibleCount + ' of ' + parsedRows.length + ' rows';
        }
    }

    if (tbody) {
        tbody.addEventListener('change', function (e) {
            const tr = e.target.closest('tr[data-row-idx]');
            if (!tr) return;
            const idx = Number(tr.getAttribute('data-row-idx'));
            if (!parsedRows[idx]) return;

            if (e.target.classList.contains('aip-edit-code')) {
                parsedRows[idx].aip_reference_code = e.target.value.trim();
            } else if (e.target.classList.contains('aip-edit-sector')) {
                parsedRows[idx].sector_code = e.target.value;
            } else if (e.target.classList.contains('aip-edit-dept')) {
                parsedRows[idx].department_id = Number(e.target.value);
            } else if (e.target.classList.contains('aip-edit-source')) {
                parsedRows[idx].funding_source = e.target.value;
            }
        });
    }

    if (sectorFilter) {
        sectorFilter.addEventListener('change', renderPreviewTable);
    }
    if (warningsOnlyChk) {
        warningsOnlyChk.addEventListener('change', renderPreviewTable);
    }

    async function runPreviewParse() {
        if (btnParse.disabled) return;
        errorBox.classList.add('d-none');
        errorBox.textContent = '';

        const fileInput = document.getElementById('aipExcelFile');
        if (!fileInput || !fileInput.files || !fileInput.files.length) {
            errorBox.textContent = 'Please select an Excel file first.';
            errorBox.classList.remove('d-none');
            return;
        }

        const fd = new FormData(formPreview);
        fd.append(csrfName, csrfToken);

        setLoading(btnParse, true);
        statusText.textContent = 'Parsing workbook...';

        try {
            const controller = new AbortController();
            const timeoutId = window.setTimeout(function () { controller.abort(); }, 120000);
            let res;
            try {
                res = await fetch(previewUrl, {
                method: 'POST',
                body: fd,
                headers: { 'X-Requested-With': 'XMLHttpRequest' },
                signal: controller.signal,
            });
            } finally {
                window.clearTimeout(timeoutId);
            }
            const data = await readJsonResponse(res);
            if (data.csrf_token) {
                csrfToken = data.csrf_token;
            }
            if (!res.ok || !data.ok) {
                throw new Error(data.message || 'Failed to parse workbook.');
            }

            parsedRows = data.rows || [];
            parsedSummary = data.summary || {};
            renderSummary(data.summary || {});
            renderPreviewTable();
            renderUnmappedOfficeActions();
            previewContainer.classList.remove('d-none');
            btnCommitImport.disabled = parsedRows.length === 0;
            statusText.textContent = 'Parsed ' + parsedRows.length + ' AIP items for FY ' + (data.fiscalYear || '') + '.';
        } catch (err) {
            previewContainer.classList.add('d-none');
            parsedRows = [];
            parsedSummary = {};
            btnCommitImport.disabled = true;
            statusText.textContent = '';
            errorBox.textContent = err.name === 'AbortError'
                ? 'Workbook parsing timed out. Try saving a smaller or simpler Excel workbook and upload it again.'
                : (err.message || 'An error occurred while parsing the workbook.');
            errorBox.classList.remove('d-none');
        } finally {
            setLoading(btnParse, false);
        }
    }

    if (btnParse) {
        btnParse.addEventListener('click', runPreviewParse);
    }

    const aipFileInput = document.getElementById('aipExcelFile');
    if (aipFileInput) {
        aipFileInput.addEventListener('change', function () {
            parsedRows = [];
            parsedSummary = {};
            previewContainer.classList.add('d-none');
            btnCommitImport.disabled = true;
            errorBox.classList.add('d-none');
            statusText.textContent = '';
            importProgress.classList.add('d-none');
            importProgressBar.classList.remove('bg-success');
            importProgressBar.classList.remove('bg-warning');
            importProgressBar.style.width = '0%';
            importProgressPercent.textContent = '0%';
            importProgressLabel.textContent = 'Importing';
            importProgressBar.parentElement.setAttribute('aria-valuenow', '0');
            renderUnmappedOfficeActions();
        });
    }

    if (unmappedOfficeActions && officeForm && officeModalEl) {
        unmappedOfficeActions.addEventListener('click', function (event) {
            const button = event.target.closest('.aip-add-office');
            if (!button) return;

            pendingOfficeLabel = button.getAttribute('data-office-label') || '';
            officeForm.reset();
            officeFormError.classList.add('d-none');
            document.getElementById('aipOfficeName').value = pendingOfficeLabel;

            const normalized = normalizeOfficeLabel(pendingOfficeLabel);
            const abbreviation = /^[A-Z0-9-]{1,20}$/.test(normalized)
                ? normalized
                : (normalized === 'NHA / DHSUD' ? 'NHA' : '');
            document.getElementById('aipOfficeAbbr').value = abbreviation;
            document.getElementById('aipOfficeCode').value = abbreviation ? 'DEPT-' + abbreviation : '';
            const classification = normalized === 'WWS' ? 'Economic'
                : (normalized === 'LYDO' ? 'Social Services'
                    : (normalized === 'BAC' ? 'Administrative' : 'External'));
            document.getElementById('aipOfficeClass').value = classification;

            const parentModal = document.getElementById('modalNewAip');
            const parentInstance = bootstrap.Modal.getInstance(parentModal) || new bootstrap.Modal(parentModal);
            const childInstance = bootstrap.Modal.getInstance(officeModalEl) || new bootstrap.Modal(officeModalEl);
            parentModal.addEventListener('hidden.bs.modal', function () {
                officeModalEl.addEventListener('hidden.bs.modal', function () {
                    parentInstance.show();
                }, { once: true });
                childInstance.show();
            }, { once: true });
            parentInstance.hide();
        });

        officeForm.addEventListener('submit', async function (event) {
            event.preventDefault();
            officeFormError.classList.add('d-none');
            setLoading(btnSaveOffice, true);

            try {
                const csrfResponse = await fetch(csrfTokenUrl, {
                    method: 'GET',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    cache: 'no-store',
                });
                const csrfData = await readJsonResponse(csrfResponse);
                if (!csrfResponse.ok || !csrfData.csrf_token) {
                    throw new Error(csrfData.message || 'Could not refresh the security token. Refresh the page and try again.');
                }
                csrfToken = csrfData.csrf_token;

                const formData = new FormData(officeForm);
                formData.append(csrfName, csrfToken);
                const response = await fetch(createOfficeUrl, {
                    method: 'POST',
                    body: formData,
                    headers: { 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrfToken },
                });
                const data = await readJsonResponse(response);
                if (data.csrf_token) csrfToken = data.csrf_token;
                if (!response.ok || !data.ok) throw new Error(data.message || 'Unable to save the office.');

                const office = data.office;
                const existingOption = officesList.find(function (item) { return Number(item.id) === Number(office.id); });
                if (existingOption) {
                    existingOption.name = office.name;
                    existingOption.department_abbreviation = office.department_abbreviation || '';
                } else {
                    officesList.push({
                        id: Number(office.id),
                        name: office.name,
                        department_abbreviation: office.department_abbreviation || '',
                    });
                }

                const officeKey = normalizeOfficeLabel(pendingOfficeLabel);
                let mappedCount = 0;
                parsedRows.forEach(function (row) {
                    if (!row.used_fallback_department || normalizeOfficeLabel(row.implementing_office_label) !== officeKey) return;
                    row.department_id = Number(office.id);
                    row.department_name = office.name;
                    row.implementing_office_label = pendingOfficeLabel || office.name;
                    row.used_fallback_department = false;
                    row.warnings = (row.warnings || []).filter(function (warning) {
                        return !String(warning).endsWith('mapped to fallback department.');
                    });
                    mappedCount++;
                });

                parsedSummary.fallback_office_rows = Math.max(0, Number(parsedSummary.fallback_office_rows || 0) - mappedCount);
                renderSummary(parsedSummary);
                renderPreviewTable();
                renderUnmappedOfficeActions();
                statusText.textContent = (data.existing ? 'Existing office matched: ' : 'Office added: ')
                    + office.name + '. ' + mappedCount + ' preview rows mapped.';
                const childInstance = bootstrap.Modal.getInstance(officeModalEl);
                if (childInstance) childInstance.hide();
            } catch (error) {
                officeFormError.textContent = error.message || 'Unable to save the office.';
                officeFormError.classList.remove('d-none');
            } finally {
                setLoading(btnSaveOffice, false);
            }
        });
    }

    if (formPreview) {
        formPreview.addEventListener('submit', function (e) {
            e.preventDefault();
            runPreviewParse();
        });
    }

    if (btnCommitImport) {
        btnCommitImport.addEventListener('click', async function () {
            if (!parsedRows.length || btnCommitImport.disabled) return;
            errorBox.classList.add('d-none');
            setLoading(btnCommitImport, true);
            importProgressBar.classList.remove('bg-success', 'bg-warning');
            importProgress.classList.remove('d-none');
            const rowsPerRequest = 50;
            const totalRows = parsedRows.length;
            const totals = { inserted: 0, updated: 0, skipped: 0 };
            let processedRows = 0;
            const updateProgress = function () {
                const percent = Math.floor((processedRows / totalRows) * 100);
                importProgressLabel.textContent = 'Processed ' + processedRows + ' of ' + totalRows + ' rows';
                importProgressPercent.textContent = percent + '%';
                importProgressBar.style.width = percent + '%';
                importProgressBar.parentElement.setAttribute('aria-valuenow', String(percent));
                statusText.textContent = 'Importing ' + processedRows + ' / ' + totalRows + ' AIP items (' + percent + '%)...';
            };
            updateProgress();

            try {
                const duplicateMode = document.getElementById('aipDuplicateMode')?.value || 'upsert';
                for (let offset = 0; offset < totalRows; offset += rowsPerRequest) {
                    const rowsChunk = parsedRows.slice(offset, offset + rowsPerRequest);
                    const fd = new FormData();
                    fd.append(csrfName, csrfToken);
                    fd.append('duplicate_mode', duplicateMode);
                    fd.append('rows_json', JSON.stringify(rowsChunk));

                    const res = await fetch(commitUrl, {
                        method: 'POST',
                        body: fd,
                        headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    });
                    const data = await readJsonResponse(res);
                    if (data.csrf_token) {
                        csrfToken = data.csrf_token;
                    }
                    if (!res.ok || !data.ok) {
                        throw new Error(data.message || 'Import failed.');
                    }

                    totals.inserted += Number(data.result?.inserted || 0);
                    totals.updated += Number(data.result?.updated || 0);
                    totals.skipped += Number(data.result?.skipped || 0);
                    processedRows += rowsChunk.length;
                    updateProgress();
                }

                setLoading(btnCommitImport, false);
                if (totals.inserted + totals.updated === 0) {
                    importProgressBar.classList.add('bg-warning');
                    importProgressLabel.textContent = 'No rows saved';
                    statusText.textContent = 'No changes saved: ' + totals.skipped + ' rows skipped. Check the duplicate action or row details.';
                } else {
                    importProgressBar.classList.add('bg-success');
                    importProgressLabel.textContent = 'Import complete';
                    statusText.textContent = 'Import complete: ' + totals.inserted + ' inserted, ' + totals.updated + ' updated, ' + totals.skipped + ' skipped.';
                    window.setTimeout(function () {
                        window.location.href = '<?= base_url('budget/settings#aip'); ?>';
                    }, 700);
                }
            } catch (err) {
                errorBox.textContent = (err.message || 'Failed to commit AIP import.')
                    + (processedRows > 0 ? ' ' + processedRows + ' of ' + totalRows + ' rows were committed; you can retry with Update existing (Upsert) or Skip existing.' : '');
                errorBox.classList.remove('d-none');
                statusText.textContent = '';
                setLoading(btnCommitImport, false);
            }
        });
    }
})();
</script>
<?= $this->endSection(); ?>
