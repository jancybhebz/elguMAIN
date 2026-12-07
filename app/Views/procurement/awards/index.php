<?php $this->extend('layouts/main'); ?>

<?= $this->section('content'); ?>
<?php
$awards      = is_array($awards ?? null) ? $awards : [];
$filters     = is_array($filters ?? null) ? $filters : [];
$permissions = is_array($procurementPermissions ?? null) ? $procurementPermissions : [];
$userRoles   = is_array($userRoles ?? null) ? $userRoles : [];

$canManage = in_array('noa.manage', $permissions, true)
    || in_array('administrator', $userRoles, true)
    || in_array('bac_secretariat', $userRoles, true)
    || in_array('hope', $userRoles, true);

$canCreatePo = in_array('po.manage', $permissions, true)
    || in_array('administrator', $userRoles, true)
    || in_array('bac_secretariat', $userRoles, true)
    || in_array('gso', $userRoles, true);

$badgeMap = [
    'issued'     => 'warning',
    'conformed'  => 'primary',
    'po_created' => 'success',
    'cancelled'  => 'dark',
];
?>
<div class="app-page" x-data="noaList()">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">RA 12009 (NGPA) &bull; Contract Awarding</div>
            <h1 class="app-header__title">Notice of Award (NOA)</h1>
        </div>
        <div class="app-header__actions d-flex flex-wrap gap-2">
            <a class="btn btn-outline-secondary" href="<?= base_url('procurement/suppliers'); ?>">Suppliers</a>
            <a class="btn btn-outline-secondary" href="<?= base_url('procurement/po'); ?>">Purchase Orders</a>
            <?php if ($canManage): ?>
                <a class="btn btn-primary" href="<?= base_url('procurement/awards/create'); ?>">
                    <i data-feather="plus" aria-hidden="true"></i>
                    <span>Issue NOA</span>
                </a>
            <?php endif; ?>
        </div>
    </header>

    <div class="card shadow-sm mb-3">
        <div class="card-body">
            <form method="get" action="<?= base_url('procurement/awards'); ?>" class="row g-2 align-items-end">
                <div class="col-md-6">
                    <label class="form-label small mb-1" for="filter_search">Search NOA No., PR No., or Supplier</label>
                    <input type="text" class="form-control form-control-sm" id="filter_search" name="search"
                           value="<?= esc((string) ($filters['search'] ?? '')); ?>" placeholder="NOA-2026-..., PR-2026-..., Supplier">
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-1" for="filter_status">Status</label>
                    <select class="form-select form-select-sm" id="filter_status" name="status">
                        <option value="">All Statuses</option>
                        <?php foreach (['issued', 'conformed', 'po_created', 'cancelled'] as $st): ?>
                            <option value="<?= $st; ?>" <?= ($filters['status'] ?? '') === $st ? 'selected' : ''; ?>>
                                <?= esc(ucwords(str_replace('_', ' ', $st))); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-primary w-100">Filter</button>
                    <a href="<?= base_url('procurement/awards'); ?>" class="btn btn-sm btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>NOA No. &amp; Date</th>
                        <th>Linked PR</th>
                        <th>Winning Supplier</th>
                        <th>BAC Res. &amp; Mode</th>
                        <th class="text-end">Contract Amount</th>
                        <th>Status</th>
                        <th class="text-end">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($awards === []): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">No Notice of Award records found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($awards as $row): ?>
                            <?php $st = (string) ($row['status'] ?? 'issued'); ?>
                            <tr>
                                <td>
                                    <div class="fw-bold"><?= esc($row['noa_no']); ?></div>
                                    <div class="small text-muted"><?= esc($row['noa_date']); ?></div>
                                </td>
                                <td>
                                    <a href="<?= base_url('procurement/pr/' . (int) $row['pr_id']); ?>" class="text-decoration-none fw-semibold">
                                        <?= esc($row['pr_no'] ?? ('PR #' . (int) $row['pr_id'])); ?>
                                    </a>
                                    <div class="small text-muted"><?= esc($row['office_code'] ?: ($row['office_name'] ?? '')); ?></div>
                                </td>
                                <td>
                                    <div class="fw-semibold"><?= esc($row['supplier_name'] ?? ''); ?></div>
                                    <div class="small text-muted">PhilGEPS: <?= esc($row['philgeps_reg_no'] ?: 'N/A'); ?></div>
                                </td>
                                <td class="small">
                                    <div>Res: <?= esc($row['bac_resolution_no']); ?></div>
                                    <div class="text-muted"><?= esc($row['procurement_mode']); ?></div>
                                </td>
                                <td class="text-end fw-semibold">&#8369;<?= number_format((float) $row['contract_amount'], 2); ?></td>
                                <td>
                                    <span class="badge bg-<?= $badgeMap[$st] ?? 'secondary'; ?>">
                                        <?= esc(ucwords(str_replace('_', ' ', $st))); ?>
                                    </span>
                                    <?php if ((int) ($row['performance_security_required'] ?? 0) === 1): ?>
                                        <div class="small text-muted mt-1">Perf. Sec. Req.</div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="<?= base_url('procurement/awards/' . (int) $row['id'] . '/export-pdf'); ?>"
                                       target="_blank" class="btn btn-sm btn-outline-danger">PDF</a>
                                    <?php if ($canManage && $st === 'issued'): ?>
                                        <button type="button"
                                                class="btn btn-sm btn-primary"
                                                data-bs-toggle="modal"
                                                data-bs-target="#noaConformeModal"
                                                @click='openConforme(<?= json_encode($row, JSON_HEX_APOS | JSON_HEX_QUOT); ?>)'>
                                            Log Conforme
                                        </button>
                                        <a href="<?= base_url('procurement/awards/' . (int) $row['id'] . '/edit'); ?>" class="btn btn-sm btn-outline-secondary">Edit</a>
                                    <?php endif; ?>
                                    <?php if ($canCreatePo && $st === 'conformed'): ?>
                                        <a href="<?= base_url('procurement/po/create?noa_id=' . (int) $row['id']); ?>" class="btn btn-sm btn-success">
                                            Create PO
                                        </a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if ($canManage): ?>
        <div class="modal fade app-form-modal" id="noaConformeModal" tabindex="-1" aria-labelledby="noaConformeLabel" aria-hidden="true">
            <div class="modal-dialog modal-md modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
                <form method="post" :action="conformeAction" class="modal-content">
                    <?= csrf_field(); ?>
                    <div class="modal-header">
                        <h5 class="modal-title" id="noaConformeLabel">Log Supplier Conforme — <span x-text="selectedNoaNo"></span></h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body row g-3">
                        <div class="col-12">
                            <label class="form-label" for="conformed_by_name">Supplier Representative Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="conformed_by_name" name="conformed_by_name" required>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="conformed_date">Conforme Date <span class="text-danger">*</span></label>
                            <input type="date" class="form-control" id="conformed_date" name="conformed_date" value="<?= date('Y-m-d'); ?>" required>
                        </div>
                        <template x-if="perfSecRequired">
                            <div class="col-12 border-top pt-2">
                                <div class="alert alert-info py-2 small mb-2">Performance Security is required for this award before PO creation.</div>
                                <div class="mb-2">
                                    <label class="form-label" for="perf_form">Performance Security Form</label>
                                    <select class="form-select" id="perf_form" name="performance_security_form">
                                        <option value="Cash / Cashier's Check">Cash / Cashier's Check</option>
                                        <option value="Bank Draft / Guarantee">Bank Draft / Guarantee</option>
                                        <option value="Surety Bond">Surety Bond</option>
                                        <option value="Performance Securing Declaration">Performance Securing Declaration</option>
                                    </select>
                                </div>
                                <div class="mb-2">
                                    <label class="form-label" for="perf_ref">Security Reference / Bond No. <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="perf_ref" name="performance_security_ref" x-model="perfSecRef" required>
                                </div>
                                <div>
                                    <label class="form-label" for="perf_amt">Security Amount (PhP) <span class="text-danger">*</span></label>
                                    <input type="number" step="0.01" min="0.01" class="form-control" id="perf_amt" name="performance_security_amount" x-model="perfSecAmt" required>
                                </div>
                            </div>
                        </template>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary">Confirm Conforme</button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('noaList', () => ({
        conformeAction: '',
        selectedNoaNo: '',
        perfSecRequired: false,
        perfSecRef: '',
        perfSecAmt: '',
        openConforme(row) {
            this.conformeAction = '<?= base_url('procurement/awards'); ?>/' + row.id + '/conform';
            this.selectedNoaNo = row.noa_no || '';
            this.perfSecRequired = Number(row.performance_security_required || 0) === 1;
            this.perfSecRef = row.performance_security_ref || '';
            this.perfSecAmt = row.performance_security_amount || '';
        }
    }));
});
</script>
<?= $this->endSection(); ?>
