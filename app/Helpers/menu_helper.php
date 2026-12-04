<?php

if (! function_exists('normalizeFeatherIcon')) {
    function normalizeFeatherIcon(?string $icon, string $fallback = 'circle'): string
    {
        $name = strtolower(trim((string) $icon));
        if ($name === '') {
            return $fallback;
        }

        $name = preg_replace('/^(?:fa[srldb]?\s+fa-|fa-|feather-)/', '', $name) ?? $name;
        $aliases = [
            'landmark'  => 'dollar-sign',
            'files'     => 'folder',
            'dashboard' => 'home',
            'cog'       => 'settings',
            'gear'      => 'settings',
            'building'  => 'briefcase',
            'wallet'    => 'credit-card',
            'receipt'   => 'file-text',
        ];

        $name = $aliases[$name] ?? $name;
        return preg_match('/\A[a-z0-9-]+\z/', $name) === 1 ? $name : $fallback;
    }
}

function getMenu($menu_category_id, $role)
{
    $categoryId = (int) $menu_category_id;
    $roleIds    = array_values(array_unique(array_filter(
        array_map('intval', is_array($role) ? $role : [$role]),
        static fn (int $id): bool => $id > 0
    )));
    if ($categoryId <= 0 || $roleIds === []) {
        return [];
    }

    $db   = \Config\Database::connect();
    $rows = $db->table('user_menu')
        ->select('user_menu.id, user_menu.menu_category, user_menu.title, user_menu.url, user_menu.icon, user_menu.parent, user_menu.id AS menu_id')
        ->join('user_access', 'user_menu.id = user_access.menu_id')
        ->where('user_menu.menu_category', $categoryId)
        ->whereIn('user_access.role_id', $roleIds)
        ->orderBy('user_menu.id', 'ASC')
        ->get()->getResultArray();

    $menus = [];
    $seen  = [];
    foreach ($rows as $row) {
        $id = (int) ($row['id'] ?? 0);
        if ($id > 0 && ! isset($seen[$id])) {
            $seen[$id] = true;
            $menus[]   = $row;
        }
    }

    return $menus;
}

function getSubMenu($menu_id, $role)
{
    $menuId  = (int) $menu_id;
    $roleIds = array_values(array_unique(array_filter(
        array_map('intval', is_array($role) ? $role : [$role]),
        static fn (int $id): bool => $id > 0
    )));
    if ($menuId <= 0 || $roleIds === []) {
        return [];
    }

    $db   = \Config\Database::connect();
    $rows = $db->table('user_submenu')
        ->select('user_submenu.id, user_submenu.menu, user_submenu.title, user_submenu.url, user_submenu.id AS submenu_id')
        ->join('user_access', 'user_submenu.id = user_access.submenu_id')
        ->where('user_submenu.menu', $menuId)
        ->whereIn('user_access.role_id', $roleIds)
        ->orderBy('user_submenu.id', 'ASC')
        ->get()->getResultArray();

    $submenus = [];
    $seen     = [];
    foreach ($rows as $row) {
        $id = (int) ($row['id'] ?? 0);
        if ($id > 0 && ! isset($seen[$id])) {
            $seen[$id]  = true;
            $submenus[] = $row;
        }
    }

    return $submenus;
}
