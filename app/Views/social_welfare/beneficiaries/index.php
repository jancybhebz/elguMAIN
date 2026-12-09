<?php $this->extend('layouts/main'); ?>

<?= $this->section('content'); ?>
<?php
$perms = $swPermissions ?? [];
$canManage = in_array('sw.beneficiaries.manage', $perms, true);
$canUpload = in_array('sw.documents.manage', $perms, true);
$canViewDocs = in_array('sw.documents.view', $perms, true);
$sectorOptions = ['Senior', 'PWD', 'Solo Parent', 'Indigent', '4Ps', 'IP'];
?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">Social Welfare Registry</div>
            <h1 class="app-header__title">Beneficiaries &amp; Household Profiles</h1>
        </div>
        <div class="app-header__actions">
            <?php if ($canManage): ?>
                <button type="button" class="btn btn-primary" id="btnAddBeneficiary">
                    <i data-feather="user-plus" aria-hidden="true"></i>
                    <span>Register Beneficiary</span>
                </button>
            <?php endif; ?>
        </div>
    </header>

    <div class="card shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle data-table w-100">
                    <thead class="table-light">
                        <tr>
                            <th>ID / PhilSys No.</th>
                            <th>Full Name</th>
                            <th>Birthdate</th>
                            <th>Barangay</th>
                            <th>Vulnerability Sectors</th>
                            <th class="text-end">Monthly Income</th>
                            <th class="actions-column text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($beneficiaries as $b): ?>
                            <?php $tags = json_decode((string) ($b['vulnerability_tags'] ?? '[]'), true) ?: []; ?>
                            <tr>
                                <td><span class="text-muted small"><?= esc($b['unique_id_no'] ?: '—'); ?></span></td>
                                <td class="fw-semibold"><?= esc($b['last_name'] . ', ' . $b['first_name'] . ($b['middle_name'] ? ' ' . $b['middle_name'] : '')); ?></td>
                                <td><?= esc($b['birthdate']); ?></td>
                                <td><?= esc($b['barangay_name'] ?: '—'); ?></td>
                                <td>
                                    <?php foreach ($tags as $tag): ?>
                                        <span class="badge bg-info text-dark me-1"><?= esc($tag); ?></span>
                                    <?php endforeach; ?>
                                </td>
                                <td class="text-end">₱<?= number_format((float) $b['monthly_income'], 2); ?></td>
                                <td class="text-end text-nowrap">
                                    <button type="button" class="btn btn-sm btn-outline-primary btn-view-beneficiary" data-id="<?= (int) $b['id']; ?>">
                                        <i data-feather="folder" aria-hidden="true"></i> Profile &amp; Vault
                                    </button>
                                    <?php if ($canManage): ?>
                                        <button type="button" class="btn btn-sm btn-outline-secondary btn-edit-beneficiary" data-id="<?= (int) $b['id']; ?>">
                                            <i data-feather="edit-2" aria-hidden="true"></i> Edit
                                        </button>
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

