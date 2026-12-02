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
    </div>

    <section class="app-card">
        <div class="table-responsive">
            <table id="citizens-table" class="table table-hover align-middle w-100">
                <thead>
                    <tr>
                        <th>Citizen ID</th>
                        <th>Full name</th>
                        <th>Sex</th>
                        <th>Age</th>
                        <th>Barangay</th>
                        <th>Residency</th>
                        <th>Household</th>
                        <th>Classifications</th>
                        <th>Verification</th>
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
    const table = new DataTable('#citizens-table', {
        processing: true, serverSide: true, responsive: true, pageLength: 25, order: [[1, 'asc']],
        ajax: { url: '<?= base_url('api/v1/cims/citizens'); ?>', data: function (data) {
            data.residency_status = $('#filter-residency').val();
            data.verification_status = $('#filter-verification').val();
            data.barangay_id = $('#filter-barangay').val();
        }},
        columns: [
            {data:'cid'}, {data:'full_name', render: DataTable.render.text()}, {data:'sex', defaultContent:'—'},
            {data:'age', defaultContent:'—'}, {data:'barangay', defaultContent:'Unassigned', render: DataTable.render.text()},
            {data:'residency_status'}, {data:'household_no', defaultContent:'—'}, {data:'classification_summary', defaultContent:'—', render:DataTable.render.text()}, {data:'verification_status'},
            {data:'record_status'}, {data:'updated_at'},
            {data:'id', orderable:false, searchable:false, className:'text-end', render:function(id){
                const profile = '<?= base_url('cims/citizens'); ?>/' + encodeURIComponent(id);
                return '<a class="btn btn-sm btn-outline-primary" href="' + profile + '" aria-label="Open citizen profile"><i data-feather="eye" aria-hidden="true"></i><span>View</span></a>';
            }}
        ]
    });
    $('#filter-residency,#filter-verification,#filter-barangay').on('change', function(){ table.ajax.reload(); });
    $('#export-citizens').on('click', function (event) {
        event.preventDefault();
        const url = new URL(this.href, window.location.origin);
        url.searchParams.set('search', table.search());
        url.searchParams.set('residency_status', $('#filter-residency').val());
        url.searchParams.set('verification_status', $('#filter-verification').val());
        url.searchParams.set('barangay_id', $('#filter-barangay').val());
        window.location.assign(url.toString());
    });
});
</script>
<?= $this->endSection(); ?>
