<?php $shellName = $SystemPreferences['application_name'] ?? 'Municipal Government of Paete'; ?>
<header class="admin-topbar">
    <button class="admin-topbar__toggle sidebar-toggle js-sidebar-toggle" type="button" aria-label="Toggle navigation" title="Toggle navigation">
        <i class="hamburger align-self-center" aria-hidden="true"></i>
    </button>
    <a class="admin-topbar__brand" href="<?= base_url(); ?>">
        <?php if (! empty($SystemPreferences['logo_path'])) : ?><img src="<?= esc(base_url($SystemPreferences['logo_path']), 'attr'); ?>" alt="" class="application-logo application-logo--topbar"><?php endif; ?>
        <span><?= esc($shellName); ?></span>
    </a>
    <div class="admin-topbar__spacer"></div>
    <div class="dropdown">
        <button class="admin-user dropdown-toggle" type="button" id="userMenu" data-bs-toggle="dropdown" aria-expanded="false">
            <img src="<?= base_url('assets/images/avatar.png') ?>" class="admin-user__avatar" alt="">
            <span class="admin-user__details"><strong><?= esc($user['fullname'] ?? 'User'); ?></strong><small><?= esc($user['role_name'] ?? $user['role'] ?? ''); ?></small></span>
        </button>
        <div class="dropdown-menu dropdown-menu-end admin-user__menu" aria-labelledby="userMenu">
            <div class="admin-user__menu-heading"><strong><?= esc($user['fullname'] ?? 'User'); ?></strong><span><?= esc($user['role_name'] ?? $user['role'] ?? ''); ?></span></div>
            <div class="dropdown-divider"></div>
            <form action="<?= base_url('logout'); ?>" method="post">
                <?= csrf_field(); ?>
                <button class="dropdown-item" type="submit"><i data-feather="log-out" aria-hidden="true"></i><span>Log out</span></button>
            </form>
        </div>
    </div>
</header>
