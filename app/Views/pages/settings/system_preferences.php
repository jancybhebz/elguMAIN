<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="page-heading">
    <div><h1 class="h3 mb-1">System Preferences</h1></div>
</div>

<ul class="nav nav-tabs management-tabs mt-3" id="systemPreferencesTabs" role="tablist">
    <li class="nav-item" role="presentation"><button class="nav-link active" id="application-tab" data-bs-toggle="tab" data-bs-target="#application-panel" type="button" role="tab" aria-controls="application-panel" aria-selected="true">Application</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link" id="offices-tab" data-bs-toggle="tab" data-bs-target="#offices-panel" type="button" role="tab" aria-controls="offices-panel" aria-selected="false">Offices</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link" id="barangays-tab" data-bs-toggle="tab" data-bs-target="#barangays-panel" type="button" role="tab" aria-controls="barangays-panel" aria-selected="false">Barangays</button></li>
</ul>

<div class="tab-content management-content">
    <section class="tab-pane fade show active" id="application-panel" role="tabpanel" aria-labelledby="application-tab" tabindex="0">
        <form action="<?= base_url('system-preferences/save'); ?>" method="post" enctype="multipart/form-data" class="mt-4" style="max-width:760px">
            <?= csrf_field(); ?>
            <div class="mb-3">
                <label for="applicationName" class="form-label">Application name</label>
                <input class="form-control" type="text" id="applicationName" name="applicationName" maxlength="150" value="<?= esc(old('applicationName', $SystemPreferences['application_name'])); ?>" required>
            </div>
            <div class="mb-3">
                <label for="versionNumber" class="form-label">Version number</label>
                <input class="form-control" type="text" id="versionNumber" name="versionNumber" maxlength="30" value="<?= esc(old('versionNumber', $SystemPreferences['version_number'])); ?>" required>
            </div>
            <div class="mb-3">
                <label for="applicationLogo" class="form-label">Application logo</label>
                <input class="form-control" type="file" id="applicationLogo" name="applicationLogo" accept="image/png,image/jpeg,image/gif,image/webp">
                <div class="form-text">PNG, JPEG, GIF, or WebP; maximum 2 MB. A favicon is generated automatically.</div>
                <?php if (! empty($SystemPreferences['logo_path'])) : ?>
                    <div class="mt-3"><img src="<?= esc(base_url($SystemPreferences['logo_path']), 'attr'); ?>" alt="Current application logo" style="max-width:240px;max-height:96px;object-fit:contain"></div>
                <?php endif; ?>
            </div>
            <div class="mb-4">
                <label for="footerText" class="form-label">Footer text</label>
                <input class="form-control" type="text" id="footerText" name="footerText" maxlength="500" value="<?= esc(old('footerText', $SystemPreferences['footer_text'])); ?>">
            </div>
            <button type="submit" class="btn btn-primary">Save preferences</button>
        </form>
    </section>

    <section class="tab-pane fade" id="offices-panel" role="tabpanel" aria-labelledby="offices-tab" tabindex="0">
        <div class="section-heading">
            <h2 class="h5 mb-0">Offices</h2>
            <button type="button" class="btn btn-primary btn-sm" id="addOfficeButton" data-bs-toggle="modal" data-bs-target="#officeModal">Add office</button>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle data-table" id="officesTable" width="100%">
                <thead><tr><th>Office</th><th>Status</th><th>Accounts</th><th class="actions-column">Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($Offices as $office) : ?>
                        <tr>
                            <td><?= esc($office['office_name']); ?></td>
                            <td><?= esc(ucfirst($office['status'])); ?></td>
                            <td><?= esc($office['account_count'] ?? ''); ?></td>
                            <td class="text-nowrap">
                                <button type="button" class="btn btn-outline-primary btn-sm edit-office" data-bs-toggle="modal" data-bs-target="#officeModal" data-id="<?= esc($office['id']); ?>" data-name="<?= esc($office['office_name'], 'attr'); ?>" data-status="<?= esc($office['status'], 'attr'); ?>">Edit</button>
                                <form action="<?= base_url('system-preferences/offices/delete/' . $office['id']); ?>" method="post" class="d-inline" data-confirm="Delete this office? Accounts assigned to it must be reassigned first.">
                                    <?= csrf_field(); ?>
                                    <input type="hidden" name="_method" value="DELETE"><button type="submit" class="btn btn-outline-danger btn-sm">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
    <section class="tab-pane fade" id="barangays-panel" role="tabpanel" aria-labelledby="barangays-tab" tabindex="0">
        <div class="section-heading">
            <h2 class="h5 mb-0">Barangays</h2>
            <button type="button" class="btn btn-primary btn-sm" id="addBarangayButton" data-bs-toggle="modal" data-bs-target="#barangayModal">Add barangay</button>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle data-table" id="barangaysTable" width="100%">
                <thead><tr><th>Barangay</th><th>PSGC code</th><th>Status</th><th class="actions-column">Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($Barangays as $barangay) : ?>
                        <tr>
                            <td><?= esc($barangay['name']); ?></td>
                            <td><?= esc($barangay['official_code'] ?? '—'); ?></td>
                            <td><?= ! empty($barangay['active']) ? 'Active' : 'Inactive'; ?></td>
                            <td class="text-nowrap">
                                <button type="button" class="btn btn-outline-primary btn-sm edit-barangay" data-bs-toggle="modal" data-bs-target="#barangayModal" data-id="<?= esc($barangay['id']); ?>" data-name="<?= esc($barangay['name'], 'attr'); ?>" data-code="<?= esc($barangay['official_code'] ?? '', 'attr'); ?>" data-status="<?= ! empty($barangay['active']) ? 'active' : 'inactive'; ?>">Edit</button>
                                <form action="<?= base_url('system-preferences/barangays/delete/' . $barangay['id']); ?>" method="post" class="d-inline" data-confirm="Remove this barangay? It will be deactivated if existing addresses use it.">
                                    <?= csrf_field(); ?>
                                    <input type="hidden" name="_method" value="DELETE"><button type="submit" class="btn btn-outline-danger btn-sm">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<div class="modal fade" id="officeModal" tabindex="-1" aria-labelledby="officeModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <form action="<?= base_url('system-preferences/offices/create'); ?>" method="post" id="officeForm">
            <?= csrf_field(); ?>
            <div class="modal-header"><h2 class="modal-title fs-5" id="officeModalTitle">Add office</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body">
                <input type="hidden" name="officeID" id="officeID">
                <div class="mb-3"><label for="officeName" class="form-label">Office name</label><input class="form-control" type="text" id="officeName" name="officeName" maxlength="150" required></div>
                <div><label for="officeStatus" class="form-label">Status</label><select class="form-select" id="officeStatus" name="officeStatus" required><option value="active">Active</option><option value="inactive">Inactive</option></select></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary" id="officeSubmit">Create office</button></div>
        </form>
    </div></div>
