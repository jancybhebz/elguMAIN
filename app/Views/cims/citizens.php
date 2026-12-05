<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">CIMS</div>
            <h1 class="app-header__title">Citizen Registry</h1>
        </div>
        <div class="app-header__actions">
            <?php if ($canImport) : ?>
                <a class="btn btn-outline-secondary" href="<?= base_url('cims/imports'); ?>">
                    <i data-feather="upload" aria-hidden="true"></i><span>Imports</span>
                </a>
            <?php endif; ?>
            <?php if ($canExport) : ?>
                <a id="export-citizens" class="btn btn-outline-secondary" href="<?= base_url('cims/citizens/export'); ?>">
                    <i data-feather="download" aria-hidden="true"></i><span>Export CSV</span>
                </a>
            <?php endif; ?>
            <button id="print-selected-cards" class="btn btn-outline-secondary" type="button" disabled>
                <i data-feather="credit-card" aria-hidden="true"></i><span>Print selected IDs</span>
            </button>
            <?php if ($canCreate) : ?>
                <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#cimsCitizenFormModal">
                    <i data-feather="user-plus" aria-hidden="true"></i><span>Register citizen</span>
                </button>
            <?php endif; ?>
        </div>
    </header>

    <div class="app-filter-bar">
        <select id="filter-residency" class="form-select" style="max-width:210px" aria-label="Filter by residency">
            <option value="">All residency statuses</option>
            <option value="permanent">Permanent</option>
            <option value="temporary">Temporary</option>
            <option value="non_resident">Non-resident</option>
        </select>
        <select id="filter-verification" class="form-select" style="max-width:210px" aria-label="Filter by verification">
            <option value="">All verification statuses</option>
            <option value="verified">Verified</option>
            <option value="unverified">Unverified</option>
            <option value="pending">Pending</option>
        </select>
        <select id="filter-barangay" class="form-select" style="max-width:240px" aria-label="Filter by barangay">
            <option value="">All barangays</option>
            <?php foreach ($barangays as $barangay) : ?>
                <option value="<?= esc($barangay['id'], 'attr'); ?>"><?= esc($barangay['name']); ?></option>
            <?php endforeach; ?>
        </select>
        <select id="filter-source" class="form-select" style="max-width:190px" aria-label="Filter by record source">
            <option value="">All sources</option>
            <option value="cbms">CBMS</option>
            <option value="import">Import</option>
            <option value="admin">Admin</option>
        </select>
    </div>

    <section class="app-card">
        <div class="table-responsive">
            <table id="citizens-table" class="table table-hover align-middle w-100">
                <thead>
                    <tr>
                        <th style="width:32px"><input type="checkbox" class="form-check-input" id="select-all-citizens" aria-label="Select all citizens"></th>
                        <th>Citizen ID</th>
                        <th>Full name</th>
                        <th>Sex</th>
                        <th>Age</th>
                        <th>Barangay</th>
                        <th>Residency</th>
                        <th>Household</th>
                        <th>Classifications</th>
                        <th>Verification</th>
                        <th>QR Card</th>
                        <th>Status</th>
                        <th>Updated</th>
                        <th class="text-end actions-column">Actions</th>
                    </tr>
                </thead>
            </table>
        </div>
    </section>
