<?php $this->extend('layouts/main'); ?>

<?= $this->section('content'); ?>
<?php
$pr                 = is_array($pr ?? null) ? $pr : [];
$allowedTransitions = is_array($allowedTransitions ?? null) ? $allowedTransitions : [];
$permissions        = is_array($procurementPermissions ?? null) ? $procurementPermissions : [];
$userRoles          = is_array($userRoles ?? null) ? $userRoles : [];
$status             = (string) ($pr['status'] ?? 'draft');
$currentUserName    = (string) ($user['fullname'] ?? session()->get('fullname') ?? '');

$canEdit = in_array($status, ['draft', 'returned'], true)
    && (in_array('pr.manage', $permissions, true) || in_array('administrator', $userRoles, true) || in_array('end_user', $userRoles, true) || in_array('dept_head', $userRoles, true));

$canExport = $permissions === []
    || in_array('pr.export', $permissions, true)
    || in_array('administrator', $userRoles, true);

$badgeMap = [
    'draft'            => 'secondary',
    'submitted'        => 'warning',
    'budget_certified' => 'info',
    'cash_verified'    => 'primary',
    'approved'         => 'success',
    'returned'         => 'danger',
    'cancelled'        => 'dark',
    'po_issued'        => 'success',
];
?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">RA 12009 (NGPA) &bull; Purchase Request Detail</div>
            <h1 class="app-header__title">
                <?= esc($pr['pr_no']); ?>
                <span class="badge bg-<?= $badgeMap[$status] ?? 'secondary'; ?> fs-6 align-middle ms-2">
                    <?= esc(ucwords(str_replace('_', ' ', $status))); ?>
                </span>
            </h1>
        </div>
        <div class="app-header__actions d-flex flex-wrap gap-2">
            <a class="btn btn-outline-secondary" href="<?= base_url('procurement/pr'); ?>">Back to List</a>
            <?php if ($canEdit): ?>
                <a class="btn btn-primary" href="<?= base_url('procurement/pr/' . (int) $pr['id'] . '/edit'); ?>">Edit PR</a>
            <?php endif; ?>
            <?php if ($canExport): ?>
                <a class="btn btn-outline-danger" href="<?= base_url('procurement/pr/' . (int) $pr['id'] . '/export-pdf'); ?>" target="_blank">Print COA PDF</a>
                <a class="btn btn-outline-success" href="<?= base_url('procurement/pr/' . (int) $pr['id'] . '/export-excel'); ?>">Export Excel (.xlsx)</a>
            <?php endif; ?>
        </div>
    </header>

    <div class="row g-3 mb-3">
        <div class="col-lg-8">
            <div class="card shadow-sm h-100">
                <div class="card-header bg-light fw-semibold d-flex justify-content-between align-items-center">
                    <span>Purchase Request Metadata</span>
                    <div class="d-flex gap-2">
                        <?php if (! empty($pr['obr_no'])): ?>
                            <span class="badge bg-info text-dark">OBR: <?= esc($pr['obr_no']); ?></span>
                        <?php endif; ?>
                        <?php if (! empty($pr['sai_no'])): ?>
                            <span class="badge bg-secondary">SAI: <?= esc($pr['sai_no']); ?><?= ! empty($pr['sai_date']) ? ' (' . esc($pr['sai_date']) . ')' : ''; ?></span>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="card-body row g-2 small">
                    <div class="col-md-4"><strong>PR Date:</strong><br><?= esc($pr['pr_date']); ?></div>
                    <div class="col-md-4"><strong>Fiscal Year:</strong><br>FY <?= esc((string) $pr['fiscal_year']); ?></div>
                    <div class="col-md-4"><strong>Fund Cluster / Source:</strong><br><?= esc($pr['source_of_funds']); ?></div>
                    <div class="col-md-6">
                        <strong>Office / Department:</strong><br>
                        <?= esc(($pr['office_code'] ? $pr['office_code'] . ' - ' : '') . ($pr['office_name'] ?? '')); ?>
                        <?= ! empty($pr['section']) ? ' / ' . esc($pr['section']) : ''; ?>
                    </div>
                    <div class="col-md-6">
                        <strong>Total Estimated Cost:</strong><br>
                        <span class="fs-6 fw-bold text-primary">&#8369;<?= number_format((float) ($pr['total_estimated_cost'] ?? 0), 2); ?></span>
                    </div>
                    <div class="col-12"><strong>Purpose:</strong><br><?= esc($pr['purpose']); ?></div>
                    <?php if (! empty($pr['remarks'])): ?>
                        <div class="col-12"><strong>Remarks:</strong><br><span class="text-danger"><?= esc($pr['remarks']); ?></span></div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card shadow-sm h-100 border-primary">
                <div class="card-header bg-primary text-white fw-semibold">Linked PPMP Traceability</div>
                <div class="card-body small">
                    <div class="mb-2">
                        <span class="text-muted">PPMP No.:</span><br>
                        <a href="<?= base_url('procurement/ppmp/' . (int) $pr['ppmp_id']); ?>" class="fw-bold fs-6 text-decoration-none">
                            <?= esc($pr['ppmp_no'] ?? ('PPMP #' . (int) $pr['ppmp_id'])); ?>
                        </a>
                    </div>
                    <div class="mb-2">
                        <span class="text-muted">Plan Type &amp; Year:</span><br>
                        <strong><?= esc(strtoupper((string) ($pr['plan_type'] ?? ''))); ?></strong> &bull; FY <?= esc((string) ($pr['ppmp_fiscal_year'] ?? '')); ?>
                    </div>
                    <div class="mb-2">
                        <span class="text-muted">PPMP Status:</span><br>
                        <span class="badge bg-success"><?= esc(ucwords(str_replace('_', ' ', (string) ($pr['ppmp_status'] ?? '')))); ?></span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if (array_filter($allowedTransitions) !== []): ?>
        <div class="card shadow-sm mb-3">
            <div class="card-body d-flex flex-wrap gap-2 align-items-center">
                <span class="fw-semibold small text-muted me-2">Workflow Actions:</span>
                <?php if (! empty($allowedTransitions['submitted'])): ?>
                    <button type="button" class="btn btn-warning btn-sm" data-bs-toggle="modal" data-bs-target="#prSubmitModal">
                        Submit for Budget Certification
                    </button>
                <?php endif; ?>
                <?php if (! empty($allowedTransitions['budget_certified'])): ?>
                    <button type="button" class="btn btn-info btn-sm text-dark" data-bs-toggle="modal" data-bs-target="#prBudgetCertifyModal">
                        Certify Allotment Available (Budget Officer)
                    </button>
                <?php endif; ?>
                <?php if (! empty($allowedTransitions['cash_verified'])): ?>
                    <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#prCashVerifyModal">
                        Verify Cash Available (Treasurer)
                    </button>
                <?php endif; ?>
                <?php if (! empty($allowedTransitions['approved'])): ?>
                    <button type="button" class="btn btn-success btn-sm" data-bs-toggle="modal" data-bs-target="#prApproveModal">
                        Approve Purchase Request (HoPE)
                    </button>
                <?php endif; ?>
                <?php if (! empty($allowedTransitions['returned'])): ?>
                    <button type="button" class="btn btn-outline-danger btn-sm" data-bs-toggle="modal" data-bs-target="#prReturnModal">
                        Return for Revision
                    </button>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>

    <div class="card shadow-sm mb-3">
        <div class="card-header bg-light fw-semibold">Line Items</div>
        <div class="card-body table-responsive">
            <table class="table table-bordered align-middle mb-0">
                <thead class="table-light small">
                    <tr>
                        <th>Stock / Prop. No.</th>
                        <th>Unit</th>
                        <th>Item Description</th>
                        <th>Linked PPMP Item</th>
                        <th class="text-end">Quantity</th>
                        <th class="text-end">Unit Cost</th>
                        <th class="text-end">Total Cost</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (($pr['items'] ?? []) as $item): ?>
                        <tr>
                            <td><?= esc($item['stock_property_no'] ?: '-'); ?></td>
                            <td><?= esc($item['unit']); ?></td>
                            <td><?= esc($item['item_description']); ?></td>
                            <td class="small text-muted"><?= esc($item['ppmp_project_description'] ?? ''); ?></td>
                            <td class="text-end"><?= number_format((float) $item['quantity'], 2); ?></td>
                            <td class="text-end">&#8369;<?= number_format((float) $item['unit_cost'], 2); ?></td>
                            <td class="text-end fw-semibold">&#8369;<?= number_format((float) $item['total_cost'], 2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr class="table-light fw-bold">
                        <td colspan="6" class="text-end">TOTAL ESTIMATED COST</td>
                        <td class="text-end text-primary">&#8369;<?= number_format((float) ($pr['total_estimated_cost'] ?? 0), 2); ?></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-header bg-light fw-semibold">Signatories &amp; Certification Trail</div>
        <div class="card-body row g-3 small text-center">
            <div class="col-md-3">
                <div class="text-muted">Requested by</div>
                <div class="fw-bold mt-2"><?= esc($pr['requested_by_name'] ?: 'Pending'); ?></div>
                <div class="text-muted"><?= esc($pr['requested_by_designation'] ?: ''); ?></div>
                <div class="text-muted"><?= esc($pr['requested_date'] ?: ''); ?></div>
            </div>
            <div class="col-md-3">
                <div class="text-muted">Allotment Available (Budget Officer)</div>
                <div class="fw-bold mt-2"><?= esc($pr['budget_certified_by'] ?: 'Pending'); ?></div>
                <div class="text-muted"><?= esc($pr['budget_certified_date'] ?: ''); ?></div>
            </div>
            <div class="col-md-3">
                <div class="text-muted">Cash Available (Treasurer)</div>
                <div class="fw-bold mt-2"><?= esc($pr['cash_verified_by'] ?: 'Pending'); ?></div>
                <div class="text-muted"><?= esc($pr['cash_verified_date'] ?: ''); ?></div>
            </div>
            <div class="col-md-3">
                <div class="text-muted">Approved by (HoPE)</div>
                <div class="fw-bold mt-2"><?= esc($pr['approved_by_name'] ?: 'Pending'); ?></div>
                <div class="text-muted"><?= esc($pr['approved_date'] ?: ''); ?></div>
            </div>
        </div>
    </div>
