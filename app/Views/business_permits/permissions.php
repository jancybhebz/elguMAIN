<?= $this->extend('layouts/main'); ?>

<?= $this->section('styles'); ?>
<link href="<?= base_url('assets/css/business-permits.css'); ?>" rel="stylesheet">
<?= $this->endSection(); ?>

<?= $this->section('content'); ?>
<div class="bp-page">
    <header class="bp-header">
        <div>
            <div class="bp-eyebrow">Business Permit Office</div>
            <h1 class="bp-header__title">Role access</h1>
            <p class="bp-header__subtitle">Choose the Business Permits actions available to each application role.</p>
        </div>
    </header>

    <?= $this->include('business_permits/_nav'); ?>

    <div class="d-flex flex-column gap-3">
        <?php foreach ($roles as $role): ?>
            <form method="post" action="<?= base_url('business-permits/permissions'); ?>" class="bp-card">
                <?= csrf_field(); ?>
                <input type="hidden" name="role_id" value="<?= (int) $role['id']; ?>">
                <div class="bp-card__header">
                    <h2 class="bp-card__title"><?= esc($role['role_name']); ?></h2>
                    <button type="submit" class="btn btn-sm btn-primary">Save access</button>
                </div>
                <div class="bp-card__body">
                    <div class="row g-2">
                        <?php foreach ($permissions as $permission): ?>
                            <?php $checked = in_array($permission['permission_code'], $roleGrants[(int) $role['id']] ?? [], true); ?>
                            <div class="col-sm-6 col-lg-4">
                                <label class="bp-permission-item">
                                    <input
                                        class="form-check-input"
                                        type="checkbox"
                                        name="permissions[]"
                                        value="<?= esc($permission['permission_code'], 'attr'); ?>"
                                        <?= $checked ? 'checked' : ''; ?>
                                    >
                                    <span class="form-check-label small"><?= esc($permission['description']); ?></span>
                                </label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </form>
        <?php endforeach; ?>
    </div>
</div>
<?= $this->endSection(); ?>