<!-- Add / Edit Beneficiary Modal -->
<div class="modal fade app-form-modal" id="beneficiaryModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form method="post" action="<?= base_url('social-welfare/beneficiaries/save'); ?>" class="modal-content" id="beneficiaryForm">
            <?= csrf_field(); ?>
            <input type="hidden" name="id" id="bf_id" value="">
            <input type="hidden" name="cims_citizen_id" id="bf_cims_id" value="">
            <div class="modal-header">
                <h5 class="modal-title" id="beneficiaryModalTitle">Register Beneficiary</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="dedupWarning" class="alert alert-warning d-none">
                    <strong>Potential Duplicate Detected!</strong>
                    <ul class="mb-2 mt-1 small" id="dedupList"></ul>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="confirm_duplicate" value="1" id="bf_confirm_dup">
                        <label class="form-check-label small fw-semibold" for="bf_confirm_dup">I verified this is a distinct person and want to save anyway.</label>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label small text-muted">Optional: Link from CIMS Citizen Registry</label>
                    <div class="input-group input-group-sm">
                        <input type="text" class="form-control" id="cimsQuickSearch" placeholder="Type citizen name or CIMS ID (min 2 chars)..." autocomplete="off">
                        <button type="button" class="btn btn-outline-secondary" id="btnCimsSearch">Search CIMS</button>
                    </div>
                    <div id="cimsLinkedBadge" class="alert alert-info py-1 px-2 mt-1 mb-0 small d-none d-flex justify-content-between align-items-center">
                        <span id="cimsLinkedText"></span>
                        <button type="button" class="btn-close btn-sm" id="btnUnlinkCims" aria-label="Unlink"></button>
                    </div>
                    <div id="cimsSearchResults" class="list-group mt-1"></div>
                </div>

                <div class="row g-3">
                    <div class="col-md-4">
                        <label class="form-label">PhilSys / National ID No.</label>
                        <input type="text" class="form-control dedup-trigger" name="unique_id_no" id="bf_unique_id_no">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">First Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control dedup-trigger" name="first_name" id="bf_first_name" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Middle Name</label>
                        <input type="text" class="form-control" name="middle_name" id="bf_middle_name">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Last Name <span class="text-danger">*</span></label>
                        <input type="text" class="form-control dedup-trigger" name="last_name" id="bf_last_name" required>
                    </div>
                    <div class="col-md-2">
                        <label class="form-label">Suffix</label>
                        <input type="text" class="form-control" name="suffix" id="bf_suffix">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Birthdate <span class="text-danger">*</span></label>
                        <input type="date" class="form-control dedup-trigger" name="birthdate" id="bf_birthdate" required>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Sex</label>
                        <select class="form-select" name="sex" id="bf_sex">
                            <option value="Female">Female</option>
                            <option value="Male">Male</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Civil Status</label>
                        <select class="form-select" name="civil_status" id="bf_civil_status">
                            <option value="Single">Single</option>
                            <option value="Married">Married</option>
                            <option value="Widowed">Widowed</option>
                            <option value="Separated">Separated</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Contact No.</label>
                        <input type="text" class="form-control" name="contact_no" id="bf_contact_no">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Barangay</label>
                        <select class="form-select" name="barangay_id" id="bf_barangay_id">
                            <option value="">-- Select Barangay --</option>
                            <?php foreach ($barangays as $brgy): ?>
                                <option value="<?= (int) $brgy['id']; ?>"><?= esc($brgy['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Street / Purok Address</label>
                        <input type="text" class="form-control" name="address_line" id="bf_address_line">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Occupation</label>
                        <input type="text" class="form-control" name="occupation" id="bf_occupation">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Monthly Income (PHP)</label>
                        <input type="number" step="0.01" min="0" class="form-control" name="monthly_income" id="bf_monthly_income" value="0.00">
                    </div>
                    <div class="col-12">
                        <label class="form-label d-block">Vulnerability Sectors</label>
                        <div class="d-flex flex-wrap gap-3">
                            <?php foreach ($sectorOptions as $sector): ?>
                                <div class="form-check">
                                    <input class="form-check-input bf-tag" type="checkbox" name="vulnerability_tags[]" value="<?= esc($sector); ?>" id="tag_<?= md5($sector); ?>">
                                    <label class="form-check-label" for="tag_<?= md5($sector); ?>"><?= esc($sector); ?></label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save Beneficiary</button>
            </div>
        </form>
    </div>
</div>

<!-- Beneficiary Profile, Household & Document Vault Modal -->
<div class="modal fade" id="profileModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="profileModalTitle">Beneficiary Profile</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="profileCooldownBanner" class="alert d-none mb-3"></div>
                <ul class="nav nav-tabs mb-3" role="tablist">
                    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabHousehold" type="button">Household Composition</button></li>
                    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabVault" type="button">Document Vault</button></li>
                    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabHistory" type="button">Assistance History</button></li>
                </ul>

                <div class="tab-content">
                    <div class="tab-pane fade show active" id="tabHousehold">
                        <?php if ($canManage): ?>
                            <form id="householdForm" class="row g-2 mb-3 align-items-end">
                                <div class="col-md-3"><label class="form-label small">Full Name</label><input type="text" name="full_name" class="form-control form-control-sm" required></div>
                                <div class="col-md-2"><label class="form-label small">Relationship</label><input type="text" name="relationship" class="form-control form-control-sm" placeholder="Spouse, Child" required></div>
                                <div class="col-md-1"><label class="form-label small">Age</label><input type="number" name="age" class="form-control form-control-sm" min="0" value="0"></div>
                                <div class="col-md-2"><label class="form-label small">Occupation</label><input type="text" name="occupation" class="form-control form-control-sm"></div>
                                <div class="col-md-2"><label class="form-label small">Income (PHP)</label><input type="number" step="0.01" name="monthly_income" class="form-control form-control-sm" value="0"></div>
                                <div class="col-md-2"><button type="submit" class="btn btn-sm btn-primary w-100">Add Member</button></div>
                            </form>
                        <?php endif; ?>
                        <table class="table table-sm table-bordered">
                            <thead class="table-light"><tr><th>Name</th><th>Relationship</th><th>Age</th><th>Occupation</th><th class="text-end">Income</th><th></th></tr></thead>
                            <tbody id="householdTableBody"></tbody>
                        </table>
                    </div>

                    <div class="tab-pane fade" id="tabVault">
                        <?php if ($canUpload): ?>
                            <form id="vaultUploadForm" enctype="multipart/form-data" class="row g-2 mb-3 align-items-end">
                                <div class="col-md-4">
                                    <label class="form-label small">Document Type</label>
                                    <select name="document_type" class="form-select form-select-sm">
                                        <option value="valid_id">Valid Government ID</option>
                                        <option value="indigency">Certificate of Indigency</option>
                                        <option value="medical_abstract">Medical Abstract</option>
                                        <option value="hospital_bill">Hospital Bill</option>
                                        <option value="other">Other Supporting Document</option>
                                    </select>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small">File (PDF, JPEG, PNG — max 10MB)</label>
                                    <input type="file" name="document" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png" required>
                                </div>
                                <div class="col-md-2"><button type="submit" class="btn btn-sm btn-primary w-100">Upload</button></div>
                            </form>
                        <?php endif; ?>
                        <table class="table table-sm table-bordered">
                            <thead class="table-light"><tr><th>Type</th><th>Filename</th><th>Size</th><th>Uploaded</th><th>Actions</th></tr></thead>
                            <tbody id="vaultTableBody"></tbody>
                        </table>
                    </div>

                    <div class="tab-pane fade" id="tabHistory">
                        <table class="table table-sm table-bordered">
                            <thead class="table-light"><tr><th>Control No.</th><th>Type</th><th class="text-end">Requested</th><th class="text-end">Approved</th><th>Status</th><th>Disbursed At</th></tr></thead>
                            <tbody id="historyTableBody"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection(); ?>

<?= $this->section('javascript'); ?>
<script <?= csp_script_nonce() ?>>
$(function () {
    const csrfName = '<?= csrf_token(); ?>';
    const csrfHash = '<?= csrf_hash(); ?>';
    const baseUrl = '<?= rtrim(base_url('social-welfare'), '/'); ?>';
    const canManage = <?= $canManage ? 'true' : 'false'; ?>;
    const canViewDocs = <?= $canViewDocs ? 'true' : 'false'; ?>;
    const canUpload = <?= $canUpload ? 'true' : 'false'; ?>;

    const bfModal = new bootstrap.Modal('#beneficiaryModal');
    const profModal = new bootstrap.Modal('#profileModal');
    let activeBeneficiaryId = 0;

    function resetBeneficiaryForm() {
        $('#beneficiaryForm')[0].reset();
        $('#bf_id').val('');
        $('#bf_cims_id').val('');
        $('#cimsQuickSearch').val('');
        $('#cimsLinkedBadge').addClass('d-none');
        $('#dedupWarning').addClass('d-none');
        $('#dedupList').empty();
        $('#cimsSearchResults').empty();
        $('.bf-tag').prop('checked', false);
        $('#beneficiaryModalTitle').text('Register Beneficiary');
    }

    $('#btnAddBeneficiary').on('click', function () {
        resetBeneficiaryForm();
        bfModal.show();
    });

    $('.dedup-trigger').on('change blur', function () {
        const first = $('#bf_first_name').val().trim();
        const last = $('#bf_last_name').val().trim();
        const dob = $('#bf_birthdate').val().trim();
        const uid = $('#bf_unique_id_no').val().trim();
        if (!uid && (!first || !last || !dob)) return;

        $.post(baseUrl + '/beneficiaries/check-duplicate', {
            [csrfName]: csrfHash,
            id: $('#bf_id').val(),
            first_name: first,
            last_name: last,
            birthdate: dob,
            unique_id_no: uid
        }, function (res) {
            if (res.duplicates && res.duplicates.length > 0) {
                const list = $('#dedupList').empty();
                res.duplicates.forEach(d => {
                    list.append($('<li>').text(`${d.last_name}, ${d.first_name} (${d.birthdate}) — ${d.match_reason}`));
                });
                $('#dedupWarning').removeClass('d-none');
            } else {
                $('#dedupWarning').addClass('d-none');
            }
        });
    });

    let cimsSearchTimer = null;
    function runCimsSearch() {
        const q = $('#cimsQuickSearch').val().trim();
        const box = $('#cimsSearchResults').empty();
        if (q.length < 2) return;

        $.get(baseUrl + '/cims-search', { q }, function (res) {
            box.empty();
            const rows = res.results || [];
            if (rows.length === 0) {
                box.append('<div class="list-group-item py-1 small text-muted">No matching active CIMS citizens found.</div>');
                return;
            }
            rows.forEach(c => {
                const label = `${c.cid || 'N/A'} — ${c.last_name}, ${c.first_name}${c.middle_name ? ' ' + c.middle_name : ''} (${c.birth_date || 'No DOB'}${c.barangay_name ? ', ' + c.barangay_name : ''})`;
                const btn = $('<button type="button" class="list-group-item list-group-item-action py-1 small">')
                    .text(label)
                    .on('click', function () {
                        $('#bf_cims_id').val(c.id);
                        $('#cimsLinkedText').text('Linked to CIMS: ' + label);
                        $('#cimsLinkedBadge').removeClass('d-none');
                        $('#bf_first_name').val(c.first_name || '');
                        $('#bf_middle_name').val(c.middle_name || '');
                        $('#bf_last_name').val(c.last_name || '');
                        $('#bf_suffix').val(c.suffix || '');
                        if (c.birth_date) $('#bf_birthdate').val(c.birth_date);
                        if (c.sex) $('#bf_sex').val(c.sex);
                        if (c.civil_status) $('#bf_civil_status').val(c.civil_status);
                        if (c.barangay_id) $('#bf_barangay_id').val(c.barangay_id);
                        const addrParts = [c.house_no, c.street, c.purok].filter(Boolean);
                        if (addrParts.length > 0) $('#bf_address_line').val(addrParts.join(', '));
                        if (c.occupation) $('#bf_occupation').val(c.occupation);
                        box.empty();

                        $.get(baseUrl + '/cims-citizen/' + c.id, function (detailRes) {
                            if (detailRes.success && detailRes.citizen) {
                                const d = detailRes.citizen;
                                if (d.contact_no) $('#bf_contact_no').val(d.contact_no);
                                $('.bf-tag').prop('checked', false);
                                (d.vulnerability_tags || []).forEach(t => {
                                    $(`.bf-tag[value="${t}"]`).prop('checked', true);
                                });
                            }
                        });
                        $('#bf_birthdate').trigger('change');
                    });
                box.append(btn);
            });
        });
    }

    $('#btnCimsSearch').on('click', runCimsSearch);
    $('#cimsQuickSearch').on('input', function () {
        clearTimeout(cimsSearchTimer);
        cimsSearchTimer = setTimeout(runCimsSearch, 250);
    }).on('keydown', function (e) {
        if (e.key === 'Enter') {
            e.preventDefault();
            runCimsSearch();
        }
    });
    $('#btnUnlinkCims').on('click', function () {
        $('#bf_cims_id').val('');
        $('#cimsLinkedBadge').addClass('d-none');
    });

    $(document).on('click', '.btn-edit-beneficiary', function () {
        const id = $(this).data('id');
        resetBeneficiaryForm();
        $.get(baseUrl + '/beneficiaries/' + id, function (res) {
            if (!res.success) return;
            const b = res.beneficiary;
            $('#beneficiaryModalTitle').text('Edit Beneficiary');
            $('#bf_id').val(b.id);
            $('#bf_cims_id').val(b.cims_citizen_id || '');
            if (b.cims_citizen_id) {
                $('#cimsLinkedText').text('Linked to CIMS Citizen ID #' + b.cims_citizen_id);
                $('#cimsLinkedBadge').removeClass('d-none');
            }
            $('#bf_unique_id_no').val(b.unique_id_no || '');
            $('#bf_first_name').val(b.first_name);
            $('#bf_middle_name').val(b.middle_name || '');
            $('#bf_last_name').val(b.last_name);
            $('#bf_suffix').val(b.suffix || '');
            $('#bf_birthdate').val(b.birthdate);
            $('#bf_sex').val(b.sex);
            $('#bf_civil_status').val(b.civil_status);
            $('#bf_contact_no').val(b.contact_no || '');
            $('#bf_barangay_id').val(b.barangay_id || '');
            $('#bf_address_line').val(b.address_line || '');
            $('#bf_occupation').val(b.occupation || '');
            $('#bf_monthly_income').val(b.monthly_income || '0.00');
            (b.vulnerability_tags || []).forEach(t => {
                $(`.bf-tag[value="${t}"]`).prop('checked', true);
            });
            bfModal.show();
        });
    });

    function loadProfile(id) {
        activeBeneficiaryId = id;
        $.get(baseUrl + '/beneficiaries/' + id, function (res) {
            if (!res.success) return;
            const b = res.beneficiary;
            $('#profileModalTitle').text(`${b.last_name}, ${b.first_name} — ${b.barangay_name || 'No Barangay'}`);

            const banner = $('#profileCooldownBanner');
            if (res.cooldown && !res.cooldown.eligible) {
                banner.removeClass('d-none alert-success').addClass('alert-warning').text(res.cooldown.reason);
            } else {
                banner.removeClass('d-none alert-warning').addClass('alert-success').text('Eligible for AICS assistance (no payout within the last 90 days).');
            }

            const hmBody = $('#householdTableBody').empty();
            (res.household_members || []).forEach(m => {
                const delBtn = canManage ? `<button type="button" class="btn btn-sm btn-outline-danger btn-del-hm" data-id="${m.id}">Remove</button>` : '';
                hmBody.append(`<tr><td>${$('<div>').text(m.full_name).html()}</td><td>${$('<div>').text(m.relationship).html()}</td><td>${m.age}</td><td>${$('<div>').text(m.occupation || '').html()}</td><td class="text-end">₱${Number(m.monthly_income || 0).toFixed(2)}</td><td class="text-end">${delBtn}</td></tr>`);
            });

            const docBody = $('#vaultTableBody').empty();
            (res.documents || []).forEach(d => {
                let actions = '';
                if (canViewDocs) {
                    actions += `<a class="btn btn-sm btn-outline-primary me-1" target="_blank" href="${baseUrl}/documents/${d.id}/download?inline=1">View</a>`;
                    actions += `<a class="btn btn-sm btn-outline-secondary me-1" href="${baseUrl}/documents/${d.id}/download">Download</a>`;
                }
                if (canUpload) {
                    actions += `<button type="button" class="btn btn-sm btn-outline-danger btn-del-doc" data-id="${d.id}">Delete</button>`;
                }
                docBody.append(`<tr><td>${$('<div>').text(d.document_type).html()}</td><td>${$('<div>').text(d.original_name).html()}</td><td>${Math.round((d.file_size || 0)/1024)} KB</td><td>${d.created_at}</td><td>${actions}</td></tr>`);
            });

            const histBody = $('#historyTableBody').empty();
            (res.assistance_history || []).forEach(r => {
                histBody.append(`<tr><td>${$('<div>').text(r.control_no).html()}</td><td>${$('<div>').text(r.assistance_type).html()}</td><td class="text-end">₱${Number(r.amount_requested).toFixed(2)}</td><td class="text-end">₱${Number(r.amount_approved).toFixed(2)}</td><td>${r.status}</td><td>${r.disbursed_at || '—'}</td></tr>`);
            });
            profModal.show();
        });
    }

    $(document).on('click', '.btn-view-beneficiary', function () {
        loadProfile($(this).data('id'));
    });

    $('#householdForm').on('submit', function (e) {
        e.preventDefault();
        const data = $(this).serialize() + `&${encodeURIComponent(csrfName)}=${encodeURIComponent(csrfHash)}`;
        $.post(baseUrl + '/beneficiaries/' + activeBeneficiaryId + '/household-members', data, function (res) {
            if (res.success) {
                $('#householdForm')[0].reset();
                loadProfile(activeBeneficiaryId);
            }
        });
    });

    $(document).on('click', '.btn-del-hm', function () {
        const mid = $(this).data('id');
        $.post(baseUrl + '/household-members/' + mid + '/delete', { [csrfName]: csrfHash }, function () {
            loadProfile(activeBeneficiaryId);
        });
    });

    $('#vaultUploadForm').on('submit', function (e) {
        e.preventDefault();
        const fd = new FormData(this);
        fd.append('entity_type', 'beneficiary');
        fd.append('entity_id', activeBeneficiaryId);
        fd.append(csrfName, csrfHash);
        $.ajax({
            url: baseUrl + '/documents/upload',
            type: 'POST',
            data: fd,
            processData: false,
            contentType: false,
            success: function (res) {
                if (res.success) {
                    $('#vaultUploadForm')[0].reset();
                    loadProfile(activeBeneficiaryId);
                } else {
                    alert(res.message || 'Upload failed.');
                }
            },
            error: function (xhr) {
                alert((xhr.responseJSON && xhr.responseJSON.message) || 'Upload failed.');
            }
        });
    });

    $(document).on('click', '.btn-del-doc', function () {
        if (!confirm('Delete this document permanently?')) return;
        $.post(baseUrl + '/documents/' + $(this).data('id') + '/delete', { [csrfName]: csrfHash }, function () {
            loadProfile(activeBeneficiaryId);
        });
    });
});
</script>
<?= $this->endSection(); ?>
