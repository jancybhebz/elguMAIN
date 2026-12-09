<?php $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<?php $s = $summary ?? []; ?>
<div class="app-page miso-shell">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">Municipal Information Systems Office</div>
            <h1 class="app-header__title">MISO Service Desk &amp; IT Operations</h1>
        </div>
        <div class="app-header__actions d-flex flex-wrap gap-2">
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#misoCreateTicketModal">
                <i data-feather="plus-circle" class="me-1" aria-hidden="true"></i>New Service Ticket
            </button>
        </div>
    </header>

    <?= $this->include('miso/partials/nav'); ?>

    <div class="row row-cols-2 row-cols-md-3 row-cols-xl-5 g-3 mb-4">
        <?php
        $cards = [
            ['Total Tickets', (int) ($s['total_tickets'] ?? 0), 'inbox', ''],
            ['Open Requests', (int) ($s['open_tickets'] ?? 0), 'tool', 'app-stat-card__icon--warning'],
            ['Overdue / Breached', (int) ($s['overdue_tickets'] ?? 0), 'alert-circle', 'app-stat-card__icon--danger'],
            ['SLA Compliance', number_format((float) ($s['sla_compliance'] ?? 100), 1) . '%', 'clock', 'app-stat-card__icon--success'],
            ['Pending Approvals', (int) ($s['pending_approvals'] ?? 0), 'check-square', 'app-stat-card__icon--info'],
            ['Operational Assets', (int) ($s['operational_equipment'] ?? 0), 'monitor', 'app-stat-card__icon--success'],
            ['Under Repair', (int) ($s['under_repair_equipment'] ?? 0), 'settings', 'app-stat-card__icon--warning'],
            ['Total IT Assets', (int) ($s['total_equipment'] ?? 0), 'hard-drive', ''],
            ['Low Stock Supplies', (int) ($s['low_stock_count'] ?? 0), 'alert-triangle', 'app-stat-card__icon--danger'],
            ['Due PM (7 Days)', (int) ($s['due_maintenance_count'] ?? 0), 'calendar', 'app-stat-card__icon--warning'],
        ];
        foreach ($cards as [$label, $val, $icon, $cls]): ?>
            <div class="col">
                <div class="app-stat-card h-100">
                    <div class="app-stat-card__icon <?= $cls; ?>"><i data-feather="<?= $icon; ?>" aria-hidden="true"></i></div>
                    <div class="app-stat-card__body">
                        <div class="app-stat-card__label"><?= esc($label); ?></div>
                        <div class="app-stat-card__value"><?= esc((string) $val); ?></div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>

    <div class="row g-3 mb-4">
        <div class="col-lg-6">
            <section class="app-card h-100">
                <div class="app-card__header">
                    <div>
                        <h2 class="app-card__title">Technician Workload</h2>
                        <p class="app-card__subtitle">Open and resolved MISO tickets per assignee.</p>
                    </div>
                </div>
                <div class="app-card__body table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Technician</th><th class="text-end">Open</th><th class="text-end">Resolved</th></tr></thead>
                        <tbody>
                        <?php foreach (($s['workload'] ?? []) as $w): ?>
                            <tr>
                                <td><?= esc($w['technician_name']); ?></td>
                                <td class="text-end"><span class="badge bg-warning text-dark"><?= (int) $w['open_count']; ?></span></td>
                                <td class="text-end"><span class="badge bg-success"><?= (int) $w['resolved_count']; ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($s['workload'])): ?>
                            <tr><td colspan="3" class="text-center text-muted py-3">No assignments yet.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
        <div class="col-lg-6">
            <section class="app-card h-100">
                <div class="app-card__header d-flex justify-content-between align-items-center">
                    <div>
                        <h2 class="app-card__title">Low-Stock IT Supplies</h2>
                        <p class="app-card__subtitle">Spare parts at or below reorder threshold.</p>
                    </div>
                    <a class="btn btn-sm btn-outline-primary" href="<?= base_url('miso/assets#supplies'); ?>">Manage Stock</a>
                </div>
                <div class="app-card__body table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead><tr><th>Code</th><th>Item</th><th class="text-end">Stock</th><th class="text-end">Reorder</th></tr></thead>
                        <tbody>
                        <?php foreach (($s['low_stock_supplies'] ?? []) as $ls): ?>
                            <tr>
                                <td><?= esc($ls['item_code']); ?></td>
                                <td><?= esc($ls['item_name']); ?></td>
                                <td class="text-end"><span class="badge bg-danger"><?= (int) $ls['current_stock']; ?> <?= esc($ls['unit']); ?></span></td>
                                <td class="text-end"><?= (int) $ls['reorder_level']; ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if (empty($s['low_stock_supplies'])): ?>
                            <tr><td colspan="4" class="text-center text-muted py-3">All IT supplies are above reorder levels.</td></tr>
                        <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
    </div>

    <section class="app-card">
        <div class="app-card__header d-flex justify-content-between align-items-center">
            <div>
                <h2 class="app-card__title">Recent Service Requests</h2>
                <p class="app-card__subtitle">Latest MISO &amp; TDMS-routed IT support tickets.</p>
            </div>
            <a class="btn btn-sm btn-outline-secondary" href="<?= base_url('miso/tickets'); ?>">View All Tickets</a>
        </div>
        <div class="app-card__body table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th>Ticket</th><th>Subject</th><th>Office</th><th>Priority</th><th>Status</th><th>SLA</th></tr></thead>
                <tbody>
                <?php foreach (($s['recent_tickets'] ?? []) as $r): ?>
                    <tr>
                        <td><a class="fw-semibold" href="<?= base_url('miso/tickets/' . (int) $r['id']); ?>"><?= esc($r['ticket_number']); ?></a></td>
                        <td><?= esc($r['subject']); ?></td>
                        <td><?= esc($r['office_name'] ?? '—'); ?></td>
                        <td><span class="badge bg-<?= esc($r['priority_color'] ?? 'secondary'); ?>"><?= esc($r['priority_name'] ?? 'Normal'); ?></span></td>
                        <td><span class="badge bg-info text-dark"><?= esc(str_replace('_', ' ', $r['status'])); ?></span></td>
                        <td><span class="badge bg-<?= $r['sla_status'] === 'breached' ? 'danger' : ($r['sla_status'] === 'met' ? 'success' : 'secondary'); ?>"><?= esc($r['sla_status']); ?></span></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (empty($s['recent_tickets'])): ?>
                    <tr><td colspan="6" class="text-center text-muted py-4">No tickets submitted yet.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?= $this->include('miso/modals/ticket_create_modal'); ?>
<?= $this->endSection(); ?>
<?= $this->section('scripts'); ?>
<script <?= csp_script_nonce(); ?>>window.MISO_BASE_URL = <?= json_encode(base_url()); ?>;</script>
<script src="<?= base_url('assets/miso/js/miso-helpdesk.js'); ?>"></script>
<?= $this->endSection(); ?>
