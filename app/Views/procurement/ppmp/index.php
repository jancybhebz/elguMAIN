<?php $this->extend('layouts/main'); ?>

<?= $this->section('styles'); ?>
<style>
.ppmp-stat-card {
    flex-direction: row;
    align-items: center;
    justify-content: flex-start;
    gap: 0.65rem;
    padding: 0.55rem 0.8rem;
}
.ppmp-stat-card .app-stat-card__icon {
    width: 30px;
    height: 30px;
    border-radius: 6px;
}
.ppmp-stat-card .app-stat-card__icon .feather,
.ppmp-stat-card .app-stat-card__icon svg.feather {
    width: 15px;
    height: 15px;
}
.ppmp-stat-card .app-stat-card__value {
    margin-top: 0;
    font-size: 1.05rem;
    line-height: 1.15;
}
.ppmp-stat-card .app-stat-card__label {
    font-size: 0.72rem;
    line-height: 1.2;
}
#ppmpListTable_wrapper .dt-layout-end {
    display: flex;
    flex-wrap: wrap;
    align-items: center;
    justify-content: flex-end;
    gap: 0.45rem;
}
.ppmp-dt-filter-trigger {
    display: inline-flex;
    align-items: center;
    gap: 0.35rem;
}
.ppmp-status-tabs .nav-link {
    padding: 0.28rem 0.65rem;
    font-size: 0.8rem;
}
.ppmp-repeater-table th { font-size: .78rem; white-space: nowrap; vertical-align: middle; }
.ppmp-repeater-table td { min-width: 130px; vertical-align: top; }
.ppmp-repeater-table td.col-desc { min-width: 240px; }
.ppmp-repeater-table td.col-sm { min-width: 95px; }
@media (min-width: 1200px) {
    .ppmp-modal-xl {
        --bs-modal-width: 92vw;
        max-width: 1380px;
    }
}
.ppmp-submodal {
    z-index: 1065;
}
</style>
<?= $this->endSection(); ?>

<?= $this->section('content'); ?>
<?php
$ppmps        = is_array($ppmps ?? null) ? $ppmps : [];
$offices      = is_array($offices ?? null) ? $offices : [];
$filters      = is_array($filters ?? null) ? $filters : [];
$statusCounts = is_array($statusCounts ?? null) ? $statusCounts : [];
$permissions  = is_array($procurementPermissions ?? null) ? $procurementPermissions : [];
$canApp       = in_array('app.view', $permissions, true) || in_array('app.manage', $permissions, true);
$canManagePpmp = in_array('ppmp.manage', $permissions, true);
$canExport    = in_array('ppmp.export', $permissions, true);
$canManagePreferences = in_array('preferences.manage', $permissions, true);

$badgeMap = [
    'draft'           => 'secondary',
    'submitted'       => 'warning',
    'budget_verified' => 'info',
    'approved'        => 'success',
    'consolidated'    => 'primary',
];

$activeFilterCount = 0;
foreach (['fiscal_year', 'office_id', 'plan_type', 'status'] as $fk) {
    if ((string) ($filters[$fk] ?? '') !== '') {
        $activeFilterCount++;
    }
}

