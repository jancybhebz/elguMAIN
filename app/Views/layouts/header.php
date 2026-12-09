<?php $shellName = $SystemPreferences['application_name'] ?? 'Municipal Government of Paete'; ?>
<header class="admin-topbar">
    <a class="admin-topbar__brand d-flex align-items-center gap-2 text-decoration-none" href="<?= base_url(); ?>">
        <?php if (! empty($SystemPreferences['logo_path'])) : ?>
            <img src="<?= esc(base_url($SystemPreferences['logo_path']), 'attr'); ?>" alt="" class="application-logo application-logo--topbar">
        <?php else : ?>
            <span class="admin-sidebar__brand-mark" style="width:30px;height:30px;flex:0 0 30px;font-size:0.9rem;" aria-hidden="true">P</span>
        <?php endif; ?>
        <span class="text-truncate"><?= esc($shellName); ?></span>
    </a>
    <div class="admin-topbar__spacer"></div>
    <a href="<?= base_url('messages'); ?>" class="btn btn-sm btn-link text-secondary position-relative me-1" title="Internal Messages" aria-label="Internal Messages">
        <i data-feather="mail" aria-hidden="true"></i>
    </a>
    <div class="dropdown me-1">
        <button class="btn btn-sm btn-link text-secondary position-relative dropdown-toggle" type="button" id="notifBellBtn" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Notifications" title="Notifications">
            <i data-feather="bell" aria-hidden="true"></i>
            <span class="position-absolute top-0 start-100 translate-middle badge rounded-pill bg-danger d-none" id="notifBellBadge">0</span>
        </button>
        <div class="dropdown-menu dropdown-menu-end p-0" aria-labelledby="notifBellBtn" style="width:320px;max-width:90vw;">
            <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
                <strong class="small">Notifications</strong>
                <a href="<?= base_url('notifications'); ?>" class="small text-decoration-none">View all</a>
            </div>
            <div id="notifDropdownItems" class="list-group list-group-flush small" style="max-height:280px;overflow:auto;">
                <div class="p-3 text-muted text-center">Loading...</div>
            </div>
        </div>
    </div>
    <div class="dropdown admin-scale">
        <button class="admin-scale__toggle dropdown-toggle" type="button" id="layoutScaleMenu" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-expanded="false" aria-label="Layout scale" title="Scale entire layout (root rem)">
            <i data-feather="sliders" aria-hidden="true"></i>
            <span class="admin-scale__badge" data-scale-badge>100%</span>
        </button>
        <div class="dropdown-menu dropdown-menu-end admin-scale__menu" aria-labelledby="layoutScaleMenu">
            <div class="admin-scale__header">
                <strong>Layout scale</strong>
                <span class="admin-scale__value" data-scale-readout>100% &middot; 16px</span>
            </div>
            <div class="admin-scale__lever">
                <button type="button" class="admin-scale__step" data-scale-step="-5" aria-label="Decrease layout scale">&minus;</button>
                <input type="range" class="form-range admin-scale__slider" min="75" max="125" step="5" value="100" aria-label="Layout scale percentage" data-scale-slider>
                <button type="button" class="admin-scale__step" data-scale-step="5" aria-label="Increase layout scale">+</button>
            </div>
            <div class="admin-scale__presets" role="group" aria-label="Scale presets">
                <button type="button" class="admin-scale__preset" data-scale-preset="85">85%</button>
                <button type="button" class="admin-scale__preset" data-scale-preset="95">95%</button>
                <button type="button" class="admin-scale__preset" data-scale-preset="100">100%</button>
                <button type="button" class="admin-scale__preset" data-scale-preset="110">110%</button>
                <button type="button" class="admin-scale__preset" data-scale-preset="120">120%</button>
            </div>
            <?php if (! empty($uiThemeConfig['allow_user_override'])) : ?>
                <div class="mt-2 pt-2 border-top">
                    <div class="small fw-semibold mb-1">Display density</div>
                    <div class="admin-scale__presets" role="group" aria-label="Display density">
                        <button type="button" class="admin-scale__preset" data-ui-density-btn="table">Table</button>
                        <button type="button" class="admin-scale__preset" data-ui-density-btn="compact">Compact</button>
                        <button type="button" class="admin-scale__preset" data-ui-density-btn="touch">Touch</button>
                    </div>
                </div>
            <?php endif; ?>
            <div class="admin-scale__footer">
                <small class="admin-scale__hint">Root <code>&lt;html&gt;</code> rem lever</small>
                <button type="button" class="admin-scale__reset" data-scale-reset>Reset</button>
            </div>
        </div>
    </div>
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
