<?php $this->extend('layouts/main'); ?>

<?= $this->section('content'); ?>
<?php
$po          = is_array($po ?? null) ? $po : [];
$permissions = is_array($procurementPermissions ?? null) ? $procurementPermissions : [];
$userRoles   = is_array($userRoles ?? null) ? $userRoles : [];
$status      = (string) ($po['status'] ?? 'draft');
$currentUser = (string) ($user['fullname'] ?? session()->get('fullname') ?? '');

$canEdit = $status === 'draft'
    && (in_array('po.manage', $permissions, true) || in_array('administrator', $userRoles, true) || in_array('bac_secretariat', $userRoles, true) || in_array('gso', $userRoles, true));

$canCertifyFunds = $status === 'draft'
    && (in_array('po.funds_certify', $permissions, true) || in_array('administrator', $userRoles, true) || in_array('accountant', $userRoles, true));

$canApprove = $status === 'funds_certified'
    && (in_array('po.approve', $permissions, true) || in_array('administrator', $userRoles, true) || in_array('hope', $userRoles, true));

$canConform = $status === 'approved'
    && (in_array('po.manage', $permissions, true) || in_array('administrator', $userRoles, true) || in_array('bac_secretariat', $userRoles, true) || in_array('gso', $userRoles, true));

$canIssueNtp = in_array($status, ['approved', 'conformed'], true) && empty($po['ntp_id'])
    && (in_array('ntp.manage', $permissions, true) || in_array('administrator', $userRoles, true) || in_array('bac_secretariat', $userRoles, true) || in_array('hope', $userRoles, true) || in_array('gso', $userRoles, true));

