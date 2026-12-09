<?php $this->extend('layouts/main'); ?>

<?= $this->section('content'); ?>
<?php
$noa              = is_array($noa ?? null) ? $noa : [];
$approvedPrs      = is_array($approvedPrs ?? null) ? $approvedPrs : [];
$suppliers        = is_array($suppliers ?? null) ? $suppliers : [];
$procurementModes = is_array($procurementModes ?? null) ? $procurementModes : [];
$mode             = (string) ($mode ?? 'create');
$isEdit           = $mode === 'edit' && ! empty($noa['id']);
$actionUrl        = $isEdit ? base_url('procurement/awards/' . (int) $noa['id'] . '/update') : base_url('procurement/awards/store');

$prAbcMap = [];
foreach ($approvedPrs as $prRow) {
    $prAbcMap[(string) $prRow['id']] = (float) ($prRow['total_estimated_cost'] ?? 0);
}
?>
<div class="app-page" x-data="noaForm()">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">RA 12009 (NGPA) &bull; Notice of Award</div>
            <h1 class="app-header__title"><?= esc($title ?? 'Issue Notice of Award'); ?></h1>
        </div>
        <div class="app-header__actions">
            <a class="btn btn-outline-secondary" href="<?= base_url('procurement/awards'); ?>">Back to List</a>
        </div>
    </header>

    <form method="post" action="<?= $actionUrl; ?>" enctype="multipart/form-data">
        <?= csrf_field(); ?>
        <div class="card shadow-sm mb-3">
            <div class="card-header bg-light fw-semibold">Award &amp; BAC Resolution Details</div>
            <div class="card-body row g-3">
                <div class="col-md-3">
                    <label class="form-label">NOA No.</label>
                    <input type="text" class="form-control" value="<?= esc((string) ($noa['noa_no'] ?? 'Auto-generated on save')); ?>" readonly>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="noa_date">NOA Date <span class="text-danger">*</span></label>
                    <input type="date" class="form-control" id="noa_date" name="noa_date"
                           value="<?= esc((string) old('noa_date', $noa['noa_date'] ?? date('Y-m-d'))); ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="pr_id">Approved Purchase Request <span class="text-danger">*</span></label>
                    <select class="form-select" id="pr_id" name="pr_id" x-model="prId" @change="onPrChange()" required>
                        <option value="">-- Select Approved PR --</option>
                        <?php foreach ($approvedPrs as $prRow): ?>
                            <option value="<?= (int) $prRow['id']; ?>">
                                <?= esc($prRow['pr_no'] . ' (' . ($prRow['office_code'] ?: $prRow['office_name']) . ') — ABC: ₱' . number_format((float) $prRow['total_estimated_cost'], 2)); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-6">
                    <label class="form-label" for="supplier_id">Winning Supplier (Active &amp; PhilGEPS Registered) <span class="text-danger">*</span></label>
                    <select class="form-select" id="supplier_id" name="supplier_id" required>
                        <option value="">-- Select Eligible Supplier --</option>
                        <?php foreach ($suppliers as $sup): ?>
                            <option value="<?= (int) $sup['id']; ?>" <?= (string) old('supplier_id', $noa['supplier_id'] ?? '') === (string) $sup['id'] ? 'selected' : ''; ?>>
                                <?= esc($sup['supplier_name'] . ' [' . $sup['philgeps_membership_type'] . ' — ' . $sup['philgeps_reg_no'] . ']'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label" for="bac_resolution_no">BAC Resolution No. <span class="text-danger">*</span></label>
                    <input type="text" class="form-control" id="bac_resolution_no" name="bac_resolution_no"
                           value="<?= esc((string) old('bac_resolution_no', $noa['bac_resolution_no'] ?? '')); ?>" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="bac_resolution_date">BAC Resolution Date <span class="text-danger">*</span></label>
                    <input type="date" class="form-control" id="bac_resolution_date" name="bac_resolution_date"
                           value="<?= esc((string) old('bac_resolution_date', $noa['bac_resolution_date'] ?? date('Y-m-d'))); ?>" required>
                </div>

                <div class="col-md-4">
                    <label class="form-label" for="procurement_mode">Procurement Mode <span class="text-danger">*</span></label>
                    <select class="form-select" id="procurement_mode" name="procurement_mode" required>
                        <?php foreach ($procurementModes as $pm): ?>
                            <option value="<?= esc($pm); ?>" <?= old('procurement_mode', $noa['procurement_mode'] ?? '') === $pm ? 'selected' : ''; ?>>
                                <?= esc($pm); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="philgeps_ref_no">PhilGEPS Reference No.</label>
                    <input type="text" class="form-control" id="philgeps_ref_no" name="philgeps_ref_no"
                           value="<?= esc((string) old('philgeps_ref_no', $noa['philgeps_ref_no'] ?? '')); ?>">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="contract_amount">
                        Contract Amount (PhP) <span class="text-danger">*</span>
                        <span class="small text-muted" x-show="prAbc > 0">(Max ABC: &#8369;<span x-text="prAbc.toLocaleString('en-US', {minimumFractionDigits:2, maximumFractionDigits:2})"></span>)</span>
                    </label>
                    <input type="number" step="0.01" min="0.01" :max="prAbc > 0 ? prAbc : null"
                           class="form-control" id="contract_amount" name="contract_amount"
                           x-model.number="contractAmount" required>
                    <div class="text-danger small mt-1" x-show="prAbc > 0 && contractAmount > prAbc">
                        Contract amount exceeds the PR Approved Budget for the Contract (ABC).
                    </div>
                </div>

                <div class="col-md-6">
                    <label class="form-label" for="issued_by_hope_name">Issued By (HoPE Name)</label>
                    <input type="text" class="form-control" id="issued_by_hope_name" name="issued_by_hope_name"
                           value="<?= esc((string) old('issued_by_hope_name', $noa['issued_by_hope_name'] ?? '')); ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="noa_file">Signed NOA Attachment (PDF/Image)</label>
                    <input type="file" class="form-control" id="noa_file" name="noa_file" accept=".pdf,.png,.jpg,.jpeg">
                </div>

                <div class="col-12 border-top pt-3">
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" id="perf_req" name="performance_security_required" value="1"
                               x-model="perfSecRequired">
                        <label class="form-check-label fw-semibold" for="perf_req">Performance Security Required</label>
                    </div>
                    <div class="row g-3" x-show="perfSecRequired">
                        <div class="col-md-4">
                            <label class="form-label" for="performance_security_form">Security Form</label>
                            <select class="form-select" id="performance_security_form" name="performance_security_form">
                                <option value="">-- Select Form --</option>
                                <?php foreach (["Cash / Cashier's Check", 'Bank Draft / Guarantee', 'Surety Bond', 'Performance Securing Declaration'] as $f): ?>
                                    <option value="<?= esc($f); ?>" <?= old('performance_security_form', $noa['performance_security_form'] ?? '') === $f ? 'selected' : ''; ?>>
                                        <?= esc($f); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="performance_security_ref">Security Reference No.</label>
                            <input type="text" class="form-control" id="performance_security_ref" name="performance_security_ref"
                                   value="<?= esc((string) old('performance_security_ref', $noa['performance_security_ref'] ?? '')); ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="performance_security_amount">Security Amount (PhP)</label>
                            <input type="number" step="0.01" min="0" class="form-control" id="performance_security_amount" name="performance_security_amount"
                                   value="<?= esc((string) old('performance_security_amount', $noa['performance_security_amount'] ?? '')); ?>">
                        </div>
                    </div>
                </div>
            </div>
            <div class="card-footer d-flex justify-content-end gap-2">
                <a class="btn btn-outline-secondary" href="<?= base_url('procurement/awards'); ?>">Cancel</a>
                <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Update Notice of Award' : 'Issue Notice of Award'; ?></button>
            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener('alpine:init', () => {
    const prAbcMap = <?= json_encode($prAbcMap); ?>;
    Alpine.data('noaForm', () => ({
        prId: '<?= esc((string) old('pr_id', $noa['pr_id'] ?? '')); ?>',
        prAbc: 0,
        contractAmount: <?= (float) old('contract_amount', $noa['contract_amount'] ?? 0); ?>,
        perfSecRequired: <?= (int) old('performance_security_required', $noa['performance_security_required'] ?? 0) === 1 ? 'true' : 'false'; ?>,
        init() {
            this.onPrChange();
        },
        onPrChange() {
            this.prAbc = Number(prAbcMap[this.prId] || 0);
            if (this.prAbc > 0 && (!this.contractAmount || this.contractAmount <= 0)) {
                this.contractAmount = this.prAbc;
            }
        }
    }));
});
</script>
<?= $this->endSection(); ?>
