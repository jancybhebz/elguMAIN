<?php
$uri = service('uri');
$seg2 = $uri->getSegment(2) ?: 'dashboard';
$roles = $legisRoles ?? [];
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 pb-2 border-bottom">
    <div>
        <h4 class="mb-0 fw-semibold">Sangguniang Bayan — Legislative Management (RA 7160)</h4>
        <div class="small text-muted">
            Municipal Government of Paete
            <?php if (! empty($roles)): ?>
                &middot; Active Roles: <span class="badge bg-primary-subtle text-primary"><?= esc(implode(', ', $roles)) ?></span>
            <?php elseif (! empty($isSysAdmin)): ?>
                &middot; <span class="badge bg-dark">System Administrator</span>
            <?php endif; ?>
        </div>
    </div>
    <ul class="nav nav-pills gap-1">
        <li class="nav-item">
            <a class="nav-link <?= $seg2 === 'dashboard' ? 'active' : '' ?>" href="<?= site_url('sb-legislative/dashboard') ?>">Dashboard</a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $seg2 === 'measures' ? 'active' : '' ?>" href="<?= site_url('sb-legislative/measures') ?>">Measures</a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $seg2 === 'committees' ? 'active' : '' ?>" href="<?= site_url('sb-legislative/committees') ?>">Committees</a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $seg2 === 'sessions' ? 'active' : '' ?>" href="<?= site_url('sb-legislative/sessions') ?>">Sessions &amp; Plenary</a>
        </li>
        <li class="nav-item">
            <a class="nav-link <?= $seg2 === 'transmittals' ? 'active' : '' ?>" href="<?= site_url('sb-legislative/transmittals') ?>">Transmittals &amp; SLA</a>
        </li>
        <li class="nav-item">
            <a class="nav-link" href="<?= site_url('ordinances') ?>" target="_blank" rel="noopener">Public Portal</a>
        </li>
    </ul>
</div>
