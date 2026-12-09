<?php
$canManageCustomers = in_array('customers.manage', $waterworksPermissions ?? [], true);
$canViewBilling = in_array('billing.view', $waterworksPermissions ?? [], true);
?>
<div class="modal fade app-form-modal" id="consumerAccountModal" tabindex="-1" aria-labelledby="consumerAccountModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-xl modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <div class="app-eyebrow" id="wwModalEyebrow">Consumer Account</div>
                    <h2 class="modal-title fs-5 d-flex flex-wrap align-items-center gap-2" id="consumerAccountModalTitle">
                        <span id="wwModalName">Loading account…</span>
                        <span id="wwModalBadges" class="d-inline-flex gap-1"></span>
                    </h2>
                    <div class="small text-secondary" id="wwModalSubtitle"></div>
                </div>
                <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                <div id="wwModalLoading" class="py-5 text-center text-secondary">
                    <div class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></div>
                    <span>Loading consumer account, bill history, and payment history…</span>
                </div>

                <div id="wwModalError" class="alert alert-danger d-none" role="alert"></div>

                <div id="wwModalContent" class="d-none">
                    <div class="row g-2 mb-3">
                        <div class="col-6 col-lg-3">
                            <div class="border rounded p-2 h-100 bg-light-subtle">
                                <div class="small text-secondary">Current balance</div>
                                <div class="fs-5 fw-bold" id="wwKpiBalance">₱0.00</div>
                                <div class="small text-secondary" id="wwKpiLastReading">—</div>
                            </div>
                        </div>
                        <div class="col-6 col-lg-3">
                            <div class="border rounded p-2 h-100 bg-light-subtle">
                                <div class="small text-secondary">Connection</div>
                                <div class="fw-semibold" id="wwKpiConnection">—</div>
                                <div class="small text-secondary" id="wwKpiMeter">Meter: —</div>
                            </div>
                        </div>
                        <div class="col-6 col-lg-3">
                            <div class="border rounded p-2 h-100 bg-light-subtle">
                                <div class="small text-secondary">Billing &amp; payments</div>
                                <div class="fw-semibold" id="wwKpiCounts">0 bills · 0 payments</div>
                                <div class="small text-secondary" id="wwKpiTotalPaid">Total paid: ₱0.00</div>
                            </div>
                        </div>
                        <div class="col-6 col-lg-3">
                            <div class="border rounded p-2 h-100 bg-light-subtle">
                                <div class="small text-secondary">Citizen link</div>
                                <div class="fw-semibold" id="wwKpiLinkStatus">Not linked</div>
                                <div class="small text-secondary text-truncate" id="wwKpiLinkCitizen">—</div>
                            </div>
                        </div>
                    </div>

                    <ul class="nav nav-tabs mb-3" id="wwAccountModalTabs" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="ww-tab-bills-btn" data-bs-toggle="tab" data-bs-target="#ww-tab-bills" type="button" role="tab" aria-controls="ww-tab-bills" aria-selected="true">
                                Bill history <span class="badge text-bg-light border ms-1" id="wwTabBillsCount">0</span>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="ww-tab-payments-btn" data-bs-toggle="tab" data-bs-target="#ww-tab-payments" type="button" role="tab" aria-controls="ww-tab-payments" aria-selected="false">
                                Payment history <span class="badge text-bg-light border ms-1" id="wwTabPaymentsCount">0</span>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="ww-tab-services-btn" data-bs-toggle="tab" data-bs-target="#ww-tab-services" type="button" role="tab" aria-controls="ww-tab-services" aria-selected="false">
                                Service history <span class="badge text-bg-light border ms-1" id="wwTabServicesCount">0</span>
                            </button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="ww-tab-details-btn" data-bs-toggle="tab" data-bs-target="#ww-tab-details" type="button" role="tab" aria-controls="ww-tab-details" aria-selected="false">
                                Account &amp; citizen link
                            </button>
                        </li>
                    </ul>

                    <div class="tab-content">
                        <div class="tab-pane fade show active" id="ww-tab-bills" role="tabpanel" aria-labelledby="ww-tab-bills-btn" tabindex="0">
                            <div class="table-responsive">
                                <table class="table table-sm table-hover align-middle mb-0">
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
                                            <th class="text-end">Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody id="wwBillsTableBody"></tbody>
                                </table>
                            </div>
                        </div>

                        <div class="tab-pane fade" id="ww-tab-payments" role="tabpanel" aria-labelledby="ww-tab-payments-btn" tabindex="0">
                            <div class="table-responsive">
                                <table class="table table-sm table-hover align-middle mb-0">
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
                                    <tbody id="wwPaymentsTableBody"></tbody>
                                </table>
                            </div>
                            <div id="wwWorkOrderPaymentsSection" class="mt-3 d-none">
                                <h3 class="h6 mb-2">Work order payments</h3>
                                <div class="table-responsive">
                                    <table class="table table-sm table-hover align-middle mb-0">
                                        <thead>
                                            <tr>
                                                <th>OR no.</th>
                                                <th>Request no.</th>
                                                <th>Service</th>
                                                <th class="text-end">Amount</th>
                                                <th>Remarks</th>
                                                <th>Date</th>
                                            </tr>
                                        </thead>
                                        <tbody id="wwWorkOrderPaymentsBody"></tbody>
                                    </table>
                                </div>
                            </div>
                        </div>

                        <div class="tab-pane fade" id="ww-tab-services" role="tabpanel" aria-labelledby="ww-tab-services-btn" tabindex="0">
                            <div class="table-responsive">
                                <table class="table table-sm table-hover align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th>Request no.</th>
                                            <th>Service</th>
                                            <th>Status</th>
                                            <th>Work schedule</th>
                                            <th>Date</th>
                                        </tr>
                                    </thead>
                                    <tbody id="wwServicesTableBody"></tbody>
                                </table>
                            </div>
                        </div>

                        <div class="tab-pane fade" id="ww-tab-details" role="tabpanel" aria-labelledby="ww-tab-details-btn" tabindex="0">
                            <div class="row g-3">
                                <div class="col-12 col-lg-7">
                                    <div class="border rounded p-3 h-100">
                                        <h3 class="h6 mb-3">Consumer profile</h3>
                                        <dl class="row mb-0 small" id="wwAccountDetailsList"></dl>
                                    </div>
                                </div>
                                <div class="col-12 col-lg-5">
                                    <div class="border rounded p-3 h-100">
                                        <h3 class="h6 mb-2">Verified citizen account link</h3>
                                        <p class="small text-secondary mb-3">Linking requires review before the account is available in citizen self-service.</p>
                                        <div id="wwCitizenLinksList" class="mb-3"></div>
                                        <?php if ($canManageCustomers): ?>
                                            <form method="post" action="<?= base_url('waterworks/links'); ?>" class="vstack gap-2">
                                                <?= csrf_field(); ?>
                                                <input type="hidden" name="account_number" id="wwLinkAccountNumber">
                                                <div>
                                                    <label class="form-label small" for="wwModalCitizenId">CIMS citizen</label>
                                                    <select class="form-select form-select-sm" id="wwModalCitizenId" name="citizen_id" required>
                                                        <option value="">Select CIMS citizen</option>
                                                        <?php foreach (($citizens ?? []) as $citizen): ?>
                                                            <option value="<?= (int) $citizen['id']; ?>"><?= esc($citizen['last_name'] . ', ' . $citizen['first_name'] . ' · ' . $citizen['cid']); ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div>
                                                    <button class="btn btn-sm btn-outline-primary" type="submit">
                                                        <i data-feather="link" aria-hidden="true"></i>
                                                        <span>Submit link for review</span>
                                                    </button>
                                                </div>
                                            </form>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="modal-footer justify-content-between">
                <div class="d-flex flex-wrap gap-2">
                    <a class="btn btn-outline-secondary d-none" id="wwModalProfileLink" href="#">
                        <i data-feather="external-link" aria-hidden="true"></i>
                        <span>Full page</span>
                    </a>
                    <?php if ($canViewBilling): ?>
                        <a class="btn btn-outline-primary d-none" id="wwModalLedgerLink" href="#">
                            <i data-feather="file-text" aria-hidden="true"></i>
                            <span>Billing ledger</span>
                        </a>
                    <?php endif; ?>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <?php if ($canManageCustomers): ?>
                        <button class="btn btn-outline-primary d-none" id="wwModalEditBtn" type="button">
                            <i data-feather="edit-2" aria-hidden="true"></i>
                            <span>Edit account</span>
                        </button>
                    <?php endif; ?>
                    <button class="btn btn-secondary" type="button" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
