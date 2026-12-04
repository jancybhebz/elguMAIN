<?php $this->extend('layouts/main'); ?>

<?= $this->section('content'); ?>
<?php
$fiscalYear = (int) ($fiscalYear ?? date('Y'));
$appData    = is_array($appData ?? null) ? $appData : [];
$grouped    = is_array($appData['grouped'] ?? null) ? $appData['grouped'] : [];
$plans      = is_array($appData['plans'] ?? null) ? $appData['plans'] : [];
$grandTotal = (float) ($appData['grand_total'] ?? 0);

$eligibleToConsolidate = 0;
foreach ($plans as $plan) {
    if (($plan['status'] ?? '') === 'approved') {
        $eligibleToConsolidate++;
    }
}
?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">RA 12009 (NGPA) &bull; BAC Secretariat</div>
            <h1 class="app-header__title">Annual Procurement Plan (APP) Consolidation &mdash; FY <?= $fiscalYear; ?></h1>
        </div>
        <div class="app-header__actions d-flex gap-2">
            <a class="btn btn-outline-secondary" href="<?= base_url('procurement/ppmp'); ?>">Back to PPMPs</a>
            <a class="btn btn-outline-secondary" href="<?= base_url('procurement/preferences'); ?>">Preferences</a>
            <?php if ($eligibleToConsolidate > 0): ?>
                <form method="post" action="<?= base_url('procurement/app/consolidate'); ?>" data-confirm="Mark <?= $eligibleToConsolidate; ?> approved Final PPMP(s) as consolidated into the FY <?= $fiscalYear; ?> APP?">
                    <?= csrf_field(); ?>
                    <input type="hidden" name="fiscal_year" value="<?= $fiscalYear; ?>">
                    <button type="submit" class="btn btn-primary">Consolidate <?= $eligibleToConsolidate; ?> Approved Final PPMP(s)</button>
                </form>
            <?php endif; ?>
        </div>
    </header>

    <div class="card mb-4">
        <div class="card-body">
            <form method="get" action="<?= base_url('procurement/app'); ?>" class="row g-3 align-items-end">
                <div class="col-md-3">
                    <label class="form-label" for="app_fy">Fiscal Year</label>
                    <input type="number" class="form-control" id="app_fy" name="fiscal_year" min="2024" max="2100" value="<?= $fiscalYear; ?>">
                </div>
                <div class="col-md-2">
                    <button type="submit" class="btn btn-primary w-100">Load FY APP</button>
                </div>
                <div class="col-md-7 text-md-end">
                    <span class="text-muted me-2">Total Consolidated LGU Budget (Approved Final PPMPs):</span>
                    <span class="fs-4 fw-bold text-primary">&#8369;<?= esc(number_format($grandTotal, 2)); ?></span>
                </div>
            </form>
        </div>
    </div>

    <div class="card mb-4">
        <div class="card-header fw-semibold">Aggregated APP Summary (Grouped by Project Type, Procurement Mode &amp; Source of Funds)</div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered table-hover align-middle data-table">
                    <thead class="table-light">
                        <tr>
                            <th>Project Type</th>
                            <th>Procurement Mode</th>
                            <th>Source of Funds</th>
                            <th class="text-center">Line Items</th>
                            <th class="text-end">Total Estimated Budget (PhP)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($grouped as $row): ?>
                            <tr>
                                <td><?= esc($row['project_type']); ?></td>
                                <td><?= esc($row['procurement_mode']); ?></td>
                                <td><?= esc($row['source_of_funds']); ?></td>
                                <td class="text-center"><?= (int) $row['item_count']; ?></td>
                                <td class="text-end fw-semibold">&#8369;<?= esc(number_format((float) $row['total_budget'], 2)); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot class="table-light">
                        <tr>
                            <th colspan="4" class="text-end">GRAND TOTAL (PhP):</th>
                            <th class="text-end">&#8369;<?= esc(number_format($grandTotal, 2)); ?></th>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-header fw-semibold">Included Approved / Consolidated Final PPMPs (<?= count($plans); ?>)</div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle">
                    <thead class="table-light">
                        <tr>
                            <th>PPMP No.</th>
                            <th>Office</th>
                            <th>Status</th>
                            <th class="text-center">Items</th>
                            <th class="text-end">Total Budget (PhP)</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if ($plans === []): ?>
                            <tr><td colspan="6" class="text-center text-muted py-3">No approved Final PPMPs found for FY <?= $fiscalYear; ?>.</td></tr>
                        <?php endif; ?>
                        <?php foreach ($plans as $plan): ?>
                            <tr>
                                <td><a href="<?= base_url('procurement/ppmp/' . (int) $plan['id']); ?>"><?= esc($plan['ppmp_no']); ?></a></td>
                                <td><?= esc(($plan['office_code'] ? $plan['office_code'] . ' — ' : '') . ($plan['office_name'] ?? '')); ?></td>
                                <td><span class="badge bg-<?= $plan['status'] === 'consolidated' ? 'primary' : 'success'; ?>"><?= esc(ucfirst((string) $plan['status'])); ?></span></td>
                                <td class="text-center"><?= (int) $plan['item_count']; ?></td>
                                <td class="text-end">&#8369;<?= esc(number_format((float) $plan['total_budget'], 2)); ?></td>
                                <td class="text-end">
                                    <a class="btn btn-sm btn-outline-primary" href="<?= base_url('procurement/ppmp/' . (int) $plan['id']); ?>">View</a>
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
