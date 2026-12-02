<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">Waterworks Configuration</div>
            <h1 class="app-header__title">Rates and officers</h1>
        </div>
        <div class="app-header__actions">
            <button class="btn btn-outline-primary" type="button" data-bs-toggle="modal" data-bs-target="#tariffModal">
                <i data-feather="plus" aria-hidden="true"></i><span>Add tariff</span>
            </button>
            <button class="btn btn-outline-primary" type="button" data-bs-toggle="modal" data-bs-target="#areaModal" data-area-create>
                <i data-feather="map-pin" aria-hidden="true"></i><span>Manage areas</span>
            </button>
            <button class="btn btn-outline-primary" type="button" data-bs-toggle="modal" data-bs-target="#surchargeModal">
                <i data-feather="percent" aria-hidden="true"></i><span>Edit surcharge</span>
            </button>
            <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#officerModal">
                <i data-feather="user-plus" aria-hidden="true"></i><span>Add signatory</span>
            </button>
        </div>
    </header>

    <?= $this->include('waterworks/_nav'); ?>

    <section class="app-card">
        <div class="app-card__header">
            <h2 class="app-card__title">Consumer account numbers</h2>
        </div>
        <div class="app-card__body">
            <form method="post" action="<?= base_url('waterworks/rates/account-number-format'); ?>" onsubmit="return confirm('Save this format and renumber every consumer account? Related services, ledger entries, payments, citizen links, and audit history will follow each account number.');">
                <?= csrf_field(); ?>
                <div class="row g-2 align-items-end">
                    <div class="col-12 col-lg-8">
                        <label class="form-label" for="account_number_format">Account number format</label>
                        <input class="form-control" id="account_number_format" name="account_number_format" maxlength="255" value="<?= esc($accountNumberSettings['format']); ?>" required>
                        <div class="form-text">Supported tokens: {Barangay ID}, {Area}, SERIES (global sequence, padded to at least four digits).</div>
                    </div>
                    <div class="col-auto">
                        <button class="btn btn-primary" type="submit">
                            <i data-feather="save" aria-hidden="true"></i>
                            <span>Save format and renumber all accounts</span>
                        </button>
                    </div>
                </div>
                <p class="small text-secondary mt-2 mb-0">Current format preview: <code><?= esc($accountNumberPreview['sample'] ?? 'No mapped account available'); ?></code> · Next series: <?= esc(str_pad((string) $accountNumberSettings['next_series'], 4, '0', STR_PAD_LEFT)); ?></p>
            </form>
        </div>
    </section>

    <div class="row g-4">
        <div class="col-12 col-xl-7">
            <section class="app-card h-100">
                <div class="app-card__header"><h2 class="app-card__title">Water tariffs</h2></div>
                <div class="table-responsive">
                    <table class="table table-sm table-hover align-middle">
                        <thead><tr><th>Type</th><th>Units</th><th>Base amount</th><th>Excess / unit</th><th class="text-end actions-column">Actions</th></tr></thead>
                        <tbody>
                            <?php foreach ($rates as $rate): ?>
                                <tr>
                                    <td class="fw-semibold"><?= esc($rate['type']); ?></td>
                                    <td><?= number_format((int) $rate['consumption_max_range']); ?></td>
                                    <td>₱<?= number_format((float) $rate['min_rate'], 2); ?></td>
                                    <td>₱<?= number_format((float) $rate['excess_rate'], 2); ?></td>
                                    <td class="text-end">
                                        <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="modal" data-bs-target="#tariffEditModal" data-rate-id="<?= (int) $rate['id']; ?>" data-rate-type="<?= esc($rate['type'], 'attr'); ?>" data-rate-range="<?= (int) $rate['consumption_max_range']; ?>" data-rate-min="<?= esc($rate['min_rate'], 'attr'); ?>" data-rate-excess="<?= esc($rate['excess_rate'], 'attr'); ?>">
                                            <i data-feather="edit-2" aria-hidden="true"></i><span>Edit</span>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            <?php if ($rates === []): ?><tr><td colspan="5" class="text-secondary">No tariffs configured.</td></tr><?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </div>
        <div class="col-12 col-xl-5">
            <section class="app-card h-100">
                <div class="app-card__header"><h2 class="app-card__title">Surcharge &amp; Signatories</h2></div>
                <div class="app-card__body">
                    <div class="mb-4">
                        <div class="small text-secondary text-uppercase fw-semibold">Overdue surcharge</div>
                        <div class="h3 mb-0 mt-1"><?= number_format((float) ($surcharge['rate'] ?? 0) * 100, 2); ?>%</div>
                    </div>
                    <h3 class="h6 mb-2">Work order signatories</h3>
                    <ul class="list-unstyled mb-0">
                        <?php foreach ($officers as $officer): ?>
                            <li class="py-2 border-bottom"><?= esc($officer['fullname']); ?> <span class="text-secondary">· <?= esc($officer['position']); ?></span></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </section>
        </div>
    </div>

    <section class="app-card">
        <div class="app-card__header"><h2 class="app-card__title">Areas</h2></div>
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle">
                <thead><tr><th>Barangay</th><th>Area</th><th>Accounts</th><th class="text-end actions-column">Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($areas as $area): $assigned = (int) $area['assigned_accounts']; ?>
                        <tr>
                            <td><?= esc($area['barangay']); ?></td>
                            <td class="fw-semibold"><?= esc($area['name']); ?></td>
                            <td><?= $assigned; ?></td>
                            <td class="text-end">
                                <div class="app-table-actions">
                                    <button class="btn btn-sm btn-outline-primary" type="button" data-bs-toggle="modal" data-bs-target="#areaModal" data-area-id="<?= (int) $area['id']; ?>" data-area-name="<?= esc($area['name'], 'attr'); ?>" data-area-barangay="<?= (int) $area['barangay_id']; ?>">
                                        <i data-feather="edit-2" aria-hidden="true"></i><span>Edit</span>
                                    </button>
                                    <form method="post" action="<?= base_url('waterworks/areas/' . (int) $area['id'] . '/delete'); ?>" onsubmit="return confirm('Delete this area? Areas assigned to accounts cannot be deleted.');">
                                        <?= csrf_field(); ?>
                                        <button class="btn btn-sm btn-outline-danger" type="submit" <?= $assigned > 0 ? 'disabled title="Reassign consumer accounts before deleting this area"' : ''; ?>>
                                            <i data-feather="trash-2" aria-hidden="true"></i><span>Delete</span>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($areas === []): ?><tr><td colspan="4" class="text-secondary">No areas configured.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<div class="modal fade app-form-modal" id="tariffModal" tabindex="-1" aria-labelledby="tariffModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header"><div><div class="app-eyebrow">Water Tariffs</div><h2 class="modal-title fs-5" id="tariffModalTitle">Add water tariff</h2></div><button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <form method="post" action="<?= base_url('waterworks/rates'); ?>">
                <?= csrf_field(); ?>
                <div class="modal-body"><div class="row g-3">
                    <div class="col-12 col-md-6"><label class="form-label" for="type">Connection type</label><input class="form-control" id="type" name="type" required></div>
                    <div class="col-12 col-md-6"><label class="form-label" for="consumption_max_range">Included consumption</label><input class="form-control" type="number" min="1" id="consumption_max_range" name="consumption_max_range" required></div>
                    <div class="col-12 col-md-6"><label class="form-label" for="min_rate">Base bill</label><input class="form-control" type="number" min="0" step="0.01" id="min_rate" name="min_rate" required></div>
                    <div class="col-12 col-md-6"><label class="form-label" for="excess_rate">Per extra unit</label><input class="form-control" type="number" min="0" step="0.01" id="excess_rate" name="excess_rate" required></div>
                </div></div>
                <div class="modal-footer"><button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" type="submit"><i data-feather="save" aria-hidden="true"></i><span>Save tariff</span></button></div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade app-form-modal" id="tariffEditModal" tabindex="-1" aria-labelledby="tariffEditModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header"><div><div class="app-eyebrow">Water Tariffs</div><h2 class="modal-title fs-5" id="tariffEditModalTitle">Edit water tariff</h2></div><button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <form method="post" id="tariffEditForm">
                <?= csrf_field(); ?>
                <div class="modal-body"><div class="row g-3">
                    <div class="col-12 col-md-6"><label class="form-label" for="edit_type">Connection type</label><input class="form-control" id="edit_type" name="type" required></div>
                    <div class="col-12 col-md-6"><label class="form-label" for="edit_consumption_max_range">Included consumption</label><input class="form-control" type="number" min="1" id="edit_consumption_max_range" name="consumption_max_range" required></div>
                    <div class="col-12 col-md-6"><label class="form-label" for="edit_min_rate">Base bill</label><input class="form-control" type="number" min="0" step="0.01" id="edit_min_rate" name="min_rate" required></div>
                    <div class="col-12 col-md-6"><label class="form-label" for="edit_excess_rate">Per extra unit</label><input class="form-control" type="number" min="0" step="0.01" id="edit_excess_rate" name="excess_rate" required></div>
                </div></div>
                <div class="modal-footer"><button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" type="submit"><i data-feather="save" aria-hidden="true"></i><span>Save tariff</span></button></div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade app-form-modal" id="areaModal" tabindex="-1" aria-labelledby="areaModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-md modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header"><div><div class="app-eyebrow">Service Areas</div><h2 class="modal-title fs-5" id="areaModalTitle">Add area</h2></div><button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <form method="post" id="areaForm" action="<?= base_url('waterworks/areas'); ?>">
                <?= csrf_field(); ?>
                <div class="modal-body">
                    <div class="mb-3"><label class="form-label" for="area_barangay_id">Barangay</label><select class="form-select" id="area_barangay_id" name="barangay_id" required><option value="">Select barangay</option><?php foreach ($barangays as $barangay): ?><option value="<?= (int) $barangay['id']; ?>"><?= esc($barangay['name']); ?></option><?php endforeach; ?></select></div>
                    <div><label class="form-label" for="area_name">Area name</label><input class="form-control" id="area_name" name="name" maxlength="180" required></div>
                </div>
                <div class="modal-footer"><button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" type="submit"><i data-feather="save" aria-hidden="true"></i><span>Save area</span></button></div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade app-form-modal" id="surchargeModal" tabindex="-1" aria-labelledby="surchargeModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-md modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header"><div><div class="app-eyebrow">Billing Rules</div><h2 class="modal-title fs-5" id="surchargeModalTitle">Edit overdue surcharge</h2></div><button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <form method="post" action="<?= base_url('waterworks/surcharge'); ?>">
                <?= csrf_field(); ?>
                <div class="modal-body">
                    <label class="form-label" for="rate">Rate (%)</label>
                    <div class="input-group"><input class="form-control" id="rate" name="rate" type="number" min="0" max="1" step="0.0001" value="<?= esc($surcharge['rate'] ?? '0'); ?>" required><span class="input-group-text">decimal</span></div>
                    <div class="form-text">For example, enter 0.10 for 10%.</div>
                </div>
                <div class="modal-footer"><button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" type="submit"><i data-feather="save" aria-hidden="true"></i><span>Save surcharge</span></button></div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade app-form-modal" id="officerModal" tabindex="-1" aria-labelledby="officerModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-md modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header"><div><div class="app-eyebrow">Signatories</div><h2 class="modal-title fs-5" id="officerModalTitle">Add work order signatory</h2></div><button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <form method="post" action="<?= base_url('waterworks/officers'); ?>">
                <?= csrf_field(); ?>
                <div class="modal-body">
                    <div class="mb-3"><label class="form-label" for="fullname">Full name</label><input class="form-control" id="fullname" name="fullname" required></div>
                    <div><label class="form-label" for="position">Position</label><input class="form-control" id="position" name="position" required></div>
                </div>
                <div class="modal-footer"><button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" type="submit"><i data-feather="save" aria-hidden="true"></i><span>Save signatory</span></button></div>
            </form>
        </div>
    </div>