</div>
<script <?= csp_script_nonce(); ?>>
(function () {
    const modalEl = document.getElementById('consumerAccountModal');
    if (!modalEl) return;

    const canViewBilling = <?= $canViewBilling ? 'true' : 'false'; ?>;
    const baseAccountUrl = '<?= base_url('waterworks/customers'); ?>';
    const baseBillUrl = '<?= base_url('waterworks/bills'); ?>';
    const baseLedgerUrl = '<?= base_url('waterworks/ledger'); ?>';

    const loadingEl = document.getElementById('wwModalLoading');
    const errorEl = document.getElementById('wwModalError');
    const contentEl = document.getElementById('wwModalContent');
    const editBtn = document.getElementById('wwModalEditBtn');
    const ledgerLink = document.getElementById('wwModalLedgerLink');
    const profileLink = document.getElementById('wwModalProfileLink');

    let activeCustomer = null;

    const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (ch) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[ch]));

    const money = (v) => '₱' + Number(v || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    const num3 = (v) => Number(v || 0).toLocaleString('en-PH', { minimumFractionDigits: 3, maximumFractionDigits: 3 });

    const formatName = (c) => c.last_name === 'NAME REVIEW'
        ? (c.first_name || '')
        : ([c.last_name, [c.first_name, c.middle_name].filter(Boolean).join(' ')].filter(Boolean).join(', '));

    const labelize = (s) => String(s || '').replace(/_/g, ' ').replace(/\b\w/g, (m) => m.toUpperCase());

    const renderAccount = (c) => {
        activeCustomer = c;
        const transactions = Array.isArray(c.transactions) ? c.transactions : [];
        const payments = Array.isArray(c.payments) ? c.payments : [];
        const woPayments = Array.isArray(c.work_order_payments) ? c.work_order_payments : [];
        const services = Array.isArray(c.services) ? c.services : [];
        const links = Array.isArray(c.citizen_links) ? c.citizen_links : [];

        document.getElementById('wwModalEyebrow').textContent = 'Consumer Account · ' + (c.account_number || '');
        document.getElementById('wwModalName').textContent = formatName(c);

        const badgesEl = document.getElementById('wwModalBadges');
        badgesEl.innerHTML = '';
        const statusBadge = document.createElement('span');
        statusBadge.className = 'badge ' + (c.connection_status === 'active' ? 'text-bg-success' : 'text-bg-secondary');
        statusBadge.textContent = labelize(c.connection_status || 'inactive');
        badgesEl.appendChild(statusBadge);
        if (c.last_name === 'NAME REVIEW') {
            const revBadge = document.createElement('span');
            revBadge.className = 'badge text-bg-warning';
            revBadge.textContent = 'Review name';
            badgesEl.appendChild(revBadge);
        }

        const subtitleParts = [
            c.barangay || 'No barangay',
            c.area || 'Area not assigned',
            c.contact_number || 'No contact',
        ];
        if (c.purok && c.purok.trim().toLowerCase() !== (c.area || '').trim().toLowerCase()) {
            subtitleParts.push(c.purok.trim());
        }
        document.getElementById('wwModalSubtitle').textContent = subtitleParts.join(' · ');

        const latestTx = transactions[0] || null;
        const balance = latestTx ? Number(latestTx.balance || 0) : 0;
        const balEl = document.getElementById('wwKpiBalance');
        balEl.textContent = money(balance);
        balEl.className = 'fs-5 fw-bold ' + (balance > 0 ? 'text-danger' : 'text-success');
        document.getElementById('wwKpiLastReading').textContent = latestTx
            ? ('Last read: ' + (latestTx.reading_date || '—') + ' (' + num3(latestTx.reading_meter) + ')')
            : 'No readings yet';

        document.getElementById('wwKpiConnection').textContent = [c.connection_type, c.purchase_option].filter(Boolean).join(' · ') || '—';
        document.getElementById('wwKpiMeter').textContent = 'Meter: ' + (c.meter_number || '—');

        const totalPaid = payments.reduce((sum, p) => sum + Number(p.payment_amount || 0), 0);
        document.getElementById('wwKpiCounts').textContent = transactions.length + ' bills · ' + payments.length + ' payments';
        document.getElementById('wwKpiTotalPaid').textContent = 'Total paid: ' + money(totalPaid);

        const approvedLink = links.find((l) => l.status === 'approved');
        const pendingLink = links.find((l) => l.status === 'pending');
        const linkSummary = approvedLink || pendingLink || links[0] || null;
        document.getElementById('wwKpiLinkStatus').textContent = linkSummary ? labelize(linkSummary.status) : 'Not linked';
        document.getElementById('wwKpiLinkCitizen').textContent = linkSummary
            ? ([linkSummary.last_name, linkSummary.first_name].filter(Boolean).join(', ') + (linkSummary.cid ? ' · ' + linkSummary.cid : ''))
            : 'No citizen linked';

        document.getElementById('wwTabBillsCount').textContent = String(transactions.length);
        document.getElementById('wwTabPaymentsCount').textContent = String(payments.length + woPayments.length);
        document.getElementById('wwTabServicesCount').textContent = String(services.length);

        const billsBody = document.getElementById('wwBillsTableBody');
        if (!transactions.length) {
            billsBody.innerHTML = '<tr><td colspan="10" class="text-secondary py-3 text-center">No bill history recorded.</td></tr>';
        } else {
            billsBody.innerHTML = transactions.map((t, idx) => {
                const txBal = Number(t.balance || 0);
                const txPaid = Number(t.payment_amount || 0);
                const billAmt = Number(t.billing_amount || 0);
                const surcharge = Number(t.billing_surcharge || 0);
                const statusHtml = txBal <= 0
                    ? '<span class="badge text-bg-success">Paid</span>'
                    : (txPaid > 0 ? '<span class="badge text-bg-warning">Partial</span>' : '<span class="badge text-bg-danger">Unpaid</span>');
                const printBtn = canViewBilling
                    ? '<a class="btn btn-sm btn-outline-secondary" href="' + esc(baseBillUrl + '/' + t.id + '/print') + '" target="_blank" rel="noopener" title="Print bill"><i data-feather="printer" aria-hidden="true"></i></a>'
                    : '';
                const detailId = 'ww-bill-detail-' + idx;
                return '<tr>'
                    + '<td class="fw-semibold text-nowrap">' + esc(t.billing_number || ('#' + t.id)) + '</td>'
                    + '<td>' + esc(t.period_covered || '—') + '</td>'
                    + '<td class="text-nowrap">' + esc(t.reading_date || '—') + '</td>'
                    + '<td class="text-end text-nowrap">' + esc(num3(t.reading_meter)) + '<div class="small text-secondary">Prev: ' + esc(num3(t.previous_reading)) + '</div></td>'
                    + '<td class="text-end text-nowrap">' + esc(num3(t.reading_consumption)) + '</td>'
                    + '<td class="text-end text-nowrap">' + esc(money(billAmt)) + (surcharge > 0 ? '<div class="small text-secondary">+ ' + esc(money(surcharge)) + ' sur.</div>' : '') + '</td>'
                    + '<td class="text-end text-nowrap">' + esc(money(txPaid)) + '</td>'
                    + '<td class="text-end fw-semibold text-nowrap">' + esc(money(txBal)) + '</td>'
                    + '<td>' + statusHtml + '</td>'
                    + '<td class="text-end text-nowrap"><div class="d-inline-flex gap-1">'
                    + '<button class="btn btn-sm btn-outline-primary ww-toggle-bill-detail" type="button" data-target="' + detailId + '" title="View bill breakdown"><i data-feather="eye" aria-hidden="true"></i></button>'
                    + printBtn
                    + '</div></td>'
                    + '</tr>'
                    + '<tr id="' + detailId + '" class="d-none table-light"><td colspan="10">'
                    + '<div class="row g-2 small py-1 px-2">'
                    + '<div class="col-6 col-md-3"><span class="text-secondary">Previous reading:</span> <strong>' + esc(num3(t.previous_reading)) + '</strong></div>'
                    + '<div class="col-6 col-md-3"><span class="text-secondary">Current reading:</span> <strong>' + esc(num3(t.reading_meter)) + '</strong></div>'
                    + '<div class="col-6 col-md-3"><span class="text-secondary">Water charge:</span> <strong>' + esc(money(billAmt)) + '</strong></div>'
                    + '<div class="col-6 col-md-3"><span class="text-secondary">Surcharge:</span> <strong>' + esc(money(surcharge)) + '</strong></div>'
                    + '<div class="col-6 col-md-3"><span class="text-secondary">Meter IPS:</span> <strong>' + esc(money(t.billing_meter_ips)) + '</strong></div>'
                    + '<div class="col-6 col-md-3"><span class="text-secondary">Billing total:</span> <strong>' + esc(money(t.billing_total)) + '</strong></div>'
                    + '<div class="col-6 col-md-3"><span class="text-secondary">Latest OR no.:</span> <strong>' + esc(t.payment_or_no || '—') + '</strong></div>'
                    + '<div class="col-6 col-md-3"><span class="text-secondary">Payment date:</span> <strong>' + esc(t.payment_date || '—') + '</strong></div>'
                    + '</div></td></tr>';
            }).join('');

            billsBody.querySelectorAll('.ww-toggle-bill-detail').forEach((btn) => {
                btn.addEventListener('click', () => {
                    const row = document.getElementById(btn.dataset.target);
                    if (row) row.classList.toggle('d-none');
                });
            });
        }

        const paymentsBody = document.getElementById('wwPaymentsTableBody');
        if (!payments.length) {
            paymentsBody.innerHTML = '<tr><td colspan="6" class="text-secondary py-3 text-center">No bill payment history recorded.</td></tr>';
        } else {
            paymentsBody.innerHTML = payments.map((p) => '<tr>'
                + '<td class="fw-semibold text-nowrap">' + esc(p.or_no || '—') + '</td>'
                + '<td class="text-nowrap">' + esc(p.payment_date || '—') + '</td>'
                + '<td class="text-nowrap">' + esc(p.billing_number || ('#' + p.transaction_id)) + '</td>'
                + '<td>' + esc(p.period_covered || '—') + '</td>'
                + '<td class="text-end fw-semibold text-success text-nowrap">' + esc(money(p.payment_amount)) + '</td>'
                + '<td class="text-end text-nowrap">' + esc(money(p.balance)) + '</td>'
                + '</tr>').join('');
        }

        const woSection = document.getElementById('wwWorkOrderPaymentsSection');
        const woBody = document.getElementById('wwWorkOrderPaymentsBody');
        if (woPayments.length) {
            woSection.classList.remove('d-none');
            woBody.innerHTML = woPayments.map((wp) => '<tr>'
                + '<td class="fw-semibold text-nowrap">' + esc(wp.or_no || '—') + '</td>'
                + '<td class="text-nowrap">' + esc(wp.request_number || '—') + '</td>'
                + '<td>' + esc(labelize(wp.type_of_service || '—')) + '</td>'
                + '<td class="text-end fw-semibold text-nowrap">' + esc(money(wp.payment_amount)) + '</td>'
                + '<td>' + esc(wp.remarks || '—') + '</td>'
                + '<td class="text-secondary small text-nowrap">' + esc(wp.created_at || '—') + '</td>'
                + '</tr>').join('');
        } else {
            woSection.classList.add('d-none');
            woBody.innerHTML = '';
        }

        const servicesBody = document.getElementById('wwServicesTableBody');
        if (!services.length) {
            servicesBody.innerHTML = '<tr><td colspan="5" class="text-secondary py-3 text-center">No service history recorded.</td></tr>';
        } else {
            servicesBody.innerHTML = services.map((s) => '<tr>'
                + '<td class="fw-semibold text-nowrap">' + esc(s.request_number || '—') + '</td>'
                + '<td>' + esc(labelize(s.type_of_service || '—')) + '</td>'
                + '<td><span class="badge text-bg-light border">' + esc(labelize(s.status || '')) + '</span></td>'
                + '<td class="text-nowrap">' + esc(s.work_schedule || '—') + '</td>'
                + '<td class="text-secondary small text-nowrap">' + esc(s.created_at || '—') + '</td>'
                + '</tr>').join('');
        }

        const detailPairs = [
            ['Account number', c.account_number],
            ['Full name', formatName(c)],
            ['Civil status', c.civil_status],
            ['Contact number', c.contact_number],
            ['Organization', c.organization_name || '—'],
            ['Barangay', c.barangay],
            ['Area', c.area || 'Area not assigned'],
            ['Street / purok', c.purok || '—'],
            ['Connection type', c.connection_type],
            ['Connection status', labelize(c.connection_status || 'inactive')],
            ['Purchase option', c.purchase_option],
            ['Meter number', c.meter_number || '—'],
        ];
        document.getElementById('wwAccountDetailsList').innerHTML = detailPairs.map(([label, val]) =>
            '<dt class="col-sm-5 text-secondary">' + esc(label) + '</dt><dd class="col-sm-7 mb-1">' + esc(val || '—') + '</dd>'
        ).join('');

        const linkAccountInput = document.getElementById('wwLinkAccountNumber');
        if (linkAccountInput) linkAccountInput.value = c.account_number || '';

        const linksList = document.getElementById('wwCitizenLinksList');
        if (!links.length) {
            linksList.innerHTML = '<div class="small text-secondary">No citizen link requests yet.</div>';
        } else {
            linksList.innerHTML = links.map((l) => {
                const badgeCls = l.status === 'approved' ? 'text-bg-success' : (l.status === 'rejected' ? 'text-bg-danger' : 'text-bg-warning');
                const citizenLabel = [l.last_name, l.first_name].filter(Boolean).join(', ') + (l.cid ? ' (' + l.cid + ')' : '');
                return '<div class="d-flex justify-content-between align-items-center border rounded px-2 py-1 mb-1 small">'
                    + '<span>' + esc(citizenLabel) + '</span>'
                    + '<span class="badge ' + badgeCls + '">' + esc(labelize(l.status)) + '</span>'
                    + '</div>';
            }).join('');
        }

        if (profileLink) {
            profileLink.href = baseAccountUrl + '/' + encodeURIComponent(c.account_number);
            profileLink.classList.remove('d-none');
        }
        if (ledgerLink) {
            ledgerLink.href = baseLedgerUrl + '?account_number=' + encodeURIComponent(c.account_number);
            ledgerLink.classList.remove('d-none');
        }
        if (editBtn) {
            editBtn.classList.remove('d-none');
        }

        if (window.feather) window.feather.replace();
    };

    if (editBtn) {
        editBtn.addEventListener('click', () => {
            if (!activeCustomer || typeof window.waterworksOpenCustomerForm !== 'function') return;
            const accountModal = bootstrap.Modal.getInstance(modalEl);
            if (accountModal) accountModal.hide();
            modalEl.addEventListener('hidden.bs.modal', () => {
                window.waterworksOpenCustomerForm(activeCustomer);
            }, { once: true });
        });
    }

    window.waterworksOpenAccountModal = async function (accountNumber) {
        if (!accountNumber) return;
        activeCustomer = null;
        loadingEl.classList.remove('d-none');
        errorEl.classList.add('d-none');
        contentEl.classList.add('d-none');
        if (editBtn) editBtn.classList.add('d-none');
        if (ledgerLink) ledgerLink.classList.add('d-none');
        if (profileLink) profileLink.classList.add('d-none');

        document.getElementById('wwModalEyebrow').textContent = 'Consumer Account · ' + accountNumber;
        document.getElementById('wwModalName').textContent = 'Loading account…';
        document.getElementById('wwModalBadges').innerHTML = '';
        document.getElementById('wwModalSubtitle').textContent = '';

        const firstTabBtn = document.getElementById('ww-tab-bills-btn');
        if (firstTabBtn && typeof bootstrap !== 'undefined' && bootstrap.Tab) {
            const firstTab = bootstrap.Tab.getInstance(firstTabBtn) || new bootstrap.Tab(firstTabBtn);
            firstTab.show();
        }

        const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
        modal.show();

        try {
            const response = await fetch(baseAccountUrl + '/' + encodeURIComponent(accountNumber), {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            });
            const payload = await response.json().catch(() => ({}));
            if (!response.ok || !payload.customer) {
                throw new Error(payload.error || 'Unable to load consumer account details.');
            }
            renderAccount(payload.customer);
            loadingEl.classList.add('d-none');
            contentEl.classList.remove('d-none');
        } catch (err) {
            loadingEl.classList.add('d-none');
            errorEl.textContent = err.message || 'Unable to load consumer account details.';
            errorEl.classList.remove('d-none');
        }
    };
})();
</script>