<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<?php
$perms = $tdmsPermissions ?? [];
$canManage = in_array('documents.manage', $perms, true) || in_array('documents.create', $perms, true);
$canDelete = in_array('documents.manage', $perms, true) || in_array('documents.delete', $perms, true);
$categories = ['Incoming communications', 'Outgoing communications', 'Internal memoranda', 'Office orders', 'Executive orders', 'Municipal ordinances', 'Municipal resolutions', 'Endorsements', 'Certifications', 'Contracts', 'Agreements', 'Reports', 'Meeting documents', 'Administrative issuances', 'Financial documents', 'Personnel documents', 'Procurement documents', 'Legal documents', 'Project documents'];
$docStatuses = ['draft', 'registered', 'received', 'routed', 'for_review', 'for_approval', 'approved', 'released', 'returned', 'archived', 'superseded', 'cancelled'];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
    <div>
        <h1 class="h3 mb-1">Document Management</h1>
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0 small"><li class="breadcrumb-item"><a href="<?= base_url('dashboard'); ?>">Dashboard</a></li><li class="breadcrumb-item active">Documents</li></ol></nav>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= base_url('transaction-documents/reports/documents.csv'); ?>" class="btn btn-outline-secondary btn-sm">Export CSV</a>
        <?php if ($canManage) : ?>
            <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#uploadDocModal">+ Register Document</button>
        <?php endif; ?>
    </div>
</div>

<?= view('tdms/_nav'); ?>

<!-- Filter Bar -->
<form method="get" action="<?= base_url('transaction-documents/documents'); ?>" class="card border-0 shadow-sm mb-3">
    <div class="card-body py-2">
        <div class="row g-2 align-items-end">
            <div class="col-md-3"><label class="form-label form-label-sm mb-1">Search</label><input class="form-control form-control-sm" type="text" name="q" value="<?= esc($filters['q'] ?? '', 'attr'); ?>" placeholder="DOC #, Title, Keywords"></div>
            <div class="col-md-2"><label class="form-label form-label-sm mb-1">Direction</label><select class="form-select form-select-sm" name="direction"><option value="">All</option><option value="incoming" <?= ($filters['direction'] ?? '') === 'incoming' ? 'selected' : ''; ?>>Incoming</option><option value="outgoing" <?= ($filters['direction'] ?? '') === 'outgoing' ? 'selected' : ''; ?>>Outgoing</option><option value="internal" <?= ($filters['direction'] ?? '') === 'internal' ? 'selected' : ''; ?>>Internal</option></select></div>
            <div class="col-md-2"><label class="form-label form-label-sm mb-1">Status</label><select class="form-select form-select-sm" name="status"><option value="">All</option><?php foreach ($docStatuses as $ds) : ?><option value="<?= esc($ds, 'attr'); ?>" <?= ($filters['status'] ?? '') === $ds ? 'selected' : ''; ?>><?= esc(ucwords(str_replace('_', ' ', $ds))); ?></option><?php endforeach; ?></select></div>
            <div class="col-md-3"><label class="form-label form-label-sm mb-1">Confidentiality</label><select class="form-select form-select-sm" name="confidentiality"><option value="">All Levels</option><option value="public">Public</option><option value="internal">Internal</option><option value="restricted">Restricted</option><option value="confidential">Confidential</option><option value="highly_confidential">Highly Confidential</option></select></div>
            <div class="col-md-2 d-flex gap-1"><button type="submit" class="btn btn-primary btn-sm flex-grow-1">Filter</button><a href="<?= base_url('transaction-documents/documents'); ?>" class="btn btn-outline-secondary btn-sm">Reset</a></div>
        </div>
    </div>
