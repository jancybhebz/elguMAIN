<?= $this->extend('layouts/main'); ?>

<?= $this->section('styles'); ?>
<link href="<?= base_url('assets/css/business-permits.css'); ?>" rel="stylesheet">
<?= $this->endSection(); ?>

<?= $this->section('content'); ?>
<?php
$rowCount = (int) $batch['row_count'];
$validCount = (int) $batch['valid_count'];
$invalidCount = (int) $batch['invalid_count'];
$startRow = $rowCount === 0 ? 0 : min(($batch['page'] - 1) * $batch['page_size'] + 1, $rowCount);
$endRow = min($batch['page'] * $batch['page_size'], $rowCount);
?>
<div class="bp-page">
    <header class="bp-header">
        <div>
            <div class="bp-eyebrow">Import review</div>
            <h1 class="bp-header__title"><?= esc($batch['original_name']); ?></h1>
        </div>
        <div class="bp-header__actions">
            <a class="btn btn-outline-secondary" href="<?= base_url('business-permits/imports'); ?>">
                <i data-feather="arrow-left" aria-hidden="true"></i>
                <span>Back to imports</span>
            </a>
        </div>
    </header>

    <?= $this->include('business_permits/_nav'); ?>

    <div class="row g-3">
        <div class="col-6 col-lg-3">
            <div class="bp-stat-card">
                <div class="bp-stat-card__top">
                    <span class="bp-stat-card__label">Status</span>
                </div>
                <div class="bp-stat-card__value"><?= esc(ucfirst($batch['status'])); ?></div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="bp-stat-card">
                <div class="bp-stat-card__top">
                    <span class="bp-stat-card__label">Total rows</span>
                </div>
                <div class="bp-stat-card__value"><?= number_format($rowCount); ?></div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="bp-stat-card">
                <div class="bp-stat-card__top">
                    <span class="bp-stat-card__label">Valid rows</span>
                </div>
                <div class="bp-stat-card__value text-success"><?= number_format($validCount); ?></div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="bp-stat-card">
                <div class="bp-stat-card__top">
                    <span class="bp-stat-card__label">Rows with errors</span>
                </div>
                <div class="bp-stat-card__value <?= $invalidCount > 0 ? 'text-danger' : ''; ?>"><?= number_format($invalidCount); ?></div>
            </div>
        </div>
    </div>

    <?php if ($batch['status'] === 'staged'): ?>
        <div class="bp-card">
            <div class="bp-card__body d-flex flex-wrap align-items-center gap-2">
                <?php if ($invalidCount === 0 && $rowCount > 0): ?>
                    <form method="post" action="<?= base_url('business-permits/imports/' . $batch['id'] . '/post'); ?>" data-confirm="Post all <?= $rowCount; ?> establishments? This cannot be undone.">
                        <?= csrf_field(); ?>
                        <button type="submit" class="btn btn-success">Post entire batch</button>
                    </form>
                <?php else: ?>
                    <button type="button" class="btn btn-success" disabled title="Resolve every row error by correcting and staging the source file again">Post entire batch</button>
                <?php endif; ?>
                <form method="post" action="<?= base_url('business-permits/imports/' . $batch['id'] . '/cancel'); ?>" data-confirm="Cancel this staged import?">
                    <?= csrf_field(); ?>
                    <button type="submit" class="btn btn-outline-danger">Cancel batch</button>
                </form>
                <span class="small text-secondary ms-md-2">Imports are all-or-nothing. Correct the source file and stage a new batch if any row has an error.</span>
            </div>
        </div>
    <?php endif; ?>

    <section class="bp-card">
        <div class="bp-card__header">
            <div>
                <h2 class="bp-card__title">Staged rows</h2>
                <p class="bp-card__subtitle">Showing <?= number_format($startRow); ?>–<?= number_format($endRow); ?> of <?= number_format($rowCount); ?> rows</p>
            </div>
            <?php if ($batch['page_count'] > 1): ?>
                <nav aria-label="Import rows">
                    <ul class="pagination pagination-sm mb-0">
                        <?php if ($batch['page'] > 1): ?>
                            <li class="page-item">
                                <a class="page-link" href="<?= base_url('business-permits/imports/' . $batch['id'] . '?page=' . ($batch['page'] - 1)); ?>">Previous</a>
                            </li>
                        <?php endif; ?>
                        <?php if ($batch['page'] < $batch['page_count']): ?>
                            <li class="page-item">
                                <a class="page-link" href="<?= base_url('business-permits/imports/' . $batch['id'] . '?page=' . ($batch['page'] + 1)); ?>">Next</a>
                            </li>
                        <?php endif; ?>
                    </ul>
                </nav>
            <?php endif; ?>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle bp-table">
                <thead>
                    <tr>
                        <th>Row</th>
                        <th>Business Identification Number</th>
                        <th>Business Name</th>
                        <th>Permit No.</th>
                        <th>Status</th>
                        <th>Error</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($batch['rows'] as $row): ?>
                        <?php $isRowValid = strtolower((string) ($row['status'] ?? '')) === 'valid'; ?>
                        <tr>
                            <td><?= (int) $row['row_number']; ?></td>
                            <td><code><?= esc($row['business_identification_number']); ?></code></td>
                            <td class="fw-semibold"><?= esc($row['business_name']); ?></td>
                            <td><?= esc($row['permit_no'] ?: '—'); ?></td>
                            <td>
                                <span class="bp-badge <?= $isRowValid ? 'bp-badge--success' : 'bp-badge--danger'; ?>">
                                    <?= esc(ucfirst($row['status'])); ?>
                                </span>
                            </td>
                            <td class="text-danger small"><?= esc($row['error_message'] ?? ''); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($batch['rows'] === []): ?>
                        <tr>
                            <td colspan="6" class="text-center text-secondary py-4">No rows found in this batch page.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?= $this->endSection(); ?>
