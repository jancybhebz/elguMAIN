<?= $this->extend('layouts/main'); ?>

<?= $this->section('styles'); ?>
<link href="<?= base_url('assets/css/business-permits.css'); ?>" rel="stylesheet">
<?= $this->endSection(); ?>

<?= $this->section('content'); ?>
<?php
$canApprove = in_array('notices.approve', $businessPermissions ?? [], true);
$canManageCompliance = in_array('compliance.manage', $businessPermissions ?? [], true);
$canEnforce = in_array('enforcement.execute', $businessPermissions ?? [], true);
?>
<div class="bp-page">
    <header class="bp-header">
        <div>
            <div class="bp-eyebrow">Notices &amp; Regulatory Issuances Engine</div>
            <h1 class="bp-header__title">Compliance Notices &amp; Resolutions</h1>
            <p class="bp-header__subtitle">Issue numbered PDF Notices to Comply, Violations, Show Cause Orders, Closure Orders, and Clearances.</p>
        </div>
        <div class="bp-header__actions">
            <?php if ($canApprove): ?>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#issueComplianceNoticeModal">
                    <i data-feather="file-plus" aria-hidden="true"></i>
                    <span>Issue Notice / Resolution</span>
                </button>
            <?php endif; ?>
        </div>
    </header>

    <?= $this->include('business_permits/_nav'); ?>

    <section class="bp-card">
        <div class="bp-card__header">
            <div class="btn-group btn-group-sm" role="group">
                <a href="<?= base_url('business-permits/compliance-notices'); ?>" class="btn btn-outline-secondary <?= $selectedType === '' ? 'active' : ''; ?>">All</a>
                <?php foreach ($noticeTypes as $code => $meta): ?>
                    <a href="<?= base_url('business-permits/compliance-notices?type=' . $code); ?>" class="btn btn-outline-secondary <?= $selectedType === $code ? 'active' : ''; ?>"><?= esc($meta['prefix']); ?></a>
                <?php endforeach; ?>
            </div>
            <span class="small text-secondary"><?= count($notices); ?> issuance(s)</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover table-sm align-middle bp-table">
                <thead>
                    <tr>
                        <th>Control No.</th>
                        <th>Establishment</th>
                        <th>Type</th>
                        <th>Issued / Deadline</th>
                        <th>Fine / Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($notices as $n): ?>
                        <tr>
                            <td class="fw-semibold"><?= esc($n['notice_control_no']); ?></td>
                            <td>
                                <div class="fw-semibold"><?= esc($n['business_name']); ?></div>
                                <div class="small text-secondary">Permit: <?= esc($n['permit_no'] ?: 'N/A'); ?> &bull; Status: <?= esc($n['permit_status']); ?></div>
                            </td>
                            <td class="small"><?= esc($noticeTypes[$n['notice_type']]['label'] ?? $n['notice_type']); ?></td>
                            <td class="small">
                                Issued: <?= esc($n['issue_date']); ?><br>
                                <?php if (! empty($n['cure_deadline_date'])): ?>
                                    <span class="<?= $n['status'] === 'OVERDUE' ? 'text-danger fw-bold' : 'text-secondary'; ?>">Due: <?= esc($n['cure_deadline_date']); ?></span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ((float) $n['fine_amount'] > 0): ?>
                                    <div class="small fw-semibold">PHP <?= number_format((float) $n['fine_amount'], 2); ?></div>
                                <?php endif; ?>
                                <span class="bp-badge <?= $n['status'] === 'OVERDUE' ? 'bp-badge--danger' : ($n['status'] === 'COMPLIED' || $n['status'] === 'LIFTED' ? 'bp-badge--success' : 'bp-badge--warning'); ?>">
                                    <?= esc($n['status']); ?>
                                </span>
                            </td>
                            <td class="text-end">
                                <div class="d-flex justify-content-end gap-1 flex-wrap">
                                    <a href="<?= base_url('business-permits/compliance-notices/' . (int) $n['id'] . '/print'); ?>" target="_blank" class="btn btn-sm btn-outline-secondary">Print</a>
                                    <a href="<?= base_url('business-permits/compliance-notices/' . (int) $n['id'] . '/pdf'); ?>" target="_blank" class="btn btn-sm btn-outline-primary">PDF</a>
                                    <?php if ($canApprove): ?>
                                        <form method="post" action="<?= base_url('business-permits/compliance-notices/' . (int) $n['id'] . '/email'); ?>" class="d-inline">
                                            <?= csrf_field(); ?>
                                            <button type="submit" class="btn btn-sm btn-outline-info">Email</button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if ($canManageCompliance && in_array($n['status'], ['ISSUED', 'OVERDUE'], true)): ?>
                                        <button type="button" class="btn btn-sm btn-outline-success js-proof-btn" data-notice-id="<?= (int) $n['id']; ?>" data-control-no="<?= esc($n['notice_control_no'], 'attr'); ?>">Submit Proof</button>
                                    <?php endif; ?>
                                    <?php if ($canEnforce): ?>
                                        <button type="button" class="btn btn-sm btn-outline-dark js-service-btn" data-notice-id="<?= (int) $n['id']; ?>" data-control-no="<?= esc($n['notice_control_no'], 'attr'); ?>">Log Return</button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($notices === []): ?>
                        <tr><td colspan="6" class="text-center text-secondary py-4">No compliance notices issued yet.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<?php if ($canApprove): ?>
