<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="container">
    <h1 class="h3 mb-3"><strong><?= esc($role['role_name']); ?></strong> Access Menu </h1>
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
