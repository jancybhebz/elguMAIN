<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<?php
$selectedRoleIds = array_map('intval', (array) (old('inputRoles') ?? ($user['role_ids'] ?? [(int) $user['role']])));
$roleModulesMap = $RoleModules ?? [];
$effectiveModules = [];
foreach ($selectedRoleIds as $rid) {
    foreach (($roleModulesMap[$rid] ?? []) as $modName) {
        $effectiveModules[$modName] = true;
    }
}
$effectiveModuleList = array_keys($effectiveModules);
?>
<div class="page-heading d-flex flex-wrap align-items-start justify-content-between gap-3">
    <div>
        <h1 class="h3 mb-1">User profile</h1>
        <p class="text-muted mb-0"><?= esc($user['fullname']); ?> &middot; <?= esc($user['role_name']); ?></p>
    </div>
    <a class="btn btn-outline-secondary btn-sm" href="<?= base_url('users'); ?>">Back to users &amp; roles</a>
</div>

<form action="<?= base_url('users/profile/' . (int) $user['userID']); ?>" method="post" enctype="multipart/form-data" class="mt-4" id="userProfileForm">
    <?= csrf_field(); ?>
    <div class="row g-4">
        <section class="col-12 col-xl-4" aria-labelledby="profilePhotoHeading">
            <h2 class="h5 mb-3" id="profilePhotoHeading">Profile photo</h2>
            <div class="d-flex align-items-center gap-3">
                <?php if (! empty($user['profile_photo_path'])) : ?>
                    <img src="<?= base_url('users/profile-photo/' . (int) $user['userID']); ?>" alt="Profile photo for <?= esc($user['fullname'], 'attr'); ?>" class="rounded-circle border" width="96" height="96" style="object-fit:cover">
                <?php else : ?>
                    <div class="rounded-circle border bg-light d-flex align-items-center justify-content-center text-secondary fw-semibold" style="width:96px;height:96px" aria-label="No profile photo"><?= esc(mb_strtoupper(mb_substr($user['fullname'], 0, 1))); ?></div>
                <?php endif; ?>
                <div class="flex-grow-1">
                    <label for="profilePhoto" class="form-label">Upload a photo</label>
                    <input class="form-control" id="profilePhoto" name="profilePhoto" type="file" accept="image/jpeg,image/png,image/webp">
                    <div class="form-text">JPEG, PNG, or WebP &middot; up to 2 MB &middot; maximum 3000 &times; 3000 pixels</div>
                </div>
            </div>
        </section>

        <section class="col-12 col-xl-8" aria-labelledby="profileInformationHeading">
            <h2 class="h5 mb-3" id="profileInformationHeading">Account information</h2>
            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <label for="inputFullname" class="form-label">Full name</label>
                    <input class="form-control" type="text" id="inputFullname" name="inputFullname" value="<?= esc(old('inputFullname', $user['fullname']), 'attr'); ?>" maxlength="255" required>
                </div>
                <div class="col-12 col-md-6">
                    <label for="inputUsername" class="form-label">Username / email</label>
                    <input class="form-control" type="email" id="inputUsername" name="inputUsername" value="<?= esc(old('inputUsername', $user['username']), 'attr'); ?>" maxlength="255" required>
                </div>
                <div class="col-12 col-md-6">
                    <label for="inputOffice" class="form-label">Office</label>
                    <select class="form-select" id="inputOffice" name="inputOffice" required>
                        <?php foreach ($Offices as $office) : ?>
                            <option value="<?= (int) $office['id']; ?>" <?= (int) old('inputOffice', $user['office_id']) === (int) $office['id'] ? 'selected' : ''; ?>><?= esc($office['office_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-12 col-md-6">
                    <label for="inputPassword" class="form-label">Set new password <span class="text-muted">(optional)</span></label>
                    <input class="form-control" type="password" id="inputPassword" name="inputPassword" autocomplete="new-password" minlength="12" maxlength="72">
                    <div class="form-text">Leave blank to keep the current password. Use at least 12 characters.</div>
                </div>
                <div class="col-12">
                    <label class="form-label mb-1">Roles &amp; Related Modules</label>
                    <div class="form-text mt-0 mb-2">Select one or more roles for this account. Each role shows its mapped modules.</div>
                    <div class="border rounded p-2" style="max-height: 260px; overflow-y: auto;">
                        <?php foreach ($UserRole as $roleRow) :
                            $rid = (int) $roleRow['id'];
                            $relatedModules = $roleModulesMap[$rid] ?? [];
                        ?>
                            <div class="form-check py-2 px-2 ps-4 border-bottom">
                                <input class="form-check-input profile-role-checkbox ms-0 me-2"
                                    type="checkbox"
                                    id="inputRole_<?= $rid; ?>"
                                    name="inputRoles[]"
                                    value="<?= $rid; ?>"
                                    data-modules="<?= esc((string) json_encode($relatedModules), 'attr'); ?>"
                                    <?= in_array($rid, $selectedRoleIds, true) ? 'checked' : ''; ?>>
                                <label class="form-check-label d-block" for="inputRole_<?= $rid; ?>">
                                    <span class="fw-semibold"><?= esc($roleRow['role_name']); ?></span>
                                    <span class="d-flex flex-wrap gap-1 mt-1">
                                        <?php if ($relatedModules !== []) : ?>
                                            <?php foreach ($relatedModules as $modLabel) : ?>
                                                <span class="badge bg-light text-secondary border fw-normal"><?= esc($modLabel); ?></span>
                                            <?php endforeach; ?>
                                        <?php else : ?>
                                            <span class="text-muted small">No modules mapped</span>
                                        <?php endif; ?>
                                    </span>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="invalid-feedback d-none" id="profileRolesFeedback">Choose at least one role.</div>
                    <div class="bg-light border rounded p-2 mt-2">
                        <div class="small fw-semibold text-muted mb-1">Effective Modules for Selected Role(s)</div>
                        <div class="d-flex flex-wrap gap-1" id="profileEffectiveModulesBadges">
                            <?php if ($effectiveModuleList !== []) : ?>
                                <?php foreach ($effectiveModuleList as $modName) : ?>
                                    <span class="badge bg-white text-dark border"><?= esc($modName); ?></span>
                                <?php endforeach; ?>
                            <?php else : ?>
                                <span class="text-muted small">Selected role(s) have no operational modules mapped yet.</span>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            </div>
            <dl class="row border-top mt-4 pt-3 mb-0 small">
                <dt class="col-sm-3">Account created</dt><dd class="col-sm-9"><?= esc($user['created_at'] ?? ''); ?></dd>
                <dt class="col-sm-3">Last updated</dt><dd class="col-sm-9 mb-0"><?= esc($user['updated_at'] ?? ''); ?></dd>
            </dl>
        </section>
    </div>
    <div class="d-flex justify-content-end gap-2 border-top mt-4 pt-3">
        <a class="btn btn-light" href="<?= base_url('users'); ?>">Cancel</a>
        <button class="btn btn-primary" type="submit" id="saveProfileBtn">
            <span class="spinner-border spinner-border-sm me-1 d-none" role="status" aria-hidden="true"></span>
            <span>Save profile</span>
        </button>
    </div>
</form>
<?= $this->endSection(); ?>

<?= $this->section('javascript'); ?>
<script <?= csp_script_nonce() ?>>
$(function () {
    function refreshProfileModules() {
        const modulesSet = new Set();
        let checkedCount = 0;
        $('.profile-role-checkbox:checked').each(function () {
            checkedCount++;
            try {
                const parsed = JSON.parse(this.getAttribute('data-modules') || '[]');
                if (Array.isArray(parsed)) {
                    parsed.forEach(function (m) {
                        if (m) modulesSet.add(String(m));
                    });
                }
            } catch (e) {}
        });

        const $container = $('#profileEffectiveModulesBadges').empty();
        if (checkedCount === 0) {
            $container.append($('<span>', { class: 'text-muted small', text: 'Select at least one role to preview accessible modules.' }));
            return;
        }
        if (modulesSet.size === 0) {
            $container.append($('<span>', { class: 'text-muted small', text: 'Selected role(s) have no operational modules mapped yet.' }));
            return;
        }
        Array.from(modulesSet).forEach(function (modName) {
            $container.append($('<span>', { class: 'badge bg-white text-dark border', text: modName }));
        });
    }

    $(document).on('change', '.profile-role-checkbox', function () {
        if ($('.profile-role-checkbox:checked').length > 0) {
            $('#profileRolesFeedback').addClass('d-none').removeClass('d-block');
        }
        refreshProfileModules();
    });

    $('#userProfileForm').on('submit', function (e) {
        if ($('.profile-role-checkbox:checked').length === 0) {
            e.preventDefault();
            $('#profileRolesFeedback').removeClass('d-none').addClass('d-block');
            $('.profile-role-checkbox').first().trigger('focus');
            return;
        }
        $('#saveProfileBtn').prop('disabled', true).find('.spinner-border').removeClass('d-none');
    });
});
</script>
<?= $this->endSection(); ?>
