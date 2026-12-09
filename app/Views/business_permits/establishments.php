<?= $this->extend('layouts/main'); ?>

<?= $this->section('styles'); ?>
<link href="<?= base_url('assets/css/business-permits.css'); ?>?v=<?= @filemtime(FCPATH . 'assets/css/business-permits.css') ?: '1'; ?>" rel="stylesheet">
<?= $this->endSection(); ?>

<?= $this->section('content'); ?>
<?php
$canImport = in_array('imports.manage', $businessPermissions ?? [], true);
$canManage = in_array('establishments.manage', $businessPermissions ?? [], true);
$recordActions = [
    ['cases.manage', 'case', 'Add Case'],
    ['compliance.manage', 'compliance', 'Add Compliance'],
    ['notices.manage', 'notice', 'Add Notice'],
    ['issuances.manage', 'issuance', 'Add Issuance'],
];
?>
<div class="bp-page">
    <header class="bp-header">
        <div>
            <div class="bp-eyebrow">Business Permit Office</div>
            <h1 class="bp-header__title">Business establishments</h1>
        </div>
        <div class="bp-header__actions">
            <?php if ($canImport): ?>
                <a class="btn btn-outline-primary" href="<?= base_url('business-permits/imports'); ?>">
                    <i data-feather="upload" aria-hidden="true"></i>
                    <span>Import data</span>
                </a>
            <?php endif; ?>
            <?php if ($canManage): ?>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#establishmentModal" data-mode="create">
                    <i data-feather="plus" aria-hidden="true"></i>
                    <span>Add establishment</span>
                </button>
            <?php endif; ?>
        </div>
    </header>

    <?= $this->include('business_permits/_nav'); ?>

    <section class="bp-card">
        <div class="table-responsive">
            <table id="establishments-table" class="table table-hover table-sm align-middle w-100 bp-table">
                <thead>
                    <tr>
                        <th>Business</th>
                        <th>BIN</th>
                        <th>Permit No.</th>
                        <th>Owner</th>
                        <th>Barangay</th>
                        <th>Tax year</th>
                        <th>Valid until</th>
                        <th class="text-end actions-column">Actions</th>
                    </tr>
                </thead>
                <tbody></tbody>
            </table>
        </div>
    </section>
</div>

