<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="container">
    <h1 class="h3 mb-3"><strong><?= esc($role['role_name']); ?></strong> Access Menu </h1>
    <section class="mb-4" id="module-permissions">
        <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-3">
            <div><h2 class="h5 mb-1">Module permissions</h2><p class="text-muted mb-0">Choose which actions this role can perform in each module.</p></div>
            <a class="btn btn-outline-secondary btn-sm" href="<?= base_url('users'); ?>">Back to users &amp; roles</a>
        </div>
        <?php if (($ModulePermissionCatalog ?? []) === []) : ?>
            <div class="alert alert-info">No module permission catalogs are available. Apply the module migrations to enable centralized permissions.</div>
        <?php else : ?>
            <form method="post" action="<?= base_url('users/role-module-permissions'); ?>">
                <?= csrf_field(); ?>
                <input type="hidden" name="role_id" value="<?= (int) $role['id']; ?>">
                <div class="accordion mb-3" id="modulePermissionAccordion">
                    <?php $moduleIndex = 0; foreach ($ModulePermissionCatalog as $moduleKey => $moduleData) : $moduleIndex++; $panelId = 'modulePermission' . $moduleIndex; ?>
                        <div class="accordion-item">
                            <h3 class="accordion-header" id="<?= esc($panelId, 'attr'); ?>Heading">
                                <button class="accordion-button<?= $moduleIndex === 1 ? '' : ' collapsed'; ?>" type="button" data-bs-toggle="collapse" data-bs-target="#<?= esc($panelId, 'attr'); ?>" aria-expanded="<?= $moduleIndex === 1 ? 'true' : 'false'; ?>" aria-controls="<?= esc($panelId, 'attr'); ?>">
                                    <?= esc($moduleData['label']); ?>
                                </button>
                            </h3>
                            <div id="<?= esc($panelId, 'attr'); ?>" class="accordion-collapse collapse<?= $moduleIndex === 1 ? ' show' : ''; ?>" aria-labelledby="<?= esc($panelId, 'attr'); ?>Heading" data-bs-parent="#modulePermissionAccordion">
                                <div class="accordion-body">
                                    <?php
                                    $currentScope = $RoleScopes[$moduleKey]['scope_type'] ?? 'department';
                                    $selectedDeptIds = $RoleScopes[$moduleKey]['selected_department_ids'] ?? [];
                                    ?>
                                    <div class="row g-2 align-items-center bg-light border rounded p-2 mb-3">
                                        <div class="col-12 col-md-4">
                                            <label class="form-label form-label-sm fw-semibold mb-1">Data Access Scope</label>
                                            <select class="form-select form-select-sm" name="role_scopes[<?= esc($moduleKey, 'attr'); ?>][scope_type]">
                                                <option value="own" <?= $currentScope === 'own' ? 'selected' : ''; ?>>Own records only</option>
                                                <option value="assigned" <?= $currentScope === 'assigned' ? 'selected' : ''; ?>>Assigned records</option>
                                                <option value="department" <?= $currentScope === 'department' ? 'selected' : ''; ?>>Department records</option>
                                                <option value="selected_departments" <?= $currentScope === 'selected_departments' ? 'selected' : ''; ?>>Selected department records</option>
                                                <option value="confidential" <?= $currentScope === 'confidential' ? 'selected' : ''; ?>>Confidential records</option>
                                                <option value="executive" <?= $currentScope === 'executive' ? 'selected' : ''; ?>>Executive records</option>
                                                <option value="all" <?= $currentScope === 'all' ? 'selected' : ''; ?>>All records (System-wide)</option>
                                            </select>
                                        </div>
                                        <div class="col-12 col-md-8">
                                            <label class="form-label form-label-sm fw-semibold mb-1">Selected Departments (when scope is Selected Departments)</label>
                                            <select class="form-select form-select-sm" name="role_scopes[<?= esc($moduleKey, 'attr'); ?>][department_ids][]" multiple size="2">
                                                <?php foreach (($Offices ?? []) as $office) : ?>
                                                    <option value="<?= (int) $office['id']; ?>" <?= in_array((int) $office['id'], $selectedDeptIds, true) ? 'selected' : ''; ?>><?= esc($office['office_name']); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                    <div class="row g-2">
                                        <?php foreach ($moduleData['permissions'] as $permission) : ?>
                                            <div class="col-12 col-md-6 col-xl-4">
                                                <label class="form-check border rounded p-2 ps-5 h-100">
                                                    <input class="form-check-input" type="checkbox" name="module_permissions[<?= esc($moduleKey, 'attr'); ?>][]" value="<?= (int) $permission['id']; ?>" <?= $permission['granted'] ? 'checked' : ''; ?>>
                                                    <span class="form-check-label"><strong><?= esc($permission['display_label']); ?></strong><br><small class="text-muted"><?= esc($permission['permission_code']); ?></small></span>
                                                </label>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <button class="btn btn-primary" type="submit">Save module permissions</button>
            </form>
        <?php endif; ?>
    </section>
    <h2 class="h5 mb-3">Menu access</h2>
    <div class="card">
        <div class="card-header">
            <h5 class="card-title mb-0">Role Access Menu List</h5>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover my-0">
                    <thead>
                        <tr>
                            <th>Menu</th>
                            <th>Url</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($MenuCategories as $menuCategory) : ?>
                            <tr>
                                <td colspan="2" class="fw-bold"> <?= esc($menuCategory['menu_category']); ?></td>
                                <td>
                                    <div class="form-check">
                                        <input class="form-check-input menu_category_permission" type="checkbox" <?= in_array((int) $menuCategory['id'], $AccessMap['categories'], true) ? 'checked' : '' ?> data-role="<?= esc($role['id'], 'attr') ?>" data-menucategory="<?= esc($menuCategory['id'], 'attr') ?>">
                                        <label class="form-check-label">
                                            <?= in_array((int) $menuCategory['id'], $AccessMap['categories'], true) ? 'Access Granted' : 'Access Not Granted' ?>
                                        </label>
                                    </div>
                                </td>
                            </tr>
                            <?php foreach ($Menus as $menu) : if ($menu['menu_category_id'] == $menuCategory['id']) : ?>
                                    <tr>
                                        <td> &emsp; <?= esc($menu['title']); ?></td>
                                        <td class="d-none d-md-table-cell">/<?= esc($menu['url']); ?></td>
                                        <td>
                                            <div class="form-check">
                                                <input class="form-check-input menu_permission" type="checkbox" <?= in_array((int) $menu['menu_id'], $AccessMap['menus'], true) ? 'checked' : '' ?> data-role="<?= esc($role['id'], 'attr') ?>" data-menu="<?= esc($menu['menu_id'], 'attr') ?>">
                                                <label class="form-check-label">
                                                    <?= in_array((int) $menu['menu_id'], $AccessMap['menus'], true) ? 'Access Granted' : 'Access Not Granted' ?>
                                                </label>
                                            </div>
                                        </td>
                                    </tr>
                                    <?php foreach ($Submenus as $subMenu) :  if ($menu['id'] == $subMenu['menu_id']) : ?>
                                            <tr>
                                                <td>
                                                    <p class="ms-4"> &emsp; &emsp; <?= esc($subMenu['submenu_title']); ?></p>
                                                </td>
                                                <td class="d-none d-md-table-cell">
                                                    <p class="ms-4">/<?= esc($subMenu['submenu_url']); ?></p>
                                                </td>
                                                <td>
                                                    <div class="form-check ms-4">
                                                        <input class="form-check-input submenu_permission" type="checkbox" <?= in_array((int) $subMenu['submenu_id'], $AccessMap['submenus'], true) ? 'checked' : '' ?> data-role="<?= esc($role['id'], 'attr') ?>" data-submenu="<?= esc($subMenu['submenu_id'], 'attr') ?>">
                                                        <label class="form-check-label">
                                                            <?= in_array((int) $subMenu['submenu_id'], $AccessMap['submenus'], true) ? 'Access Granted' : 'Access Not Granted' ?>
                                                        </label>
                                                    </div>
                                                </td>
                                            </tr>
                                    <?php endif;
                                    endforeach; ?>
                            <?php endif;
                            endforeach; ?>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection(); ?>

