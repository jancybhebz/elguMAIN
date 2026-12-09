<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<?php
$perms = $tdmsPermissions ?? [];
$canManage = in_array('transactions.manage', $perms, true) || in_array('transactions.create', $perms, true);
$canDelete = in_array('transactions.manage', $perms, true) || in_array('transactions.delete', $perms, true);
$canExport = in_array('reports.view', $perms, true) || in_array('transactions.export', $perms, true);
$totalCount = count($transactions);
$overdueCount = count(array_filter($transactions, static fn ($r) => ($r['sla_status'] ?? '') === 'overdue'));
$completedCount = count(array_filter($transactions, static fn ($r) => in_array($r['status'], ['completed', 'released', 'approved'], true)));
$pendingCount = $totalCount - $completedCount;
$categories = ['Citizen requests', 'Business transactions', 'Internal office requests', 'Interdepartmental referrals', 'Complaints', 'Inquiries', 'Applications', 'Certifications', 'Clearances', 'Endorsements', 'Service requests', 'Administrative requests', 'Document requests', 'ICT support requests', 'Executive referrals'];
$sources = ['walk_in' => 'Walk-in', 'telephone' => 'Telephone', 'email' => 'Email', 'website' => 'Website', 'mobile' => 'Mobile', 'referral' => 'Referral', 'executive_endorsement' => 'Executive endorsement', 'department_endorsement' => 'Department endorsement', 'social_media' => 'Social media', 'external_agency' => 'External agency'];
$statuses = ['draft', 'received', 'for_validation', 'for_assignment', 'assigned', 'in_progress', 'for_review', 'for_approval', 'approved', 'returned', 'on_hold', 'rejected', 'completed', 'released', 'cancelled', 'archived'];
$stages = ['registration', 'initial_validation', 'department_assignment', 'employee_assignment', 'processing', 'review', 'approval', 'completion', 'release', 'archiving'];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
    <div>
        <h1 class="h3 mb-1">Transaction Management</h1>
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0 small"><li class="breadcrumb-item"><a href="<?= base_url('dashboard'); ?>">Dashboard</a></li><li class="breadcrumb-item active">Transactions</li></ol></nav>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <?php if ($canExport) : ?>
            <div class="btn-group btn-group-sm">
                <a href="<?= base_url('transaction-documents/reports/transactions.csv'); ?>" class="btn btn-outline-secondary">CSV</a>
                <a href="<?= base_url('transaction-documents/reports/transactions.xlsx'); ?>" class="btn btn-outline-success">Excel</a>
                <a href="<?= base_url('transaction-documents/reports/transactions.pdf'); ?>" target="_blank" class="btn btn-outline-danger">PDF</a>
            </div>
        <?php endif; ?>
        <?php if ($canManage) : ?>
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#addTransactionModal">+ New Transaction</button>
        <?php endif; ?>
    </div>
</div>

<?= view('tdms/_nav'); ?>

<!-- Summary Cards -->
<div class="row g-3 mb-3">
    <div class="col-6 col-md-3"><div class="card border-0 shadow-sm"><div class="card-body py-2 px-3"><div class="small text-muted">Total</div><div class="h4 fw-bold mb-0"><?= number_format($totalCount); ?></div></div></div></div>
    <div class="col-6 col-md-3"><div class="card border-0 shadow-sm"><div class="card-body py-2 px-3"><div class="small text-muted">Active / Pending</div><div class="h4 fw-bold text-primary mb-0"><?= number_format($pendingCount); ?></div></div></div></div>
    <div class="col-6 col-md-3"><div class="card border-0 shadow-sm"><div class="card-body py-2 px-3"><div class="small text-muted">Completed / Released</div><div class="h4 fw-bold text-success mb-0"><?= number_format($completedCount); ?></div></div></div></div>
    <div class="col-6 col-md-3"><div class="card border-0 shadow-sm"><div class="card-body py-2 px-3"><div class="small text-muted">Overdue SLA</div><div class="h4 fw-bold text-danger mb-0"><?= number_format($overdueCount); ?></div></div></div></div>
</div>

