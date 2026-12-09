<?= $this->extend('layouts/main'); ?>

<?= $this->section('styles'); ?>
<link href="<?= base_url('assets/css/business-permits.css'); ?>" rel="stylesheet">
<?= $this->endSection(); ?>

<?= $this->section('content'); ?>
<?php
$today = date('Y-m-d');
$canViewEstablishments = in_array('establishments.view', $businessPermissions ?? [], true);
$statCards = [
    ['Establishments', $stats['establishments'] ?? 0, 'briefcase', '', $canViewEstablishments ? base_url('business-permits/establishments') : null],
    ['Active permits', $stats['active_permits'] ?? 0, 'check-circle', 'bp-stat-card__icon--success', $canViewEstablishments ? base_url('business-permits/establishments') : null],
    ['Expired permits', $stats['expired_permits'] ?? 0, 'alert-circle', 'bp-stat-card__icon--danger', $canViewEstablishments ? base_url('business-permits/establishments') : null],
    ['Open cases', $stats['open_cases'] ?? 0, 'folder', 'bp-stat-card__icon--warning', in_array('cases.view', $businessPermissions ?? [], true) ? base_url('business-permits/cases') : null],
    ['Open compliance findings', $stats['open_compliance'] ?? 0, 'check-square', 'bp-stat-card__icon--warning', in_array('compliance.view', $businessPermissions ?? [], true) ? base_url('business-permits/compliance') : null],
    ['Imports awaiting review', $stats['pending_imports'] ?? 0, 'upload', '', in_array('imports.manage', $businessPermissions ?? [], true) ? base_url('business-permits/imports') : null],
];
?>
<div class="bp-page">
    <header class="bp-header">
        <div>
            <div class="bp-eyebrow">Business Permit Office</div>
            <h1 class="bp-header__title">Overview</h1>
        </div>
        <div class="bp-header__actions">
            <?php if ($canViewEstablishments): ?>
                <a class="btn btn-primary" href="<?= base_url('business-permits/establishments'); ?>">
                    <i data-feather="briefcase" aria-hidden="true"></i>
                    <span>Business establishments</span>
                </a>
            <?php endif; ?>
        </div>
    </header>

    <?= $this->include('business_permits/_nav'); ?>

    <div class="row g-3">
        <?php foreach ($statCards as [$label, $value, $icon, $toneClass, $href]): ?>
            <div class="col-6 col-md-4 col-xl-2">
                <?php if ($href !== null): ?>
                    <a class="bp-stat-card" href="<?= esc($href, 'attr'); ?>">
                <?php else: ?>
                    <div class="bp-stat-card">
                <?php endif; ?>
                        <div class="bp-stat-card__top">
                            <span class="bp-stat-card__label"><?= esc($label); ?></span>
                            <span class="bp-stat-card__icon <?= esc($toneClass, 'attr'); ?>">
                                <i data-feather="<?= esc($icon, 'attr'); ?>" aria-hidden="true"></i>
                            </span>
                        </div>
                        <div class="bp-stat-card__value"><?= number_format((int) $value); ?></div>
                <?php if ($href !== null): ?>
                    </a>
                <?php else: ?>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </div>

    <section class="bp-card">
        <div class="bp-card__header">
            <div>
                <h2 class="bp-card__title">Permits due within 60 days</h2>
                <p class="bp-card__subtitle">Includes expired permits and upcoming renewals.</p>
            </div>
            <?php if ($canViewEstablishments): ?>
                <a class="btn btn-sm btn-outline-secondary" href="<?= base_url('business-permits/establishments'); ?>">All establishments</a>
            <?php endif; ?>
        </div>
        <div class="table-responsive">
            <table class="table table-hover table-sm align-middle bp-table">
                <thead>
                    <tr>
                        <th>Business</th>
                        <th>BIN</th>
                        <th>Permit</th>
                        <th>Barangay</th>
                        <th>Valid until</th>
                        <th>Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($expiring as $row): ?>
                        <?php
                        $validUntil = (string) ($row['valid_until'] ?? '');
                        $isExpired = $validUntil !== '' && $validUntil < $today;
                        ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= esc($row['business_name']); ?></div>
                                <?php if (! empty($row['trade_name'])): ?>
                                    <div class="small text-secondary"><?= esc($row['trade_name']); ?></div>
                                <?php endif; ?>
                            </td>
                            <td><code><?= esc($row['business_identification_number']); ?></code></td>
                            <td><?= esc($row['permit_no'] ?: '—'); ?></td>
                            <td><?= esc($row['barangay'] ?: '—'); ?></td>
                            <td><?= esc($validUntil ?: '—'); ?></td>
                            <td>
                                <?php if ($isExpired): ?>
                                    <span class="bp-badge bp-badge--danger">Expired</span>
                                <?php else: ?>
                                    <span class="bp-badge bp-badge--warning">Due soon</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($expiring === []): ?>
                        <tr>
                            <td colspan="6" class="text-center text-secondary py-4">No permits are due within 60 days.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?= $this->endSection(); ?>
