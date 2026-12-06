<?php $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<?php $t = $ticket ?? []; $perms = $misoPermissions ?? []; $lk = $lookups ?? []; ?>
<div class="app-page miso-shell">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">Ticket Detail</div>
            <h1 class="app-header__title"><?= esc($t['ticket_number']); ?> — <?= esc($t['subject']); ?></h1>
        </div>
        <div class="app-header__actions d-flex flex-wrap gap-2">
            <a class="btn btn-outline-secondary" target="_blank" href="<?= base_url('miso/tickets/' . (int) $t['id'] . '/print'); ?>">
                <i data-feather="printer" class="me-1"></i>Print A4 Slip
            </a>
            <?php if (in_array('miso.ticket.edit', $perms, true)): ?>
                <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#misoEditTicketModal">Edit Ticket</button>
            <?php endif; ?>
            <?php if (in_array('miso.ticket.assign', $perms, true)): ?>
                <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#misoAssignModal">Assign Technician</button>
            <?php endif; ?>
            <?php if (in_array('miso.ticket.change_priority', $perms, true)): ?>
                <button class="btn btn-outline-warning" data-bs-toggle="modal" data-bs-target="#misoPriorityModal">Priority</button>
            <?php endif; ?>
            <?php if (in_array('miso.ticket.resolve', $perms, true) || in_array('miso.ticket.edit', $perms, true)): ?>
                <button class="btn btn-outline-dark" data-bs-toggle="modal" data-bs-target="#misoStatusModal">Status / Hold</button>
                <button class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#misoEscalateModal">Escalate</button>
                <button class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#misoReqApprovalModal">Request Approval</button>
            <?php endif; ?>
            <?php if (in_array('miso.ticket.resolve', $perms, true)): ?>
                <button class="btn btn-outline-info" data-bs-toggle="modal" data-bs-target="#misoDiagnosisModal">Add Diagnosis</button>
                <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#misoResolveModal">Resolve Ticket</button>
            <?php endif; ?>
            <?php if (in_array('miso.ticket.acknowledge', $perms, true) && ($t['status'] ?? '') === 'resolved'): ?>
                <button class="btn btn-warning" data-bs-toggle="modal" data-bs-target="#misoAckModal">Acknowledge &amp; Rate</button>
            <?php endif; ?>
        </div>
    </header>

    <?= $this->include('miso/partials/nav'); ?>

    <div class="row g-3 mb-3">
        <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body">
            <div class="small text-muted">Workflow Status</div>
            <div class="fw-bold text-uppercase"><?= esc(str_replace('_', ' ', $t['status'])); ?></div>
        </div></div></div>
        <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body">
            <div class="small text-muted">SLA Status</div>
            <div class="fw-bold text-uppercase"><?= esc($t['sla_status']); ?></div>
            <div class="small text-muted">Due: <?= esc($t['resolution_due_at'] ?? '—'); ?></div>
        </div></div></div>
        <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body">
            <div class="small text-muted">Approval Status</div>
            <div class="fw-bold text-uppercase"><?= esc(str_replace('_', ' ', $t['approval_status'])); ?></div>
        </div></div></div>
        <div class="col-md-3"><div class="card border-0 shadow-sm"><div class="card-body">
            <div class="small text-muted">Assigned Technician</div>
            <div class="fw-bold"><?= esc($t['technician_name'] ?? 'Unassigned'); ?></div>
        </div></div></div>
    </div>

    <ul class="nav nav-tabs mb-3" role="tablist">
        <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabOverview" type="button">Overview</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabTech" type="button">Technical Assessment</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabParts" type="button">Parts &amp; Costs</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabSla" type="button">SLA &amp; Approvals</button></li>
        <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabTimeline" type="button">Timeline &amp; Comments</button></li>
    </ul>

    <div class="tab-content">
        <div class="tab-pane fade show active" id="tabOverview">
            <div class="card border-0 shadow-sm"><div class="card-body">
                <p><strong>Requester:</strong> <?= esc($t['requester_name']); ?> | <strong>Office:</strong> <?= esc($t['office_name'] ?? '—'); ?> | <strong>Location:</strong> <?= esc($t['location'] ?? '—'); ?></p>
                <p><strong>Equipment:</strong> <?= esc($t['asset_code'] ? ($t['asset_code'] . ' — ' . $t['equipment_name']) : ($t['unregistered_equipment_name'] ?? 'N/A')); ?></p>
                <p><strong>Description:</strong><br><?= nl2br(esc($t['description'])); ?></p>
                <?php if (! empty($t['attachments'])): ?>
                    <hr><h6>Attachments</h6>
                    <ul class="list-unstyled mb-0">
                        <?php foreach ($t['attachments'] as $att): ?>
                            <li><a href="<?= base_url('miso/attachments/' . (int) $att['id'] . '/download'); ?>"><?= esc($att['original_name']); ?></a> (<?= number_format(((int) $att['file_size']) / 1024, 1); ?> KB)</li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div></div>
        </div>

        <div class="tab-pane fade" id="tabTech">
            <div class="card border-0 shadow-sm"><div class="card-body">
                <h6>Diagnostics</h6>
                <?php foreach (($t['diagnostics'] ?? []) as $d): ?>
                    <div class="border rounded p-2 mb-2"><strong>Cycle <?= (int) $d['cycle_number']; ?></strong> — <?= nl2br(esc($d['findings'])); ?></div>
                <?php endforeach; ?>
                <h6 class="mt-3">Resolutions</h6>
                <?php foreach (($t['resolutions'] ?? []) as $r): ?>
                    <div class="border rounded p-2 mb-2"><strong><?= esc($r['resolution_classification']); ?></strong> — <?= nl2br(esc($r['work_performed'])); ?></div>
                <?php endforeach; ?>
            </div></div>
        </div>

        <div class="tab-pane fade" id="tabParts">
            <div class="card border-0 shadow-sm"><div class="card-body">
                <?php if (in_array('miso.parts.manage', $perms, true)): ?>
                    <form id="misoIssuePartForm" class="row g-2 mb-3">
                        <div class="col-md-6">
                            <select name="supply_id" class="form-select" required>
                                <option value="">— Select Spare Part from IMS Supplies —</option>
                                <?php foreach (($lk['supplies'] ?? []) as $sp): ?>
                                    <option value="<?= (int) $sp['id']; ?>"><?= esc($sp['item_code'] . ' — ' . $sp['item_name'] . ' (Stock: ' . $sp['current_stock'] . ')'); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2"><input type="number" name="quantity" class="form-control" min="1" value="1" required></div>
                        <div class="col-md-2"><div class="form-check mt-2"><input class="form-check-input" type="checkbox" name="require_approval" value="1" id="reqAppChk"><label class="form-check-label" for="reqAppChk">Approval</label></div></div>
                        <div class="col-md-2"><button class="btn btn-primary w-100" type="submit">Issue Part</button></div>
                    </form>
                <?php endif; ?>
                <h6>Parts Issued / Reserved</h6>
                <ul><?php foreach (($t['parts'] ?? []) as $p): ?><li><?= esc($p['item_code'] . ' - ' . $p['item_name']); ?> x<?= (int) $p['quantity']; ?> (<?= esc($p['status']); ?>)</li><?php endforeach; ?></ul>
                <hr>
                <h6>Recorded Repair Costs</h6>
                <table class="table table-sm"><thead><tr><th>Type</th><th>Description</th><th>Qty</th><th>Total</th></tr></thead><tbody>
                <?php foreach (($t['costs'] ?? []) as $c): ?>
                    <tr><td><?= esc($c['cost_type']); ?></td><td><?= esc($c['description']); ?></td><td><?= esc($c['quantity']); ?></td><td>PHP <?= number_format((float) $c['total_cost'], 2); ?></td></tr>
                <?php endforeach; ?>
                </tbody></table>
            </div></div>
        </div>

        <div class="tab-pane fade" id="tabSla">
            <div class="card border-0 shadow-sm"><div class="card-body">
                <p><strong>Response Due:</strong> <?= esc($t['response_due_at'] ?? '—'); ?> | <strong>Resolution Due:</strong> <?= esc($t['resolution_due_at'] ?? '—'); ?> | <strong>Original Due:</strong> <?= esc($t['original_resolution_due_at'] ?? '—'); ?> | <strong>Paused:</strong> <?= (int) ($t['total_paused_minutes'] ?? 0); ?> min</p>
                <h6>Approvals</h6>
                <ul><?php foreach (($t['approvals'] ?? []) as $ap): ?><li><?= esc($ap['title']); ?> (<?= esc($ap['request_type']); ?>) — <strong><?= esc($ap['status']); ?></strong> (PHP <?= number_format((float) $ap['estimated_amount'], 2); ?>)</li><?php endforeach; ?></ul>
                <h6>SLA Events</h6>
                <ul><?php foreach (($t['sla_events'] ?? []) as $se): ?><li><?= esc($se['created_at']); ?> — <?= esc($se['event_type']); ?></li><?php endforeach; ?></ul>
            </div></div>
        </div>

        <div class="tab-pane fade" id="tabTimeline">
            <div class="card border-0 shadow-sm"><div class="card-body">
                <form id="misoCommentForm" class="mb-3">
                    <div class="input-group">
                        <input type="text" name="body" class="form-control" placeholder="Add a comment..." required>
                        <button class="btn btn-primary" type="submit">Post</button>
                    </div>
                </form>
                <h6>Comments</h6>
                <?php foreach (($t['comments'] ?? []) as $c): ?>
                    <div class="border-bottom py-2"><strong><?= esc($c['author_name']); ?></strong> <small class="text-muted"><?= esc($c['created_at']); ?></small><div><?= nl2br(esc($c['body'])); ?></div></div>
                <?php endforeach; ?>
                <h6 class="mt-3">Status History</h6>
                <?php foreach (($t['history'] ?? []) as $h): ?>
                    <div class="small text-muted"><?= esc($h['created_at']); ?> — <?= esc($h['from_status'] ?? 'new'); ?> &rarr; <strong><?= esc($h['to_status']); ?></strong> (<?= esc($h['reason'] ?? ''); ?>)</div>
                <?php endforeach; ?>
            </div></div>
        </div>
    </div>
