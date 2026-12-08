<?php
$portalPreferences = (new \App\Models\ApplicationModel())->getSystemPreferences();
$portalThemeService = new \App\Services\UiThemeService();
$portalThemeResolved = $portalThemeService->resolveFromPreferences($portalPreferences);
$portalThemeConfig = $portalThemeResolved['config'];
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title ?? 'Citizen Portal'); ?> | Municipal Government of Paete</title>
    <link href="<?= base_url('assets/css/app.css'); ?>" rel="stylesheet">
    <link href="<?= base_url('assets/css/layout-tuning.css'); ?>" rel="stylesheet">
    <link href="<?= base_url('assets/css/ui-theme.css'); ?>?v=<?= @filemtime(FCPATH . 'assets/css/ui-theme.css') ?: '1'; ?>" rel="stylesheet">
    <style <?= csp_style_nonce() ?>><?= $portalThemeService->renderCssVariables($portalThemeConfig); ?></style>
</head>
<body class="bg-light <?= esc($portalThemeService->getBodyClasses($portalThemeConfig), 'attr'); ?>">
    <header class="bg-white border-bottom">
        <div class="container py-2 d-flex flex-wrap align-items-center justify-content-between gap-2">
            <a class="text-decoration-none text-dark fw-semibold d-inline-flex align-items-center" href="<?= base_url('citizen-portal'); ?>"><?php if (!empty($portalPreferences['logo_path'])) : ?><img class="application-logo application-logo--portal me-2" src="<?= esc(base_url($portalPreferences['logo_path']), 'attr'); ?>" alt=""><?php endif; ?><?= esc($portalPreferences['application_name'] ?? 'Municipal Citizen Portal'); ?></a>
            <nav class="d-flex flex-wrap gap-3" aria-label="Citizen portal">
                <a href="<?= base_url('citizen-portal'); ?>">Overview</a>
                <a href="<?= base_url('citizen-portal/profile'); ?>">Profile</a>
                <a href="<?= base_url('citizen-portal/appointments'); ?>">Appointments</a>
                <a href="<?= base_url('citizen-portal/certificates'); ?>">Certificates</a>
                <a href="<?= base_url('citizen-portal/notifications'); ?>">Notifications</a>
                <a href="<?= base_url('citizen-portal/requests'); ?>">Requests</a>
                <a href="<?= base_url('citizen-portal/waterworks'); ?>">Waterworks</a>
            </nav>
            <form action="<?= base_url('logout'); ?>" method="post"><?= csrf_field(); ?><button class="btn btn-sm btn-outline-secondary" type="submit">Sign out</button></form>
        </div>
    </header>
    <main class="container py-4">
        <?php if ($message = session()->getFlashdata('notif_success')) : ?><div class="alert alert-success" role="status"><?= esc($message); ?></div><?php endif; ?>
        <?php if ($message = session()->getFlashdata('notif_error')) : ?><div class="alert alert-danger" role="alert"><?= esc($message); ?></div><?php endif; ?>
        <?= $this->renderSection('content'); ?>
    </main>
</body>
</html>
