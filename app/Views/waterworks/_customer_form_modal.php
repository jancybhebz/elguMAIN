<?php $editing = $customer !== null; ?>
<div class="modal fade app-form-modal" id="waterworksCustomerFormModal" tabindex="-1" aria-labelledby="waterworksCustomerFormTitle" aria-hidden="true" <?= ! empty($openOnLoad) || old('first_name') !== null ? 'data-open-on-load="true"' : ''; ?>>
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <div class="app-eyebrow">Waterworks · Consumer account</div>
                    <h2 class="modal-title fs-5" id="waterworksCustomerFormTitle"><?= esc($customerFormTitle ?? $title); ?></h2>
                </div>
                <a class="btn-close" href="<?= base_url('waterworks/customers'); ?>" aria-label="Close"></a>
            </div>
            <form id="waterworksCustomerForm" method="post" action="<?= $editing ? base_url('waterworks/customers/' . rawurlencode($customer['account_number'])) : base_url('waterworks/customers'); ?>">
                <?= csrf_field(); ?>
                <div class="modal-body">
                    <div class="row g-3">
                        <?php if (! $editing): ?>
                            <div class="col-12 col-md-6">
                                <label class="form-label" for="account_number">Account number <span class="text-secondary">(leave blank to generate)</span></label>
                                <input class="form-control" id="account_number" name="account_number" maxlength="64">
                            </div>
                        <?php else: ?>
                            <div class="col-12 col-md-6">
                                <label class="form-label" for="account_number_display">Account number</label>
                                <input class="form-control" id="account_number_display" value="<?= esc($customer['account_number']); ?>" disabled>
                            </div>
                        <?php endif; ?>

                        <?php foreach ([['first_name', 'First name'], ['middle_name', 'Middle name'], ['last_name', 'Last name'], ['civil_status', 'Civil status'], ['contact_number', 'Contact number'], ['connection_type', 'Connection type'], ['purchase_option', 'Purchase option'], ['organization_name', 'Organization / business'], ['meter_number', 'Meter number'], ['purok', 'Street address / purok']] as [$field, $label]): ?>
                            <?php $req = in_array($field, ['first_name', 'last_name', 'civil_status', 'contact_number', 'connection_type', 'purchase_option'], true); ?>
                            <div class="col-12 col-md-6">
                                <label class="form-label" for="ww_<?= esc($field); ?>"><?= esc($label); ?><?= $req ? ' *' : ''; ?></label>
                                <input class="form-control" id="ww_<?= esc($field); ?>" name="<?= esc($field); ?>" maxlength="255" value="<?= esc(old($field, $customer[$field] ?? '')); ?>" <?= $req ? 'required' : ''; ?>>
                            </div>
                        <?php endforeach; ?>

                        <div class="col-12 col-md-6">
                            <label class="form-label" for="ww_barangay_id">Barangay *</label>
                            <select class="form-select" id="ww_barangay_id" name="barangay_id" required>
                                <option value="">Select barangay</option>
                                <?php foreach ($barangays as $barangay): ?>
                                    <option value="<?= (int) $barangay['id']; ?>" <?= (string) old('barangay_id', $customer['barangay_id'] ?? '') === (string) $barangay['id'] ? 'selected' : ''; ?>><?= esc($barangay['name']); ?></option>
                                <?php endforeach; ?>
                                <?php if ($editing && empty($customer['barangay_id'])): ?>
                                    <option value="legacy" <?= old('barangay_id', 'legacy') === 'legacy' ? 'selected' : ''; ?>><?= esc($customer['barangay'] . ' (unmatched legacy value)'); ?></option>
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
                    <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-primary" type="submit">
                        <i data-feather="save" aria-hidden="true"></i>
                        <span>Save account</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<script <?= csp_script_nonce(); ?>>
(function () {
    const barangay = document.getElementById('ww_barangay_id');
    const area = document.getElementById('ww_area_id');
    const filterAreas = function () {
        const selectedBarangay = barangay.value;
        let selectedStillVisible = false;
        Array.from(area.options).forEach(function (option) {
            if (!option.dataset.barangay) return;
            option.hidden = option.dataset.barangay !== selectedBarangay;
            if (option.selected && !option.hidden) selectedStillVisible = true;
        });
        if (!selectedStillVisible) area.value = '';
        area.options[0].textContent = selectedBarangay ? 'Select area' : 'Select barangay first';
    };
    barangay.addEventListener('change', filterAreas);
    filterAreas();
})();
</script>
