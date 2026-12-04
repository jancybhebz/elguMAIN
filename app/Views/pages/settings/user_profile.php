<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="page-heading d-flex flex-wrap align-items-start justify-content-between gap-3">
    <div><h1 class="h3 mb-1">User profile</h1><p class="text-muted mb-0"><?= esc($user['fullname']); ?> · <?= esc($user['role_name']); ?></p></div>
    <a class="btn btn-outline-secondary btn-sm" href="<?= base_url('users'); ?>">Back to users &amp; roles</a>
</div>

<form action="<?= base_url('users/profile/' . (int) $user['userID']); ?>" method="post" enctype="multipart/form-data" class="mt-4">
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
                    <div class="form-text">JPEG, PNG, or WebP · up to 2 MB · maximum 3000 × 3000 pixels</div>
                </div>
            </div>
        </section>

        <section class="col-12 col-xl-8" aria-labelledby="profileInformationHeading">
            <h2 class="h5 mb-3" id="profileInformationHeading">Account information</h2>
            <div class="row g-3">
                <div class="col-12 col-md-6"><label for="inputFullname" class="form-label">Full name</label><input class="form-control" type="text" id="inputFullname" name="inputFullname" value="<?= esc(old('inputFullname', $user['fullname']), 'attr'); ?>" maxlength="255" required></div>
                <div class="col-12 col-md-6"><label for="inputUsername" class="form-label">Username / email</label><input class="form-control" type="email" id="inputUsername" name="inputUsername" value="<?= esc(old('inputUsername', $user['username']), 'attr'); ?>" maxlength="255" required></div>
                <?php $selectedRoleIds = array_map('intval', (array) (old('inputRoles') ?? ($user['role_ids'] ?? [(int) $user['role']]))); ?>
                <div class="col-12 col-md-6">
                    <label class="form-label">Roles</label>
                    <div class="border rounded p-2" style="max-height: 180px; overflow-y: auto;">
                        <?php foreach ($UserRole as $roleRow) : ?>
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="inputRole_<?= (int) $roleRow['id']; ?>" name="inputRoles[]" value="<?= (int) $roleRow['id']; ?>" <?= in_array((int) $roleRow['id'], $selectedRoleIds, true) ? 'checked' : ''; ?>>
                                <label class="form-check-label" for="inputRole_<?= (int) $roleRow['id']; ?>"><?= esc($roleRow['role_name']); ?></label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="form-text">Select one or more roles for this account.</div>
                </div>
                <div class="col-12 col-md-6"><label for="inputOffice" class="form-label">Office</label><select class="form-select" id="inputOffice" name="inputOffice" required><?php foreach ($Offices as $office) : ?><option value="<?= (int) $office['id']; ?>" <?= (int) old('inputOffice', $user['office_id']) === (int) $office['id'] ? 'selected' : ''; ?>><?= esc($office['office_name']); ?></option><?php endforeach; ?></select></div>
                <div class="col-12"><label for="inputPassword" class="form-label">Set new password <span class="text-muted">(optional)</span></label><input class="form-control" type="password" id="inputPassword" name="inputPassword" autocomplete="new-password" minlength="12" maxlength="72"><div class="form-text">Leave blank to keep the current password. Use at least 12 characters.</div></div>
            </div>
            <dl class="row border-top mt-4 pt-3 mb-0 small">
                <dt class="col-sm-3">Account created</dt><dd class="col-sm-9"><?= esc($user['created_at'] ?? ''); ?></dd>
                <dt class="col-sm-3">Last updated</dt><dd class="col-sm-9 mb-0"><?= esc($user['updated_at'] ?? ''); ?></dd>
            </dl>
        </section>
    </div>
    <div class="d-flex justify-content-end gap-2 border-top mt-4 pt-3">
        <a class="btn btn-light" href="<?= base_url('users'); ?>">Cancel</a>
        <button class="btn btn-primary" type="submit">Save profile</button>
    </div>
</form>
<?= $this->endSection(); ?>
