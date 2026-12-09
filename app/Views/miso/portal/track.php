<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title ?? 'MISO Ticket Tracker'); ?></title>
    <link href="<?= base_url('assets/css/bootstrap.min.css'); ?>" rel="stylesheet">
</head>
<body class="bg-light py-5">
<div class="container" style="max-width:720px;">
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-primary text-white fw-semibold">MISO Service Ticket Verification</div>
        <div class="card-body">
            <?php if (empty($ticket)): ?>
                <div class="alert alert-warning mb-0">This tracking link is invalid, expired, or has been revoked.</div>
            <?php else: ?>
                <h4 class="mb-1"><?= esc($ticket['ticket_number']); ?></h4>
                <p class="text-muted mb-3"><?= esc($ticket['subject']); ?></p>
                <div class="row g-2 mb-3">
                    <div class="col-6"><strong>Status:</strong> <span class="badge bg-info text-dark"><?= esc(str_replace('_', ' ', $ticket['status'])); ?></span></div>
                    <div class="col-6"><strong>SLA:</strong> <span class="badge bg-secondary"><?= esc($ticket['sla_status']); ?></span></div>
                    <div class="col-6"><strong>Office:</strong> <?= esc($ticket['office_name'] ?? '—'); ?></div>
                    <div class="col-6"><strong>Submitted:</strong> <?= esc($ticket['submitted_at']); ?></div>
                </div>
                <h6>Status Timeline</h6>
                <ul class="list-group list-group-flush">
                    <?php foreach (($ticket['timeline'] ?? []) as $ev): ?>
                        <li class="list-group-item px-0 d-flex justify-content-between">
                            <span><?= esc(str_replace('_', ' ', $ev['to_status'])); ?></span>
                            <small class="text-muted"><?= esc($ev['created_at']); ?></small>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>