</form>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle data-table" id="documentsTable" width="100%">
                <thead>
                    <tr>
                        <th>DOC #</th>
                        <th>Title &amp; Category</th>
                        <th>Direction</th>
                        <th>Offices</th>
                        <th>Security / Ver</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($documents as $d) : ?>
                        <tr>
                            <td class="text-nowrap"><code><?= esc($d['document_number'] ?? ('DOC-' . $d['id'])); ?></code><div class="small text-muted"><?= esc(substr((string) $d['created_at'], 0, 10)); ?></div></td>
                            <td><strong><?= esc($d['title']); ?></strong><div class="small text-muted"><?= esc($d['document_category'] ?? $d['document_type']); ?></div></td>
                            <td><span class="badge bg-light text-dark border"><?= esc(ucfirst((string) $d['direction'])); ?></span></td>
                            <td class="small"><div>From: <?= esc($d['originating_office_name'] ?? ($d['sender_name'] ?? '—')); ?></div><div>To: <?= esc($d['receiving_office_name'] ?? ($d['recipient_name'] ?? '—')); ?></div></td>
                            <td><span class="badge bg-secondary"><?= esc($d['confidentiality_level'] ?? 'internal'); ?></span> <span class="badge bg-info text-dark">v<?= (int) ($d['version_number'] ?? 1); ?></span></td>
                            <td><span class="badge bg-primary"><?= esc(ucwords(str_replace('_', ' ', (string) ($d['document_status'] ?? $d['route_status'])))); ?></span></td>
                            <td class="text-end text-nowrap">
                                <button type="button" class="btn btn-outline-secondary btn-sm btn-view-doc" data-id="<?= (int) $d['id']; ?>">View</button>
                                <a href="<?= base_url('transaction-documents/documents/' . (int) $d['id'] . '/file?download=1'); ?>" class="btn btn-outline-dark btn-sm">Download</a>
                                <?php if ($canManage) : ?>
                                    <button type="button" class="btn btn-outline-primary btn-sm btn-route-doc" data-id="<?= (int) $d['id']; ?>" data-title="<?= esc($d['title'], 'attr'); ?>">Route</button>
                                    <button type="button" class="btn btn-outline-info btn-sm btn-version-doc" data-id="<?= (int) $d['id']; ?>" data-title="<?= esc($d['title'], 'attr'); ?>">New Ver</button>
                                <?php endif; ?>
                                <?php if ($canDelete) : ?>
                                    <button type="button" class="btn btn-outline-danger btn-sm btn-delete-doc" data-id="<?= (int) $d['id']; ?>" data-title="<?= esc($d['title'], 'attr'); ?>">Delete</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Register Document Modal -->
<div class="modal fade" id="uploadDocModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered"><div class="modal-content">
        <form action="<?= base_url('transaction-documents/documents'); ?>" method="post" enctype="multipart/form-data">
            <?= csrf_field(); ?>
            <div class="modal-header"><h2 class="modal-title fs-5">Register Document</h2><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-3"><label class="form-label">Direction</label><select class="form-select" name="direction" required><option value="incoming">Incoming</option><option value="outgoing">Outgoing</option><option value="internal">Internal</option></select></div>
                    <div class="col-md-4"><label class="form-label">Category</label><select class="form-select" name="document_category"><?php foreach ($categories as $c) : ?><option value="<?= esc($c, 'attr'); ?>"><?= esc($c); ?></option><?php endforeach; ?></select></div>
                    <div class="col-md-5"><label class="form-label">Document Type</label><select class="form-select" name="document_type" required><?php foreach ($documentTypes as $dt) : ?><option value="<?= esc($dt['name'], 'attr'); ?>"><?= esc($dt['name']); ?></option><?php endforeach; ?></select></div>
                    <div class="col-md-8"><label class="form-label">Document Title</label><input class="form-control" type="text" name="title" required maxlength="240"></div>
                    <div class="col-md-4"><label class="form-label">Confidentiality Level</label><select class="form-select" name="confidentiality_level"><option value="public">Public</option><option value="internal" selected>Internal</option><option value="restricted">Restricted</option><option value="confidential">Confidential</option><option value="highly_confidential">Highly Confidential</option></select></div>
                    <div class="col-md-4"><label class="form-label">Originating Office</label><select class="form-select" name="originating_office_id"><option value="">External / N/A</option><?php foreach ($offices as $o) : ?><option value="<?= (int) $o['id']; ?>"><?= esc($o['office_name']); ?></option><?php endforeach; ?></select></div>
                    <div class="col-md-4"><label class="form-label">Receiving Office</label><select class="form-select" name="receiving_office_id"><option value="">Select Office</option><?php foreach ($offices as $o) : ?><option value="<?= (int) $o['id']; ?>"><?= esc($o['office_name']); ?></option><?php endforeach; ?></select></div>
                    <div class="col-md-4"><label class="form-label">Custodian</label><select class="form-select" name="custodian_user_id"><option value="">Current User</option><?php foreach ($users as $u) : ?><option value="<?= (int) $u['id']; ?>"><?= esc($u['fullname']); ?></option><?php endforeach; ?></select></div>
                    <div class="col-md-4"><label class="form-label">Sender</label><input class="form-control" type="text" name="sender_name"></div>
                    <div class="col-md-4"><label class="form-label">Recipient</label><input class="form-control" type="text" name="recipient_name"></div>
                    <div class="col-md-4"><label class="form-label">Linked Transaction</label><select class="form-select" name="transaction_id"><option value="">None</option><?php foreach ($transactions as $t) : ?><option value="<?= (int) $t['id']; ?>"><?= esc($t['transaction_number'] . ' — ' . $t['subject']); ?></option><?php endforeach; ?></select></div>
                    <div class="col-md-6"><label class="form-label">Keywords / Tags</label><input class="form-control" type="text" name="keywords" placeholder="comma-separated keywords"></div>
                    <div class="col-md-6"><label class="form-label">Physical Records Location</label><input class="form-control" type="text" name="physical_location" placeholder="Cabinet / Shelf / Box"></div>
                    <div class="col-md-12"><label class="form-label">Digital Attachment</label><input class="form-control" type="file" name="document" required></div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Register &amp; Upload</button></div>
        </form>
    </div></div>
