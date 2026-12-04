<?php $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="app-page">
    <header class="app-header">
        <div><div class="app-eyebrow">IMS Integrated Registry</div><h1 class="app-header__title">IT Assets &amp; Spare Parts</h1></div>
        <div class="app-header__actions"><a class="btn btn-outline-primary" href="<?= base_url('ims#equipment'); ?>">Manage Master Inventory in IMS</a></div>
    </header>
    <?= $this->include('miso/partials/nav'); ?>

    <div class="row g-3">
        <div class="col-lg-7"><div class="card border-0 shadow-sm"><div class="card-header bg-transparent fw-semibold">Registered IT Equipment (IMS)</div><div class="card-body">
            <table class="table table-sm data-table"><thead><tr><th>Asset Code</th><th>Name</th><th>Category</th><th>Office</th><th>Status</th></tr></thead><tbody>
            <?php foreach (($equipment ?? []) as $e): ?>
                <tr><td><a href="<?= base_url('miso/assets/' . (int) $e['id']); ?>"><?= esc($e['asset_code']); ?></a></td><td><?= esc($e['equipment_name']); ?></td><td><?= esc($e['category']); ?></td><td><?= esc($e['office_name'] ?? '—'); ?></td><td><span class="badge bg-secondary"><?= esc($e['status']); ?></span></td></tr>
            <?php endforeach; ?>
            </tbody></table>
        </div></div></div>
        <div class="col-lg-5"><div class="card border-0 shadow-sm"><div class="card-header bg-transparent fw-semibold">Spare Parts &amp; Supplies (IMS)</div><div class="card-body">
            <table class="table table-sm data-table"><thead><tr><th>Code</th><th>Item</th><th>Stock</th><th>Unit Cost</th></tr></thead><tbody>
            <?php foreach (($supplies ?? []) as $s): ?>
                <tr><td><?= esc($s['item_code']); ?></td><td><?= esc($s['item_name']); ?></td><td class="<?= (int)$s['current_stock'] <= (int)$s['reorder_level'] ? 'text-danger fw-bold' : ''; ?>"><?= (int) $s['current_stock']; ?> <?= esc($s['unit']); ?></td><td><?= number_format((float) $s['unit_cost'], 2); ?></td></tr>
            <?php endforeach; ?>
            </tbody></table>
        </div></div></div>
    </div>
</div>
<?= $this->endSection(); ?>
