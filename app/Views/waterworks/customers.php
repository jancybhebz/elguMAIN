<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<?php
$canManageCustomers = in_array('customers.manage', $waterworksPermissions ?? [], true);
$canViewBilling = in_array('billing.view', $waterworksPermissions ?? [], true);
?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">Waterworks Operations</div>
            <h1 class="app-header__title">Consumer accounts</h1>
        </div>
        <div class="app-header__actions">
            <?php if ($canManageCustomers): ?>
                <button class="btn btn-primary" type="button" id="wwRegisterConsumerBtn">
                    <i data-feather="user-plus" aria-hidden="true"></i>
                    <span>Register consumer</span>
                </button>
            <?php endif; ?>
        </div>
    </header>

    <?= $this->include('waterworks/_nav'); ?>

    <form class="app-filter-bar" method="get">
        <div class="flex-grow-1" style="max-width:420px">
            <label class="visually-hidden" for="q">Search accounts</label>
            <input class="form-control" id="q" name="q" value="<?= esc($keyword); ?>" placeholder="Search account, name, contact, purok, or meter">
        </div>
        <button class="btn btn-outline-primary" type="submit">
            <i data-feather="search" aria-hidden="true"></i>
            <span>Search</span>
        </button>
        <?php if (trim((string) $keyword) !== ''): ?>
            <a class="btn btn-outline-secondary" href="<?= base_url('waterworks/customers'); ?>">Reset</a>
        <?php endif; ?>
    </form>

    <section class="app-card">
        <div class="table-responsive">
            <table class="table table-hover align-middle data-table">
                <thead>
                    <tr>
                        <th>Account</th>
                        <th>Consumer</th>
                        <th>Barangay / Area</th>
                        <th>Connection</th>
                        <th>Meter</th>
                        <th class="text-end actions-column">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($customers as $c): $reviewName = $c['last_name'] === 'NAME REVIEW'; ?>
                        <tr>
                            <td class="fw-semibold text-nowrap"><?= esc($c['account_number']); ?></td>
                            <td>
                                <?= esc($reviewName ? $c['first_name'] : $c['last_name'] . ', ' . $c['first_name'] . ' ' . ($c['middle_name'] ?? '')); ?>
                                <?php if ($reviewName): ?><span class="badge text-bg-warning ms-1">Review name</span><?php endif; ?>
                                <div class="small text-secondary"><?= esc($c['contact_number']); ?></div>
                            </td>
                            <td>
                                <?= esc($c['barangay'] . ' / ' . ($c['area'] ?: 'Area not assigned')); ?>
                                <?php if (trim((string) $c['purok']) !== '' && mb_strtolower(trim((string) $c['purok'])) !== mb_strtolower(trim((string) ($c['area'] ?? '')))): ?>
                                    <div class="small text-secondary"><?= esc($c['purok']); ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="badge <?= $c['connection_status'] === 'active' ? 'text-bg-success' : 'text-bg-secondary'; ?>"><?= esc(ucfirst($c['connection_status'])); ?></span>
                                <div class="small text-secondary"><?= esc($c['connection_type']); ?></div>
                            </td>
                            <td class="text-nowrap"><?= esc($c['meter_number'] ?? '—'); ?></td>
                            <td class="text-end text-nowrap">
                                <div class="d-inline-flex gap-1 justify-content-end">
                                    <button class="btn btn-sm btn-outline-primary ww-open-account" type="button" data-account="<?= esc($c['account_number'], 'attr'); ?>">
                                        <i data-feather="folder" aria-hidden="true"></i>
                                        <span>Open account</span>
                                    </button>
                                    <?php if ($canManageCustomers): ?>
                                        <button class="btn btn-sm btn-outline-secondary ww-edit-account" type="button" data-customer="<?= esc(json_encode($c, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT), 'attr'); ?>" title="Edit account" aria-label="Edit account <?= esc($c['account_number'], 'attr'); ?>">
                                            <i data-feather="edit-2" aria-hidden="true"></i>
                                        </button>
                                    <?php endif; ?>
                                    <?php if ($canViewBilling): ?>
                                        <a class="btn btn-sm btn-outline-secondary" href="<?= base_url('waterworks/ledger?account_number=' . rawurlencode($c['account_number'])); ?>" title="Billing ledger" aria-label="Billing ledger for <?= esc($c['account_number'], 'attr'); ?>">
                                            <i data-feather="file-text" aria-hidden="true"></i>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($customers === []): ?>
                        <tr><td colspan="6" class="text-secondary">No consumer accounts found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?= $this->include('waterworks/_customer_account_modal'); ?>
<?= $this->include('waterworks/_customer_form_modal'); ?>
<script <?= csp_script_nonce(); ?>>
(function () {
    const registerBtn = document.getElementById('wwRegisterConsumerBtn');
    if (registerBtn) {
        registerBtn.addEventListener('click', function () {
            if (typeof window.waterworksOpenCustomerForm === 'function') {
                window.waterworksOpenCustomerForm(null);
            }
        });
    }

    document.addEventListener('click', function (event) {
        const openBtn = event.target.closest('.ww-open-account');
        if (openBtn) {
            if (typeof window.waterworksOpenAccountModal === 'function') {
                window.waterworksOpenAccountModal(openBtn.dataset.account || '');
            }
            return;
        }
        const editBtn = event.target.closest('.ww-edit-account');
        if (editBtn) {
            try {
                const payload = JSON.parse(editBtn.dataset.customer || '{}');
                if (typeof window.waterworksOpenCustomerForm === 'function') {
                    window.waterworksOpenCustomerForm(payload);
                }
            } catch (e) {}
        }
    });

    const openOnLoadAccount = <?= json_encode((string) ($openAccount ?? ''), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
    if (openOnLoadAccount) {
        window.addEventListener('DOMContentLoaded', function () {
            if (typeof window.waterworksOpenAccountModal === 'function') {
                window.waterworksOpenAccountModal(openOnLoadAccount);
            }
        });
    }
})();
</script>
<?= $this->endSection(); ?>