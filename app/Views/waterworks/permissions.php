<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">Waterworks Configuration</div>
            <h1 class="app-header__title">Waterworks permissions</h1>
        </div>
    </header>

    <?= $this->include('waterworks/_nav'); ?>

    <section class="app-card">
        <div class="app-card__header">
            <div>
                <h2 class="app-card__title">Role Access Control</h2>
                <p class="app-card__subtitle">Choose a role to configure allowed Waterworks actions.</p>
            </div>
        </div>
        <div class="app-card__body">
            <form method="get" class="row g-2 mb-4">
                <div class="col-md-5 col-lg-4">
                    <label class="form-label" for="role">Role</label>
                    <select class="form-select" id="role" name="role" onchange="this.form.submit()">
                        <option value="">Choose a role</option>
                        <?php foreach ($roles as $role): ?>
                            <option value="<?= (int) $role['id']; ?>" <?= $selectedRole === (int) $role['id'] ? 'selected' : ''; ?>><?= esc($role['role_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </form>
            <?php if ($selectedRole > 0): $grantedIds = array_map('intval', array_column($grants, 'permission_id')); ?>
                <form method="post" action="<?= base_url('waterworks/permissions'); ?>">
                    <?= csrf_field(); ?>
                    <input type="hidden" name="role_id" value="<?= $selectedRole; ?>">
                    <fieldset class="border-top pt-3">
                        <legend class="h6 mb-3">Allowed actions</legend>
                        <div class="row g-2">
                            <?php foreach ($permissions as $permission): ?>
                                <div class="col-md-6 col-xl-4">
                                    <div class="form-check p-2 border rounded bg-light-subtle">
                                        <input class="form-check-input ms-0 me-2" type="checkbox" name="permissions[]" id="permission-<?= (int) $permission['id']; ?>" value="<?= (int) $permission['id']; ?>" <?= in_array((int) $permission['id'], $grantedIds, true) ? 'checked' : ''; ?>>
                                        <label class="form-check-label" for="permission-<?= (int) $permission['id']; ?>"><?= esc($permission['description']); ?></label>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </fieldset>
                    <button class="btn btn-primary mt-4" type="submit">
                        <i data-feather="save" aria-hidden="true"></i>
                        <span>Save permissions</span>
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </section>
</div>
<?= $this->endSection(); ?>