</div>

<!-- Edit Ticket Modal (Maximized) -->
<div class="modal fade" id="misoEditTicketModal" tabindex="-1"><div class="modal-dialog modal-xl modal-fullscreen-lg-down modal-dialog-scrollable"><form id="misoEditTicketForm" class="modal-content">
    <div class="modal-header">
        <h5 class="modal-title">Edit Ticket — <?= esc($t['ticket_number']); ?></h5>
        <div class="ms-auto d-flex align-items-center gap-2">
            <button type="button" class="btn btn-sm btn-outline-secondary miso-modal-maximize" aria-pressed="false" title="Maximize modal"><i data-feather="maximize-2" aria-hidden="true"></i></button>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
    </div>
    <div class="modal-body row g-3">
        <div class="col-md-8"><label class="form-label">Subject</label><input type="text" name="subject" class="form-control" value="<?= esc($t['subject'], 'attr'); ?>" required></div>
        <div class="col-md-4"><label class="form-label">Service Type</label><select name="service_type" class="form-select"><?php foreach (['Repair', 'Maintenance', 'Technical Support', 'Inspection'] as $st): ?><option value="<?= esc($st); ?>" <?= ($t['service_type'] ?? '') === $st ? 'selected' : ''; ?>><?= esc($st); ?></option><?php endforeach; ?></select></div>
        <div class="col-md-4"><label class="form-label">Category</label><select name="category_id" class="form-select"><option value="">— None —</option><?php foreach (($lk['categories'] ?? []) as $c): ?><option value="<?= (int) $c['id']; ?>" <?= (int) ($t['category_id'] ?? 0) === (int) $c['id'] ? 'selected' : ''; ?>><?= esc($c['name']); ?></option><?php endforeach; ?></select></div>
        <div class="col-md-4"><label class="form-label">Equipment</label><select name="equipment_id" class="form-select"><option value="">— None —</option><?php foreach (($lk['equipment'] ?? []) as $eq): ?><option value="<?= (int) $eq['id']; ?>" <?= (int) ($t['equipment_id'] ?? 0) === (int) $eq['id'] ? 'selected' : ''; ?>><?= esc($eq['asset_code'] . ' — ' . $eq['equipment_name']); ?></option><?php endforeach; ?></select></div>
        <div class="col-md-4"><label class="form-label">Location</label><input type="text" name="location" class="form-control" value="<?= esc($t['location'] ?? '', 'attr'); ?>"></div>
        <div class="col-12"><label class="form-label">Description</label><textarea name="description" class="form-control" rows="4" required><?= esc($t['description']); ?></textarea></div>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Save Changes</button></div>