$forVerificationCount = (int) (($statusCounts['submitted'] ?? 0) + ($statusCounts['budget_verified'] ?? 0));
$approvedCount        = (int) (($statusCounts['approved'] ?? 0) + ($statusCounts['consolidated'] ?? 0));
?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">RA 12009 (NGPA) &bull; GPPB Res. No. 03-2025</div>
            <h1 class="app-header__title">Project Procurement Management Plans (PPMP)</h1>
        </div>
        <div class="app-header__actions d-flex flex-wrap gap-2">
            <?php if ($canApp): ?>
                <a class="btn btn-outline-primary" href="<?= base_url('procurement/app'); ?>">
                    <i data-feather="layers" aria-hidden="true"></i>
                    <span>APP Consolidation</span>
                </a>
            <?php endif; ?>
            <?php if ($canManagePreferences): ?>
                <a class="btn btn-outline-secondary" href="<?= base_url('procurement/preferences'); ?>">
                    <i data-feather="settings" aria-hidden="true"></i>
                    <span>Preferences</span>
                </a>
            <?php endif; ?>
            <?php if ($canManagePpmp): ?>
                <a class="btn btn-primary js-ppmp-create"
                   href="<?= base_url('procurement/ppmp/create'); ?>"
                   data-url="<?= base_url('procurement/ppmp/create?modal=1'); ?>"
                   data-ppmp-no="New NGPA PPMP (RA 12009)">
                    <i data-feather="plus" aria-hidden="true"></i>
                    <span>New PPMP</span>
                </a>
            <?php endif; ?>
        </div>
    </header>

    <div class="row row-cols-2 row-cols-md-4 g-2 mb-3">
        <div class="col">
            <div class="app-stat-card ppmp-stat-card h-100">
                <div class="app-stat-card__icon"><i data-feather="file-text" aria-hidden="true"></i></div>
                <div class="app-stat-card__body">
                    <div class="app-stat-card__value"><?= count($ppmps); ?></div>
                    <div class="app-stat-card__label">Total PPMPs</div>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="app-stat-card ppmp-stat-card h-100">
                <div class="app-stat-card__icon app-stat-card__icon--warning"><i data-feather="clock" aria-hidden="true"></i></div>
                <div class="app-stat-card__body">
                    <div class="app-stat-card__value"><?= $forVerificationCount; ?></div>
                    <div class="app-stat-card__label">For Verification / Approval</div>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="app-stat-card ppmp-stat-card h-100">
                <div class="app-stat-card__icon app-stat-card__icon--success"><i data-feather="check-circle" aria-hidden="true"></i></div>
                <div class="app-stat-card__body">
                    <div class="app-stat-card__value"><?= $approvedCount; ?></div>
                    <div class="app-stat-card__label">Approved / Consolidated</div>
                </div>
            </div>
        </div>
        <div class="col">
            <div class="app-stat-card ppmp-stat-card h-100">
                <div class="app-stat-card__icon app-stat-card__icon--info"><i data-feather="dollar-sign" aria-hidden="true"></i></div>
                <div class="app-stat-card__body">
                    <div class="app-stat-card__value">&#8369;<?= esc(number_format((float) ($totalBudget ?? 0), 2)); ?></div>
                    <div class="app-stat-card__label">Total Estimated Budget</div>
                </div>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                <ul class="nav nav-pills ppmp-status-tabs" id="ppmpStatusTabs" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button type="button" class="nav-link active" data-status-pattern="">
                            All <span class="badge bg-light text-dark ms-1"><?= count($ppmps); ?></span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button type="button" class="nav-link" data-status-pattern="^Draft$">
                            Draft <span class="badge bg-light text-dark ms-1"><?= (int) ($statusCounts['draft'] ?? 0); ?></span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button type="button" class="nav-link" data-status-pattern="^(Submitted|Budget Verified)$">
                            For Verification <span class="badge bg-light text-dark ms-1"><?= $forVerificationCount; ?></span>
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button type="button" class="nav-link" data-status-pattern="^(Approved|Consolidated)$">
                            Approved <span class="badge bg-light text-dark ms-1"><?= $approvedCount; ?></span>
                        </button>
                    </li>
                </ul>

                <div id="ppmpBulkActionBar" class="d-none d-flex flex-wrap align-items-center gap-2 bg-light border rounded px-2 py-1">
                    <span class="small fw-semibold"><span id="ppmpSelectedCount">0</span> selected</span>
                    <?php if ($canExport): ?><button type="button" class="btn btn-sm btn-success" id="ppmpBatchExportBtn">Batch Export XLSX</button><?php endif; ?>
                    <?php if ($canApp): ?>
                        <a href="<?= base_url('procurement/app'); ?>" class="btn btn-sm btn-outline-primary">APP Consolidation</a>
                    <?php endif; ?>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="ppmpClearSelectionBtn">Clear</button>
                </div>
            </div>

            <div id="ppmpFilterStaging" class="mb-2">
                <div id="ppmpFilterTriggerGroup" class="ppmp-dt-filter-trigger">
                    <button type="button"
                            class="btn btn-sm <?= $activeFilterCount > 0 ? 'btn-primary' : 'btn-outline-secondary'; ?> d-inline-flex align-items-center gap-1"
                            data-bs-toggle="modal"
                            data-bs-target="#ppmpFilterModal">
                        <i data-feather="filter" style="width: 14px; height: 14px;" aria-hidden="true"></i>
                        <span>Filter</span>
                        <?php if ($activeFilterCount > 0): ?>
                            <span class="badge bg-light text-dark"><?= $activeFilterCount; ?></span>
                        <?php endif; ?>
                    </button>
                    <?php if ($activeFilterCount > 0): ?>
                        <a href="<?= base_url('procurement/ppmp'); ?>" class="btn btn-sm btn-outline-secondary" title="Clear active filters">Reset</a>
                    <?php endif; ?>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-hover align-middle data-table" id="ppmpListTable">
                    <thead>
                        <tr>
                            <?php if ($canExport): ?><th class="actions-column text-center" style="width: 32px;">
                                <input type="checkbox" class="form-check-input" id="ppmpSelectAll" aria-label="Select all visible PPMPs">
                            </th><?php endif; ?>
                            <th>PPMP No.</th>
                            <th>FY</th>
                            <th>Plan Type</th>
                            <th>Office / Unit</th>
                            <th>Market Scoping Ref.</th>
                            <th class="text-center">Items</th>
                            <th class="text-end">Estimated Budget</th>
                            <th>Status</th>
                            <th class="actions-column text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($ppmps as $row): ?>
                            <?php $st = (string) ($row['status'] ?? 'draft'); ?>
                            <tr>
                                <?php if ($canExport): ?><td class="text-center">
                                    <input type="checkbox" class="form-check-input ppmp-row-chk" value="<?= (int) $row['id']; ?>" aria-label="Select <?= esc($row['ppmp_no'], 'attr'); ?>">
                                </td><?php endif; ?>
                                <td class="fw-semibold">
                                    <a href="<?= base_url('procurement/ppmp/' . (int) $row['id']); ?>"
                                       class="js-ppmp-view"
                                       data-ppmp-id="<?= (int) $row['id']; ?>"
                                       data-ppmp-no="<?= esc($row['ppmp_no'], 'attr'); ?>"
                                       data-url="<?= base_url('procurement/ppmp/' . (int) $row['id'] . '?modal=1'); ?>">
                                        <?= esc($row['ppmp_no']); ?>
                                    </a>
                                    <?php if ((int) ($row['version'] ?? 1) > 1): ?>
                                        <span class="badge bg-light text-dark border">v<?= (int) $row['version']; ?></span>
                                    <?php endif; ?>
                                </td>
                                <td><?= esc((string) $row['fiscal_year']); ?></td>
                                <td><span class="badge bg-<?= $row['plan_type'] === 'final' ? 'dark' : 'secondary'; ?>"><?= esc(strtoupper((string) $row['plan_type'])); ?></span></td>
                                <td><?= esc(($row['office_code'] ? $row['office_code'] . ' — ' : '') . ($row['office_name'] ?? '')); ?></td>
                                <td><?= esc($row['market_scoping_ref'] ?: '—'); ?></td>
                                <td class="text-center"><?= (int) ($row['item_count'] ?? 0); ?></td>
                                <td class="text-end fw-semibold">&#8369;<?= esc(number_format((float) ($row['total_budget'] ?? 0), 2)); ?></td>
                                <td><span class="badge bg-<?= $badgeMap[$st] ?? 'secondary'; ?>"><?= esc(ucwords(str_replace('_', ' ', $st))); ?></span></td>
                                <td class="text-end text-nowrap">
                                    <a class="btn btn-sm btn-outline-primary js-ppmp-view"
                                       href="<?= base_url('procurement/ppmp/' . (int) $row['id']); ?>"
                                       data-ppmp-id="<?= (int) $row['id']; ?>"
                                       data-ppmp-no="<?= esc($row['ppmp_no'], 'attr'); ?>"
                                       data-url="<?= base_url('procurement/ppmp/' . (int) $row['id'] . '?modal=1'); ?>"
                                       title="View">View</a>
                                    <?php if ($st === 'draft' && $canManagePpmp): ?>
                                        <a class="btn btn-sm btn-outline-secondary js-ppmp-edit"
                                           href="<?= base_url('procurement/ppmp/' . (int) $row['id'] . '/edit'); ?>"
                                           data-ppmp-id="<?= (int) $row['id']; ?>"
                                           data-ppmp-no="<?= esc($row['ppmp_no'], 'attr'); ?>"
                                           data-url="<?= base_url('procurement/ppmp/' . (int) $row['id'] . '/edit?modal=1'); ?>"
                                           title="Edit">Edit</a>
                                    <?php endif; ?>
                                    <?php if ($canExport): ?>
                                        <a class="btn btn-sm btn-outline-success" href="<?= base_url('procurement/ppmp/' . (int) $row['id'] . '/export-excel'); ?>" title="Export Excel">XLSX</a>
                                        <a class="btn btn-sm btn-outline-danger" href="<?= base_url('procurement/ppmp/' . (int) $row['id'] . '/export-pdf'); ?>" target="_blank" title="Export PDF">PDF</a>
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