<!-- Filter Bar -->
<form method="get" action="<?= base_url('transaction-documents/transactions'); ?>" class="card border-0 shadow-sm mb-3">
    <div class="card-body py-2">
        <div class="row g-2 align-items-end">
            <div class="col-md-2"><label class="form-label form-label-sm mb-1">Search</label><input class="form-control form-control-sm" type="text" name="q" value="<?= esc($filters['q'] ?? '', 'attr'); ?>" placeholder="TXN #, Subject, Client"></div>
            <div class="col-md-2"><label class="form-label form-label-sm mb-1">Department</label><select class="form-select form-select-sm" name="office_id"><option value="">All Departments</option><?php foreach ($offices as $o) : ?><option value="<?= (int) $o['id']; ?>" <?= ($filters['office_id'] ?? '') == $o['id'] ? 'selected' : ''; ?>><?= esc($o['office_name']); ?></option><?php endforeach; ?></select></div>
            <div class="col-md-2"><label class="form-label form-label-sm mb-1">Status</label><select class="form-select form-select-sm" name="status"><option value="">All Statuses</option><?php foreach ($statuses as $st) : ?><option value="<?= esc($st, 'attr'); ?>" <?= ($filters['status'] ?? '') === $st ? 'selected' : ''; ?>><?= esc(ucwords(str_replace('_', ' ', $st))); ?></option><?php endforeach; ?></select></div>
            <div class="col-md-2"><label class="form-label form-label-sm mb-1">Priority</label><select class="form-select form-select-sm" name="priority"><option value="">All</option><option value="low" <?= ($filters['priority'] ?? '') === 'low' ? 'selected' : ''; ?>>Low</option><option value="normal" <?= ($filters['priority'] ?? '') === 'normal' ? 'selected' : ''; ?>>Normal</option><option value="high" <?= ($filters['priority'] ?? '') === 'high' ? 'selected' : ''; ?>>High</option><option value="urgent" <?= ($filters['priority'] ?? '') === 'urgent' ? 'selected' : ''; ?>>Urgent</option></select></div>
            <div class="col-md-2"><label class="form-label form-label-sm mb-1">From</label><input class="form-control form-control-sm" type="date" name="date_from" value="<?= esc($filters['date_from'] ?? '', 'attr'); ?>"></div>
            <div class="col-md-2 d-flex gap-1"><button type="submit" class="btn btn-primary btn-sm flex-grow-1">Filter</button><a href="<?= base_url('transaction-documents/transactions'); ?>" class="btn btn-outline-secondary btn-sm">Reset</a></div>
        </div>
    </div>
</form>