</form></div></div>

<!-- Assign Modal -->
<div class="modal fade" id="misoAssignModal" tabindex="-1"><div class="modal-dialog"><form id="misoAssignForm" class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Assign Technician</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <select name="technician_id" class="form-select mb-2" required>
            <?php foreach (($lk['technicians'] ?? []) as $u): ?><option value="<?= (int) $u['id']; ?>"><?= esc($u['fullname']); ?></option><?php endforeach; ?>
        </select>
        <input type="text" name="notes" class="form-control" placeholder="Assignment notes">
    </div>
    <div class="modal-footer"><button type="submit" class="btn btn-primary">Assign</button></div>
</form></div></div>

<!-- Diagnosis Modal -->
<div class="modal fade" id="misoDiagnosisModal" tabindex="-1"><div class="modal-dialog"><form id="misoDiagnosisForm" class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Record Diagnosis</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <textarea name="findings" class="form-control mb-2" rows="3" placeholder="Diagnostic findings" required></textarea>
        <input type="text" name="root_cause" class="form-control mb-2" placeholder="Root cause">
        <input type="number" step="0.01" name="estimated_cost" class="form-control" placeholder="Estimated cost (PHP)">
    </div>
    <div class="modal-footer"><button type="submit" class="btn btn-primary">Save Diagnosis</button></div>
