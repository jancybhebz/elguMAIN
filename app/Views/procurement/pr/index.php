<?php $this->extend('layouts/main'); ?>

<?= $this->section('content'); ?>
<?php
$prs         = is_array($prs ?? null) ? $prs : [];
$offices     = is_array($offices ?? null) ? $offices : [];
$filters     = is_array($filters ?? null) ? $filters : [];
$statusCounts = is_array($statusCounts ?? null) ? $statusCounts : [];
$permissions = is_array($procurementPermissions ?? null) ? $procurementPermissions : [];
$userRoles   = is_array($userRoles ?? null) ? $userRoles : [];

$canCreate = in_array('pr.manage', $permissions, true)
    || in_array('administrator', $userRoles, true)
    || in_array('end_user', $userRoles, true)
    || in_array('dept_head', $userRoles, true);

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
            <div class="app-eyebrow">RA 12009 (NGPA) &bull; COA LGU Purchase Request</div>
            <h1 class="app-header__title">Purchase Requests (PR)</h1>
        </div>
        <div class="app-header__actions d-flex flex-wrap gap-2">
            <a class="btn btn-outline-secondary" href="<?= base_url('procurement/ppmp'); ?>">
                <i data-feather="file-text" aria-hidden="true"></i>
                <span>PPMP Plans</span>
            </a>
            <?php if ($canCreate): ?>
                <a class="btn btn-primary" href="<?= base_url('procurement/pr/create'); ?>">
                    <i data-feather="plus" aria-hidden="true"></i>
                    <span>New Purchase Request</span>
                </a>
            <?php endif; ?>
        </div>
    </header>

    <div class="row g-3 mb-3">
        <div class="col-6 col-md-3">
            <div class="card shadow-sm h-100">
                <div class="card-body py-2 px-3">
                    <div class="text-muted small">Total PRs Listed</div>
                    <div class="fs-5 fw-bold"><?= count($prs); ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card shadow-sm h-100">
                <div class="card-body py-2 px-3">
                    <div class="text-muted small">Pending Certification / Approval</div>
                    <div class="fs-5 fw-bold text-warning">
                        <?= (int) (($statusCounts['submitted'] ?? 0) + ($statusCounts['budget_certified'] ?? 0) + ($statusCounts['cash_verified'] ?? 0)); ?>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card shadow-sm h-100">
                <div class="card-body py-2 px-3">
                    <div class="text-muted small">Approved / PO Issued</div>
                    <div class="fs-5 fw-bold text-success">
                        <?= (int) (($statusCounts['approved'] ?? 0) + ($statusCounts['po_issued'] ?? 0)); ?>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card shadow-sm h-100">
                <div class="card-body py-2 px-3">
                    <div class="text-muted small">Active PR Total (PhP)</div>
                    <div class="fs-5 fw-bold text-primary">&#8369;<?= number_format((float) ($totalEstimated ?? 0), 2); ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm mb-3">
        <div class="card-body">
            <form method="get" action="<?= base_url('procurement/pr'); ?>" class="row g-2 align-items-end">
                <div class="col-md-2">
                    <label class="form-label small mb-1" for="filter_fiscal_year">Fiscal Year</label>
                    <input type="number" class="form-control form-control-sm" id="filter_fiscal_year" name="fiscal_year"
                           value="<?= esc((string) ($filters['fiscal_year'] ?? '')); ?>" placeholder="e.g. 2026" min="2024" max="2100">
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-1" for="filter_office_id">Office / Department</label>
                    <select class="form-select form-select-sm" id="filter_office_id" name="office_id">
                        <option value="">All Offices</option>
                        <?php foreach ($offices as $office): ?>
                            <option value="<?= (int) $office['id']; ?>" <?= (string) ($filters['office_id'] ?? '') === (string) $office['id'] ? 'selected' : ''; ?>>
                                <?= esc(($office['office_code'] ? $office['office_code'] . ' - ' : '') . $office['office_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-1" for="filter_ppmp_no">Linked PPMP No.</label>
                    <input type="text" class="form-control form-control-sm" id="filter_ppmp_no" name="ppmp_no"
                           value="<?= esc((string) ($filters['ppmp_no'] ?? '')); ?>" placeholder="e.g. PPMP-2026-...">
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1" for="filter_status">Status</label>
                    <select class="form-select form-select-sm" id="filter_status" name="status">
                        <option value="">All Statuses</option>
                        <?php foreach (array_keys($badgeMap) as $st): ?>
                            <option value="<?= esc($st); ?>" <?= (string) ($filters['status'] ?? '') === $st ? 'selected' : ''; ?>>
                                <?= esc(ucwords(str_replace('_', ' ', $st))); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-sm btn-primary flex-fill">Filter</button>
                    <a href="<?= base_url('procurement/pr'); ?>" class="btn btn-sm btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="card-body table-responsive">
            <table class="table table-hover align-middle mb-0" id="prListTable">
                <thead class="table-light">
                    <tr>
                        <th>PR No.</th>
                        <th>Date</th>
                        <th>Office / Section</th>
                        <th>Linked PPMP</th>
                        <th>Purpose</th>
                        <th class="text-end">Total Cost (PhP)</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($prs === []): ?>
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">No Purchase Requests found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($prs as $pr): ?>
                            <?php $st = (string) ($pr['status'] ?? 'draft'); ?>
                            <tr>
                                <td class="fw-semibold">
                                    <a href="<?= base_url('procurement/pr/' . (int) $pr['id']); ?>"><?= esc($pr['pr_no']); ?></a>
                                </td>
                                <td><?= esc($pr['pr_date']); ?></td>
                                <td>
                                    <?= esc(($pr['office_code'] ? $pr['office_code'] . ' - ' : '') . ($pr['office_name'] ?? '')); ?>
                                    <?php if (! empty($pr['section'])): ?>
                                        <div class="small text-muted"><?= esc($pr['section']); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="<?= base_url('procurement/ppmp/' . (int) $pr['ppmp_id']); ?>" class="text-decoration-none">
                                        <?= esc($pr['ppmp_no'] ?? ('PPMP #' . (int) $pr['ppmp_id'])); ?>
                                    </a>
                                </td>
                                <td class="small"><?= esc(mb_strimwidth((string) ($pr['purpose'] ?? ''), 0, 70, '...')); ?></td>
                                <td class="text-end fw-semibold">&#8369;<?= number_format((float) ($pr['total_estimated_cost'] ?? 0), 2); ?></td>
                                <td>
                                    <span class="badge bg-<?= $badgeMap[$st] ?? 'secondary'; ?>">
                                        <?= esc(ucwords(str_replace('_', ' ', $st))); ?>
                                    </span>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="<?= base_url('procurement/pr/' . (int) $pr['id']); ?>" class="btn btn-sm btn-outline-primary">View</a>
                                    <?php if (in_array($st, ['draft', 'returned'], true) && $canCreate): ?>
                                        <a href="<?= base_url('procurement/pr/' . (int) $pr['id'] . '/edit'); ?>" class="btn btn-sm btn-outline-secondary">Edit</a>
                                    <?php endif; ?>
                                    <?php if ($canExport): ?>
                                        <a href="<?= base_url('procurement/pr/' . (int) $pr['id'] . '/export-pdf'); ?>" class="btn btn-sm btn-outline-danger" target="_blank">PDF</a>
                                        <a href="<?= base_url('procurement/pr/' . (int) $pr['id'] . '/export-excel'); ?>" class="btn btn-sm btn-outline-success">XLSX</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection(); ?>
