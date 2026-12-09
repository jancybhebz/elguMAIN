<?php
$isEdit           = ($mode ?? 'create') === 'edit';
$isModal          = ! empty($isModal);
$returnTo         = (string) ($returnTo ?? ($isModal ? 'index' : ''));
$ppmp             = is_array($ppmp ?? null) ? $ppmp : [];
$items            = is_array($ppmp['items'] ?? null) ? $ppmp['items'] : [];
$offices          = is_array($offices ?? null) ? $offices : [];
$procurementModes = is_array($procurementModes ?? null) ? $procurementModes : [];
$fundSources      = is_array($fundSources ?? null) ? $fundSources : [];
$suggestedCode    = (string) ($suggestedCode ?? ('MS-' . date('Y') . '-001'));
$actionUrl        = $isEdit ? base_url('procurement/ppmp/' . (int) $ppmp['id'] . '/update') : base_url('procurement/ppmp/store');
?>
<?php if ($isModal): ?>
    <div id="ppmpModalAlert" class="alert alert-danger d-none mb-3" role="alert"></div>
<?php endif; ?>
<form method="post"
      action="<?= esc($actionUrl, 'attr'); ?>"
      enctype="multipart/form-data"
      id="ppmpForm"
      <?= $isModal ? 'data-ppmp-ajax-action' : ''; ?>
      data-ppmp-id="<?= (int) ($ppmp['id'] ?? 0); ?>"
      data-fiscal-year="<?= esc((string) ($ppmp['fiscal_year'] ?? date('Y')), 'attr'); ?>"
      data-suggested-code="<?= esc($suggestedCode, 'attr'); ?>"
      <?php if ($isModal): ?>
          data-ppmp-modal-meta
          data-ppmp-title="<?= esc($title ?? 'Edit PPMP', 'attr'); ?>"
          data-ppmp-subtitle="<?= esc('RA 12009 (NGPA) • GPPB Res. No. 03-2025', 'attr'); ?>"
      <?php endif; ?>>
    <?= csrf_field(); ?>
    <?php if ($returnTo !== ''): ?>
        <input type="hidden" name="return_to" value="<?= esc($returnTo, 'attr'); ?>">
    <?php endif; ?>

    <div class="card mb-3">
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

    <div class="card mb-0">
        <div class="card-header d-flex justify-content-between align-items-center flex-wrap gap-2">
            <span class="fw-semibold">12-Column NGPA PPMP Line Items <span class="badge bg-light text-dark border ms-1 ppmp-item-count-badge"><?= count($items); ?></span></span>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <input type="search" class="form-control form-control-sm ppmp-item-search" placeholder="Search line items..." style="width: 200px;" aria-label="Search line items">
                <button type="button" class="btn btn-sm btn-outline-success" data-bs-toggle="modal" data-bs-target="#importExcelItemsModal">
                    Import Items (Excel)
                </button>
                <button type="button" class="btn btn-sm btn-outline-primary" id="addItemRowBtn">+ Add Line Item</button>
            </div>
        </div>
        <div class="card-body p-0">
            <div class="ppmp-item-list" id="ppmpItemsBody">
                <?php foreach ($items as $idx => $item): ?>
                    <div class="ppmp-item-card ppmp-item-row">
                        <div class="ppmp-item-card__header">
                            <div class="d-flex align-items-center gap-2">
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle ppmp-item-number">Item #<?= $idx + 1; ?></span>
                                <span class="small text-muted">12-Column NGPA Line Item</span>
                            </div>
                            <div class="d-flex align-items-center gap-2">
                                <button type="button" class="btn btn-sm btn-outline-secondary duplicate-row-btn" title="Duplicate Item" aria-label="Duplicate Item">&#x2398; Duplicate</button>
                                <button type="button" class="btn btn-sm btn-outline-danger remove-row-btn" title="Remove Item" aria-label="Remove Item">&times; Remove</button>
                            </div>
                        </div>
                        <div class="ppmp-item-card__body">
                            <div class="row g-2 align-items-start">
                                <div class="col-12 col-lg-5">
                                    <label class="form-label">1. General Description &amp; Objective <span class="text-danger">*</span></label>
                                    <textarea class="form-control form-control-sm" name="items[<?= $idx; ?>][project_description]" rows="2" required><?= esc((string) ($item['project_description'] ?? '')); ?></textarea>
                                </div>
                                <div class="col-6 col-md-4 col-lg-2">
                                    <label class="form-label">2. Project Type <span class="text-danger">*</span></label>
                                    <select class="form-select form-select-sm" name="items[<?= $idx; ?>][project_type]" required>
                                        <?php foreach (['Goods', 'Infrastructure', 'Consulting Services'] as $pt): ?>
                                            <option value="<?= esc($pt, 'attr'); ?>"<?= (($item['project_type'] ?? 'Goods') === $pt) ? ' selected' : ''; ?>><?= esc($pt); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-6 col-md-4 col-lg-2">
                                    <label class="form-label">3. Quantity &amp; Size <span class="text-danger">*</span></label>
                                    <textarea class="form-control form-control-sm" name="items[<?= $idx; ?>][quantity_size]" rows="2" required placeholder="e.g. 50 units"><?= esc((string) ($item['quantity_size'] ?? '')); ?></textarea>
                                </div>
                                <div class="col-8 col-md-4 col-lg-2">
                                    <label class="form-label">4. Procurement Mode <span class="text-danger">*</span></label>
                                    <select class="form-select form-select-sm" name="items[<?= $idx; ?>][procurement_mode]" required>
                                        <?php foreach ($procurementModes as $pm): ?>
                                            <option value="<?= esc($pm, 'attr'); ?>"<?= (($item['procurement_mode'] ?? '') === $pm) ? ' selected' : ''; ?>><?= esc($pm); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-4 col-md-12 col-lg-1">
                                    <label class="form-label d-block">5. Pre-Proc</label>
                                    <div class="form-check form-switch mt-1">
                                        <input class="form-check-input" type="checkbox" name="items[<?= $idx; ?>][pre_proc_conference]" value="1"<?= ! empty($item['pre_proc_conference']) ? ' checked' : ''; ?>>
                                        <span class="small text-muted d-lg-none">Required</span>
                                    </div>
                                </div>

                                <div class="col-6 col-sm-4 col-lg-2">
                                    <label class="form-label">6. Start (MM/YYYY) <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control form-control-sm" name="items[<?= $idx; ?>][start_procurement]" value="<?= esc((string) ($item['start_procurement'] ?? ''), 'attr'); ?>" pattern="(0[1-9]|1[0-2])\/\d{4}" placeholder="MM/YYYY" required>
                                </div>
                                <div class="col-6 col-sm-4 col-lg-2">
                                    <label class="form-label">7. End (MM/YYYY) <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control form-control-sm" name="items[<?= $idx; ?>][end_procurement]" value="<?= esc((string) ($item['end_procurement'] ?? ''), 'attr'); ?>" pattern="(0[1-9]|1[0-2])\/\d{4}" placeholder="MM/YYYY" required>
                                </div>
                                <div class="col-6 col-sm-4 col-lg-2">
                                    <label class="form-label">8. Delivery (MM/YYYY) <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control form-control-sm" name="items[<?= $idx; ?>][delivery_period]" value="<?= esc((string) ($item['delivery_period'] ?? ''), 'attr'); ?>" pattern="(0[1-9]|1[0-2])\/\d{4}" placeholder="MM/YYYY" required>
                                </div>
                                <div class="col-6 col-sm-6 col-lg-3">
                                    <label class="form-label">9. Source of Funds <span class="text-danger">*</span></label>
                                    <select class="form-select form-select-sm" name="items[<?= $idx; ?>][source_of_funds]" required>
                                        <?php foreach ($fundSources as $fs): ?>
                                            <option value="<?= esc($fs, 'attr'); ?>"<?= (($item['source_of_funds'] ?? '') === $fs) ? ' selected' : ''; ?>><?= esc($fs); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-12 col-sm-6 col-lg-3">
                                    <label class="form-label">10. Est. Budget (PhP) <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" min="0.01" class="form-control form-control-sm text-end fw-semibold budget-input" name="items[<?= $idx; ?>][estimated_budget]" value="<?= esc(number_format((float) ($item['estimated_budget'] ?? 0), 2, '.', ''), 'attr'); ?>" required>
                                </div>

                                <div class="col-12 col-lg-6">
                                    <label class="form-label">11. Supporting Docs (Market Scoping)</label>
                                    <input type="hidden" class="scoping-id-input" name="items[<?= $idx; ?>][market_scoping_id]" value="<?= esc((string) ($item['market_scoping_id'] ?? ''), 'attr'); ?>">
                                    <input type="hidden" class="supporting-docs-input" name="items[<?= $idx; ?>][supporting_docs]" value="<?= esc((string) ($item['supporting_docs'] ?? ''), 'attr'); ?>">
                                    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 border rounded px-2 py-1 bg-light">
                                        <span class="scoping-label small text-muted">
                                            <?= ! empty($item['supporting_docs']) ? esc($item['supporting_docs']) : 'No Market Scoping attached'; ?>
                                        </span>
                                        <button type="button" class="btn btn-sm btn-outline-primary attach-scoping-btn text-nowrap">
                                            Attach Market Scoping
                                        </button>
                                    </div>
                                </div>
                                <div class="col-12 col-lg-6">
                                    <label class="form-label">12. Remarks</label>
                                    <input type="text" class="form-control form-control-sm" name="items[<?= $idx; ?>][remarks]" value="<?= esc((string) ($item['remarks'] ?? ''), 'attr'); ?>" placeholder="Optional remarks">
                                </div>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 px-3 py-2 border-top bg-light">
                <span class="small text-muted">All 12 NGPA (RA 12009) columns are arranged per line item without horizontal scrolling.</span>
                <div class="fw-bold">
                    Total Estimated Budget (PhP): <span class="text-primary ms-1" id="ppmpGrandTotal">&#8369;0.00</span>
                </div>
            </div>
        </div>
        <div class="card-footer d-flex justify-content-end gap-2">
            <?php if ($isModal): ?>
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
            <?php else: ?>
                <a class="btn btn-outline-secondary" href="<?= base_url('procurement/ppmp'); ?>">Cancel</a>
            <?php endif; ?>
            <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Update Draft PPMP' : 'Save Draft PPMP'; ?></button>
        </div>
    </div>
</form>