<!-- DataTables Listing -->
<div class="card border-0 shadow-sm">
    <div class="card-body">
        <?php if ($canManage) : ?>
            <form method="post" action="<?= base_url('transaction-documents/transactions/bulk-status'); ?>" id="bulkTxnForm" class="d-flex flex-wrap gap-2 align-items-center mb-3">
                <?= csrf_field(); ?>
                <select class="form-select form-select-sm" name="status" style="max-width:200px;" required>
                    <option value="">Bulk action...</option>
                    <option value="in_review">Mark In Review</option>
                    <option value="approved">Mark Approved</option>
                    <option value="completed">Mark Completed</option>
                    <option value="rejected">Mark Rejected</option>
                </select>
                <button type="submit" class="btn btn-outline-primary btn-sm">Apply to Selected</button>
            </form>
        <?php endif; ?>
        <div class="table-responsive">
            <table class="table table-hover align-middle data-table" id="transactionsTable" width="100%">
                <thead>
                    <tr>
                        <th><input type="checkbox" id="selectAllTxns"></th>
                        <th>TXN #</th>
                        <th>Category / Type</th>
                        <th>Subject</th>
                        <th>Client</th>
                        <th>Department / Assignee</th>
                        <th>Status / SLA</th>
                        <th>Priority</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($transactions as $t) : ?>
                        <?php
                        $slaClass = match ($t['sla_status'] ?? 'on_track') {
                            'overdue' => 'danger',
                            'warning' => 'warning',
                            'met'     => 'success',
                            default   => 'secondary',
                        };
                        ?>
                        <tr>
                            <td><input type="checkbox" class="txn-checkbox" name="transaction_ids[]" value="<?= (int) $t['id']; ?>" form="bulkTxnForm"></td>
                            <td class="text-nowrap"><a href="<?= base_url('transaction-documents/transactions/' . (int) $t['id']); ?>" class="fw-semibold text-decoration-none"><?= esc($t['transaction_number']); ?></a><div class="small text-muted"><?= esc(substr((string) $t['created_at'], 0, 10)); ?></div></td>
                            <td><div class="small fw-semibold"><?= esc($t['transaction_category'] ?? 'Citizen requests'); ?></div><div class="small text-muted"><?= esc($t['request_type']); ?></div></td>
                            <td><?= esc($t['subject']); ?></td>
                            <td><?= esc($t['citizen_name']); ?></td>
                            <td><div><?= esc($t['office_name'] ?? 'Unassigned'); ?></div><div class="small text-muted"><?= esc($t['assigned_user_name'] ?? ($t['role_name'] ?? '')); ?></div></td>
                            <td><span class="badge bg-light text-dark border"><?= esc(ucwords(str_replace('_', ' ', (string) $t['status']))); ?></span> <span class="badge bg-<?= $slaClass; ?>"><?= esc(strtoupper((string) ($t['sla_status'] ?? 'on_track'))); ?></span></td>
                            <td><span class="badge bg-<?= $t['priority'] === 'urgent' ? 'danger' : ($t['priority'] === 'high' ? 'warning text-dark' : 'secondary'); ?>"><?= esc(ucfirst((string) $t['priority'])); ?></span></td>
                            <td class="text-end text-nowrap">
                                <button type="button" class="btn btn-outline-secondary btn-sm btn-view-txn" data-id="<?= (int) $t['id']; ?>">View</button>
                                <?php if ($canManage) : ?>
                                    <button type="button" class="btn btn-outline-primary btn-sm btn-transition-txn" data-id="<?= (int) $t['id']; ?>" data-num="<?= esc($t['transaction_number'], 'attr'); ?>" data-status="<?= esc($t['status'], 'attr'); ?>" data-stage="<?= esc($t['current_stage'] ?? 'registration', 'attr'); ?>">Route / Act</button>
                                <?php endif; ?>
                                <a href="<?= base_url('transaction-documents/transactions/' . (int) $t['id'] . '/print/slip'); ?>" target="_blank" class="btn btn-outline-dark btn-sm">Print</a>
                                <?php if ($canDelete) : ?>
                                    <button type="button" class="btn btn-outline-danger btn-sm btn-delete-txn" data-id="<?= (int) $t['id']; ?>" data-num="<?= esc($t['transaction_number'], 'attr'); ?>">Delete</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Transaction Modal -->
<div class="modal fade" id="addTransactionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered"><div class="modal-content">
        <form id="addTransactionForm" action="<?= base_url('transaction-documents/transactions'); ?>" method="post" enctype="multipart/form-data">
            <?= csrf_field(); ?>
            <div class="modal-header"><h2 class="modal-title fs-5">Register Transaction</h2><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div id="duplicateWarning" class="alert alert-warning d-none small"></div>
                <div class="row g-3">
                    <div class="col-md-4"><label class="form-label">Transaction Category</label><select class="form-select" name="transaction_category" required><?php foreach ($categories as $c) : ?><option value="<?= esc($c, 'attr'); ?>"><?= esc($c); ?></option><?php endforeach; ?></select></div>
                    <div class="col-md-4"><label class="form-label">Request / Service Type</label><select class="form-select" name="request_type" required><?php foreach ($requestTypes as $rt) : ?><option value="<?= esc($rt['name'], 'attr'); ?>"><?= esc($rt['name']); ?></option><?php endforeach; ?></select></div>
                    <div class="col-md-4"><label class="form-label">Source / Channel</label><select class="form-select" name="source_channel"><?php foreach ($sources as $sk => $sv) : ?><option value="<?= esc($sk, 'attr'); ?>"><?= esc($sv); ?></option><?php endforeach; ?></select></div>
                    <div class="col-md-8"><label class="form-label">Subject</label><input class="form-control" type="text" name="subject" id="txnSubjectInput" required maxlength="240"></div>
                    <div class="col-md-4"><label class="form-label">Reference Number (Optional)</label><input class="form-control" type="text" name="reference_number" maxlength="80"></div>
                    <div class="col-md-4"><label class="form-label">Client / Constituent Name</label><input class="form-control" type="text" name="citizen_name" id="txnClientInput" required maxlength="180"></div>
                    <div class="col-md-3"><label class="form-label">Client Classification</label><input class="form-control" type="text" name="client_classification" placeholder="Resident / Business / LGU"></div>
                    <div class="col-md-2"><label class="form-label">Mobile</label><input class="form-control" type="text" name="citizen_mobile"></div>
                    <div class="col-md-3"><label class="form-label">Email</label><input class="form-control" type="email" name="citizen_email"></div>
                    <div class="col-md-4"><label class="form-label">Receiving Department</label><select class="form-select" name="office_id"><option value="">Select department</option><?php foreach ($offices as $o) : ?><option value="<?= (int) $o['id']; ?>"><?= esc($o['office_name']); ?></option><?php endforeach; ?></select></div>
                    <div class="col-md-4"><label class="form-label">Assign Employee</label><select class="form-select" name="assigned_user_id"><option value="">Unassigned</option><?php foreach ($users as $u) : ?><option value="<?= (int) $u['id']; ?>"><?= esc($u['fullname']); ?></option><?php endforeach; ?></select></div>
                    <div class="col-md-2"><label class="form-label">Priority</label><select class="form-select" name="priority"><option value="low">Low</option><option value="normal" selected>Normal</option><option value="high">High</option><option value="urgent">Urgent</option></select></div>
                    <div class="col-md-2"><label class="form-label">Confidentiality</label><select class="form-select" name="confidentiality_level"><option value="public">Public</option><option value="internal" selected>Internal</option><option value="restricted">Restricted</option><option value="confidential">Confidential</option><option value="highly_confidential">Highly Confidential</option></select></div>
                    <div class="col-md-12"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="2"></textarea></div>
                    <div class="col-md-12"><label class="form-label">Attachments (up to 10 files)</label><input class="form-control" type="file" name="attachments[]" multiple></div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Register Transaction</button></div>
        </form>
    </div></div>
