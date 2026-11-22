<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<?= $this->include('waterworks/_nav'); ?>
<div class="container-fluid px-3 px-md-4 py-3">
    <h1 class="h3 mb-3">Billing and ledger</h1>
    <form method="get" class="row g-2 mb-4">
        <div class="col-sm-6 col-lg-4"><label class="visually-hidden" for="account_number">Consumer account</label><input class="form-control" id="account_number" name="account_number" value="<?= esc($customer['account_number'] ?? ($_GET['account_number'] ?? '')); ?>" placeholder="Consumer account number" required></div>
        <div class="col-auto"><button class="btn btn-outline-primary">Open ledger</button></div>
    </form>
    <?php if ($customer !== null): ?>
        <div class="d-flex justify-content-between flex-wrap gap-2 border-top pt-3">
            <div><h2 class="h5 mb-1"><?= esc($customer['last_name'] . ', ' . $customer['first_name'] . ' ' . ($customer['middle_name'] ?? '')); ?></h2><div class="small text-secondary"><?= esc($customer['account_number'] . ' · ' . $customer['barangay'] . ' · ' . ($customer['area'] ?: 'Area not assigned')); ?></div></div>
            <div class="text-end"><div class="small text-secondary">Latest balance</div><div class="h4">₱<?= number_format((float) ($customer['transactions'][0]['balance'] ?? 0), 2); ?></div></div>
        </div>
        <section class="border-top pt-3 mt-3 mb-4">
            <h2 class="h5">Post meter reading</h2>
            <form method="post" action="<?= base_url('waterworks/ledger/readings/preview'); ?>" class="row g-2">
                <?= csrf_field(); ?><input type="hidden" name="account_number" value="<?= esc($customer['account_number']); ?>">
                <div class="col-md-3"><label class="form-label" for="period_covered">Period covered</label><input class="form-control" id="period_covered" name="period_covered" value="<?= esc($input['period_covered'] ?? old('period_covered', $suggestedPeriod)); ?>" required></div>
                <div class="col-md-3"><label class="form-label" for="reading_date">Reading date</label><input class="form-control" type="date" id="reading_date" name="reading_date" value="<?= esc($input['reading_date'] ?? old('reading_date', date('Y-m-d'))); ?>" max="<?= date('Y-m-d'); ?>" required></div>
                <div class="col-md-3"><label class="form-label" for="reading_meter">Current meter reading</label><input class="form-control" type="number" step="0.001" min="0" id="reading_meter" name="reading_meter" value="<?= esc($input['reading_meter'] ?? old('reading_meter', '')); ?>" required></div>
                <div class="col-md-3 align-self-end"><button class="btn btn-primary" type="submit">Preview bill</button></div>
            </form>
        </section>
        <?php if ($preview !== null): ?>
            <div class="modal fade app-form-modal" id="billPreviewModal" tabindex="-1" aria-labelledby="billPreviewTitle" aria-hidden="true" data-open-on-load="<?= ! empty($showPreviewModal) ? 'true' : 'false'; ?>">
                <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg modal-fullscreen-sm-down"><div class="modal-content">
                    <div class="modal-header"><h2 class="modal-title fs-5" id="billPreviewTitle">Bill preview · <?= esc($preview['period']); ?></h2><button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button></div>
                    <div class="modal-body"><div class="table-responsive"><table class="table table-sm"><tbody>
                        <tr><th>Previous reading</th><td><?= number_format((float) $preview['previous_reading'], 3); ?></td><th>Consumption</th><td><?= number_format((float) $preview['consumption'], 3); ?></td></tr>
                        <tr><th>Water charge</th><td>₱<?= number_format((float) $preview['amount'], 2); ?></td><th>Overdue surcharge</th><td>₱<?= number_format((float) $preview['surcharge'], 2); ?></td></tr>
                        <tr><th>Previous balance</th><td>₱<?= number_format((float) $preview['previous_balance'], 2); ?></td><th>Total due</th><td class="fw-semibold">₱<?= number_format((float) $preview['total'], 2); ?></td></tr>
                    </tbody></table></div></div>
                    <div class="modal-footer"><button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Close</button><form method="post" action="<?= base_url('waterworks/ledger/readings'); ?>"><?= csrf_field(); ?><input type="hidden" name="account_number" value="<?= esc($customer['account_number']); ?>"><input type="hidden" name="period_covered" value="<?= esc($preview['period']); ?>"><input type="hidden" name="reading_date" value="<?= esc($input['reading_date']); ?>"><input type="hidden" name="reading_meter" value="<?= esc($input['reading_meter']); ?>"><button class="btn btn-primary" type="submit">Post bill</button></form></div>
                </div></div>
            </div>
        <?php endif; ?>
        <div class="table-responsive"><table class="table table-hover align-middle"><thead><tr><th>Period</th><th>Read date</th><th>Reading</th><th>Use</th><th>Bill</th><th>Surcharge</th><th>Payment</th><th>Balance</th><th>Receipt</th></tr></thead><tbody>
        <?php foreach ($customer['transactions'] as $t): ?><tr><td><?= esc($t['period_covered']); ?></td><td><?= esc($t['reading_date']); ?></td><td><?= number_format((float) $t['reading_meter'], 3); ?></td><td><?= number_format((float) $t['reading_consumption'], 3); ?></td><td>₱<?= number_format((float) ($t['billing_amount'] ?? 0), 2); ?></td><td>₱<?= number_format((float) ($t['billing_surcharge'] ?? 0), 2); ?></td><td><?php if ((float) $t['balance'] > 0): ?><form class="d-flex flex-wrap gap-1" method="post" action="<?= base_url('waterworks/payments/' . $t['id']); ?>"><?= csrf_field(); ?><input class="form-control form-control-sm" name="or_no" placeholder="Receipt no." required style="max-width:120px"><input class="form-control form-control-sm" name="payment_amount" type="number" min="0.01" step="0.01" max="<?= esc($t['balance']); ?>" placeholder="Amount" required style="max-width:110px"><input class="form-control form-control-sm" name="payment_date" type="date" max="<?= date('Y-m-d'); ?>" required style="max-width:145px"><button class="btn btn-sm btn-outline-primary">Pay</button></form><?php else: ?>₱<?= number_format((float) ($t['payment_amount'] ?? 0), 2); ?><?php endif; ?></td><td>₱<?= number_format((float) $t['balance'], 2); ?></td><td><?= esc($t['payment_or_no'] ?? '—'); ?></td></tr><?php endforeach; ?>
        <?php if ($customer['transactions'] === []): ?><tr><td colspan="9" class="text-secondary">No billing transactions recorded.</td></tr><?php endif; ?>
        </tbody></table></div>
    <?php endif; ?>
</div>
<?= $this->endSection(); ?>
