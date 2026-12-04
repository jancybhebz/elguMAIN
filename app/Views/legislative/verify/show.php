<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title); ?></title>
    <link href="<?= base_url('assets/css/bootstrap.min.css'); ?>" rel="stylesheet">
</head>
<body class="bg-light">
<div class="container py-5" style="max-width: 900px;">
    <div class="card shadow-sm">
        <div class="card-header d-flex justify-content-between align-items-center bg-white">
            <div>
                <h4 class="mb-0">Sangguniang Bayan Legislative Verification</h4>
                <small class="text-muted"><?= esc($SystemPreferences['application_name'] ?? 'Municipal Government'); ?></small>
            </div>
            <?php if ($valid): ?>
                <span class="badge bg-success fs-6 px-3 py-2">VERIFIED AUTHENTIC</span>
            <?php else: ?>
                <span class="badge bg-danger fs-6 px-3 py-2">INVALID / UNVERIFIED</span>
            <?php endif; ?>
        </div>
        <div class="card-body">
            <?php if (! $valid || $measure === null): ?>
                <div class="alert alert-danger mb-0">
                    The legislative QR token (<code><?= esc($qrHash); ?></code>) does not match any authentic enacted measure in the official registry.
                </div>
            <?php else: ?>
                <div class="row g-3 mb-4">
                    <div class="col-md-6">
                        <div class="text-muted small">Official Measure Number</div>
                        <div class="fw-bold fs-5"><?= esc($measure['measure_no']); ?></div>
                    </div>
                    <div class="col-md-3">
                        <div class="text-muted small">Type</div>
                        <div class="fw-semibold"><?= esc($measure['type']); ?></div>
                    </div>
                    <div class="col-md-3">
                        <div class="text-muted small">Enacted Date</div>
                        <div class="fw-semibold"><?= esc($measure['enacted_date'] ?? '—'); ?></div>
                    </div>
                    <div class="col-12">
                        <div class="text-muted small">Document Title</div>
                        <div class="fw-semibold"><?= esc($measure['title']); ?></div>
                    </div>
                    <div class="col-md-6">
                        <div class="text-muted small">Author / Sponsors</div>
                        <div>
                            <?= esc($measure['author_name'] ?? '—'); ?>
                            <?php if (! empty($measure['co_author_names'])): ?>
                                <span class="text-muted">(Co-authors: <?= esc(implode(', ', $measure['co_author_names'])); ?>)</span>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="col-md-6">
                        <div class="text-muted small">Current Official Status</div>
                        <span class="badge bg-primary"><?= esc($statusLabels[$measure['status']] ?? $measure['status']); ?></span>
                    </div>
                </div>

                <?php if (! empty($measure['final_pdf_path'])): ?>
                    <h6 class="fw-semibold mb-2">Official Enacted PDF Preview (Read-Only)</h6>
                    <div class="ratio ratio-16x9 border rounded overflow-hidden">
                        <iframe src="<?= base_url('legislative/verify/' . $qrHash . '/pdf'); ?>" title="Official Enacted Measure PDF"></iframe>
                    </div>
                <?php endif; ?>
            <?php endif; ?>
        </div>
    </div>
</div>
</body>
</html>
