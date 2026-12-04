<?php $this->extend('layouts/main'); ?>

<?= $this->section('content'); ?>
<?php
$perms = $swPermissions ?? [];
$summary = $summary ?? [];
$ledger = $ledger ?? [];
$recentRequests = $recentRequests ?? [];
?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">MSWDO / CSWDO Operations</div>
            <h1 class="app-header__title">Social Welfare Assistance Dashboard</h1>
        </div>
        <div class="app-header__actions d-flex flex-wrap gap-2">
            <?php if (in_array('sw.beneficiaries.view', $perms, true)): ?>
                <a class="btn btn-outline-primary" href="<?= base_url('social-welfare/beneficiaries'); ?>">
                    <i data-feather="users" aria-hidden="true"></i>
                    <span>Beneficiaries</span>
                </a>
            <?php endif; ?>
            <?php if (in_array('sw.assistance.view', $perms, true)): ?>
                <a class="btn btn-primary" href="<?= base_url('social-welfare/assistance'); ?>">
                    <i data-feather="file-plus" aria-hidden="true"></i>
                    <span>AICS Assistance</span>
                </a>
            <?php endif; ?>
            <?php if (in_array('sw.cases.view', $perms, true)): ?>
                <a class="btn btn-outline-secondary" href="<?= base_url('social-welfare/cases'); ?>">
                    <i data-feather="shield" aria-hidden="true"></i>
                    <span>Cases</span>
                </a>
            <?php endif; ?>
            <?php if (in_array('sw.reports.view', $perms, true)): ?>
                <a class="btn btn-outline-dark" href="<?= base_url('social-welfare/reports'); ?>">
                    <i data-feather="printer" aria-hidden="true"></i>
                    <span>LGU Reports</span>
                </a>
            <?php endif; ?>
        </div>
    </header>

    <div class="row row-cols-1 row-cols-sm-2 row-cols-xl-5 g-3 mb-4">
        <div class="col">
            <div class="app-stat-card">
                <div class="app-stat-card__icon app-stat-card__icon--info"><i data-feather="users"></i></div>
                <div>
                    <div class="app-stat-card__label">Registered Beneficiaries</div>
                    <div class="app-stat-card__value"><?= number_format((int) ($summary['total_beneficiaries'] ?? 0)); ?></div>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="app-stat-card">
                <div class="app-stat-card__icon app-stat-card__icon--warning"><i data-feather="clock"></i></div>
                <div>
                    <div class="app-stat-card__label">Pending Intake / Assessment</div>
                    <div class="app-stat-card__value"><?= number_format((int) ($summary['pending_requests'] ?? 0)); ?></div>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="app-stat-card">
                <div class="app-stat-card__icon app-stat-card__icon--info"><i data-feather="check-square"></i></div>
                <div>
                    <div class="app-stat-card__label">Obligated (Approved)</div>
                    <div class="app-stat-card__value">₱<?= number_format((float) ($summary['obligated_total'] ?? 0), 2); ?></div>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="app-stat-card">
                <div class="app-stat-card__icon app-stat-card__icon--success"><i data-feather="dollar-sign"></i></div>
                <div>
                    <div class="app-stat-card__label">Disbursed (YTD)</div>
                    <div class="app-stat-card__value">₱<?= number_format((float) ($summary['disbursed_total'] ?? 0), 2); ?></div>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="app-stat-card">
                <div class="app-stat-card__icon app-stat-card__icon--danger"><i data-feather="alert-triangle"></i></div>
                <div>
                    <div class="app-stat-card__label">High-Risk Active Cases</div>
                    <div class="app-stat-card__value"><?= number_format((int) ($summary['active_high_risk_cases'] ?? 0)); ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-5">
            <div class="card shadow-sm h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Fund Utilization Ledger (<?= date('Y'); ?>)</h5>
                    <span class="badge bg-primary"><?= esc((string) ($summary['utilization_pct'] ?? 0)); ?>% Utilized</span>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Fund Source</th>
                                    <th class="text-end">Allocated</th>
                                    <th class="text-end">Obligated</th>
                                    <th class="text-end">Disbursed</th>
                                    <th class="text-end">Available</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($ledger === []): ?>
                                    <tr><td colspan="5" class="text-center text-muted py-4">No fund allocations configured for <?= date('Y'); ?>.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($ledger as $row): ?>
                                        <tr>
                                            <td class="fw-semibold"><?= esc($row['fund_source']); ?></td>
                                            <td class="text-end">₱<?= number_format($row['allocated_amount'], 2); ?></td>
                                            <td class="text-end text-warning">₱<?= number_format($row['obligated_amount'], 2); ?></td>
                                            <td class="text-end text-success">₱<?= number_format($row['disbursed_amount'], 2); ?></td>
                                            <td class="text-end fw-bold">₱<?= number_format($row['available_balance'], 2); ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="card shadow-sm h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h5 class="card-title mb-0">Recent Assistance Requests</h5>
                    <a href="<?= base_url('social-welfare/assistance'); ?>" class="btn btn-sm btn-outline-primary">View All</a>
                </div>
                <div class="card-body p-0">
                    <div class="table-responsive">
                        <table class="table table-hover mb-0 align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Control No.</th>
                                    <th>Beneficiary</th>
                                    <th>Type</th>
                                    <th class="text-end">Amount</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($recentRequests === []): ?>
                                    <tr><td colspan="5" class="text-center text-muted py-4">No assistance requests recorded yet.</td></tr>
                                <?php else: ?>
                                    <?php foreach ($recentRequests as $r): ?>
                                        <?php
                                        $badge = match ($r['status']) {
                                            'Disbursed' => 'success',
                                            'Approved' => 'primary',
                                            'Assessed', 'Intake' => 'warning',
                                            'Rejected' => 'danger',
                                            default => 'secondary',
                                        };
                                        ?>
                                        <tr>
                                            <td class="fw-semibold"><?= esc($r['control_no']); ?></td>
                                            <td><?= esc($r['last_name'] . ', ' . $r['first_name']); ?></td>
                                            <td><?= esc($r['assistance_type']); ?></td>
                                            <td class="text-end">₱<?= number_format((float) ($r['amount_approved'] > 0 ? $r['amount_approved'] : $r['amount_requested']), 2); ?></td>
                                            <td><span class="badge bg-<?= $badge; ?>"><?= esc($r['status']); ?></span></td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection(); ?>
