<?php $this->extend('layouts/main'); ?>

<?= $this->section('content'); ?>
<?php
$ntps        = is_array($ntps ?? null) ? $ntps : [];
$filters     = is_array($filters ?? null) ? $filters : [];
$permissions = is_array($procurementPermissions ?? null) ? $procurementPermissions : [];
$userRoles   = is_array($userRoles ?? null) ? $userRoles : [];

$canManage = in_array('ntp.manage', $permissions, true)
    || in_array('administrator', $userRoles, true)
    || in_array('bac_secretariat', $userRoles, true)
    || in_array('hope', $userRoles, true)
    || in_array('gso', $userRoles, true);
?>
<div class="app-page" x-data="ntpList()">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">RA 12009 (NGPA) &bull; Contract Commencement</div>
            <h1 class="app-header__title">Notice to Proceed (NTP)</h1>
        </div>
        <div class="app-header__actions d-flex flex-wrap gap-2">
            <a class="btn btn-outline-secondary" href="<?= base_url('procurement/po'); ?>">Purchase Orders</a>
            <?php if ($canManage): ?>
                <a class="btn btn-primary" href="<?= base_url('procurement/ntp/create'); ?>">
                    <i data-feather="plus" aria-hidden="true"></i>
                    <span>Issue NTP</span>
                </a>
            <?php endif; ?>
        </div>
    </header>

    <div class="card shadow-sm mb-3">
        <div class="card-body">
            <form method="get" action="<?= base_url('procurement/ntp'); ?>" class="row g-2 align-items-end">
                <div class="col-md-9">
                    <label class="form-label small mb-1" for="filter_search">Search NTP No., PO No., or Supplier</label>
                    <input type="text" class="form-control form-control-sm" id="filter_search" name="search"
                           value="<?= esc((string) ($filters['search'] ?? '')); ?>" placeholder="NTP-2026-..., PO-2026-..., Supplier">
                </div>
                <div class="col-md-3 d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-primary w-100">Filter</button>
                    <a href="<?= base_url('procurement/ntp'); ?>" class="btn btn-sm btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>NTP No. &amp; Date</th>
                        <th>Linked PO</th>
                        <th>Supplier</th>
                        <th>Duration</th>
                        <th>Receipt &amp; Expected Completion</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($ntps === []): ?>
                        <tr>
                            <td colspan="6" class="text-center text-muted py-4">No Notice to Proceed records found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($ntps as $row): ?>
                            <tr>
                                <td>
                                    <div class="fw-bold"><?= esc($row['ntp_no']); ?></div>
                                    <div class="small text-muted"><?= esc($row['ntp_date']); ?></div>
                                </td>
                                <td>
                                    <a href="<?= base_url('procurement/po/' . (int) $row['po_id']); ?>" class="fw-semibold text-decoration-none">
                                        <?= esc($row['po_no'] ?? ('PO #' . (int) $row['po_id'])); ?>
                                    </a>
                                    <div class="small text-muted">&#8369;<?= number_format((float) ($row['total_amount'] ?? 0), 2); ?></div>
                                </td>
                                <td><?= esc($row['supplier_name'] ?? ''); ?></td>
                                <td><?= (int) $row['contract_duration_days']; ?> calendar days</td>
                                <td class="small">
                                    <?php if (! empty($row['supplier_receipt_date'])): ?>
                                        <div>Received: <strong><?= esc($row['supplier_receipt_date']); ?></strong></div>
                                        <div class="text-primary">Due: <strong><?= esc($row['expected_completion_date']); ?></strong></div>
                                    <?php else: ?>
                                        <span class="badge bg-warning text-dark">Pending Supplier Receipt</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="<?= base_url('procurement/ntp/' . (int) $row['id'] . '/export-pdf'); ?>"
                                       target="_blank" class="btn btn-sm btn-outline-danger">PDF</a>
                                    <?php if ($canManage && empty($row['supplier_receipt_date'])): ?>
                                        <button type="button"
                                                class="btn btn-sm btn-primary"
                                                data-bs-toggle="modal"
                                                data-bs-target="#ntpReceiptModal"
                                                @click='openReceipt(<?= json_encode($row, JSON_HEX_APOS | JSON_HEX_QUOT); ?>)'>
                                            Log Receipt
                                        </button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if ($canManage): ?>
        <div class="modal fade app-form-modal" id="ntpReceiptModal" tabindex="-1" aria-labelledby="ntpReceiptLabel" aria-hidden="true">
            <div class="modal-dialog modal-md modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
                <form method="post" :action="receiptAction" enctype="multipart/form-data" class="modal-content">
                    <?= csrf_field(); ?>
                    <div class="modal-header">
                        <h5 class="modal-title" id="ntpReceiptLabel">Log Supplier Receipt — <span x-text="selectedNtpNo"></span></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body row g-3">
                        <div class="col-12">
                            <label class="form-label" for="rec_conformed_by">Supplier Representative Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="rec_conformed_by" name="conformed_by_name" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="rec_date">Supplier Receipt Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="rec_date" name="supplier_receipt_date" value="<?= date('Y-m-d'); ?>" required>
                            <div class="form-text">Expected completion date is automatically computed by adding <strong x-text="durationDays"></strong> calendar days.</div>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="rec_file">Signed NTP Attachment (PDF/Image)</label>
                            <input type="file" class="form-control" id="rec_file" name="ntp_file" accept=".pdf,.png,.jpg,.jpeg">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Save Receipt</button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('ntpList', () => ({
        receiptAction: '',
        selectedNtpNo: '',
        durationDays: 15,
        openReceipt(row) {
            this.receiptAction = '<?= base_url('procurement/ntp'); ?>/' + row.id + '/receipt';
            this.selectedNtpNo = row.ntp_no || '';
            this.durationDays = Number(row.contract_duration_days || 15);
        }
    }));
});
</script>
<?= $this->endSection(); ?>
