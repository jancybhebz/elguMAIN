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
$procurementModes = is_array($procurementModes ?? null) ? $procurementModes : [];
$fundSources      = is_array($fundSources ?? null) ? $fundSources : [];
$actionUrl        = $isEdit ? base_url('procurement/ppmp/' . (int) $ppmp['id'] . '/update') : base_url('procurement/ppmp/store');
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
            <div class="card-header d-flex justify-content-between align-items-center">
                <span class="fw-semibold">12-Column NGPA PPMP Line Items</span>
                <button type="button" class="btn btn-sm btn-outline-primary" id="addItemRowBtn">+ Add Line Item</button>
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
                                        <input type="text" class="form-control form-control-sm" name="items[<?= $idx; ?>][supporting_docs]" value="<?= esc((string) ($item['supporting_docs'] ?? ''), 'attr'); ?>" placeholder="TOR, POW, Specs">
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
})();
</script>
<?= $this->endSection(); ?>
