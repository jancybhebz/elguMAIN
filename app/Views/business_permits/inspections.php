<?= $this->extend('layouts/main'); ?>

<?= $this->section('styles'); ?>
<link href="<?= base_url('assets/css/business-permits.css'); ?>" rel="stylesheet">
<?= $this->endSection(); ?>

<?= $this->section('content'); ?>
<?php
$canManage = in_array('inspections.manage', $businessPermissions ?? [], true);
?>
<div class="bp-page">
    <header class="bp-header">
        <div>
            <div class="bp-eyebrow">Joint Inspection Team (JIT)</div>
            <h1 class="bp-header__title">Inspection Orders &amp; Field Audits</h1>
            <p class="bp-header__subtitle">Schedule post-audit, periodic risk-based, complaint/tax-mapping, and re-inspection orders.</p>
        </div>
        <div class="bp-header__actions">
            <?php if ($canManage): ?>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newInspectionOrderModal">
                    <i data-feather="plus" aria-hidden="true"></i>
                    <span>New Inspection Order</span>
                </button>
            <?php endif; ?>
        </div>
    </header>

    <?= $this->include('business_permits/_nav'); ?>

    <section class="bp-card">
        <div class="bp-card__header">
            <div class="btn-group btn-group-sm" role="group">
                <a href="<?= base_url('business-permits/inspections'); ?>" class="btn btn-outline-secondary <?= $selectedStatus === '' ? 'active' : ''; ?>">All</a>
                <a href="<?= base_url('business-permits/inspections?status=QUEUED'); ?>" class="btn btn-outline-secondary <?= $selectedStatus === 'QUEUED' ? 'active' : ''; ?>">Queued</a>
                <a href="<?= base_url('business-permits/inspections?status=IN_PROGRESS'); ?>" class="btn btn-outline-secondary <?= $selectedStatus === 'IN_PROGRESS' ? 'active' : ''; ?>">In Progress</a>
                <a href="<?= base_url('business-permits/inspections?status=COMPLETED'); ?>" class="btn btn-outline-secondary <?= $selectedStatus === 'COMPLETED' ? 'active' : ''; ?>">Completed</a>
            </div>
            <span class="small text-secondary"><?= count($orders); ?> order(s)</span>
        </div>
        <div class="table-responsive">
            <table class="table table-hover table-sm align-middle bp-table">
                <thead>
                    <tr>
                        <th>Order No.</th>
                        <th>Establishment</th>
                        <th>Trigger</th>
                        <th>Scheduled Date</th>
                        <th>JIT Offices</th>
                        <th>Status</th>
                        <th class="text-end">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td class="fw-semibold"><?= esc($order['order_no']); ?></td>
                            <td>
                                <div class="fw-semibold"><?= esc($order['business_name']); ?></div>
                                <div class="small text-secondary">Permit: <?= esc($order['permit_no'] ?: 'N/A'); ?> &bull; <?= esc($order['barangay'] ?: ''); ?></div>
                            </td>
                            <td class="small"><?= esc($triggerTypes[$order['trigger_type']] ?? $order['trigger_type']); ?></td>
                            <td class="small"><?= esc($order['scheduled_date'] ?: '—'); ?></td>
                            <td>
                                <?php foreach ($order['departments'] ?? [] as $dept): ?>
                                    <?php
                                    $badge = match ($dept['status']) {
                                        'VERIFIED' => $dept['overall_result'] === 'NON_COMPLIANT' ? 'bp-badge--danger' : 'bp-badge--success',
                                        'SUBMITTED' => 'bp-badge--warning',
                                        default => 'bp-badge--neutral',
                                    };
                                    ?>
                                    <span class="bp-badge <?= $badge; ?> me-1 mb-1"><?= esc($dept['office_code']); ?></span>
                                <?php endforeach; ?>
                            </td>
                            <td><span class="bp-badge bp-badge--info"><?= esc($order['status']); ?></span></td>
                            <td class="text-end">
                                <a href="<?= base_url('business-permits/inspections/' . (int) $order['id']); ?>" class="btn btn-sm btn-outline-primary">Open JIT</a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($orders === []): ?>
                        <tr><td colspan="7" class="text-center text-secondary py-4">No inspection orders found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<?php if ($canManage): ?>
<div class="modal fade" id="newInspectionOrderModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form method="post" action="<?= base_url('business-permits/inspections'); ?>" class="modal-content">
            <?= csrf_field(); ?>
            <div class="modal-header">
                <h5 class="modal-title">Create Inspection Order</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-12">
                        <label class="form-label fw-semibold">Business Establishment</label>
                        <select name="establishment_id" class="form-select" required>
                            <option value="">Select establishment...</option>
                            <?php foreach ($establishments as $est): ?>
                                <option value="<?= (int) $est['id']; ?>"><?= esc($est['business_name']); ?> (<?= esc($est['business_identification_number']); ?> · <?= esc($est['permit_no'] ?: 'No Permit'); ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Trigger Channel</label>
                        <select name="trigger_type" class="form-select" required>
                            <?php foreach ($triggerTypes as $code => $label): ?>
                                <option value="<?= esc($code, 'attr'); ?>"><?= esc($label); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label fw-semibold">Scheduled Date</label>
                        <input type="date" name="scheduled_date" class="form-control" value="<?= date('Y-m-d'); ?>" required>
                    </div>
                    <div class="col-md-12">
                        <label class="form-label fw-semibold">Participating JIT Offices</label>
                        <div class="row g-2">
                            <?php foreach ($offices as $code => $label): ?>
                                <div class="col-md-6">
                                    <label class="form-check">
                                        <input type="checkbox" name="offices[]" value="<?= esc($code, 'attr'); ?>" class="form-check-input" checked>
                                        <span class="form-check-label small"><?= esc($label); ?></span>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                    <div class="col-md-12">
                        <label class="form-label fw-semibold">Complaint / Tax-Mapping Source (Optional)</label>
                        <input type="text" name="complaint_source" class="form-control" placeholder="e.g., Citizen hotline, Barangay report, Tax-mapping sweep">
                    </div>
                    <div class="col-md-12">
                        <label class="form-label fw-semibold">Inspection Remarks</label>
                        <textarea name="remarks" class="form-control" rows="2"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Create Order</button>
            </div>
        </form>
    </div>
</div>
<?php endif; ?>
<?= $this->endSection(); ?>

<?= $this->section('javascript'); ?>
<script <?= csp_script_nonce(); ?>>
document.addEventListener('DOMContentLoaded', () => {
    const el = document.getElementById('newInspectionOrderModal');
    if (el) document.body.appendChild(el);
});
</script>
<?= $this->endSection(); ?>
