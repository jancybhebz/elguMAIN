<?php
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
    <div>
        <a class="btn btn-sm btn-outline-secondary" href="<?= site_url('ordinances') ?>" target="_blank" rel="noopener">Public Ordinances Portal</a>
    </div>
</div>
