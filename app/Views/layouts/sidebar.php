<?php
$MenuCategory = is_array($MenuCategory ?? null) ? $MenuCategory : [];
$user = is_array($user ?? null) ? $user : [];
$SystemPreferences = is_array($SystemPreferences ?? null) ? $SystemPreferences : [];
$segment = $segment ?? '';
$subsegment = $subsegment ?? '';
$sidebarRole = (int) ($user['role'] ?? session()->get('role') ?? 0);
?>
<nav id="sidebar" class="sidebar js-sidebar admin-sidebar" aria-label="Main navigation">
    <div class="sidebar-content js-simplebar">
        <a class="sidebar-brand admin-sidebar__brand" href="<?= base_url(); ?>">
            <?php if (! empty($SystemPreferences['logo_path'])) : ?><img class="application-logo application-logo--sidebar" src="<?= esc(base_url($SystemPreferences['logo_path']), 'attr'); ?>" alt=""><?php else : ?><span class="admin-sidebar__brand-mark" aria-hidden="true">P</span><?php endif; ?>
            <span class="admin-sidebar__brand-name"><?= esc($SystemPreferences['application_name'] ?? 'Municipal Government of Paete'); ?><small>ADMINISTRATION</small></span>
        </a>
        <ul class="sidebar-nav">
            <?php foreach ($MenuCategory as $mCategory) : ?>
                <li class="sidebar-header">
                    <?= esc($mCategory['menu_category']); ?>
                </li>
                <?php
                $Menu = getMenu($mCategory['menuCategoryID'], $sidebarRole);
                foreach ($Menu as $menu) :
                    if ($menu['parent'] == 0) :
                ?>
                        <li class="sidebar-item <?= ($segment == $menu['url']) ? 'active' : ''; ?>">
                            <a class="sidebar-link" href="<?= esc(base_url($menu['url']), 'attr'); ?>">
                                <i class="align-middle" data-feather="<?= esc($menu['icon'], 'attr'); ?>"></i> <span class="align-middle"><?= esc($menu['title']); ?></span>
                            </a>
                        </li>
                    <?php
                    else :
                        $SubMenu =  getSubMenu($menu['menu_id'], $sidebarRole);
                    ?>
                        <li class="sidebar-item <?= ($segment == $menu['url']) ? 'active' : ''; ?>">
                            <a data-bs-target="#menu-<?= esc($menu['menu_id'], 'attr'); ?>" data-bs-toggle="collapse" class="sidebar-link collapsed" aria-expanded="<?= ($segment == $menu['url']) ? 'true' : 'false'; ?>">
                                <i class="align-middle" data-feather="<?= esc($menu['icon'], 'attr'); ?>"></i> <span class="align-middle"><?= esc($menu['title']); ?></span>
                            </a>
                            <ul id="menu-<?= esc($menu['menu_id'], 'attr'); ?>" class="sidebar-dropdown list-unstyled collapse <?= ($segment == $menu['url']) ? ' show' : ''; ?>" data-bs-parent="#sidebar">
                                <?php foreach ($SubMenu as $subMenu) : ?>
                                    <li class="sidebar-item <?= ($subsegment == $subMenu['url']) ? 'active' : ''; ?>">
                                        <a class="sidebar-link" href="<?= esc(base_url($menu['url'] . '/' . $subMenu['url']), 'attr'); ?>">
                                            <?= esc($subMenu['title']); ?>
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
