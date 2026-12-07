<?= $this->extend('layouts/main'); ?>

<?= $this->section('content'); ?>
<div class="container-fluid px-0">
    <?= $this->include('budget/partials/_context_bar'); ?>
    <?= $this->include('budget/partials/_lifecycle_stepper'); ?>

    <?php
    $metrics = $capEval['metrics'] ?? [];
    $totalBudget = (float) ($metrics['total_appropriations'] ?? 0);
    $priorIncome = (float) ($activeFy['prior_year_regular_income'] ?? 0);
    $psRatio = (float) ($metrics['ps_ratio_pct'] ?? 0);
    $psCapPct = (float) ($metrics['ps_cap_pct'] ?? 55);
    $psBuffer = (float) ($metrics['ps_buffer'] ?? 0);
    $waivedPs = (float) ($metrics['waived_ps'] ?? 0);
    $spaTotal = (float) ($metrics['spa_total'] ?? 0);
    $utilPct = $totalReleased > 0 ? round(($totalObligated / $totalReleased) * 100, 1) : 0.0;
    $liqPct = $totalObligated > 0 ? round(($totalDisbursed / $totalObligated) * 100, 1) : 0.0;
    $gauges = $metrics['gauges'] ?? [];
    ?>

    <!-- Zone 3: 4 Executive KPI Cards -->
    <div class="row g-3 mb-3">
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <span class="text-muted small fw-semibold">Total Annual Budget</span>
                        <i data-feather="layers" class="text-primary feather-sm"></i>
                    </div>
                    <h3 class="mt-2 mb-1 fw-bold" style="font-variant-numeric: tabular-nums;">₱<?= number_format($totalBudget, 2); ?></h3>
                    <small class="text-muted" style="font-variant-numeric: tabular-nums;">
                        Prior Regular Income: ₱<?= number_format($priorIncome, 2); ?>
                    </small>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <span class="text-muted small fw-semibold">PS Cap Ratio (Max <?= number_format($psCapPct, 0); ?>%)</span>
                        <i data-feather="users" class="<?= $psRatio <= $psCapPct ? 'text-success' : 'text-danger'; ?> feather-sm"></i>
                    </div>
                    <h3 class="mt-2 mb-1 fw-bold" style="font-variant-numeric: tabular-nums;"><?= number_format($psRatio, 2); ?>%</h3>
                    <small class="<?= $psBuffer >= 0 ? 'text-success' : 'text-danger'; ?>" style="font-variant-numeric: tabular-nums;">
                        Buffer: ₱<?= number_format($psBuffer, 2); ?> (Waived: ₱<?= number_format($waivedPs, 2); ?>)
                    </small>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <span class="text-muted small fw-semibold">
                            <?= ($activeFy['current_stage'] ?? 'Preparation') === 'Execution' ? 'Allotment Obligation %' : 'Dept Submission Progress'; ?>
                        </span>
                        <i data-feather="activity" class="text-info feather-sm"></i>
                    </div>
                    <?php if (($activeFy['current_stage'] ?? 'Preparation') === 'Execution'): ?>
                        <h3 class="mt-2 mb-1 fw-bold" style="font-variant-numeric: tabular-nums;"><?= number_format($utilPct, 1); ?>%</h3>
                        <small class="text-muted" style="font-variant-numeric: tabular-nums;">Obligated ₱<?= number_format($totalObligated, 2); ?> / ₱<?= number_format($totalReleased, 2); ?></small>
                    <?php else: ?>
                        <h3 class="mt-2 mb-1 fw-bold" style="font-variant-numeric: tabular-nums;"><?= $submittedCount; ?> / <?= $totalDepts; ?></h3>
                        <small class="text-muted">Departments submitted to LFC</small>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-start">
                        <span class="text-muted small fw-semibold">
                            <?= ($activeFy['current_stage'] ?? 'Preparation') === 'Execution' ? 'DV Liquidation & Unpaid AP' : 'Mandatory SPA Total'; ?>
                        </span>
                        <i data-feather="shield" class="text-warning feather-sm"></i>
                    </div>
                    <?php if (($activeFy['current_stage'] ?? 'Preparation') === 'Execution'): ?>
                        <h3 class="mt-2 mb-1 fw-bold" style="font-variant-numeric: tabular-nums;"><?= number_format($liqPct, 1); ?>%</h3>
                        <small class="text-muted" style="font-variant-numeric: tabular-nums;">Unpaid AP: ₱<?= number_format($totalUnpaidAp, 2); ?></small>
                    <?php else: ?>
                        <h3 class="mt-2 mb-1 fw-bold" style="font-variant-numeric: tabular-nums;">₱<?= number_format($spaTotal, 2); ?></h3>
                        <small class="text-muted">20% DF, LDRRMF, SC/PWD, LCPC, Brgy Aid</small>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Zone 4: Statutory Compliance Gauges (8 Cols) + Quick LBP & Alerts (4 Cols) -->
    <div class="row g-3 mb-3">
        <div class="col-12 col-xl-8">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-semibold">Statutory Compliance Gauges (RA 7160 / RA 10121 / RA 9710)</h5>
                    <span class="badge <?= ($capEval['passed'] ?? true) ? 'bg-success' : 'bg-danger'; ?>">
                        <?= ($capEval['passed'] ?? true) ? 'All Caps Compliant' : count($capEval['blockers']) . ' Blocker(s)'; ?>
                    </span>
                </div>
                <div class="card-body">
                    <?php foreach ($gauges as $g): ?>
                        <?php
                        $pct = min(100, max(0, (float) ($g['pct'] ?? 0)));
                        $barColor = ! empty($g['passed']) ? 'bg-success' : 'bg-danger';
                        ?>
                        <div class="mb-3 p-2 border rounded bg-light-subtle" role="button" data-bs-toggle="offcanvas" data-bs-target="#gaugeDrawer" data-gauge-label="<?= esc($g['label'], 'attr'); ?>" data-gauge-formula="<?= esc($g['formula'], 'attr'); ?>" data-gauge-actual="₱<?= number_format((float) $g['actual'], 2); ?>" data-gauge-target="₱<?= number_format((float) $g['target'], 2); ?>">
                            <div class="d-flex justify-content-between align-items-center mb-1">
                                <span class="fw-semibold small">
                                    <?= esc($g['label']); ?>
                                    <span class="badge bg-secondary-subtle text-dark ms-1"><?= esc($g['type']); ?> <?= number_format((float) $g['limit_pct'], 0); ?>%</span>
                                </span>
                                <span class="small fw-bold" style="font-variant-numeric: tabular-nums;">
                                    <?= number_format((float) $g['pct'], 2); ?>% (₱<?= number_format((float) $g['actual'], 2); ?>)
                                </span>
                            </div>
                            <div class="progress" style="height: 8px;">
                                <div class="progress-bar <?= $barColor; ?>" style="width: <?= $pct; ?>%;"></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-4">
            <?php if (! empty($capEval['blockers'])): ?>
                <div class="alert alert-danger shadow-sm mb-3">
                    <div class="fw-bold mb-1"><i data-feather="alert-triangle" class="feather-sm me-1"></i>Transmittal Blockers</div>
                    <ul class="mb-0 ps-3 small">
                        <?php foreach ($capEval['blockers'] as $b): ?>
                            <li><?= esc($b); ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            <?php endif; ?>

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white d-flex justify-content-between align-items-center">
                    <h5 class="mb-0 fw-semibold">LBP Forms 1–7</h5>
                    <a href="<?= base_url('budget/lbp-forms/export-excel'); ?>" class="btn btn-sm btn-outline-success">Export All XLSX</a>
                </div>
                <div class="list-group list-group-flush small">
                    <?php foreach ($lbpForms as $lf): ?>
                        <div class="list-group-item d-flex justify-content-between align-items-center py-2">
                            <span class="text-truncate me-2"><?= esc($lf['name']); ?></span>
                            <div class="btn-group btn-group-sm flex-shrink-0">
                                <a href="<?= base_url('budget/lbp-forms?form=' . $lf['code']); ?>" class="btn btn-outline-primary">View</a>
                                <a href="<?= base_url('budget/lbp-forms/' . $lf['code'] . '/pdf'); ?>" target="_blank" class="btn btn-outline-danger">PDF</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Zone 5: Operational Workspace Split (7 Cols + 5 Cols) -->
    <div class="row g-3">
        <div class="col-12 col-xl-7">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white">
                    <h5 class="mb-0 fw-semibold">Departmental Appropriations & Utilization</h5>
                </div>
                <div class="card-body table-responsive">
                    <table class="table table-sm table-hover data-table align-middle">
                        <thead>
                            <tr>
                                <th>Office / UACS</th>
                                <th class="text-end">Adjusted</th>
                                <th class="text-end">Released</th>
                                <th class="text-end">Obligated</th>
                                <th class="text-end">% Util</th>
                            </tr>
                        </thead>
                        <tbody style="font-variant-numeric: tabular-nums;">
                            <?php foreach ($saaodb as $row): ?>
                                <tr>
                                    <td>
                                        <div class="fw-semibold small"><?= esc($row['office_name'] ?? 'LGU'); ?></div>
                                        <small class="text-muted"><?= esc($row['uacs_object_code']); ?> &middot; <?= esc($row['account_title']); ?></small>
                                    </td>
                                    <td class="text-end">₱<?= number_format((float) $row['adjusted_appropriations'], 2); ?></td>
                                    <td class="text-end">₱<?= number_format((float) $row['released_allotments'], 2); ?></td>
                                    <td class="text-end">₱<?= number_format((float) $row['obligations_incurred'], 2); ?></td>
                                    <td class="text-end"><span class="badge bg-primary-subtle text-primary"><?= number_format((float) $row['utilization_pct'], 1); ?>%</span></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-5">
            <div class="card border-0 shadow-sm h-100">
                <div class="card-header bg-white">
                    <ul class="nav nav-tabs card-header-tabs" role="tablist">
                        <li class="nav-item">
                            <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabSignOffs" type="button">Pending Sign-Offs</button>
                        </li>
                        <li class="nav-item">
                            <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabAuditTrail" type="button">Audit Trail</button>
                        </li>
                    </ul>
                </div>
                <div class="card-body tab-content">
                    <div class="tab-pane fade show active" id="tabSignOffs">
                        <?php if ($pendingCafoas === []): ?>
                            <p class="text-muted small mb-0">No pending CAFOA sign-offs for this fiscal year.</p>
                        <?php else: ?>
                            <div class="list-group list-group-flush small">
                                <?php foreach ($pendingCafoas as $pc): ?>
                                    <a href="<?= base_url('budget/cafoa/' . (int) $pc['id']); ?>" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                                        <div>
                                            <div class="fw-semibold"><?= esc($pc['cafoa_no'] ?: $pc['draft_ref_no']); ?> &middot; <?= esc($pc['payee_name']); ?></div>
                                            <small class="text-muted"><?= esc($pc['office_name'] ?? ''); ?> &middot; <?= esc($pc['status']); ?></small>
                                        </div>
                                        <span class="fw-bold" style="font-variant-numeric: tabular-nums;">₱<?= number_format((float) $pc['total_obligated_amount'], 2); ?></span>
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <div class="tab-pane fade" id="tabAuditTrail">
                        <?php if ($auditLogs === []): ?>
                            <p class="text-muted small mb-0">No audit trail entries yet.</p>
                        <?php else: ?>
                            <div class="list-group list-group-flush small" style="max-height: 320px; overflow-y: auto;">
                                <?php foreach ($auditLogs as $log): ?>
                                    <div class="list-group-item px-0 py-2">
                                        <div class="d-flex justify-content-between">
                                            <span class="fw-semibold"><?= esc($log['action']); ?></span>
                                            <small class="text-muted"><?= esc($log['created_at']); ?></small>
                                        </div>
                                        <small class="text-muted"><?= esc($log['entity_type']); ?> #<?= (int) $log['entity_id']; ?> &middot; <?= esc($log['user_role']); ?></small>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Gauge Formula Breakdown Offcanvas Drawer -->