</div>

<!-- Role-specific Transition Modals -->
<div class="modal fade" id="prSubmitModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <form method="post" action="<?= base_url('procurement/pr/' . (int) $pr['id'] . '/transition'); ?>" class="modal-content">
            <?= csrf_field(); ?>
            <input type="hidden" name="target_status" value="submitted">
            <div class="modal-header">
                <h5 class="modal-title">Submit Purchase Request</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Requested By (Department Head)</label>
                    <input type="text" class="form-control" name="signatory_name" value="<?= esc($pr['requested_by_name'] ?: $currentUserName); ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Designation</label>
                    <input type="text" class="form-control" name="requested_by_designation" value="<?= esc($pr['requested_by_designation'] ?: 'Department Head'); ?>">
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-warning">Submit PR</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="prBudgetCertifyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <form method="post" action="<?= base_url('procurement/pr/' . (int) $pr['id'] . '/transition'); ?>" class="modal-content">
            <?= csrf_field(); ?>
            <input type="hidden" name="target_status" value="budget_certified">
            <div class="modal-header">
                <h5 class="modal-title">Certify Allotment Available (Budget Officer)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Budget Officer Name</label>
                    <input type="text" class="form-control" name="signatory_name" value="<?= esc($currentUserName); ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">OBR No.</label>
                    <input type="text" class="form-control" name="obr_no" value="<?= esc($pr['obr_no'] ?? ''); ?>" placeholder="e.g. OBR-2026-0001">
                </div>
                <div class="row g-2">
                    <div class="col-md-6">
                        <label class="form-label">SAI No.</label>
                        <input type="text" class="form-control" name="sai_no" value="<?= esc($pr['sai_no'] ?? ''); ?>" placeholder="e.g. SAI-2026-0001">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">SAI Date</label>
                        <input type="date" class="form-control" name="sai_date" value="<?= esc($pr['sai_date'] ?? date('Y-m-d')); ?>">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-info text-dark">Certify Allotment</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="prCashVerifyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <form method="post" action="<?= base_url('procurement/pr/' . (int) $pr['id'] . '/transition'); ?>" class="modal-content">
            <?= csrf_field(); ?>
            <input type="hidden" name="target_status" value="cash_verified">
            <div class="modal-header">
                <h5 class="modal-title">Verify Cash Availability (Treasurer)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Municipal Treasurer Name</label>
                    <input type="text" class="form-control" name="signatory_name" value="<?= esc($currentUserName); ?>" required>
                </div>
                <div class="mb-3">
                    <label class="form-label">Remarks (Optional)</label>
                    <textarea class="form-control" name="remarks" rows="2"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Verify Cash Available</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="prApproveModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <form method="post" action="<?= base_url('procurement/pr/' . (int) $pr['id'] . '/transition'); ?>" class="modal-content">
            <?= csrf_field(); ?>
            <input type="hidden" name="target_status" value="approved">
            <div class="modal-header">
                <h5 class="modal-title">Approve Purchase Request (HoPE)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Approving Official (HoPE)</label>
                    <input type="text" class="form-control" name="signatory_name" value="<?= esc($currentUserName); ?>" required>
                </div>
                <p class="small text-muted mb-0">Approving this PR authorizes proceeding to procurement / RFQ / PO issuance.</p>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success">Approve PR</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="prReturnModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-md">
        <form method="post" action="<?= base_url('procurement/pr/' . (int) $pr['id'] . '/transition'); ?>" class="modal-content">
            <?= csrf_field(); ?>
            <input type="hidden" name="target_status" value="returned">
            <div class="modal-header">
                <h5 class="modal-title">Return Purchase Request for Revision</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label">Reason / Remarks <span class="text-danger">*</span></label>
                    <textarea class="form-control" name="remarks" rows="3" required placeholder="State reason for returning this PR"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-danger">Return PR</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection(); ?>
