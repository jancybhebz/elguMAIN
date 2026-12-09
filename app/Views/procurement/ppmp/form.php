<?php $this->extend('layouts/main'); ?>

<?= $this->section('styles'); ?>
<style>
.ppmp-submodal {
    z-index: 1065;
}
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
