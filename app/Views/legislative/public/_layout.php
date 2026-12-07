<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title ?? 'Paete Public Ordinances') ?></title>
    <link href="<?= base_url('assets/css/bootstrap.min.css') ?>" rel="stylesheet">
    <link href="<?= base_url('assets/css/app.css') ?>" rel="stylesheet">
</head>
<body class="bg-light">
    <header class="bg-white border-bottom shadow-sm">
        <div class="container py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
            <a href="<?= site_url('ordinances') ?>" class="text-decoration-none text-dark fw-bold fs-5">
                Sangguniang Bayan of Paete &mdash; Public Legislative Portal
            </a>
            <nav class="d-flex gap-3">
                <a href="<?= site_url('ordinances') ?>" class="text-decoration-none">Enacted Archive</a>
                <a href="<?= site_url('ordinances?tab=hearings') ?>" class="text-decoration-none">Public Hearings</a>
                <a href="<?= site_url('login') ?>" class="text-decoration-none text-muted">Staff Login</a>
            </nav>
        </div>
    </header>
    <main class="container py-4">
        <?= $this->renderSection('content') ?>
    </main>
</body>
</html>
