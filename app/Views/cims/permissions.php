<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="container-fluid px-3 px-md-4 py-3">
    <div class="mb-3"><div class="text-uppercase small text-secondary">CIMS · Administration</div><h1 class="h3 mb-0">Role Permissions</h1></div>
    <?php foreach ($roles as $role) : ?><section class="border-top py-3"><div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2"><h2 class="h5 mb-0"><?= esc($role['role_name']); ?></h2><?php if ((int) $role['id'] === 1) : ?><span class="text-secondary small">System administrator permissions are fixed.</span><?php endif; ?></div>
        <form method="post" action="<?= base_url('cims/permissions'); ?>"><?= csrf_field(); ?><input type="hidden" name="role_id" value="<?= esc($role['id'], 'attr'); ?>"><div class="row g-2">
            <?php foreach ($permissions as $permission) : ?><div class="col-12 col-md-6 col-xl-4"><div class="form-check"><input class="form-check-input" type="checkbox" id="role-<?= esc($role['id'], 'attr'); ?>-permission-<?= esc($permission['id'], 'attr'); ?>" name="permission_ids[]" value="<?= esc($permission['id'], 'attr'); ?>" <?= in_array((int) $permission['id'], $rolePermissions[(int) $role['id']] ?? [], true) ? 'checked' : ''; ?> <?= (int) $role['id'] === 1 ? 'disabled' : ''; ?>><label class="form-check-label" for="role-<?= esc($role['id'], 'attr'); ?>-permission-<?= esc($permission['id'], 'attr'); ?>"><span class="d-block"><?= esc($permission['permission_code']); ?></span><small class="text-secondary"><?= esc($permission['description']); ?></small></label></div></div><?php endforeach; ?>
        </div><?php if ((int) $role['id'] !== 1) : ?><div class="mt-3"><button class="btn btn-outline-primary" type="submit">Save permissions</button></div><?php endif; ?></form>
    </section><?php endforeach; ?>
</div>
<?= $this->endSection(); ?>
