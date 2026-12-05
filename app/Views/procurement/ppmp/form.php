<?php $this->extend('layouts/main'); ?>

<?= $this->section('styles'); ?>
<style>
.ppmp-repeater-table th { font-size: .78rem; white-space: nowrap; vertical-align: middle; }
.ppmp-repeater-table td { min-width: 130px; vertical-align: top; }
.ppmp-repeater-table td.col-desc { min-width: 240px; }
.ppmp-repeater-table td.col-sm { min-width: 95px; }
</style>
<?= $this->endSection(); ?>

<?= $this->section('content'); ?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">RA 12009 (NGPA) &bull; GPPB Res. No. 03-2025</div>
            <h1 class="app-header__title"><?= esc($title ?? 'PPMP Form'); ?></h1>
        </div>
        <div class="app-header__actions">
            <a class="btn btn-outline-secondary" href="<?= base_url('procurement/ppmp'); ?>">Back to List</a>
        </div>
    </header>

    <?= $this->include('procurement/ppmp/_form_fields'); ?>
</div>

<?= $this->include('procurement/ppmp/_form_submodals'); ?>
<?= $this->endSection(); ?>

<?= $this->section('javascript'); ?>
<?= $this->include('procurement/ppmp/_form_scripts'); ?>
<script <?= csp_script_nonce() ?>>
document.addEventListener('DOMContentLoaded', function () {
    if (typeof window.initPpmpForm === 'function') {
        window.initPpmpForm();
    }
});
</script>
<?= $this->endSection(); ?>
