<?php $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<?php $s = $summary ?? []; ?>
<div class="app-page miso-shell">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">Employee Self-Service Portal</div>
            <h1 class="app-header__title">My IT Service Requests</h1>
        </div>
        <div class="app-header__actions">
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#misoCreateTicketModal">
                <i data-feather="plus-circle" class="me-1" aria-hidden="true"></i>Submit Maintenance / Repair Request
            </button>
        </div>
    </header>

    <?= $this->include('miso/partials/nav'); ?>

    <div class="row row-cols-1 row-cols-md-3 g-3 mb-4">
        <div class="col"><div class="app-stat-card h-100">
            <div class="app-stat-card__icon"><i data-feather="inbox" aria-hidden="true"></i></div>
            <div class="app-stat-card__body"><div class="app-stat-card__label">Total Visible Tickets</div><div class="app-stat-card__value"><?= (int) ($s['total_tickets'] ?? 0); ?></div></div>
        </div></div>
        <div class="col"><div class="app-stat-card h-100">
            <div class="app-stat-card__icon app-stat-card__icon--info"><i data-feather="tool" aria-hidden="true"></i></div>
            <div class="app-stat-card__body"><div class="app-stat-card__label">In Progress / Open</div><div class="app-stat-card__value"><?= (int) ($s['open_tickets'] ?? 0); ?></div></div>
        </div></div>
        <div class="col"><div class="app-stat-card h-100">
            <div class="app-stat-card__icon app-stat-card__icon--warning"><i data-feather="check-circle" aria-hidden="true"></i></div>
            <div class="app-stat-card__body"><div class="app-stat-card__label">Awaiting My Acknowledgment</div><div class="app-stat-card__value"><?= (int) ($s['awaiting_acknowledgment'] ?? 0); ?></div></div>
        </div></div>
    </div>

    <?php if (! empty($s['catalog'])): ?>
    <section class="app-card mb-4">
        <div class="app-card__header">
            <div><h2 class="app-card__title">Service Catalog</h2><p class="app-card__subtitle">Select a service below to pre-fill a new maintenance or repair request.</p></div>
        </div>
        <div class="app-card__body">
            <div class="row g-3">
                <?php foreach ($s['catalog'] as $cat): ?>
                    <div class="col-md-4">
                        <div class="border rounded p-3 h-100 d-flex flex-column">
                            <div class="fw-semibold"><?= esc($cat['name']); ?></div>
                            <div class="text-muted small mb-2"><?= esc($cat['description'] ?? ''); ?></div>
                            <div class="mt-auto d-flex justify-content-between align-items-center">
                                <span class="badge bg-light text-dark">Target: <?= esc($cat['estimated_sla_text'] ?? 'Standard SLA'); ?></span>
                                <button type="button" class="btn btn-sm btn-outline-primary miso-catalog-req" data-cat="<?= (int) ($cat['category_id'] ?? 0); ?>" data-prio="<?= (int) ($cat['default_priority_id'] ?? 0); ?>" data-subject="<?= esc($cat['name'], 'attr'); ?>" data-bs-toggle="modal" data-bs-target="#misoCreateTicketModal">Request</button>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>
    <?php endif; ?>

    <section class="app-card">
        <div class="app-card__header"><div><h2 class="app-card__title">My / Department Tickets</h2></div></div>
        <div class="app-card__body table-responsive">
            <table id="misoMyTicketsTable" class="table table-hover align-middle w-100">
                <thead><tr><th>Ticket No.</th><th>Subject</th><th>Priority</th><th>Technician</th><th>Status</th><th>SLA</th><th class="actions-column">Actions</th></tr></thead>
            </table>
        </div>
    </section>
</div>
<?= $this->include('miso/modals/ticket_create_modal'); ?>
<?= $this->endSection(); ?>
<?= $this->section('scripts'); ?>
<script <?= csp_script_nonce(); ?>>window.MISO_BASE_URL = <?= json_encode(base_url()); ?>;</script>
<script src="<?= base_url('assets/miso/js/miso-helpdesk.js'); ?>"></script>
<script <?= csp_script_nonce(); ?>>
$(function () {
    new DataTable('#misoMyTicketsTable', {
        processing: true,
        serverSide: true,
        responsive: true,
        ajax: '<?= base_url('miso/api/tickets'); ?>',
        columns: [
            { data: 'ticket_number', render: function (d, t, r) { return '<a href="<?= base_url('miso/tickets'); ?>/' + r.id + '" class="fw-semibold">' + d + '</a>'; } },
            { data: 'subject' },
            { data: 'priority_name', render: function (d, t, r) { return '<span class="badge bg-' + (r.priority_color || 'secondary') + '">' + (d || 'Normal') + '</span>'; } },
            { data: 'technician_name', defaultContent: 'Unassigned' },
            { data: 'status', render: function (d) { return '<span class="badge bg-info text-dark">' + (d || '').replace(/_/g, ' ') + '</span>'; } },
            { data: 'sla_status', render: function (d) { var c = d === 'breached' ? 'danger' : (d === 'warning' ? 'warning' : (d === 'met' ? 'success' : 'secondary')); return '<span class="badge bg-' + c + '">' + (d || 'on_track') + '</span>'; } },
            { data: 'id', orderable: false, render: function (id) {
                return '<div class="btn-group btn-group-sm"><a class="btn btn-outline-primary" href="<?= base_url('miso/tickets'); ?>/' + id + '">View</a>' +
                       '<a class="btn btn-outline-secondary" target="_blank" href="<?= base_url('miso/tickets'); ?>/' + id + '/print">PDF</a></div>';
            }}
        ]
    });
    $(document).on('click', '.miso-catalog-req', function () {
        var f = $('#misoCreateTicketForm');
        if ($(this).data('cat')) f.find('[name="category_id"]').val($(this).data('cat'));
        if ($(this).data('prio')) f.find('[name="priority_id"]').val($(this).data('prio'));
        if ($(this).data('subject')) f.find('[name="subject"]').val($(this).data('subject') + ': ');
    });
});
</script>
<?= $this->endSection(); ?>
