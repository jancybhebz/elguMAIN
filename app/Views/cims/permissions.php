<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">CIMS · Administration</div>
            <h1 class="app-header__title">Role Permissions</h1>
        </div>
    </header>

    <?php foreach ($roles as $role) : ?>
        <section class="app-card">
            <div class="app-card__header">
                <h2 class="app-card__title"><?= esc($role['role_name']); ?></h2>
                <?php if ((int) $role['id'] === 1) : ?>
                    <span class="badge text-bg-light border">System administrator permissions are fixed</span>
                <?php endif; ?>
            </div>
            <div class="app-card__body">
                <form method="post" action="<?= base_url('cims/permissions'); ?>">
                    <?= csrf_field(); ?>
                    <input type="hidden" name="role_id" value="<?= esc($role['id'], 'attr'); ?>">
                    <div class="row g-2">
                        <?php foreach ($permissions as $permission) : ?>
                            <div class="col-12 col-md-6 col-xl-4">
                                <div class="form-check p-2 border rounded bg-light-subtle">
                                    <input class="form-check-input ms-0 me-2" type="checkbox" id="role-<?= esc($role['id'], 'attr'); ?>-permission-<?= esc($permission['id'], 'attr'); ?>" name="permission_ids[]" value="<?= esc($permission['id'], 'attr'); ?>" <?= in_array((int) $permission['id'], $rolePermissions[(int) $role['id']] ?? [], true) ? 'checked' : ''; ?> <?= (int) $role['id'] === 1 ? 'disabled' : ''; ?>>
                                    <label class="form-check-label" for="role-<?= esc($role['id'], 'attr'); ?>-permission-<?= esc($permission['id'], 'attr'); ?>">
                                        <span class="d-block fw-semibold small"><?= esc($permission['permission_code']); ?></span>
                                        <small class="text-secondary"><?= esc($permission['description']); ?></small>
                                    </label>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <?php if ((int) $role['id'] !== 1) : ?>
                        <div class="mt-3">
                            <button class="btn btn-outline-primary" type="submit">
                                <i data-feather="save" aria-hidden="true"></i><span>Save permissions</span>
                            </button>
                        </div>
                    <?php endif; ?>
                </form>
            </div>
        </section>
    <?php endforeach; ?>
</div>
<?= $this->endSection(); ?>
