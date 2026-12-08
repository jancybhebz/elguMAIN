<?php
$preferences = $SystemPreferences ?? ['application_name' => 'Municipal Government of Paete', 'favicon_path' => null, 'logo_path' => null];
$loginThemeService = new \App\Services\UiThemeService();
$loginThemeResolved = $loginThemeService->resolveFromPreferences($preferences);
$loginThemeConfig = $loginThemeResolved['config'];
$isShowcaseLogin = ($loginThemeConfig['login_style'] ?? 'classic') === 'kiosk-showcase';
$loginBodyClasses = 'auth-page ' . $loginThemeService->getBodyClasses($loginThemeConfig) . ($isShowcaseLogin ? ' auth-showcase' : '');
$loginPanelClasses = 'auth-panel' . ($isShowcaseLogin && ! empty($loginThemeConfig['login_glass_card']) ? ' auth-panel--glass' : '');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Sign in to the <?= esc($preferences['application_name'], 'attr'); ?> administration portal.">
    <title>Sign in | <?= esc($preferences['application_name']); ?></title>
    <link rel="shortcut icon" href="<?= esc(! empty($preferences['favicon_path']) ? base_url($preferences['favicon_path']) : base_url('favicon.ico'), 'attr'); ?>">
    <link href="<?= base_url('assets/css/bootstrap.min.css'); ?>" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="<?= base_url('assets/css/app.css'); ?>" rel="stylesheet">
    <link href="<?= base_url('assets/css/layout-tuning.css'); ?>" rel="stylesheet">
    <link href="<?= base_url('assets/css/login.css'); ?>" rel="stylesheet">
    <link href="<?= base_url('assets/css/ui-theme.css'); ?>?v=<?= @filemtime(FCPATH . 'assets/css/ui-theme.css') ?: '1'; ?>" rel="stylesheet">
    <style <?= csp_style_nonce() ?>><?= $loginThemeService->renderCssVariables($loginThemeConfig); ?></style>
</head>
<body class="<?= esc($loginBodyClasses, 'attr'); ?>">
    <?php if ($isShowcaseLogin && ! empty($loginThemeConfig['login_grid_overlay'])) : ?>
        <div class="auth-grid-overlay" aria-hidden="true"></div>
    <?php endif; ?>
    <main class="auth-layout">
        <section class="<?= esc($loginPanelClasses, 'attr'); ?>" aria-labelledby="signInTitle">
            <?php if ($isShowcaseLogin && ! empty($loginThemeConfig['login_badge_text'])) : ?>
                <div class="auth-showcase-badge"><?= esc($loginThemeConfig['login_badge_text']); ?></div>
            <?php endif; ?>
            <a class="auth-brand" href="<?= base_url(); ?>" aria-label="<?= esc($preferences['application_name'], 'attr'); ?> home">
                <?php if (! empty($preferences['logo_path'])) : ?>
                    <img class="auth-brand__logo" src="<?= esc(base_url($preferences['logo_path']), 'attr'); ?>" alt="">
                <?php else : ?>
                    <span class="auth-brand__mark" aria-hidden="true">P</span>
                <?php endif; ?>
                <span class="auth-brand__name"><?= esc($preferences['application_name']); ?></span>
            </a>

            <?= $this->include('components/alerts'); ?>

            <header class="auth-heading">
                <h1 id="signInTitle">Sign in</h1>
                <p>Use your municipal account to continue.</p>
            </header>

            <form class="auth-form" action="<?= base_url('login'); ?>" method="post">
                <?= csrf_field(); ?>
                <div class="auth-field">
                    <label class="form-label" for="inputEmail">Email</label>
                    <input class="form-control" id="inputEmail" type="email" name="inputEmail" placeholder="Enter your email" autocomplete="username" value="<?= esc(old('inputEmail') ?? '', 'attr'); ?>" required autofocus>
                </div>
                <div class="auth-field">
                    <label class="form-label" for="inputPassword">Password</label>
                    <input class="form-control" id="inputPassword" type="password" name="inputPassword" placeholder="Enter your password" autocomplete="current-password" required>
                </div>
                <button type="submit" class="btn btn-primary auth-submit">
                    <span>Sign in</span>
                    <i data-feather="arrow-right" aria-hidden="true"></i>
                </button>
            </form>

            <?php if (! empty($ssoEnabled)) : ?>
                <div class="auth-divider" role="separator"><span>or</span></div>
                <a class="btn btn-outline-secondary auth-sso" href="<?= base_url('auth/sso/login'); ?>">
                    <svg width="18" height="18" viewBox="0 0 21 21" aria-hidden="true">
                        <rect x="1" y="1" width="9" height="9" fill="#f25022"/>
                        <rect x="11" y="1" width="9" height="9" fill="#7fba00"/>
                        <rect x="1" y="11" width="9" height="9" fill="#00a4ef"/>
                        <rect x="11" y="11" width="9" height="9" fill="#ffb900"/>
                    </svg>
                    <span><?= esc($ssoButtonLabel ?? 'Sign in with Microsoft'); ?></span>
                </a>
            <?php endif; ?>

            <?php if (! empty($entraOidcEnabled)) : ?>
                <div class="mt-2">
                    <a class="btn btn-outline-primary auth-sso w-100" href="<?= base_url('auth/entra/login'); ?>">
                        <span>Sign in with Microsoft 365 (Entra ID)</span>
                    </a>
                </div>
            <?php endif; ?>

            <?php if (filter_var(env('CIMS_PUBLIC_PORTAL_ENABLED', false), FILTER_VALIDATE_BOOLEAN)) : ?>
                <p class="auth-registration">Need a citizen account? <a href="<?= base_url('citizen-portal/register'); ?>">Create one</a></p>
            <?php endif; ?>
        </section>
        <footer class="auth-footer">
            <span><?= esc($SystemPreferences['footer_text'] ?? $preferences['application_name']); ?></span>
            <span>&copy; <?= date('Y'); ?></span>
        </footer>
    </main>
    <script src="<?= base_url('assets/js/app.js'); ?>"></script>
</body>
</html>
