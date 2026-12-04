<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<?php
$citizenStats = $stats['citizens'] ?? [];
$residency = array_column($stats['residency'] ?? [], 'total', 'residency_status');
$statCards = [
    ['Citizens', $citizenStats['total'] ?? 0, 'users', ''],
    ['Active records', $citizenStats['active'] ?? 0, 'user-check', 'app-stat-card__icon--success'],
    ['Verified', $citizenStats['verified'] ?? 0, 'check-circle', 'app-stat-card__icon--success'],
    ['Unverified', $citizenStats['unverified'] ?? 0, 'alert-circle', 'app-stat-card__icon--warning'],
    ['Households', $stats['households'] ?? 0, 'home', 'app-stat-card__icon--info'],
];
?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">Citizens Information Management System</div>
            <h1 class="app-header__title">Dashboard</h1>
        </div>
        <div class="app-header__actions">
            <?php if (! empty($canViewPreferences)): ?>
                <a class="btn btn-outline-secondary" href="<?= base_url('cims/preferences'); ?>">
                    <i data-feather="sliders" aria-hidden="true"></i><span>Preferences</span>
                </a>
            <?php endif; ?>
            <a class="btn btn-outline-primary" href="<?= base_url('cims/households'); ?>">
                <i data-feather="home" aria-hidden="true"></i>
                <span>Households</span>
            </a>
            <a class="btn btn-primary" href="<?= base_url('cims/citizens'); ?>">
                <i data-feather="users" aria-hidden="true"></i>
                <span>Citizen registry</span>
            </a>
        </div>
    </header>

    <?php if ($canViewImports || $canViewCbms || $canViewDuplicates || $canViewCertificates || $canViewAppointments || $canManageNotifications || $canReviewPortal || $canViewMapping || $canViewReports): ?>
        <nav class="app-subnav" aria-label="CIMS registry tools">
            <?php if ($canViewImports): ?>
                <a class="app-subnav__link" href="<?= base_url('cims/imports'); ?>">
                    <i data-feather="upload" aria-hidden="true"></i><span>Imports</span>
                </a>
            <?php endif; ?>
            <?php if ($canViewCbms): ?>
                <a class="app-subnav__link" href="<?= base_url('cims/cbms'); ?>">
                    <i data-feather="clipboard" aria-hidden="true"></i><span>CBMS rounds</span>
                </a>
            <?php endif; ?>
            <?php if ($canViewDuplicates): ?>
                <a class="app-subnav__link" href="<?= base_url('cims/duplicates'); ?>">
                    <i data-feather="copy" aria-hidden="true"></i><span>Duplicate review</span>
                </a>
            <?php endif; ?>
            <?php if ($canViewCertificates): ?>
                <a class="app-subnav__link" href="<?= base_url('cims/certificates'); ?>">
                    <i data-feather="award" aria-hidden="true"></i><span>Certificates</span>
                </a>
            <?php endif; ?>
            <?php if ($canViewAppointments): ?>
                <a class="app-subnav__link" href="<?= base_url('cims/appointments'); ?>">
                    <i data-feather="calendar" aria-hidden="true"></i><span>Appointments</span>
                </a>
            <?php endif; ?>
            <?php if ($canManageNotifications): ?>
                <a class="app-subnav__link" href="<?= base_url('cims/notifications'); ?>">
                    <i data-feather="bell" aria-hidden="true"></i><span>Notifications</span>
                </a>
            <?php endif; ?>
            <?php if ($canReviewPortal): ?>
                <a class="app-subnav__link" href="<?= base_url('cims/portal-links'); ?>">
                    <i data-feather="link" aria-hidden="true"></i><span>Portal review</span>
                </a>
            <?php endif; ?>
            <?php if ($canViewMapping): ?>
                <a class="app-subnav__link" href="<?= base_url('cims/mapping'); ?>">
                    <i data-feather="map-pin" aria-hidden="true"></i><span>Mapping</span>
                </a>
            <?php endif; ?>
            <?php if ($canViewReports): ?>
                <a class="app-subnav__link" href="<?= base_url('cims/reports'); ?>">
                    <i data-feather="bar-chart-2" aria-hidden="true"></i><span>Reports</span>
                </a>
            <?php endif; ?>
        </nav>
    <?php endif; ?>

    <div class="row g-3">
        <?php foreach ($statCards as [$label, $value, $icon, $tone]): ?>
            <div class="col-6 col-xl">
                <div class="app-stat-card">
                    <div class="app-stat-card__top">
                        <span class="app-stat-card__label"><?= esc($label); ?></span>
                        <span class="app-stat-card__icon <?= esc($tone, 'attr'); ?>">
                            <i data-feather="<?= esc($icon, 'attr'); ?>" aria-hidden="true"></i>
                        </span>
                    </div>
                    <div class="app-stat-card__value"><?= number_format((int) $value); ?></div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="row g-4">
        <div class="col-12 col-xl-7">
            <section class="app-card h-100">
                <div class="app-card__header">
                    <h2 class="app-card__title">Citizens by barangay</h2>
                    <a class="btn btn-sm btn-outline-secondary" href="<?= base_url('cims/citizens'); ?>">
                        <span>View registry</span>
                        <i data-feather="arrow-right" aria-hidden="true"></i>
                    </a>
                </div>
                <?php if (($stats['barangays'] ?? []) === []) : ?>
                    <div class="app-card__body"><p class="text-secondary mb-0">No barangay references or citizen addresses have been recorded.</p></div>
                <?php else : ?>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle">
                            <thead><tr><th>Barangay</th><th class="text-end">Citizens</th></tr></thead>
                            <tbody>
                                <?php foreach ($stats['barangays'] as $row) : ?>
                                    <tr><td><?= esc($row['name'] ?: 'Unassigned'); ?></td><td class="text-end fw-semibold"><?= number_format((int) $row['total']); ?></td></tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        </div>
        <div class="col-12 col-xl-5">
            <section class="app-card h-100">
                <div class="app-card__header">
                    <h2 class="app-card__title">Residency</h2>
                </div>
                <?php if ($residency === []) : ?>
                    <div class="app-card__body"><p class="text-secondary mb-0">No active citizen records.</p></div>
                <?php else : ?>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle">
                            <thead><tr><th>Status</th><th class="text-end">Citizens</th></tr></thead>
                            <tbody>
                                <?php foreach (['permanent' => 'Permanent', 'temporary' => 'Temporary', 'non_resident' => 'Non-resident'] as $key => $label) : ?>
                                    <tr><td><?= esc($label); ?></td><td class="text-end fw-semibold"><?= number_format((int) ($residency[$key] ?? 0)); ?></td></tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        </div>
    </div>
</div>
<?= $this->endSection(); ?>
