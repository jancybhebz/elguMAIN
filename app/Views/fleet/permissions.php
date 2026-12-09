<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">Motor Pool &amp; Transport</div>
            <h1 class="app-header__title">Fleet Permissions</h1>
        </div>
        <div class="app-header__actions">
            <a class="btn btn-outline-secondary" href="<?= base_url('fleet'); ?>">
                <i data-feather="arrow-left" aria-hidden="true"></i>
                <span>Return to Fleet</span>
            </a>
        </div>
    </header>

    <section class="app-card">
        <div class="app-card__header">
            <div>
                <h2 class="app-card__title">Role Access Control</h2>
                <p class="app-card__subtitle">Select a role to configure allowed Fleet Management actions.</p>
            </div>
        </div>
        <div class="app-card__body">
            <form method="get" action="<?= base_url('fleet/permissions'); ?>" class="row g-2 mb-4">
                <div class="col-md-5 col-lg-4">
                    <label for="fleet-role" class="form-label">Role</label>
                    <select id="fleet-role" name="role" class="form-select" onchange="this.form.submit()">
                        <?php foreach ($roles as $role): ?>
                            <option value="<?= (int) $role['id']; ?>" <?= (int) $role['id'] === $selectedRole ? 'selected' : ''; ?>><?= esc($role['role_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </form>

            <form method="post" action="<?= base_url('fleet/permissions'); ?>">
                <?= csrf_field(); ?>
                <input type="hidden" name="role_id" value="<?= $selectedRole; ?>">
                <div class="border-top pt-3">
                    <div class="row g-2">
                        <?php foreach ($permissions as $permission): ?>
                            <div class="col-md-6 col-xl-4">
                                <div class="form-check p-2 border rounded bg-light-subtle">
                                    <input class="form-check-input ms-0 me-2" type="checkbox" name="permissions[]" value="<?= (int) $permission['id']; ?>" id="p<?= (int) $permission['id']; ?>" <?= in_array($permission['id'], $assigned) ? 'checked' : ''; ?>>
                                    <label class="form-check-label" for="p<?= (int) $permission['id']; ?>"><?= esc($permission['permission_label']); ?></label>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
                <div class="mt-4">
                    <button class="btn btn-primary" type="submit">
                        <i data-feather="save" aria-hidden="true"></i>
                        <span>Save permissions</span>
                    </button>
                </div>
            </form>
        </div>
    </section>
</div>
<?= $this->endSection(); ?>
