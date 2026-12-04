<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="page-heading">
    <div><h1 class="h3 mb-1">Users &amp; roles</h1><p class="text-muted mb-0">Manage accounts and role access.</p></div>
</div>

<ul class="nav nav-tabs management-tabs" id="usersRolesTabs" role="tablist">
    <li class="nav-item" role="presentation"><button class="nav-link active" id="users-tab" data-bs-toggle="tab" data-bs-target="#users-panel" type="button" role="tab" aria-controls="users-panel" aria-selected="true">Users</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link" id="roles-tab" data-bs-toggle="tab" data-bs-target="#roles-panel" type="button" role="tab" aria-controls="roles-panel" aria-selected="false">Roles</button></li>
</ul>
<div class="tab-content management-content">
<section class="tab-pane fade show active" id="users-panel" role="tabpanel" aria-labelledby="users-tab" tabindex="0">
    <div class="section-heading">
        <h2 id="users-heading" class="h5 mb-0">Users</h2>
        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#userModal" id="addUserButton">Create user</button>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle data-table" id="usersTable" width="100%">
            <thead><tr><th>Name</th><th>Username</th><th>Role</th><th>Office</th><th>Created</th><th class="actions-column">Actions</th></tr></thead>
            <tbody>
                <?php foreach ($Users as $userRow) : ?>
                    <tr>
                        <td><?= esc($userRow['fullname']); ?></td><td><?= esc($userRow['username']); ?></td>
                        <td><?= esc($userRow['role_name']); ?></td><td><?= esc($userRow['office_name'] ?? 'Unassigned'); ?></td><td><?= esc($userRow['created_at']); ?></td>
                        <td class="text-nowrap">
                            <a class="btn btn-outline-secondary btn-sm" href="<?= base_url('users/profile/' . (int) $userRow['userID']); ?>">View profile</a>
                            <button type="button" class="btn btn-outline-primary btn-sm edit-user" data-bs-toggle="modal" data-bs-target="#userModal"
                                data-id="<?= esc($userRow['userID']); ?>" data-fullname="<?= esc($userRow['fullname'], 'attr'); ?>" data-username="<?= esc($userRow['username'], 'attr'); ?>" data-role="<?= esc($userRow['role'], 'attr'); ?>" data-office="<?= esc($userRow['office_id'] ?? '', 'attr'); ?>">Edit</button>
                            <?php if ($userRow['username'] !== session()->get('username')) : ?>
                                <form action="<?= base_url('users/delete-user/' . $userRow['userID']); ?>" method="post" class="d-inline" data-confirm="Delete this user?">
                                    <?= csrf_field(); ?>
                                    <input type="hidden" name="_method" value="DELETE"><button type="submit" class="btn btn-outline-danger btn-sm">Delete</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>

<section class="tab-pane fade" id="roles-panel" role="tabpanel" aria-labelledby="roles-tab" tabindex="0">
    <div class="section-heading">
        <h2 id="roles-heading" class="h5 mb-0">Roles</h2>
        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#roleModal" id="addRoleButton">Create role</button>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle data-table" id="rolesTable" width="100%">
            <thead><tr><th>Role</th><th>Menu access</th><th class="actions-column">Actions</th></tr></thead>
            <tbody>
                <?php foreach ($UserRole as $roleRow) : ?>
                    <tr>
                        <td><?= esc($roleRow['role_name']); ?></td>
                        <td><a href="<?= base_url('users/role-access?role=' . $roleRow['id']); ?>">Manage access</a></td>
                        <td class="text-nowrap">
                            <button type="button" class="btn btn-outline-primary btn-sm edit-role" data-bs-toggle="modal" data-bs-target="#roleModal" data-id="<?= esc($roleRow['id']); ?>" data-role="<?= esc($roleRow['role_name'], 'attr'); ?>">Edit</button>
                            <form action="<?= base_url('users/delete-role/' . $roleRow['id']); ?>" method="post" class="d-inline" data-confirm="Delete this role?">
                                <?= csrf_field(); ?>
                                <input type="hidden" name="_method" value="DELETE"><button type="submit" class="btn btn-outline-danger btn-sm">Delete</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</section>