</form></div></div>

<!-- Resolve Modal -->
<div class="modal fade" id="misoResolveModal" tabindex="-1"><div class="modal-dialog"><form id="misoResolveForm" class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Resolve Ticket</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <textarea name="work_performed" class="form-control mb-2" rows="3" placeholder="Work performed" required></textarea>
        <input type="text" name="resolution_classification" class="form-control mb-2" value="Repaired">
        <input type="number" step="0.01" name="actual_cost" class="form-control" placeholder="Actual cost (PHP)">
    </div>
    <div class="modal-footer"><button type="submit" class="btn btn-success">Mark Resolved</button></div>
</form></div></div>

<!-- Acknowledge Modal with Signature Pad -->
<div class="modal fade" id="misoAckModal" tabindex="-1"><div class="modal-dialog"><form id="misoAckForm" class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Acknowledge &amp; Rate Service</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <select name="decision" class="form-select mb-2"><option value="accepted">Accept &amp; Close</option><option value="disputed">Dispute &amp; Reopen</option></select>
        <select name="overall_rating" class="form-select mb-2"><option value="5">5 - Excellent</option><option value="4">4 - Good</option><option value="3">3 - Satisfactory</option><option value="2">2 - Fair</option><option value="1">1 - Poor</option></select>
        <textarea name="remarks" class="form-control mb-2" rows="2" placeholder="Remarks"></textarea>
        <label class="form-label small">Requestor Signature (Optional)</label>
        <canvas id="misoSigPad" width="440" height="110" class="border rounded w-100 bg-white"></canvas>
        <input type="hidden" name="requestor_signature_data" id="misoSigInput">
        <button type="button" class="btn btn-sm btn-link px-0" id="misoSigClear">Clear Signature</button>
    </div>
    <div class="modal-footer"><button type="submit" class="btn btn-primary">Submit</button></div>
</form></div></div>

<!-- Status / Hold Modal -->
<div class="modal fade" id="misoStatusModal" tabindex="-1"><div class="modal-dialog"><form id="misoStatusForm" class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Update Ticket Status</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <select name="status" class="form-select mb-2">
            <option value="under_review">Under Review</option><option value="in_progress">In Progress</option>
            <option value="on_hold">On Hold (Pauses SLA)</option><option value="awaiting_parts">Awaiting Parts (Pauses SLA)</option>
            <option value="cancelled">Cancelled</option>
        </select>
        <textarea name="reason" class="form-control" rows="2" placeholder="Reason / remarks"></textarea>
    </div>
    <div class="modal-footer"><button type="submit" class="btn btn-primary">Update Status</button></div>
</form></div></div>

<!-- Priority Modal -->
<div class="modal fade" id="misoPriorityModal" tabindex="-1"><div class="modal-dialog"><form id="misoPriorityForm" class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Change Priority</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <select name="priority_id" class="form-select mb-2"><?php foreach (($lk['priorities'] ?? []) as $p): ?><option value="<?= (int) $p['id']; ?>"><?= esc($p['name']); ?></option><?php endforeach; ?></select>
        <input type="text" name="reason" class="form-control" placeholder="Reason for priority change">
    </div>
    <div class="modal-footer"><button type="submit" class="btn btn-warning">Update Priority</button></div>
</form></div></div>

<!-- Escalate Modal -->
<div class="modal fade" id="misoEscalateModal" tabindex="-1"><div class="modal-dialog"><form id="misoEscalateForm" class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Escalate Ticket</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body"><textarea name="reason" class="form-control" rows="2" placeholder="Escalation reason" required></textarea></div>
    <div class="modal-footer"><button type="submit" class="btn btn-danger">Escalate</button></div>
</form></div></div>

<!-- Request Approval Modal -->
<div class="modal fade" id="misoReqApprovalModal" tabindex="-1"><div class="modal-dialog"><form id="misoReqApprovalForm" class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Request Supervisory Approval</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <select name="request_type" class="form-select mb-2"><option value="major_repair">Major Repair</option><option value="replacement">Equipment Replacement</option><option value="procurement">Procurement Recommendation</option></select>
        <input type="text" name="title" class="form-control mb-2" placeholder="Approval title" required>
        <input type="number" step="0.01" name="estimated_amount" class="form-control mb-2" placeholder="Estimated amount (PHP)">
        <textarea name="justification" class="form-control" rows="2" placeholder="Technical justification" required></textarea>
    </div>
    <div class="modal-footer"><button type="submit" class="btn btn-primary">Submit Request</button></div>
