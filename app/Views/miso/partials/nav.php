<?php
$perms = $misoPermissions ?? [];
$uri = service('uri')->getPath();
$items = [
    ['url' => 'miso/dashboard', 'label' => 'Admin Dashboard', 'icon' => 'grid', 'perm' => 'miso.dashboard.view'],
    ['url' => 'miso/my-dashboard', 'label' => 'My IT Requests', 'icon' => 'life-buoy', 'perm' => 'miso.portal.view'],
    ['url' => 'miso/tickets', 'label' => 'Tickets', 'icon' => 'inbox', 'perm' => 'miso.ticket.view_all'],
    ['url' => 'miso/approvals', 'label' => 'Approvals', 'icon' => 'check-square', 'perm' => 'miso.approval.review'],
    ['url' => 'miso/assets', 'label' => 'Assets & Parts', 'icon' => 'cpu', 'perm' => 'miso.asset.manage'],
    ['url' => 'miso/maintenance', 'label' => 'Maintenance & Net', 'icon' => 'calendar', 'perm' => 'miso.maintenance.manage'],
    ['url' => 'miso/reports', 'label' => 'Reports', 'icon' => 'bar-chart-2', 'perm' => 'miso.reports.view_all'],
    ['url' => 'miso/knowledge', 'label' => 'Knowledge Base', 'icon' => 'book-open', 'perm' => 'miso.portal.view'],
    ['url' => 'miso/settings', 'label' => 'Settings', 'icon' => 'settings', 'perm' => 'miso.settings.manage'],
];
?>
<div class="miso-subnav">
    <?php foreach ($items as $item): ?>
        <?php if (in_array($item['perm'], $perms, true) || ($item['perm'] === 'miso.portal.view' && in_array('miso.dashboard.view', $perms, true))): ?>
            <?php $active = str_starts_with(trim($uri, '/'), $item['url']); ?>
            <a href="<?= base_url($item['url']); ?>" class="btn btn-sm <?= $active ? 'btn-primary' : 'btn-outline-secondary'; ?>">
                <i data-feather="<?= esc($item['icon']); ?>" class="me-1" style="width:14px;height:14px;"></i>
                <?= esc($item['label']); ?>
            </a>
        <?php endif; ?>
    <?php endforeach; ?>
</div>
