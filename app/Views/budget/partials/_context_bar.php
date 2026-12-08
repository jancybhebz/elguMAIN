<?php
$fyId = (int) ($activeFy['id'] ?? 0);
$fyYear = (int) ($activeFy['fiscal_year'] ?? date('Y'));
$incomeClass = $activeFy['income_class'] ?? '4th';
$ntaShare = (float) ($activeFy['nta_share_amount'] ?? 0);
$stage = $activeFy['current_stage'] ?? 'Preparation';
?>
<div class="card border-0 shadow-sm mb-3">
    <div class="card-body py-2 px-3">
        <div class="d-flex flex-nowrap align-items-center justify-content-between gap-2 overflow-auto">
            <div class="d-flex flex-nowrap align-items-center gap-2 flex-shrink-0">
                <span class="fw-semibold text-primary d-inline-flex align-items-center gap-1 text-nowrap">
                    <i data-feather="briefcase" class="feather-sm"></i>
                    <span><?= esc($activeFy['municipality_name'] ?? 'Municipality of Paete'); ?></span>
                </span>
                <span class="badge bg-info text-dark text-nowrap">Class: <?= esc($incomeClass); ?></span>
                <span class="badge bg-light text-dark border text-nowrap" style="font-variant-numeric: tabular-nums;">
                    NTA: ₱<?= number_format($ntaShare, 2); ?>
                </span>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle text-nowrap">
                    Stage: <?= esc($stage); ?>
                </span>
            </div>

            <form method="get" action="<?= current_url(); ?>" class="d-flex flex-nowrap align-items-center gap-2 flex-shrink-0 ms-auto">
                <div class="input-group input-group-sm flex-nowrap" style="width: auto;">
                    <span class="input-group-text">FY</span>
                    <select name="fy" class="form-select form-select-sm" style="width: auto; min-width: 155px; max-width: 210px;" onchange="this.form.submit()">
                        <?php foreach ($fiscalYears as $fyRow): ?>
                            <option value="<?= (int) $fyRow['id']; ?>" <?= (int) $fyRow['id'] === $fyId ? 'selected' : ''; ?>>
                                <?= (int) $fyRow['fiscal_year']; ?> (<?= esc($fyRow['current_stage']); ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="input-group input-group-sm flex-nowrap" style="width: auto;">
                    <span class="input-group-text">Fund</span>
                    <select name="fund" class="form-select form-select-sm" style="width: auto; min-width: 165px; max-width: 210px;" onchange="this.form.submit()">
                        <option value="100" <?= $fundCluster === '100' ? 'selected' : ''; ?>>100 - General Fund</option>
                        <option value="200" <?= $fundCluster === '200' ? 'selected' : ''; ?>>200 - SEF</option>
                        <option value="300" <?= $fundCluster === '300' ? 'selected' : ''; ?>>300 - Trust Fund</option>
                    </select>
                </div>

                <?php if ($stage === 'Preparation'): ?>
                    <a href="<?= base_url('budget/preparation'); ?>" class="btn btn-sm btn-primary d-inline-flex align-items-center gap-1 text-nowrap flex-shrink-0">
                        <i data-feather="edit-3" class="feather-sm"></i><span>Encode Proposals</span>
                    </a>
                <?php elseif ($stage === 'Authorization'): ?>
                    <a href="<?= base_url('budget/authorization'); ?>" class="btn btn-sm btn-warning text-dark d-inline-flex align-items-center gap-1 text-nowrap flex-shrink-0">
                        <i data-feather="check-square" class="feather-sm"></i><span>SB Deliberation</span>
                    </a>
                <?php elseif ($stage === 'Review'): ?>
                    <a href="<?= base_url('budget/review'); ?>" class="btn btn-sm btn-info text-dark d-inline-flex align-items-center gap-1 text-nowrap flex-shrink-0">
                        <i data-feather="clock" class="feather-sm"></i><span>SP 90-Day Review</span>
                    </a>
                <?php elseif ($stage === 'Execution'): ?>
                    <a href="<?= base_url('budget/cafoa'); ?>" class="btn btn-sm btn-success d-inline-flex align-items-center gap-1 text-nowrap flex-shrink-0">
                        <i data-feather="file-plus" class="feather-sm"></i><span>Issue CAFOA</span>
                    </a>
                <?php else: ?>
                    <a href="<?= base_url('budget/accountability'); ?>" class="btn btn-sm btn-dark d-inline-flex align-items-center gap-1 text-nowrap flex-shrink-0">
                        <i data-feather="bar-chart-2" class="feather-sm"></i><span>View SAAODB</span>
                    </a>
                <?php endif; ?>
                <?php
                $guideAnchor = match ($subsegment ?? '') {
                    'preparation', 'authorization', 'review', 'execution', 'cafoa', 'settings' => '#sec-manual',
                    'accountability', 'lbp-forms' => '#sec-features',
                    default => '#sec-overview',
                };
                ?>
                <a href="<?= base_url('budget/info') . $guideAnchor; ?>" class="btn btn-sm btn-outline-secondary d-inline-flex align-items-center gap-1 text-nowrap flex-shrink-0" title="Budget Management General Information &amp; User Guide">
                    <i data-feather="help-circle" class="feather-sm"></i><span>Guide</span>
                </a>
            </form>
        </div>
    </div>
</div>
