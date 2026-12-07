<?php $this->extend('layouts/main'); ?>

<?= $this->section('content'); ?>
<?php
$orders      = is_array($orders ?? null) ? $orders : [];
$offices     = is_array($offices ?? null) ? $offices : [];
$filters     = is_array($filters ?? null) ? $filters : [];
$permissions = is_array($procurementPermissions ?? null) ? $procurementPermissions : [];
$userRoles   = is_array($userRoles ?? null) ? $userRoles : [];

$canManage = in_array('po.manage', $permissions, true)
    || in_array('administrator', $userRoles, true)
    || in_array('bac_secretariat', $userRoles, true)
    || in_array('gso', $userRoles, true);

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
            <div class="app-eyebrow">RA 12009 (NGPA) &bull; COA LGU Purchase Order</div>
            <h1 class="app-header__title">Purchase Orders (PO)</h1>
        </div>
        <div class="app-header__actions d-flex flex-wrap gap-2">
            <a class="btn btn-outline-secondary" href="<?= base_url('procurement/awards'); ?>">Notice of Award</a>
            <a class="btn btn-outline-secondary" href="<?= base_url('procurement/ntp'); ?>">Notice to Proceed</a>
            <?php if ($canManage): ?>
                <a class="btn btn-primary" href="<?= base_url('procurement/po/create'); ?>">
                    <i data-feather="plus" aria-hidden="true"></i>
                    <span>Create PO</span>
                </a>
            <?php endif; ?>
        </div>
    </header>

    <div class="card shadow-sm mb-3">
        <div class="card-body">
            <form method="get" action="<?= base_url('procurement/po'); ?>" class="row g-2 align-items-end">
                <div class="col-md-4">
                    <label class="form-label small mb-1" for="filter_search">Search PO No., NOA No., PR No., or Supplier</label>
                    <input type="text" class="form-control form-control-sm" id="filter_search" name="search"
                           value="<?= esc((string) ($filters['search'] ?? '')); ?>" placeholder="PO-2026-..., Supplier">
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-1" for="filter_office_id">Office / Department</label>
                    <select class="form-select form-select-sm" id="filter_office_id" name="office_id">
                        <option value="">All Offices</option>
                        <?php foreach ($offices as $off): ?>
                            <option value="<?= (int) $off['id']; ?>" <?= (string) ($filters['office_id'] ?? '') === (string) $off['id'] ? 'selected' : ''; ?>>
                                <?= esc(($off['office_code'] ? $off['office_code'] . ' - ' : '') . $off['office_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-1" for="filter_status">Status</label>
                    <select class="form-select form-select-sm" id="filter_status" name="status">
                        <option value="">All Statuses</option>
                        <?php foreach (array_keys($badgeMap) as $st): ?>
                            <option value="<?= $st; ?>" <?= ($filters['status'] ?? '') === $st ? 'selected' : ''; ?>>
                                <?= esc(ucwords(str_replace('_', ' ', $st))); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-primary w-100">Filter</button>
                    <a href="<?= base_url('procurement/po'); ?>" class="btn btn-sm btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>PO No. &amp; Date</th>
                        <th>NOA / PR Reference</th>
                        <th>Supplier</th>
                        <th>Office</th>
                        <th class="text-end">Total Amount</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($orders === []): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">No Purchase Orders found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($orders as $row): ?>
                            <?php $st = (string) ($row['status'] ?? 'draft'); ?>
                            <tr>
                                <td>
                                    <a href="<?= base_url('procurement/po/' . (int) $row['id']); ?>" class="fw-bold text-decoration-none">
                                        <?= esc($row['po_no']); ?>
                                    </a>
                                    <div class="small text-muted"><?= esc($row['po_date']); ?></div>
                                </td>
                                <td class="small">
                                    <div>NOA: <strong><?= esc($row['noa_no'] ?? ''); ?></strong></div>
                                    <div class="text-muted">PR: <?= esc($row['pr_no'] ?? ''); ?></div>
                                </td>
                                <td><?= esc($row['supplier_name'] ?? ''); ?></td>
                                <td class="small"><?= esc($row['office_code'] ?: ($row['office_name'] ?? '')); ?></td>
                                <td class="text-end fw-semibold">&#8369;<?= number_format((float) $row['total_amount'], 2); ?></td>
                                <td>
                                    <span class="badge bg-<?= $badgeMap[$st] ?? 'secondary'; ?>">
                                        <?= esc(ucwords(str_replace('_', ' ', $st))); ?>
                                    </span>
                                    <?php if (! empty($row['ntp_no'])): ?>
                                        <div class="small text-success mt-1">NTP: <?= esc($row['ntp_no']); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="<?= base_url('procurement/po/' . (int) $row['id']); ?>" class="btn btn-sm btn-outline-primary">View</a>
                                    <a href="<?= base_url('procurement/po/' . (int) $row['id'] . '/export-pdf'); ?>" target="_blank" class="btn btn-sm btn-outline-danger">COA PDF</a>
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
