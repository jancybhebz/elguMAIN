<?= $this->extend('layouts/main'); ?>

<?= $this->section('styles'); ?>
<link href="<?= base_url('assets/css/business-permits.css'); ?>" rel="stylesheet">
<?= $this->endSection(); ?>

<?= $this->section('content'); ?>
<?php
$batchStatusTones = [
    'staged' => 'bp-badge--warning',
    'posted' => 'bp-badge--success',
    'cancelled' => 'bp-badge--danger',
];
?>
<div class="bp-page">
    <header class="bp-header">
        <div>
            <div class="bp-eyebrow">Business Permit Office</div>
            <h1 class="bp-header__title">Business data imports</h1>
        </div>
    </header>

    <?= $this->include('business_permits/_nav'); ?>

    <section class="bp-card">
        <div class="bp-card__header">
            <div>
                <h2 class="bp-card__title">Stage an import</h2>
                <p class="bp-card__subtitle">Records enter the establishment list only after every row validates and the entire batch posts successfully.</p>
            </div>
        </div>
        <div class="bp-card__body">
            <form method="post" action="<?= base_url('business-permits/imports'); ?>" enctype="multipart/form-data" class="row align-items-end g-2">
                <?= csrf_field(); ?>
                <div class="col-lg-6">
                    <label for="business-file" class="form-label">CSV or Excel workbook (.csv, .xlsx)</label>
                    <input id="business-file" class="form-control" type="file" name="business_file" accept=".csv,.xlsx" required>
                </div>
                <div class="col-auto">
                    <button type="submit" class="btn btn-primary">Upload and validate</button>
                </div>
                <div class="col-auto">
                    <button class="btn btn-outline-secondary" type="button" id="downloadTemplate">Download CSV template</button>
                </div>
            </form>
            <p class="small text-secondary mt-3 mb-0">
                Required columns: Business Identification Number and Business Name. Use O.R. Date 2 for bi-annual payments and O.R. Date 2–4 for quarterly payments; alternatively, put multiple dates in O.R. Date separated by semicolons.
            </p>
        </div>
    </section>

    <section class="bp-card">
        <div class="bp-card__header">
            <div>
                <h2 class="bp-card__title">Import history</h2>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle bp-table">
                <thead>
                    <tr>
                        <th>File</th>
                        <th>Staged</th>
                        <th>Status</th>
                        <th>Rows</th>
                        <th>Valid</th>
                        <th>Errors</th>
                        <th class="text-end actions-column">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($batches as $batch): ?>
                        <?php
                        $statusKey = strtolower((string) ($batch['status'] ?? ''));
                        $toneClass = $batchStatusTones[$statusKey] ?? 'bp-badge--neutral';
                        ?>
                        <tr>
                            <td class="fw-semibold"><?= esc($batch['original_name']); ?></td>
                            <td><?= esc($batch['created_at']); ?></td>
                            <td><span class="bp-badge <?= esc($toneClass, 'attr'); ?>"><?= esc(ucfirst($batch['status'])); ?></span></td>
                            <td><?= number_format((int) $batch['row_count']); ?></td>
                            <td><?= number_format((int) $batch['valid_count']); ?></td>
                            <td>
                                <?php $invalidCount = (int) $batch['invalid_count']; ?>
                                <span class="<?= $invalidCount > 0 ? 'text-danger fw-semibold' : 'text-secondary'; ?>">
                                    <?= number_format($invalidCount); ?>
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="bp-table-actions">
                                    <a class="btn btn-sm btn-outline-secondary" href="<?= base_url('business-permits/imports/' . $batch['id']); ?>">
                                        <i data-feather="eye" aria-hidden="true"></i>
                                        <span>Review</span>
                                    </a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($batches === []): ?>
                        <tr>
                            <td colspan="7" class="text-center text-secondary py-4">No import batches yet.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?= $this->endSection(); ?>

<?= $this->section('javascript'); ?>
<script <?= csp_script_nonce(); ?>>
(() => {
    document.getElementById('downloadTemplate').addEventListener('click', () => {
        const headers = <?= json_encode(array_values(\App\Services\BusinessPermitService::FIELDS), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
        const blob = new Blob(['\uFEFF' + headers.map((v) => '"' + v.replaceAll('"', '""') + '"').join(',') + '\r\n'], {
            type: 'text/csv;charset=utf-8'
        });
        const a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = 'business-permit-import-template.csv';
        a.click();
        URL.revokeObjectURL(a.href);
    });
})();
</script>
<?= $this->endSection(); ?>