</div>

<!-- View Document Modal -->
<div class="modal fade" id="viewDocModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered"><div class="modal-content">
        <div class="modal-header"><h2 class="modal-title fs-5" id="viewDocTitle">Document Details</h2><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body" id="viewDocBody"><p class="text-muted">Loading...</p></div>
    </div></div>
</div>

<!-- Route Document Modal -->
<div class="modal fade" id="routeDocModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content">
        <form id="routeDocForm" method="post">
            <?= csrf_field(); ?>
            <div class="modal-header"><h2 class="modal-title fs-5" id="routeDocTitle">Route Document</h2><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6"><label class="form-label">Routing Mode</label><select class="form-select" name="routing_mode"><option value="sequential">Sequential Routing</option><option value="parallel">Parallel Routing</option></select></div>
                    <div class="col-md-6"><label class="form-label">Routing Deadline</label><input class="form-control" type="date" name="deadline_at"></div>
                    <div class="col-md-6"><label class="form-label">Target Departments</label><select class="form-select" name="target_office_ids[]" multiple size="4"><?php foreach ($offices as $o) : ?><option value="<?= (int) $o['id']; ?>"><?= esc($o['office_name']); ?></option><?php endforeach; ?></select></div>
                    <div class="col-md-6"><label class="form-label">Target Employees</label><select class="form-select" name="target_user_ids[]" multiple size="4"><?php foreach ($users as $u) : ?><option value="<?= (int) $u['id']; ?>"><?= esc($u['fullname']); ?></option><?php endforeach; ?></select></div>
                    <div class="col-md-12"><label class="form-label">Routing Instruction / Remarks</label><textarea class="form-control" name="instruction" rows="2"></textarea></div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Dispatch Route</button></div>
        </form>
    </div></div>
</div>

<!-- New Version Modal -->
<div class="modal fade" id="versionDocModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <form id="versionDocForm" method="post" enctype="multipart/form-data">
            <?= csrf_field(); ?>
            <div class="modal-header"><h2 class="modal-title fs-5" id="versionDocTitle">Upload New Version</h2><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2"><label class="form-label">New File</label><input class="form-control" type="file" name="document" required></div>
                <div class="mb-2"><label class="form-label">Revision Remarks</label><textarea class="form-control" name="revision_remarks" rows="2" required></textarea></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Upload Version</button></div>
        </form>
    </div></div>
</div>

