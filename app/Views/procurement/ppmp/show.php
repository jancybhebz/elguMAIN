<?php $this->extend('layouts/main'); ?>

<?= $this->section('content'); ?>
<?php
$ppmp     = is_array($ppmp ?? null) ? $ppmp : [];
$permissions = is_array($procurementPermissions ?? null) ? $procurementPermissions : [];
$canManagePpmp = in_array('ppmp.manage', $permissions, true);
$canExport = in_array('ppmp.export', $permissions, true);
$status   = (string) ($ppmp['status'] ?? 'draft');

$badgeMap = [
    'draft'           => 'secondary',
    'submitted'       => 'warning',
    'budget_verified' => 'info',
    'approved'        => 'success',
    'consolidated'    => 'primary',
];
?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">RA 12009 (NGPA) &bull; <?= esc(strtoupper((string) ($ppmp['plan_type'] ?? 'indicative'))); ?> PPMP (v<?= (int) ($ppmp['version'] ?? 1); ?>)</div>
            <h1 class="app-header__title">
                <?= esc($ppmp['ppmp_no']); ?>
                <span class="badge bg-<?= $badgeMap[$status] ?? 'secondary'; ?> fs-6 align-middle ms-2"><?= esc(ucwords(str_replace('_', ' ', $status))); ?></span>
            </h1>
        </div>
        <div class="app-header__actions d-flex flex-wrap gap-2">
            <a class="btn btn-outline-secondary" href="<?= base_url('procurement/ppmp'); ?>">Back to List</a>
            <?php if ($canExport): ?><a class="btn btn-outline-success" href="<?= base_url('procurement/ppmp/' . (int) $ppmp['id'] . '/export-excel'); ?>">Export Excel (.xlsx)</a>
            <a class="btn btn-outline-danger" href="<?= base_url('procurement/ppmp/' . (int) $ppmp['id'] . '/export-pdf'); ?>" target="_blank">Print NGPA PDF</a><?php endif; ?>
            <?php if ($status === 'draft' && $canManagePpmp): ?>
                <a class="btn btn-primary" href="<?= base_url('procurement/ppmp/' . (int) $ppmp['id'] . '/edit'); ?>">Edit Draft</a>
            <?php endif; ?>
        </div>
    </header>

    <?= $this->include('procurement/ppmp/_show_content'); ?>
</div>
<?= $this->endSection(); ?>

<?= $this->section('javascript'); ?>
<?= $this->include('procurement/ppmp/_form_scripts'); ?>
<script <?= csp_script_nonce() ?>>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof window.initPpmpItemSearch === 'function') {
        window.initPpmpItemSearch(document);
    }
});
</script>
<?= $this->endSection(); ?>
