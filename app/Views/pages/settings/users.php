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
            <thead><tr><th>Name</th><th>Username</th><th>Roles</th><th>Office</th><th>Created</th><th class="actions-column">Actions</th></tr></thead>
            <tbody>
                <?php foreach ($Users as $userRow) :
                    $userRoleIds = array_values(array_map('intval', $userRow['role_ids'] ?? [(int) ($userRow['role'] ?? 0)]));
                    $userRoleNames = $userRow['role_names'] ?? ($userRow['role_name'] ?? '');
                ?>
                    <tr>
                        <td><?= esc($userRow['fullname']); ?><?php if (! empty($userRow['emp_number'])) : ?><div class="small text-muted">HR Employee: <?= esc($userRow['emp_number']); ?></div><?php endif; ?></td><td><?= esc($userRow['username']); ?></td>
                        <td><?= esc($userRoleNames); ?></td><td><?= esc($userRow['office_name'] ?? 'Unassigned'); ?></td><td><?= esc($userRow['created_at']); ?></td>
                        <td class="text-nowrap">
                            <a class="btn btn-outline-secondary btn-sm" href="<?= base_url('users/profile/' . (int) $userRow['userID']); ?>">View profile</a>
                            <button type="button" class="btn btn-outline-primary btn-sm edit-user" data-bs-toggle="modal" data-bs-target="#userModal"
                                data-id="<?= esc($userRow['userID']); ?>" data-fullname="<?= esc($userRow['fullname'], 'attr'); ?>" data-emp-number="<?= esc($userRow['emp_number'] ?? '', 'attr'); ?>" data-username="<?= esc($userRow['username'], 'attr'); ?>" data-role="<?= esc($userRow['role'], 'attr'); ?>" data-roles="<?= esc(json_encode($userRoleIds), 'attr'); ?>" data-office="<?= esc($userRow['office_id'] ?? '', 'attr'); ?>">Edit</button>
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
            <thead><tr><th>Role</th><th>Menu access</th><th>Modules</th><th class="actions-column">Actions</th></tr></thead>
            <tbody>
                <?php foreach ($UserRole as $roleRow) : ?>
                    <tr>
                        <td><?= esc($roleRow['role_name']); ?></td>
                        <td><a href="<?= base_url('users/role-access?role=' . $roleRow['id']); ?>">Manage access</a></td>
                        <td>
                            <?php $roleModules = $RoleModules[(int) $roleRow['id']] ?? []; ?>
                            <?php if ($roleModules !== []) : ?>
                                <div class="d-flex flex-wrap gap-1 mb-1">
                                    <?php foreach ($roleModules as $moduleLabel) : ?>
                                        <span class="badge bg-light text-dark border"><?= esc($moduleLabel); ?></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php else : ?>
                                <span class="text-muted">None assigned</span>
                            <?php endif; ?>
                            <div><a href="<?= base_url('users/role-access?role=' . $roleRow['id'] . '#module-permissions'); ?>">Manage modules</a></div>
                        </td>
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
                <input type="hidden" name="inputEmpNumber" id="inputEmpNumber">
                <div class="mb-3 position-relative">
                    <label for="inputFullname" class="form-label">Full name</label>
                    <input class="form-control" type="text" name="inputFullname" id="inputFullname" autocomplete="off" placeholder="Type a name to search HR System employees..." aria-controls="hrEmployeeResults" required>
                    <div class="list-group mt-1 shadow-sm" id="hrEmployeeResults" role="listbox" aria-label="Matching HR System employees" style="max-height: 200px; overflow-y: auto;" hidden></div>
                    <div class="form-text d-flex align-items-center justify-content-between gap-2" id="linkedEmployeeStatus">
                        <span id="linkedEmployeeText">Type to search and attach an HR System employee (optional).</span>
                        <button type="button" class="btn btn-link btn-sm p-0 d-none" id="clearLinkedEmployee">Clear</button>
                    </div>
                </div>
                <div class="mb-3"><label for="inputUsername" class="form-label">Username</label><input class="form-control" type="text" name="inputUsername" id="inputUsername" required></div>
                <div class="mb-3"><label for="inputPassword" class="form-label">Password <span class="text-muted" id="passwordHint"></span></label><input class="form-control" type="password" name="inputPassword" id="inputPassword" autocomplete="new-password"></div>
                <div>
                    <label class="form-label">Roles</label>
                    <div class="border rounded p-2" id="inputRolesGroup" style="max-height: 180px; overflow-y: auto;">
                        <?php foreach ($UserRole as $roleRow) : ?>
                            <div class="form-check">
                                <input class="form-check-input user-role-checkbox" type="checkbox" name="inputRoles[]" value="<?= esc($roleRow['id'], 'attr'); ?>" id="inputRole_<?= esc($roleRow['id'], 'attr'); ?>">
                                <label class="form-check-label" for="inputRole_<?= esc($roleRow['id'], 'attr'); ?>"><?= esc($roleRow['role_name']); ?></label>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    <div class="form-text">Select one or more roles for this account.</div>
                    <div class="invalid-feedback d-none" id="rolesFeedback">Choose at least one role.</div>
                </div>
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
    const hrEmployees = <?= json_encode($HrEmployees ?? [], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>;
    const $fullname = $('#inputFullname');
    const $empNumber = $('#inputEmpNumber');
    const $results = $('#hrEmployeeResults');
    const $linkedText = $('#linkedEmployeeText');
    const $clearLinked = $('#clearLinkedEmployee');

    function setLinkedEmployee(empNumber, name) {
        const cleanEmp = String(empNumber || '').trim();
        $empNumber.val(cleanEmp);
        if (cleanEmp !== '') {
            $fullname.data('linkedName', name || '');
            $linkedText.text('Attached HR Employee: ' + cleanEmp);
            $clearLinked.removeClass('d-none');
        } else {
            $fullname.removeData('linkedName');
            $linkedText.text('Type to search and attach an HR System employee (optional).');
            $clearLinked.addClass('d-none');
        }
    }

    function hideEmployeeResults() {
        $results.attr('hidden', true).empty();
    }

    function renderEmployeeResults(query) {
        const term = String(query || '').trim().toLowerCase();
        if (term === '' || !Array.isArray(hrEmployees) || hrEmployees.length === 0) {
            hideEmployeeResults();
            return;
        }
        const matches = hrEmployees.filter(function (emp) {
            const haystack = [emp.name, emp.empNumber, emp.position, emp.department].join(' ').toLowerCase();
            return haystack.includes(term);
        }).slice(0, 15);

        $results.empty();
        if (matches.length === 0) {
            hideEmployeeResults();
            return;
        }
        matches.forEach(function (emp) {
            const $item = $('<button>', {
                type: 'button',
                class: 'list-group-item list-group-item-action py-2 px-3 text-start',
                role: 'option'
            });
            $item.append($('<div>', { class: 'fw-semibold small', text: emp.name }));
            const meta = [emp.empNumber, emp.position, emp.department].filter(Boolean).join(' · ');
            if (meta !== '') {
                $item.append($('<div>', { class: 'text-muted small', text: meta }));
            }
            $item.on('mousedown', function (e) {
                e.preventDefault();
                $fullname.val(emp.name);
                setLinkedEmployee(emp.empNumber, emp.name);
                hideEmployeeResults();
            });
            $results.append($item);
        });
        $results.removeAttr('hidden');
    }

    $fullname.on('input', function () {
        const val = $(this).val();
        const linkedName = $(this).data('linkedName');
        if ($empNumber.val() !== '' && linkedName && val !== linkedName) {
            setLinkedEmployee('', '');
        }
        renderEmployeeResults(val);
    });
    $fullname.on('focus', function () {
        if ($(this).val().trim() !== '' && $empNumber.val() === '') {
            renderEmployeeResults($(this).val());
        }
    });
    $fullname.on('blur', function () {
        setTimeout(hideEmployeeResults, 150);
    });
    $clearLinked.on('click', function () {
        setLinkedEmployee('', '');
        $fullname.trigger('focus');
    });

    $('#addUserButton').on('click', function () {
        $('#userForm').attr('action', '<?= base_url('users/create-user'); ?>')[0].reset();
        $('#userModalTitle').text('Create user'); $('#userSubmit').text('Create user');
        $('#inputUsername').prop('readonly', false); $('#inputPassword').prop('required', true); $('#passwordHint').text(''); $('#inputOffice').val('');
        setLinkedEmployee('', '');
        hideEmployeeResults();
        $('.user-role-checkbox').prop('checked', false);
        $('#rolesFeedback').addClass('d-none').removeClass('d-block');
    });
    $('.edit-user').on('click', function () {
        const row = $(this).data();
        const roleIds = Array.isArray(row.roles) ? row.roles.map(Number) : (row.role ? [Number(row.role)] : []);
        $('#userForm').attr('action', '<?= base_url('users/update-user'); ?>');
        $('#userModalTitle').text('Edit user'); $('#userSubmit').text('Save changes');
        $('#userID').val(row.id); $('#inputFullname').val(row.fullname); $('#inputUsername').val(row.username).prop('readonly', true);
        $('#inputPassword').val('').prop('required', false); $('#passwordHint').text('(leave blank to keep current password)'); $('#inputOffice').val(row.office);
        setLinkedEmployee(row.empNumber || '', row.fullname || '');
        hideEmployeeResults();
        $('.user-role-checkbox').each(function () {
            $(this).prop('checked', roleIds.includes(Number(this.value)));
        });
        $('#rolesFeedback').addClass('d-none').removeClass('d-block');
    });
    $('#userForm').on('submit', function (event) {
        if ($('.user-role-checkbox:checked').length === 0) {
            event.preventDefault();
            $('#rolesFeedback').removeClass('d-none').addClass('d-block');
            $('.user-role-checkbox').first().trigger('focus');
        } else {
            $('#rolesFeedback').addClass('d-none').removeClass('d-block');
        }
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
