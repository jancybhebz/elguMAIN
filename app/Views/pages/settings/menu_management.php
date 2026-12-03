<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="page-heading"><div><h1 class="h3 mb-1">Menu management</h1><p class="text-muted mb-0">Manage navigation categories, menus, and submenus.</p></div></div>

<ul class="nav nav-tabs management-tabs" id="menuManagementTabs" role="tablist">
    <li class="nav-item" role="presentation"><button class="nav-link active" id="categories-tab" data-bs-toggle="tab" data-bs-target="#categories-panel" type="button" role="tab" aria-controls="categories-panel" aria-selected="true">Categories</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link" id="menus-tab" data-bs-toggle="tab" data-bs-target="#menus-panel" type="button" role="tab" aria-controls="menus-panel" aria-selected="false">Menus</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link" id="submenus-tab" data-bs-toggle="tab" data-bs-target="#submenus-panel" type="button" role="tab" aria-controls="submenus-panel" aria-selected="false">Submenus</button></li>
</ul>
<div class="tab-content management-content">
    <section class="tab-pane fade show active" id="categories-panel" role="tabpanel" aria-labelledby="categories-tab" tabindex="0">
        <div class="section-heading"><h2 class="h5 mb-0">Menu categories</h2><button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#categoryModal" id="addCategoryButton">Create category</button></div>
        <div class="table-responsive"><table class="table table-hover align-middle data-table" id="categoriesTable" width="100%">
            <thead><tr><th>Category</th><th class="actions-column">Actions</th></tr></thead><tbody>
                <?php foreach ($MenuCategories as $category) : ?><tr><td><?= esc($category['menu_category']); ?></td><td><button type="button" class="btn btn-outline-primary btn-sm edit-category" data-bs-toggle="modal" data-bs-target="#categoryModal" data-id="<?= esc($category['id']); ?>" data-name="<?= esc($category['menu_category'], 'attr'); ?>">Edit</button></td></tr><?php endforeach; ?>
            </tbody>
        </table></div>
    </section>

    <section class="tab-pane fade" id="menus-panel" role="tabpanel" aria-labelledby="menus-tab" tabindex="0">
        <div class="section-heading"><h2 class="h5 mb-0">Menus</h2><button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#menuModal" id="addMenuButton">Create menu</button></div>
        <div class="table-responsive"><table class="table table-hover align-middle data-table" id="menusTable" width="100%">
            <thead><tr><th>Category</th><th>Icon</th><th>Title</th><th>URL</th><th class="actions-column">Actions</th></tr></thead><tbody>
                <?php foreach ($Menus as $menu) : ?><tr>
                    <td><?= esc($menu['category']); ?></td><td><i data-feather="<?= esc(normalizeFeatherIcon($menu['icon'] ?? ''), 'attr'); ?>" aria-label="<?= esc($menu['icon'] ?? '', 'attr'); ?>"></i></td><td><?= esc($menu['title']); ?></td><td><?= esc($menu['url']); ?></td>
                    <td><button type="button" class="btn btn-outline-primary btn-sm edit-menu" data-bs-toggle="modal" data-bs-target="#menuModal" data-id="<?= esc($menu['menu_id']); ?>" data-category="<?= esc($menu['menu_category_id']); ?>" data-title="<?= esc($menu['title'], 'attr'); ?>" data-url="<?= esc($menu['url'], 'attr'); ?>" data-icon="<?= esc($menu['icon'], 'attr'); ?>">Edit</button></td>
                </tr><?php endforeach; ?>
            </tbody>
        </table></div>
    </section>

    <section class="tab-pane fade" id="submenus-panel" role="tabpanel" aria-labelledby="submenus-tab" tabindex="0">
        <div class="section-heading"><h2 class="h5 mb-0">Submenus</h2><button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#submenuModal" id="addSubmenuButton">Create submenu</button></div>
        <div class="table-responsive"><table class="table table-hover align-middle data-table" id="submenusTable" width="100%">
            <thead><tr><th>Category</th><th>Menu</th><th>Submenu</th><th>URL</th><th class="actions-column">Actions</th></tr></thead><tbody>
                <?php foreach ($Submenus as $submenu) : ?><tr>
                    <td><?= esc($submenu['menu_category']); ?></td><td><?= esc($submenu['menu_title']); ?></td><td><?= esc($submenu['submenu_title']); ?></td><td><?= esc($submenu['submenu_url']); ?></td>
                    <td><button type="button" class="btn btn-outline-primary btn-sm edit-submenu" data-bs-toggle="modal" data-bs-target="#submenuModal" data-id="<?= esc($submenu['submenu_id']); ?>" data-menu="<?= esc($submenu['menu_id']); ?>" data-title="<?= esc($submenu['submenu_title'], 'attr'); ?>" data-url="<?= esc($submenu['submenu_url'], 'attr'); ?>">Edit</button></td>
                </tr><?php endforeach; ?>
            </tbody>
        </table></div>
    </section>
</div>

<div class="modal fade" id="categoryModal" tabindex="-1" aria-labelledby="categoryModalTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content">
    <form action="<?= base_url('menu-management/create-menu-category'); ?>" method="post" id="categoryForm">
        <?= csrf_field(); ?>
        <div class="modal-header"><h2 class="modal-title fs-5" id="categoryModalTitle">Create category</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
        <div class="modal-body"><input type="hidden" name="menuCategoryID" id="menuCategoryID"><label for="inputMenuCategory" class="form-label">Category name</label><input class="form-control" type="text" name="inputMenuCategory" id="inputMenuCategory" required></div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" type="submit" id="categorySubmit">Create category</button></div>
    </form>
