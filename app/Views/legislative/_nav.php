<?php
$perms = $legisPermissions ?? [];
$uri = service('uri')->getPath();
$navItems = [
    ['label' => 'Dashboard', 'url' => 'legislative', 'perm' => 'legis.dashboard.view'],
    ['label' => 'Measures', 'url' => 'legislative/measures', 'perm' => 'legis.measures.view'],
    ['label' => 'Committees', 'url' => 'legislative/committees', 'perm' => 'legis.committees.view'],
    ['label' => 'Referrals', 'url' => 'legislative/committees/referrals', 'perm' => 'legis.committees.view'],
    ['label' => 'SB Sessions', 'url' => 'legislative/sessions', 'perm' => 'legis.sessions.view'],
    ['label' => 'Preferences', 'url' => 'legislative/preferences', 'perm' => 'legis.settings.manage'],
    ['label' => 'Permissions', 'url' => 'legislative/permissions', 'perm' => 'legis.permissions.manage'],
];
?>
<div class="mb-3 d-flex flex-wrap gap-2 border-bottom pb-2">
    <?php foreach ($navItems as $item): ?>
        <?php if ($item['perm'] === '' || in_array($item['perm'], $perms, true)): ?>
            <?php $active = trim($uri, '/') === $item['url']; ?>
            <a href="<?= base_url($item['url']); ?>" class="btn btn-sm <?= $active ? 'btn-primary' : 'btn-outline-secondary'; ?>">
                <?= esc($item['label']); ?>
            </a>
        <?php endif; ?>
    <?php endforeach; ?>
</div>
