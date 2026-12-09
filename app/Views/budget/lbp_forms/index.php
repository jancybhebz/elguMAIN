<?= $this->extend('layouts/main'); ?>

<?= $this->section('content'); ?>
<div class="container-fluid px-0">
    <?= $this->include('budget/partials/_context_bar'); ?>

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <h4 class="mb-0 fw-bold">Local Budget Preparation (LBP) Forms 1–7</h4>
        <div class="d-flex gap-2">
            <a href="<?= base_url('budget/lbp-forms/' . esc($activeForm) . '/pdf'); ?>" target="_blank" class="btn btn-sm btn-danger">Export LBP-<?= esc($activeForm); ?> PDF</a>
            <a href="<?= base_url('budget/lbp-forms/export-excel'); ?>" class="btn btn-sm btn-success">Export All Forms XLSX</a>
        </div>
    </div>

    <ul class="nav nav-pills mb-3">
        <?php foreach (['1', '2', '2A', '3', '3A', '4', '5', '6', '7'] as $code): ?>
            <li class="nav-item">
                <a class="nav-link <?= $activeForm === $code ? 'active' : ''; ?>" href="<?= base_url('budget/lbp-forms?form=' . $code); ?>">LBP <?= $code; ?></a>
            </li>
        <?php endforeach; ?>
    </ul>

    <div class="card border-0 shadow-sm">
        <div class="card-body table-responsive">
            <?php if ($activeForm === '1'): ?>
                <table class="table table-sm">
                    <thead><tr><th>Particulars</th><th>Account Code</th><th class="text-end">Past Year</th><th class="text-end">Proposed</th></tr></thead>
                    <tbody style="font-variant-numeric: tabular-nums;">
                        <?php foreach ($formData['receipts'] ?? [] as $r): ?>
                            <tr><td><?= esc($r['particulars']); ?></td><td><?= esc($r['uacs']); ?></td><td class="text-end">₱<?= number_format((float) $r['past_year'], 2); ?></td><td class="text-end">₱<?= number_format((float) $r['proposed'], 2); ?></td></tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php elseif ($activeForm === '6'): ?>
                <table class="table table-sm">
                    <thead><tr><th>Description</th><th class="text-end">Actual</th><th>Remarks / Legal Basis</th></tr></thead>
                    <tbody style="font-variant-numeric: tabular-nums;">
                        <?php foreach ($formData['rows'] ?? [] as $r): ?>
                            <tr><td><?= esc($r['description']); ?></td><td class="text-end">₱<?= number_format((float) $r['amount'], 2); ?></td><td><?= esc($r['remarks']); ?></td></tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php elseif ($activeForm === '7'): ?>
                <table class="table table-sm">
                    <thead><tr><th>Sector</th><th class="text-end">PS</th><th class="text-end">MOOE</th><th class="text-end">CO</th><th class="text-end">FE</th><th class="text-end">Total</th><th class="text-end">% Share</th></tr></thead>
                    <tbody style="font-variant-numeric: tabular-nums;">
                        <?php foreach ($formData['sectors'] ?? [] as $code => $s): ?>
                            <tr><td><?= esc($code . ' - ' . $s['label']); ?></td><td class="text-end">₱<?= number_format((float) $s['PS'], 2); ?></td><td class="text-end">₱<?= number_format((float) $s['MOOE'], 2); ?></td><td class="text-end">₱<?= number_format((float) $s['CO'], 2); ?></td><td class="text-end">₱<?= number_format((float) $s['FE'], 2); ?></td><td class="text-end fw-bold">₱<?= number_format((float) $s['TOTAL'], 2); ?></td><td class="text-end"><?= number_format((float) $s['pct_share'], 2); ?>%</td></tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php else: ?>
                <p class="text-muted small mb-2">Showing <?= count($formData['rows'] ?? []); ?> record(s) for LBP Form <?= esc($activeForm); ?>. Use Export PDF or XLSX for full formatted columns.</p>
                <table class="table table-sm">
                    <thead><tr><th>Code / Title</th><th class="text-end">Amount</th></tr></thead>
                    <tbody style="font-variant-numeric: tabular-nums;">
                        <?php foreach ($formData['rows'] ?? [] as $r): ?>
                            <tr>
                                <td><?= esc($r['account_title'] ?? $r['position_title'] ?? $r['mfo_description'] ?? $r['creditor'] ?? ''); ?></td>
                                <td class="text-end">₱<?= number_format((float) ($r['budget_year_proposed'] ?? $r['total_ps_cost'] ?? $r['total_amount'] ?? $r['principal_amount'] ?? 0), 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            <?php endif; ?>
        </div>
    </div>
</div>
<?= $this->endSection(); ?>
