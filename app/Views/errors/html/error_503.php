<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Scheduled Maintenance</title>
    <link href="<?= base_url('assets/css/bootstrap.min.css'); ?>" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center justify-content-center min-vh-100">
    <div class="card border-0 shadow-sm text-center p-4" style="max-width:480px;">
        <div class="card-body">
            <span class="badge bg-warning text-dark mb-3">503 Maintenance Mode</span>
            <h1 class="h4 fw-bold mb-2">System Maintenance in Progress</h1>
            <p class="text-muted mb-4"><?= esc($message ?? 'The system is currently undergoing scheduled maintenance.'); ?></p>
            <a href="<?= base_url('login'); ?>" class="btn btn-outline-primary btn-sm">Administrator Sign In</a>
        </div>
    </div>
</body>
</html>
