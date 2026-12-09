<?php
$currentPath = trim((string) uri_string(), '/');
$navItems = [
    ['dashboard.view', 'Overview', 'waterworks', 'grid', static fn (string $path): bool => $path === 'waterworks' || $path === 'waterworks/dashboard'],
    ['customers.view', 'Consumer accounts', 'waterworks/customers', 'users', static fn (string $path): bool => str_starts_with($path, 'waterworks/customers')],
    ['requests.view', 'Service requests', 'waterworks/requests', 'inbox', static fn (string $path): bool => str_starts_with($path, 'waterworks/requests')],
    ['billing.view', 'Billing and ledger', 'waterworks/ledger', 'file-text', static fn (string $path): bool => str_starts_with($path, 'waterworks/ledger') || str_starts_with($path, 'waterworks/billing')],
    ['requests.complete', 'Work orders', 'waterworks/work-orders', 'tool', static fn (string $path): bool => str_starts_with($path, 'waterworks/work-orders')],
    ['rates.manage', 'Rates and officers', 'waterworks/rates', 'sliders', static fn (string $path): bool => str_starts_with($path, 'waterworks/rates')],
    ['links.review', 'Citizen links', 'waterworks/links', 'link', static fn (string $path): bool => str_starts_with($path, 'waterworks/links')],
    ['imports.manage', 'Legacy import', 'waterworks/imports', 'upload', static fn (string $path): bool => str_starts_with($path, 'waterworks/imports')],
    ['permissions.manage', 'Permissions', 'waterworks/permissions', 'shield', static fn (string $path): bool => str_starts_with($path, 'waterworks/permissions')],
];
?>
<nav class="app-subnav mb-3" aria-label="Waterworks sections">
    <?php foreach ($navItems as [$permission, $label, $url, $icon, $matcher]): ?>
        <?php if (in_array($permission, $waterworksPermissions ?? [], true)): ?>
            <?php $active = $matcher($currentPath); ?>
            <a class="app-subnav__link<?= $active ? ' is-active' : ''; ?>" href="<?= base_url($url); ?>"<?= $active ? ' aria-current="page"' : ''; ?>>
                <i data-feather="<?= esc($icon, 'attr'); ?>" aria-hidden="true"></i>
                <span><?= esc($label); ?></span>
            </a>
        <?php endif; ?>
    <?php endforeach; ?>
</nav>