</div></div></div>

<div class="modal fade" id="menuModal" tabindex="-1" aria-labelledby="menuModalTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content">
    <form action="<?= base_url('menu-management/create-menu'); ?>" method="post" id="menuForm">
        <?= csrf_field(); ?>
        <div class="modal-header"><h2 class="modal-title fs-5" id="menuModalTitle">Create menu</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
        <div class="modal-body">
            <input type="hidden" name="menuID" id="menuID">
            <div class="mb-3"><label for="inputMenuCategory2" class="form-label">Category</label><select class="form-select" name="inputMenuCategory2" id="inputMenuCategory2" required><option value="">Choose a category</option><?php foreach ($MenuCategories as $category) : ?><option value="<?= esc($category['id']); ?>"><?= esc($category['menu_category']); ?></option><?php endforeach; ?></select></div>
            <div class="mb-3"><label for="inputMenuTitle" class="form-label">Title</label><input class="form-control" type="text" name="inputMenuTitle" id="inputMenuTitle" required></div>
            <div class="mb-3"><label for="inputMenuURL" class="form-label">URL</label><input class="form-control" type="text" name="inputMenuURL" id="inputMenuURL" required><div class="form-text" id="menuUrlHint"></div></div>
            <div><label for="inputMenuIcon" class="form-label">Feather icon name</label><input class="form-control" type="text" name="inputMenuIcon" id="inputMenuIcon" required></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" type="submit" id="menuSubmit">Create menu</button></div>
    </form>
</div></div></div>

<div class="modal fade" id="submenuModal" tabindex="-1" aria-labelledby="submenuModalTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content">
    <form action="<?= base_url('menu-management/create-submenu'); ?>" method="post" id="submenuForm">
        <?= csrf_field(); ?>
        <div class="modal-header"><h2 class="modal-title fs-5" id="submenuModalTitle">Create submenu</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
        <div class="modal-body">
            <input type="hidden" name="submenuID" id="submenuID">
            <div class="mb-3"><label for="inputMenu" class="form-label">Parent menu</label><select class="form-select" name="inputMenu" id="inputMenu" required><option value="">Choose a menu</option><?php foreach ($Menus as $menu) : ?><option value="<?= esc($menu['menu_id']); ?>"><?= esc($menu['title']); ?></option><?php endforeach; ?></select></div>
            <div class="mb-3"><label for="inputSubmenuTitle" class="form-label">Title</label><input class="form-control" type="text" name="inputSubmenuTitle" id="inputSubmenuTitle" required></div>
            <div><label for="inputSubmenuURL" class="form-label">URL</label><input class="form-control" type="text" name="inputSubmenuURL" id="inputSubmenuURL" required></div>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" type="submit" id="submenuSubmit">Create submenu</button></div>
    </form>
</div></div></div>
<?= $this->endSection(); ?>

<?= $this->section('javascript'); ?>
<script <?= csp_script_nonce() ?>>
$(function () {
    $('#addCategoryButton').on('click', function () { $('#categoryForm').attr('action', '<?= base_url('menu-management/create-menu-category'); ?>')[0].reset(); $('#categoryModalTitle').text('Create category'); $('#categorySubmit').text('Create category'); });
    $('.edit-category').on('click', function () { const row = $(this).data(); $('#categoryForm').attr('action', '<?= base_url('menu-management/update-menu-category'); ?>'); $('#categoryModalTitle').text('Edit category'); $('#categorySubmit').text('Save changes'); $('#menuCategoryID').val(row.id); $('#inputMenuCategory').val(row.name); });
    $('#addMenuButton').on('click', function () { $('#menuForm').attr('action', '<?= base_url('menu-management/create-menu'); ?>')[0].reset(); $('#inputMenuURL').prop('readonly', false); $('#menuUrlHint').text(''); $('#menuModalTitle').text('Create menu'); $('#menuSubmit').text('Create menu'); });
    $('.edit-menu').on('click', function () { const row = $(this).data(); $('#menuForm').attr('action', '<?= base_url('menu-management/update-menu'); ?>'); $('#menuModalTitle').text('Edit menu'); $('#menuSubmit').text('Save changes'); $('#menuID').val(row.id); $('#inputMenuCategory2').val(row.category); $('#inputMenuTitle').val(row.title); $('#inputMenuURL').val(row.url).prop('readonly', true); $('#menuUrlHint').text('The URL is fixed because it is linked to the generated page and route.'); $('#inputMenuIcon').val(row.icon); });
    $('#addSubmenuButton').on('click', function () { $('#submenuForm').attr('action', '<?= base_url('menu-management/create-submenu'); ?>')[0].reset(); $('#submenuModalTitle').text('Create submenu'); $('#submenuSubmit').text('Create submenu'); });
    $('.edit-submenu').on('click', function () { const row = $(this).data(); $('#submenuForm').attr('action', '<?= base_url('menu-management/update-submenu'); ?>'); $('#submenuModalTitle').text('Edit submenu'); $('#submenuSubmit').text('Save changes'); $('#submenuID').val(row.id); $('#inputMenu').val(row.menu); $('#inputSubmenuTitle').val(row.title); $('#inputSubmenuURL').val(row.url); });
});
</script>
<?= $this->endSection(); ?>
