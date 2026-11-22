<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="page-heading">
    <div><h1 class="h3 mb-1">System Preferences</h1></div>
</div>

<form action="<?= base_url('system-preferences/save'); ?>" method="post" enctype="multipart/form-data" class="mt-4" style="max-width:760px">
    <?= csrf_field(); ?>
    <div class="mb-3">
        <label for="applicationName" class="form-label">Application name</label>
        <input class="form-control" type="text" id="applicationName" name="applicationName" maxlength="150" value="<?= esc(old('applicationName', $SystemPreferences['application_name'])); ?>" required>
    </div>
    <div class="mb-3">
        <label for="versionNumber" class="form-label">Version number</label>
        <input class="form-control" type="text" id="versionNumber" name="versionNumber" maxlength="30" value="<?= esc(old('versionNumber', $SystemPreferences['version_number'])); ?>" required>
    </div>
    <div class="mb-3">
        <label for="applicationLogo" class="form-label">Application logo</label>
        <input class="form-control" type="file" id="applicationLogo" name="applicationLogo" accept="image/png,image/jpeg,image/gif,image/webp">
        <div class="form-text">PNG, JPEG, GIF, or WebP; maximum 2 MB. A favicon is generated automatically.</div>
        <?php if (! empty($SystemPreferences['logo_path'])) : ?>
            <div class="mt-3"><img src="<?= esc(base_url($SystemPreferences['logo_path']), 'attr'); ?>" alt="Current application logo" style="max-width:240px;max-height:96px;object-fit:contain"></div>
        <?php endif; ?>
    </div>
    <div class="mb-4">
        <label for="footerText" class="form-label">Footer text</label>
        <input class="form-control" type="text" id="footerText" name="footerText" maxlength="500" value="<?= esc(old('footerText', $SystemPreferences['footer_text'])); ?>">
    </div>
    <button type="submit" class="btn btn-primary">Save preferences</button>
</form>
<?= $this->endSection(); ?>
