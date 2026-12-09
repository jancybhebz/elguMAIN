<?= $this->extend('layouts/main'); ?>

<?= $this->section('styles'); ?>
<link href="<?= base_url('assets/css/business-permits.css'); ?>" rel="stylesheet">
<?= $this->endSection(); ?>

<?= $this->section('content'); ?>
<?php
$counts = $summary['status_counts'] ?? [];
$overdue = $summary['overdue_notices'] ?? [];
$canQueue = in_array('inspections.manage', $businessPermissions ?? [], true);
$canApprove = in_array('notices.approve', $businessPermissions ?? [], true);
?>
<div class="bp-page">
    <header class="bp-header">
        <div>
            <div class="bp-eyebrow">RA 11032 &amp; JMC No. 01, s. 2021</div>
            <h1 class="bp-header__title">Post-Issuance Compliance Monitor</h1>
            <p class="bp-header__subtitle">Track active inspection queues, cure periods, overdue escalations, and renewal holds.</p>
        </div>
        <div class="bp-header__actions d-flex flex-wrap gap-2">
            <?php if ($canQueue): ?>
                <form method="post" action="<?= base_url('business-permits/compliance-monitoring/queue/post-audit'); ?>" class="d-inline">
                    <?= csrf_field(); ?>
                    <button type="submit" class="btn btn-outline-primary">
                        <i data-feather="clock" aria-hidden="true"></i>
                        <span>Queue 30–90d Post-Audit</span>
                    </button>
                </form>
                <form method="post" action="<?= base_url('business-permits/compliance-monitoring/queue/periodic'); ?>" class="d-inline">
                    <?= csrf_field(); ?>
                    <button type="submit" class="btn btn-outline-secondary">
                        <i data-feather="repeat" aria-hidden="true"></i>
                        <span>Queue Periodic Risk Audits</span>
                    </button>
                </form>
            <?php endif; ?>
            <?php if ($canApprove): ?>
                <form method="post" action="<?= base_url('business-permits/compliance-monitoring/run-alerts'); ?>" class="d-inline">
                    <?= csrf_field(); ?>
                    <button type="submit" class="btn btn-warning">
                        <i data-feather="bell" aria-hidden="true"></i>
                        <span>Run Escalation &amp; Reminder Check</span>
                    </button>
                </form>
            <?php endif; ?>
        </div>
    </header>

    <?= $this->include('business_permits/_nav'); ?>

    <div class="row g-3 mb-4">
        <div class="col-6 col-md-3">
            <div class="bp-stat-card">
                <div class="bp-stat-card__top"><span class="bp-stat-card__label">Active JIT Orders</span><span class="bp-stat-card__icon"><i data-feather="clipboard"></i></span></div>
                <div class="bp-stat-card__value"><?= number_format((int) ($summary['active_orders'] ?? 0)); ?></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="bp-stat-card">
                <div class="bp-stat-card__top"><span class="bp-stat-card__label">Pending Dept Head Review</span><span class="bp-stat-card__icon bp-stat-card__icon--warning"><i data-feather="check-circle"></i></span></div>
                <div class="bp-stat-card__value"><?= number_format((int) ($summary['pending_verifications'] ?? 0)); ?></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="bp-stat-card">
                <div class="bp-stat-card__top"><span class="bp-stat-card__label">Overdue for Escalation</span><span class="bp-stat-card__icon bp-stat-card__icon--danger"><i data-feather="alert-octagon"></i></span></div>
                <div class="bp-stat-card__value"><?= number_format((int) ($summary['overdue_count'] ?? 0)); ?></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="bp-stat-card">
                <div class="bp-stat-card__top"><span class="bp-stat-card__label">Active Renewal Holds</span><span class="bp-stat-card__icon bp-stat-card__icon--danger"><i data-feather="lock"></i></span></div>
                <div class="bp-stat-card__value"><?= number_format((int) ($summary['renewal_holds'] ?? 0)); ?></div>
            </div>
        </div>
    </div>

    <section class="bp-card mb-4">
        <div class="bp-card__header">
            <h2 class="bp-card__title">Compliance Lifecycle Pipeline</h2>
        </div>
        <div class="p-3">
            <div class="row g-2">
                <?php foreach ($statuses as $code => $label): if ($code === 'NONE') continue; ?>
                    <div class="col-6 col-md-3">
                        <div class="border rounded p-2 bg-light">
                            <div class="small text-secondary"><?= esc($label); ?></div>
                            <div class="fs-4 fw-bold"><?= number_format((int) ($counts[$code] ?? 0)); ?></div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="bp-card">
        <div class="bp-card__header">
            <div>
                <h2 class="bp-card__title">Overdue for Escalation Queue</h2>
                <p class="bp-card__subtitle">Notices past cure deadline awaiting BPLO Head escalation (NTC &rarr; NOV &rarr; SCO &rarr; Closure).</p>
            </div>
            <a href="<?= base_url('business-permits/compliance-notices'); ?>" class="btn btn-sm btn-outline-secondary">All Compliance Notices</a>
        </div>
        <div class="table-responsive">
            <table class="table table-hover table-sm align-middle bp-table">
                <thead>
                    <tr>
                        <th>Control No.</th>
                        <th>Business</th>
                        <th>Notice Type</th>
                        <th>Deadline</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($overdue as $row): ?>
                        <tr>
                            <td class="fw-semibold"><?= esc($row['notice_control_no']); ?></td>
                            <td>
                                <div><?= esc($row['business_name']); ?></div>
                                <div class="small text-secondary">Permit: <?= esc($row['permit_no'] ?: 'N/A'); ?></div>
                            </td>
                            <td><?= esc($noticeTypes[$row['notice_type']]['label'] ?? $row['notice_type']); ?></td>
                            <td class="text-danger fw-semibold"><?= esc($row['cure_deadline_date']); ?></td>
                            <td><span class="bp-badge bp-badge--danger"><?= esc($row['status']); ?></span></td>
                            <td class="text-end">
                                <a href="<?= base_url('business-permits/compliance-notices'); ?>" class="btn btn-sm btn-outline-danger">Escalate</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($overdue === []): ?>
                        <tr><td colspan="6" class="text-center text-secondary py-4">No overdue notices requiring escalation.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?= $this->endSection(); ?>
