<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="mb-3"><a href="<?= base_url('hr-system'); ?>">HR System</a></div>
<h1 class="h3 mb-3">HR System permissions</h1>
<form method="post" action="<?= base_url('hr-system/permissions'); ?>">
    <?= csrf_field(); ?>
    <div class="mb-3"><label for="role-id" class="form-label">Role</label><select class="form-select" id="role-id" name="role_id" required><?php foreach ($roles as $role) : ?><option value="<?= (int) $role['id']; ?>"><?= esc($role['role_name']); ?></option><?php endforeach; ?></select></div>
    <fieldset class="mb-3"><legend class="h6">Access</legend><div class="row g-2"><?php foreach ($permissions as $permission) : ?><div class="col-md-6"><label class="form-check"><input class="form-check-input" type="checkbox" name="permission_ids[]" value="<?= (int) $permission['id']; ?>"><span class="form-check-label"><?= esc($permission['permission_label']); ?></span></label></div><?php endforeach; ?></div></fieldset>
    <button class="btn btn-primary" type="submit">Save permissions</button>
</form>
<script <?= csp_script_nonce() ?>>
    const roleGrants = <?= json_encode($grants, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP); ?>;
    const roleSelect = document.getElementById('role-id');
    function showRolePermissions() {
        const selected = new Set(roleGrants[roleSelect.value] || []);
        document.querySelectorAll('input[name="permission_ids[]"]').forEach((input) => { input.checked = selected.has(Number(input.value)); });
    }
    roleSelect.addEventListener('change', showRolePermissions);
    showRolePermissions();
</script>
<?= $this->endSection(); ?>
