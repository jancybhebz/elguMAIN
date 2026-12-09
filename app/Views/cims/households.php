<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">CIMS</div>
            <h1 class="app-header__title">Households</h1>
        </div>
        <div class="app-header__actions">
            <?php if ($canManage) : ?>
                <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#cimsHouseholdFormModal">
                    <i data-feather="home" aria-hidden="true"></i>
                    <span>Register household</span>
                </button>
            <?php endif; ?>
        </div>
    </header>

    <section class="app-card">
        <div class="table-responsive">
            <table id="households-table" class="table table-hover align-middle w-100">
                <thead>
                    <tr>
                        <th>Household ID</th>
                        <th>Reference</th>
                        <th>Barangay</th>
                        <th>Members</th>
                        <th>Verification</th>
                        <th>Updated</th>
                        <th class="text-end actions-column">Actions</th>
                    </tr>
                </thead>
            </table>
        </div>
    </section>
</div>

<?php if ($canManage) : ?>
    <?= view('cims/household_form', ['embeddedModal' => true, 'citizens' => $citizens ?? [], 'barangays' => $barangays ?? []]); ?>
<?php endif; ?>

<div class="modal fade app-form-modal" id="householdViewModal" tabindex="-1" aria-labelledby="householdViewTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-xl modal-fullscreen-md-down">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <div class="app-eyebrow">CIMS · Household profile</div>
                    <h2 class="modal-title fs-5" id="householdViewTitle">Household details</h2>
                    <div class="small text-secondary" id="householdViewSubtitle"></div>
                </div>
                <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger d-none" id="householdViewError" role="alert"></div>
                <div class="text-secondary py-4 text-center" id="householdViewLoading">Loading household record…</div>
                <div class="d-none" id="householdViewContent">
                    <ul class="nav nav-tabs mb-3" role="tablist">
                        <li class="nav-item" role="presentation">
                            <button class="nav-link active" id="hh-modal-overview-tab" data-bs-toggle="tab" data-bs-target="#hh-modal-overview" type="button" role="tab" aria-controls="hh-modal-overview" aria-selected="true">Overview</button>
                        </li>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="hh-modal-members-tab" data-bs-toggle="tab" data-bs-target="#hh-modal-members" type="button" role="tab" aria-controls="hh-modal-members" aria-selected="false">Members</button>
                        </li>
                        <?php if ($canManage || $canTransfer) : ?>
                            <li class="nav-item" role="presentation">
                                <button class="nav-link" id="hh-modal-manage-tab" data-bs-toggle="tab" data-bs-target="#hh-modal-manage" type="button" role="tab" aria-controls="hh-modal-manage" aria-selected="false">Manage</button>
                            </li>
                        <?php endif; ?>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link" id="hh-modal-history-tab" data-bs-toggle="tab" data-bs-target="#hh-modal-history" type="button" role="tab" aria-controls="hh-modal-history" aria-selected="false">History</button>
                        </li>
                    </ul>

                    <div class="tab-content">
                        <div class="tab-pane fade show active" id="hh-modal-overview" role="tabpanel" aria-labelledby="hh-modal-overview-tab" tabindex="0">
                            <div class="row g-4">
                                <div class="col-12 col-lg-6">
                                    <h3 class="h6 text-secondary text-uppercase mb-2">Location &amp; status</h3>
                                    <dl class="row mb-0 small" id="hhOverviewLocation"></dl>
                                </div>
                                <div class="col-12 col-lg-6">
                                    <h3 class="h6 text-secondary text-uppercase mb-2">Household profile</h3>
                                    <dl class="row mb-0 small" id="hhOverviewProfile"></dl>
                                </div>
                            </div>
                        </div>

                        <div class="tab-pane fade" id="hh-modal-members" role="tabpanel" aria-labelledby="hh-modal-members-tab" tabindex="0">
                            <div class="table-responsive">
                                <table class="table table-hover table-sm align-middle mb-0">
                                    <thead>
                                        <tr>
                                            <th>Citizen</th>
                                            <th>Relationship</th>
                                            <th>Joined</th>
                                            <th>Left</th>
                                            <th>Status</th>
                                            <?php if ($canManage) : ?><th class="text-end">Action</th><?php endif; ?>
                                        </tr>
                                    </thead>
                                    <tbody id="hhMembersBody"></tbody>
                                </table>
                            </div>
                        </div>

                        <?php if ($canManage || $canTransfer) : ?>
                            <div class="tab-pane fade" id="hh-modal-manage" role="tabpanel" aria-labelledby="hh-modal-manage-tab" tabindex="0">
                                <div class="row g-4">
                                    <?php if ($canManage) : ?>
                                        <div class="col-12 col-lg-7">
                                            <h3 class="h6 mb-2">Add member</h3>
                                            <form method="post" id="hhAddMemberForm" class="row g-2 align-items-end mb-4">
                                                <?= csrf_field(); ?>
                                                <input type="hidden" name="return_to" value="households">
                                                <div class="col-12 col-md-7">
                                                    <label class="form-label" for="hh_modal_new_citizen_id">Citizen</label>
                                                    <select class="form-select" id="hh_modal_new_citizen_id" name="citizen_id" required>
                                                        <option value="">Select citizen</option>
                                                        <?php foreach ($citizens as $citizen) : ?>
                                                            <option value="<?= esc($citizen['id'], 'attr'); ?>"><?= esc($citizen['cid'] . ' · ' . trim($citizen['first_name'] . ' ' . $citizen['last_name'])); ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div class="col-12 col-md-3">
                                                    <label class="form-label" for="hh_modal_relationship_type">Relationship</label>
                                                    <select class="form-select" id="hh_modal_relationship_type" name="relationship_type">
                                                        <?php foreach (['member','spouse','child','parent','guardian','dependent'] as $rel) : ?>
                                                            <option value="<?= esc($rel, 'attr'); ?>"><?= esc(ucfirst($rel)); ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div class="col-12 col-md-2">
                                                    <button class="btn btn-primary w-100" type="submit">Add</button>
                                                </div>
                                            </form>

                                            <h3 class="h6 mb-2">Edit household details</h3>
                                            <form method="post" id="hhEditDetailsForm">
                                                <?= csrf_field(); ?>
                                                <input type="hidden" name="return_to" value="households">
                                                <input type="hidden" name="version" id="hh_modal_version" value="">
                                                <input type="hidden" name="municipality" value="Paete">
                                                <input type="hidden" name="province" value="Laguna">
                                                <div class="row g-2">
                                                    <div class="col-12 col-md-6">
                                                        <label class="form-label" for="hh_modal_barangay_id">Barangay</label>
                                                        <select class="form-select form-select-sm" id="hh_modal_barangay_id" name="barangay_id" required>
                                                            <option value="">Select barangay</option>
                                                            <?php foreach ($barangays as $barangay) : ?>
                                                                <option value="<?= esc($barangay['id'], 'attr'); ?>"><?= esc($barangay['name']); ?></option>
                                                            <?php endforeach; ?>
                                                        </select>
                                                    </div>
                                                    <?php foreach (['reference_label'=>'Household label','household_type'=>'Household type','housing_tenure'=>'Housing tenure','structure_type'=>'Structure type','water_source'=>'Water source','electricity_access'=>'Electricity access','sanitation_facility'=>'Sanitation facility','internet_access'=>'Internet access','cooking_fuel'=>'Cooking fuel','income_bracket'=>'Income bracket','livelihood'=>'Livelihood','purok'=>'Purok / sitio','street'=>'Street','house_no'=>'House / building number','building'=>'Building','landmark'=>'Subdivision / landmark','postal_code'=>'Postal code'] as $field=>$label) : ?>
                                                        <div class="col-12 col-md-6">
                                                            <label class="form-label" for="hh_modal_<?= esc($field, 'attr'); ?>"><?= esc($label); ?></label>
                                                            <input class="form-control form-control-sm" id="hh_modal_<?= esc($field, 'attr'); ?>" name="<?= esc($field, 'attr'); ?>" maxlength="180">
                                                        </div>
                                                    <?php endforeach; ?>
                                                </div>
                                                <div class="mt-3">
                                                    <button class="btn btn-primary btn-sm" type="submit">Save household details</button>
                                                </div>
                                            </form>
                                        </div>
                                    <?php endif; ?>

                                    <?php if ($canTransfer) : ?>
                                        <div class="col-12 col-lg-5">
                                            <h3 class="h6 mb-2">Transfer member here</h3>
                                            <form method="post" id="hhTransferMemberForm" class="d-grid gap-2 mb-4">
                                                <?= csrf_field(); ?>
                                                <input type="hidden" name="return_to" value="households">
                                                <div>
                                                    <label class="form-label" for="hh_modal_transfer_citizen_id">Citizen</label>
                                                    <select class="form-select" id="hh_modal_transfer_citizen_id" name="citizen_id" required>
                                                        <option value="">Select citizen</option>
                                                        <?php foreach ($citizens as $citizen) : ?>
                                                            <option value="<?= esc($citizen['id'], 'attr'); ?>"><?= esc($citizen['cid'] . ' · ' . trim($citizen['first_name'] . ' ' . $citizen['last_name'])); ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <div>
                                                    <label class="form-label" for="hh_modal_transfer_relationship">Relationship</label>
                                                    <select class="form-select" id="hh_modal_transfer_relationship" name="relationship_type">
                                                        <?php foreach (['member','spouse','child','parent','guardian','dependent'] as $rel) : ?>
                                                            <option value="<?= esc($rel, 'attr'); ?>"><?= esc(ucfirst($rel)); ?></option>
                                                        <?php endforeach; ?>
                                                    </select>
                                                </div>
                                                <button class="btn btn-outline-primary btn-sm" type="submit">Transfer member</button>
                                            </form>

                                            <h3 class="h6 mb-2">Change household head</h3>
                                            <form method="post" id="hhChangeHeadForm" class="d-grid gap-2">
                                                <?= csrf_field(); ?>
                                                <input type="hidden" name="return_to" value="households">
                                                <div>
                                                    <label class="form-label" for="hh_modal_head_id">Active household member</label>
                                                    <select class="form-select" id="hh_modal_head_id" name="citizen_id" required>
                                                        <option value="">Select member</option>
                                                    </select>
                                                </div>
                                                <button class="btn btn-outline-primary btn-sm" type="submit">Set household head</button>
                                            </form>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>

                        <div class="tab-pane fade" id="hh-modal-history" role="tabpanel" aria-labelledby="hh-modal-history-tab" tabindex="0">
                            <ul class="list-unstyled mb-0" id="hhHistoryList"></ul>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer justify-content-between">
                <div>
                    <?php if ($canManage) : ?>
                        <form method="post" id="hhArchiveForm" class="d-inline" data-confirm="Archive this household record and close active memberships?">
                            <?= csrf_field(); ?>
                            <button class="btn btn-outline-danger btn-sm" type="submit">
                                <i data-feather="archive" aria-hidden="true"></i><span>Archive household</span>
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
                <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection(); ?>
