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
                <a class="btn btn-primary" href="<?= base_url('cims/households/new'); ?>">
                    <i data-feather="home" aria-hidden="true"></i>
                    <span>Register household</span>
                </a>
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
<?= $this->endSection(); ?>
<?= $this->section('javascript'); ?>
<script <?= csp_script_nonce() ?>>
$(function () {
    new DataTable('#households-table', {
        processing: true, serverSide: true, responsive: true, pageLength: 25, order: [[5, 'desc']],
        ajax: '<?= base_url('api/v1/cims/households'); ?>',
        columns: [
            {data:'household_no'},
            {data:'reference_label', render: DataTable.render.text()},
            {data:'barangay', defaultContent:'Unassigned', render: DataTable.render.text()},
            {data:'member_count'},
            {data:'verification_status'},
            {data:'updated_at'},
            {data:'id', orderable:false, searchable:false, className:'text-end', render:function(id){
                return '<a class="btn btn-sm btn-outline-primary" href="<?= base_url('cims/households'); ?>/' + encodeURIComponent(id) + '"><i data-feather="eye" aria-hidden="true"></i><span>View</span></a>';
            }}
        ]
    });
});
</script>
<?= $this->endSection(); ?>