</div>

<div class="modal fade" id="barangayModal" tabindex="-1" aria-labelledby="barangayModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <form action="<?= base_url('system-preferences/barangays/create'); ?>" method="post" id="barangayForm">
            <?= csrf_field(); ?>
            <div class="modal-header"><h2 class="modal-title fs-5" id="barangayModalTitle">Add barangay</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body">
                <input type="hidden" name="barangayID" id="barangayID">
                <div class="mb-3"><label for="barangayName" class="form-label">Barangay name</label><input class="form-control" type="text" id="barangayName" name="barangayName" maxlength="120" required></div>
                <div class="mb-3"><label for="barangayCode" class="form-label">PSGC code</label><input class="form-control" type="text" id="barangayCode" name="barangayCode" maxlength="30" inputmode="numeric"></div>
                <div><label for="barangayStatus" class="form-label">Status</label><select class="form-select" id="barangayStatus" name="barangayStatus" required><option value="active">Active</option><option value="inactive">Inactive</option></select></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary" id="barangaySubmit">Create barangay</button></div>
        </form>
    </div></div>
</div>
<?= $this->endSection(); ?>

<?= $this->section('javascript'); ?>
<script <?= csp_script_nonce() ?>>
$(function () {
    const officeModal = $('#officeModal');
    $('#addOfficeButton').on('click', function () {
        $('#officeForm').attr('action', '<?= base_url('system-preferences/offices/create'); ?>')[0].reset();
        $('#officeID').val('');
        $('#officeModalTitle').text('Add office');
        $('#officeSubmit').text('Create office');
    });
    $('.edit-office').on('click', function () {
        const office = $(this).data();
        $('#officeForm').attr('action', '<?= base_url('system-preferences/offices/update'); ?>');
        $('#officeModalTitle').text('Edit office');
        $('#officeSubmit').text('Save changes');
        $('#officeID').val(office.id);
        $('#officeName').val(office.name);
        $('#officeStatus').val(office.status);
    });
    $('#addBarangayButton').on('click', function () {
        $('#barangayForm').attr('action', '<?= base_url('system-preferences/barangays/create'); ?>')[0].reset();
        $('#barangayID').val('');
        $('#barangayModalTitle').text('Add barangay');
        $('#barangaySubmit').text('Create barangay');
    });
    $('.edit-barangay').on('click', function () {
        const barangay = $(this).data();
        $('#barangayForm').attr('action', '<?= base_url('system-preferences/barangays/update'); ?>');
        $('#barangayModalTitle').text('Edit barangay');
        $('#barangaySubmit').text('Save changes');
        $('#barangayID').val(barangay.id);
        $('#barangayName').val(barangay.name);
        $('#barangayCode').val(barangay.code);
        $('#barangayStatus').val(barangay.status);
    });
    if (window.location.hash === '#offices') {
        bootstrap.Tab.getOrCreateInstance(document.querySelector('#offices-tab')).show();
    }
    if (window.location.hash === '#barangays') {
        bootstrap.Tab.getOrCreateInstance(document.querySelector('#barangays-tab')).show();
    }
});
</script>
<?= $this->endSection(); ?>
