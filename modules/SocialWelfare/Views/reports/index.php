<?php $this->extend('layouts/main'); ?>

<?= $this->section('content'); ?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">COA &amp; DSWD Compliance</div>
            <h1 class="app-header__title">Reports, Payroll &amp; Liquidation</h1>
        </div>
        <div class="app-header__actions">
            <a class="btn btn-outline-success" href="<?= base_url('social-welfare/reports/demographics.xlsx'); ?>">
                <i data-feather="download" aria-hidden="true"></i>
                <span>Export Demographics (XLSX)</span>
            </a>
        </div>
    </header>

    <div class="row g-4 mb-4">
        <div class="col-lg-6">
            <div class="card shadow-sm h-100">
                <div class="card-header"><h5 class="card-title mb-0">Cash Assistance Payroll / Masterlist (COA Annex 14)</h5></div>
                <form method="get" action="<?= base_url('social-welfare/reports/payroll'); ?>" target="_blank" class="card-body row g-3">
                    <div class="col-md-6"><label class="form-label small">From Date</label><input type="date" name="from" class="form-control"></div>
                    <div class="col-md-6"><label class="form-label small">To Date</label><input type="date" name="to" class="form-control"></div>
                    <div class="col-md-8">
                        <label class="form-label small">Barangay</label>
                        <select name="barangay_id" class="form-select">
                            <option value="">All Barangays</option>
                            <?php foreach ($barangays as $b): ?>
                                <option value="<?= (int) $b['id']; ?>"><?= esc($b['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label small">Format</label>
                        <select name="format" class="form-select">
                            <option value="pdf">PDF (Printable)</option>
                            <option value="xlsx">Excel (.xlsx)</option>
                        </select>
                    </div>
                    <div class="col-12 text-end">
                        <button type="submit" class="btn btn-primary">Generate Payroll</button>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-lg-6">
            <div class="card shadow-sm h-100">
                <div class="card-header"><h5 class="card-title mb-0">Liquidation Report (COA Appendix 44 / BTr)</h5></div>
                <form method="get" action="<?= base_url('social-welfare/reports/liquidation'); ?>" target="_blank" class="card-body row g-3">
                    <div class="col-md-6"><label class="form-label small">Cash Advance DV No.</label><input type="text" name="dv_no" class="form-control" placeholder="e.g. DV-2026-12-001"></div>
                    <div class="col-md-6"><label class="form-label small">Cash Advance Amount (PHP)</label><input type="number" step="0.01" name="cash_advance" class="form-control" value="0.00"></div>
                    <div class="col-md-4"><label class="form-label small">From Date</label><input type="date" name="from" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label small">To Date</label><input type="date" name="to" class="form-control"></div>
                    <div class="col-md-4">
                        <label class="form-label small">Format</label>
                        <select name="format" class="form-select">
                            <option value="pdf">PDF (Printable)</option>
                            <option value="xlsx">Excel (.xlsx)</option>
                        </select>
                    </div>
                    <div class="col-12 text-end">
                        <button type="submit" class="btn btn-dark">Generate Liquidation Report</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="row g-4">
        <div class="col-lg-6">
            <div class="card shadow-sm">
                <div class="card-header"><h5 class="card-title mb-0">Disbursements by Barangay</h5></div>
                <div class="card-body p-0">
                    <table class="table table-sm table-hover mb-0">
                        <thead class="table-light"><tr><th>Barangay</th><th class="text-end">Payouts</th><th class="text-end">Total Disbursed</th></tr></thead>
                        <tbody>
                            <?php foreach ($byBarangay as $row): ?>
                                <tr>
                                    <td><?= esc($row['barangay_name']); ?></td>
                                    <td class="text-end"><?= (int) $row['request_count']; ?></td>
                                    <td class="text-end fw-semibold">₱<?= number_format((float) $row['total_amount'], 2); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-lg-6">
            <div class="card shadow-sm">
                <div class="card-header"><h5 class="card-title mb-0">Vulnerability Sector Breakdown</h5></div>
                <div class="card-body p-0">
                    <table class="table table-sm table-hover mb-0">
                        <thead class="table-light"><tr><th>Sector</th><th class="text-end">Beneficiaries</th><th class="text-end">Total Disbursed</th></tr></thead>
                        <tbody>
                            <?php foreach ($bySector as $row): ?>
                                <tr>
                                    <td><?= esc($row['sector']); ?></td>
                                    <td class="text-end"><?= (int) $row['count']; ?></td>
                                    <td class="text-end fw-semibold">₱<?= number_format((float) $row['total_amount'], 2); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection(); ?>
