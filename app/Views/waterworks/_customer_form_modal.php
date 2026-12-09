<?php
$editing = $customer !== null;
$standalone = ! empty($isStandaloneForm);
$closeUrl = $editing
    ? base_url('waterworks/customers/' . rawurlencode($customer['account_number']))
    : base_url('waterworks/customers');
?>
<div class="modal fade app-form-modal" id="waterworksCustomerFormModal" tabindex="-1" aria-labelledby="waterworksCustomerFormTitle" aria-hidden="true" <?= ! empty($openOnLoad) || old('first_name') !== null ? 'data-open-on-load="true"' : ''; ?>>
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <div class="app-eyebrow">Waterworks · Consumer account</div>
                    <h2 class="modal-title fs-5" id="waterworksCustomerFormTitle"><?= esc($customerFormTitle ?? $title); ?></h2>
                </div>
                <?php if ($standalone): ?>
                    <a class="btn-close" href="<?= $closeUrl; ?>" aria-label="Close"></a>
                <?php else: ?>
                    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
                <?php endif; ?>
            </div>
            <form id="waterworksCustomerForm" method="post" action="<?= $editing ? base_url('waterworks/customers/' . rawurlencode($customer['account_number'])) : base_url('waterworks/customers'); ?>">
                <?= csrf_field(); ?>
                <?php if (! empty($customerFormReturnTo)): ?>
                    <input type="hidden" name="return_to" value="<?= esc($customerFormReturnTo); ?>">
                <?php endif; ?>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <div class="small fw-semibold text-uppercase text-secondary">Account &amp; Personal Details</div>
                        </div>

                        <div class="col-12 col-md-6" id="ww_account_input_wrap" <?= $editing ? 'hidden' : ''; ?>>
                            <label class="form-label" for="account_number">Account number <span class="text-secondary">(leave blank to generate)</span></label>
                            <input class="form-control" id="account_number" name="account_number" maxlength="64" value="<?= esc(old('account_number', '')); ?>" <?= $editing ? 'disabled' : ''; ?>>
                        </div>

                        <div class="col-12 col-md-6" id="ww_account_display_wrap" <?= $editing ? '' : 'hidden'; ?>>
                            <label class="form-label" for="account_number_display">Account number</label>
                            <input class="form-control" id="account_number_display" value="<?= esc($customer['account_number'] ?? ''); ?>" disabled>
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="form-label" for="ww_first_name">First name *</label>
                            <input class="form-control" id="ww_first_name" name="first_name" maxlength="255" value="<?= esc(old('first_name', $customer['first_name'] ?? '')); ?>" required>
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="form-label" for="ww_middle_name">Middle name</label>
                            <input class="form-control" id="ww_middle_name" name="middle_name" maxlength="255" value="<?= esc(old('middle_name', $customer['middle_name'] ?? '')); ?>">
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="form-label" for="ww_last_name">Last name *</label>
                            <input class="form-control" id="ww_last_name" name="last_name" maxlength="255" value="<?= esc(old('last_name', $customer['last_name'] ?? '')); ?>" required>
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="form-label" for="ww_civil_status">Civil status *</label>
                            <input class="form-control" id="ww_civil_status" name="civil_status" list="ww_civil_statuses" maxlength="255" value="<?= esc(old('civil_status', $customer['civil_status'] ?? '')); ?>" required>
                            <datalist id="ww_civil_statuses">
                                <option value="Single">
                                <option value="Married">
                                <option value="Widowed">
                                <option value="Separated">
                            </datalist>
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="form-label" for="ww_contact_number">Contact number *</label>
                            <input class="form-control" id="ww_contact_number" name="contact_number" maxlength="40" value="<?= esc(old('contact_number', $customer['contact_number'] ?? '')); ?>" required>
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="form-label" for="ww_organization_name">Organization / business</label>
                            <input class="form-control" id="ww_organization_name" name="organization_name" maxlength="255" value="<?= esc(old('organization_name', $customer['organization_name'] ?? '')); ?>">
                        </div>

                        <div class="col-12 pt-2 border-top">
                            <div class="small fw-semibold text-uppercase text-secondary">Service Location</div>
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="form-label" for="ww_barangay_id">Barangay *</label>
                            <select class="form-select" id="ww_barangay_id" name="barangay_id" required>
                                <option value="">Select barangay</option>
                                <?php foreach ($barangays as $barangay): ?>
                                    <option value="<?= (int) $barangay['id']; ?>" <?= (string) old('barangay_id', $customer['barangay_id'] ?? '') === (string) $barangay['id'] ? 'selected' : ''; ?>><?= esc($barangay['name']); ?></option>
                                <?php endforeach; ?>
                                <?php if ($editing && empty($customer['barangay_id'])): ?>
                                    <option value="legacy" data-legacy="1" <?= old('barangay_id', 'legacy') === 'legacy' ? 'selected' : ''; ?>><?= esc($customer['barangay'] . ' (unmatched legacy value)'); ?></option>
                                <?php endif; ?>
                            </select>
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="form-label" for="ww_area_id">Area *</label>
                            <select class="form-select" id="ww_area_id" name="area_id" required>
                                <option value="">Select barangay first</option>
                                <?php foreach ($areas as $area): ?>
                                    <option value="<?= (int) $area['id']; ?>" data-barangay="<?= (int) $area['barangay_id']; ?>" <?= (string) old('area_id', $customer['area_id'] ?? '') === (string) $area['id'] ? 'selected' : ''; ?>><?= esc($area['name']); ?> · <?= esc($area['barangay']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-12">
                            <label class="form-label" for="ww_purok">Street address / purok</label>
                            <input class="form-control" id="ww_purok" name="purok" maxlength="255" value="<?= esc(old('purok', $customer['purok'] ?? '')); ?>" placeholder="Defaults to selected area name if left blank">
                        </div>

                        <div class="col-12 pt-2 border-top">
                            <div class="small fw-semibold text-uppercase text-secondary">Connection &amp; Meter</div>
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="form-label" for="ww_connection_type">Connection type *</label>
                            <input class="form-control" id="ww_connection_type" name="connection_type" list="ww_connection_types" maxlength="255" value="<?= esc(old('connection_type', $customer['connection_type'] ?? '')); ?>" required>
                            <datalist id="ww_connection_types">
                                <?php foreach (($connectionTypes ?? []) as $type): ?>
                                    <option value="<?= esc($type); ?>">
                                <?php endforeach; ?>
                            </datalist>
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="form-label" for="ww_purchase_option">Purchase option *</label>
                            <input class="form-control" id="ww_purchase_option" name="purchase_option" list="ww_purchase_options" maxlength="255" value="<?= esc(old('purchase_option', $customer['purchase_option'] ?? '')); ?>" required>
                            <datalist id="ww_purchase_options">
                                <option value="Cash">
                                <option value="Installment">
                            </datalist>
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="form-label" for="ww_meter_number">Meter number</label>
                            <input class="form-control" id="ww_meter_number" name="meter_number" maxlength="255" value="<?= esc(old('meter_number', $customer['meter_number'] ?? '')); ?>">
                        </div>

                        <div class="col-12 col-md-6">
                            <label class="form-label" for="ww_connection_status">Connection status</label>
                            <select class="form-select" id="ww_connection_status" name="connection_status">
                                <option value="inactive" <?= old('connection_status', $customer['connection_status'] ?? 'inactive') === 'inactive' ? 'selected' : ''; ?>>Inactive</option>
                                <option value="active" <?= old('connection_status', $customer['connection_status'] ?? '') === 'active' ? 'selected' : ''; ?>>Active</option>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <?php if ($standalone): ?>
                        <a class="btn btn-outline-secondary" href="<?= $closeUrl; ?>">Cancel</a>
                    <?php else: ?>
                        <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button>
                    <?php endif; ?>
                    <button class="btn btn-primary" type="submit">
                        <i data-feather="save" aria-hidden="true"></i>
                        <span id="ww_customer_submit_label"><?= $editing ? 'Update account' : 'Save account'; ?></span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<script <?= csp_script_nonce(); ?>>
(function () {
    const modalEl = document.getElementById('waterworksCustomerFormModal');
    const form = document.getElementById('waterworksCustomerForm');
    const titleEl = document.getElementById('waterworksCustomerFormTitle');
    const submitLabel = document.getElementById('ww_customer_submit_label');
    const accountInputWrap = document.getElementById('ww_account_input_wrap');
    const accountDisplayWrap = document.getElementById('ww_account_display_wrap');
    const accountInput = document.getElementById('account_number');
    const accountDisplay = document.getElementById('account_number_display');
    const barangay = document.getElementById('ww_barangay_id');
    const area = document.getElementById('ww_area_id');
    if (!modalEl || !form || !barangay || !area) return;

    const createAction = '<?= base_url('waterworks/customers'); ?>';
    const filterAreas = function () {
        const selectedBarangay = barangay.value;
        let selectedStillVisible = false;
        Array.from(area.options).forEach(function (option) {
            if (!option.dataset.barangay) return;
            const hide = option.dataset.barangay !== selectedBarangay;
            option.hidden = hide;
            option.disabled = hide;
            if (option.selected && !hide) selectedStillVisible = true;
        });
        if (!selectedStillVisible) area.value = '';
        area.options[0].textContent = selectedBarangay ? 'Select area' : 'Select barangay first';
    };
    barangay.addEventListener('change', filterAreas);
    filterAreas();

    window.waterworksOpenCustomerForm = function (customer) {
        const isEdit = Boolean(customer && customer.account_number);
        form.action = isEdit ? (createAction + '/' + encodeURIComponent(customer.account_number)) : createAction;
        titleEl.textContent = isEdit ? ('Edit consumer account · ' + customer.account_number) : 'Register consumer account';
        if (submitLabel) submitLabel.textContent = isEdit ? 'Update account' : 'Save account';

        accountInputWrap.hidden = isEdit;
        accountInput.disabled = isEdit;
        accountDisplayWrap.hidden = !isEdit;
        accountDisplay.value = isEdit ? (customer.account_number || '') : '';
        if (!isEdit) accountInput.value = '';

        const legacyOpt = barangay.querySelector('option[data-legacy="1"]');
        if (legacyOpt) legacyOpt.remove();

        const fields = ['first_name', 'middle_name', 'last_name', 'civil_status', 'contact_number', 'connection_type', 'purchase_option', 'organization_name', 'meter_number', 'purok'];
        fields.forEach(function (name) {
            const el = document.getElementById('ww_' + name);
            if (el) el.value = isEdit ? (customer[name] ?? '') : '';
        });

        const statusEl = document.getElementById('ww_connection_status');
        if (statusEl) statusEl.value = isEdit ? (customer.connection_status || 'inactive') : 'inactive';

        if (isEdit) {
            if (customer.barangay_id) {
                barangay.value = String(customer.barangay_id);
            } else {
                const opt = document.createElement('option');
                opt.value = 'legacy';
                opt.dataset.legacy = '1';
                opt.textContent = (customer.barangay || 'Unknown') + ' (unmatched legacy value)';
                barangay.appendChild(opt);
                barangay.value = 'legacy';
            }
        } else {
            barangay.value = '';
        }

        filterAreas();
        if (isEdit && customer.area_id) {
            area.value = String(customer.area_id);
        }

        const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
        modal.show();
    };
})();
</script>