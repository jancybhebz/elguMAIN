<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?= $this->include('legislative/_nav') ?>

<?php
$isEdit = $measure !== null;
$actionUrl = $isEdit
    ? site_url('sb-legislative/measures/' . $measure['id'] . '/update')
    : site_url('sb-legislative/measures/store');
?>

<div class="modal fade app-form-modal" id="measureFormModal" data-open-on-load="true" tabindex="-1" aria-labelledby="measureFormModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable modal-fullscreen-md-down">
        <div class="modal-content">
            <form method="post" action="<?= $actionUrl ?>" id="measureRichForm">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title" id="measureFormModalLabel">
                        <?= $isEdit ? 'Edit Measure &amp; Save New Version' : 'Draft New Legislative Measure' ?>
                    </h5>
                    <a href="<?= site_url($isEdit ? 'sb-legislative/measures/' . $measure['id'] : 'sb-legislative/measures') ?>" class="btn-close" aria-label="Close"></a>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Measure Type <span class="text-danger">*</span></label>
                            <select name="type" class="form-select" required>
                                <option value="Ordinance" <?= ($measure['type'] ?? '') === 'Ordinance' ? 'selected' : '' ?>>Ordinance</option>
                                <option value="Resolution" <?= ($measure['type'] ?? '') === 'Resolution' ? 'selected' : '' ?>>Resolution</option>
                            </select>
                        </div>

                        <?php if ($isEdit): ?>
                            <div class="col-md-4">
                                <label class="form-label">Version Stage</label>
                                <select name="stage" class="form-select">
                                    <?php foreach (['Draft', 'Committee_Amended', '2nd_Reading', 'Clean_Copy', 'Final'] as $st): ?>
                                        <option value="<?= esc($st) ?>" <?= ($latest['stage'] ?? '') === $st ? 'selected' : '' ?>><?= esc($st) ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Version Remarks</label>
                                <input type="text" name="remarks" class="form-control" placeholder="e.g., Incorporated committee amendments">
                            </div>
                        <?php else: ?>
                            <div class="col-md-4">
                                <label class="form-label">Principal Author / Endorser <span class="text-danger">*</span></label>
                                <select name="principal_user_id" class="form-select" required>
                                    <?php foreach ($users as $u): ?>
                                        <option value="<?= (int) $u['id'] ?>" <?= (int) $u['id'] === (int) ($currentUserId ?? 0) ? 'selected' : '' ?>>
                                            <?= esc($u['fullname']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <label class="form-label">Sponsorship Role</label>
                                <select name="author_role" class="form-select">
                                    <option value="Principal">Principal Author</option>
                                    <option value="Executive_Endorsement">Executive Endorsement</option>
                                </select>
                            </div>
                        <?php endif; ?>

                        <div class="col-12">
                            <label class="form-label">Measure Title <span class="text-danger">*</span></label>
                            <textarea name="title" rows="2" class="form-control" required><?= esc(old('title', $measure['title'] ?? '')) ?></textarea>
                        </div>

                        <div class="col-12 d-flex flex-wrap gap-3">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_appropriation" value="1" id="formApprop" <?= (int) ($measure['is_appropriation'] ?? 0) === 1 ? 'checked' : '' ?>>
                                <label class="form-check-label" for="formApprop">Appropriation (Majority of All Members)</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_penal" value="1" id="formPenal" <?= (int) ($measure['is_penal'] ?? 0) === 1 ? 'checked' : '' ?>>
                                <label class="form-check-label" for="formPenal">Penal (Newspaper Publication)</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_tax" value="1" id="formTax" <?= (int) ($measure['is_tax'] ?? 0) === 1 ? 'checked' : '' ?>>
                                <label class="form-check-label" for="formTax">Tax / Loan (2/3 Supermajority &amp; Publication)</label>
                            </div>
                        </div>

                        <div class="col-12">
                            <label class="form-label">Measure Text (Rich Editor)</label>
                            <div class="btn-toolbar mb-2 gap-1" role="toolbar">
                                <button type="button" class="btn btn-sm btn-outline-secondary" data-cmd="bold"><strong>B</strong></button>
                                <button type="button" class="btn btn-sm btn-outline-secondary" data-cmd="italic"><em>I</em></button>
                                <button type="button" class="btn btn-sm btn-outline-secondary" data-cmd="underline"><u>U</u></button>
                                <button type="button" class="btn btn-sm btn-outline-secondary" data-cmd="insertOrderedList">1. List</button>
                                <button type="button" class="btn btn-sm btn-outline-secondary" data-cmd="insertUnorderedList">&bull; List</button>
                            </div>
                            <div id="richEditorSurface" contenteditable="true" class="form-control" style="min-height: 240px; max-height: 360px; overflow-y: auto;"><?= $latest['body_html'] ?? '<p><strong>WHEREAS,</strong> ...</p><p><strong>NOW, THEREFORE, BE IT ORDAINED</strong> by the Sangguniang Bayan of Paete, Laguna in session assembled:</p><p><strong>SECTION 1.</strong> ...</p>' ?></div>
                            <textarea name="body_html" id="richEditorHidden" class="d-none" required><?= esc($latest['body_html'] ?? '') ?></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <a href="<?= site_url($isEdit ? 'sb-legislative/measures/' . $measure['id'] : 'sb-legislative/measures') ?>" class="btn btn-outline-secondary">Cancel</a>
                    <button type="submit" class="btn btn-primary"><?= $isEdit ? 'Save New Version' : 'Save Draft' ?></button>
                </div>
            </form>
        </div>
    </div>
</div>

<script <?= csp_script_nonce() ?>>
(function () {
    const surface = document.getElementById('richEditorSurface');
    const hidden = document.getElementById('richEditorHidden');
    const form = document.getElementById('measureRichForm');
    if (!surface || !hidden || !form) return;

    document.querySelectorAll('[data-cmd]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.execCommand(this.getAttribute('data-cmd'), false, null);
            surface.focus();
        });
    });

    const sync = function () {
        hidden.value = surface.innerHTML.trim();
    };
    surface.addEventListener('input', sync);
    form.addEventListener('submit', sync);
    sync();
})();
</script>
<?= $this->endSection() ?>