</form></div></div>

<?= $this->endSection(); ?>
<?= $this->section('scripts'); ?>
<script <?= csp_script_nonce(); ?>>
window.MISO_BASE_URL = <?= json_encode(base_url()); ?>;
</script>
<script src="<?= base_url('assets/miso/js/miso-helpdesk.js'); ?>"></script>
<script <?= csp_script_nonce(); ?>>
$(function () {
    var tid = <?= (int) $t['id']; ?>;
    $('#misoEditTicketForm').on('submit', function (e) { e.preventDefault(); MisoHelpdesk.postForm(window.MISO_BASE_URL + 'miso/api/tickets/' + tid + '/update', this); });
    $('#misoAssignForm').on('submit', function (e) { e.preventDefault(); MisoHelpdesk.postForm(window.MISO_BASE_URL + 'miso/api/tickets/' + tid + '/assign', this); });
    $('#misoDiagnosisForm').on('submit', function (e) { e.preventDefault(); MisoHelpdesk.postForm(window.MISO_BASE_URL + 'miso/api/tickets/' + tid + '/diagnosis', this); });
    $('#misoResolveForm').on('submit', function (e) { e.preventDefault(); MisoHelpdesk.postForm(window.MISO_BASE_URL + 'miso/api/tickets/' + tid + '/resolve', this); });
    $('#misoAckForm').on('submit', function (e) {
        e.preventDefault();
        var canvas = document.getElementById('misoSigPad');
        if (canvas && window.misoSigDrawn) {
            $('#misoSigInput').val(canvas.toDataURL('image/png'));
        }
        MisoHelpdesk.postForm(window.MISO_BASE_URL + 'miso/api/tickets/' + tid + '/acknowledge', this);
    });
    $('#misoStatusForm').on('submit', function (e) { e.preventDefault(); MisoHelpdesk.postForm(window.MISO_BASE_URL + 'miso/api/tickets/' + tid + '/status', this); });
    $('#misoPriorityForm').on('submit', function (e) { e.preventDefault(); MisoHelpdesk.postForm(window.MISO_BASE_URL + 'miso/api/tickets/' + tid + '/priority', this); });
    $('#misoEscalateForm').on('submit', function (e) { e.preventDefault(); MisoHelpdesk.postForm(window.MISO_BASE_URL + 'miso/api/tickets/' + tid + '/escalate', this); });
    $('#misoReqApprovalForm').on('submit', function (e) { e.preventDefault(); MisoHelpdesk.postForm(window.MISO_BASE_URL + 'miso/api/tickets/' + tid + '/approvals', this); });
    var sigCanvas = document.getElementById('misoSigPad');
    if (sigCanvas) {
        var ctx = sigCanvas.getContext('2d'), drawing = false;
        window.misoSigDrawn = false;
        $(sigCanvas).on('mousedown pointerdown', function (ev) {
            drawing = true; window.misoSigDrawn = true;
            var rect = sigCanvas.getBoundingClientRect();
            ctx.beginPath(); ctx.moveTo((ev.clientX - rect.left) * (sigCanvas.width / rect.width), (ev.clientY - rect.top) * (sigCanvas.height / rect.height));
        }).on('mousemove pointermove', function (ev) {
            if (!drawing) return;
            var rect = sigCanvas.getBoundingClientRect();
            ctx.lineTo((ev.clientX - rect.left) * (sigCanvas.width / rect.width), (ev.clientY - rect.top) * (sigCanvas.height / rect.height));
            ctx.stroke();
        }).on('mouseup pointerup mouseleave', function () { drawing = false; });
        $('#misoSigClear').on('click', function () { ctx.clearRect(0, 0, sigCanvas.width, sigCanvas.height); window.misoSigDrawn = false; $('#misoSigInput').val(''); });
    }
    $('#misoCommentForm').on('submit', function (e) { e.preventDefault(); MisoHelpdesk.postForm(window.MISO_BASE_URL + 'miso/api/tickets/' + tid + '/comments', this); });
    $('#misoIssuePartForm').on('submit', function (e) { e.preventDefault(); MisoHelpdesk.postForm(window.MISO_BASE_URL + 'miso/api/tickets/' + tid + '/parts', this); });
});
</script>
<?= $this->endSection(); ?>
