<?= $this->extend('layouts/main'); ?>

<?= $this->section('content'); ?>
<?= $this->include('public_market/_nav'); ?>
<?php
$canManageSettings = in_array('settings.manage', $marketPermissions ?? [], true);
$canViewStalls = in_array('stalls.view', $marketPermissions ?? [], true);
$canManageStalls = in_array('stalls.manage', $marketPermissions ?? [], true);
$tab = (string) ($activeTab ?? 'general');
if ($tab !== 'general' && ! $canViewStalls) {
    $tab = 'general';
}
?>
<main class="container-fluid px-3 px-md-4 py-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h1 class="h3 mb-0">Market Settings</h1>
            <p class="text-secondary mb-0 small">Customize public market configuration, sections, and stall inventory.</p>
        </div>
        <?php if (! empty($isAdmin)): ?>
            <a class="btn btn-sm btn-outline-primary" href="<?= base_url('template-designer'); ?>">
                <i data-feather="layout" aria-hidden="true"></i>
                <span>Lease Agreement Template</span>
            </a>
        <?php endif; ?>
    </div>

    <ul class="nav nav-tabs mb-3" id="marketSettingsTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link <?= $tab === 'general' ? 'active' : ''; ?>" id="general-tab" data-bs-toggle="tab" data-bs-target="#tab-general" type="button" role="tab" aria-controls="tab-general" aria-selected="<?= $tab === 'general' ? 'true' : 'false'; ?>">
                General Settings
            </button>
        </li>
        <?php if ($canViewStalls): ?>
            <li class="nav-item" role="presentation">
                <button class="nav-link <?= $tab === 'sections' ? 'active' : ''; ?>" id="sections-tab" data-bs-toggle="tab" data-bs-target="#tab-sections" type="button" role="tab" aria-controls="tab-sections" aria-selected="<?= $tab === 'sections' ? 'true' : 'false'; ?>">
                    Sections <span class="badge text-bg-secondary ms-1"><?= count($sections); ?></span>
                </button>
            </li>
            <li class="nav-item" role="presentation">
                <button class="nav-link <?= $tab === 'stalls' ? 'active' : ''; ?>" id="stalls-tab" data-bs-toggle="tab" data-bs-target="#tab-stalls" type="button" role="tab" aria-controls="tab-stalls" aria-selected="<?= $tab === 'stalls' ? 'true' : 'false'; ?>">
                    Stalls <span class="badge text-bg-secondary ms-1"><?= count($stalls); ?></span>
                </button>
            </li>
        <?php endif; ?>
    </ul>

    <div class="tab-content" id="marketSettingsTabContent">
        <div class="tab-pane fade <?= $tab === 'general' ? 'show active' : ''; ?>" id="tab-general" role="tabpanel" aria-labelledby="general-tab">
            <form method="post" action="<?= base_url('public-market/settings'); ?>" class="card shadow-sm">
                <?= csrf_field(); ?>
                <div class="card-body">
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="setting-market-name">Market name</label>
                            <input class="form-control" id="setting-market-name" name="market_name" maxlength="150" value="<?= esc(old('market_name', $settings['market_name'] ?? 'Paete Public Market')); ?>" <?= $canManageSettings ? 'required' : 'readonly'; ?>>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="setting-market-address">Market address</label>
                            <input class="form-control" id="setting-market-address" name="market_address" maxlength="255" value="<?= esc(old('market_address', $settings['market_address'] ?? '')); ?>" <?= $canManageSettings ? '' : 'readonly'; ?>>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="setting-office-name">Office / department name</label>
                            <input class="form-control" id="setting-office-name" name="office_name" maxlength="180" value="<?= esc(old('office_name', $settings['office_name'] ?? '')); ?>" <?= $canManageSettings ? '' : 'readonly'; ?>>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="setting-administrator">Market administrator / signatory</label>
                            <input class="form-control" id="setting-administrator" name="market_administrator" maxlength="150" value="<?= esc(old('market_administrator', $settings['market_administrator'] ?? '')); ?>" <?= $canManageSettings ? '' : 'readonly'; ?>>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="setting-signatory-title">Signatory title</label>
                            <input class="form-control" id="setting-signatory-title" name="signatory_title" maxlength="120" value="<?= esc(old('signatory_title', $settings['signatory_title'] ?? '')); ?>" <?= $canManageSettings ? '' : 'readonly'; ?>>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label" for="setting-currency">Currency symbol</label>
                            <input class="form-control" id="setting-currency" name="currency_symbol" maxlength="10" value="<?= esc(old('currency_symbol', $settings['currency_symbol'] ?? '₱')); ?>" <?= $canManageSettings ? 'required' : 'readonly'; ?>>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="setting-default-rent">Default monthly rent</label>
                            <input class="form-control" id="setting-default-rent" name="default_monthly_rent" type="number" min="0" step="0.01" value="<?= esc(old('default_monthly_rent', $settings['default_monthly_rent'] ?? '0.00')); ?>" <?= $canManageSettings ? 'required' : 'readonly'; ?>>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label" for="setting-lease-months">Default lease term (months)</label>
                            <input class="form-control" id="setting-lease-months" name="default_lease_term_months" type="number" min="0" max="120" value="<?= esc(old('default_lease_term_months', $settings['default_lease_term_months'] ?? '12')); ?>" <?= $canManageSettings ? 'required' : 'readonly'; ?>>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label" for="setting-notice-days">Expiry notice window (days)</label>
                            <input class="form-control" id="setting-notice-days" name="lease_expiry_notice_days" type="number" min="1" max="365" value="<?= esc(old('lease_expiry_notice_days', $settings['lease_expiry_notice_days'] ?? '30')); ?>" <?= $canManageSettings ? 'required' : 'readonly'; ?>>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label" for="setting-doc-mb">Max upload size (MB)</label>
                            <input class="form-control" id="setting-doc-mb" name="document_max_mb" type="number" min="1" max="50" value="<?= esc(old('document_max_mb', $settings['document_max_mb'] ?? '10')); ?>" <?= $canManageSettings ? 'required' : 'readonly'; ?>>
                        </div>
                        <div class="col-12">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="setting-open-ended" name="allow_open_ended_leases" value="1" <?= ($settings['allow_open_ended_leases'] ?? '1') === '1' ? 'checked' : ''; ?> <?= $canManageSettings ? '' : 'disabled'; ?>>
                                <label class="form-check-label" for="setting-open-ended">Allow open-ended stall leases (optional lease end date)</label>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="setting-default-terms">Default lease terms &amp; conditions</label>
                            <textarea class="form-control" id="setting-default-terms" name="default_lease_terms" rows="3" maxlength="2000" <?= $canManageSettings ? '' : 'readonly'; ?>><?= esc(old('default_lease_terms', $settings['default_lease_terms'] ?? '')); ?></textarea>
                        </div>
                    </div>
                </div>
                <?php if ($canManageSettings): ?>
                    <div class="card-footer d-flex justify-content-end">
                        <button type="submit" class="btn btn-primary">Save settings</button>
                    </div>
                <?php endif; ?>
            </form>
        </div>

        <?php if ($canViewStalls): ?>
            <div class="tab-pane fade <?= $tab === 'sections' ? 'show active' : ''; ?>" id="tab-sections" role="tabpanel" aria-labelledby="sections-tab">
                <div class="card shadow-sm">
                    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <h2 class="h5 mb-0">Market Sections</h2>
                            <div class="small text-secondary">Organize stalls into active market sections.</div>
                        </div>
                        <?php if ($canManageStalls): ?>
                            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#sectionModal" data-mode="create">
                                <i data-feather="plus" aria-hidden="true"></i>
                                <span>Add section</span>
                            </button>
                        <?php endif; ?>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table id="market-sections-table" class="table table-sm table-hover align-middle data-table w-100">
                                <thead>
                                    <tr>
                                        <th>Section</th>
                                        <th>Description</th>
                                        <th>Stalls</th>
                                        <th>Status</th>
                                        <th class="text-end actions-column">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($sections as $section): ?>
                                        <?php $isActive = (int) $section['active'] === 1; ?>
                                        <tr>
                                            <td class="fw-semibold"><?= esc($section['name']); ?></td>
                                            <td><?= esc($section['description'] ?? '—'); ?></td>
                                            <td><?= number_format((int) $section['stall_count']); ?></td>
                                            <td>
                                                <span class="badge <?= $isActive ? 'text-bg-success' : 'text-bg-secondary'; ?>">
                                                    <?= $isActive ? 'Active' : 'Inactive'; ?>
                                                </span>
                                            </td>
                                            <td class="text-end text-nowrap">
                                                <?php if ($canManageStalls): ?>
                                                    <div class="app-table-actions">
                                                        <button
                                                            type="button"
                                                            class="btn btn-sm btn-outline-primary"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#sectionModal"
                                                            data-mode="edit"
                                                            data-id="<?= (int) $section['id']; ?>"
                                                            data-name="<?= esc($section['name'], 'attr'); ?>"
                                                            data-description="<?= esc($section['description'] ?? '', 'attr'); ?>"
                                                            data-active="<?= $isActive ? '1' : '0'; ?>"
                                                        >
                                                            <i data-feather="edit-2" aria-hidden="true"></i>
                                                            <span>Edit</span>
                                                        </button>
                                                    </div>
                                                <?php else: ?>
                                                    <span class="text-secondary small">—</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>

            <div class="tab-pane fade <?= $tab === 'stalls' ? 'show active' : ''; ?>" id="tab-stalls" role="tabpanel" aria-labelledby="stalls-tab">
                <div class="card shadow-sm">
                    <div class="card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <h2 class="h5 mb-0">Market Stalls</h2>
                            <div class="small text-secondary">Manage stall numbers, types, floor area, and occupancy.</div>
                        </div>
                        <?php if ($canManageStalls): ?>
                            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#stallModal" data-mode="create">
                                <i data-feather="plus" aria-hidden="true"></i>
                                <span>Add stall</span>
                            </button>
                        <?php endif; ?>
                    </div>
                    <div class="card-body">
                        <div class="table-responsive">
                            <table id="market-stalls-table" class="table table-sm table-hover align-middle data-table w-100">
                                <thead>
                                    <tr>
                                        <th>Section</th>
                                        <th>Stall</th>
                                        <th>Type</th>
                                        <th>Area (m²)</th>
                                        <th>Occupancy</th>
                                        <th>Tenant</th>
                                        <th class="text-end actions-column">Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($stalls as $stall): ?>
                                        <?php $isOccupied = strtolower((string) $stall['status']) === 'occupied'; ?>
                                        <tr>
                                            <td><?= esc($stall['section_name']); ?></td>
                                            <td class="fw-semibold"><?= esc($stall['stall_number']); ?></td>
                                            <td><?= esc($stall['stall_type'] ?? '—'); ?></td>
                                            <td><?= $stall['area_sqm'] !== null && $stall['area_sqm'] !== '' ? number_format((float) $stall['area_sqm'], 2) : '—'; ?></td>
                                            <td>
                                                <span class="badge <?= $isOccupied ? 'text-bg-warning' : 'text-bg-success'; ?>">
                                                    <?= esc(ucfirst($stall['status'])); ?>
                                                </span>
                                            </td>
                                            <td><?= esc($stall['tenant_name'] ?? '—'); ?></td>
                                            <td class="text-end text-nowrap">
                                                <?php if ($canManageStalls): ?>
                                                    <div class="app-table-actions">
                                                        <button
                                                            type="button"
                                                            class="btn btn-sm btn-outline-primary"
                                                            data-bs-toggle="modal"
                                                            data-bs-target="#stallModal"
                                                            data-mode="edit"
                                                            data-id="<?= (int) $stall['id']; ?>"
                                                            data-section-id="<?= (int) $stall['section_id']; ?>"
                                                            data-stall-number="<?= esc($stall['stall_number'], 'attr'); ?>"
                                                            data-stall-type="<?= esc($stall['stall_type'] ?? '', 'attr'); ?>"
                                                            data-area-sqm="<?= esc($stall['area_sqm'] ?? '', 'attr'); ?>"
                                                        >
                                                            <i data-feather="edit-2" aria-hidden="true"></i>
                                                            <span>Edit</span>
                                                        </button>
                                                    </div>
                                                <?php else: ?>
                                                    <span class="text-secondary small">—</span>
                                                <?php endif; ?>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php if ($canManageStalls): ?>
    <div class="modal fade app-form-modal" id="sectionModal" tabindex="-1" aria-labelledby="sectionModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <form method="post" action="<?= base_url('public-market/sections'); ?>" id="sectionModalForm" class="modal-content">
                <?= csrf_field(); ?>
                <div class="modal-header">
                    <h2 class="modal-title h5 mb-0" id="sectionModalLabel">Add section</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" for="modal-section-name">Section name</label>
                        <input class="form-control" id="modal-section-name" name="name" maxlength="120" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="modal-section-description">Description</label>
                        <textarea class="form-control" id="modal-section-description" name="description" rows="2" maxlength="500"></textarea>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="modal-section-active" name="active" value="1" checked>
                        <label class="form-check-label" for="modal-section-active">Active</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="sectionModalSubmit">Save section</button>
                </div>
            </form>
        </div>
    </div>

    <div class="modal fade app-form-modal" id="stallModal" tabindex="-1" aria-labelledby="stallModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <form method="post" action="<?= base_url('public-market/stalls'); ?>" id="stallModalForm" class="modal-content">
                <?= csrf_field(); ?>
                <div class="modal-header">
                    <h2 class="modal-title h5 mb-0" id="stallModalLabel">Add stall</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" for="modal-stall-section">Section</label>
                        <select class="form-select" id="modal-stall-section" name="section_id" required>
                            <option value="">Choose section</option>
                            <?php foreach ($sections as $s): ?>
                                <option value="<?= (int) $s['id']; ?>"><?= esc($s['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="modal-stall-number">Stall number</label>
                        <input class="form-control" id="modal-stall-number" name="stall_number" maxlength="60" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="modal-stall-type">Type</label>
                        <input class="form-control" id="modal-stall-type" name="stall_type" maxlength="100" placeholder="e.g. Dry Goods, Wet Market">
                    </div>
                    <div class="mb-0">
                        <label class="form-label" for="modal-stall-area">Area (m²)</label>
                        <input class="form-control" id="modal-stall-area" name="area_sqm" type="number" min="0.01" step="0.01">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary" id="stallModalSubmit">Save stall</button>
                </div>
            </form>
        </div>
    </div>
<?php endif; ?>
<?= $this->endSection(); ?>

<?= $this->section('javascript'); ?>
<?php if ($canManageStalls): ?>
<script <?= csp_script_nonce() ?>>
    document.addEventListener('DOMContentLoaded', function () {
        const sectionBaseUrl = <?= json_encode(base_url('public-market/sections')); ?>;
        const stallBaseUrl = <?= json_encode(base_url('public-market/stalls')); ?>;

        const sectionModal = document.getElementById('sectionModal');
        if (sectionModal) {
            sectionModal.addEventListener('show.bs.modal', function (event) {
                const btn = event.relatedTarget;
                const mode = btn ? btn.getAttribute('data-mode') : 'create';
                const form = document.getElementById('sectionModalForm');
                const title = document.getElementById('sectionModalLabel');
                const nameInput = document.getElementById('modal-section-name');
                const descInput = document.getElementById('modal-section-description');
                const activeInput = document.getElementById('modal-section-active');

                if (mode === 'edit' && btn) {
                    const id = btn.getAttribute('data-id');
                    form.action = sectionBaseUrl + '/' + id;
                    title.textContent = 'Edit section';
                    nameInput.value = btn.getAttribute('data-name') || '';
                    descInput.value = btn.getAttribute('data-description') || '';
                    activeInput.checked = btn.getAttribute('data-active') === '1';
                } else {
                    form.action = sectionBaseUrl;
                    title.textContent = 'Add section';
                    nameInput.value = '';
                    descInput.value = '';
                    activeInput.checked = true;
                }
            });
        }

        const stallModal = document.getElementById('stallModal');
        if (stallModal) {
            stallModal.addEventListener('show.bs.modal', function (event) {
                const btn = event.relatedTarget;
                const mode = btn ? btn.getAttribute('data-mode') : 'create';
                const form = document.getElementById('stallModalForm');
                const title = document.getElementById('stallModalLabel');
                const sectionSelect = document.getElementById('modal-stall-section');
                const numberInput = document.getElementById('modal-stall-number');
                const typeInput = document.getElementById('modal-stall-type');
                const areaInput = document.getElementById('modal-stall-area');

                if (mode === 'edit' && btn) {
                    const id = btn.getAttribute('data-id');
                    form.action = stallBaseUrl + '/' + id;
                    title.textContent = 'Edit stall';
                    sectionSelect.value = btn.getAttribute('data-section-id') || '';
                    numberInput.value = btn.getAttribute('data-stall-number') || '';
                    typeInput.value = btn.getAttribute('data-stall-type') || '';
                    areaInput.value = btn.getAttribute('data-area-sqm') || '';
                } else {
                    form.action = stallBaseUrl;
                    title.textContent = 'Add stall';
                    sectionSelect.value = '';
                    numberInput.value = '';
                    typeInput.value = '';
                    areaInput.value = '';
                }
            });
        }
    });
</script>
<?php endif; ?>
<?= $this->endSection(); ?>