<div class="modal fade app-form-modal bp-modal" id="establishmentModal" tabindex="-1" aria-labelledby="establishmentModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <form method="post" id="establishmentForm" class="modal-content" action="<?= base_url('business-permits/establishments'); ?>">
            <?= csrf_field(); ?>
            <div class="modal-header">
                <div>
                    <div class="bp-eyebrow">Establishment record</div>
                    <h2 class="modal-title h5 mb-0" id="establishmentModalTitle">Add establishment</h2>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="bp-form-sections" id="establishmentFields"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save establishment</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade bp-modal bp-modal--profile" id="viewEstablishmentModal" tabindex="-1" aria-labelledby="viewEstablishmentModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div class="bp-modal__heading">
                    <div class="bp-eyebrow">Establishment profile</div>
                    <h2 class="modal-title h4 mb-1" id="viewEstablishmentModalTitle">Establishment details</h2>
                    <div class="text-secondary small" id="viewEstablishmentSubtitle"></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="bp-profile-toolbar">
                <div class="bp-profile-meta" id="viewEstablishmentStatus"></div>
                <div class="bp-profile-actions" aria-label="Establishment actions">
                    <?php foreach ($recordActions as [$permission, $type, $label]): ?>
                        <?php if (in_array($permission, $businessPermissions ?? [], true)): ?>
                            <button type="button" class="btn btn-sm btn-outline-primary" data-record-action="<?= esc($type, 'attr'); ?>">
                                <svg class="feather" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="16"/><line x1="8" y1="12" x2="16" y2="12"/></svg>
                                <span><?= esc($label); ?></span>
                            </button>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </div>
            </div>
            <div class="modal-body">
                <section class="bp-status-cards" id="establishment-status-cards" aria-label="Business record status">
                    <?php foreach (['case' => 'Cases', 'compliance' => 'Compliance', 'notice' => 'Notices', 'issuance' => 'Issuances'] as $statusType => $statusLabel): ?>
                        <article class="bp-status-card" data-status-card="<?= esc($statusType, 'attr'); ?>">
                            <div class="bp-status-card__heading"><?= esc($statusLabel); ?></div>
                            <div class="bp-status-card__total" data-status-total>—</div>
                            <div class="bp-status-card__breakdown" data-status-breakdown>Loading</div>
                        </article>
                    <?php endforeach; ?>
                </section>
                <div class="bp-detail-grid">
                    <div class="bp-detail-column">
                        <section class="bp-detail-card">
                            <h3 class="bp-detail-card__title">Establishment</h3>
                            <dl class="bp-detail-list" data-details-group="establishment"></dl>
                        </section>
                        <section class="bp-detail-card">
                            <h3 class="bp-detail-card__title">Application &amp; permit</h3>
                            <dl class="bp-detail-list" data-details-group="permit"></dl>
                        </section>
                        <section class="bp-detail-card">
                            <h3 class="bp-detail-card__title">Payment details</h3>
                            <dl class="bp-detail-list" data-details-group="payment"></dl>
                        </section>
                    </div>
                    <div class="bp-detail-column">
                        <section class="bp-detail-card">
                            <h3 class="bp-detail-card__title">Owner / Taxpayer</h3>
                            <dl class="bp-detail-list" data-details-group="owner"></dl>
                        </section>
                        <section class="bp-detail-card">
                            <h3 class="bp-detail-card__title">Business information</h3>
                            <dl class="bp-detail-list" data-details-group="business"></dl>
                        </section>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                <?php if ($canManage): ?>
                    <button type="button" class="btn btn-primary" id="viewToEditEstablishmentBtn">Update establishment</button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="modal fade app-form-modal bp-modal" id="businessRecordModal" tabindex="-1" aria-labelledby="businessRecordModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form id="businessRecordForm" method="post" enctype="multipart/form-data" class="modal-content">
            <?= csrf_field(); ?>
            <input type="hidden" name="establishment_id" id="record-establishment-id">
            <div class="modal-header">
                <div>
                    <div class="small text-secondary" id="record-establishment-name"></div>
                    <h2 class="modal-title h5 mb-0" id="businessRecordModalTitle">Add record</h2>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label" for="detail-record-title">Title</label>
                        <input class="form-control" id="detail-record-title" name="title" maxlength="200" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="detail-record-status">Status</label>
                        <select class="form-select" id="detail-record-status" name="status"></select>
                    </div>
                    <div class="col-md-6 d-none" id="detail-record-issuance-type-wrap">
                        <label class="form-label" for="detail-record-issuance-type">Issuance type</label>
                        <select class="form-select" id="detail-record-issuance-type" name="issuance_type">
                            <?php foreach (\App\Services\BusinessPermitService::ISSUANCE_TYPES as $value => $label): ?>
                                <option value="<?= esc($value, 'attr'); ?>"><?= esc($label); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6" id="detail-record-reference-wrap">
                        <label class="form-label" for="detail-record-reference" id="detail-record-reference-label">Reference number</label>
                        <input class="form-control" id="detail-record-reference" name="reference_no" maxlength="100">
                    </div>
                    <div class="col-md-6" id="detail-record-recipient-wrap">
                        <label class="form-label" for="detail-record-recipient">Recipient</label>
                        <input class="form-control" id="detail-record-recipient" name="recipient" maxlength="200">
                    </div>
                    <div class="col-md-6 d-none" id="detail-record-template-wrap">
                        <label class="form-label" for="detail-record-template">Notice Template</label>
                        <select class="form-select" id="detail-record-template" name="template_id">
                            <option value="">Select a notice template</option>
                            <?php foreach (($noticeTemplates ?? []) as $tpl): ?>
                                <option value="<?= (int) $tpl['id']; ?>"<?= (int) ($tpl['is_default'] ?? 0) === 1 ? ' data-default="1"' : ''; ?>>
                                    <?= esc($tpl['template_name']); ?><?= (int) ($tpl['is_default'] ?? 0) === 1 ? ' (Default)' : ''; ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="detail-record-start">Start / issue date</label>
                        <input class="form-control" type="date" id="detail-record-start" name="start_date">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="detail-record-due">Due date</label>
                        <input class="form-control" type="date" id="detail-record-due" name="due_date">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="detail-record-closed">Closed / served date</label>
                        <input class="form-control" type="date" id="detail-record-closed" name="closed_date">
                    </div>
                    <div class="col-12 d-none" id="detail-record-attachments-wrap">
                        <label class="form-label" for="detail-record-attachments">Attachment files</label>
                        <input class="form-control" type="file" id="detail-record-attachments" name="attachments[]" multiple accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx,.txt">
                        <div class="form-text">Attach supporting case files (PDF, JPG, PNG, DOC, DOCX, XLS, XLSX, TXT; max 10 MB per file).</div>
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="detail-record-notes" id="detail-record-notes-label">Findings and notes</label>
                        <textarea class="form-control" id="detail-record-notes" name="notes" rows="4"></textarea>
                    </div>
                    <div class="col-12 d-none" id="detail-record-email-feedback" role="status"></div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-outline-primary d-none" id="detail-record-send-email">Send as Email</button>
                <button type="submit" class="btn btn-primary">Save record</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection(); ?>