<?= $this->section('javascript'); ?>
<script <?= csp_script_nonce() ?>>
    $('.menu_category_permission').on('click', function() {
        const menuCategoryId = $(this).data('menucategory');
        const roleId = $(this).data('role');
        $.ajax({
            url: "<?= base_url('users/change-menu-category-permission'); ?>",
            type: 'post',
            data: {
                menuCategoryID: menuCategoryId,
                roleID: roleId,
                '<?= csrf_token() ?>': '<?= csrf_hash() ?>'
            },
            success: function() {
                // alert('User Access has been changed !');
                location.reload();
            }
        });
    });
    $('.menu_permission').on('click', function() {
        const menuId = $(this).data('menu');
        const roleId = $(this).data('role');
        $.ajax({
            url: "<?= base_url('users/change-menu-permission'); ?>",
            type: 'post',
            data: {
                menuID: menuId,
                roleID: roleId,
                '<?= csrf_token() ?>': '<?= csrf_hash() ?>'
            },
            success: function() {
                // alert('User Access has been changed !');
                location.reload();
            }
        });
    });
    $('.submenu_permission').on('click', function() {
        const submenuID = $(this).data('submenu');
        const roleId = $(this).data('role');
        $.ajax({
            url: "<?= base_url('users/change-submenu-permission'); ?>",
            type: 'post',
            data: {
                submenuID: submenuID,
                roleID: roleId,
                '<?= csrf_token() ?>': '<?= csrf_hash() ?>'
            },
            success: function() {
                // alert('User Access has been changed !');
                location.reload();
            }
        });
    });
</script>
<?= $this->endSection(); ?>
