<?= $this->extend('legislative/public/_layout') ?>
<?= $this->section('content') ?>

<div class="row justify-content-center">
    <div class="col-md-8">
        <div class="card border-0 shadow-sm">
            <div class="card-body p-4 text-center">
                <?php if ($state === 'VERIFIED_ACTIVE'): ?>
                    <span class="badge bg-success fs-6 mb-2">VERIFIED_ACTIVE</span>
                    <h4 class="fw-bold text-success">Authentic &amp; Active Municipal Legislation</h4>
                    <p class="text-muted">HMAC-SHA256 cryptographic signature verified against the official Sangguniang Bayan registry.</p>
                <?php elseif ($state === 'SUPERSEDED_OR_REPEALED'): ?>
                    <span class="badge bg-warning text-dark fs-6 mb-2">SUPERSEDED_OR_REPEALED</span>
                    <h4 class="fw-bold text-warning">Superseded or Repealed Measure</h4>
                    <p class="text-muted">Signature is authentic, but this measure has been superseded by Measure #<?= (int) $measure['superseded_by_id'] ?>.</p>
                <?php elseif ($state === 'HASH_MISMATCH'): ?>
                    <span class="badge bg-danger fs-6 mb-2">HASH_MISMATCH</span>
                    <h4 class="fw-bold text-danger">Tamper / Integrity Warning</h4>
                    <p class="text-muted">The stored cryptographic hash does not match the current document payload.</p>
                <?php elseif ($state === 'RATE_LIMITED'): ?>
                    <span class="badge bg-secondary fs-6 mb-2">RATE_LIMITED</span>
                    <h4 class="fw-bold">Too Many Verification Requests</h4>
                    <p class="text-muted">Please wait one minute before retrying.</p>
                <?php else: ?>
                    <span class="badge bg-secondary fs-6 mb-2">NOT_FOUND</span>
                    <h4 class="fw-bold">Verification Token Not Found</h4>
                    <p class="text-muted">No enacted ordinance or resolution matches token <code><?= esc($token) ?></code>.</p>
                <?php endif; ?>

                <?php if ($measure !== null): ?>
                    <div class="text-start border-top pt-3 mt-3">
                        <div><strong>Enacted No.:</strong> <?= esc($measure['enacted_no'] ?: '—') ?></div>
                        <div><strong>Docket No.:</strong> <?= esc($measure['docket_no'] ?: '—') ?></div>
                        <div><strong>Title:</strong> <?= esc($measure['title']) ?></div>
                        <div><strong>Effectivity Date:</strong> <?= esc($measure['effectivity_date'] ?: '—') ?></div>
                        <div class="mt-2">
                            <a href="<?= site_url('ordinances/' . $measure['id'] . '/pdf') ?>" class="btn btn-sm btn-dark" target="_blank">View Official PDF</a>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
