<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="page-heading">
    <div><h1 class="h3 mb-1">Users &amp; roles</h1><p class="text-muted mb-0">Manage accounts, multiple role assignments, and unified module &amp; menu access.</p></div>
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
                        <td><?= esc($userRow['fullname']); ?><?php if (! empty($userRow['emp_number'])) : ?><div class="small text-muted">HR Employee: <?= esc($userRow['emp_number']); ?></div><?php endif; ?></td>
                        <td><?= esc($userRow['username']); ?></td>
                        <td><?= esc($userRoleNames); ?></td>
                        <td><?= esc($userRow['office_name'] ?? 'Unassigned'); ?></td>
                        <td><?= esc($userRow['created_at']); ?></td>
                        <td class="text-nowrap">
                            <a class="btn btn-outline-secondary btn-sm" href="<?= base_url('users/profile/' . (int) $userRow['userID']); ?>">View profile</a>
                            <button type="button" class="btn btn-outline-primary btn-sm edit-user" data-bs-toggle="modal" data-bs-target="#userModal"
                                data-id="<?= esc((string) $userRow['userID'], 'attr'); ?>"
                                data-fullname="<?= esc($userRow['fullname'], 'attr'); ?>"
                                data-emp-number="<?= esc($userRow['emp_number'] ?? '', 'attr'); ?>"
                                data-username="<?= esc($userRow['username'], 'attr'); ?>"
                                data-role="<?= esc((string) $userRow['role'], 'attr'); ?>"
                                data-roles="<?= esc((string) json_encode($userRoleIds), 'attr'); ?>"
                                data-office="<?= esc((string) ($userRow['office_id'] ?? ''), 'attr'); ?>">Edit</button>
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
            <thead><tr><th>Role</th><th>Mapped Modules</th><th class="actions-column">Actions</th></tr></thead>
            <tbody>
                <?php foreach ($UserRole as $roleRow) : ?>
                    <tr>
                        <td class="fw-medium"><?= esc($roleRow['role_name']); ?></td>
                        <td>
                            <?php $roleModules = $RoleModules[(int) $roleRow['id']] ?? []; ?>
                            <?php if ($roleModules !== []) : ?>
                                <div class="d-flex flex-wrap gap-1">
                                    <?php foreach ($roleModules as $moduleLabel) : ?>
                                        <span class="badge bg-light text-dark border"><?= esc($moduleLabel); ?></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php else : ?>
                                <span class="text-muted">None assigned</span>
                            <?php endif; ?>
                        </td>
                        <td class="text-nowrap">
                            <a class="btn btn-outline-secondary btn-sm" href="<?= base_url('users/role-access?role=' . (int) $roleRow['id']); ?>">Role access</a>
                            <button type="button" class="btn btn-outline-primary btn-sm edit-role" data-bs-toggle="modal" data-bs-target="#roleModal" data-id="<?= esc((string) $roleRow['id'], 'attr'); ?>" data-role="<?= esc($roleRow['role_name'], 'attr'); ?>">Edit</button>
                            <?php if ((int) $roleRow['id'] !== 1) : ?>
                                <form action="<?= base_url('users/delete-role/' . $roleRow['id']); ?>" method="post" class="d-inline" data-confirm="Delete this role?">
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
</div>

