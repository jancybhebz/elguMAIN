<?= $this->extend('legislative/public/_layout') ?>
<?= $this->section('content') ?>

<div class="d-flex justify-content-between align-items-start mb-3">
    <div>
        <span class="badge bg-success mb-1"><?= esc($measure['status']) ?></span>
        <h4 class="fw-bold mb-1"><?= esc($measure['enacted_no'] ?: $measure['docket_no']) ?></h4>
        <p class="text-muted mb-0"><?= esc($measure['title']) ?></p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= site_url('ordinances/' . $measure['id'] . '/pdf') ?>" class="btn btn-dark btn-sm" target="_blank">Download Official PDF</a>
        <?php if (! empty($measure['short_token'])): ?>
            <a href="<?= site_url('ordinances/verify/' . $measure['short_token']) ?>" class="btn btn-outline-success btn-sm">Verify Authenticity</a>
        <?php endif; ?>
        <a href="<?= site_url('ordinances') ?>" class="btn btn-outline-secondary btn-sm">Back to Archive</a>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <?= $version['body_html'] ?? '<p class="text-muted">No published text available.</p>' ?>
    </div>
</div>
<?= $this->endSection() ?>
