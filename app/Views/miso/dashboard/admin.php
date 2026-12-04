<?php $this->extend('layouts/main'); ?>
<?= $this->section('styles'); ?>
<link rel="stylesheet" href="<?= base_url('assets/miso/css/miso.css'); ?>">
<?= $this->endSection(); ?>

<?= $this->section('content'); ?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">Municipal Information Systems Office</div>
            <h1 class="app-header__title">MISO Service Desk</h1>
        </div>
        <div class="app-header__actions">
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#misoCreateTicketModal">
                <i data-feather="plus-circle" class="me-1"></i> New Service Request
            </button>
        </div>
    </header>

    <?= $this->include('miso/partials/nav'); ?>

    <div class="row g-3 mb-4">
        <div class="col-md-3">
            <div class="card miso-kpi-card"><div class="card-body">
                <div class="text-muted small">Total Tickets</div>
                <div class="fs-2 fw-bold"><?= (int) ($summary['total_tickets'] ?? 0); ?></div>
            </div></div>
        </div>
        <div class="col-md-3">
            <div class="card miso-kpi-card"><div class="card-body">
                <div class="text-muted small">Open / Active</div>
                <div class="fs-2 fw-bold text-primary"><?= (int) ($summary['open_tickets'] ?? 0); ?></div>
            </div></div>
        </div>
        <div class="col-md-3">
            <div class="card miso-kpi-card"><div class="card-body">
                <div class="text-muted small">Overdue (SLA Breached)</div>
                <div class="fs-2 fw-bold text-danger"><?= (int) ($summary['overdue_tickets'] ?? 0); ?></div>
            </div></div>
        </div>
        <div class="col-md-3">
            <div class="card miso-kpi-card"><div class="card-body">
                <div class="text-muted small">SLA Compliance</div>
                <div class="fs-2 fw-bold text-success"><?= esc((string) ($summary['sla_compliance'] ?? 100)); ?>%</div>
            </div></div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Recent Service Requests</h5>
                    <a href="<?= base_url('miso/tickets'); ?>" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0">
                            <thead><tr><th>Ticket</th><th>Issue</th><th>Office</th><th>Priority</th><th>Status</th></tr></thead>
                            <tbody>
                            <?php if (empty($summary['recent_tickets'])): ?>
                                <tr><td colspan="5" class="text-center text-muted py-4">No tickets submitted yet.</td></tr>
                            <?php else: ?>
                                <?php foreach ($summary['recent_tickets'] as $t): ?>
                                    <tr>
                                        <td><a href="<?= base_url('miso/tickets/' . (int) $t['id']); ?>" class="fw-semibold"><?= esc($t['ticket_number']); ?></a></td>
                                        <td><?= esc($t['subject']); ?></td>
                                        <td><?= esc($t['office_name'] ?? '—'); ?></td>
                                        <td><span class="badge bg-<?= esc($t['priority_color'] ?? 'secondary'); ?>"><?= esc($t['priority_name'] ?? 'Normal'); ?></span></td>
                                        <td><span class="badge bg-secondary"><?= esc(str_replace('_', ' ', (string) $t['status'])); ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="card h-100">
                <div class="card-header"><h5 class="card-title mb-0">Technician Workload</h5></div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-sm mb-0">
                            <thead><tr><th>Technician</th><th class="text-end">Open</th><th class="text-end">Resolved</th></tr></thead>
                            <tbody>
                            <?php foreach (($summary['workload'] ?? []) as $w): ?>
                                <tr>
                                    <td><?= esc($w['technician_name']); ?></td>
                                    <td class="text-end fw-semibold text-primary"><?= (int) $w['open_count']; ?></td>
                                    <td class="text-end text-success"><?= (int) $w['resolved_count']; ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->include('miso/modals/create_ticket'); ?>
<script src="<?= base_url('assets/miso/js/miso.js'); ?>"></script>
<?= $this->endSection(); ?>
