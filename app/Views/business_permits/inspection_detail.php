<?= $this->extend('layouts/main'); ?>

<?= $this->section('styles'); ?>
<link href="<?= base_url('assets/css/business-permits.css'); ?>" rel="stylesheet">
<?= $this->endSection(); ?>

<?= $this->section('content'); ?>
<?php
$canExecute = in_array('inspections.manage', $businessPermissions ?? [], true);
$canVerify = in_array('inspections.verify', $businessPermissions ?? [], true);
$canApprove = in_array('notices.approve', $businessPermissions ?? [], true);
$raw = json_decode((string) ($order['raw_data_json'] ?? ''), true) ?: [];
$hasNonCompliant = false;
foreach ($order['departments'] ?? [] as $d) {
    if ($d['overall_result'] === 'NON_COMPLIANT') {
        $hasNonCompliant = true;
    }
}
?>
<div class="bp-page">
    <header class="bp-header">
        <div>
            <div class="bp-eyebrow">Inspection Order <?= esc($order['order_no']); ?></div>
            <h1 class="bp-header__title"><?= esc($order['business_name']); ?></h1>
            <p class="bp-header__subtitle">
                Permit No.: <?= esc($order['permit_no'] ?: 'N/A'); ?> &bull;
                BIN: <?= esc($order['business_identification_number']); ?> &bull;
                Status: <strong><?= esc($order['compliance_status']); ?></strong>
            </p>
        </div>
        <div class="bp-header__actions d-flex gap-2">
            <a href="<?= base_url('business-permits/inspections'); ?>" class="btn btn-outline-secondary">Back to Inspections</a>
            <?php if ($canApprove && $order['status'] === 'COMPLETED' && $hasNonCompliant): ?>
                <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#issueFromOrderModal">
                    <i data-feather="file-plus" aria-hidden="true"></i>
                    <span>Issue Compliance Notice</span>
                </button>
            <?php endif; ?>
        </div>
    </header>

    <?= $this->include('business_permits/_nav'); ?>

    <div class="row g-3 mb-4">
        <div class="col-md-6">
            <section class="bp-card h-100 p-3">
                <h2 class="bp-card__title mb-2">Declared Business Profile</h2>
                <dl class="row mb-0 small">
                    <dt class="col-sm-4">Address</dt><dd class="col-sm-8"><?= esc($order['business_address'] ?: '—'); ?></dd>
                    <dt class="col-sm-4">Nature of Business</dt><dd class="col-sm-8"><?= esc($order['nature_of_business'] ?: '—'); ?></dd>
                    <dt class="col-sm-4">Declared Floor Area</dt><dd class="col-sm-8"><?= esc((string) ($raw['floor_area'] ?? '—')); ?> sqm</dd>
                    <dt class="col-sm-4">Declared Employees</dt><dd class="col-sm-8"><?= esc((string) ($raw['employee_count'] ?? '—')); ?></dd>
                </dl>
            </section>
        </div>
        <div class="col-md-6">
            <section class="bp-card h-100 p-3">
                <h2 class="bp-card__title mb-2">Order Metadata</h2>
                <dl class="row mb-0 small">
                    <dt class="col-sm-4">Trigger</dt><dd class="col-sm-8"><?= esc($triggerTypes[$order['trigger_type']] ?? $order['trigger_type']); ?></dd>
                    <dt class="col-sm-4">Scheduled Date</dt><dd class="col-sm-8"><?= esc($order['scheduled_date'] ?: '—'); ?></dd>
                    <dt class="col-sm-4">Order Status</dt><dd class="col-sm-8"><strong><?= esc($order['status']); ?></strong></dd>
                    <dt class="col-sm-4">Remarks</dt><dd class="col-sm-8"><?= esc($order['remarks'] ?: '—'); ?></dd>
                </dl>
            </section>
        </div>
    </div>

    <section class="bp-card mb-4">
        <div class="bp-card__header">
            <h2 class="bp-card__title">Multi-Department JIT Assessments</h2>
        </div>
        <div class="table-responsive">
            <table class="table table-sm align-middle bp-table">
                <thead>
                    <tr>
                        <th>Office</th>
                        <th>Status</th>
                        <th>Result</th>
                        <th>Actual vs. Declared</th>
                        <th>Findings</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($order['departments'] ?? [] as $dept): ?>
                        <tr>
                            <td class="fw-semibold"><?= esc($offices[$dept['office_code']] ?? $dept['office_code']); ?></td>
                            <td>
                                <span class="bp-badge <?= $dept['status'] === 'VERIFIED' ? 'bp-badge--success' : ($dept['status'] === 'SUBMITTED' ? 'bp-badge--warning' : 'bp-badge--neutral'); ?>">
                                    <?= esc($dept['status']); ?>
                                </span>
                            </td>
                            <td>
                                <?php if ($dept['overall_result'] === 'NON_COMPLIANT'): ?>
                                    <span class="bp-badge bp-badge--danger">Non-Compliant</span>
                                <?php elseif ($dept['overall_result'] === 'COMPLIANT'): ?>
                                    <span class="bp-badge bp-badge--success">Compliant</span>
                                <?php else: ?>
                                    <span class="text-secondary small">Pending</span>
                                <?php endif; ?>
                            </td>
                            <td class="small">
                                <?php if (! empty($dept['actual_line_of_business']) || ! empty($dept['actual_floor_area']) || ! empty($dept['actual_employees'])): ?>
                                    Line: <?= esc($dept['actual_line_of_business'] ?: '—'); ?><br>
                                    Area: <?= esc((string) ($dept['actual_floor_area'] ?? '—')); ?> sqm &bull; Emp: <?= esc((string) ($dept['actual_employees'] ?? '—')); ?>
                                <?php else: ?>
                                    <span class="text-secondary">—</span>
                                <?php endif; ?>
                            </td>
                            <td class="small">
                                <?php foreach ($dept['findings'] ?? [] as $f): ?>
                                    <div>
                                        <strong>[<?= esc($f['result']); ?>]</strong> <?= esc($f['checklist_item']); ?>
                                        <?php if ($f['result'] === 'FAILED' && ! empty($f['ordinance_reference'])): ?>
                                            <span class="text-danger">(<?= esc($f['ordinance_reference']); ?>)</span>
                                        <?php endif; ?>
                                    </div>
                                <?php endforeach; ?>
                            </td>
                            <td class="text-end">
                                <div class="d-flex justify-content-end gap-1">
                                    <?php if ($canExecute && $dept['status'] !== 'VERIFIED'): ?>
                                        <a href="<?= base_url('business-permits/inspections/department/' . (int) $dept['id'] . '/execute'); ?>" class="btn btn-sm btn-outline-primary">Field Form</a>
                                    <?php endif; ?>
                                    <?php if ($canVerify && $dept['status'] === 'SUBMITTED'): ?>
                                        <form method="post" action="<?= base_url('business-permits/inspections/department/' . (int) $dept['id'] . '/verify'); ?>" class="d-inline">
                                            <?= csrf_field(); ?>
                                            <button type="submit" class="btn btn-sm btn-success">Verify Findings</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>

    <?php if (! empty($order['notices'])): ?>
        <section class="bp-card">
            <div class="bp-card__header"><h2 class="bp-card__title">Generated Issuances for this Order</h2></div>
            <div class="table-responsive">
                <table class="table table-sm align-middle bp-table">
                    <thead><tr><th>Control No.</th><th>Type</th><th>Issued</th><th>Deadline</th><th>Status</th><th class="text-end">Actions</th></tr></thead>
                    <tbody>
                        <?php foreach ($order['notices'] as $n): ?>
                            <tr>
                                <td class="fw-semibold"><?= esc($n['notice_control_no']); ?></td>
                                <td><?= esc($noticeTypes[$n['notice_type']]['label'] ?? $n['notice_type']); ?></td>
                                <td><?= esc($n['issue_date']); ?></td>
                                <td><?= esc($n['cure_deadline_date'] ?: 'N/A'); ?></td>
                                <td><span class="bp-badge bp-badge--info"><?= esc($n['status']); ?></span></td>
                                <td class="text-end">
                                    <a href="<?= base_url('business-permits/compliance-notices/' . (int) $n['id'] . '/print'); ?>" target="_blank" class="btn btn-sm btn-outline-secondary">Print</a>
                                    <a href="<?= base_url('business-permits/compliance-notices/' . (int) $n['id'] . '/pdf'); ?>" target="_blank" class="btn btn-sm btn-outline-primary">PDF</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </section>
    <?php endif; ?>
