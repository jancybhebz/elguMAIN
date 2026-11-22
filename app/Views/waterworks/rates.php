<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<?= $this->include('waterworks/_nav'); ?>
<div class="container-fluid px-3 px-md-4 py-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <h1 class="h3 mb-0">Rates and officers</h1>
        <div class="d-flex flex-wrap gap-2">
            <button class="btn btn-outline-primary" type="button" data-bs-toggle="modal" data-bs-target="#tariffModal">Add tariff</button>
            <button class="btn btn-outline-primary" type="button" data-bs-toggle="modal" data-bs-target="#surchargeModal">Edit surcharge</button>
            <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#officerModal">Add signatory</button>
        </div>
    </div>
    <div class="row g-4">
        <section class="col-12 col-xl-7 border-top pt-3">
            <h2 class="h5">Water tariffs</h2>
            <div class="table-responsive"><table class="table table-sm"><thead><tr><th>Type</th><th>Units</th><th>Base amount</th><th>Excess / unit</th></tr></thead><tbody>
            <?php foreach ($rates as $rate): ?><tr><td><?= esc($rate['type']); ?></td><td><?= number_format((int) $rate['consumption_max_range']); ?></td><td>₱<?= number_format((float) $rate['min_rate'], 2); ?></td><td>₱<?= number_format((float) $rate['excess_rate'], 2); ?></td></tr><?php endforeach; ?>
            <?php if ($rates === []): ?><tr><td colspan="4" class="text-secondary">No tariffs configured.</td></tr><?php endif; ?>
            </tbody></table></div>
        </section>
        <section class="col-12 col-xl-5 border-top pt-3">
            <h2 class="h5">Overdue surcharge</h2><p class="mb-4"><?= number_format((float) ($surcharge['rate'] ?? 0) * 100, 2); ?>%</p>
            <h2 class="h5">Work order signatories</h2><ul class="list-unstyled mb-0"><?php foreach ($officers as $officer): ?><li class="py-2 border-bottom"><?= esc($officer['fullname']); ?> <span class="text-secondary">· <?= esc($officer['position']); ?></span></li><?php endforeach; ?></ul>
        </section>
    </div>
</div>

<div class="modal fade app-form-modal" id="tariffModal" tabindex="-1" aria-labelledby="tariffModalTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg modal-fullscreen-sm-down"><div class="modal-content">
    <div class="modal-header"><h2 class="modal-title fs-5" id="tariffModalTitle">Add water tariff</h2><button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button></div>
    <form method="post" action="<?= base_url('waterworks/rates'); ?>"><div class="modal-body"><div class="row g-3"><?= csrf_field(); ?>
        <div class="col-12 col-md-6"><label class="form-label" for="type">Connection type</label><input class="form-control" id="type" name="type" required></div>
        <div class="col-12 col-md-6"><label class="form-label" for="consumption_max_range">Included consumption</label><input class="form-control" type="number" min="1" id="consumption_max_range" name="consumption_max_range" required></div>
        <div class="col-12 col-md-6"><label class="form-label" for="min_rate">Base bill</label><input class="form-control" type="number" min="0" step="0.01" id="min_rate" name="min_rate" required></div>
        <div class="col-12 col-md-6"><label class="form-label" for="excess_rate">Per extra unit</label><input class="form-control" type="number" min="0" step="0.01" id="excess_rate" name="excess_rate" required></div>
        </div></div><div class="modal-footer"><button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" type="submit">Save tariff</button></div></form>
</div></div></div>

<div class="modal fade app-form-modal" id="surchargeModal" tabindex="-1" aria-labelledby="surchargeModalTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-md modal-fullscreen-sm-down"><div class="modal-content">
    <div class="modal-header"><h2 class="modal-title fs-5" id="surchargeModalTitle">Edit overdue surcharge</h2><button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button></div>
    <form method="post" action="<?= base_url('waterworks/surcharge'); ?>"><div class="modal-body"><?= csrf_field(); ?><label class="form-label" for="rate">Rate (%)</label><div class="input-group"><input class="form-control" id="rate" name="rate" type="number" min="0" max="1" step="0.0001" value="<?= esc($surcharge['rate'] ?? '0'); ?>" required><span class="input-group-text">decimal</span></div><div class="form-text">For example, enter 0.10 for 10%.</div></div><div class="modal-footer"><button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" type="submit">Save surcharge</button></div></form>
</div></div></div>

<div class="modal fade app-form-modal" id="officerModal" tabindex="-1" aria-labelledby="officerModalTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-md modal-fullscreen-sm-down"><div class="modal-content">
    <div class="modal-header"><h2 class="modal-title fs-5" id="officerModalTitle">Add work order signatory</h2><button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button></div>
    <form method="post" action="<?= base_url('waterworks/officers'); ?>"><div class="modal-body"><?= csrf_field(); ?><div class="mb-3"><label class="form-label" for="fullname">Full name</label><input class="form-control" id="fullname" name="fullname" required></div><div><label class="form-label" for="position">Position</label><input class="form-control" id="position" name="position" required></div></div><div class="modal-footer"><button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" type="submit">Save signatory</button></div></form>
</div></div></div>
<?= $this->endSection(); ?>
