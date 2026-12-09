<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<?php
$canManageCustomers = in_array('customers.manage', $waterworksPermissions ?? [], true);
$canViewBilling = in_array('billing.view', $waterworksPermissions ?? [], true);
$transactions = $customer['transactions'] ?? [];
$payments = $customer['payments'] ?? [];
$woPayments = $customer['work_order_payments'] ?? [];
$services = $customer['services'] ?? [];
$links = $customer['citizen_links'] ?? [];
$latestBalance = (float) ($transactions[0]['balance'] ?? 0);
$totalPaid = array_reduce($payments, static fn (float $sum, array $p): float => $sum + (float) ($p['payment_amount'] ?? 0), 0.0);
?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">Consumer Account · <?= esc($customer['account_number']); ?></div>
            <h1 class="app-header__title">
                <?= esc($customer['last_name'] === 'NAME REVIEW' ? $customer['first_name'] : $customer['last_name'] . ', ' . $customer['first_name'] . ' ' . ($customer['middle_name'] ?? '')); ?>
                <span class="badge <?= $customer['connection_status'] === 'active' ? 'text-bg-success' : 'text-bg-secondary'; ?> ms-1"><?= esc(ucfirst($customer['connection_status'])); ?></span>
                <?php if ($customer['last_name'] === 'NAME REVIEW'): ?><span class="badge text-bg-warning ms-1">Review name</span><?php endif; ?>
            </h1>
            <p class="app-header__subtitle">
                <?= esc($customer['barangay'] . ' · ' . ($customer['area'] ?: 'Area not assigned')); ?> · <?= esc($customer['contact_number']); ?>
                <?php if (trim((string) $customer['purok']) !== '' && mb_strtolower(trim((string) $customer['purok'])) !== mb_strtolower(trim((string) ($customer['area'] ?? '')))): ?>
                    · Address: <?= esc($customer['purok']); ?>
                <?php endif; ?>
            </p>
        </div>
        <div class="app-header__actions">
            <a class="btn btn-outline-secondary" href="<?= base_url('waterworks/customers'); ?>">
                <i data-feather="arrow-left" aria-hidden="true"></i>
                <span>All accounts</span>
            </a>
            <?php if ($canManageCustomers): ?>
                <button class="btn btn-outline-primary" type="button" data-bs-toggle="modal" data-bs-target="#waterworksCustomerFormModal">
                    <i data-feather="edit-2" aria-hidden="true"></i>
                    <span>Edit account</span>
                </button>
            <?php endif; ?>
            <?php if ($canViewBilling): ?>
                <a class="btn btn-primary" href="<?= base_url('waterworks/ledger?account_number=' . rawurlencode($customer['account_number'])); ?>">
                    <i data-feather="file-text" aria-hidden="true"></i>
                    <span>Billing ledger</span>
                </a>
            <?php endif; ?>
        </div>
    </header>

    <?= $this->include('waterworks/_nav'); ?>

    <div class="row g-3 mb-3">
        <div class="col-6 col-lg-3">
            <div class="app-card h-100">
                <div class="app-card__body">
                    <div class="small text-secondary">Current balance</div>
                    <div class="fs-4 fw-bold <?= $latestBalance > 0 ? 'text-danger' : 'text-success'; ?>">₱<?= number_format($latestBalance, 2); ?></div>
                    <div class="small text-secondary"><?= $transactions !== [] ? 'Last read: ' . esc($transactions[0]['reading_date']) : 'No readings yet'; ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="app-card h-100">
                <div class="app-card__body">
                    <div class="small text-secondary">Connection &amp; meter</div>
                    <div class="fw-semibold"><?= esc($customer['connection_type'] . ' · ' . $customer['purchase_option']); ?></div>
                    <div class="small text-secondary">Meter: <?= esc($customer['meter_number'] ?? '—'); ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="app-card h-100">
                <div class="app-card__body">
                    <div class="small text-secondary">Bills &amp; payments</div>
                    <div class="fw-semibold"><?= count($transactions); ?> bills · <?= count($payments); ?> payments</div>
                    <div class="small text-secondary">Total paid: ₱<?= number_format($totalPaid, 2); ?></div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="app-card h-100">
                <div class="app-card__body">
                    <div class="small text-secondary">Citizen link</div>
                    <?php $primaryLink = $links[0] ?? null; ?>
                    <div class="fw-semibold"><?= $primaryLink ? esc(ucfirst($primaryLink['status'])) : 'Not linked'; ?></div>
                    <div class="small text-secondary text-truncate"><?= $primaryLink ? esc($primaryLink['last_name'] . ', ' . $primaryLink['first_name'] . ' · ' . $primaryLink['cid']) : 'No citizen linked'; ?></div>
                </div>
            </div>
        </div>
    </div>

    <section class="app-card">
        <div class="app-card__header">
            <div>
                <h2 class="app-card__title">Bill history</h2>
                <p class="app-card__subtitle">Meter readings, billed charges, and outstanding balances.</p>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle">
                <thead>
                    <tr>
                        <th>Billing no.</th>
                        <th>Period</th>
                        <th>Read date</th>
                        <th class="text-end">Reading</th>
                        <th class="text-end">Use</th>
                        <th class="text-end">Bill</th>
                        <th class="text-end">Paid</th>
                        <th class="text-end">Balance</th>
                        <th>Status</th>
                        <?php if ($canViewBilling): ?><th class="text-end">Print</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($transactions as $t): $txBal = (float) ($t['balance'] ?? 0); $txPaid = (float) ($t['payment_amount'] ?? 0); ?>
                        <tr>
                            <td class="fw-semibold text-nowrap"><?= esc($t['billing_number'] ?? ('#' . $t['id'])); ?></td>
                            <td><?= esc($t['period_covered']); ?></td>
                            <td class="text-nowrap"><?= esc($t['reading_date']); ?></td>
                            <td class="text-end text-nowrap"><?= number_format((float) $t['reading_meter'], 3); ?><div class="small text-secondary">Prev: <?= number_format((float) $t['previous_reading'], 3); ?></div></td>
                            <td class="text-end text-nowrap"><?= number_format((float) $t['reading_consumption'], 3); ?></td>
                            <td class="text-end text-nowrap">₱<?= number_format((float) ($t['billing_amount'] ?? 0), 2); ?><?php if ((float) ($t['billing_surcharge'] ?? 0) > 0): ?><div class="small text-secondary">+ ₱<?= number_format((float) $t['billing_surcharge'], 2); ?> sur.</div><?php endif; ?></td>
                            <td class="text-end text-nowrap">₱<?= number_format($txPaid, 2); ?></td>
                            <td class="text-end fw-semibold text-nowrap">₱<?= number_format($txBal, 2); ?></td>
                            <td>
                                <?php if ($txBal <= 0): ?>
                                    <span class="badge text-bg-success">Paid</span>
                                <?php elseif ($txPaid > 0): ?>
                                    <span class="badge text-bg-warning">Partial</span>
                                <?php else: ?>
                                    <span class="badge text-bg-danger">Unpaid</span>
                                <?php endif; ?>
                            </td>
                            <?php if ($canViewBilling): ?>
                                <td class="text-end text-nowrap">
                                    <a class="btn btn-sm btn-outline-secondary" href="<?= base_url('waterworks/bills/' . (int) $t['id'] . '/print'); ?>" target="_blank" rel="noopener" title="Print bill">
                                        <i data-feather="printer" aria-hidden="true"></i>
                                    </a>
                                </td>
                            <?php endif; ?>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($transactions === []): ?>
                        <tr><td colspan="<?= $canViewBilling ? 10 : 9; ?>" class="text-secondary">No bill history recorded.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="app-card">
        <div class="app-card__header">
            <div>
                <h2 class="app-card__title">Payment history</h2>
                <p class="app-card__subtitle">Official receipts recorded against water bills<?= $woPayments !== [] ? ' and work orders' : ''; ?>.</p>
            </div>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle">
                <thead>
                    <tr>
                        <th>OR no.</th>
                        <th>Payment date</th>
                        <th>Billing no.</th>
                        <th>Period covered</th>
                        <th class="text-end">Amount paid</th>
                        <th class="text-end">Remaining balance</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($payments as $p): ?>
                        <tr>
                            <td class="fw-semibold text-nowrap"><?= esc($p['or_no']); ?></td>
                            <td class="text-nowrap"><?= esc($p['payment_date'] ?? '—'); ?></td>
                            <td class="text-nowrap"><?= esc($p['billing_number'] ?? ('#' . $p['transaction_id'])); ?></td>
                            <td><?= esc($p['period_covered'] ?? '—'); ?></td>
                            <td class="text-end fw-semibold text-success text-nowrap">₱<?= number_format((float) $p['payment_amount'], 2); ?></td>
                            <td class="text-end text-nowrap">₱<?= number_format((float) $p['balance'], 2); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($payments === []): ?>
                        <tr><td colspan="6" class="text-secondary">No bill payment history recorded.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php if ($woPayments !== []): ?>
            <div class="app-card__body border-top">
                <h3 class="h6 mb-2">Work order payments</h3>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle mb-0">
                        <thead><tr><th>OR no.</th><th>Request no.</th><th>Service</th><th class="text-end">Amount</th><th>Remarks</th><th>Date</th></tr></thead>
                        <tbody>
                            <?php foreach ($woPayments as $wp): ?>
                                <tr>
                                    <td class="fw-semibold text-nowrap"><?= esc($wp['or_no']); ?></td>
                                    <td class="text-nowrap"><?= esc($wp['request_number'] ?? '—'); ?></td>
                                    <td><?= esc(ucwords(str_replace('_', ' ', (string) ($wp['type_of_service'] ?? '—')))); ?></td>
                                    <td class="text-end fw-semibold text-nowrap">₱<?= number_format((float) $wp['payment_amount'], 2); ?></td>
                                    <td><?= esc($wp['remarks'] ?? '—'); ?></td>
                                    <td class="text-secondary small text-nowrap"><?= esc($wp['created_at']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        <?php endif; ?>
    </section>

    <section class="app-card">
        <div class="app-card__header">
            <div>
                <h2 class="app-card__title">Verified citizen account link</h2>
                <p class="app-card__subtitle">Linking requires review before the account is available in citizen self-service.</p>
            </div>
        </div>
        <div class="app-card__body">
            <?php if ($links !== []): ?>
                <div class="mb-3">
                    <?php foreach ($links as $l): $badgeCls = $l['status'] === 'approved' ? 'text-bg-success' : ($l['status'] === 'rejected' ? 'text-bg-danger' : 'text-bg-warning'); ?>
                        <div class="d-inline-flex align-items-center gap-2 border rounded px-2 py-1 me-2 mb-1 small">
                            <span><?= esc($l['last_name'] . ', ' . $l['first_name'] . ' (' . $l['cid'] . ')'); ?></span>
                            <span class="badge <?= $badgeCls; ?>"><?= esc(ucfirst($l['status'])); ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            <?php if ($canManageCustomers): ?>
                <form class="row g-2 align-items-center" method="post" action="<?= base_url('waterworks/links'); ?>">
                    <?= csrf_field(); ?>
                    <input type="hidden" name="account_number" value="<?= esc($customer['account_number']); ?>">
                    <div class="col-md-6">
                        <label class="visually-hidden" for="citizen_id">CIMS citizen</label>
                        <select class="form-select" id="citizen_id" name="citizen_id" required>
                            <option value="">Select CIMS citizen</option>
                            <?php foreach ($citizens as $citizen): ?>
                                <option value="<?= (int) $citizen['id']; ?>"><?= esc($citizen['last_name'] . ', ' . $citizen['first_name'] . ' · ' . $citizen['cid']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-auto">
                        <button class="btn btn-outline-primary" type="submit">
                            <i data-feather="link" aria-hidden="true"></i>
                            <span>Submit link for review</span>
                        </button>
                    </div>
                </form>
            <?php elseif ($links === []): ?>
                <span class="text-secondary small">No citizen link requests recorded.</span>
            <?php endif; ?>
        </div>
    </section>

    <section class="app-card">
        <div class="app-card__header">
            <h2 class="app-card__title">Service history</h2>
        </div>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle">
                <thead>
                    <tr>
                        <th>Request</th>
                        <th>Service</th>
                        <th>Status</th>
                        <th>Work schedule</th>
                        <th>Date</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($services as $s): ?>
                        <tr>
                            <td class="fw-semibold"><?= esc($s['request_number']); ?></td>
                            <td><?= esc(ucwords(str_replace('_', ' ', $s['type_of_service']))); ?></td>
                            <td><span class="badge text-bg-light border"><?= esc(ucwords(str_replace('_', ' ', $s['status']))); ?></span></td>
                            <td><?= esc($s['work_schedule'] ?? '—'); ?></td>
                            <td class="text-secondary small"><?= esc($s['created_at']); ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($services === []): ?>
                        <tr><td colspan="5" class="text-secondary">No service history.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?php if ($canManageCustomers): ?>
    <?= $this->include('waterworks/_customer_form_modal'); ?>
<?php endif; ?>
<?= $this->endSection(); ?>