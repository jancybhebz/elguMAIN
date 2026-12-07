<?= $this->extend('layouts/main'); ?>

<?= $this->section('content'); ?>
<div class="container-fluid px-0">
    <?= $this->include('budget/partials/_context_bar'); ?>
    <?= $this->include('budget/partials/_lifecycle_stepper'); ?>

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <h4 class="mb-0 fw-bold">Budget Authorization (Sangguniang Bayan)</h4>
        <div class="d-flex flex-wrap gap-2">
            <?php if (($activeFy['current_stage'] ?? '') === 'Preparation'): ?>
                <form method="post" action="<?= base_url('budget/authorization/transmit-sb'); ?>">
                    <?= csrf_field(); ?>
                    <button type="submit" class="btn btn-sm btn-primary">Mayor: Transmit Executive Budget to SB</button>
                </form>
            <?php endif; ?>
            <button class="btn btn-sm btn-success" data-bs-toggle="modal" data-bs-target="#modalEnactOrdinance">Enact Appropriation Ordinance</button>
            <button class="btn btn-sm btn-warning text-dark" data-bs-toggle="modal" data-bs-target="#modalTransmitSp">Mayor Sign / Transmit to SP (3-Day Rule)</button>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <form method="post" action="<?= base_url('budget/authorization/save-sb'); ?>">
            <?= csrf_field(); ?>
            <div class="card-header bg-white fw-semibold">SB Deliberation — Sec. 326 RA 7160 Ceiling Check (SB Approved &le; LFC Recommended)</div>
            <div class="card-body table-responsive">
                <table class="table table-sm table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Office / UACS</th>
                            <th class="text-end">Proposed</th>
                            <th class="text-end">LFC Recommended</th>
                            <th class="text-end">SB Approved</th>
                        </tr>
                    </thead>
                    <tbody style="font-variant-numeric: tabular-nums;">
                        <?php foreach ($lineItems as $li): ?>
                            <tr>
                                <td>
                                    <strong><?= esc($li['office_name'] ?? 'LGU'); ?></strong> &middot; <?= esc($li['uacs_object_code']); ?><br>
                                    <small class="text-muted"><?= esc($li['account_title']); ?></small>
                                </td>
                                <td class="text-end">₱<?= number_format((float) $li['budget_year_proposed'], 2); ?></td>
                                <td class="text-end">₱<?= number_format((float) $li['lfc_recommended'], 2); ?></td>
                                <td class="text-end" style="width:180px;">
                                    <input type="number" step="0.01" name="sb_approved[<?= (int) $li['id']; ?>]" value="<?= esc((string) $li['sb_approved']); ?>" class="form-control form-control-sm text-end">
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <div class="card-footer bg-white text-end">
                <button type="submit" class="btn btn-sm btn-primary">Save SB Approved Figures</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Enact Ordinance -->
<div class="modal fade app-form-modal" id="modalEnactOrdinance" tabindex="-1" aria-labelledby="modalEnactOrdinanceLabel" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <form method="post" action="<?= base_url('budget/authorization/enact-ordinance'); ?>" class="modal-content">
            <?= csrf_field(); ?>
            <div class="modal-header"><h5 class="modal-title" id="modalEnactOrdinanceLabel">Enact Appropriation Ordinance</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label">Ordinance No.</label><input type="text" name="ordinance_no" class="form-control" required placeholder="Ord. No. 2026-01"></div>
                <div class="mb-3"><label class="form-label">Enactment Date</label><input type="date" name="ordinance_date" class="form-control" value="<?= date('Y-m-d'); ?>" required></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-success">Enact Ordinance</button></div>
        </form>
    </div>
</div>

<!-- Modal: Transmit to SP -->
<div class="modal fade app-form-modal" id="modalTransmitSp" tabindex="-1" aria-labelledby="modalTransmitSpLabel" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <form method="post" action="<?= base_url('budget/authorization/transmit-sp'); ?>" class="modal-content">
            <?= csrf_field(); ?>
            <div class="modal-header"><h5 class="modal-title" id="modalTransmitSpLabel">Transmit to Sangguniang Panlalawigan</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label">SP Submission Date</label><input type="date" name="sp_submitted_date" class="form-control" value="<?= date('Y-m-d'); ?>" required></div>
                <div class="form-check"><input class="form-check-input" type="checkbox" name="is_veto_override" value="1" id="chkOverride"><label class="form-check-label" for="chkOverride">Transmitted via 2/3 SB Veto Override</label></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-warning text-dark">Transmit to SP</button></div>
        </form>
    </div>
</div>
<?= $this->endSection(); ?>