</div>

<?php if ($canApprove && $order['status'] === 'COMPLETED' && $hasNonCompliant): ?>
<div class="modal fade" id="issueFromOrderModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" action="<?= base_url('business-permits/compliance-notices/issue'); ?>" class="modal-content">
            <?= csrf_field(); ?>
            <input type="hidden" name="establishment_id" value="<?= (int) $order['establishment_id']; ?>">
            <input type="hidden" name="inspection_order_id" value="<?= (int) $order['id']; ?>">
            <div class="modal-header">
                <h5 class="modal-title">Issue Regulatory Notice</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label fw-semibold">Notice Type</label>
                    <select name="notice_type" class="form-select" required>
                        <option value="NTC">Notice to Comply (NTC) — 15–30 Days</option>
                        <option value="NOV">Notice of Violation (NOV) — 5–15 Days</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Cure Period (Calendar Days)</label>
                    <input type="number" name="cure_period_days" class="form-control" value="15" min="1" max="30">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Administrative Fine (if NOV)</label>
                    <input type="number" step="0.01" name="fine_amount" class="form-control" value="0.00">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold">Additional Remarks</label>
                    <textarea name="remarks" class="form-control" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-danger">Generate &amp; Print Notice</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
<?= $this->endSection(); ?>

<?= $this->section('javascript'); ?>
<script <?= csp_script_nonce(); ?>>
document.addEventListener('DOMContentLoaded', () => {
    const el = document.getElementById('issueFromOrderModal');
    if (el) document.body.appendChild(el);
});
</script>
<?= $this->endSection(); ?>
