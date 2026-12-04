<?php $this->extend('layouts/main'); ?>

<?= $this->section('content'); ?>
<?php
$ppmps        = is_array($ppmps ?? null) ? $ppmps : [];
$offices      = is_array($offices ?? null) ? $offices : [];
$filters      = is_array($filters ?? null) ? $filters : [];
$statusCounts = is_array($statusCounts ?? null) ? $statusCounts : [];
$roleSlug     = (string) ($roleSlug ?? '');

$badgeMap = [
    'draft'           => 'secondary',
    'submitted'       => 'warning',
    'budget_verified' => 'info',
    'approved'        => 'success',
    'consolidated'    => 'primary',
];
?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">RA 12009 (NGPA) &bull; GPPB Res. No. 03-2025</div>
            <h1 class="app-header__title">Project Procurement Management Plans (PPMP)</h1>
        </div>
        <div class="app-header__actions d-flex flex-wrap gap-2">
            <?php if (in_array($roleSlug, ['administrator', 'bac_secretariat', 'budget_officer', 'hope'], true)): ?>
                <a class="btn btn-outline-primary" href="<?= base_url('procurement/app'); ?>">
                    <i data-feather="layers" aria-hidden="true"></i>
                    <span>APP Consolidation</span>
                </a>
                <a class="btn btn-outline-secondary" href="<?= base_url('procurement/preferences'); ?>">
                    <i data-feather="settings" aria-hidden="true"></i>
                    <span>Preferences</span>
                </a>
            <?php endif; ?>
            <?php if (in_array($roleSlug, ['administrator', 'end_user', 'dept_head'], true)): ?>
                <a class="btn btn-primary" href="<?= base_url('procurement/ppmp/create'); ?>">
                    <i data-feather="plus" aria-hidden="true"></i>
                    <span>New PPMP</span>
                </a>
            <?php endif; ?>
        </div>
    </header>

    <div class="row row-cols-2 row-cols-md-4 g-3 mb-4">
        <div class="col">
            <div class="app-stat-card h-100">
                <div class="app-stat-card__icon"><i data-feather="file-text" aria-hidden="true"></i></div>
                <div class="app-stat-card__body">
                    <div class="app-stat-card__value"><?= count($ppmps); ?></div>
                    <div class="app-stat-card__label">Total PPMPs</div>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="app-stat-card h-100">
                <div class="app-stat-card__icon app-stat-card__icon--warning"><i data-feather="clock" aria-hidden="true"></i></div>
                <div class="app-stat-card__body">
                    <div class="app-stat-card__value"><?= (int) (($statusCounts['submitted'] ?? 0) + ($statusCounts['budget_verified'] ?? 0)); ?></div>
                    <div class="app-stat-card__label">For Verification / Approval</div>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="app-stat-card h-100">
                <div class="app-stat-card__icon app-stat-card__icon--success"><i data-feather="check-circle" aria-hidden="true"></i></div>
                <div class="app-stat-card__body">
                    <div class="app-stat-card__value"><?= (int) (($statusCounts['approved'] ?? 0) + ($statusCounts['consolidated'] ?? 0)); ?></div>
                    <div class="app-stat-card__label">Approved / Consolidated</div>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="app-stat-card h-100">
                <div class="app-stat-card__icon app-stat-card__icon--info"><i data-feather="dollar-sign" aria-hidden="true"></i></div>
                <div class="app-stat-card__body">
                    <div class="app-stat-card__value">&#8369;<?= esc(number_format((float) ($totalBudget ?? 0), 2)); ?></div>
                    <div class="app-stat-card__label">Total Estimated Budget</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-body">
            <form method="get" action="<?= base_url('procurement/ppmp'); ?>" class="row g-3 align-items-end">
                <div class="col-md-2">
                    <label class="form-label" for="filter_fy">Fiscal Year</label>
                    <input type="number" class="form-control" id="filter_fy" name="fiscal_year" min="2024" max="2100" value="<?= esc((string) ($filters['fiscal_year'] ?? ''), 'attr'); ?>" placeholder="All Years">
                </div>
                <div class="col-md-4">
                    <label class="form-label" for="filter_office">Office / End-User Unit</label>
                    <select class="form-select" id="filter_office" name="office_id">
                        <option value="">All Offices</option>
                        <?php foreach ($offices as $office): ?>
                            <option value="<?= (int) $office['id']; ?>"<?= ((string) ($filters['office_id'] ?? '') === (string) $office['id']) ? ' selected' : ''; ?>>
                                <?= esc(($office['office_code'] ? $office['office_code'] . ' — ' : '') . $office['office_name']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="filter_type">Plan Type</label>
                    <select class="form-select" id="filter_type" name="plan_type">
                        <option value="">All Types</option>
                        <option value="indicative"<?= (($filters['plan_type'] ?? '') === 'indicative') ? ' selected' : ''; ?>>Indicative</option>
                        <option value="final"<?= (($filters['plan_type'] ?? '') === 'final') ? ' selected' : ''; ?>>Final</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label" for="filter_status">Status</label>
                    <select class="form-select" id="filter_status" name="status">
                        <option value="">All Statuses</option>
                        <?php foreach (['draft', 'submitted', 'budget_verified', 'approved', 'consolidated'] as $st): ?>
                            <option value="<?= esc($st, 'attr'); ?>"<?= (($filters['status'] ?? '') === $st) ? ' selected' : ''; ?>>
                                <?= esc(ucwords(str_replace('_', ' ', $st))); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary w-100">Filter</button>
                    <a href="<?= base_url('procurement/ppmp'); ?>" class="btn btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle data-table">
                    <thead>
                        <tr>
                            <th>PPMP No.</th>
                            <th>FY</th>
                            <th>Plan Type</th>
                            <th>Office / Unit</th>
                            <th>Market Scoping Ref.</th>
                            <th class="text-center">Items</th>
                            <th class="text-end">Estimated Budget</th>
                            <th>Status</th>
                            <th class="actions-column text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($ppmps as $row): ?>
                            <?php $st = (string) ($row['status'] ?? 'draft'); ?>
                            <tr>
                                <td class="fw-semibold">
                                    <a href="<?= base_url('procurement/ppmp/' . (int) $row['id']); ?>"><?= esc($row['ppmp_no']); ?></a>
                                    <?php if ((int) ($row['version'] ?? 1) > 1): ?>
                                        <span class="badge bg-light text-dark border">v<?= (int) $row['version']; ?></span>
                                    <?php endif; ?>
                                </td>
                                <td><?= esc((string) $row['fiscal_year']); ?></td>
                                <td><span class="badge bg-<?= $row['plan_type'] === 'final' ? 'dark' : 'secondary'; ?>"><?= esc(strtoupper((string) $row['plan_type'])); ?></span></td>
                                <td><?= esc(($row['office_code'] ? $row['office_code'] . ' — ' : '') . ($row['office_name'] ?? '')); ?></td>
                                <td><?= esc($row['market_scoping_ref'] ?: '—'); ?></td>
                                <td class="text-center"><?= (int) ($row['item_count'] ?? 0); ?></td>
                                <td class="text-end fw-semibold">&#8369;<?= esc(number_format((float) ($row['total_budget'] ?? 0), 2)); ?></td>
                                <td><span class="badge bg-<?= $badgeMap[$st] ?? 'secondary'; ?>"><?= esc(ucwords(str_replace('_', ' ', $st))); ?></span></td>
                                <td class="text-end text-nowrap">
                                    <a class="btn btn-sm btn-outline-primary" href="<?= base_url('procurement/ppmp/' . (int) $row['id']); ?>" title="View">View</a>
                                    <?php if ($st === 'draft' && in_array($roleSlug, ['administrator', 'end_user', 'dept_head'], true)): ?>
                                        <a class="btn btn-sm btn-outline-secondary" href="<?= base_url('procurement/ppmp/' . (int) $row['id'] . '/edit'); ?>" title="Edit">Edit</a>
                                    <?php endif; ?>
                                    <a class="btn btn-sm btn-outline-success" href="<?= base_url('procurement/ppmp/' . (int) $row['id'] . '/export-excel'); ?>" title="Export Excel">XLSX</a>
                                    <a class="btn btn-sm btn-outline-danger" href="<?= base_url('procurement/ppmp/' . (int) $row['id'] . '/export-pdf'); ?>" target="_blank" title="Export PDF">PDF</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection(); ?>
