<?php $this->extend('layouts/main'); ?>

<?= $this->section('content'); ?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">Role-Based Access Control</div>
            <h1 class="app-header__title">Social Welfare Permissions</h1>
        </div>
    </header>

    <form method="post" action="<?= base_url('social-welfare/permissions'); ?>" class="card shadow-sm">
        <?= csrf_field(); ?>
        <div class="card-body table-responsive">
            <table class="table table-bordered table-sm align-middle">
                <thead class="table-light">
                    <tr>
                        <th>Permission</th>
                        <?php foreach ($roles as $role): ?>
                            <th class="text-center"><?= esc($role['role']); ?></th>
                        <?php endforeach; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($permissions as $perm): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= esc($perm['permission_label']); ?></div>
                                <div class="small text-muted"><?= esc($perm['permission_code']); ?></div>
                            </td>
                            <?php foreach ($roles as $role): ?>
                                <?php $checked = ! empty($grants[(int) $role['id']][(int) $perm['id']]); ?>
                                <td class="text-center">
                                    <input class="form-check-input" type="checkbox"
                                        name="grants[<?= (int) $role['id']; ?>][]"
                                        value="<?= (int) $perm['id']; ?>"
                                        <?= $checked ? 'checked' : ''; ?>>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <div class="card-footer text-end">
            <button type="submit" class="btn btn-primary">Save Permissions</button>
        </div>
    </form>
</div>
<?= $this->endSection(); ?>