<div class="modal fade app-form-modal" id="userModal" tabindex="-1" aria-labelledby="userModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-md-down">
        <div class="modal-content">
            <form action="<?= base_url('users/create-user'); ?>" method="post" id="userForm">
                <?= csrf_field(); ?>
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="userModalTitle">Create user</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="userID" id="userID">
                    <input type="hidden" name="inputEmpNumber" id="inputEmpNumber">
                    <div class="row g-3">
                        <div class="col-12 position-relative">
                            <label for="inputFullname" class="form-label">Full name</label>
                            <input class="form-control" type="text" name="inputFullname" id="inputFullname" autocomplete="off" placeholder="Type a name to search HR System employees..." aria-controls="hrEmployeeResults" required>
                            <div class="list-group mt-1 shadow-sm" id="hrEmployeeResults" role="listbox" aria-label="Matching HR System employees" style="max-height: 200px; overflow-y: auto;" hidden></div>
                            <div class="form-text d-flex align-items-center justify-content-between gap-2" id="linkedEmployeeStatus">
                                <span id="linkedEmployeeText">Type to search and attach an HR System employee (optional).</span>
                                <button type="button" class="btn btn-link btn-sm p-0 d-none" id="clearLinkedEmployee">Clear</button>
                            </div>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="inputUsername" class="form-label">Username / email</label>
                            <input class="form-control" type="email" name="inputUsername" id="inputUsername" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="inputOffice" class="form-label">Office</label>
                            <select class="form-select" name="inputOffice" id="inputOffice" required>
                                <option value="">Choose an office</option>
                                <?php foreach ($Offices as $office) : ?>
                                    <option value="<?= esc((string) $office['id'], 'attr'); ?>"><?= esc($office['office_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label for="inputPassword" class="form-label">Password <span class="text-muted" id="passwordHint"></span></label>
                            <input class="form-control" type="password" name="inputPassword" id="inputPassword" autocomplete="new-password">
                        </div>
                        <div class="col-12">
                            <label class="form-label mb-1">Roles &amp; Related Modules</label>
                            <div class="form-text mt-0 mb-2">Select one or more roles for this account. Each role lists its mapped modules.</div>
                            <div class="border rounded p-2" id="inputRolesGroup" style="max-height: 250px; overflow-y: auto;">
                                <?php foreach ($UserRole as $roleRow) :
                                    $rid = (int) $roleRow['id'];
                                    $relatedModules = $RoleModules[$rid] ?? [];
                                ?>
                                    <div class="form-check py-2 px-2 ps-4 border-bottom">
                                        <input class="form-check-input user-role-checkbox ms-0 me-2"
                                            type="checkbox"
                                            name="inputRoles[]"
                                            value="<?= $rid; ?>"
                                            id="inputRole_<?= $rid; ?>"
                                            data-modules="<?= esc((string) json_encode($relatedModules), 'attr'); ?>">
                                        <label class="form-check-label d-block" for="inputRole_<?= $rid; ?>">
                                            <span class="fw-semibold"><?= esc($roleRow['role_name']); ?></span>
                                            <span class="d-flex flex-wrap gap-1 mt-1">
                                                <?php if ($relatedModules !== []) : ?>
                                                    <?php foreach ($relatedModules as $modLabel) : ?>
                                                        <span class="badge bg-light text-secondary border fw-normal"><?= esc($modLabel); ?></span>
                                                    <?php endforeach; ?>
                                                <?php else : ?>
                                                    <span class="text-muted small">No modules mapped</span>
                                                <?php endif; ?>
                                            </span>
                                        </label>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                            <div class="invalid-feedback d-none" id="rolesFeedback">Choose at least one role.</div>
                            <div class="bg-light border rounded p-2 mt-2" id="selectedRolesModulesSummary">
                                <div class="small fw-semibold text-muted mb-1">Effective Modules for Selected Role(s)</div>
                                <div class="d-flex flex-wrap gap-1" id="selectedRolesModulesBadges">
                                    <span class="text-muted small">Select at least one role to preview accessible modules.</span>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="userSubmit">
                        <span class="spinner-border spinner-border-sm me-1 d-none" role="status" aria-hidden="true"></span>
                        <span id="userSubmitLabel">Create user</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade app-form-modal" id="roleModal" tabindex="-1" aria-labelledby="roleModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content">
            <form action="<?= base_url('users/create-role'); ?>" method="post" id="roleForm">
                <?= csrf_field(); ?>
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="roleModalTitle">Create role</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <input type="hidden" name="roleID" id="roleID">
                    <label for="inputRoleName" class="form-label">Role name</label>
                    <input class="form-control" type="text" id="inputRoleName" name="inputRoleName" required>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="roleSubmit">
                        <span class="spinner-border spinner-border-sm me-1 d-none" role="status" aria-hidden="true"></span>
                        <span id="roleSubmitLabel">Create role</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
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

    if (window.location.hash === '#roles-panel') {
        const rolesTabEl = document.getElementById('roles-tab');
        if (rolesTabEl) {
            const tab = bootstrap.Tab.getInstance(rolesTabEl) || new bootstrap.Tab(rolesTabEl);
            tab.show();
        }
    }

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

    function refreshEffectiveModulesSummary() {
        const modulesSet = new Set();
        let checkedCount = 0;
        $('.user-role-checkbox:checked').each(function () {
            checkedCount++;
            try {
                const parsed = JSON.parse(this.getAttribute('data-modules') || '[]');
                if (Array.isArray(parsed)) {
                    parsed.forEach(function (m) {
                        if (m) modulesSet.add(String(m));
                    });
                }
            } catch (e) {}
        });

        const $container = $('#selectedRolesModulesBadges').empty();
        if (checkedCount === 0) {
            $container.append($('<span>', { class: 'text-muted small', text: 'Select at least one role to preview accessible modules.' }));
            return;
        }
        if (modulesSet.size === 0) {
            $container.append($('<span>', { class: 'text-muted small', text: 'Selected role(s) have no operational modules mapped yet.' }));
            return;
        }
        Array.from(modulesSet).forEach(function (modName) {
            $container.append($('<span>', { class: 'badge bg-white text-dark border', text: modName }));
        });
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

    $(document).on('change', '.user-role-checkbox', function () {
        if ($('.user-role-checkbox:checked').length > 0) {
            $('#rolesFeedback').addClass('d-none').removeClass('d-block');
        }
        refreshEffectiveModulesSummary();
    });

    $('#addUserButton').on('click', function () {
        $('#userForm').attr('action', '<?= base_url('users/create-user'); ?>')[0].reset();
        $('#userModalTitle').text('Create user');
        $('#userSubmitLabel').text('Create user');
        $('#userSubmit').prop('disabled', false).find('.spinner-border').addClass('d-none');
        $('#inputUsername').prop('readonly', false);
        $('#inputPassword').prop('required', true);
        $('#passwordHint').text('');
        $('#inputOffice').val('');
        setLinkedEmployee('', '');
        hideEmployeeResults();
        $('.user-role-checkbox').prop('checked', false);
        $('#rolesFeedback').addClass('d-none').removeClass('d-block');
        refreshEffectiveModulesSummary();
    });

    $(document).on('click', '.edit-user', function () {
        const el = this;
        let roleIds = [];
        try {
            const rawRoles = el.getAttribute('data-roles');
            const parsed = rawRoles ? JSON.parse(rawRoles) : null;
            if (Array.isArray(parsed)) {
                roleIds = parsed.map(Number);
            }
        } catch (e) {}
        if (roleIds.length === 0 && el.getAttribute('data-role')) {
            roleIds = [Number(el.getAttribute('data-role'))];
        }

        const id = el.getAttribute('data-id') || '';
        const fullname = el.getAttribute('data-fullname') || '';
        const username = el.getAttribute('data-username') || '';
        const office = el.getAttribute('data-office') || '';
        const empNumber = el.getAttribute('data-emp-number') || '';

        $('#userForm').attr('action', '<?= base_url('users/update-user'); ?>');
        $('#userModalTitle').text('Edit user');
        $('#userSubmitLabel').text('Save changes');
        $('#userSubmit').prop('disabled', false).find('.spinner-border').addClass('d-none');
        $('#userID').val(id);
        $('#inputFullname').val(fullname);
        $('#inputUsername').val(username).prop('readonly', true);
        $('#inputPassword').val('').prop('required', false);
        $('#passwordHint').text('(leave blank to keep current password)');
        $('#inputOffice').val(office);
        setLinkedEmployee(empNumber, fullname);
        hideEmployeeResults();

        $('.user-role-checkbox').each(function () {
            $(this).prop('checked', roleIds.includes(Number(this.value)));
        });
        $('#rolesFeedback').addClass('d-none').removeClass('d-block');
        refreshEffectiveModulesSummary();
    });

    $('#userForm').on('submit', function (event) {
        if ($('.user-role-checkbox:checked').length === 0) {
            event.preventDefault();
            $('#rolesFeedback').removeClass('d-none').addClass('d-block');
            $('.user-role-checkbox').first().trigger('focus');
            return;
        }
        $('#rolesFeedback').addClass('d-none').removeClass('d-block');
        $('#userSubmit').prop('disabled', true).find('.spinner-border').removeClass('d-none');
    });

    $('#addRoleButton').on('click', function () {
        $('#roleForm').attr('action', '<?= base_url('users/create-role'); ?>')[0].reset();
        $('#roleModalTitle').text('Create role');
        $('#roleSubmitLabel').text('Create role');
        $('#roleSubmit').prop('disabled', false).find('.spinner-border').addClass('d-none');
    });

    $(document).on('click', '.edit-role', function () {
        const id = this.getAttribute('data-id') || '';
        const roleName = this.getAttribute('data-role') || '';
        $('#roleForm').attr('action', '<?= base_url('users/update-role'); ?>');
        $('#roleModalTitle').text('Edit role');
        $('#roleSubmitLabel').text('Save changes');
        $('#roleSubmit').prop('disabled', false).find('.spinner-border').addClass('d-none');
        $('#roleID').val(id);
        $('#inputRoleName').val(roleName);
    });

    $('#roleForm').on('submit', function () {
        $('#roleSubmit').prop('disabled', true).find('.spinner-border').removeClass('d-none');
    });
});
</script>
<?= $this->endSection(); ?>
