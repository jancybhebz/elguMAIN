<?php
$currentPath = trim((string) uri_string(), '/');
$navItems = [
    ['dashboard.view', 'Overview', 'business-permits', 'grid', static fn (string $path): bool => $path === 'business-permits' || $path === 'business-permits/dashboard'],
    ['establishments.view', 'Establishments', 'business-permits/establishments', 'briefcase', static fn (string $path): bool => str_starts_with($path, 'business-permits/establishments')],
    ['imports.manage', 'Imports', 'business-permits/imports', 'upload', static fn (string $path): bool => str_starts_with($path, 'business-permits/imports')],
    ['compliance.view', 'Compliance', 'business-permits/compliance', 'check-square', static fn (string $path): bool => $path === 'business-permits/compliance'],
    ['compliance.view', 'Compliance Monitor', 'business-permits/compliance-monitoring', 'activity', static fn (string $path): bool => str_starts_with($path, 'business-permits/compliance-monitoring')],
    ['inspections.view', 'Inspections (JIT)', 'business-permits/inspections', 'clipboard', static fn (string $path): bool => str_starts_with($path, 'business-permits/inspections')],
    ['notices.view', 'Compliance Notices', 'business-permits/compliance-notices', 'alert-triangle', static fn (string $path): bool => str_starts_with($path, 'business-permits/compliance-notices')],
    ['cases.view', 'Cases', 'business-permits/cases', 'folder', static fn (string $path): bool => str_starts_with($path, 'business-permits/cases')],
    ['notices.view', 'Notices', 'business-permits/notices', 'bell', static fn (string $path): bool => str_starts_with($path, 'business-permits/notices')],
    ['issuances.view', 'Issuances', 'business-permits/issuances', 'file-text', static fn (string $path): bool => str_starts_with($path, 'business-permits/issuances')],
    ['templates.view', 'Templates', 'business-permits/templates', 'layout', static fn (string $path): bool => str_starts_with($path, 'business-permits/templates')],
];
?>
<nav class="bp-subnav" aria-label="Business Permits sections">
    <?php foreach ($navItems as [$permission, $label, $url, $icon, $matcher]): ?>
        <?php if (in_array($permission, $businessPermissions ?? [], true)): ?>
            <?php $active = $matcher($currentPath); ?>
            <a class="bp-subnav__link<?= $active ? ' is-active' : ''; ?>" href="<?= base_url($url); ?>"<?= $active ? ' aria-current="page"' : ''; ?>>
                <i data-feather="<?= esc($icon, 'attr'); ?>" aria-hidden="true"></i>
                <span><?= esc($label); ?></span>
            </a>
        <?php endif; ?>
    <?php endforeach; ?>
    <?php if (in_array(1, \App\Models\ApplicationModel::resolveSessionRoleIds(), true)): ?>
        <?php $roleActive = str_starts_with($currentPath, 'business-permits/permissions'); ?>
        <a class="bp-subnav__link<?= $roleActive ? ' is-active' : ''; ?>" href="<?= base_url('business-permits/permissions'); ?>"<?= $roleActive ? ' aria-current="page"' : ''; ?>>
            <i data-feather="shield" aria-hidden="true"></i>
            <span>Role access</span>
        </a>
    <?php endif; ?>
</nav>