<!-- Hidden form for Batch Excel Export -->
<?php if ($canExport): ?><form method="post" action="<?= base_url('procurement/ppmp/batch-export-excel'); ?>" id="ppmpBatchExportForm" class="d-none">
    <?= csrf_field(); ?>
    <div id="ppmpBatchExportInputs"></div>
</form><?php endif; ?>

<!-- Small Modal for PPMP Filters -->
<div class="modal fade" id="ppmpFilterModal" tabindex="-1" aria-labelledby="ppmpFilterModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-sm modal-dialog-centered">
        <div class="modal-content">
            <form method="get" action="<?= base_url('procurement/ppmp'); ?>" id="ppmpFilterForm">
                <div class="modal-header py-2">
                    <h6 class="modal-title mb-0" id="ppmpFilterModalLabel">Filter PPMPs</h6>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-2">
                        <label class="form-label form-label-sm mb-1" for="filter_fy">Fiscal Year</label>
                        <input type="number"
                               class="form-control form-control-sm"
                               id="filter_fy"
                               name="fiscal_year"
                               min="2024"
                               max="2100"
                               value="<?= esc((string) ($filters['fiscal_year'] ?? ''), 'attr'); ?>"
                               placeholder="All Years">
                    </div>
                    <div class="mb-2">
                        <label class="form-label form-label-sm mb-1" for="filter_office">Office / End-User Unit</label>
                        <select class="form-select form-select-sm" id="filter_office" name="office_id">
                            <option value="">All Offices</option>
                            <?php foreach ($offices as $office): ?>
                                <option value="<?= (int) $office['id']; ?>"<?= ((string) ($filters['office_id'] ?? '') === (string) $office['id']) ? ' selected' : ''; ?>>
                                    <?= esc(($office['office_code'] ? $office['office_code'] . ' — ' : '') . $office['office_name']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-2">
                        <label class="form-label form-label-sm mb-1" for="filter_type">Plan Type</label>
                        <select class="form-select form-select-sm" id="filter_type" name="plan_type">
                            <option value="">All Types</option>
                            <option value="indicative"<?= (($filters['plan_type'] ?? '') === 'indicative') ? ' selected' : ''; ?>>Indicative</option>
                            <option value="final"<?= (($filters['plan_type'] ?? '') === 'final') ? ' selected' : ''; ?>>Final</option>
                        </select>
                    </div>
                    <div class="mb-0">
                        <label class="form-label form-label-sm mb-1" for="filter_status">Status</label>
                        <select class="form-select form-select-sm" id="filter_status" name="status">
                            <option value="">All Statuses</option>
                            <?php foreach (['draft', 'submitted', 'budget_verified', 'approved', 'consolidated'] as $st): ?>
                                <option value="<?= esc($st, 'attr'); ?>"<?= (($filters['status'] ?? '') === $st) ? ' selected' : ''; ?>>
                                    <?= esc(ucwords(str_replace('_', ' ', $st))); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer py-2 justify-content-between">
                    <a href="<?= base_url('procurement/ppmp'); ?>" class="btn btn-sm btn-outline-secondary">Reset</a>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                        <button type="submit" class="btn btn-sm btn-primary">Apply</button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Large Scrollable Modal for PPMP Create, View & Edit -->
<div class="modal fade" id="ppmpActionModal" tabindex="-1" aria-labelledby="ppmpActionModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable ppmp-modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <div class="small text-muted" id="ppmpActionModalSubtitle">RA 12009 (NGPA)</div>
                    <h5 class="modal-title mb-0" id="ppmpActionModalLabel">PPMP Details</h5>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="ppmpActionModalBody">
                <div class="text-center py-5 text-muted">Loading...</div>
            </div>
        </div>
    </div>
</div>

<?= $this->include('procurement/ppmp/_form_submodals'); ?>
<?= $this->endSection(); ?>

<?= $this->section('javascript'); ?>
<?= $this->include('procurement/ppmp/_form_scripts'); ?>
<script <?= csp_script_nonce() ?>>
$(function () {
    // Move Filter trigger button right before the DataTable search box
    function attachFiltersToSearchBox() {
        var $wrapper = $('#ppmpListTable_wrapper');
        var $search = $wrapper.find('.dt-search');
        var $filterTrigger = $('#ppmpFilterTriggerGroup');
        if ($search.length && $filterTrigger.length && !$filterTrigger.parent().is($search.parent())) {
            $filterTrigger.insertBefore($search);
            $('#ppmpFilterStaging').remove();
            if (window.feather) {
                window.feather.replace();
            }
        }
    }

    if ($.fn.dataTable && $.fn.dataTable.isDataTable('#ppmpListTable')) {
        attachFiltersToSearchBox();
    } else {
        $('#ppmpListTable').one('init.dt', attachFiltersToSearchBox);
    }

    // Quick Status Tabs (client-side DataTables column filter on Status col index 8)
    $('#ppmpStatusTabs').on('click', '.nav-link', function () {
        var $btn = $(this);
        $('#ppmpStatusTabs .nav-link').removeClass('active');
        $btn.addClass('active');

        if ($.fn.dataTable && $.fn.dataTable.isDataTable('#ppmpListTable')) {
            var dt = $('#ppmpListTable').DataTable();
            var pattern = $btn.attr('data-status-pattern') || '';
            dt.column(8).search(pattern, true, false).draw();
        }
    });

    // Multi-row selection & Bulk Actions
    function updateBulkBar() {
        var checked = $('.ppmp-row-chk:checked').length;
        $('#ppmpSelectedCount').text(checked);
        $('#ppmpBulkActionBar').toggleClass('d-none', checked === 0);
    }

    $(document).on('change', '#ppmpSelectAll', function () {
        var isChecked = this.checked;
        $('#ppmpListTable tbody .ppmp-row-chk').prop('checked', isChecked);
        updateBulkBar();
    });

    $(document).on('change', '.ppmp-row-chk', function () {
        var totalVisible = $('#ppmpListTable tbody .ppmp-row-chk').length;
        var checkedVisible = $('#ppmpListTable tbody .ppmp-row-chk:checked').length;
        $('#ppmpSelectAll').prop('checked', totalVisible > 0 && checkedVisible === totalVisible);
        updateBulkBar();
    });

    $('#ppmpClearSelectionBtn').on('click', function () {
        $('#ppmpSelectAll, .ppmp-row-chk').prop('checked', false);
        updateBulkBar();
    });

    $('#ppmpBatchExportBtn').on('click', function () {
        var $container = $('#ppmpBatchExportInputs').empty();
        $('.ppmp-row-chk:checked').each(function () {
            $('<input>', { type: 'hidden', name: 'ids[]', value: $(this).val() }).appendTo($container);
        });
        if ($container.children().length > 0) {
            $('#ppmpBatchExportForm').trigger('submit');
        }
    });

    // Large Scrollable Modal for Create / View / Edit
    var modalEl = document.getElementById('ppmpActionModal');
    var modalBody = document.getElementById('ppmpActionModalBody');
    var modalTitle = document.getElementById('ppmpActionModalLabel');
    var modalSubtitle = document.getElementById('ppmpActionModalSubtitle');

    function openPpmpModal(url, fallbackTitle) {
        if (!modalEl || !url) return;
        modalTitle.textContent = fallbackTitle || 'PPMP';
        modalSubtitle.textContent = 'RA 12009 (NGPA)';
        modalBody.innerHTML = '<div class="d-flex justify-content-center align-items-center py-5 text-muted gap-2"><div class="spinner-border spinner-border-sm" role="status"></div><span>Loading...</span></div>';

        var modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
        modal.show();

        fetch(url, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (res) {
            return res.text().then(function (html) {
                return { ok: res.ok, html: html };
            });
        })
        .then(function (result) {
            modalBody.innerHTML = result.html;
            var metaEl = modalBody.querySelector('[data-ppmp-modal-meta]');
            if (metaEl) {
                var t = metaEl.getAttribute('data-ppmp-title');
                var sub = metaEl.getAttribute('data-ppmp-subtitle');
                if (t) modalTitle.textContent = t;
                if (sub) modalSubtitle.textContent = sub;
            }
            if (window.feather) {
                window.feather.replace();
            }
            if (modalBody.querySelector('#ppmpForm') && typeof window.initPpmpForm === 'function') {
                window.initPpmpForm();
            } else if (typeof window.initPpmpItemSearch === 'function') {
                window.initPpmpItemSearch(modalBody);
            }
        })
        .catch(function () {
            modalBody.innerHTML = '<div class="alert alert-danger mb-0">Failed to load PPMP content. Please try again.</div>';
        });
    }

    $(document).on('click', '.js-ppmp-create, .js-ppmp-view, .js-ppmp-edit', function (e) {
        if (e.ctrlKey || e.metaKey || e.shiftKey) return;
        e.preventDefault();
        var $el = $(this);
        var url = $el.attr('data-url');
        var ppmpNo = $el.attr('data-ppmp-no') || '';
        var title = $el.hasClass('js-ppmp-create')
            ? ppmpNo
            : (($el.hasClass('js-ppmp-edit') ? 'Edit PPMP ' : 'PPMP ') + ppmpNo);
        openPpmpModal(url, title);
    });

    // AJAX Form Submission inside Modal (Save/Update Draft & Workflow Actions)
    $(document).on('submit', '#ppmpActionModalBody form[data-ppmp-ajax-action]', function (e) {
        if (e.isDefaultPrevented()) return;
        e.preventDefault();

        var form = this;
        var $form = $(form);
        var $alert = $('#ppmpModalAlert');
        $alert.addClass('d-none').text('');

        var $submitBtn = $form.find('button[type="submit"]').first();
        var origHtml = $submitBtn.html();
        $submitBtn.prop('disabled', true).html('<span class="spinner-border spinner-border-sm me-1" role="status"></span>Processing...');

        fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        })
        .then(function (res) {
            return res.json().catch(function () {
                throw new Error('Unexpected server response.');
            });
        })
        .then(function (json) {
            if (json.csrf_token && json.csrf_hash) {
                document.querySelectorAll('input[name="' + json.csrf_token + '"]').forEach(function (el) {
                    el.value = json.csrf_hash;
                });
            }
            if (!json.success) {
                $alert.text(json.message || 'Action failed. Please review your input.').removeClass('d-none');
                modalBody.scrollTop = 0;
                $submitBtn.prop('disabled', false).html(origHtml);
                return;
            }
            if (json.open_edit_id) {
                window.location.href = '<?= base_url('procurement/ppmp'); ?>?open_edit=' + encodeURIComponent(json.open_edit_id);
                return;
            }
            window.location.reload();
        })
        .catch(function (err) {
            $alert.text(err.message || 'Network error while submitting request.').removeClass('d-none');
            modalBody.scrollTop = 0;
            $submitBtn.prop('disabled', false).html(origHtml);
        });
    });

    // Keep stacked sub-modal backdrops behind the sub-modal
    $(document).on('show.bs.modal', '.ppmp-submodal', function () {
        setTimeout(function () {
            var $backdrops = $('.modal-backdrop');
            if ($backdrops.length > 1) {
                $backdrops.last().css('z-index', 1060);
            }
        }, 0);
    });

    // Auto-open edit modal when redirected from Clone Revision
    var params = new URLSearchParams(window.location.search);
    var openEditId = params.get('open_edit');
    if (openEditId && /^\d+$/.test(openEditId)) {
        openPpmpModal('<?= base_url('procurement/ppmp'); ?>/' + openEditId + '/edit?modal=1', 'Edit Cloned PPMP');
    }
});
</script>
<?= $this->endSection(); ?>