</div>
<?php if ($canCreate) : ?><?= view('cims/citizen_form', ['embeddedModal' => true, 'title' => 'Register Citizen', 'citizen' => null, 'barangays' => $barangays, 'action' => base_url('cims/citizens')]); ?><?php endif; ?>
<?= $this->endSection(); ?>
<?= $this->section('javascript'); ?>
<script <?= csp_script_nonce() ?>>
$(function () {
    const selectedIds = new Set();
    const updateBatchButton = () => {
        const btn = document.getElementById('print-selected-cards');
        if (!btn) return;
        btn.disabled = selectedIds.size === 0;
        const label = btn.querySelector('span');
        if (label) label.textContent = selectedIds.size > 0 ? 'Print selected IDs (' + selectedIds.size + ')' : 'Print selected IDs';
    };

    const table = new DataTable('#citizens-table', {
        processing: true, serverSide: true, responsive: true, pageLength: 25, order: [[2, 'asc']],
        ajax: { url: '<?= base_url('api/v1/cims/citizens'); ?>', data: function (data) {
            data.residency_status = $('#filter-residency').val();
            data.verification_status = $('#filter-verification').val();
            data.barangay_id = $('#filter-barangay').val();
            data.record_source = $('#filter-source').val();
        }},
        drawCallback: function () {
            if (window.feather) feather.replace();
            $('#citizens-table .js-citizen-select').each(function () {
                this.checked = selectedIds.has(String(this.value));
            });
        },
        columns: [
            {data:'id', orderable:false, searchable:false, render:function(id){
                const checked = selectedIds.has(String(id)) ? ' checked' : '';
                return '<input type="checkbox" class="form-check-input js-citizen-select" value="' + encodeURIComponent(id) + '"' + checked + ' aria-label="Select citizen">';
            }},
            {data:'cid', render:function(cid, type, row){
                const text = DataTable.render.text().display(cid || '');
                if (type !== 'display') return text;
                const badge = row && row.record_source === 'cbms' ? ' <span class="badge text-bg-info ms-1">CBMS</span>' : '';
                return text + badge;
            }}, {data:'full_name', render: DataTable.render.text()}, {data:'sex', defaultContent:'—'},
            {data:'age', defaultContent:'—'}, {data:'barangay', defaultContent:'Unassigned', render: DataTable.render.text()},
            {data:'residency_status'}, {data:'household_no', defaultContent:'—'}, {data:'classification_summary', defaultContent:'—', render:DataTable.render.text()}, {data:'verification_status'},
            {data:'qr_status', orderable:false, searchable:false, render:function(status){
                const tone = status === 'Active' ? 'text-bg-success' : (status === 'Expired' ? 'text-bg-warning' : 'text-bg-light border');
                return '<span class="badge ' + tone + '">' + (status || 'None') + '</span>';
            }},
            {data:'record_status'}, {data:'updated_at'},
            {data:'id', orderable:false, searchable:false, className:'text-end', render:function(id){
                const profile = '<?= base_url('cims/citizens'); ?>/' + encodeURIComponent(id);
                return '<a class="btn btn-sm btn-outline-primary" href="' + profile + '" aria-label="Open citizen profile"><i data-feather="eye" aria-hidden="true"></i><span>View</span></a>';
            }}
        ]
    });
    $(document).on('change', '.js-citizen-select', function () {
        const val = String(this.value);
        if (this.checked) selectedIds.add(val);
        else selectedIds.delete(val);
        updateBatchButton();
    });
    $('#select-all-citizens').on('change', function () {
        const checked = this.checked;
        $('#citizens-table .js-citizen-select').each(function () {
            this.checked = checked;
            const val = String(this.value);
            if (checked) selectedIds.add(val);
            else selectedIds.delete(val);
        });
        updateBatchButton();
    });
    $('#print-selected-cards').on('click', function () {
        if (selectedIds.size === 0) return;
        const url = new URL('<?= base_url('cims/citizens/cards/print'); ?>', window.location.origin);
        url.searchParams.set('ids', Array.from(selectedIds).join(','));
        window.open(url.toString(), '_blank', 'noopener');
    });
    $('#filter-residency,#filter-verification,#filter-barangay,#filter-source').on('change', function(){ table.ajax.reload(); });
    $('#export-citizens').on('click', function (event) {
        event.preventDefault();
        const url = new URL(this.href, window.location.origin);
        url.searchParams.set('search', table.search());
        url.searchParams.set('residency_status', $('#filter-residency').val());
        url.searchParams.set('verification_status', $('#filter-verification').val());
        url.searchParams.set('barangay_id', $('#filter-barangay').val());
        url.searchParams.set('record_source', $('#filter-source').val());
        window.location.assign(url.toString());
    });
});
</script>
<?= $this->endSection(); ?>
