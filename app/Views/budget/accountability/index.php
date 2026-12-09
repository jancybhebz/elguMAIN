<?= $this->extend('layouts/main'); ?>

<?= $this->section('content'); ?>
<div class="container-fluid px-0">
    <?= $this->include('budget/partials/_context_bar'); ?>
    <?= $this->include('budget/partials/_lifecycle_stepper'); ?>

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <h4 class="mb-0 fw-bold">Budget Accountability & SAAODB</h4>
        <div class="d-flex gap-2">
            <a href="<?= base_url('budget/accountability/saaodb-pdf'); ?>" target="_blank" class="btn btn-sm btn-outline-danger">SAAODB PDF</a>
            <a href="<?= base_url('budget/accountability/saaodb-excel'); ?>" class="btn btn-sm btn-outline-success">SAAODB Excel</a>
            <?php if (($activeFy['current_stage'] ?? '') !== 'Closed'): ?>
                <form method="post" action="<?= base_url('budget/accountability/close-fy'); ?>" data-confirm="Execute Year-End Closing and lock this fiscal year?">
                    <?= csrf_field(); ?>
                    <button type="submit" class="btn btn-sm btn-dark">Execute Year-End Closing</button>
                </form>
            <?php endif; ?>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body table-responsive">
            <table class="table table-sm table-hover data-table align-middle">
                <thead>
                    <tr>
                        <th>AIP / UACS</th>
                        <th class="text-end">Original</th>
                        <th class="text-end">Supp / Realign</th>
                        <th class="text-end">Adjusted</th>
                        <th class="text-end">Released</th>
                        <th class="text-end">Obligated</th>
                        <th class="text-end">Unobligated</th>
                        <th class="text-end">Disbursed</th>
                        <th class="text-end">Unpaid AP</th>
                        <th class="text-end">% Util</th>
                    </tr>
                </thead>
                <tbody style="font-variant-numeric: tabular-nums;">
                    <?php foreach ($saaodb as $r): ?>
                        <tr>
                            <td>
                                <strong><?= esc($r['uacs_object_code']); ?></strong> &middot; <?= esc($r['account_title']); ?><br>
                                <small class="text-muted"><?= esc($r['aip_reference_code'] ?? ''); ?> (<?= esc($r['office_name'] ?? ''); ?>)</small>
                            </td>
                            <td class="text-end">₱<?= number_format((float) $r['original_appropriations'], 2); ?></td>
                            <td class="text-end">₱<?= number_format((float) $r['supplemental_realignment'], 2); ?></td>
                            <td class="text-end">₱<?= number_format((float) $r['adjusted_appropriations'], 2); ?></td>
                            <td class="text-end">₱<?= number_format((float) $r['released_allotments'], 2); ?></td>
                            <td class="text-end">₱<?= number_format((float) $r['obligations_incurred'], 2); ?></td>
                            <td class="text-end">₱<?= number_format((float) $r['unobligated_allotment'], 2); ?></td>
                            <td class="text-end">₱<?= number_format((float) $r['disbursements'], 2); ?></td>
                            <td class="text-end">₱<?= number_format((float) $r['unpaid_obligations'], 2); ?></td>
                            <td class="text-end"><?= number_format((float) $r['utilization_pct'], 1); ?>%</td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection(); ?>