<div class="modal fade" id="issueComplianceNoticeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form method="post" action="<?= base_url('business-permits/compliance-notices/issue'); ?>" class="modal-content">
            <?= csrf_field(); ?>
            <div class="modal-header">
                <h5 class="modal-title">Issue Regulatory Notice or Resolution</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-12">
                        <label class="form-label fw-semibold">Establishment</label>
                        <select name="establishment_id" class="form-select" required>
                            <option value="">Select establishment...</option>
                            <?php foreach ($establishments as $est): ?>
                                <option value="<?= (int) $est['id']; ?>"><?= esc($est['business_name']); ?> (<?= esc($est['permit_no'] ?: $est['business_identification_number']); ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Issuance Type</label>
                        <select name="notice_type" class="form-select" required>
                            <?php foreach ($noticeTypes as $code => $meta): ?>
                                <option value="<?= esc($code, 'attr'); ?>"><?= esc($meta['label']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Cure Days</label>
                        <input type="number" name="cure_period_days" class="form-control" value="15" min="0" max="60">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fw-semibold">Fine Amount (PHP)</label>
                        <input type="number" step="0.01" name="fine_amount" class="form-control" value="0.00">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">TOP / OR Number</label>
                        <input type="text" name="or_number" class="form-control" placeholder="OR-2026-...">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Hearing Date (if SCO)</label>
                        <input type="date" name="hearing_date" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label fw-semibold">Closure Action (if Closure)</label>
                        <select name="closure_action" class="form-select">
                            <option value="SUSPENDED">SUSPENDED</option>
                            <option value="REVOKED">REVOKED</option>
                        </select>
                    </div>
                    <div class="col-md-12">
                        <label class="form-label fw-semibold">Details / Findings / Violations</label>
                        <textarea name="remarks" class="form-control" rows="3"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Generate Official Issuance</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>

<div class="modal fade" id="proofModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" enctype="multipart/form-data" id="proofForm" class="modal-content">
            <?= csrf_field(); ?>
            <div class="modal-header"><h5 class="modal-title">Submit Proof of Compliance (<span id="proofControlNo"></span>)</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-3"><label class="form-label fw-semibold">Corrective Actions Taken</label><textarea name="submission_notes" class="form-control" rows="3" required></textarea></div>
                <div class="mb-3"><label class="form-label fw-semibold">Supporting Documents / Photos</label><input type="file" name="proof_files[]" class="form-control" multiple></div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-success">Submit &amp; Tag For Re-Inspection</button></div>
        </form>
    </div>
</div>

<div class="modal fade" id="serviceModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" id="serviceForm" class="modal-content">
            <?= csrf_field(); ?>
            <div class="modal-header"><h5 class="modal-title">Log Service / Execution Return (<span id="serviceControlNo"></span>)</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2"><label class="form-label small fw-semibold">Return Type</label><select name="action_type" class="form-select"><option value="SERVED">Personal Service</option><option value="EXECUTED">Closure Seal Executed</option><option value="UNSEALED">Unsealing / Lifting Executed</option></select></div>
                <div class="mb-2"><label class="form-label small fw-semibold">Served / Enforced By</label><input type="text" name="served_by" class="form-control"></div>
                <div class="mb-2"><label class="form-label small fw-semibold">Received By (Owner/Rep)</label><input type="text" name="received_by" class="form-control"></div>
                <div class="mb-2"><label class="form-label small fw-semibold">PNP Witness (if Closure/Unsealing)</label><input type="text" name="pnp_witness" class="form-control"></div>
                <div class="mb-2"><label class="form-label small fw-semibold">Barangay Witness</label><input type="text" name="barangay_witness" class="form-control"></div>
                <div class="mb-2"><label class="form-label small fw-semibold">Remarks</label><textarea name="remarks" class="form-control" rows="2"></textarea></div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-dark">Save Return Log</button></div>
        </form>
    </div>
</div>

<?= $this->endSection(); ?>

<?= $this->section('javascript'); ?>
<script <?= csp_script_nonce(); ?>>
document.addEventListener('DOMContentLoaded', () => {
    ['issueComplianceNoticeModal', 'proofModal', 'serviceModal'].forEach((id) => {
        const el = document.getElementById(id);
        if (el) document.body.appendChild(el);
    });
    const getModal = (id) => {
        const el = document.getElementById(id);
        return bootstrap.Modal.getInstance(el) || new bootstrap.Modal(el);
    };
    document.querySelectorAll('.js-proof-btn').forEach((btn) => btn.addEventListener('click', () => {
        document.getElementById('proofControlNo').textContent = btn.dataset.controlNo;
        document.getElementById('proofForm').action = '<?= base_url('business-permits/compliance-notices'); ?>/' + btn.dataset.noticeId + '/submit-proof';
        getModal('proofModal').show();
    }));
    document.querySelectorAll('.js-service-btn').forEach((btn) => btn.addEventListener('click', () => {
        document.getElementById('serviceControlNo').textContent = btn.dataset.controlNo;
        document.getElementById('serviceForm').action = '<?= base_url('business-permits/compliance-notices'); ?>/' + btn.dataset.noticeId + '/service';
        getModal('serviceModal').show();
    }));
});
</script>
<?= $this->endSection(); ?>
