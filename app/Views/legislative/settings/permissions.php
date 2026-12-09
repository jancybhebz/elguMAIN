<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<h1 class="h3 mb-3"><?= esc($title); ?></h1>
<?= $this->include('legislative/_nav'); ?>

<form method="post" action="<?= base_url('legislative/permissions/save'); ?>" class="card shadow-sm">
    <?= csrf_field(); ?>
    <div class="card-body table-responsive">
        <table class="table table-sm table-bordered align-middle">
            <thead>
                <tr>
                    <th>Permission</th>
                    <?php foreach ($roles as $role): ?>
                        <th class="text-center"><?= esc($role['role_name']); ?></th>
                    <?php endforeach; ?>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($permissions as $perm): ?>
                <tr>
                    <td>
                        <div class="fw-semibold small"><?= esc($perm['permission_label']); ?></div>
                        <div class="text-muted" style="font-size: 0.75rem;"><?= esc($perm['permission_code']); ?></div>
                    </td>
                    <?php foreach ($roles as $role): ?>
                        <?php $checked = in_array((int) $perm['id'], $grantMap[(int) $role['id']] ?? [], true); ?>
                        <td class="text-center">
                            <input type="checkbox" name="grants[<?= (int) $role['id']; ?>][]" value="<?= (int) $perm['id']; ?>" <?= $checked ? 'checked' : ''; ?>>
                        </td>
                    <?php endforeach; ?>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <div class="card-footer text-end">
        <button type="submit" class="btn btn-primary">Save Role Permissions</button>
    </div>
</form>
<?= $this->endSection(); ?>