</div>

<!-- View Transaction Modal -->
<div class="modal fade" id="viewTxnModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered"><div class="modal-content">
        <div class="modal-header"><h2 class="modal-title fs-5" id="viewTxnTitle">Transaction Details</h2><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body" id="viewTxnBody"><p class="text-muted">Loading...</p></div>
    </div></div>
</div>

<!-- Transition / Route Modal -->
<div class="modal fade" id="transitionTxnModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <form id="transitionTxnForm" method="post">
            <?= csrf_field(); ?>
            <div class="modal-header"><h2 class="modal-title fs-5" id="transitionTxnTitle">Update / Route Transaction</h2><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2"><label class="form-label">New Status</label><select class="form-select" name="status" id="transStatus"><?php foreach ($statuses as $st) : ?><option value="<?= esc($st, 'attr'); ?>"><?= esc(ucwords(str_replace('_', ' ', $st))); ?></option><?php endforeach; ?></select></div>
                <div class="mb-2"><label class="form-label">Workflow Stage</label><select class="form-select" name="current_stage" id="transStage"><?php foreach ($stages as $stg) : ?><option value="<?= esc($stg, 'attr'); ?>"><?= esc(ucwords(str_replace('_', ' ', $stg))); ?></option><?php endforeach; ?></select></div>
                <div class="mb-2"><label class="form-label">Route to Department (Optional)</label><select class="form-select" name="to_office_id"><option value="">Keep current</option><?php foreach ($offices as $o) : ?><option value="<?= (int) $o['id']; ?>"><?= esc($o['office_name']); ?></option><?php endforeach; ?></select></div>
                <div class="mb-2"><label class="form-label">Assign Employee (Optional)</label><select class="form-select" name="assigned_user_id"><option value="">Keep current</option><?php foreach ($users as $u) : ?><option value="<?= (int) $u['id']; ?>"><?= esc($u['fullname']); ?></option><?php endforeach; ?></select></div>
                <div class="mb-2"><label class="form-label">Remarks / Notes</label><textarea class="form-control" name="remarks" rows="2"></textarea></div>
                <div class="form-check"><input class="form-check-input" type="checkbox" name="is_internal_remark" value="1" id="internalRemarkCheck"><label class="form-check-label" for="internalRemarkCheck">Internal remark (staff-only)</label></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Save Update</button></div>
        </form>
    </div></div>
</div>

<!-- Delete Transaction Modal (Reason + Password Confirmation) -->
<div class="modal fade" id="deleteTxnModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <form id="deleteTxnForm" method="post">
            <?= csrf_field(); ?>
            <div class="modal-header"><h2 class="modal-title fs-5 text-danger">Delete Transaction</h2><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <p class="small">You are soft-deleting <strong id="deleteTxnNum"></strong>. This action is audited.</p>
                <div class="mb-2"><label class="form-label">Deletion Reason</label><textarea class="form-control" name="reason" required rows="2"></textarea></div>
                <div class="mb-2"><label class="form-label">Confirm Your Password</label><input class="form-control" type="password" name="password" required></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-danger">Confirm Delete</button></div>
        </form>
    </div></div>
