<?php
$perms = $misoPermissions ?? [];
$uriPath = trim(uri_string(), '/');
$isActive = static fn (string $prefix): bool => $uriPath === $prefix || str_starts_with($uriPath, $prefix . '/');
?>
<link href="<?= base_url('assets/miso/css/miso-helpdesk.css'); ?>" rel="stylesheet">
<nav class="miso-nav" aria-label="MISO Helpdesk navigation">
    <?php if (in_array('miso.dashboard.view', $perms, true)): ?>
        <a class="nav-link <?= $isActive('miso/dashboard') ? 'active' : ''; ?>" href="<?= base_url('miso/dashboard'); ?>">
            <i data-feather="grid" aria-hidden="true"></i><span>Command Center</span>
        </a>
    <?php endif; ?>
    <?php if (in_array('miso.portal.view', $perms, true) || in_array('miso.ticket.view_own', $perms, true)): ?>
        <a class="nav-link <?= $isActive('miso/my-dashboard') ? 'active' : ''; ?>" href="<?= base_url('miso/my-dashboard'); ?>">
            <i data-feather="user" aria-hidden="true"></i><span>My Requests</span>
        </a>
    <?php endif; ?>
    <a class="nav-link <?= $isActive('miso/tickets') ? 'active' : ''; ?>" href="<?= base_url('miso/tickets'); ?>">
        <i data-feather="list" aria-hidden="true"></i><span>Tickets</span>
    </a>
    <?php if (in_array('miso.approval.review', $perms, true)): ?>
        <a class="nav-link <?= $isActive('miso/approvals') ? 'active' : ''; ?>" href="<?= base_url('miso/approvals'); ?>">
            <i data-feather="check-square" aria-hidden="true"></i><span>Approvals</span>
        </a>
    <?php endif; ?>
    <?php if (in_array('miso.asset.manage', $perms, true) || in_array('miso.parts.manage', $perms, true)): ?>
        <a class="nav-link <?= $isActive('miso/assets') ? 'active' : ''; ?>" href="<?= base_url('miso/assets'); ?>">
            <i data-feather="hard-drive" aria-hidden="true"></i><span>IT Assets &amp; Inventory</span>
        </a>
    <?php endif; ?>
    <?php if (in_array('miso.maintenance.manage', $perms, true) || in_array('miso.network.manage', $perms, true)): ?>
        <a class="nav-link <?= $isActive('miso/maintenance') ? 'active' : ''; ?>" href="<?= base_url('miso/maintenance'); ?>">
            <i data-feather="calendar" aria-hidden="true"></i><span>PM &amp; Network</span>
        </a>
    <?php endif; ?>
    <a class="nav-link <?= $isActive('miso/knowledge') ? 'active' : ''; ?>" href="<?= base_url('miso/knowledge'); ?>">
        <i data-feather="book-open" aria-hidden="true"></i><span>Knowledge Base</span>
    </a>
    <?php if (in_array('miso.reports.view_all', $perms, true)): ?>
        <a class="nav-link <?= $isActive('miso/reports') ? 'active' : ''; ?>" href="<?= base_url('miso/reports'); ?>">
            <i data-feather="bar-chart-2" aria-hidden="true"></i><span>Reports</span>
        </a>
    <?php endif; ?>
    <?php if (in_array('miso.settings.manage', $perms, true) || in_array('miso.sla.manage', $perms, true) || in_array('miso.audit.view', $perms, true)): ?>
        <a class="nav-link <?= $isActive('miso/settings') ? 'active' : ''; ?>" href="<?= base_url('miso/settings'); ?>">
            <i data-feather="settings" aria-hidden="true"></i><span>Settings</span>
        </a>
    <?php endif; ?>
</nav>