<?= $this->section('javascript'); ?>
<script <?= csp_script_nonce() ?>>
$(function () {
    const canManage = <?= $canManage ? 'true' : 'false'; ?>;
    const baseHouseholdsUrl = '<?= base_url('cims/households'); ?>';
    const baseApiHouseholdsUrl = '<?= base_url('api/v1/cims/households'); ?>';
    const baseCitizensUrl = '<?= base_url('cims/citizens'); ?>';
    const csrfName = '<?= csrf_token(); ?>';
    const csrfHash = '<?= csrf_hash(); ?>';
    const modalEl = document.getElementById('householdViewModal');
    const getModal = () => (modalEl && typeof bootstrap !== 'undefined')
        ? (bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl))
        : null;

    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (ch) => ({
        '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
    }[ch]));

    const setDlRows = (el, rows) => {
        if (!el) return;
        el.innerHTML = rows.map(([label, value]) =>
            '<dt class="col-sm-5 text-secondary fw-normal">' + escapeHtml(label) + '</dt>' +
            '<dd class="col-sm-7 mb-1">' + escapeHtml(value || '—') + '</dd>'
        ).join('');
    };

    const openHouseholdModal = async (id) => {
        const modal = getModal();
        if (!modal) return;
        const loadingEl = document.getElementById('householdViewLoading');
        const contentEl = document.getElementById('householdViewContent');
        const errorEl = document.getElementById('householdViewError');
        const titleEl = document.getElementById('householdViewTitle');
        const subtitleEl = document.getElementById('householdViewSubtitle');

        errorEl?.classList.add('d-none');
        contentEl?.classList.add('d-none');
        loadingEl?.classList.remove('d-none');
        titleEl.textContent = 'Household details';
        subtitleEl.textContent = '';
        const overviewTab = document.getElementById('hh-modal-overview-tab');
        if (overviewTab && typeof bootstrap !== 'undefined' && bootstrap.Tab) {
            const tab = bootstrap.Tab.getInstance(overviewTab) || new bootstrap.Tab(overviewTab);
            tab.show();
        }
        modal.show();

        try {
            const response = await fetch(baseApiHouseholdsUrl + '/' + encodeURIComponent(id), {
                credentials: 'same-origin',
                headers: { 'Accept': 'application/json' }
            });
            const text = await response.text();
            let payload = null;
            try {
                payload = JSON.parse(text);
            } catch (e) {
                throw new Error('Invalid server response while loading household details.');
            }
            if (!response.ok || !payload.success || !payload.data) {
                throw new Error(payload?.error?.message || 'Unable to load household details.');
            }
            const hh = payload.data;
            titleEl.textContent = hh.reference_label || hh.household_no || 'Household details';
            subtitleEl.textContent = [
                hh.household_no,
                hh.barangay || 'Barangay unassigned',
                (hh.member_count ?? 0) + ' active members',
                hh.verification_status ? hh.verification_status.charAt(0).toUpperCase() + hh.verification_status.slice(1) : ''
            ].filter(Boolean).join(' · ');

            const address = [hh.house_no, hh.street, hh.purok, hh.building, hh.landmark, hh.barangay, hh.municipality, hh.province, hh.postal_code]
                .filter(Boolean).join(', ');
            setDlRows(document.getElementById('hhOverviewLocation'), [
                ['Household ID', hh.household_no],
                ['Reference label', hh.reference_label],
                ['Barangay', hh.barangay || 'Unassigned'],
                ['Address', address],
                ['Verification', hh.verification_status],
                ['Record status', hh.record_status],
                ['Updated', hh.updated_at]
            ]);
            setDlRows(document.getElementById('hhOverviewProfile'), [
                ['Household type', hh.household_type],
                ['Housing tenure', hh.housing_tenure],
                ['Structure type', hh.structure_type],
                ['Water source', hh.water_source],
                ['Electricity', hh.electricity_access],
                ['Sanitation', hh.sanitation_facility],
                ['Internet', hh.internet_access],
                ['Cooking fuel', hh.cooking_fuel],
                ['Income bracket', hh.income_bracket],
                ['Livelihood', hh.livelihood]
            ]);

            const membersBody = document.getElementById('hhMembersBody');
            const members = Array.isArray(hh.members) ? hh.members : [];
            if (membersBody) {
                if (members.length === 0) {
                    membersBody.innerHTML = '<tr><td colspan="' + (canManage ? 6 : 5) + '" class="text-secondary">No household members recorded.</td></tr>';
                } else {
                    membersBody.innerHTML = members.map((member) => {
                        const fullName = [member.first_name, member.middle_name, member.last_name, member.suffix].filter(Boolean).join(' ');
                        const isActive = !member.left_at;
                        const statusBadge = '<span class="badge ' + (isActive ? 'text-bg-success' : 'text-bg-secondary') + '">' + (isActive ? 'Active' : 'Historical') + '</span>';
                        const actionCell = canManage
                            ? '<td class="text-end">' + (isActive
                                ? '<form method="post" action="' + baseHouseholdsUrl + '/' + encodeURIComponent(hh.id) + '/members/' + encodeURIComponent(member.citizen_id) + '/remove" data-confirm="End this household membership?">' +
                                  '<input type="hidden" name="' + escapeHtml(csrfName) + '" value="' + escapeHtml(csrfHash) + '">' +
                                  '<input type="hidden" name="return_to" value="households">' +
                                  '<button class="btn btn-sm btn-outline-danger" type="submit">Remove</button></form>'
                                : '') + '</td>'
                            : '';
                        return '<tr>' +
                            '<td><a href="' + baseCitizensUrl + '/' + encodeURIComponent(member.citizen_id) + '">' + escapeHtml((member.cid || '') + ' · ' + fullName) + '</a></td>' +
                            '<td>' + escapeHtml(member.relationship_type) + '</td>' +
                            '<td>' + escapeHtml(member.joined_at) + '</td>' +
                            '<td>' + escapeHtml(member.left_at || '—') + '</td>' +
                            '<td>' + statusBadge + '</td>' +
                            actionCell +
                        '</tr>';
                    }).join('');
                }
            }

            const historyList = document.getElementById('hhHistoryList');
            const history = Array.isArray(hh.history) ? hh.history : [];
            if (historyList) {
                historyList.innerHTML = history.length === 0
                    ? '<li class="text-secondary">No household history recorded.</li>'
                    : history.map((event) =>
                        '<li class="border-bottom py-2"><span class="d-block">' + escapeHtml(String(event.event_type || '').replaceAll('.', ' · ')) + '</span><small class="text-secondary">' + escapeHtml(event.event_at) + '</small></li>'
                    ).join('');
            }

            const setAction = (formId, suffix) => {
                const form = document.getElementById(formId);
                if (form) form.action = baseHouseholdsUrl + '/' + encodeURIComponent(hh.id) + suffix;
            };
            setAction('hhAddMemberForm', '/members');
            setAction('hhEditDetailsForm', '');
            setAction('hhTransferMemberForm', '/transfer');
            setAction('hhChangeHeadForm', '/head');
            setAction('hhArchiveForm', '/archive');

            const versionInput = document.getElementById('hh_modal_version');
            if (versionInput) versionInput.value = hh.version ?? '';
            const barangaySelect = document.getElementById('hh_modal_barangay_id');
            if (barangaySelect) barangaySelect.value = hh.barangay_id ?? '';
            ['reference_label','household_type','housing_tenure','structure_type','water_source','electricity_access','sanitation_facility','internet_access','cooking_fuel','income_bracket','livelihood','purok','street','house_no','building','landmark','postal_code']
                .forEach((field) => {
                    const input = document.getElementById('hh_modal_' + field);
                    if (input) input.value = hh[field] ?? '';
                });

            const headSelect = document.getElementById('hh_modal_head_id');
            if (headSelect) {
                const activeMembers = members.filter((m) => !m.left_at);
                headSelect.innerHTML = '<option value="">Select member</option>' + activeMembers.map((m) => {
                    const label = (m.cid || '') + ' · ' + [m.first_name, m.last_name].filter(Boolean).join(' ');
                    const selected = Number(hh.head_citizen_id) === Number(m.citizen_id) ? ' selected' : '';
                    return '<option value="' + escapeHtml(m.citizen_id) + '"' + selected + '>' + escapeHtml(label) + '</option>';
                }).join('');
            }

            loadingEl?.classList.add('d-none');
            contentEl?.classList.remove('d-none');
            if (window.feather) feather.replace();
        } catch (error) {
            loadingEl?.classList.add('d-none');
            if (errorEl) {
                errorEl.textContent = error.message || 'Unable to load household details.';
                errorEl.classList.remove('d-none');
            }
        }
    };

    const table = new DataTable('#households-table', {
        processing: true, serverSide: true, responsive: true, pageLength: 25, order: [[5, 'desc']],
        ajax: baseApiHouseholdsUrl,
        drawCallback: function () {
            if (window.feather) feather.replace();
        },
        columns: [
            {data:'household_no', render:function(no, type, row){
                const text = DataTable.render.text().display(no || '');
                if (type !== 'display') return text;
                const badge = Number(row && row.is_cbms_imported) === 1 ? ' <span class="badge text-bg-info ms-1">CBMS</span>' : '';
                return text + badge;
            }},
            {data:'reference_label', render: DataTable.render.text()},
            {data:'barangay', defaultContent:'Unassigned', render: DataTable.render.text()},
            {data:'member_count'},
            {data:'verification_status'},
            {data:'updated_at'},
            {data:'id', orderable:false, searchable:false, className:'text-end', render:function(id){
                return '<button type="button" class="btn btn-sm btn-outline-primary js-view-household" data-id="' + encodeURIComponent(id) + '"><i data-feather="eye" aria-hidden="true"></i><span>View</span></button>';
            }}
        ]
    });

    $(document).on('click', '.js-view-household', function () {
        const id = $(this).attr('data-id');
        if (id) openHouseholdModal(id);
    });

    const initialViewId = new URLSearchParams(window.location.search).get('view');
    if (initialViewId && /^\d+$/.test(initialViewId)) {
        openHouseholdModal(initialViewId);
    }
});
</script>
<?= $this->endSection(); ?>
