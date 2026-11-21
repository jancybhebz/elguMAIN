<nav class="navbar navbar-expand navbar-light navbar-bg">
    <a class="sidebar-toggle js-sidebar-toggle">
        <i class="hamburger align-self-center"></i>
    </a>

    <div class="navbar-collapse collapse">
        <ul class="navbar-nav navbar-align">
            <li class="nav-item dropdown">
                <a class="nav-icon dropdown-toggle" href="#" id="alertsDropdown" data-bs-toggle="dropdown">
                    <div class="position-relative">
                        <i class="align-middle" data-feather="bell"></i>
                    </div>
                </a>
                <div class="dropdown-menu dropdown-menu-lg dropdown-menu-end py-0" aria-labelledby="alertsDropdown">
                    <div class="dropdown-menu-header">
                        0 New Notifications
                    </div>
                    <div class="dropdown-menu-footer">
                        <a href="#" class="text-muted">Show all notifications</a>
                    </div>
                </div>
            </li>

            <li class="nav-item dropdown">
                <a class="nav-icon dropdown-toggle d-inline-block d-sm-none" href="#" data-bs-toggle="dropdown">
                    <i class="align-middle" data-feather="settings"></i>
                </a>
                <a class="nav-link dropdown-toggle d-none d-sm-inline-block" href="#" data-bs-toggle="dropdown">
                    <img src="<?= base_url('assets/images/avatar.png') ?>" class="avatar img-fluid rounded me-1" alt="<?= esc($user['fullname'] ?? 'User', 'attr'); ?>" /> <span class="text-dark"><?= esc($user['fullname'] ?? 'User'); ?></span>
                </a>
                <div class="dropdown-menu dropdown-menu-end">
                    <form action="<?= base_url('logout'); ?>" method="post" class="px-3">
                        <?= csrf_field(); ?>
                        <button class="dropdown-item" type="submit">Log out</button>
                    </form>
                </div>
            </li>
        </ul>
    </div>
</nav>
