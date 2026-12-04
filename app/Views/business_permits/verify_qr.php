<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>BPLO Notice &amp; Compliance Verification</title>
    <link href="<?= base_url('assets/css/bootstrap.min.css'); ?>" rel="stylesheet">
</head>
<body class="bg-light py-5">
<div class="container" style="max-width: 680px;">
    <div class="card shadow-sm">
        <div class="card-header bg-dark text-white">
            <h1 class="h5 mb-0">Business Permit &amp; Licensing Office — Official Verification</h1>
        </div>
        <div class="card-body">
            <?php if ($record === null): ?>
                <div class="alert alert-danger mb-0">
                    No official BPLO issuance matched verification token <code><?= esc($token); ?></code>.
                </div>
            <?php else: ?>
                <div class="alert alert-success">
                    <strong>Verified Authentic Issuance</strong> &bull; Control No.: <strong><?= esc($record['notice_control_no']); ?></strong>
                </div>
                <dl class="row mb-0">
                    <dt class="col-sm-4">Issuance Type</dt>
                    <dd class="col-sm-8"><?= esc($noticeTypes[$record['notice_type']]['label'] ?? $record['notice_type']); ?></dd>
                    <dt class="col-sm-4">Business Name</dt>
                    <dd class="col-sm-8"><?= esc($record['business_name']); ?></dd>
                    <dt class="col-sm-4">Permit No.</dt>
                    <dd class="col-sm-8"><?= esc($record['permit_no'] ?: 'N/A'); ?></dd>
                    <dt class="col-sm-4">Date Issued</dt>
                    <dd class="col-sm-8"><?= esc($record['issue_date']); ?></dd>
                    <dt class="col-sm-4">Notice Status</dt>
                    <dd class="col-sm-8"><strong><?= esc($record['status']); ?></strong></dd>
                    <dt class="col-sm-4">Live Compliance Status</dt>
                    <dd class="col-sm-8"><?= esc($statuses[$record['compliance_status']] ?? $record['compliance_status']); ?></dd>
                    <dt class="col-sm-4">Permit Status</dt>
                    <dd class="col-sm-8"><strong><?= esc($record['permit_status']); ?></strong> <?= (int) $record['has_renewal_hold'] === 1 ? '<span class="badge bg-danger ms-1">Renewal Hold</span>' : ''; ?></dd>
                </dl>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>
