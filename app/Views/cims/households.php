<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="container-fluid px-3 px-md-4 py-3">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3"><div><div class="text-uppercase small text-secondary">CIMS</div><h1 class="h3 mb-0">Households</h1></div><?php if ($canManage) : ?><a class="btn btn-primary" href="<?= base_url('cims/households/new'); ?>">Register household</a><?php endif; ?></div>
    <div class="table-responsive"><table id="households-table" class="table table-hover align-middle w-100"><thead><tr><th>Household ID</th><th>Reference</th><th>Barangay</th><th>Members</th><th>Verification</th><th>Updated</th><th>Actions</th></tr></thead></table></div>
</div>
<?= $this->endSection(); ?>
<?= $this->section('javascript'); ?>
<script <?= csp_script_nonce() ?>>
$(function(){ new DataTable('#households-table',{processing:true,serverSide:true,responsive:true,pageLength:25,order:[[5,'desc']],ajax:'<?= base_url('api/v1/cims/households'); ?>',columns:[
    {data:'household_no'},{data:'reference_label',render:DataTable.render.text()},{data:'barangay',defaultContent:'Unassigned',render:DataTable.render.text()},
    {data:'member_count'},{data:'verification_status'},{data:'updated_at'},
    {data:'id',orderable:false,searchable:false,render:function(id){return '<a class="btn btn-sm btn-outline-primary" href="<?= base_url('cims/households'); ?>/'+encodeURIComponent(id)+'">View</a>';}}
]});});
</script>
<?= $this->endSection(); ?>