$badgeMap = [
    'draft'               => 'secondary',
    'funds_certified'     => 'info',
    'approved'            => 'primary',
    'conformed'           => 'success',
    'ntp_issued'          => 'success',
    'partially_delivered' => 'warning',
    'completed'           => 'success',
    'cancelled'           => 'dark',
];
?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">RA 12009 (NGPA) &bull; COA Purchase Order Detail</div>
            <h1 class="app-header__title">
                <?= esc($po['po_no']); ?>
                <span class="badge bg-<?= $badgeMap[$status] ?? 'secondary'; ?> fs-6 align-middle ms-2">
                    <?= esc(ucwords(str_replace('_', ' ', $status))); ?>
                </span>
            </h1>
        </div>
        <div class="app-header__actions d-flex flex-wrap gap-2">
            <a class="btn btn-outline-secondary" href="<?= base_url('procurement/po'); ?>">Back to List</a>
            <?php if ($canEdit): ?>
                <a class="btn btn-primary" href="<?= base_url('procurement/po/' . (int) $po['id'] . '/edit'); ?>">Edit PO</a>
            <?php endif; ?>
            <?php if ($canIssueNtp): ?>
                <a class="btn btn-success" href="<?= base_url('procurement/ntp/create?po_id=' . (int) $po['id']); ?>">Issue NTP</a>
            <?php endif; ?>
            <a class="btn btn-outline-danger" href="<?= base_url('procurement/po/' . (int) $po['id'] . '/export-pdf'); ?>" target="_blank">Print COA PO PDF</a>
        </div>
    </header>

    <div class="row g-3 mb-3">
        <div class="col-lg-8">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-light fw-semibold d-flex justify-content-between">
                    <span>Supplier &amp; Delivery Terms</span>
                    <?php if (! empty($po['obr_no'])): ?>
                        <span class="badge bg-info text-dark">OBR: <?= esc($po['obr_no']); ?></span>
                    <?php endif; ?>
                </div>
                <div class="card-body row g-2 small">
                    <div class="col-md-6"><strong>Supplier:</strong><br><?= esc($po['supplier_name'] ?? ''); ?></div>
                    <div class="col-md-3"><strong>PO Date:</strong><br><?= esc($po['po_date']); ?></div>
                    <div class="col-md-3"><strong>Mode:</strong><br><?= esc($po['procurement_mode']); ?></div>
                    <div class="col-md-6"><strong>Address:</strong><br><?= esc($po['supplier_address'] ?? 'N/A'); ?></div>
                    <div class="col-md-3"><strong>TIN:</strong><br><?= esc($po['tin'] ?: 'N/A'); ?></div>
                    <div class="col-md-3"><strong>PhilGEPS:</strong><br><?= esc($po['philgeps_reg_no'] ?: 'N/A'); ?></div>
                    <div class="col-md-6"><strong>Place of Delivery:</strong><br><?= esc($po['place_of_delivery']); ?></div>
                    <div class="col-md-6"><strong>Date of Delivery:</strong><br><?= esc($po['date_of_delivery'] ?: 'Per NTP'); ?></div>
                    <div class="col-md-6"><strong>Delivery Term:</strong><br><?= esc($po['delivery_term']); ?></div>
                    <div class="col-md-6"><strong>Payment Term:</strong><br><?= esc($po['payment_term']); ?></div>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card shadow-sm h-100 border-primary">
                <div class="card-header bg-primary text-white fw-semibold">Traceability &amp; Workflow</div>
                <div class="card-body small">
                    <div class="mb-2"><strong>NOA No.:</strong> <?= esc($po['noa_no'] ?? ''); ?></div>
                    <div class="mb-2">
                        <strong>PR No.:</strong>
                        <a href="<?= base_url('procurement/pr/' . (int) $po['pr_id']); ?>" class="text-decoration-none">
                            <?= esc($po['pr_no'] ?? ''); ?>
                        </a>
                    </div>
                    <div class="mb-2"><strong>Accountant Certification:</strong><br>
                        <?= ! empty($po['accountant_certified_by']) ? esc($po['accountant_certified_by'] . ' (' . $po['accountant_certified_date'] . ')') : 'Pending'; ?>
                    </div>
                    <div class="mb-2"><strong>HoPE Approval:</strong><br>
                        <?= ! empty($po['approved_by_hope_name']) ? esc($po['approved_by_hope_name'] . ' (' . $po['approved_date'] . ')') : 'Pending'; ?>
                    </div>
                    <div><strong>Supplier Conforme:</strong><br>
                        <?= ! empty($po['supplier_conforme_name']) ? esc($po['supplier_conforme_name'] . ' (' . $po['supplier_conforme_date'] . ')') : 'Pending'; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if ($canCertifyFunds || $canApprove || $canConform): ?>
        <div class="card shadow-sm mb-3 border-warning">
            <div class="card-header bg-warning bg-opacity-25 fw-semibold">Workflow Actions</div>
            <div class="card-body d-flex flex-wrap gap-3">
                <?php if ($canCertifyFunds): ?>
                    <form method="post" action="<?= base_url('procurement/po/' . (int) $po['id'] . '/certify-funds'); ?>" class="row g-2 align-items-end flex-grow-1">
                        <?= csrf_field(); ?>
                        <div class="col-md-4">
                            <label class="form-label small mb-1">Municipal Accountant Name</label>
                            <input type="text" class="form-control form-control-sm" name="accountant_certified_by" value="<?= esc($currentUser); ?>" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small mb-1">OBR No.</label>
                            <input type="text" class="form-control form-control-sm" name="obr_no" value="<?= esc((string) ($po['obr_no'] ?? '')); ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small mb-1">Certification Date</label>
                            <input type="date" class="form-control form-control-sm" name="accountant_certified_date" value="<?= date('Y-m-d'); ?>" required>
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-sm btn-info w-100">Certify Funds</button>
                        </div>
                    </form>
                <?php endif; ?>

                <?php if ($canApprove): ?>
                    <form method="post" action="<?= base_url('procurement/po/' . (int) $po['id'] . '/approve'); ?>" class="row g-2 align-items-end flex-grow-1">
                        <?= csrf_field(); ?>
                        <div class="col-md-5">
                            <label class="form-label small mb-1">HoPE Name</label>
                            <input type="text" class="form-control form-control-sm" name="approved_by_hope_name" value="<?= esc($currentUser); ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small mb-1">Approval Date</label>
                            <input type="date" class="form-control form-control-sm" name="approved_date" value="<?= date('Y-m-d'); ?>" required>
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-sm btn-primary w-100">Approve PO (HoPE)</button>
                        </div>
                    </form>
                <?php endif; ?>

                <?php if ($canConform): ?>
                    <form method="post" action="<?= base_url('procurement/po/' . (int) $po['id'] . '/conform'); ?>" enctype="multipart/form-data" class="row g-2 align-items-end flex-grow-1">
                        <?= csrf_field(); ?>
                        <div class="col-md-4">
                            <label class="form-label small mb-1">Supplier Representative</label>
                            <input type="text" class="form-control form-control-sm" name="supplier_conforme_name" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small mb-1">Conforme Date</label>
                            <input type="date" class="form-control form-control-sm" name="supplier_conforme_date" value="<?= date('Y-m-d'); ?>" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small mb-1">Signed PO File (Optional)</label>
                            <input type="file" class="form-control form-control-sm" name="po_signed_file" accept=".pdf,.png,.jpg,.jpeg">
                        </div>
                        <div class="col-md-2">
                            <button type="submit" class="btn btn-sm btn-success w-100">Log Conforme</button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-bordered align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Stock / Property No.</th>
                        <th>Unit</th>
                        <th>Item Description</th>
                        <th class="text-end">Quantity</th>
                        <th class="text-end">Unit Cost</th>
                        <th class="text-end">Total Cost</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (($po['items'] ?? []) as $item): ?>
                        <tr>
                            <td><?= esc($item['stock_property_no'] ?: '—'); ?></td>
                            <td><?= esc($item['unit']); ?></td>
                            <td><?= esc($item['item_description']); ?></td>
                            <td class="text-end"><?= number_format((float) $item['quantity'], 2); ?></td>
                            <td class="text-end">&#8369;<?= number_format((float) $item['unit_cost'], 2); ?></td>
                            <td class="text-end fw-semibold">&#8369;<?= number_format((float) $item['total_cost'], 2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot class="table-light">
                    <tr>
                        <td colspan="5" class="text-end fw-bold">Total Amount (PhP):</td>
                        <td class="text-end fw-bold text-primary">&#8369;<?= number_format((float) $po['total_amount'], 2); ?></td>
                    </tr>
                    <tr>
                        <td colspan="6" class="small">
                            <strong>Total Amount in Words:</strong> <?= esc($po['amount_in_words']); ?>
                        </td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection(); ?>