<?= $this->section('javascript'); ?>
<script src="<?= base_url('assets/js/tinymce/tinymce.min.js'); ?>"></script>
<script <?= csp_script_nonce(); ?>>
(() => {
    const canManage = <?= $canManage ? 'true' : 'false'; ?>;
    const baseEstablishmentsUrl = '<?= base_url('business-permits/establishments'); ?>';
    const basePermitsUrl = '<?= base_url('business-permits'); ?>';
    const fields = <?= json_encode(\App\Services\BusinessPermitService::FIELDS, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
    const noticeTemplates = <?= json_encode($noticeTemplates ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
    const nextCaseNo = <?= json_encode($nextCaseNo ?? 'C00000001', JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
    const nextNoticeNo = <?= json_encode($nextNoticeNo ?? 'N00000001', JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
    const systemName = <?= json_encode($systemName ?? 'Municipal Government of Paete', JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
    const tinyBase = <?= json_encode(base_url('assets/js/tinymce'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
    const recordsById = new Map();
    const todayIso = new Date().toISOString().slice(0, 10);

    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
    }[char]));

    const iconEye = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>';
    const iconEdit = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>';

    const permitBadgeHtml = (validUntil) => {
        if (!validUntil) {
            return '<span class="bp-badge bp-badge--neutral">No expiry</span>';
        }
        if (validUntil < todayIso) {
            return '<span class="bp-badge bp-badge--danger">Expired</span>';
        }
        const limitDate = new Date();
        limitDate.setDate(limitDate.getDate() + 60);
        if (validUntil <= limitDate.toISOString().slice(0, 10)) {
            return '<span class="bp-badge bp-badge--warning">Due soon</span>';
        }
        return '<span class="bp-badge bp-badge--success">Active</span>';
    };

    new DataTable('#establishments-table', {
        processing: true,
        serverSide: true,
        responsive: true,
        autoWidth: false,
        pageLength: 50,
        lengthMenu: [10, 25, 50, 100],
        order: [[0, 'asc']],
        ajax: {
            url: '<?= base_url('business-permits/api/establishments'); ?>',
            dataSrc: (json) => {
                recordsById.clear();
                (json.data || []).forEach((row) => {
                    recordsById.set(String(row.id), row);
                });
                return json.data || [];
            }
        },
        columns: [
            {
                data: 'business_name',
                render: (value, type, row) => {
                    if (type !== 'display') return value || '';
                    const trade = row.trade_name ? '<div class="small text-secondary">' + escapeHtml(row.trade_name) + '</div>' : '';
                    return '<div class="fw-semibold">' + escapeHtml(value) + '</div>' + trade;
                }
            },
            {
                data: 'business_identification_number',
                render: (value, type) => type === 'display' ? '<code>' + escapeHtml(value) + '</code>' : (value || '')
            },
            { data: 'permit_no', defaultContent: '—' },
            {
                data: null,
                render: (row, type, data) => {
                    const owner = [data.first_name, data.last_name].filter(Boolean).join(' ');
                    return type === 'display' ? escapeHtml(owner || '—') : owner;
                }
            },
            { data: 'barangay', defaultContent: '—' },
            { data: 'tax_year', defaultContent: '—' },
            {
                data: 'valid_until',
                render: (value, type) => {
                    if (type !== 'display') return value || '';
                    return (value ? '<span class="me-1">' + escapeHtml(value) + '</span>' : '') + permitBadgeHtml(value);
                }
            },
            {
                data: null,
                orderable: false,
                searchable: false,
                className: 'text-end text-nowrap',
                render: (row, type, data) => {
                    if (type !== 'display') return '';
                    const id = escapeHtml(data.id);
                    let html = '<div class="bp-table-actions">';
                    html += '<button type="button" class="btn btn-sm btn-outline-secondary" title="View establishment" data-bs-toggle="modal" data-bs-target="#viewEstablishmentModal" data-id="' + id + '">' + iconEye + '<span>View</span></button>';
                    if (canManage) {
                        html += '<button type="button" class="btn btn-sm btn-outline-primary" title="Update establishment" data-bs-toggle="modal" data-bs-target="#establishmentModal" data-mode="edit" data-id="' + id + '">' + iconEdit + '<span>Update</span></button>';
                    }
                    html += '</div>';
                    return html;
                }
            }
        ]
    });

    const formGroups = [
        {
            title: 'Establishment & Identification',
            keys: ['business_identification_number', 'permit_no', 'business_name', 'trade_name']
        },
        {
            title: 'Owner / Taxpayer',
            keys: ['last_name', 'first_name', 'middle_name', 'extension_name', 'sex', 'tin', 'registration_no', 'contact_number', 'email_address', 'owner_address']
        },
        {
            title: 'Business Details & Operations',
            keys: ['type_of_business', 'nature_of_business', 'business_barangay', 'business_address', 'business_area', 'floor_area', 'plate_no', 'male_employees', 'female_employees', 'employee_count', 'capital_investment', 'capital_investment_breakdown', 'gross_sales', 'gross_sales_essential', 'gross_sales_non_essential', 'remarks']
        },
        {
            title: 'Application & Permit',
            keys: ['application_date', 'application_type', 'application_method', 'tax_year', 'date_issued', 'valid_until']
        },
        {
            title: 'Payment & O.R. Details',
            keys: ['mode_of_payment', 'online_payment', 'total_amount_paid', 'or_number', 'or_date', 'or_date_2', 'or_date_3', 'or_date_4', 'surcharge', 'interest']
        }
    ];

    const detailGroups = {
        establishment: ['business_identification_number', 'permit_no', 'business_name', 'trade_name'],
        owner: ['last_name', 'first_name', 'middle_name', 'extension_name', 'sex', 'tin', 'registration_no', 'owner_address', 'contact_number', 'email_address'],
        business: ['business_address', 'business_barangay', 'type_of_business', 'nature_of_business', 'capital_investment', 'capital_investment_breakdown', 'gross_sales', 'gross_sales_essential', 'gross_sales_non_essential', 'male_employees', 'female_employees', 'employee_count', 'business_area', 'floor_area', 'plate_no', 'remarks'],
        permit: ['application_date', 'application_type', 'application_method', 'tax_year', 'date_issued', 'valid_until'],
        payment: ['mode_of_payment', 'online_payment', 'total_amount_paid', 'or_number', 'or_date', 'or_date_2', 'or_date_3', 'or_date_4', 'surcharge', 'interest']
    };

    const fullWidthKeys = new Set(['business_address', 'owner_address', 'capital_investment_breakdown', 'remarks']);
    const dateKeys = new Set(['application_date', 'or_date', 'or_date_2', 'or_date_3', 'or_date_4', 'date_issued', 'valid_until']);
    const numericKeys = new Set(['capital_investment', 'gross_sales', 'total_amount_paid', 'male_employees', 'female_employees', 'employee_count', 'business_area', 'floor_area', 'gross_sales_essential', 'gross_sales_non_essential', 'surcharge', 'interest']);

    const establishmentModal = document.getElementById('establishmentModal');
    const establishmentForm = document.getElementById('establishmentForm');
    const fieldsHost = document.getElementById('establishmentFields');

    const buildFieldColumn = (key, label, data) => {
        const wrap = document.createElement('div');
        wrap.className = fullWidthKeys.has(key) ? 'col-12' : 'col-md-6 col-lg-4';
        if (['or_date_2', 'or_date_3', 'or_date_4'].includes(key)) {
            wrap.dataset.orDateSlot = key.slice(-1);
        }

        const labelEl = document.createElement('label');
        labelEl.className = 'form-label';
        labelEl.htmlFor = 'bp-' + key;
        labelEl.textContent = label;
        if (key === 'business_identification_number' || key === 'business_name') {
            const req = document.createElement('span');
            req.className = 'text-danger ms-1';
            req.textContent = '*';
            labelEl.append(req);
        }

        let input;
        if (key === 'mode_of_payment') {
            input = document.createElement('select');
            input.className = 'form-select';
            [['', 'Select payment mode'], ['Annual', 'Annual'], ['Bi-annual', 'Bi-annual'], ['Quarterly', 'Quarterly']].forEach(([val, text]) => {
                const option = document.createElement('option');
                option.value = val;
                option.textContent = text;
                input.append(option);
            });
            const current = String(data[key] ?? '');
            if (current && !['Annual', 'Bi-annual', 'Quarterly'].includes(current)) {
                const option = document.createElement('option');
                option.value = current;
                option.textContent = current;
                input.append(option);
            }
        } else {
            input = document.createElement('input');
            input.className = 'form-control';
            input.type = dateKeys.has(key) ? 'date' : key === 'email_address' ? 'email' : numericKeys.has(key) ? 'number' : 'text';
            if (numericKeys.has(key)) {
                input.step = 'any';
                input.min = '0';
            }
        }

        input.id = 'bp-' + key;
        input.name = key;
        input.value = data[key] ?? '';
        input.required = key === 'business_identification_number' || key === 'business_name';

        wrap.append(labelEl, input);
        return wrap;
    };

    const populateEstablishmentForm = (isEdit, id, data) => {
        document.getElementById('establishmentModalTitle').textContent = isEdit ? 'Update establishment' : 'Add establishment';
        establishmentForm.action = isEdit ? baseEstablishmentsUrl + '/' + id : baseEstablishmentsUrl;
        fieldsHost.replaceChildren();

        const assigned = new Set();
        formGroups.forEach((group) => {
            const section = document.createElement('div');
            section.className = 'bp-form-section';
            const heading = document.createElement('h3');
            heading.className = 'bp-form-section__title';
            heading.textContent = group.title;
            const row = document.createElement('div');
            row.className = 'row g-3';

            group.keys.forEach((key) => {
                if (!(key in fields)) return;
                assigned.add(key);
                row.append(buildFieldColumn(key, fields[key], data));
            });

            section.append(heading, row);
            fieldsHost.append(section);
        });

        const remaining = Object.keys(fields).filter((key) => !assigned.has(key));
        if (remaining.length > 0) {
            const section = document.createElement('div');
            section.className = 'bp-form-section';
            const heading = document.createElement('h3');
            heading.className = 'bp-form-section__title';
            heading.textContent = 'Additional Fields';
            const row = document.createElement('div');
            row.className = 'row g-3';
            remaining.forEach((key) => row.append(buildFieldColumn(key, fields[key], data)));
            section.append(heading, row);
            fieldsHost.append(section);
        }

        const payment = fieldsHost.querySelector('[name="mode_of_payment"]');
        const updateOrDateFields = () => {
            const mode = (payment?.value || '').toLowerCase().replace(/[^a-z0-9]/g, '');
            const maximum = mode.includes('quarter') ? 4 : /^(biannual|semiannual)/.test(mode) ? 2 : 1;
            fieldsHost.querySelectorAll('[data-or-date-slot]').forEach((slot) => {
                slot.classList.toggle('d-none', Number(slot.dataset.orDateSlot) > maximum);
            });
        };
        if (payment) {
            payment.addEventListener('change', updateOrDateFields);
            updateOrDateFields();
        }
    };

    let skipNextEstablishmentPopulate = false;

    establishmentModal.addEventListener('show.bs.modal', (event) => {
        if (skipNextEstablishmentPopulate) {
            skipNextEstablishmentPopulate = false;
            return;
        }
        const button = event.relatedTarget;
        const isEdit = button?.dataset.mode === 'edit';
        const id = button?.dataset.id || '';
        const record = isEdit ? (recordsById.get(String(id))?.data || {}) : {};
        populateEstablishmentForm(isEdit, id, record);
    });

    const detailModal = document.getElementById('viewEstablishmentModal');
    const recordModal = document.getElementById('businessRecordModal');
    document.body.append(establishmentModal, detailModal, recordModal);
    const recordForm = document.getElementById('businessRecordForm');
    const statuses = {
        case: { open: 'Open', under_review: 'Under review', resolved: 'Resolved', closed: 'Closed' },
        compliance: { open: 'Open', compliant: 'Compliant', non_compliant: 'Non-compliant', follow_up: 'Follow-up' },
        notice: { draft: 'Draft', issued: 'Issued', served: 'Served', cancelled: 'Cancelled' },
        issuance: { draft: 'Draft', issued: 'Issued', active: 'Active', revoked: 'Revoked' }
    };
    let activeEstablishment = null;
    let summaryRequestId = 0;

    const getModalInstance = (modalEl) => bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);

    const transitionModal = (fromModal, onHidden) => {
        const fromInstance = getModalInstance(fromModal);
        if (!fromModal.classList.contains('show')) {
            onHidden();
            return;
        }
        fromModal.addEventListener('hidden.bs.modal', onHidden, { once: true });
        fromInstance.hide();
    };

    const renderStatusSummary = (summary) => {
        Object.entries(summary || {}).forEach(([type, item]) => {
            const card = detailModal.querySelector(`[data-status-card="${type}"]`);
            if (!card) return;
            card.querySelector('[data-status-total]').textContent = String(item.total ?? 0);
            const breakdown = card.querySelector('[data-status-breakdown]');
            breakdown.replaceChildren();
            const entries = Object.entries(item.statuses || {});
            if (entries.length === 0) {
                breakdown.textContent = 'No records';
                return;
            }
            entries.forEach(([status, count]) => {
                const badge = document.createElement('span');
                badge.className = 'bp-status-card__badge';
                badge.textContent = `${statuses[type]?.[status] || status}: ${count}`;
                breakdown.append(badge);
            });
        });
    };

    detailModal.addEventListener('show.bs.modal', (event) => {
        const id = event.relatedTarget?.dataset.id || '';
        const row = recordsById.get(String(id));
        const data = row?.data || {};
        activeEstablishment = { ...data, id: row?.id || id };

        Object.entries(detailGroups).forEach(([group, keys]) => {
            const list = detailModal.querySelector(`[data-details-group="${group}"]`);
            if (!list) return;
            list.replaceChildren();
            keys.forEach((key) => {
                const dt = document.createElement('dt');
                dt.textContent = fields[key] || key;
                const dd = document.createElement('dd');
                const value = data[key];
                const isEmpty = value === null || value === undefined || String(value).trim() === '';
                dd.classList.toggle('is-empty', isEmpty);
                dd.textContent = isEmpty ? '—' : String(value);
                list.append(dt, dd);
            });
        });

        document.getElementById('viewEstablishmentModalTitle').textContent = data.business_name || row?.business_name || 'Establishment details';
        document.getElementById('viewEstablishmentSubtitle').textContent = [
            data.business_identification_number ? 'BIN ' + data.business_identification_number : null,
            data.permit_no ? 'Permit ' + data.permit_no : null,
            data.tax_year ? 'Tax Year ' + data.tax_year : null
        ].filter(Boolean).join(' · ');

        const statusHost = document.getElementById('viewEstablishmentStatus');
        const validUntil = data.valid_until || row?.valid_until || '';
        statusHost.innerHTML = permitBadgeHtml(validUntil);
        if (validUntil) {
            const validNote = document.createElement('span');
            validNote.className = 'small text-secondary';
            validNote.textContent = 'Valid until ' + validUntil;
            statusHost.append(validNote);
        }

        const requestId = ++summaryRequestId;
        detailModal.querySelectorAll('[data-status-total]').forEach((node) => { node.textContent = '—'; });
        if (!activeEstablishment.id) {
            detailModal.querySelectorAll('[data-status-breakdown]').forEach((node) => { node.textContent = 'Unavailable'; });
            return;
        }
        detailModal.querySelectorAll('[data-status-breakdown]').forEach((node) => { node.textContent = 'Loading'; });
        fetch(basePermitsUrl + '/establishments/' + encodeURIComponent(activeEstablishment.id) + '/record-status', {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
            .then((response) => {
                if (!response.ok) throw new Error('Status summary unavailable');
                return response.json();
            })
            .then((summary) => {
                if (requestId === summaryRequestId) renderStatusSummary(summary);
            })
            .catch(() => {
                if (requestId !== summaryRequestId) return;
                detailModal.querySelectorAll('[data-status-total]').forEach((node) => { node.textContent = '—'; });
                detailModal.querySelectorAll('[data-status-breakdown]').forEach((node) => { node.textContent = 'Unavailable'; });
            });
    });

    let activeRecordType = '';
    let noticeTinyEditor = null;

    const ownerFullName = (est) => [est?.first_name, est?.middle_name, est?.last_name, est?.extension_name]
        .map((p) => String(p || '').trim())
        .filter(Boolean)
        .join(' ');

    const destroyNoticeEditor = () => {
        if (window.tinymce) {
            const existing = tinymce.get('detail-record-notes');
            if (existing) existing.remove();
        }
        noticeTinyEditor = null;
    };

    const renderNoticeContentFromTemplate = (templateId) => {
        const tpl = noticeTemplates.find((t) => Number(t.id) === Number(templateId));
        if (!tpl) return;
        const est = activeEstablishment || {};
        const owner = ownerFullName(est);
        const statusEl = document.getElementById('detail-record-status');
        const statusLabel = statusEl?.options[statusEl.selectedIndex]?.textContent || 'Draft';
        const tokens = {
            ...est,
            owner_full_name: owner,
            recipient: owner,
            reference_no: document.getElementById('detail-record-reference')?.value || nextNoticeNo,
            record_title: document.getElementById('detail-record-title')?.value || tpl.template_name || 'Notice',
            record_status: statusLabel,
            start_date: document.getElementById('detail-record-start')?.value || todayIso,
            due_date: document.getElementById('detail-record-due')?.value || '',
            closed_date: document.getElementById('detail-record-closed')?.value || '',
            notes: '',
            system_name: systemName,
            current_date: todayIso,
            current_year: todayIso.slice(0, 4)
        };
        let html = String(tpl.content_html || '');
        Object.entries(tokens).forEach(([key, val]) => {
            html = html.replace(new RegExp('\\{\\{\\s*' + key.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '\\s*\\}\\}', 'g'), escapeHtml(val ?? ''));
        });
        if (noticeTinyEditor) {
            noticeTinyEditor.setContent(html);
        } else {
            document.getElementById('detail-record-notes').value = html;
        }
    };

    const initNoticeEditor = (templateId) => {
        destroyNoticeEditor();
        const tpl = noticeTemplates.find((t) => Number(t.id) === Number(templateId));
        if (!window.tinymce) {
            if (templateId) renderNoticeContentFromTemplate(templateId);
            return;
        }
        tinymce.init({
            selector: '#detail-record-notes',
            base_url: tinyBase,
            suffix: '.min',
            license_key: 'gpl',
            menubar: false,
            statusbar: false,
            height: 320,
            plugins: 'lists table code',
            toolbar: 'undo redo | blocks | bold italic underline | alignleft aligncenter alignright | bullist numlist | table | code',
            content_style: String(tpl?.content_css || '') + '\nbody{font-family:Arial,sans-serif;padding:12px;}',
            setup: (editor) => {
                editor.on('init', () => {
                    noticeTinyEditor = editor;
                    if (templateId) renderNoticeContentFromTemplate(templateId);
                });
            }
        });
    };

    document.getElementById('detail-record-template')?.addEventListener('change', (event) => {
        if (activeRecordType !== 'notice') return;
        const tplId = event.target.value;
        if (!tplId) return;
        if (noticeTinyEditor) {
            renderNoticeContentFromTemplate(tplId);
        } else {
            initNoticeEditor(tplId);
        }
    });

    recordForm.addEventListener('submit', () => {
        if (window.tinymce && activeRecordType === 'notice') {
            tinymce.triggerSave();
        }
    });

    const sendEmailBtn = document.getElementById('detail-record-send-email');
    const emailFeedback = document.getElementById('detail-record-email-feedback');
    if (sendEmailBtn && emailFeedback) {
        sendEmailBtn.addEventListener('click', async () => {
            if (activeRecordType !== 'notice') return;
            if (window.tinymce) tinymce.triggerSave();
            const titleEl = document.getElementById('detail-record-title');
            if (!titleEl.value.trim()) {
                titleEl.reportValidity();
                return;
            }
            emailFeedback.className = 'col-12 d-none';
            emailFeedback.textContent = '';
            const originalText = sendEmailBtn.textContent;
            sendEmailBtn.disabled = true;
            sendEmailBtn.textContent = 'Sending...';
            try {
                const body = new FormData(recordForm);
                const response = await fetch(basePermitsUrl + '/notices/send-email', {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    body
                });
                const result = await response.json();
                if (result.csrfToken) {
                    const csrfInput = recordForm.querySelector('input[name="<?= csrf_token(); ?>"]');
                    if (csrfInput) csrfInput.value = result.csrfToken;
                }
                emailFeedback.className = 'col-12 alert mb-0 ' + (response.ok && result.ok ? 'alert-success' : 'alert-danger');
                emailFeedback.textContent = result.message || (response.ok ? 'Notice emailed.' : 'Unable to send email.');
            } catch (err) {
                emailFeedback.className = 'col-12 alert alert-danger mb-0';
                emailFeedback.textContent = 'Unable to send notice email.';
            } finally {
                sendEmailBtn.disabled = false;
                sendEmailBtn.textContent = originalText;
            }
        });
    }

    detailModal.addEventListener('click', (event) => {
        const button = event.target.closest('[data-record-action]');
        if (!button || !activeEstablishment) return;
        const type = button.dataset.recordAction;
        const paths = { case: 'cases', compliance: 'compliance', notice: 'notices', issuance: 'issuances' };
        if (!type || !paths[type] || !statuses[type]) return;

        activeRecordType = type;
        destroyNoticeEditor();
        recordForm.reset();
        recordForm.action = basePermitsUrl + '/' + paths[type];
        document.getElementById('businessRecordModalTitle').textContent = button.textContent.trim();
        document.getElementById('record-establishment-id').value = activeEstablishment.id || '';
        document.getElementById('record-establishment-name').textContent = [
            activeEstablishment.business_name,
            activeEstablishment.business_identification_number
        ].filter(Boolean).join(' · ');

        const status = document.getElementById('detail-record-status');
        status.replaceChildren();
        Object.entries(statuses[type]).forEach(([value, label]) => {
            const option = document.createElement('option');
            option.value = value;
            option.textContent = label;
            status.append(option);
        });
        status.value = type === 'notice' || type === 'issuance' ? 'draft' : 'open';

        const issuanceTypeWrap = document.getElementById('detail-record-issuance-type-wrap');
        const issuanceTypeSelect = document.getElementById('detail-record-issuance-type');
        if (issuanceTypeWrap && issuanceTypeSelect) {
            const isIssuance = type === 'issuance';
            issuanceTypeWrap.classList.toggle('d-none', !isIssuance);
            issuanceTypeSelect.disabled = !isIssuance;
            issuanceTypeSelect.value = 'permit';
        }

        const refLabel = document.getElementById('detail-record-reference-label');
        const refInput = document.getElementById('detail-record-reference');
        if (type === 'case') {
            refLabel.textContent = 'Case Number';
            refInput.value = nextCaseNo;
            refInput.readOnly = true;
        } else if (type === 'notice') {
            refLabel.textContent = 'Notice Number';
            refInput.value = nextNoticeNo;
            refInput.readOnly = true;
        } else {
            refLabel.textContent = 'Reference number';
            refInput.value = '';
            refInput.readOnly = false;
        }

        const recipientWrap = document.getElementById('detail-record-recipient-wrap');
        const recipientInput = document.getElementById('detail-record-recipient');
        const hideRecipient = type === 'case' || type === 'notice';
        recipientWrap.classList.toggle('d-none', hideRecipient);
        recipientInput.disabled = hideRecipient;
        if (hideRecipient) {
            recipientInput.value = ownerFullName(activeEstablishment);
        }

        const attachmentsWrap = document.getElementById('detail-record-attachments-wrap');
        const attachmentsInput = document.getElementById('detail-record-attachments');
        const isCase = type === 'case';
        attachmentsWrap.classList.toggle('d-none', !isCase);
        attachmentsInput.disabled = !isCase;

        const templateWrap = document.getElementById('detail-record-template-wrap');
        const templateSelect = document.getElementById('detail-record-template');
        const isNotice = type === 'notice';
        templateWrap.classList.toggle('d-none', !isNotice);
        templateSelect.disabled = !isNotice;

        const notesLabel = document.getElementById('detail-record-notes-label');
        notesLabel.textContent = isNotice ? 'Notice Contents' : 'Findings and notes';

        if (sendEmailBtn) sendEmailBtn.classList.toggle('d-none', !isNotice);
        if (emailFeedback) {
            emailFeedback.className = 'col-12 d-none';
            emailFeedback.textContent = '';
        }

        const recordInstance = getModalInstance(recordModal);
        transitionModal(detailModal, () => {
            recordInstance.show();
            if (isNotice) {
                const defaultOption = templateSelect.querySelector('option[data-default="1"]') || templateSelect.options[1];
                if (defaultOption) {
                    templateSelect.value = defaultOption.value;
                    initNoticeEditor(defaultOption.value);
                } else {
                    initNoticeEditor('');
                }
            }
        });
    });

    const viewToEditBtn = document.getElementById('viewToEditEstablishmentBtn');
    if (viewToEditBtn) {
        viewToEditBtn.addEventListener('click', () => {
            if (!activeEstablishment || !activeEstablishment.id) return;
            const targetId = activeEstablishment.id;
            const targetData = activeEstablishment;
            const editInstance = getModalInstance(establishmentModal);
            transitionModal(detailModal, () => {
                skipNextEstablishmentPopulate = true;
                populateEstablishmentForm(true, targetId, targetData);
                editInstance.show();
            });
        });
    }
})();
</script>
<?= $this->endSection(); ?>
