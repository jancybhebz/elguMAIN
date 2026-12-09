<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div><h1 class="h3 mb-1">HR System</h1><p class="text-muted mb-0">Human resources and employee records</p></div>
    <a class="btn btn-primary" href="<?= base_url('hr-system/employees'); ?>">Employee directory</a>
</div>
<?php if (! $schemaReady) : ?>
    <div class="alert alert-warning" role="status">Employee data is not available yet. Import the HRMIS employee tables to enable this area.</div>
<?php endif; ?>
<div class="row g-3 mb-4">
    <?php foreach ([['Employees', $summary['total']], ['In service', $summary['active']], ['Other statuses', $summary['other']]] as [$label, $value]) : ?>
        <div class="col-sm-6 col-xl-4"><section class="border rounded p-3 h-100"><div class="text-muted small"><?= esc($label); ?></div><div class="fs-3 fw-semibold"><?= number_format($value); ?></div></section></div>
    <?php endforeach; ?>
</div>
<section class="border-top pt-3">
    <h2 class="h5">Employee services</h2>
    <div class="d-flex flex-wrap gap-2"><a class="btn btn-outline-secondary" href="<?= base_url('hr-system/employees'); ?>">Employee directory</a><a class="btn btn-outline-secondary" href="<?= base_url('hr-system/requests'); ?>">Work Authority requests</a><?php if (! empty($canManageReferences)) : ?><a class="btn btn-outline-secondary" href="<?= base_url('hr-system/reference-data'); ?>">Reference data</a><?php endif; ?><?php if (in_array(1, array_map('intval', $user['role_ids'] ?? [(int) ($user['role'] ?? 0)]), true)) : ?><a class="btn btn-outline-secondary" href="<?= base_url('hr-system/permissions'); ?>">Role permissions</a><?php endif; ?></div>
</section>
<?= $this->endSection(); ?>
