<?= $this->extend('layouts/main'); ?>

<?= $this->section('content'); ?>
<div class="container-fluid px-0">
    <?= $this->include('budget/partials/_context_bar'); ?>
    <?= $this->include('budget/partials/_lifecycle_stepper'); ?>

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <h4 class="mb-0 fw-bold">Budget Execution — AROs & Sec. 336 Realignments</h4>
        <div class="d-flex gap-2">
            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#modalReleaseAro">Issue ARO</button>
            <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modalRealign">Sec. 336 Realignment</button>
        </div>
    </div>

    <div class="card border-0 shadow-sm mb-3">
        <div class="card-header bg-white fw-semibold">Allotment Release Orders (AROs)</div>
        <div class="card-body table-responsive">
            <table class="table table-sm table-hover data-table align-middle">
                <thead><tr><th>ARO No.</th><th>Office / UACS</th><th>Type</th><th class="text-end">Released</th><th class="text-end">Obligated</th><th class="text-end">Unobligated</th></tr></thead>
                <tbody style="font-variant-numeric: tabular-nums;">
                    <?php foreach ($allotments as $a): ?>
                        <?php $unob = (float) $a['released_amount'] - (float) $a['earmarked_amount'] - (float) $a['obligated_amount']; ?>
                        <tr>
                            <td><strong><?= esc($a['aro_no']); ?></strong></td>
                            <td><?= esc($a['office_name'] ?? ''); ?> &middot; <?= esc($a['uacs_object_code']); ?></td>
                            <td><span class="badge bg-light text-dark border"><?= esc($a['release_type']); ?></span></td>
                            <td class="text-end">₱<?= number_format((float) $a['released_amount'], 2); ?></td>
                            <td class="text-end">₱<?= number_format((float) $a['obligated_amount'], 2); ?></td>
                            <td class="text-end fw-semibold text-success">₱<?= number_format($unob, 2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Modal: Issue ARO -->
<div class="modal fade app-form-modal" id="modalReleaseAro" tabindex="-1" aria-labelledby="modalReleaseAroLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-md-down">
        <form method="post" action="<?= base_url('budget/execution/release-aro'); ?>" class="modal-content">
            <?= csrf_field(); ?>
            <div class="modal-header"><h5 class="modal-title" id="modalReleaseAroLabel">Issue Allotment Release Order (ARO)</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-3">
                <div class="col-12">
                    <label class="form-label">Appropriation Line Item</label>
                    <select name="line_item_id" class="form-select" required>
                        <?php foreach ($lineItems as $li): ?>
                            <?php if ((int) $li['is_sp_disallowed'] === 0): ?>
                                <option value="<?= (int) $li['id']; ?>"><?= esc($li['office_name'] ?? ''); ?> &middot; <?= esc($li['uacs_object_code']); ?> (Approved: ₱<?= number_format((float) ($li['sb_approved'] > 0 ? $li['sb_approved'] : $li['lfc_recommended']), 2); ?>)</option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4"><label class="form-label">ARO No.</label><input type="text" name="aro_no" class="form-control" required placeholder="ARO-2027-001"></div>
                <div class="col-md-4"><label class="form-label">Release Type</label><select name="release_type" class="form-select"><option value="COMPREHENSIVE">COMPREHENSIVE</option><option value="Q1">Q1</option><option value="Q2">Q2</option><option value="Q3">Q3</option><option value="Q4">Q4</option><option value="SPECIAL">SPECIAL</option></select></div>
                <div class="col-md-4"><label class="form-label">Amount (PHP)</label><input type="number" step="0.01" name="released_amount" class="form-control" required></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Release ARO</button></div>
        </form>
    </div>
</div>

<!-- Modal: Sec. 336 Realignment -->
<div class="modal fade app-form-modal" id="modalRealign" tabindex="-1" aria-labelledby="modalRealignLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-md-down">
        <form method="post" action="<?= base_url('budget/execution/realign'); ?>" class="modal-content">
            <?= csrf_field(); ?>
            <div class="modal-header"><h5 class="modal-title" id="modalRealignLabel">Sec. 336 Same-Class Realignment</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-3">
                <div class="col-md-6">
                    <label class="form-label">Source Line Item</label>
                    <select name="source_line_item_id" class="form-select" required>
                        <?php foreach ($lineItems as $li): ?><option value="<?= (int) $li['id']; ?>">[<?= esc($li['expense_class']); ?>] <?= esc($li['uacs_object_code']); ?> (<?= esc($li['office_name'] ?? ''); ?>)</option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Target Line Item (Same Class)</label>
                    <select name="target_line_item_id" class="form-select" required>
                        <?php foreach ($lineItems as $li): ?><option value="<?= (int) $li['id']; ?>">[<?= esc($li['expense_class']); ?>] <?= esc($li['uacs_object_code']); ?> (<?= esc($li['office_name'] ?? ''); ?>)</option><?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6"><label class="form-label">Amount (PHP)</label><input type="number" step="0.01" name="amount" class="form-control" required></div>
                <div class="col-md-6"><label class="form-label">Authority / Ordinance No.</label><input type="text" name="ordinance_or_authority_no" class="form-control" required></div>
                <div class="col-12"><label class="form-label">Reason</label><textarea name="reason" class="form-control" rows="2" required></textarea></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Execute Realignment</button></div>
        </form>
    </div>
</div>
<?= $this->endSection(); ?>
