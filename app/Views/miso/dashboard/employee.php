<?php $this->extend('layouts/main'); ?>
<?= $this->section('styles'); ?>
<link rel="stylesheet" href="<?= base_url('assets/miso/css/miso.css'); ?>">
<?= $this->endSection(); ?>

<?= $this->section('content'); ?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">Employee Self-Service Portal</div>
            <h1 class="app-header__title">My IT Service Requests</h1>
        </div>
        <div class="app-header__actions">
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#misoCreateTicketModal">
                <i data-feather="plus-circle" class="me-1"></i> Submit Repair / Support Request
            </button>
        </div>
    </header>

    <?= $this->include('miso/partials/nav'); ?>

    <div class="row g-3 mb-4">
        <div class="col-md-4"><div class="card miso-kpi-card"><div class="card-body"><div class="text-muted small">My / Office Tickets</div><div class="fs-2 fw-bold"><?= (int) ($summary['total_tickets'] ?? 0); ?></div></div></div></div>
        <div class="col-md-4"><div class="card miso-kpi-card"><div class="card-body"><div class="text-muted small">Active Requests</div><div class="fs-2 fw-bold text-primary"><?= (int) ($summary['open_tickets'] ?? 0); ?></div></div></div></div>
        <div class="col-md-4"><div class="card miso-kpi-card"><div class="card-body"><div class="text-muted small">Awaiting My Acknowledgment</div><div class="fs-2 fw-bold text-warning"><?= (int) ($summary['awaiting_acknowledgment'] ?? 0); ?></div></div></div></div>
    </div>

    <?php if (! empty($summary['catalog'])): ?>
        <div class="card mb-4">
            <div class="card-header"><h5 class="card-title mb-0">ICT Service Catalog</h5></div>
            <div class="card-body">
                <div class="row g-3">
                    <?php foreach ($summary['catalog'] as $cat): ?>
                        <div class="col-md-4">
                            <div class="border rounded p-3 h-100 d-flex flex-column justify-content-between">
                                <div>
                                    <div class="fw-semibold"><?= esc($cat['name']); ?></div>
                                    <div class="text-muted small mt-1"><?= esc($cat['description'] ?? ''); ?></div>
                                </div>
                                <div class="d-flex justify-content-between align-items-center mt-3">
                                    <span class="badge bg-light text-dark"><?= esc($cat['estimated_sla_text'] ?? 'Standard SLA'); ?></span>
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#misoCreateTicketModal">Request</button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <div class="card">
        <div class="card-header"><h5 class="card-title mb-0">Request History</h5></div>
        <div class="card-body">
            <table id="misoMyTicketsTable" class="table table-striped w-100">
                <thead><tr><th>Ticket No.</th><th>Subject</th><th>Priority</th><th>Technician</th><th>Status</th><th>SLA</th><th>Actions</th></tr></thead>
            </table>
        </div>
    </div>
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
                return '<a class="btn btn-sm btn-outline-primary me-1" href="<?= base_url('miso/tickets'); ?>/' + id + '">View</a>' +
                       '<a class="btn btn-sm btn-outline-secondary" target="_blank" href="<?= base_url('miso/tickets'); ?>/' + id + '/print">PDF</a>';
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
