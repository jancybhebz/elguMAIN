<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title); ?></title>
    <link href="<?= base_url('assets/css/bootstrap.min.css'); ?>" rel="stylesheet">
</head>
<body class="bg-light py-5">
    <div class="container" style="max-width: 640px;">
        <div class="card shadow-sm">
            <div class="card-header bg-white py-3">
                <h5 class="mb-0">LGU Social Welfare — AICS Document Verification</h5>
            </div>
            <div class="card-body">
                <?php if ($valid && $record !== null): ?>
                    <div class="alert alert-success">
                        <strong>Authentic Certificate / Intake Record</strong>
                    </div>
                    <dl class="row mb-0">
                        <dt class="col-sm-4">Control No.</dt>
                        <dd class="col-sm-8 fw-bold"><?= esc($record['control_no']); ?></dd>
                        <dt class="col-sm-4">Status</dt>
                        <dd class="col-sm-8"><span class="badge bg-primary"><?= esc($record['status']); ?></span></dd>
                        <dt class="col-sm-4">Assistance Type</dt>
                        <dd class="col-sm-8"><?= esc($record['assistance_type']); ?></dd>
                        <dt class="col-sm-4">Beneficiary</dt>
                        <dd class="col-sm-8"><?= esc(substr((string) $record['first_name'], 0, 1) . '*** ' . $record['last_name']); ?></dd>
                        <dt class="col-sm-4">Barangay</dt>
                        <dd class="col-sm-8"><?= esc($record['barangay_name'] ?: '—'); ?></dd>
                        <dt class="col-sm-4">Approved Amount</dt>
                        <dd class="col-sm-8 fw-bold">₱<?= number_format((float) $record['amount_approved'], 2); ?></dd>
                    </dl>
                <?php else: ?>
                    <div class="alert alert-danger mb-0">
                        <strong>Verification Failed:</strong> Control number <code><?= esc($controlNo); ?></code> could not be verified or the QR signature is invalid.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</body>
</html>