<div class="offcanvas offcanvas-end" tabindex="-1" id="gaugeDrawer" aria-labelledby="gaugeDrawerLabel">
    <div class="offcanvas-header border-bottom">
        <h5 class="offcanvas-title" id="gaugeDrawerLabel">Statutory Formula Breakdown</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
    </div>
    <div class="offcanvas-body">
        <p class="text-muted small mb-1">Rule</p>
        <h6 id="drawerGaugeTitle" class="fw-bold mb-3"></h6>
        <div class="row g-2 mb-3">
            <div class="col-6"><div class="p-2 border rounded"><small class="text-muted d-block">Actual</small><strong id="drawerGaugeActual"></strong></div></div>
            <div class="col-6"><div class="p-2 border rounded"><small class="text-muted d-block">Target / Limit</small><strong id="drawerGaugeTarget"></strong></div></div>
        </div>
        <p class="text-muted small mb-1">Computation Formula</p>
        <div id="drawerGaugeFormula" class="p-2 bg-light border rounded small"></div>
    </div>
</div>

<script <?= csp_script_nonce() ?>>
document.addEventListener('DOMContentLoaded', function () {
    var drawer = document.getElementById('gaugeDrawer');
    if (drawer) {
        drawer.addEventListener('show.bs.offcanvas', function (event) {
            var trigger = event.relatedTarget;
            if (!trigger) return;
            document.getElementById('drawerGaugeTitle').textContent = trigger.getAttribute('data-gauge-label') || '';
            document.getElementById('drawerGaugeActual').textContent = trigger.getAttribute('data-gauge-actual') || '';
            document.getElementById('drawerGaugeTarget').textContent = trigger.getAttribute('data-gauge-target') || '';
            document.getElementById('drawerGaugeFormula').textContent = trigger.getAttribute('data-gauge-formula') || '';
        });
    }
});
</script>
<?= $this->endSection(); ?>
