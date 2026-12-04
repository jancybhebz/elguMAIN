<?php $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<?php $t = $ticket ?? []; $perms = $misoPermissions ?? []; $lk = $lookups ?? []; ?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">Ticket Detail</div>
            <h1 class="app-header__title"><?= esc($t['ticket_number']); ?> — <?= esc($t['subject']); ?></h1>
        </div>
        <div class="app-header__actions d-flex flex-wrap gap-2">
            <a class="btn btn-outline-secondary" target="_blank" href="<?= base_url('miso/tickets/' . (int) $t['id'] . '/print'); ?>">
                <i data-feather="printer" class="me-1"></i>Print A4 Slip
            </a>
            <?php if (in_array('miso.ticket.assign', $perms, true)): ?>
                <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#misoAssignModal">Assign Technician</button>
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

<!-- Acknowledge Modal -->
<div class="modal fade" id="misoAckModal" tabindex="-1"><div class="modal-dialog"><form id="misoAckForm" class="modal-content">
    <div class="modal-header"><h5 class="modal-title">Acknowledge &amp; Rate Service</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <select name="decision" class="form-select mb-2"><option value="accepted">Accept &amp; Close</option><option value="disputed">Dispute &amp; Reopen</option></select>
        <select name="overall_rating" class="form-select mb-2"><option value="5">5 - Excellent</option><option value="4">4 - Good</option><option value="3">3 - Satisfactory</option><option value="2">2 - Fair</option><option value="1">1 - Poor</option></select>
        <textarea name="remarks" class="form-control" rows="2" placeholder="Remarks"></textarea>
    </div>
    <div class="modal-footer"><button type="submit" class="btn btn-primary">Submit</button></div>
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
    $('#misoAssignForm').on('submit', function (e) { e.preventDefault(); MisoHelpdesk.postForm(window.MISO_BASE_URL + 'miso/api/tickets/' + tid + '/assign', this); });
    $('#misoDiagnosisForm').on('submit', function (e) { e.preventDefault(); MisoHelpdesk.postForm(window.MISO_BASE_URL + 'miso/api/tickets/' + tid + '/diagnosis', this); });
    $('#misoResolveForm').on('submit', function (e) { e.preventDefault(); MisoHelpdesk.postForm(window.MISO_BASE_URL + 'miso/api/tickets/' + tid + '/resolve', this); });
    $('#misoAckForm').on('submit', function (e) { e.preventDefault(); MisoHelpdesk.postForm(window.MISO_BASE_URL + 'miso/api/tickets/' + tid + '/acknowledge', this); });
    $('#misoCommentForm').on('submit', function (e) { e.preventDefault(); MisoHelpdesk.postForm(window.MISO_BASE_URL + 'miso/api/tickets/' + tid + '/comments', this); });
    $('#misoIssuePartForm').on('submit', function (e) { e.preventDefault(); MisoHelpdesk.postForm(window.MISO_BASE_URL + 'miso/api/tickets/' + tid + '/parts', this); });
});
</script>
<?= $this->endSection(); ?>
