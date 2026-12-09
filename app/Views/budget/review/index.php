<?= $this->extend('layouts/main'); ?>

<?= $this->section('content'); ?>
<div class="container-fluid px-0">
    <?= $this->include('budget/partials/_context_bar'); ?>
    <?= $this->include('budget/partials/_lifecycle_stepper'); ?>

    <div class="d-flex justify-content-between align-items-center mb-3">
        <h4 class="mb-0 fw-bold">Sangguniang Panlalawigan (SP) 90-Day Review</h4>
        <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#modalSpAction">Record SP Review Action</button>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-md-4"><div class="card border-0 shadow-sm"><div class="card-body"><small class="text-muted">Ordinance No.</small><h5 class="fw-bold mb-0"><?= esc($activeFy['ordinance_no'] ?? 'Pending'); ?></h5></div></div></div>
        <div class="col-md-4"><div class="card border-0 shadow-sm"><div class="card-body"><small class="text-muted">SP Review Status</small><h5 class="fw-bold mb-0"><?= esc($activeFy['sp_action_status'] ?? 'Pending'); ?></h5></div></div></div>
        <div class="col-md-4"><div class="card border-0 shadow-sm"><div class="card-body"><small class="text-muted">90-Day Window</small><h5 class="fw-bold mb-0"><?= (int) $daysElapsed; ?> elapsed / <?= (int) $daysRemaining; ?> remaining</h5></div></div></div>
    </div>
</div>

<!-- Modal: Record SP Action -->
<div class="modal fade app-form-modal" id="modalSpAction" tabindex="-1" aria-labelledby="modalSpActionLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-md-down">
        <form method="post" action="<?= base_url('budget/review/record-action'); ?>" class="modal-content">
            <?= csrf_field(); ?>
            <div class="modal-header"><h5 class="modal-title" id="modalSpActionLabel">Record SP Review Decision</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">SP Action Status</label>
                    <select name="sp_action_status" class="form-select" required>
                        <option value="Operative">Operative (Full Budget)</option>
                        <option value="Operative_In_Part">Operative In Part (Freeze Disallowed Items)</option>
                        <option value="Inoperative">Inoperative (Return to Authorization)</option>
                    </select>
                </div>
                <label class="form-label">Disallowed Line Items (if Operative In Part)</label>
                <div class="border rounded p-2" style="max-height:240px;overflow:auto;">
                    <?php foreach ($lineItems as $li): ?>
                        <div class="form-check">
                            <input class="form-check-input" type="checkbox" name="disallowed_ids[]" value="<?= (int) $li['id']; ?>" id="dis<?= (int) $li['id']; ?>">
                            <label class="form-check-label small" for="dis<?= (int) $li['id']; ?>"><?= esc($li['office_name'] ?? ''); ?> &middot; <?= esc($li['uacs_object_code']); ?> (₱<?= number_format((float) $li['sb_approved'], 2); ?>)</label>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Save SP Decision</button></div>
        </form>
    </div>
</div>
<?= $this->endSection(); ?>
