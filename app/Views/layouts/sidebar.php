<?php
helper('menu');
$MenuCategory = is_array($MenuCategory ?? null) ? $MenuCategory : [];
$user = is_array($user ?? null) ? $user : [];
$SystemPreferences = is_array($SystemPreferences ?? null) ? $SystemPreferences : [];
$segment = trim((string) ($segment ?? ''), '/');
$subsegment = trim((string) ($subsegment ?? ''), '/');
$sidebarRoles = $user['role_ids'] ?? (session()->get('roles') ?? (int) ($user['role'] ?? session()->get('role') ?? 0));
$hasSidebarRole = is_array($sidebarRoles) ? $sidebarRoles !== [] : (int) $sidebarRoles > 0;
?>
<nav id="sidebar" class="sidebar js-sidebar admin-sidebar" aria-label="Main navigation">
    <div class="sidebar-content js-simplebar">
        <a class="sidebar-brand admin-sidebar__brand" href="<?= base_url(); ?>">
            <?php if (! empty($SystemPreferences['logo_path'])) : ?><img class="application-logo application-logo--sidebar" src="<?= esc(base_url($SystemPreferences['logo_path']), 'attr'); ?>" alt=""><?php else : ?><span class="admin-sidebar__brand-mark" aria-hidden="true">P</span><?php endif; ?>
            <span class="admin-sidebar__brand-name"><?= esc($SystemPreferences['application_name'] ?? 'Municipal Government of Paete'); ?><small>ADMINISTRATION</small></span>
        </a>
        <ul class="sidebar-nav">
            <?php foreach ($MenuCategory as $mCategory) :
                $categoryId = (int) ($mCategory['menuCategoryID'] ?? $mCategory['id'] ?? 0);
                $Menu = ($categoryId > 0 && $hasSidebarRole) ? getMenu($categoryId, $sidebarRoles) : [];
                if ($Menu === []) {
                    continue;
                }
            ?>
                <li class="sidebar-header" data-category-id="<?= esc((string) $categoryId, 'attr'); ?>">
                    <?= esc($mCategory['menu_category']); ?>
                </li>
                <?php foreach ($Menu as $menu) :
                    $menuId = (int) ($menu['menu_id'] ?? $menu['id'] ?? 0);
                    $menuUrl = trim((string) ($menu['url'] ?? ''), '/');
                    $icon = normalizeFeatherIcon($menu['icon'] ?? '');
                    $isParentActive = ($segment !== '' && $segment === $menuUrl);
                    $SubMenu = ((int) ($menu['parent'] ?? 0) === 1 && $menuId > 0 && $hasSidebarRole) ? getSubMenu($menuId, $sidebarRoles) : [];

                    if ($SubMenu === []) :
                ?>
                        <li class="sidebar-item<?= $isParentActive ? ' active' : ''; ?>" data-category-id="<?= esc((string) $categoryId, 'attr'); ?>">
                            <a class="sidebar-link" href="<?= esc(base_url($menuUrl), 'attr'); ?>"<?= $isParentActive ? ' aria-current="page"' : ''; ?>>
                                <i class="align-middle" data-feather="<?= esc($icon, 'attr'); ?>" aria-hidden="true"></i>
                                <span class="align-middle"><?= esc($menu['title']); ?></span>
                            </a>
                        </li>
                    <?php else : ?>
                        <li class="sidebar-item<?= $isParentActive ? ' active' : ''; ?>" data-category-id="<?= esc((string) $categoryId, 'attr'); ?>">
                            <a href="#menu-<?= esc((string) $menuId, 'attr'); ?>" data-bs-target="#menu-<?= esc((string) $menuId, 'attr'); ?>" data-bs-toggle="collapse" class="sidebar-link<?= $isParentActive ? '' : ' collapsed'; ?>" aria-expanded="<?= $isParentActive ? 'true' : 'false'; ?>">
                                <i class="align-middle" data-feather="<?= esc($icon, 'attr'); ?>" aria-hidden="true"></i>
                                <span class="align-middle"><?= esc($menu['title']); ?></span>
                            </a>
                            <ul id="menu-<?= esc((string) $menuId, 'attr'); ?>" class="sidebar-dropdown list-unstyled collapse<?= $isParentActive ? ' show' : ''; ?>" data-bs-parent="#sidebar">
                                <?php foreach ($SubMenu as $subMenu) :
                                    $subUrl = trim((string) ($subMenu['url'] ?? ''), '/');
                                    $isSubActive = ($isParentActive && $subsegment !== '' && $subsegment === $subUrl);
                                ?>
                                    <li class="sidebar-item<?= $isSubActive ? ' active' : ''; ?>">
                                        <a class="sidebar-link" href="<?= esc(base_url($menuUrl . '/' . $subUrl), 'attr'); ?>"<?= $isSubActive ? ' aria-current="page"' : ''; ?>>
                                            <span><?= esc($subMenu['title']); ?></span>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </li>
                <?php
                    endif;
                endforeach;
                ?>
            <?php endforeach; ?>
        </ul>
    </div>
</nav>
