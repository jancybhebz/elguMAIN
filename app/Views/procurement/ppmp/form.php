<?php $this->extend('layouts/main'); ?>

<?= $this->section('styles'); ?>
<style>
.ppmp-repeater-table th { font-size: .78rem; white-space: nowrap; vertical-align: middle; }
.ppmp-repeater-table td { min-width: 130px; vertical-align: top; }
.ppmp-repeater-table td.col-desc { min-width: 240px; }
.ppmp-repeater-table td.col-sm { min-width: 95px; }
</style>
<?= $this->endSection(); ?>

<?= $this->section('content'); ?>
<?php
$isEdit           = ($mode ?? 'create') === 'edit';
$ppmp             = is_array($ppmp ?? null) ? $ppmp : [];
$items            = is_array($ppmp['items'] ?? null) ? $ppmp['items'] : [];
$offices          = is_array($offices ?? null) ? $offices : [];
$procurementModes   = is_array($procurementModes ?? null) ? $procurementModes : [];
$fundSources        = is_array($fundSources ?? null) ? $fundSources : [];
$supportingDocTypes = is_array($supportingDocTypes ?? null) ? $supportingDocTypes : ['Market Scoping Checklist'];
$existingScopings   = is_array($existingScopings ?? null) ? $existingScopings : [];
$suggestedCode      = (string) ($suggestedCode ?? ('MS-' . date('Y') . '-001'));
$actionUrl          = $isEdit ? base_url('procurement/ppmp/' . (int) $ppmp['id'] . '/update') : base_url('procurement/ppmp/store');
?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">RA 12009 (NGPA) &bull; GPPB Res. No. 03-2025</div>
            <h1 class="app-header__title"><?= esc($title ?? 'PPMP Form'); ?></h1>
        </div>
        <div class="app-header__actions">
            <a class="btn btn-outline-secondary" href="<?= base_url('procurement/ppmp'); ?>">Back to List</a>
        </div>
    </header>

    <form method="post" action="<?= esc($actionUrl, 'attr'); ?>" enctype="multipart/form-data" id="ppmpForm">
        <?= csrf_field(); ?>

        <div class="card mb-4">
            <div class="card-header fw-semibold">PPMP Header &amp; Market Scoping (RA 12009 IRR Sec. 10.1)</div>
            <div class="card-body">
                <div class="row g-3">
                    <div class="col-md-3">
                        <label class="form-label">PPMP No.</label>
                        <input type="text" class="form-control bg-light" value="<?= esc((string) ($ppmp['ppmp_no'] ?? 'Auto-generated'), 'attr'); ?>" readonly>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label" for="fiscal_year">Fiscal Year <span class="text-danger">*</span></label>
                        <input type="number" class="form-control" id="fiscal_year" name="fiscal_year" min="2024" max="2100" required value="<?= esc((string) old('fiscal_year', $ppmp['fiscal_year'] ?? date('Y')), 'attr'); ?>">
                    </div>
                    <div class="col-md-2">
                        <label class="form-label" for="plan_type">Plan Type <span class="text-danger">*</span></label>
                        <select class="form-select" id="plan_type" name="plan_type" required>
                            <?php $selectedPlanType = (string) old('plan_type', $ppmp['plan_type'] ?? 'indicative'); ?>
                            <option value="indicative"<?= $selectedPlanType === 'indicative' ? ' selected' : ''; ?>>Indicative</option>
                            <option value="final"<?= $selectedPlanType === 'final' ? ' selected' : ''; ?>>Final</option>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label" for="office_id">End-User / Office <span class="text-danger">*</span></label>
                        <select class="form-select" id="office_id" name="office_id" required>
                            <?php $selectedOffice = (string) old('office_id', $ppmp['office_id'] ?? ''); ?>
                            <?php foreach ($offices as $office): ?>
                                <option value="<?= (int) $office['id']; ?>"<?= $selectedOffice === (string) $office['id'] ? ' selected' : ''; ?>>
                                    <?= esc(($office['office_code'] ? $office['office_code'] . ' — ' : '') . $office['office_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label" for="market_scoping_ref">Market Scoping Reference</label>
                        <input type="text" class="form-control" id="market_scoping_ref" name="market_scoping_ref" maxlength="150" value="<?= esc((string) old('market_scoping_ref', $ppmp['market_scoping_ref'] ?? ''), 'attr'); ?>" placeholder="e.g. MS-2026-MTO-001">
                        <div class="form-text">Mandatory (or attach file) before submission.</div>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="market_scoping_file">Market Scoping Checklist (PDF/JPG/PNG)</label>
                        <input type="file" class="form-control" id="market_scoping_file" name="market_scoping_file" accept=".pdf,.jpg,.jpeg,.png">
                        <?php if (! empty($ppmp['market_scoping_file'])): ?>
                            <div class="form-text">Current file: <a href="<?= base_url('procurement/ppmp/' . (int) $ppmp['id'] . '/scoping-file'); ?>" target="_blank"><?= esc($ppmp['market_scoping_file']); ?></a></div>
                        <?php endif; ?>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="prepared_by_name">Prepared By (End-User)</label>
                        <input type="text" class="form-control" id="prepared_by_name" name="prepared_by_name" maxlength="150" value="<?= esc((string) old('prepared_by_name', $ppmp['prepared_by_name'] ?? ''), 'attr'); ?>">
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="remarks">Header Remarks</label>
                        <textarea class="form-control" id="remarks" name="remarks" rows="2"><?= esc((string) old('remarks', $ppmp['remarks'] ?? '')); ?></textarea>
                    </div>
                </div>
            </div>
        </div>

        <div class="card mb-4">
            <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
                <span class="fw-semibold">12-Column NGPA PPMP Line Items</span>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#importExcelItemsModal">
                        Import Items (Excel)
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-primary" id="addItemRowBtn">+ Add Line Item</button>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-bordered table-sm mb-0 ppmp-repeater-table" id="ppmpItemsTable">
                        <thead class="table-light">
                            <tr>
                                <th class="col-desc">1. General Description &amp; Objective</th>
                                <th>2. Project Type</th>
                                <th>3. Quantity &amp; Size</th>
                                <th>4. Procurement Mode</th>
                                <th class="col-sm text-center">5. Pre-Proc</th>
                                <th class="col-sm">6. Start (MM/YYYY)</th>
                                <th class="col-sm">7. End (MM/YYYY)</th>
                                <th class="col-sm">8. Delivery (MM/YYYY)</th>
                                <th>9. Source of Funds</th>
                                <th>10. Est. Budget (PhP)</th>
                                <th>11. Supporting Docs</th>
                                <th>12. Remarks</th>
                                <th class="col-sm text-center">Action</th>
                            </tr>
                        </thead>
                        <tbody id="ppmpItemsBody">
                            <?php foreach ($items as $idx => $item): ?>
                                <tr class="ppmp-item-row">
                                    <td class="col-desc">
                                        <textarea class="form-control form-control-sm" name="items[<?= $idx; ?>][project_description]" rows="2" required><?= esc((string) ($item['project_description'] ?? '')); ?></textarea>
                                    </td>
                                    <td>
                                        <select class="form-select form-select-sm" name="items[<?= $idx; ?>][project_type]" required>
                                            <?php foreach (['Goods', 'Infrastructure', 'Consulting Services'] as $pt): ?>
                                                <option value="<?= esc($pt, 'attr'); ?>"<?= (($item['project_type'] ?? 'Goods') === $pt) ? ' selected' : ''; ?>><?= esc($pt); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td>
                                        <input type="text" class="form-control form-control-sm" name="items[<?= $idx; ?>][quantity_size]" value="<?= esc((string) ($item['quantity_size'] ?? ''), 'attr'); ?>" required placeholder="e.g. 50 units">
                                    </td>
                                    <td>
                                        <select class="form-select form-select-sm" name="items[<?= $idx; ?>][procurement_mode]" required>
                                            <?php foreach ($procurementModes as $pm): ?>
                                                <option value="<?= esc($pm, 'attr'); ?>"<?= (($item['procurement_mode'] ?? '') === $pm) ? ' selected' : ''; ?>><?= esc($pm); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td class="col-sm text-center">
                                        <div class="form-check d-inline-block mt-1">
                                            <input class="form-check-input" type="checkbox" name="items[<?= $idx; ?>][pre_proc_conference]" value="1"<?= ! empty($item['pre_proc_conference']) ? ' checked' : ''; ?>>
                                        </div>
                                    </td>
                                    <td class="col-sm">
                                        <input type="text" class="form-control form-control-sm" name="items[<?= $idx; ?>][start_procurement]" value="<?= esc((string) ($item['start_procurement'] ?? ''), 'attr'); ?>" pattern="(0[1-9]|1[0-2])\/\d{4}" placeholder="MM/YYYY" required>
                                    </td>
                                    <td class="col-sm">
                                        <input type="text" class="form-control form-control-sm" name="items[<?= $idx; ?>][end_procurement]" value="<?= esc((string) ($item['end_procurement'] ?? ''), 'attr'); ?>" pattern="(0[1-9]|1[0-2])\/\d{4}" placeholder="MM/YYYY" required>
                                    </td>
                                    <td class="col-sm">
                                        <input type="text" class="form-control form-control-sm" name="items[<?= $idx; ?>][delivery_period]" value="<?= esc((string) ($item['delivery_period'] ?? ''), 'attr'); ?>" pattern="(0[1-9]|1[0-2])\/\d{4}" placeholder="MM/YYYY" required>
                                    </td>
                                    <td>
                                        <select class="form-select form-select-sm" name="items[<?= $idx; ?>][source_of_funds]" required>
                                            <?php foreach ($fundSources as $fs): ?>
                                                <option value="<?= esc($fs, 'attr'); ?>"<?= (($item['source_of_funds'] ?? '') === $fs) ? ' selected' : ''; ?>><?= esc($fs); ?></option>
                                            <?php endforeach; ?>
                                        </select>
                                    </td>
                                    <td>
                                        <input type="number" step="0.01" min="0.01" class="form-control form-control-sm text-end budget-input" name="items[<?= $idx; ?>][estimated_budget]" value="<?= esc(number_format((float) ($item['estimated_budget'] ?? 0), 2, '.', ''), 'attr'); ?>" required>
                                    </td>
                                    <td>
                                        <input type="hidden" class="scoping-id-input" name="items[<?= $idx; ?>][market_scoping_id]" value="<?= esc((string) ($item['market_scoping_id'] ?? ''), 'attr'); ?>">
                                        <input type="hidden" class="supporting-docs-input" name="items[<?= $idx; ?>][supporting_docs]" value="<?= esc((string) ($item['supporting_docs'] ?? ''), 'attr'); ?>">
                                        <div class="scoping-label small text-muted mb-1">
                                            <?= ! empty($item['supporting_docs']) ? esc($item['supporting_docs']) : 'No Market Scoping attached'; ?>
                                        </div>
                                        <button type="button" class="btn btn-sm btn-outline-primary attach-scoping-btn text-nowrap">
                                            Attach Market Scoping
                                        </button>
                                    </td>
                                    <td>
                                        <input type="text" class="form-control form-control-sm" name="items[<?= $idx; ?>][remarks]" value="<?= esc((string) ($item['remarks'] ?? ''), 'attr'); ?>">
                                    </td>
                                    <td class="col-sm text-center">
                                        <button type="button" class="btn btn-sm btn-outline-danger remove-row-btn" title="Remove">&times;</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                        <tfoot class="table-light">
                            <tr>
                                <td colspan="9" class="text-end fw-bold">Total Estimated Budget (PhP):</td>
                                <td class="text-end fw-bold" id="ppmpGrandTotal">&#8369;0.00</td>
                                <td colspan="3"></td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </div>
            <div class="card-footer d-flex justify-content-end gap-2">
                <a class="btn btn-outline-secondary" href="<?= base_url('procurement/ppmp'); ?>">Cancel</a>
                <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Update Draft PPMP' : 'Save Draft PPMP'; ?></button>
            </div>
        </div>
    </form>
</div>

<!-- Attach / Create Market Scoping Modal (Col 11) -->
<div class="modal fade" id="attachMarketScopingModal" tabindex="-1" aria-labelledby="attachMarketScopingLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="attachMarketScopingLabel">Attach Market Scoping (Col 11: Supporting Docs)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <ul class="nav nav-tabs mb-3" role="tablist">
                    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#scopingCreateTab" type="button" role="tab">Create New Market Scoping Item</button></li>
                    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#scopingSelectTab" type="button" role="tab">Select Existing</button></li>
                </ul>

                <div class="tab-content">
                    <div class="tab-pane fade show active" id="scopingCreateTab" role="tabpanel">
                        <div id="scopingModalAlert" class="alert alert-danger d-none"></div>
                        <form id="createMarketScopingForm" enctype="multipart/form-data">
                            <input type="hidden" name="ppmp_id" value="<?= (int) ($ppmp['id'] ?? 0); ?>">
                            <input type="hidden" name="fiscal_year" value="<?= esc((string) ($ppmp['fiscal_year'] ?? date('Y')), 'attr'); ?>">
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label" for="ms_code">Scoping Code <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="ms_code" name="scoping_code" value="<?= esc($suggestedCode, 'attr'); ?>" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="ms_date">Scoping Date <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" id="ms_date" name="scoping_date" value="<?= date('Y-m-d'); ?>" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="ms_doc_type">Supporting Doc Type <span class="text-danger">*</span></label>
                                    <select class="form-select" id="ms_doc_type" name="doc_type" required>
                                        <?php foreach ($supportingDocTypes as $sdt): ?>
                                            <option value="<?= esc($sdt, 'attr'); ?>"><?= esc($sdt); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-8">
                                    <label class="form-label" for="ms_title">Market Scoping Title / Project Item <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="ms_title" name="scoping_title" required placeholder="e.g. Price Canvass for Office Supplies">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="ms_price">Est. Market Price (PhP)</label>
                                    <input type="number" step="0.01" min="0" class="form-control text-end" id="ms_price" name="estimated_market_price" placeholder="0.00">
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="ms_suppliers">Suppliers Consulted / Market Survey Notes</label>
                                    <textarea class="form-control" id="ms_suppliers" name="suppliers_consulted" rows="2" placeholder="List prospective suppliers, PhilGEPS references, or canvassed unit prices"></textarea>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="ms_file">Attachment (PDF/JPG/PNG)</label>
                                    <input type="file" class="form-control" id="ms_file" name="attachment_file" accept=".pdf,.jpg,.jpeg,.png">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="ms_notes">Additional Notes</label>
                                    <input type="text" class="form-control" id="ms_notes" name="notes">
                                </div>
                            </div>
                            <div class="mt-3 text-end">
                                <button type="submit" class="btn btn-primary" id="saveMarketScopingBtn">Create &amp; Attach to Line Item</button>
                            </div>
                        </form>
                    </div>

                    <div class="tab-pane fade" id="scopingSelectTab" role="tabpanel">
                        <div class="list-group" id="existingScopingList">
                            <?php if ($existingScopings === []): ?>
                                <div class="text-muted small py-3 text-center">No existing Market Scoping items yet. Create one in the first tab.</div>
                            <?php endif; ?>
                            <?php foreach ($existingScopings as $sc): ?>
                                <?php $lbl = $sc['scoping_code'] . ' — ' . $sc['doc_type'] . ' (' . $sc['scoping_title'] . ')'; ?>
                                <button type="button" class="list-group-item list-group-item-action select-existing-scoping"
                                    data-id="<?= (int) $sc['id']; ?>"
                                    data-label="<?= esc(mb_substr($lbl, 0, 255), 'attr'); ?>">
                                    <div class="fw-semibold"><?= esc($sc['scoping_code']); ?> &bull; <?= esc($sc['doc_type']); ?></div>
                                    <div class="small text-muted"><?= esc($sc['scoping_title']); ?> (<?= esc($sc['scoping_date']); ?>)</div>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Import Items from Excel Modal -->
<div class="modal fade" id="importExcelItemsModal" tabindex="-1" aria-labelledby="importExcelItemsLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="importExcelItemsLabel">Import 12-Column NGPA PPMP Items from Excel</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="importExcelAlert" class="alert alert-danger d-none"></div>

                <form id="importExcelUploadForm" enctype="multipart/form-data" class="row g-3 align-items-end mb-3">
                    <div class="col-md-4">
                        <label class="form-label" for="import_excel_file">Excel / CSV File (.xlsx, .xls, .csv) <span class="text-danger">*</span></label>
                        <input type="file" class="form-control form-control-sm" id="import_excel_file" name="excel_file" accept=".xlsx,.xls,.csv" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label" for="import_sheet_index">Worksheet</label>
                        <select class="form-select form-select-sm" id="import_sheet_index" name="sheet_index" disabled>
                            <option value="">Auto-detect</option>
                        </select>
                    </div>
                    <div class="col-md-1">
                        <label class="form-label" for="import_def_start">Start</label>
                        <input type="text" class="form-control form-control-sm" id="import_def_start" name="default_start" value="01/<?= esc((string) ($ppmp['fiscal_year'] ?? date('Y')), 'attr'); ?>" placeholder="MM/YYYY">
                    </div>
                    <div class="col-md-1">
                        <label class="form-label" for="import_def_end">End</label>
                        <input type="text" class="form-control form-control-sm" id="import_def_end" name="default_end" value="03/<?= esc((string) ($ppmp['fiscal_year'] ?? date('Y')), 'attr'); ?>" placeholder="MM/YYYY">
                    </div>
                    <div class="col-md-1">
                        <label class="form-label" for="import_def_delivery">Delivery</label>
                        <input type="text" class="form-control form-control-sm" id="import_def_delivery" name="default_delivery" value="04/<?= esc((string) ($ppmp['fiscal_year'] ?? date('Y')), 'attr'); ?>" placeholder="MM/YYYY">
                    </div>
                    <div class="col-md-3 d-flex gap-2">
                        <button type="submit" class="btn btn-sm btn-primary w-100" id="parseExcelBtn">Parse &amp; Map Columns</button>
                    </div>
                </form>

                <div id="importPreviewSection" class="d-none">
                    <div class="alert alert-info py-2 d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div class="small" id="importMetaSummary"></div>
                        <div class="d-flex align-items-center gap-3">
                            <div class="form-check form-check-inline mb-0 small">
                                <input class="form-check-input" type="checkbox" id="importApplyMeta" checked>
                                <label class="form-check-label" for="importApplyMeta">Fill empty header fields</label>
                            </div>
                            <select class="form-select form-select-sm w-auto" id="importInsertMode">
                                <option value="replace">Replace current rows</option>
                                <option value="append">Append to current rows</option>
                            </select>
                        </div>
                    </div>

                    <div class="table-responsive" style="max-height: 360px; overflow-y: auto;">
                        <table class="table table-bordered table-sm align-middle mb-0">
                            <thead class="table-light sticky-top">
                                <tr>
                                    <th class="text-center" style="width:34px;"><input type="checkbox" id="importSelectAll" checked></th>
                                    <th>1. Description</th>
                                    <th>2. Type</th>
                                    <th>3. Qty &amp; Size</th>
                                    <th>4. Mode</th>
                                    <th>6-8. Timeline</th>
                                    <th>9. Source of Funds</th>
                                    <th class="text-end">10. Budget (PhP)</th>
                                </tr>
                            </thead>
                            <tbody id="importPreviewBody"></tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="modal-footer justify-content-between">
                <div class="small fw-semibold" id="importSelectionSummary">Upload a file to preview mapped items.</div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-success d-none" id="confirmImportItemsBtn">Import Selected Items into Form</button>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection(); ?>

<?= $this->section('javascript'); ?>
<script <?= csp_script_nonce() ?>>
(function () {
    const tbody = document.getElementById('ppmpItemsBody');
    const addBtn = document.getElementById('addItemRowBtn');
    const totalEl = document.getElementById('ppmpGrandTotal');

    function formatPeso(val) {
        return '\u20B1' + Number(val || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function recalcTotal() {
        let sum = 0;
        tbody.querySelectorAll('.budget-input').forEach(function (inp) {
            const v = parseFloat(inp.value);
            if (!isNaN(v)) sum += v;
        });
        totalEl.textContent = formatPeso(sum);
    }

    function reindexRows() {
        tbody.querySelectorAll('.ppmp-item-row').forEach(function (row, idx) {
            row.querySelectorAll('[name]').forEach(function (el) {
                el.name = el.name.replace(/items\[\d+\]/, 'items[' + idx + ']');
            });
        });
    }

    addBtn.addEventListener('click', function () {
        const firstRow = tbody.querySelector('.ppmp-item-row');
        if (!firstRow) return;
        const clone = firstRow.cloneNode(true);
        clone.querySelectorAll('input[type="text"], textarea').forEach(function (el) {
            if (!el.name.includes('start_procurement') && !el.name.includes('end_procurement') && !el.name.includes('delivery_period')) {
                el.value = '';
            }
        });
        clone.querySelectorAll('.scoping-id-input, .supporting-docs-input').forEach(function (el) { el.value = ''; });
        clone.querySelectorAll('.scoping-label').forEach(function (el) { el.textContent = 'No Market Scoping attached'; });
        clone.querySelectorAll('.budget-input').forEach(function (el) { el.value = '0.00'; });
        clone.querySelectorAll('input[type="checkbox"]').forEach(function (el) { el.checked = false; });
        tbody.appendChild(clone);
        reindexRows();
        recalcTotal();
    });

    tbody.addEventListener('click', function (e) {
        if (e.target.classList.contains('remove-row-btn')) {
            if (tbody.querySelectorAll('.ppmp-item-row').length <= 1) {
                alert('At least one line item is required.');
                return;
            }
            e.target.closest('.ppmp-item-row').remove();
            reindexRows();
            recalcTotal();
        }
    });

    tbody.addEventListener('input', function (e) {
        if (e.target.classList.contains('budget-input')) {
            recalcTotal();
        }
    });

    recalcTotal();

    // Attach Market Scoping Modal Logic
    let activeRow = null;
    const modalEl = document.getElementById('attachMarketScopingModal');
    const modalAlert = document.getElementById('scopingModalAlert');
    const createForm = document.getElementById('createMarketScopingForm');
    const existingList = document.getElementById('existingScopingList');

    function applyScopingToRow(row, id, label) {
        if (!row) return;
        row.querySelector('.scoping-id-input').value = id;
        row.querySelector('.supporting-docs-input').value = label;
        row.querySelector('.scoping-label').textContent = label;
    }

    tbody.addEventListener('click', function (e) {
        if (e.target.classList.contains('attach-scoping-btn')) {
            activeRow = e.target.closest('.ppmp-item-row');
            modalAlert.classList.add('d-none');
            const descInput = activeRow.querySelector('textarea[name*="[project_description]"]');
            const titleInput = document.getElementById('ms_title');
            if (descInput && titleInput && !titleInput.value.trim()) {
                titleInput.value = descInput.value.trim().slice(0, 180);
            }
            const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
            modal.show();
        }
    });

    existingList.addEventListener('click', function (e) {
        const btn = e.target.closest('.select-existing-scoping');
        if (!btn) return;
        applyScopingToRow(activeRow, btn.getAttribute('data-id'), btn.getAttribute('data-label'));
        bootstrap.Modal.getInstance(modalEl).hide();
    });

    createForm.addEventListener('submit', function (e) {
        e.preventDefault();
        modalAlert.classList.add('d-none');
        const btn = document.getElementById('saveMarketScopingBtn');
        btn.disabled = true;

        const formData = new FormData(createForm);
        const mainCsrf = document.querySelector('#ppmpForm input[name="<?= csrf_token(); ?>"]');
        if (mainCsrf) {
            formData.append(mainCsrf.name, mainCsrf.value);
        }

        fetch('<?= base_url('procurement/ppmp/market-scoping/create'); ?>', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (res) { return res.json(); })
        .then(function (json) {
            if (json.csrf_token && json.csrf_hash) {
                document.querySelectorAll('input[name="' + json.csrf_token + '"]').forEach(function (el) {
                    el.value = json.csrf_hash;
                });
            }
            if (!json.success) {
                modalAlert.textContent = json.message || 'Failed to save Market Scoping item.';
                modalAlert.classList.remove('d-none');
                return;
            }
            applyScopingToRow(activeRow, json.data.id, json.data.label);
            const itemBtn = document.createElement('button');
            itemBtn.type = 'button';
            itemBtn.className = 'list-group-item list-group-item-action select-existing-scoping';
            itemBtn.setAttribute('data-id', json.data.id);
            itemBtn.setAttribute('data-label', json.data.label);
            itemBtn.innerHTML = '<div class="fw-semibold"></div><div class="small text-muted"></div>';
            itemBtn.querySelector('.fw-semibold').textContent = json.data.scoping_code + ' \u2022 ' + json.data.doc_type;
            itemBtn.querySelector('.small').textContent = json.data.scoping_title;
            existingList.prepend(itemBtn);

            createForm.reset();
            bootstrap.Modal.getInstance(modalEl).hide();
        })
        .catch(function () {
            modalAlert.textContent = 'Network or server error while saving Market Scoping item.';
            modalAlert.classList.remove('d-none');
        })
        .finally(function () {
            btn.disabled = false;
        });
    });

    // Import Items from Excel Modal Logic
    const importForm = document.getElementById('importExcelUploadForm');
    const importAlert = document.getElementById('importExcelAlert');
    const sheetSelect = document.getElementById('import_sheet_index');
    const previewSection = document.getElementById('importPreviewSection');
    const previewBody = document.getElementById('importPreviewBody');
    const metaSummary = document.getElementById('importMetaSummary');
    const selectionSummary = document.getElementById('importSelectionSummary');
    const confirmImportBtn = document.getElementById('confirmImportItemsBtn');
    const selectAllChk = document.getElementById('importSelectAll');
    let parsedImportData = null;

    function ensureSelectOption(selectEl, value) {
        if (!selectEl || !value) return;
        const exists = Array.from(selectEl.options).some(function (opt) { return opt.value === value; });
        if (!exists) {
            const opt = document.createElement('option');
            opt.value = value;
            opt.textContent = value;
            selectEl.appendChild(opt);
        }
        selectEl.value = value;
    }

    function updateImportSelectionSummary() {
        if (!parsedImportData) return;
        let count = 0;
        let sum = 0;
        previewBody.querySelectorAll('.import-row-chk:checked').forEach(function (chk) {
            const idx = parseInt(chk.value, 10);
            const item = parsedImportData.items[idx];
            if (item) {
                count++;
                sum += Number(item.estimated_budget || 0);
            }
        });
        selectionSummary.textContent = count + ' item(s) selected — Total: ' + formatPeso(sum);
        confirmImportBtn.classList.toggle('d-none', count === 0);
    }

    function runExcelParse(useSelectedSheet) {
        importAlert.classList.add('d-none');
        const fileInput = document.getElementById('import_excel_file');
        if (!fileInput.files || !fileInput.files.length) {
            importAlert.textContent = 'Please select an Excel or CSV file first.';
            importAlert.classList.remove('d-none');
            return;
        }

        const parseBtn = document.getElementById('parseExcelBtn');
        parseBtn.disabled = true;

        const formData = new FormData(importForm);
        if (!useSelectedSheet) {
            formData.set('sheet_index', '');
        }
        formData.append('fiscal_year', document.getElementById('fiscal_year').value || '');
        const mainCsrf = document.querySelector('#ppmpForm input[name="<?= csrf_token(); ?>"]');
        if (mainCsrf) {
            formData.append(mainCsrf.name, mainCsrf.value);
        }

        fetch('<?= base_url('procurement/ppmp/import-preview'); ?>', {
            method: 'POST',
            body: formData,
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (res) { return res.json(); })
        .then(function (json) {
            if (json.csrf_token && json.csrf_hash) {
                document.querySelectorAll('input[name="' + json.csrf_token + '"]').forEach(function (el) {
                    el.value = json.csrf_hash;
                });
            }
            if (!json.success) {
                importAlert.textContent = json.message || 'Failed to parse Excel file.';
                importAlert.classList.remove('d-none');
                return;
            }

            parsedImportData = json.data;
            sheetSelect.innerHTML = '';
            (parsedImportData.sheets || []).forEach(function (s) {
                const opt = document.createElement('option');
                opt.value = s.index;
                opt.textContent = s.title + (s.score > 50 ? ' (NGPA 12-Col)' : '');
                if (s.index === parsedImportData.selected_sheet) opt.selected = true;
                sheetSelect.appendChild(opt);
            });
            sheetSelect.disabled = false;

            const meta = parsedImportData.metadata || {};
            metaSummary.textContent = 'Detected FY: ' + (meta.fiscal_year || '—')
                + ' | Unit: ' + (meta.end_user_unit || '—')
                + ' | Prepared By: ' + (meta.prepared_by_name || '—');

            previewBody.innerHTML = '';
            if (!parsedImportData.items || !parsedImportData.items.length) {
                previewBody.innerHTML = '<tr><td colspan="8" class="text-center text-muted py-3">No 12-column PPMP line items found on this worksheet. Try switching worksheets above.</td></tr>';
            } else {
                parsedImportData.items.forEach(function (item, idx) {
                    const tr = document.createElement('tr');
                    tr.innerHTML = '<td class="text-center"><input type="checkbox" class="import-row-chk" value="' + idx + '" checked></td>'
                        + '<td class="small"></td><td class="small"></td><td class="small"></td><td class="small"></td><td class="small text-nowrap"></td><td class="small"></td><td class="small text-end fw-semibold"></td>';
                    const cells = tr.querySelectorAll('td');
                    cells[1].textContent = item.project_description;
                    cells[2].textContent = item.project_type;
                    cells[3].textContent = item.quantity_size;
                    cells[4].textContent = item.procurement_mode;
                    cells[5].textContent = item.start_procurement + ' → ' + item.end_procurement + ' (' + item.delivery_period + ')';
                    cells[6].textContent = item.source_of_funds;
                    cells[7].textContent = formatPeso(item.estimated_budget);
                    previewBody.appendChild(tr);
                });
            }

            selectAllChk.checked = true;
            previewSection.classList.remove('d-none');
            updateImportSelectionSummary();
        })
        .catch(function () {
            importAlert.textContent = 'Network or server error while parsing Excel file.';
            importAlert.classList.remove('d-none');
        })
        .finally(function () {
            parseBtn.disabled = false;
        });
    }

    importForm.addEventListener('submit', function (e) {
        e.preventDefault();
        runExcelParse(false);
    });

    sheetSelect.addEventListener('change', function () {
        if (parsedImportData) {
            runExcelParse(true);
        }
    });

    selectAllChk.addEventListener('change', function () {
        previewBody.querySelectorAll('.import-row-chk').forEach(function (chk) {
            chk.checked = selectAllChk.checked;
        });
        updateImportSelectionSummary();
    });

    previewBody.addEventListener('change', function (e) {
        if (e.target.classList.contains('import-row-chk')) {
            updateImportSelectionSummary();
        }
    });

    confirmImportBtn.addEventListener('click', function () {
        if (!parsedImportData) return;
        const selectedItems = [];
        previewBody.querySelectorAll('.import-row-chk:checked').forEach(function (chk) {
            const item = parsedImportData.items[parseInt(chk.value, 10)];
            if (item) selectedItems.push(item);
        });
        if (!selectedItems.length) return;

        const templateRow = tbody.querySelector('.ppmp-item-row').cloneNode(true);
        if (document.getElementById('importInsertMode').value === 'replace') {
            tbody.innerHTML = '';
        }

        selectedItems.forEach(function (item) {
            const row = templateRow.cloneNode(true);
            row.querySelector('textarea[name*="[project_description]"]').value = item.project_description || '';
            ensureSelectOption(row.querySelector('select[name*="[project_type]"]'), item.project_type || 'Goods');
            row.querySelector('input[name*="[quantity_size]"]').value = item.quantity_size || '';
            ensureSelectOption(row.querySelector('select[name*="[procurement_mode]"]'), item.procurement_mode || 'Competitive Bidding');
            row.querySelector('input[name*="[pre_proc_conference]"]').checked = !!item.pre_proc_conference;
            row.querySelector('input[name*="[start_procurement]"]').value = item.start_procurement || '';
            row.querySelector('input[name*="[end_procurement]"]').value = item.end_procurement || '';
            row.querySelector('input[name*="[delivery_period]"]').value = item.delivery_period || '';
            ensureSelectOption(row.querySelector('select[name*="[source_of_funds]"]'), item.source_of_funds || 'General Fund');
            row.querySelector('.budget-input').value = Number(item.estimated_budget || 0).toFixed(2);
            row.querySelector('.scoping-id-input').value = '';
            row.querySelector('.supporting-docs-input').value = item.supporting_docs || '';
            row.querySelector('.scoping-label').textContent = item.supporting_docs || 'No Market Scoping attached';
            row.querySelector('input[name*="[remarks]"]').value = item.remarks || '';
            tbody.appendChild(row);
        });

        if (document.getElementById('importApplyMeta').checked && parsedImportData.metadata) {
            const meta = parsedImportData.metadata;
            const fyEl = document.getElementById('fiscal_year');
            const prepEl = document.getElementById('prepared_by_name');
            if (meta.fiscal_year && fyEl) fyEl.value = meta.fiscal_year;
            if (meta.prepared_by_name && prepEl && !prepEl.value.trim()) prepEl.value = meta.prepared_by_name;
        }

        reindexRows();
        recalcTotal();
        bootstrap.Modal.getInstance(document.getElementById('importExcelItemsModal')).hide();
    });
})();
</script>
<?= $this->endSection(); ?>
