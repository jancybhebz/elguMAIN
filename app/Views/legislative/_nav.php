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
<nav class="legis-nav mb-3" aria-label="Legislative module navigation">
    <div class="legis-nav-links">
    <?php foreach ($navItems as $item): ?>
        <?php if ($item['perm'] === '' || in_array($item['perm'], $perms, true)): ?>
            <?php
            $currentPath = trim($uri, '/');
            $active = $currentPath === $item['url'];
            if ($item['url'] === 'legislative') {
                $active = $active || $currentPath === 'legislative/dashboard';
            } elseif ($item['url'] === 'legislative/measures' || $item['url'] === 'legislative/sessions') {
                $active = $active || str_starts_with($currentPath, $item['url'] . '/');
            }
            ?>
            <a href="<?= base_url($item['url']); ?>" class="legis-nav-link <?= $active ? 'is-active' : ''; ?>" <?= $active ? 'aria-current="page"' : ''; ?>>
                <?= esc($item['label']); ?>
            </a>
        <?php endif; ?>
    <?php endforeach; ?>
    </div>
</nav>
