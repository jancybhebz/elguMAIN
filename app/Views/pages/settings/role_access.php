<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<?php
$roleId = (int) ($role['id'] ?? 0);
$isPrimaryAdmin = ($roleId === 1);
$catalog = $ModulePermissionCatalog ?? [];
$mappedModules = $RoleModules ?? [];
?>
<div class="page-heading d-flex flex-wrap align-items-start justify-content-between gap-3">
    <div>
        <h1 class="h3 mb-1">Role Access: <strong><?= esc($role['role_name']); ?></strong></h1>
        <p class="text-muted mb-0">Configure module actions, navigation menu visibility, and record scopes in one place.</p>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2">
        <?php if (! empty($AllRoles)) : ?>
            <label for="roleSwitcherSelect" class="visually-hidden">Switch role</label>
            <select id="roleSwitcherSelect" class="form-select form-select-sm" style="min-width: 210px;" aria-label="Switch role">
                <?php foreach ($AllRoles as $r) : ?>
                    <option value="<?= (int) $r['id']; ?>" <?= (int) $r['id'] === $roleId ? 'selected' : ''; ?>>
                        <?= esc($r['role_name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        <?php endif; ?>
        <a class="btn btn-outline-secondary btn-sm" href="<?= base_url('users#roles-panel'); ?>">Back to users &amp; roles</a>
    </div>
</div>

<?php if ($isPrimaryAdmin) : ?>
    <div class="alert alert-info d-flex align-items-center gap-2 mb-3">
        <i data-feather="shield" style="width:18px;height:18px;flex:0 0 18px;" aria-hidden="true"></i>
        <div><strong><?= esc($role['role_name']); ?></strong> is the primary system administrator role and retains full access across core administration and operational modules.</div>
    </div>
<?php endif; ?>

<div class="card mb-3">
    <div class="card-body py-3">
        <div class="row g-3 align-items-center">
            <div class="col-12 col-lg-7">
                <div class="small fw-semibold text-uppercase text-muted mb-1">Mapped Modules for <?= esc($role['role_name']); ?></div>
                <div class="d-flex flex-wrap gap-1">
                    <?php if ($mappedModules !== []) : ?>
                        <?php foreach ($mappedModules as $modLabel) : ?>
                            <span class="badge bg-light text-dark border"><?= esc($modLabel); ?></span>
                        <?php endforeach; ?>
                    <?php else : ?>
                        <span class="text-muted small">No operational modules currently granted. Select permissions below to map modules to this role.</span>
                    <?php endif; ?>
                </div>
            </div>
            <div class="col-12 col-lg-5">
                <div class="d-flex flex-wrap gap-2 justify-content-lg-end">
                    <div class="flex-grow-1" style="max-width: 300px;">
                        <input type="search" id="rolePermissionSearch" class="form-control form-control-sm" placeholder="Filter actions, menus, or /urls..." aria-label="Filter permissions">
                    </div>
                    <button type="button" class="btn btn-outline-secondary btn-sm" id="expandAllModulesBtn">Expand all</button>
                    <button type="button" class="btn btn-outline-secondary btn-sm" id="collapseAllModulesBtn">Collapse all</button>
                </div>
            </div>
        </div>
    </div>
</div>

<section class="mb-4" id="module-permissions">
    <?php if ($catalog === []) : ?>
        <div class="alert alert-info">No module or menu permission catalogs are available. Apply the database migrations to enable centralized permissions.</div>
    <?php else : ?>
        <form method="post" action="<?= base_url('users/role-module-permissions'); ?>" id="roleAccessForm">
            <?= csrf_field(); ?>
            <input type="hidden" name="role_id" value="<?= $roleId; ?>">

            <div class="accordion mb-3" id="modulePermissionAccordion">
                <?php
                $moduleIndex = 0;
                foreach ($catalog as $moduleKey => $moduleData) :
                    $moduleIndex++;
                    $panelId = 'modulePermission_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', (string) $moduleKey);
                    $grantedCount = (int) ($moduleData['granted_count'] ?? 0);
                    $totalCount = (int) ($moduleData['total_count'] ?? 0);
                    $navItems = $moduleData['navigation_items'] ?? [];
                    $permItems = $moduleData['permissions'] ?? [];
                    $isExpanded = ($moduleIndex === 1 || ($grantedCount > 0 && $moduleIndex <= 3));
                ?>
                    <div class="accordion-item role-module-section" data-module-key="<?= esc($moduleKey, 'attr'); ?>">
                        <h2 class="accordion-header" id="<?= esc($panelId, 'attr'); ?>Heading">
                            <button class="accordion-button<?= $isExpanded ? '' : ' collapsed'; ?> d-flex flex-wrap align-items-center justify-content-between gap-2" type="button" data-bs-toggle="collapse" data-bs-target="#<?= esc($panelId, 'attr'); ?>" aria-expanded="<?= $isExpanded ? 'true' : 'false'; ?>" aria-controls="<?= esc($panelId, 'attr'); ?>">
                                <span class="d-flex flex-wrap align-items-center gap-2 me-auto">
                                    <span class="fw-semibold"><?= esc($moduleData['label']); ?></span>
                                    <?php if (! empty($moduleData['base_url'])) : ?>
                                        <code class="small text-muted bg-light border rounded px-2 py-0"><?= esc($moduleData['base_url']); ?></code>
                                    <?php endif; ?>
                                </span>
                                <span class="badge <?= $grantedCount > 0 ? 'bg-primary' : 'bg-secondary'; ?> me-2 module-grant-counter" data-total="<?= $totalCount; ?>">
                                    <?= $grantedCount; ?> / <?= $totalCount; ?> enabled
                                </span>
                            </button>
                        </h2>
                        <div id="<?= esc($panelId, 'attr'); ?>" class="accordion-collapse collapse<?= $isExpanded ? ' show' : ''; ?>" aria-labelledby="<?= esc($panelId, 'attr'); ?>Heading">
                            <div class="accordion-body">
                                <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 pb-2 border-bottom">
                                    <span class="small text-muted">
                                        Checking an action automatically enables its linked navigation menu visibility.
                                    </span>
                                    <div class="btn-group btn-group-sm" role="group" aria-label="Module bulk selection">
                                        <button type="button" class="btn btn-outline-primary btn-module-select-all">Select all in module</button>
                                        <button type="button" class="btn btn-outline-secondary btn-module-clear-all" <?= $isPrimaryAdmin ? 'disabled' : ''; ?>>Clear module</button>
                                    </div>
                                </div>

                                <?php if (! empty($moduleData['supports_scope'])) :
                                    $currentScope = $RoleScopes[$moduleKey]['scope_type'] ?? 'department';
                                    $selectedDeptIds = $RoleScopes[$moduleKey]['selected_department_ids'] ?? [];
                                ?>
                                    <div class="row g-2 align-items-center bg-light border rounded p-2 mb-3">
                                        <div class="col-12 col-md-4">
                                            <label class="form-label form-label-sm fw-semibold mb-1" for="scopeType_<?= esc($moduleKey, 'attr'); ?>">Data Access Scope</label>
                                            <select class="form-select form-select-sm" id="scopeType_<?= esc($moduleKey, 'attr'); ?>" name="role_scopes[<?= esc($moduleKey, 'attr'); ?>][scope_type]">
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
                                            <label class="form-label form-label-sm fw-semibold mb-1" for="scopeDepts_<?= esc($moduleKey, 'attr'); ?>">Selected Departments (when scope is Selected Departments)</label>
                                            <select class="form-select form-select-sm" id="scopeDepts_<?= esc($moduleKey, 'attr'); ?>" name="role_scopes[<?= esc($moduleKey, 'attr'); ?>][department_ids][]" multiple size="2">
                                                <?php foreach (($Offices ?? []) as $office) : ?>
                                                    <option value="<?= (int) $office['id']; ?>" <?= in_array((int) $office['id'], $selectedDeptIds, true) ? 'selected' : ''; ?>><?= esc($office['office_name']); ?></option>
                                                <?php endforeach; ?>
                                            </select>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <?php if ($navItems !== []) : ?>
                                    <div class="mb-3">
                                        <h3 class="h6 fw-semibold text-uppercase text-muted small mb-2">Menu Visibility &amp; Navigation Access</h3>
                                        <div class="row g-2">
                                            <?php foreach ($navItems as $nav) :
                                                $inputName = $nav['kind'] === 'submenu' ? 'menu_access[submenus][]' : 'menu_access[menus][]';
                                                $inputId = 'nav_' . $nav['kind'] . '_' . (int) $nav['id'];
                                                $searchHaystack = strtolower($nav['menu_name'] . ' ' . $nav['menu_url'] . ' ' . $nav['category_name'] . ' menu visibility');
                                            ?>
                                                <div class="col-12 col-md-6 col-xl-4 role-filterable-card" data-search="<?= esc($searchHaystack, 'attr'); ?>">
                                                    <label class="form-check border rounded-3 p-3 ps-5 h-100 d-flex flex-column justify-content-between bg-light bg-opacity-50" for="<?= esc($inputId, 'attr'); ?>">
                                                        <div>
                                                            <input class="form-check-input role-nav-checkbox"
                                                                type="checkbox"
                                                                id="<?= esc($inputId, 'attr'); ?>"
                                                                name="<?= esc($inputName, 'attr'); ?>"
                                                                value="<?= (int) $nav['id']; ?>"
                                                                data-nav-kind="<?= esc($nav['kind'], 'attr'); ?>"
                                                                data-nav-id="<?= (int) $nav['id']; ?>"
                                                                data-parent-menu="<?= (int) $nav['parent_menu_id']; ?>"
                                                                <?= $nav['granted'] ? 'checked' : ''; ?>>
                                                            <div class="d-flex align-items-start justify-content-between gap-2">
                                                                <strong class="d-block"><?= esc($nav['menu_name']); ?></strong>
                                                                <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25">Visible in Menu</span>
                                                            </div>
                                                            <small class="text-muted d-block mt-1">Category: <?= esc($nav['category_name']); ?></small>
                                                        </div>
                                                        <div class="border-top mt-2 pt-2 small d-flex flex-wrap align-items-center justify-content-between gap-1">
                                                            <span class="text-muted"><?= $nav['kind'] === 'submenu' ? 'Submenu item' : 'Primary module menu'; ?></span>
                                                            <code class="small"><?= esc($nav['menu_url']); ?></code>
                                                        </div>
                                                    </label>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <?php if ($permItems !== []) : ?>
                                    <div>
                                        <h3 class="h6 fw-semibold text-uppercase text-muted small mb-2">Module Actions &amp; Route Permissions</h3>
                                        <div class="row g-2">
                                            <?php foreach ($permItems as $permission) :
                                                $permInputId = 'perm_' . preg_replace('/[^a-zA-Z0-9_-]/', '_', $moduleKey . '_' . (string) $permission['id']);
                                                $isVis = ! empty($permission['is_visibility_action']);
                                                $searchHaystack = strtolower(
                                                    $permission['display_label'] . ' '
                                                    . $permission['permission_code'] . ' '
                                                    . $permission['menu_name'] . ' '
                                                    . $permission['menu_url']
                                                );
                                            ?>
                                                <div class="col-12 col-md-6 col-xl-4 role-filterable-card" data-search="<?= esc($searchHaystack, 'attr'); ?>">
                                                    <label class="form-check border rounded-3 p-3 ps-5 h-100 d-flex flex-column justify-content-between" for="<?= esc($permInputId, 'attr'); ?>">
                                                        <div>
                                                            <input class="form-check-input role-action-checkbox"
                                                                type="checkbox"
                                                                id="<?= esc($permInputId, 'attr'); ?>"
                                                                name="module_permissions[<?= esc($moduleKey, 'attr'); ?>][]"
                                                                value="<?= esc((string) $permission['id'], 'attr'); ?>"
                                                                data-code="<?= esc($permission['permission_code'], 'attr'); ?>"
                                                                data-linked-menu="<?= (int) ($permission['linked_menu_id'] ?? 0); ?>"
                                                                data-linked-submenu="<?= (int) ($permission['linked_submenu_id'] ?? 0); ?>"
                                                                <?= $permission['granted'] ? 'checked' : ''; ?>>
                                                            <div class="d-flex align-items-start justify-content-between gap-2">
                                                                <strong class="d-block"><?= esc($permission['display_label']); ?></strong>
                                                                <span class="badge <?= $isVis ? 'bg-info bg-opacity-10 text-primary border' : 'bg-light text-secondary border'; ?>">
                                                                    <?= $isVis ? 'View & Visible' : 'Action'; ?>
                                                                </span>
                                                            </div>
                                                            <small class="text-muted font-monospace d-block mt-1"><?= esc($permission['permission_code']); ?></small>
                                                        </div>
                                                        <div class="border-top mt-2 pt-2 small d-flex flex-wrap align-items-center justify-content-between gap-1">
                                                            <span class="fw-medium text-dark d-inline-flex align-items-center gap-1">
                                                                <i data-feather="compass" style="width:13px;height:13px;" aria-hidden="true"></i>
                                                                <span><?= esc($permission['menu_name']); ?></span>
                                                            </span>
                                                            <code class="small"><?= esc($permission['menu_url']); ?></code>
                                                        </div>
                                                    </label>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 bg-white border rounded-3 p-3 shadow-sm">
                <span class="small text-muted">Saving updates action permissions, data scopes, and navigation menu visibility together.</span>
                <div class="d-flex gap-2">
                    <a class="btn btn-light" href="<?= base_url('users#roles-panel'); ?>">Cancel</a>
                    <button class="btn btn-primary" type="submit" id="saveRolePermissionsBtn">
                        <span class="spinner-border spinner-border-sm me-1 d-none" role="status" aria-hidden="true"></span>
                        Save role permissions
                    </button>
                </div>
            </div>
        </form>
    <?php endif; ?>
</section>
<?= $this->endSection(); ?>

<?= $this->section('javascript'); ?>
<script <?= csp_script_nonce() ?>>
$(function () {
    $('#roleSwitcherSelect').on('change', function () {
        const selectedRole = $(this).val();
        if (selectedRole) {
            window.location.href = '<?= base_url('users/role-access'); ?>?role=' + encodeURIComponent(selectedRole);
        }
    });

    function updateModuleCounter($section) {
        const total = $section.find('.role-action-checkbox, .role-nav-checkbox').length;
        const checked = $section.find('.role-action-checkbox:checked, .role-nav-checkbox:checked').length;
        const $badge = $section.find('.module-grant-counter');
        $badge.text(checked + ' / ' + total + ' enabled');
        $badge.toggleClass('bg-primary', checked > 0).toggleClass('bg-secondary', checked === 0);
    }

    // Checking an action permission automatically enables its linked menu & submenu visibility cards
    $(document).on('change', '.role-action-checkbox', function () {
        const $cb = $(this);
        const $section = $cb.closest('.role-module-section');
        if ($cb.is(':checked')) {
            const linkedMenuId = Number($cb.attr('data-linked-menu') || 0);
            const linkedSubmenuId = Number($cb.attr('data-linked-submenu') || 0);
            if (linkedMenuId > 0) {
                $('#nav_menu_' + linkedMenuId).prop('checked', true);
            }
            if (linkedSubmenuId > 0) {
                $('#nav_submenu_' + linkedSubmenuId).prop('checked', true);
            }
            const code = String($cb.attr('data-code') || '');
            if (code.endsWith('.manage')) {
                const viewCode = code.slice(0, -('.manage'.length)) + '.view';
                $section.find('.role-action-checkbox[data-code="' + viewCode + '"]').prop('checked', true);
            }
        }
        updateModuleCounter($section);
    });

    // Checking a submenu automatically enables its parent menu
    $(document).on('change', '.role-nav-checkbox', function () {
        const $cb = $(this);
        const $section = $cb.closest('.role-module-section');
        if ($cb.is(':checked') && $cb.attr('data-nav-kind') === 'submenu') {
            const parentId = Number($cb.attr('data-parent-menu') || 0);
            if (parentId > 0) {
                $('#nav_menu_' + parentId).prop('checked', true);
            }
        }
        updateModuleCounter($section);
    });

    $('.btn-module-select-all').on('click', function () {
        const $section = $(this).closest('.role-module-section');
        $section.find('.role-action-checkbox, .role-nav-checkbox').prop('checked', true);
        updateModuleCounter($section);
    });

    $('.btn-module-clear-all').on('click', function () {
        const $section = $(this).closest('.role-module-section');
        $section.find('.role-action-checkbox, .role-nav-checkbox').prop('checked', false);
        updateModuleCounter($section);
    });

    $('#expandAllModulesBtn').on('click', function () {
        $('#modulePermissionAccordion .accordion-collapse').each(function () {
            const inst = bootstrap.Collapse.getInstance(this) || new bootstrap.Collapse(this, { toggle: false });
            inst.show();
        });
    });

    $('#collapseAllModulesBtn').on('click', function () {
        $('#modulePermissionAccordion .accordion-collapse').each(function () {
            const inst = bootstrap.Collapse.getInstance(this) || new bootstrap.Collapse(this, { toggle: false });
            inst.hide();
        });
    });

    $('#rolePermissionSearch').on('input', function () {
        const query = String($(this).val() || '').trim().toLowerCase();
        $('.role-module-section').each(function () {
            const $section = $(this);
            if (query === '') {
                $section.removeClass('d-none');
                $section.find('.role-filterable-card').removeClass('d-none');
                return;
            }
            let matches = 0;
            $section.find('.role-filterable-card').each(function () {
                const hay = String($(this).attr('data-search') || '');
                const hit = hay.includes(query);
                $(this).toggleClass('d-none', !hit);
                if (hit) matches++;
            });
            $section.toggleClass('d-none', matches === 0);
            if (matches > 0) {
                const collapseEl = $section.find('.accordion-collapse')[0];
                if (collapseEl && !collapseEl.classList.contains('show')) {
                    const inst = bootstrap.Collapse.getInstance(collapseEl) || new bootstrap.Collapse(collapseEl, { toggle: false });
                    inst.show();
                }
            }
        });
    });

    $('#roleAccessForm').on('submit', function () {
        const $btn = $('#saveRolePermissionsBtn');
        $btn.prop('disabled', true).find('.spinner-border').removeClass('d-none');
    });
});
</script>
<?= $this->endSection(); ?>
