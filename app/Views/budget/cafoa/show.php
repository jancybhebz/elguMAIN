<?= $this->extend('layouts/main'); ?>

<?= $this->section('content'); ?>
<div class="container-fluid px-0">
    <?= $this->include('budget/partials/_context_bar'); ?>

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <div>
            <h4 class="mb-0 fw-bold">CAFOA: <?= esc($obligation['cafoa_no'] ?: $obligation['draft_ref_no']); ?></h4>
            <small class="text-muted">Payee: <?= esc($obligation['payee_name']); ?> &middot; Status: <strong><?= esc($obligation['status']); ?></strong></small>
        </div>
        <div class="d-flex flex-wrap gap-2">
            <?php if ($obligation['status'] === 'Draft'): ?>
                <form method="post" action="<?= base_url('budget/cafoa/' . (int) $obligation['id'] . '/box-a'); ?>">
                    <?= csrf_field(); ?>
                    <button type="submit" class="btn btn-sm btn-primary">Sign Box A</button>
                </form>
            <?php elseif ($obligation['status'] === 'BoxA_Signed'): ?>
                <form method="post" action="<?= base_url('budget/cafoa/' . (int) $obligation['id'] . '/box-b'); ?>">
                    <?= csrf_field(); ?>
                    <button type="submit" class="btn btn-sm btn-success">Certify Box B (Issue CAFOA No.)</button>
                </form>
            <?php elseif ($obligation['status'] === 'BoxB_Certified'): ?>
                <form method="post" action="<?= base_url('budget/cafoa/' . (int) $obligation['id'] . '/box-c'); ?>">
                    <?= csrf_field(); ?>
                    <button type="submit" class="btn btn-sm btn-info text-dark">Verify Box C (Accountant)</button>
                </form>
            <?php endif; ?>

            <?php if (in_array($obligation['status'], ['BoxB_Certified', 'BoxC_Verified', 'Partially_Disbursed'], true)): ?>
                <button class="btn btn-sm btn-warning text-dark" data-bs-toggle="modal" data-bs-target="#modalPostDv">Post DV Liquidation</button>
            <?php endif; ?>

            <a href="<?= base_url('budget/cafoa/' . (int) $obligation['id'] . '/pdf'); ?>" target="_blank" class="btn btn-sm btn-outline-danger">Print CAFOA PDF</a>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-4"><div class="card border-0 shadow-sm"><div class="card-body"><small class="text-muted">Total Obligated</small><h4 class="fw-bold mb-0" style="font-variant-numeric: tabular-nums;">₱<?= number_format((float) $obligation['total_obligated_amount'], 2); ?></h4></div></div></div>
        <div class="col-md-4"><div class="card border-0 shadow-sm"><div class="card-body"><small class="text-muted">Total Disbursed</small><h4 class="fw-bold mb-0 text-success" style="font-variant-numeric: tabular-nums;">₱<?= number_format((float) $obligation['total_disbursed_amount'], 2); ?></h4></div></div></div>
        <div class="col-md-4"><div class="card border-0 shadow-sm"><div class="card-body"><small class="text-muted">Unliquidated Balance (AP)</small><h4 class="fw-bold mb-0 text-primary" style="font-variant-numeric: tabular-nums;">₱<?= number_format((float) $obligation['unliquidated_balance'], 2); ?></h4></div></div></div>
    </div>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white fw-semibold">Obligation Line Items</div>
        <div class="card-body table-responsive">
            <table class="table table-sm">
                <thead><tr><th>AIP Reference</th><th>UACS Code</th><th class="text-end">Original</th><th class="text-end">Net Obligated</th><th class="text-end">Disbursed</th></tr></thead>
                <tbody style="font-variant-numeric: tabular-nums;">
                    <?php foreach ($items as $it): ?>
                        <tr>
                            <td><?= esc($it['aip_reference_code']); ?></td>
                            <td><?= esc($it['uacs_object_code']); ?></td>
                            <td class="text-end">₱<?= number_format((float) $it['original_amount'], 2); ?></td>
                            <td class="text-end">₱<?= number_format((float) $it['net_obligated_amount'], 2); ?></td>
                            <td class="text-end">₱<?= number_format((float) $it['disbursed_amount'], 2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white fw-semibold">Disbursement Vouchers (DVs) Linked</div>
        <div class="card-body table-responsive">
            <table class="table table-sm">
                <thead><tr><th>DV Number</th><th>Date</th><th>Payment Type</th><th class="text-end">Gross</th><th class="text-end">Net Paid</th><th>Check / ADA</th></tr></thead>
                <tbody style="font-variant-numeric: tabular-nums;">
                    <?php foreach ($dvs as $dv): ?>
                        <tr>
                            <td><strong><?= esc($dv['dv_number']); ?></strong></td>
                            <td><?= esc($dv['dv_date']); ?></td>
                            <td><?= esc($dv['payment_type']); ?></td>
                            <td class="text-end">₱<?= number_format((float) $dv['gross_dv_amount'], 2); ?></td>
                            <td class="text-end">₱<?= number_format((float) $dv['net_amount_paid'], 2); ?></td>
                            <td><?= esc($dv['check_or_ada_no'] ?? '-'); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal: Post DV -->
<div class="modal fade app-form-modal" id="modalPostDv" tabindex="-1" aria-labelledby="modalPostDvLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-md-down">
        <form method="post" action="<?= base_url('budget/cafoa/' . (int) $obligation['id'] . '/disburse'); ?>" class="modal-content">
            <?= csrf_field(); ?>
            <div class="modal-header"><h5 class="modal-title" id="modalPostDvLabel">Post Disbursement Voucher Liquidation</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-3">
                <div class="col-md-6">
                    <label class="form-label">Obligation Line Item</label>
                    <select name="obligation_item_id" class="form-select" required>
                        <?php foreach ($items as $it): ?>
                            <option value="<?= (int) $it['id']; ?>"><?= esc($it['uacs_object_code']); ?> (Rem: ₱<?= number_format((float) $it['net_obligated_amount'] - (float) $it['disbursed_amount'], 2); ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6"><label class="form-label">DV Number</label><input type="text" name="dv_number" class="form-control" required placeholder="DV-2027-001"></div>
                <div class="col-md-4"><label class="form-label">DV Date</label><input type="date" name="dv_date" class="form-control" value="<?= date('Y-m-d'); ?>" required></div>
                <div class="col-md-4">
                    <label class="form-label">Payment Type</label>
                    <select name="payment_type" class="form-select">
                        <option value="FINAL_PAYMENT">FINAL_PAYMENT</option>
                        <option value="PARTIAL_PROGRESS">PARTIAL_PROGRESS</option>
                        <option value="RETENTION_RELEASE">RETENTION_RELEASE</option>
                        <option value="CASH_ADVANCE">CASH_ADVANCE</option>
                    </select>
                </div>
                <div class="col-md-4"><label class="form-label">Check / ADA No.</label><input type="text" name="check_or_ada_no" class="form-control"></div>
                <div class="col-md-4"><label class="form-label">Gross DV Amount</label><input type="number" step="0.01" name="gross_dv_amount" class="form-control" required></div>
                <div class="col-md-4"><label class="form-label">Withholding Tax</label><input type="number" step="0.01" name="withholding_tax_amount" class="form-control" value="0"></div>
                <div class="col-md-4"><label class="form-label">Other Deductions</label><input type="number" step="0.01" name="other_deductions" class="form-control" value="0"></div>
                <div class="col-12">
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="release_remaining_obligation" value="1" id="chkReleaseRem">
                        <label class="form-check-label" for="chkReleaseRem">Final payment: auto-deobligate any remaining unused balance back to allotment</label>
                    </div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Post DV</button></div>
        </form>
    </div>
</div>
<?= $this->endSection(); ?>
