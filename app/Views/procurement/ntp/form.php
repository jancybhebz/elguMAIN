<?php $this->extend('layouts/main'); ?>

<?= $this->section('content'); ?>
<?php
$ntp         = is_array($ntp ?? null) ? $ntp : [];
$eligiblePos = is_array($eligiblePos ?? null) ? $eligiblePos : [];
?>
<div class="app-page" x-data="ntpForm()">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">RA 12009 (NGPA) &bull; Contract Commencement</div>
            <h1 class="app-header__title"><?= esc($title ?? 'Issue Notice to Proceed'); ?></h1>
        </div>
        <div class="app-header__actions">
            <a class="btn btn-outline-secondary" href="<?= base_url('procurement/ntp'); ?>">Back to List</a>
        </div>
    </header>

    <form method="post" action="<?= base_url('procurement/ntp/store'); ?>" enctype="multipart/form-data">
        <?= csrf_field(); ?>
        <div class="card shadow-sm">
            <div class="card-header bg-light fw-semibold">Notice to Proceed Details</div>
            <div class="card-body row g-3">
                <div class="col-md-3">
                    <label class="form-label">NTP No.</label>
                    <input type="text" class="form-control" value="Auto-generated on save" readonly>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="ntp_date">NTP Date <span class="text-danger">*</span></label>
                    <input type="date" class="form-control" id="ntp_date" name="ntp_date"
                           value="<?= esc((string) old('ntp_date', $ntp['ntp_date'] ?? date('Y-m-d'))); ?>" required>
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="po_id">Approved / Conformed Purchase Order <span class="text-danger">*</span></label>
                    <select class="form-select" id="po_id" name="po_id" required>
                        <option value="">-- Select Purchase Order --</option>
                        <?php foreach ($eligiblePos as $poRow): ?>
                            <option value="<?= (int) $poRow['id']; ?>" <?= (string) old('po_id', $ntp['po_id'] ?? '') === (string) $poRow['id'] ? 'selected' : ''; ?>>
                                <?= esc($poRow['po_no'] . ' — ' . ($poRow['supplier_name'] ?? '') . ' (₱' . number_format((float) $poRow['total_amount'], 2) . ')'); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-3">
                    <label class="form-label" for="contract_duration_days">Contract Duration (Calendar Days) <span class="text-danger">*</span></label>
                    <input type="number" min="1" class="form-control" id="contract_duration_days" name="contract_duration_days"
                           x-model.number="durationDays" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="supplier_receipt_date">Supplier Receipt Date (Optional)</label>
                    <input type="date" class="form-control" id="supplier_receipt_date" name="supplier_receipt_date"
                           x-model="receiptDate">
                </div>
                <div class="col-md-3">
                    <label class="form-label">Expected Completion Date</label>
                    <input type="text" class="form-control bg-light fw-semibold" :value="expectedCompletion()" readonly>
                </div>
                <div class="col-md-3">
                    <label class="form-label" for="conformed_by_name">Supplier Representative</label>
                    <input type="text" class="form-control" id="conformed_by_name" name="conformed_by_name"
                           value="<?= esc((string) old('conformed_by_name', $ntp['conformed_by_name'] ?? '')); ?>">
                </div>

                <div class="col-md-6">
                    <label class="form-label" for="issued_by_hope_name">Issued By (HoPE Name)</label>
                    <input type="text" class="form-control" id="issued_by_hope_name" name="issued_by_hope_name"
                           value="<?= esc((string) old('issued_by_hope_name', $ntp['issued_by_hope_name'] ?? '')); ?>">
                </div>
                <div class="col-md-6">
                    <label class="form-label" for="ntp_file">Signed NTP Attachment (PDF/Image)</label>
                    <input type="file" class="form-control" id="ntp_file" name="ntp_file" accept=".pdf,.png,.jpg,.jpeg">
                </div>
            </div>
            <div class="card-footer d-flex justify-content-end gap-2">
                <a class="btn btn-outline-secondary" href="<?= base_url('procurement/ntp'); ?>">Cancel</a>
                <button type="submit" class="btn btn-primary">Issue Notice to Proceed</button>
            </div>
        </div>
    </form>
</div>

<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('ntpForm', () => ({
        durationDays: <?= (int) old('contract_duration_days', $ntp['contract_duration_days'] ?? 15); ?>,
        receiptDate: '<?= esc((string) old('supplier_receipt_date', $ntp['supplier_receipt_date'] ?? '')); ?>',
        expectedCompletion() {
            if (!this.receiptDate || !this.durationDays || this.durationDays < 1) {
                return 'Computed upon supplier receipt';
            }
            const dt = new Date(this.receiptDate + 'T00:00:00');
            if (isNaN(dt.getTime())) return 'Computed upon supplier receipt';
            dt.setDate(dt.getDate() + Number(this.durationDays));
            return dt.toISOString().slice(0, 10);
        }
    }));
});
</script>
<?= $this->endSection(); ?>