</div>
<?= $this->endSection(); ?>

<?= $this->section('javascript'); ?>
<script <?= csp_script_nonce() ?>>
$(function () {
    $('#selectAllTxns').on('change', function () { $('.txn-checkbox').prop('checked', this.checked); });
    let dupTimer;
    $('#txnClientInput, #txnSubjectInput').on('input', function () {
        clearTimeout(dupTimer);
        dupTimer = setTimeout(function () {
            const c = $('#txnClientInput').val(), s = $('#txnSubjectInput').val();
            if (c.length < 3 && s.length < 4) return;
            $.getJSON('<?= base_url('transaction-documents/transactions/duplicates'); ?>', { client_name: c, subject: s }, function (res) {
                if (res.duplicates && res.duplicates.length > 0) {
                    const list = res.duplicates.map(d => d.transaction_number + ' (' + d.subject + ')').join(', ');
                    $('#duplicateWarning').removeClass('d-none').text('Possible duplicate(s): ' + list);
                } else {
                    $('#duplicateWarning').addClass('d-none');
                }
            });
        }, 400);
    });
    function showModal(id) {
        const el = document.getElementById(id);
        if (!el || !window.bootstrap || !bootstrap.Modal) return;
        const modal = bootstrap.Modal.getInstance(el) || new bootstrap.Modal(el);
        modal.show();
    }
    $(document).on('click', '.btn-view-txn', function () {
        const id = $(this).data('id');
        $('#viewTxnTitle').text('Transaction Details');
        $('#viewTxnBody').html('<p class="text-muted">Loading...</p>');
        showModal('viewTxnModal');
        $.getJSON('<?= base_url('transaction-documents/transactions'); ?>/' + id + '/view')
            .done(function (r) {
                $('#viewTxnTitle').text((r.transaction_number || '') + ' — ' + (r.subject || 'Transaction Details'));
                let html = '<div class="row g-2 mb-3 small"><div class="col-md-4"><strong>Client:</strong> ' + $('<span>').text(r.citizen_name || '—').html() + '</div><div class="col-md-4"><strong>Department:</strong> ' + $('<span>').text(r.office_name || 'Unassigned').html() + '</div><div class="col-md-4"><strong>Status:</strong> ' + $('<span>').text(r.status || '').html() + ' (' + $('<span>').text(r.sla_status || 'on_track').html() + ')</div></div>';
                html += '<h6 class="fw-bold">Timeline</h6><ul class="list-group list-group-flush small mb-3">';
                (r.history || []).forEach(h => { html += '<li class="list-group-item"><strong>' + $('<span>').text(h.created_at || '').html() + '</strong> [' + $('<span>').text(h.status || '').html() + '] ' + $('<span>').text(h.remarks || '').html() + '</li>'; });
                html += '</ul>';
                $('#viewTxnBody').html(html);
            })
            .fail(function (xhr) {
                const msg = (xhr.responseJSON && xhr.responseJSON.error) ? xhr.responseJSON.error : 'Unable to load transaction details.';
                $('#viewTxnBody').html('<div class="alert alert-danger mb-0">' + $('<span>').text(msg).html() + '</div>');
            });
    });
    $(document).on('click', '.btn-transition-txn', function () {
        const id = $(this).data('id');
        $('#transitionTxnForm').attr('action', '<?= base_url('transaction-documents/transactions'); ?>/' + id + '/transition');
        $('#transitionTxnTitle').text('Update / Route ' + $(this).data('num'));
        $('#transStatus').val($(this).data('status'));
        $('#transStage').val($(this).data('stage'));
        showModal('transitionTxnModal');
    });
    $(document).on('click', '.btn-delete-txn', function () {
        const id = $(this).data('id');
        $('#deleteTxnForm').attr('action', '<?= base_url('transaction-documents/transactions'); ?>/' + id + '/delete');
        $('#deleteTxnNum').text($(this).data('num'));
        showModal('deleteTxnModal');
    });
});
</script>
<?= $this->endSection(); ?>
