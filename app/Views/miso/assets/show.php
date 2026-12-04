<?php $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<?php $eq = $equipment ?? []; ?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">IT Asset Profile</div>
            <h1 class="app-header__title"><?= esc($eq['asset_code']); ?> — <?= esc($eq['equipment_name']); ?></h1>
        </div>
        <div class="app-header__actions d-flex gap-2">
            <a class="btn btn-outline-secondary" href="<?= base_url('miso/assets/' . (int) $eq['id'] . '/qr'); ?>" target="_blank">Download QR PNG</a>
            <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#misoComponentModal">Log Component</button>
        </div>
    </header>
    <?= $this->include('miso/partials/nav'); ?>

    <div class="row g-3 mb-4">
        <div class="col-md-9"><div class="card border-0 shadow-sm h-100"><div class="card-body">
            <div class="row g-2">
                <div class="col-md-4"><strong>Category:</strong> <?= esc($eq['category']); ?></div>
                <div class="col-md-4"><strong>Brand / Model:</strong> <?= esc(trim(($eq['brand'] ?? '') . ' ' . ($eq['model'] ?? ''))); ?></div>
                <div class="col-md-4"><strong>Serial No.:</strong> <?= esc($eq['serial_number'] ?? '—'); ?></div>
                <div class="col-md-4"><strong>Office:</strong> <?= esc($eq['office_name'] ?? '—'); ?></div>
                <div class="col-md-4"><strong>Custodian:</strong> <?= esc($eq['custodian_name'] ?? $eq['assigned_to_name'] ?? '—'); ?></div>
                <div class="col-md-4"><strong>Warranty Expiry:</strong> <?= esc($eq['warranty_expiry'] ?? '—'); ?></div>
            </div>
        </div></div></div>
        <div class="col-md-3"><div class="card border-0 shadow-sm h-100"><div class="card-body text-center">
            <?php if (! empty($qrDataUri)): ?><img src="<?= $qrDataUri; ?>" alt="Asset QR" class="img-fluid mb-1"><?php endif; ?>
            <div class="small text-muted"><?= esc($eq['asset_code']); ?></div>
        </div></div></div>
    </div>

    <div class="row g-3">
        <div class="col-lg-6"><div class="card border-0 shadow-sm"><div class="card-header bg-transparent fw-semibold">Installed / Replaced Components</div><div class="card-body">
            <table class="table table-sm"><thead><tr><th>Component</th><th>Action</th><th>Cost</th><th>Date</th></tr></thead><tbody>
            <?php foreach (($eq['components'] ?? []) as $c): ?>
                <tr><td><?= esc($c['component_name']); ?></td><td><?= esc($c['action_type']); ?></td><td>PHP <?= number_format((float) $c['cost'], 2); ?></td><td><?= esc($c['installed_at']); ?></td></tr>
            <?php endforeach; ?>
            </tbody></table>
        </div></div></div>
        <div class="col-lg-6"><div class="card border-0 shadow-sm"><div class="card-header bg-transparent fw-semibold">Equipment Service History</div><div class="card-body">
            <table class="table table-sm"><thead><tr><th>Date</th><th>Type</th><th>Summary</th><th>Cost</th></tr></thead><tbody>
            <?php foreach (($eq['service_history'] ?? []) as $h): ?>
                <tr><td><?= esc($h['service_date']); ?></td><td><?= esc($h['service_type']); ?></td><td><?= esc($h['summary']); ?></td><td>PHP <?= number_format((float) $h['cost'], 2); ?></td></tr>
            <?php endforeach; ?>
            </tbody></table>
        </div></div></div>
    </div>
</div>

<div class="modal fade" id="misoComponentModal" tabindex="-1"><div class="modal-dialog"><form id="misoComponentForm" class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Log Component Change</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <input type="text" name="component_name" class="form-control mb-2" placeholder="Component name (e.g. 16GB DDR4 RAM)" required>
        <select name="action_type" class="form-select mb-2"><option value="installed">Installed</option><option value="replaced">Replaced</option><option value="removed">Removed</option></select>
        <input type="text" name="serial_number" class="form-control mb-2" placeholder="Serial number">
        <input type="number" step="0.01" name="cost" class="form-control mb-2" placeholder="Cost (PHP)">
        <textarea name="notes" class="form-control" rows="2" placeholder="Notes"></textarea>
    </div>
    <div class="modal-footer"><button type="submit" class="btn btn-primary">Save</button></div>
</form></div></div>
<?= $this->endSection(); ?>
<?= $this->section('scripts'); ?>
<script <?= csp_script_nonce(); ?>>window.MISO_BASE_URL = <?= json_encode(base_url()); ?>;</script>
<script src="<?= base_url('assets/miso/js/miso-helpdesk.js'); ?>"></script>
<script <?= csp_script_nonce(); ?>>
$(function () {
    $('#misoComponentForm').on('submit', function (e) {
        e.preventDefault();
        MisoHelpdesk.postForm(window.MISO_BASE_URL + 'miso/api/assets/<?= (int) $eq['id']; ?>/components', this);
    });
});
</script>
<?= $this->endSection(); ?>
