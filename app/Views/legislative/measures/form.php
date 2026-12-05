<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0"><?= esc($title); ?></h1>
    <a href="<?= base_url('legislative/measures'); ?>" class="btn btn-sm btn-outline-secondary">Back to List</a>
</div>

<?= $this->include('legislative/_nav'); ?>

<?php
$isEdit = $measure !== null;
$action = $isEdit ? base_url('legislative/measures/' . $measure['id'] . '/update') : base_url('legislative/measures/store');
$selectedCoAuthors = $isEdit ? (json_decode((string) ($measure['co_authors'] ?? '[]'), true) ?: []) : [];
?>

<form method="post" action="<?= $action; ?>" enctype="multipart/form-data" id="measure-form" class="card shadow-sm">
    <?= csrf_field(); ?>
    <div class="card-body">
        <div class="row g-3 mb-3">
            <div class="col-md-3">
                <label class="form-label">Measure Type</label>
                <select name="type" class="form-select" required>
                    <option value="ORDINANCE" <?= ($measure['type'] ?? old('type')) === 'ORDINANCE' ? 'selected' : ''; ?>>Municipal Ordinance</option>
                    <option value="RESOLUTION" <?= ($measure['type'] ?? old('type')) === 'RESOLUTION' ? 'selected' : ''; ?>>Municipal Resolution</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label">Principal Author / Sponsor</label>
                <select name="author_id" class="form-select" required>
                    <option value="">Select Author</option>
                    <?php foreach ($users as $u): ?>
                        <option value="<?= (int) $u['id']; ?>" <?= (int) ($measure['author_id'] ?? old('author_id')) === (int) $u['id'] ? 'selected' : ''; ?>>
                            <?= esc($u['fullname']); ?> (<?= esc($u['role_name'] ?? 'Staff'); ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-5 d-flex align-items-end gap-4">
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_urgent" value="1" id="is_urgent" <?= ! empty($measure['is_urgent']) ? 'checked' : ''; ?>>
                    <label class="form-check-label" for="is_urgent">Certified Urgent by Mayor (RA 7160)</label>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_appropriation" value="1" id="is_appropriation" <?= ! empty($measure['is_appropriation']) ? 'checked' : ''; ?>>
                    <label class="form-check-label" for="is_appropriation">Appropriation Measure</label>
                </div>
            </div>
        </div>

        <div class="mb-3">
            <label class="form-label">Title</label>
            <textarea name="title" class="form-control" rows="2" required><?= esc((string) ($measure['title'] ?? old('title'))); ?></textarea>
        </div>

        <div class="mb-3">
            <label class="form-label">Co-Authors / Co-Sponsors (Ctrl/Cmd+Click for multiple)</label>
            <select name="co_authors[]" class="form-select" multiple size="4">
                <?php foreach ($users as $u): ?>
                    <option value="<?= (int) $u['id']; ?>" <?= in_array((int) $u['id'], $selectedCoAuthors, true) ? 'selected' : ''; ?>>
                        <?= esc($u['fullname']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="mb-3">
            <label class="form-label" for="measure-content-body">Full Legislative Text (Whereas / Be it Ordained / Resolved)</label>
            <div class="alert alert-warning py-2" id="measure-tiny-error" hidden>The rich text editor could not start. You can continue editing in plain text.</div>
            <textarea name="content_body" id="measure-content-body" class="form-control" rows="14"><?= esc((string) ($measure['content_body'] ?? old('content_body'))); ?></textarea>
        </div>

        <div class="mb-3">
            <label class="form-label">Supporting PDF Attachment (Optional)</label>
            <input type="file" name="attachment" accept="application/pdf" class="form-control">
            <?php if (! empty($measure['attachment_path'])): ?>
                <small class="text-muted">Current file attached: <a href="<?= base_url('legislative/measures/' . $measure['id'] . '/attachment'); ?>">Download PDF</a></small>
            <?php endif; ?>
        </div>
    </div>
    <div class="card-footer d-flex justify-content-end gap-2">
        <a href="<?= base_url('legislative/measures'); ?>" class="btn btn-light">Cancel</a>
        <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Save Changes' : 'Save Draft'; ?></button>
    </div>
</form>

<?= $this->endSection(); ?>

<?= $this->section('javascript'); ?>
<script src="<?= base_url('assets/js/tinymce/tinymce.min.js'); ?>"></script>
<script <?= csp_script_nonce(); ?>>
(() => {
    const target = document.getElementById('measure-content-body');
    const tinyBase = <?= json_encode(base_url('assets/js/tinymce'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
    const errorBanner = document.getElementById('measure-tiny-error');

    if (!target) return;

    if (!window.tinymce) {
        errorBanner?.removeAttribute('hidden');
        return;
    }

    window.tinymce.init({
        target,
        base_url: tinyBase,
        suffix: '.min',
        license_key: 'gpl',
        skin: 'oxide',
        skin_url: tinyBase + '/skins/ui/oxide',
        content_css: tinyBase + '/skins/content/default/content.min.css',
        icons: 'default',
        icons_url: tinyBase + '/icons/default/icons.min.js',
        plugins: 'lists link table code fullscreen autoresize',
        toolbar: 'undo redo | blocks | bold italic underline | alignleft aligncenter alignright alignjustify | bullist numlist | link table | removeformat | fullscreen code',
        menubar: false,
        branding: false,
        promotion: false,
        statusbar: true,
        height: 440,
        resize: true,
        convert_urls: false,
        relative_urls: false
    }).catch(error => {
        console.error(error);
        errorBanner?.removeAttribute('hidden');
    });

    document.getElementById('measure-form')?.addEventListener('submit', () => {
        window.tinymce?.triggerSave();
    });
})();
</script>
<?= $this->endSection(); ?>
