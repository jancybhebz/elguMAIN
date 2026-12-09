<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">Waterworks Operations</div>
            <h1 class="app-header__title">Billing and ledger</h1>
        </div>
        <div class="app-header__actions">
            <?php if (in_array('billing.manage', $waterworksPermissions ?? [], true)): ?>
                <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#generateBatchModal">
                    <i data-feather="layers" aria-hidden="true"></i>
                    <span>Generate batch billing</span>
                </button>
            <?php endif; ?>
        </div>
    </header>

    <?= $this->include('waterworks/_nav'); ?>

    <section class="app-card">
        <div class="app-card__header">
            <h2 class="app-card__title">Generated bill batches</h2>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle data-table" id="billingBatchesTable">
                <thead>
                    <tr>
                        <th>Batch</th>
                        <th>Cycle</th>
                        <th>Barangay</th>
                        <th>Area</th>
                        <th>Bills</th>
                        <th>Skipped</th>
                        <th>Created</th>
                        <th class="text-end actions-column">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach (($batches ?? []) as $batch): ?>
                        <tr>
                            <td class="fw-semibold"><?= (int) $batch['id']; ?></td>
                            <td><?= esc($batch['cycle_from'] . ' to ' . $batch['cycle_to']); ?></td>
                            <td><?= esc($batch['barangay']); ?></td>
                            <td><?= esc($batch['area']); ?></td>
                            <td><?= (int) $batch['generated_count']; ?></td>
                            <td>
                                <?php if ((int) $batch['skipped_count'] > 0): ?>
                                    <button class="btn btn-sm btn-outline-warning skipped-batch-accounts" type="button" data-batch-id="<?= (int) $batch['id']; ?>" data-bs-toggle="modal" data-bs-target="#skippedAccountsModal">
                                        <i data-feather="alert-circle" aria-hidden="true"></i>
                                        <span><?= (int) $batch['skipped_count']; ?> skipped</span>
                                    </button>
                                <?php else: ?>
                                    0
                                <?php endif; ?>
                            </td>
                            <td class="text-secondary small"><?= esc($batch['created_at']); ?></td>
                            <td class="text-end text-nowrap">
                                <?php if ((int) $batch['generated_count'] > 0): ?>
                                    <div class="d-inline-flex gap-1 justify-content-end">
                                        <a class="btn btn-sm btn-outline-secondary" href="<?= base_url('waterworks/billing-batches/' . (int) $batch['id'] . '/print'); ?>" target="_blank" rel="noopener" title="Print batch bills" aria-label="Print bills for batch <?= (int) $batch['id']; ?>">
                                            <i data-feather="printer" aria-hidden="true"></i>
                                            <span>Print</span>
                                        </a>
                                        <?php if (in_array('billing.manage', $waterworksPermissions ?? [], true)): ?>
                                            <button class="btn btn-sm btn-outline-primary insert-batch-reading" type="button" data-batch-id="<?= (int) $batch['id']; ?>" data-bs-toggle="modal" data-bs-target="#batchReadingModal">
                                                <i data-feather="edit-3" aria-hidden="true"></i>
                                                <span>Insert reading</span>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                <?php else: ?>
                                    <span class="text-secondary">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php if (($batches ?? []) === []): ?>
            <div class="app-card__footer"><span class="small text-secondary">No billing batches generated.</span></div>
        <?php endif; ?>
    </section>

    <form method="get" class="app-filter-bar">
        <div class="flex-grow-1" style="max-width:380px">
            <label class="visually-hidden" for="account_number">Consumer account</label>
            <input class="form-control" id="account_number" name="account_number" value="<?= esc($customer['account_number'] ?? ($_GET['account_number'] ?? '')); ?>" placeholder="Consumer account number" required>
        </div>
        <button class="btn btn-outline-primary" type="submit">
            <i data-feather="folder" aria-hidden="true"></i>
            <span>Open ledger</span>
        </button>
    </form>

    <?php if ($customer !== null): ?>
        <section class="app-card">
            <div class="app-card__header">
                <div>
                    <h2 class="app-card__title"><?= esc($customer['last_name'] . ', ' . $customer['first_name'] . ' ' . ($customer['middle_name'] ?? '')); ?></h2>
                    <p class="app-card__subtitle"><?= esc($customer['account_number'] . ' · ' . $customer['barangay'] . ' · ' . ($customer['area'] ?: 'Area not assigned')); ?></p>
                </div>
                <div class="text-end">
                    <div class="small text-secondary">Latest balance</div>
                    <div class="h4 mb-0 fw-bold">₱<?= number_format((float) ($customer['transactions'][0]['balance'] ?? 0), 2); ?></div>
                </div>
            </div>
            <div class="app-card__body border-bottom">
                <h3 class="h6 mb-3">Post meter reading</h3>
                <form method="post" action="<?= base_url('waterworks/ledger/readings/preview'); ?>" class="row g-2 align-items-end">
                    <?= csrf_field(); ?>
                    <input type="hidden" name="account_number" value="<?= esc($customer['account_number']); ?>">
                    <div class="col-md-3">
                        <label class="form-label" for="period_covered">Period covered</label>
                        <input class="form-control" id="period_covered" name="period_covered" value="<?= esc($input['period_covered'] ?? old('period_covered', $suggestedPeriod)); ?>" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="reading_date">Reading date</label>
                        <input class="form-control" type="date" id="reading_date" name="reading_date" value="<?= esc($input['reading_date'] ?? old('reading_date', date('Y-m-d'))); ?>" max="<?= date('Y-m-d'); ?>" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label" for="reading_meter">Current meter reading</label>
                        <input class="form-control" type="number" step="0.001" min="0" id="reading_meter" name="reading_meter" value="<?= esc($input['reading_meter'] ?? old('reading_meter', '')); ?>" required>
                    </div>
                    <div class="col-md-3">
                        <button class="btn btn-primary" type="submit">
                            <i data-feather="eye" aria-hidden="true"></i>
                            <span>Preview bill</span>
                        </button>
                    </div>
                </form>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle">
                    <thead>
                        <tr>
                            <th>Billing no.</th>
                            <th>Period</th>
                            <th>Read date</th>
                            <th>Reading</th>
                            <th>Use</th>
                            <th>Bill</th>
                            <th>Surcharge</th>
                            <th>Payment</th>
                            <th>Balance</th>
                            <th>Receipt</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($customer['transactions'] as $t): ?>
                            <tr>
                                <td class="text-nowrap">
                                    <a class="btn btn-sm btn-outline-secondary me-1" href="<?= base_url('waterworks/bills/' . (int) $t['id'] . '/print'); ?>" title="Print bill" aria-label="Print bill <?= esc($t['billing_number'] ?? ''); ?>">
                                        <i data-feather="printer" aria-hidden="true"></i>
                                    </a>
                                    <span class="fw-semibold"><?= esc($t['billing_number'] ?? '—'); ?></span>
                                </td>
                                <td><?= esc($t['period_covered']); ?></td>
                                <td><?= esc($t['reading_date']); ?></td>
                                <td><?= number_format((float) $t['reading_meter'], 3); ?></td>
                                <td><?= number_format((float) $t['reading_consumption'], 3); ?></td>
                                <td>₱<?= number_format((float) ($t['billing_amount'] ?? 0), 2); ?></td>
                                <td>₱<?= number_format((float) ($t['billing_surcharge'] ?? 0), 2); ?></td>
                                <td>
                                    <?php if ((float) $t['balance'] > 0): ?>
                                        <form class="d-flex flex-wrap gap-1" method="post" action="<?= base_url('waterworks/payments/' . $t['id']); ?>">
                                            <?= csrf_field(); ?>
                                            <input class="form-control form-control-sm" name="or_no" placeholder="Receipt no." required style="max-width:120px">
                                            <input class="form-control form-control-sm" name="payment_amount" type="number" min="0.01" step="0.01" max="<?= esc($t['balance']); ?>" placeholder="Amount" required style="max-width:110px">
                                            <input class="form-control form-control-sm" name="payment_date" type="date" max="<?= date('Y-m-d'); ?>" required style="max-width:145px">
                                            <button class="btn btn-sm btn-outline-primary" type="submit">
                                                <i data-feather="dollar-sign" aria-hidden="true"></i>
                                                <span>Pay</span>
                                            </button>
                                        </form>
                                    <?php else: ?>
                                        ₱<?= number_format((float) ($t['payment_amount'] ?? 0), 2); ?>
                                    <?php endif; ?>
                                </td>
                                <td class="fw-semibold">₱<?= number_format((float) $t['balance'], 2); ?></td>
                                <td><?= esc($t['payment_or_no'] ?? '—'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                        <?php if ($customer['transactions'] === []): ?>
                            <tr><td colspan="10" class="text-secondary">No billing transactions recorded.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>

        <?php if ($preview !== null): ?>
            <div class="modal fade app-form-modal" id="billPreviewModal" tabindex="-1" aria-labelledby="billPreviewTitle" aria-hidden="true" data-open-on-load="<?= ! empty($showPreviewModal) ? 'true' : 'false'; ?>">
                <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg modal-fullscreen-sm-down">
                    <div class="modal-content">
                        <div class="modal-header">
                            <div>
                                <div class="app-eyebrow">Meter Reading Preview</div>
                                <h2 class="modal-title fs-5" id="billPreviewTitle">Bill preview · <?= esc($preview['period']); ?></h2>
                            </div>
                            <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
                        </div>
                        <div class="modal-body">
                            <div class="table-responsive">
                                <table class="table table-sm align-middle">
                                    <tbody>
                                        <tr><th>Previous reading</th><td><?= number_format((float) $preview['previous_reading'], 3); ?></td><th>Consumption</th><td><?= number_format((float) $preview['consumption'], 3); ?></td></tr>
                                        <tr><th>Water charge</th><td>₱<?= number_format((float) $preview['amount'], 2); ?></td><th>Overdue surcharge</th><td>₱<?= number_format((float) $preview['surcharge'], 2); ?></td></tr>
                                        <tr><th>Previous balance</th><td>₱<?= number_format((float) $preview['previous_balance'], 2); ?></td><th>Total due</th><td class="fw-semibold">₱<?= number_format((float) $preview['total'], 2); ?></td></tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Close</button>
                            <form method="post" action="<?= base_url('waterworks/ledger/readings'); ?>">
                                <?= csrf_field(); ?>
                                <input type="hidden" name="account_number" value="<?= esc($customer['account_number']); ?>">
                                <input type="hidden" name="period_covered" value="<?= esc($preview['period']); ?>">
                                <input type="hidden" name="reading_date" value="<?= esc($input['reading_date']); ?>">
                                <input type="hidden" name="reading_meter" value="<?= esc($input['reading_meter']); ?>">
                                <button class="btn btn-primary" type="submit">
                                    <i data-feather="check-circle" aria-hidden="true"></i>
                                    <span>Post bill</span>
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>

<?php if (in_array('billing.manage', $waterworksPermissions ?? [], true)): ?>
<div class="modal fade app-form-modal" id="generateBatchModal" tabindex="-1" aria-labelledby="generateBatchTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <div class="app-eyebrow">Batch Billing</div>
                    <h2 class="modal-title fs-5" id="generateBatchTitle">Generate batch billing</h2>
                </div>
                <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="post" action="<?= base_url('waterworks/billing-batches'); ?>">
                <?= csrf_field(); ?>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-6"><label class="form-label" for="batch_cycle_from">Cycle from</label><input class="form-control" type="date" id="batch_cycle_from" name="cycle_from" max="<?= date('Y-m-d'); ?>" required></div>
                        <div class="col-12 col-md-6"><label class="form-label" for="batch_cycle_to">Cycle to</label><input class="form-control" type="date" id="batch_cycle_to" name="cycle_to" max="<?= date('Y-m-d'); ?>" required></div>
                        <div class="col-12 col-md-6"><label class="form-label" for="batch_barangay_id">Barangay</label><select class="form-select" id="batch_barangay_id" name="barangay_id"><option value="0">All barangays</option><?php foreach (($barangays ?? []) as $barangay): ?><option value="<?= (int) $barangay['id']; ?>"><?= esc($barangay['name']); ?></option><?php endforeach; ?></select></div>
                        <div class="col-12 col-md-6"><label class="form-label" for="batch_area_id">Area</label><select class="form-select" id="batch_area_id" name="area_id"><option value="0">All areas</option><?php foreach (($areas ?? []) as $area): ?><option value="<?= (int) $area['id']; ?>" data-barangay="<?= (int) $area['barangay_id']; ?>"><?= esc($area['barangay'] . ' · ' . $area['name']); ?></option><?php endforeach; ?></select></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-primary" type="submit">
                        <i data-feather="layers" aria-hidden="true"></i>
                        <span>Generate bills</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade app-form-modal" id="batchReadingModal" tabindex="-1" aria-labelledby="batchReadingTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-md modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <div class="app-eyebrow">Batch Reading Update</div>
                    <h2 class="modal-title fs-5" id="batchReadingTitle">Insert actual reading</h2>
                </div>
                <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="post" id="batchReadingForm">
                <?= csrf_field(); ?>
                <input type="hidden" name="account_number" id="batch_reading_account">
                <div class="modal-body">
                    <div class="mb-3"><label class="form-label" for="batch_account_search">Search account number</label><input class="form-control" id="batch_account_search" autocomplete="off" placeholder="Enter account number"></div>
                    <div class="mb-3"><label class="form-label" for="batch_account_results">Matching batch accounts</label><select class="form-select" id="batch_account_results" size="4" required><option value="">Type an account number to search</option></select></div>
                    <div class="small text-secondary mb-3" id="batch_account_summary"></div>
                    <div><label class="form-label" for="batch_actual_reading">Actual meter reading</label><input class="form-control" type="number" step="0.001" min="0" id="batch_actual_reading" name="reading_meter" required></div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-primary" type="submit">
                        <i data-feather="save" aria-hidden="true"></i>
                        <span>Save reading</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade app-form-modal" id="skippedAccountsModal" tabindex="-1" aria-labelledby="skippedAccountsTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <div class="app-eyebrow">Batch Diagnostics</div>
                    <h2 class="modal-title fs-5" id="skippedAccountsTitle">Skipped accounts</h2>
                </div>
                <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="table-responsive">
                    <table class="table table-sm align-middle">
                        <thead><tr><th>Account</th><th>Consumer</th><th>Reason</th></tr></thead>
                        <tbody id="skippedAccountsBody"><tr><td colspan="3" class="text-secondary">Choose a batch to load skipped accounts.</td></tr></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer"><button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Close</button></div>
        </div>
    </div>
</div>
<script <?= csp_script_nonce(); ?>>
(() => {
    const barangay = document.getElementById('batch_barangay_id');
    const area = document.getElementById('batch_area_id');
    const to = document.getElementById('batch_cycle_to');
    const from = document.getElementById('batch_cycle_from');
    const search = document.getElementById('batch_account_search');
    const results = document.getElementById('batch_account_results');
    const form = document.getElementById('batchReadingForm');
    if (!barangay || !area || !search || !form) return;
    const filterAreas = () => {
        const selectedBarangay = barangay.value;
        [...area.options].forEach(option => {
            if (option.value === '0') { option.hidden = false; return; }
            option.hidden = selectedBarangay !== '0' && option.dataset.barangay !== selectedBarangay;
        });
        if (area.selectedOptions[0]?.hidden) area.value = '0';
    };
    barangay.addEventListener('change', filterAreas);
    from.addEventListener('change', () => { to.min = from.value; if (to.value && to.value < from.value) to.value = from.value; });
    let batchId = 0, timer;
    document.querySelectorAll('.insert-batch-reading').forEach(button => button.addEventListener('click', () => {
        batchId = button.dataset.batchId;
        form.action = '<?= base_url('waterworks/billing-batches'); ?>/' + batchId + '/readings';
        search.value = ''; results.innerHTML = '<option value="">Type an account number to search</option>';
        document.getElementById('batch_reading_account').value = '';
        document.getElementById('batch_account_summary').textContent = '';
        document.getElementById('batch_actual_reading').value = '';
    }));
    document.querySelectorAll('.skipped-batch-accounts').forEach(button => button.addEventListener('click', async () => {
        const body = document.getElementById('skippedAccountsBody');
        body.innerHTML = '<tr><td colspan="3" class="text-secondary">Loading…</td></tr>';
        try {
            const response = await fetch('<?= base_url('waterworks/billing-batches'); ?>/' + button.dataset.batchId + '/skipped', {headers: {'X-Requested-With': 'XMLHttpRequest'}});
            const data = await response.json();
            body.innerHTML = '';
            data.results.forEach(item => {
                const row = document.createElement('tr');
                const name = [item.last_name, item.first_name, item.middle_name].filter(Boolean).join(', ');
                [item.account_number, name, item.note || 'Skipped'].forEach(value => { const cell = document.createElement('td'); cell.textContent = value; row.appendChild(cell); });
                body.appendChild(row);
            });
            if (!data.results.length) body.innerHTML = '<tr><td colspan="3" class="text-secondary">No skipped accounts.</td></tr>';
        } catch (error) { body.innerHTML = '<tr><td colspan="3" class="text-danger">Could not load skipped accounts.</td></tr>'; }
    }));
    search.addEventListener('input', () => {
        clearTimeout(timer);
        const query = search.value.trim();
        if (query.length < 2) { results.innerHTML = '<option value="">Enter at least 2 characters</option>'; return; }
        timer = setTimeout(async () => {
            results.innerHTML = '<option value="">Searching…</option>';
            try {
                const response = await fetch('<?= base_url('waterworks/billing-batches'); ?>/' + batchId + '/accounts?q=' + encodeURIComponent(query), {headers: {'X-Requested-With': 'XMLHttpRequest'}});
                const data = await response.json();
                results.innerHTML = '';
                data.results.forEach(item => {
                    const option = document.createElement('option');
                    option.value = item.account_number;
                    option.textContent = item.account_number + ' · ' + [item.last_name, item.first_name, item.middle_name].filter(Boolean).join(', ') + ' · Bill ' + item.billing_number;
                    option.dataset.previous = item.previous_reading;
                    option.dataset.meter = item.reading_meter;
                    option.dataset.number = item.billing_number;
                    results.appendChild(option);
                });
                if (!data.results.length) results.innerHTML = '<option value="">No account found in this batch</option>';
            } catch (error) { results.innerHTML = '<option value="">Account search failed</option>'; }
        }, 250);
    });
    results.addEventListener('change', () => {
        const option = results.selectedOptions[0];
        if (!option?.value) return;
        document.getElementById('batch_reading_account').value = option.value;
        document.getElementById('batch_actual_reading').min = (parseFloat(option.dataset.previous || '0') + 0.001).toFixed(3);
        document.getElementById('batch_account_summary').textContent = 'Billing no. ' + option.dataset.number + ' · Provisional reading ' + option.dataset.meter + ' · Previous reading ' + option.dataset.previous;
    });
    form.addEventListener('submit', event => { if (!document.getElementById('batch_reading_account').value) { event.preventDefault(); search.focus(); } });
})();
</script>
<?php endif; ?>
<?= $this->endSection(); ?>