</div>

<script <?= csp_script_nonce(); ?>>
document.getElementById('tariffEditModal').addEventListener('show.bs.modal', function (event) {
    const button = event.relatedTarget;
    document.getElementById('tariffEditForm').action = '<?= base_url('waterworks/rates'); ?>/' + button.dataset.rateId;
    document.getElementById('edit_type').value = button.dataset.rateType;
    document.getElementById('edit_consumption_max_range').value = button.dataset.rateRange;
    document.getElementById('edit_min_rate').value = button.dataset.rateMin;
    document.getElementById('edit_excess_rate').value = button.dataset.rateExcess;
});
document.getElementById('areaModal').addEventListener('show.bs.modal', function (event) {
    const button = event.relatedTarget;
    const editing = button && button.hasAttribute('data-area-id');
    document.getElementById('areaModalTitle').textContent = editing ? 'Edit area' : 'Add area';
    document.getElementById('areaForm').action = editing ? '<?= base_url('waterworks/areas'); ?>/' + button.dataset.areaId : '<?= base_url('waterworks/areas'); ?>';
    document.getElementById('area_name').value = editing ? button.dataset.areaName : '';
    document.getElementById('area_barangay_id').value = editing ? button.dataset.areaBarangay : '';
});
</script>
<?= $this->endSection(); ?>
