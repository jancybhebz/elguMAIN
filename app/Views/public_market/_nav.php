<nav class="d-flex flex-wrap gap-2 mb-3" aria-label="Public Market sections">
<?php if (in_array('dashboard.view', $marketPermissions ?? [], true)): ?><a class="btn btn-sm btn-outline-secondary" href="<?= base_url('public-market'); ?>">Overview</a><?php endif; ?>
<?php if (in_array('stalls.view', $marketPermissions ?? [], true)): ?><a class="btn btn-sm btn-outline-secondary" href="<?= base_url('public-market/sections'); ?>">Sections</a><a class="btn btn-sm btn-outline-secondary" href="<?= base_url('public-market/stalls'); ?>">Stalls</a><?php endif; ?>
<?php if (in_array('tenants.view', $marketPermissions ?? [], true)): ?><a class="btn btn-sm btn-outline-secondary" href="<?= base_url('public-market/tenants'); ?>">Tenants</a><?php endif; ?>
<?php if (in_array('assignments.view', $marketPermissions ?? [], true)): ?><a class="btn btn-sm btn-outline-secondary" href="<?= base_url('public-market/assignments'); ?>">Assignments</a><?php endif; ?>
<?php if (in_array('permissions.manage', $marketPermissions ?? [], true)): ?><a class="btn btn-sm btn-outline-secondary" href="<?= base_url('public-market/permissions'); ?>">Permissions</a><?php endif; ?>
</nav>