</div>

<div class="modal fade" id="userModal" tabindex="-1" aria-labelledby="userModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <form action="<?= base_url('users/create-user'); ?>" method="post" id="userForm">
            <?= csrf_field(); ?>
            <div class="modal-header"><h2 class="modal-title fs-5" id="userModalTitle">Create user</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body">
                <input type="hidden" name="userID" id="userID">
                <div class="mb-3"><label for="inputFullname" class="form-label">Full name</label><input class="form-control" type="text" name="inputFullname" id="inputFullname" required></div>
                <div class="mb-3"><label for="inputUsername" class="form-label">Username</label><input class="form-control" type="text" name="inputUsername" id="inputUsername" required></div>
                <div class="mb-3"><label for="inputPassword" class="form-label">Password <span class="text-muted" id="passwordHint"></span></label><input class="form-control" type="password" name="inputPassword" id="inputPassword" autocomplete="new-password"></div>
                <div><label for="inputRole" class="form-label">Role</label><select class="form-select" name="inputRole" id="inputRole" required><option value="">Choose a role</option><?php foreach ($UserRole as $roleRow) : ?><option value="<?= esc($roleRow['id']); ?>"><?= esc($roleRow['role_name']); ?></option><?php endforeach; ?></select></div>
                <div class="mt-3"><label for="inputOffice" class="form-label">Office</label><select class="form-select" name="inputOffice" id="inputOffice" required><option value="">Choose an office</option><?php foreach ($Offices as $office) : ?><option value="<?= esc($office['id']); ?>"><?= esc($office['office_name']); ?></option><?php endforeach; ?></select></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary" id="userSubmit">Create user</button></div>
        </form>
    </div></div>
</div>

<div class="modal fade" id="roleModal" tabindex="-1" aria-labelledby="roleModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <form action="<?= base_url('users/create-role'); ?>" method="post" id="roleForm">
            <?= csrf_field(); ?>
            <div class="modal-header"><h2 class="modal-title fs-5" id="roleModalTitle">Create role</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body"><input type="hidden" name="roleID" id="roleID"><label for="inputRoleName" class="form-label">Role name</label><input class="form-control" type="text" id="inputRoleName" name="inputRoleName" required></div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary" id="roleSubmit">Create role</button></div>
        </form>
    </div></div>
</div>
<?= $this->endSection(); ?>

<?= $this->section('javascript'); ?>
<script <?= csp_script_nonce() ?>>
$(function () {
    $('#addUserButton').on('click', function () {
        $('#userForm').attr('action', '<?= base_url('users/create-user'); ?>')[0].reset();
        $('#userModalTitle').text('Create user'); $('#userSubmit').text('Create user');
        $('#inputUsername').prop('readonly', false); $('#inputPassword').prop('required', true); $('#passwordHint').text(''); $('#inputOffice').val('');
    });
    $('.edit-user').on('click', function () {
        const row = $(this).data();
        $('#userForm').attr('action', '<?= base_url('users/update-user'); ?>');
        $('#userModalTitle').text('Edit user'); $('#userSubmit').text('Save changes');
        $('#userID').val(row.id); $('#inputFullname').val(row.fullname); $('#inputUsername').val(row.username).prop('readonly', true);
        $('#inputPassword').val('').prop('required', false); $('#passwordHint').text('(leave blank to keep current password)'); $('#inputRole').val(row.role); $('#inputOffice').val(row.office);
    });
    $('#addRoleButton').on('click', function () {
        $('#roleForm').attr('action', '<?= base_url('users/create-role'); ?>')[0].reset();
        $('#roleModalTitle').text('Create role'); $('#roleSubmit').text('Create role');
    });
    $('.edit-role').on('click', function () {
        const row = $(this).data();
        $('#roleForm').attr('action', '<?= base_url('users/update-role'); ?>');
        $('#roleModalTitle').text('Edit role'); $('#roleSubmit').text('Save changes');
        $('#roleID').val(row.id); $('#inputRoleName').val(row.role);
    });
});
</script>
<?= $this->endSection(); ?>
