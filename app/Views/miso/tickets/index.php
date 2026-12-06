<?php $this->extend('layouts/main'); ?>
<?= $this->section('styles'); ?>
<link rel="stylesheet" href="<?= base_url('assets/miso/css/miso.css'); ?>">
<?= $this->endSection(); ?>

<?= $this->section('content'); ?>
<div class="app-page miso-shell">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">MISO Helpdesk</div>
            <h1 class="app-header__title">Ticket Management</h1>
        </div>
        <div class="app-header__actions d-flex gap-2">
            <a href="<?= base_url('miso/reports/export'); ?>" class="btn btn-outline-success"><i data-feather="download" class="me-1"></i> Export Excel</a>
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#misoCreateTicketModal"><i data-feather="plus-circle" class="me-1"></i> New Ticket</button>
        </div>
    </header>

    <?= $this->include('miso/partials/nav'); ?>

    <ul class="nav nav-pills mb-3 gap-1" id="misoStatusTabs">
        <?php foreach (['all' => 'All', 'submitted' => 'Submitted', 'assigned' => 'Assigned', 'in_progress' => 'In Progress', 'pending_approval' => 'Pending Approval', 'overdue' => 'Overdue', 'resolved' => 'Resolved', 'closed' => 'Closed'] as $k => $lbl): ?>
            <li class="nav-item">
                <button type="button" class="nav-link <?= $k === 'all' ? 'active' : ''; ?>" data-status="<?= esc($k); ?>"><?= esc($lbl); ?></button>
            </li>
        <?php endforeach; ?>
    </ul>

    <div class="card">
        <div class="card-body">
            <table id="misoTicketsTable" class="table table-hover w-100">
                <thead>
                    <tr>
                        <th>Ticket No.</th>
                        <th>Subject</th>
                        <th>Office</th>
                        <th>Requester</th>
                        <th>Priority</th>
                        <th>Technician</th>
                        <th>Status</th>
                        <th>SLA</th>
                        <th class="actions-column">Actions</th>
                    </tr>
                </thead>
            </table>
        </div>
    </div>
</div>
<?= $this->include('miso/modals/create_ticket'); ?>
<script src="<?= base_url('assets/miso/js/miso.js'); ?>"></script>
<script <?= csp_script_nonce() ?>>
document.addEventListener('DOMContentLoaded', function () {
    var activeStatus = 'all';
    var dt = new DataTable('#misoTicketsTable', {
        processing: true,
        serverSide: true,
        responsive: true,
        ajax: {
            url: '<?= base_url('miso/api/tickets'); ?>',
            data: function (d) { d.status_filter = activeStatus; }
        },
        columns: [
            { data: 'ticket_number', render: function (d, t, r) { return '<a href="<?= base_url('miso/tickets'); ?>/' + r.id + '" class="fw-semibold">' + d + '</a>'; } },
            { data: 'subject' },
            { data: 'office_name', defaultContent: '—' },
            { data: 'requester_name' },
            { data: 'priority_name', render: function (d, t, r) { return '<span class="badge bg-' + (r.priority_color || 'secondary') + '">' + (d || 'Normal') + '</span>'; } },
            { data: 'technician_name', defaultContent: 'Unassigned' },
            { data: 'status', render: function (d) { return MisoApp.statusBadge(d); } },
            { data: 'sla_status', render: function (d) { return MisoApp.statusBadge(d); } },
            { data: 'id', orderable: false, render: function (id) {
                return '<a class="btn btn-sm btn-outline-primary me-1" href="<?= base_url('miso/tickets'); ?>/' + id + '">Open</a>' +
                       '<a class="btn btn-sm btn-outline-secondary" target="_blank" href="<?= base_url('miso/tickets'); ?>/' + id + '/print">PDF</a>';
            }}
        ]
    });

    document.querySelectorAll('#misoStatusTabs button').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.querySelectorAll('#misoStatusTabs button').forEach(function (b) { b.classList.remove('active'); });
            btn.classList.add('active');
            activeStatus = btn.getAttribute('data-status') || 'all';
            dt.ajax.reload();
        });
    });
});
</script>
<?= $this->endSection(); ?>
