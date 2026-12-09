<?php
$defaultIncomeClass = $activeFy['income_class'] ?? '4th';
$defaultPriorIncome = (float) ($activeFy['prior_year_regular_income'] ?? 120000000);
$defaultNta         = (float) ($activeFy['nta_share_amount'] ?? 95000000);
$defaultTotalBudget = max($defaultPriorIncome, $defaultNta + 25000000);
?>
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
        <div>
            <h5 class="mb-0 fw-semibold">Live Statutory Cap &amp; PS Ratio Sandbox Calculator</h5>
            <small class="text-muted">Test hypothetical budget figures against RA 7160, RA 10121, and RA 9710 thresholds without modifying live records.</small>
        </div>
        <button type="button" id="btnResetCapCalc" class="btn btn-sm btn-outline-secondary">Reset to Active FY</button>
    </div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-12 col-lg-5">
                <div class="row g-2">
                    <div class="col-12 col-sm-6">
                        <label for="calcIncomeClass" class="form-label small fw-semibold mb-1">LGU Income Class</label>
                        <select id="calcIncomeClass" class="form-select form-select-sm">
                            <option value="1st-3rd" <?= in_array($defaultIncomeClass, ['1st', '2nd', '3rd'], true) ? 'selected' : ''; ?>>1st–3rd Class (45% PS Cap)</option>
                            <option value="4th-6th" <?= ! in_array($defaultIncomeClass, ['1st', '2nd', '3rd'], true) ? 'selected' : ''; ?>>4th–6th Class (55% PS Cap)</option>
                        </select>
                    </div>
                    <div class="col-12 col-sm-6">
                        <label for="calcPriorIncome" class="form-label small fw-semibold mb-1">Prior-Yr Regular Income (₱)</label>
                        <input type="number" id="calcPriorIncome" class="form-control form-control-sm" min="0" step="1000" value="<?= esc((string) $defaultPriorIncome, 'attr'); ?>">
                    </div>
                    <div class="col-12 col-sm-6">
                        <label for="calcNta" class="form-label small fw-semibold mb-1">NTA Share (₱)</label>
                        <input type="number" id="calcNta" class="form-control form-control-sm" min="0" step="1000" value="<?= esc((string) $defaultNta, 'attr'); ?>">
                    </div>
                    <div class="col-12 col-sm-6">
                        <label for="calcTotalBudget" class="form-label small fw-semibold mb-1">Total Annual Budget (₱)</label>
                        <input type="number" id="calcTotalBudget" class="form-control form-control-sm" min="0" step="1000" value="<?= esc((string) $defaultTotalBudget, 'attr'); ?>">
                    </div>
                    <div class="col-12 col-sm-6">
                        <label for="calcTotalPs" class="form-label small fw-semibold mb-1">Total PS Proposed (₱)</label>
                        <input type="number" id="calcTotalPs" class="form-control form-control-sm" min="0" step="1000" value="<?= esc((string) round($defaultPriorIncome * 0.48), 'attr'); ?>">
                    </div>
                    <div class="col-12 col-sm-6">
                        <label for="calcWaivedPs" class="form-label small fw-semibold mb-1">Waived PS Items (₱)</label>
                        <input type="number" id="calcWaivedPs" class="form-control form-control-sm" min="0" step="1000" value="<?= esc((string) round($defaultPriorIncome * 0.04), 'attr'); ?>">
                    </div>
                    <div class="col-12 col-sm-6">
                        <label for="calcDf" class="form-label small fw-semibold mb-1">20% Dev. Fund (₱)</label>
                        <input type="number" id="calcDf" class="form-control form-control-sm" min="0" step="1000" value="<?= esc((string) round($defaultNta * 0.20), 'attr'); ?>">
                    </div>
                    <div class="col-12 col-sm-6">
                        <label for="calcLdrrmf" class="form-label small fw-semibold mb-1">5% LDRRMF (₱)</label>
                        <input type="number" id="calcLdrrmf" class="form-control form-control-sm" min="0" step="1000" value="<?= esc((string) round($defaultTotalBudget * 0.05), 'attr'); ?>">
                    </div>
                    <div class="col-12 col-sm-6">
                        <label for="calcGad" class="form-label small fw-semibold mb-1">5% GAD Attribution (₱)</label>
                        <input type="number" id="calcGad" class="form-control form-control-sm" min="0" step="1000" value="<?= esc((string) round($defaultTotalBudget * 0.05), 'attr'); ?>">
                    </div>
                    <div class="col-12 col-sm-6">
                        <label for="calcScPwd" class="form-label small fw-semibold mb-1">1% SC / PWD (₱)</label>
                        <input type="number" id="calcScPwd" class="form-control form-control-sm" min="0" step="1000" value="<?= esc((string) round($defaultTotalBudget * 0.01), 'attr'); ?>">
                    </div>
                </div>
            </div>

            <div class="col-12 col-lg-7">
                <div class="border rounded p-3 bg-light h-100">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <span class="fw-semibold small">Simulated Compliance Results</span>
                        <span id="calcOverallBadge" class="badge bg-success">All Simulated Checks Passed</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-bordered bg-white mb-2 align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th>Statutory Check</th>
                                    <th class="text-end">Actual</th>
                                    <th class="text-end">Required / Limit</th>
                                    <th class="text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody id="calcResultsBody" class="small" style="font-variant-numeric: tabular-nums;"></tbody>
                        </table>
                    </div>
                    <div class="small text-muted" id="calcLdrrmfSplitNote"></div>
                </div>
            </div>
        </div>
    </div>
</div>