<!-- Delete Document Modal -->
<div class="modal fade" id="deleteDocModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <form id="deleteDocForm" method="post">
            <?= csrf_field(); ?>
            <div class="modal-header"><h2 class="modal-title fs-5 text-danger">Delete Document</h2><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <p class="small">Soft-delete <strong id="deleteDocTitle"></strong>. This action is audited.</p>
                <div class="mb-2"><label class="form-label">Deletion Reason</label><textarea class="form-control" name="reason" required rows="2"></textarea></div>
                <div class="mb-2"><label class="form-label">Confirm Password</label><input class="form-control" type="password" name="password" required></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-danger">Confirm Delete</button></div>
        </form>
    </div></div>
</div>
<?= $this->endSection(); ?>

<?= $this->section('javascript'); ?>
<script <?= csp_script_nonce() ?>>
$(function () {
    function showModal(id) {
        const el = document.getElementById(id);
        if (!el || !window.bootstrap || !bootstrap.Modal) return;
        const modal = bootstrap.Modal.getInstance(el) || new bootstrap.Modal(el);
        modal.show();
    }

    $(document).on('click', '.btn-view-doc', function () {
        const id = $(this).data('id');
        $('#viewDocTitle').text('Document Details');
        $('#viewDocBody').html('<p class="text-muted">Loading...</p>');
        showModal('viewDocModal');
        $.getJSON('<?= base_url('transaction-documents/documents'); ?>/' + id + '/view')
            .done(function (d) {
                $('#viewDocTitle').text((d.document_number || '') + ' — ' + (d.title || 'Document Details'));
                let html = '<div class="row g-2 small mb-3"><div class="col-md-4"><strong>Category:</strong> ' + $('<span>').text(d.document_category || d.document_type || '—').html() + '</div><div class="col-md-4"><strong>Security:</strong> ' + $('<span>').text(d.confidentiality_level || 'internal').html() + '</div><div class="col-md-4"><strong>Version:</strong> v' + (d.version_number || 1) + '</div></div>';
                html += '<h6 class="fw-bold">Version History</h6><ul class="list-group list-group-flush small mb-3">';
                (d.versions || []).forEach(v => { html += '<li class="list-group-item">v' + v.version_number + ' — ' + $('<span>').text(v.original_name || '').html() + ' (' + $('<span>').text(v.revision_remarks || '').html() + ')</li>'; });
                html += '</ul><h6 class="fw-bold">Routing History</h6><ul class="list-group list-group-flush small">';
                (d.routes || []).forEach(r => { html += '<li class="list-group-item">Step ' + r.step_order + ' (' + $('<span>').text(r.routing_mode || '').html() + '): ' + $('<span>').text(r.office_name || r.target_user_name || '—').html() + ' — <strong>' + $('<span>').text(r.status || '').html() + '</strong></li>'; });
                html += '</ul>';
                $('#viewDocBody').html(html);
            })
            .fail(function (xhr) {
                const msg = (xhr.responseJSON && xhr.responseJSON.error) ? xhr.responseJSON.error : 'Unable to load document details.';
                $('#viewDocBody').html('<div class="alert alert-danger mb-0">' + $('<span>').text(msg).html() + '</div>');
            });
    });
    $(document).on('click', '.btn-route-doc', function () {
        $('#routeDocForm').attr('action', '<?= base_url('transaction-documents/documents'); ?>/' + $(this).data('id') + '/routes');
        $('#routeDocTitle').text('Route: ' + $(this).data('title'));
        showModal('routeDocModal');
    });
    $(document).on('click', '.btn-version-doc', function () {
        $('#versionDocForm').attr('action', '<?= base_url('transaction-documents/documents'); ?>/' + $(this).data('id') + '/versions');
        $('#versionDocTitle').text('New Version: ' + $(this).data('title'));
        showModal('versionDocModal');
    });
    $(document).on('click', '.btn-delete-doc', function () {
        $('#deleteDocForm').attr('action', '<?= base_url('transaction-documents/documents'); ?>/' + $(this).data('id') + '/delete');
        $('#deleteDocTitle').text($(this).data('title'));
        showModal('deleteDocModal');
    });
});
</script>
<?= $this->endSection(); ?>
