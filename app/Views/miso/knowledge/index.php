<?php $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<?php $perms = $misoPermissions ?? []; ?>
<div class="app-page miso-shell">
    <header class="app-header">
        <div><div class="app-eyebrow">Self-Service &amp; SOPs</div><h1 class="app-header__title">MISO Knowledge Base</h1></div>
        <?php if (in_array('miso.knowledge.manage', $perms, true)): ?>
            <div class="app-header__actions"><button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#misoKbModal">New Article</button></div>
        <?php endif; ?>
    </header>
    <?= $this->include('miso/partials/nav'); ?>
    <div class="mb-3"><input type="search" id="misoKbSearch" class="form-control" placeholder="Search troubleshooting guides, FAQs, or tags..."></div>

    <div class="row g-3" id="misoKbList">
        <?php foreach (($articles ?? []) as $a): ?>
            <div class="col-md-6 miso-kb-card"><div class="card border-0 shadow-sm h-100"><div class="card-body">
                <div class="d-flex justify-content-between"><h5 class="card-title mb-1"><?= esc($a['title']); ?></h5><span class="badge bg-light text-dark"><?= esc($a['audience']); ?></span></div>
                <div class="small text-muted mb-2"><?= esc($a['category_name'] ?? 'General'); ?></div>
                <div><?= $a['content_html']; ?></div>
            </div></div></div>
        <?php endforeach; ?>
    </div>
</div>

<?php if (in_array('miso.knowledge.manage', $perms, true)): ?>
<div class="modal fade" id="misoKbModal" tabindex="-1"><div class="modal-dialog modal-xl modal-fullscreen-lg-down modal-dialog-scrollable"><form method="post" action="<?= base_url('miso/knowledge/save'); ?>" class="modal-content">
    <?= csrf_field(); ?>
    <div class="modal-header">
        <h5 class="modal-title">Publish Knowledge Base Article</h5>
        <div class="ms-auto d-flex align-items-center gap-2">
            <button type="button" class="btn btn-sm btn-outline-secondary miso-modal-maximize" aria-pressed="false" title="Maximize modal"><i data-feather="maximize-2" aria-hidden="true"></i></button>
            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
        </div>
    </div>
    <div class="modal-body">
        <input type="text" name="title" class="form-control mb-2" placeholder="Article Title" required>
        <div class="row g-2 mb-2">
            <div class="col-md-6"><select name="category_id" class="form-select"><option value="">— Category —</option><?php foreach (($categories ?? []) as $c): ?><option value="<?= (int) $c['id']; ?>"><?= esc($c['name']); ?></option><?php endforeach; ?></select></div>
            <div class="col-md-6"><select name="audience" class="form-select"><option value="employee">Employee</option><option value="internal">Internal MISO</option><option value="public">Public</option></select></div>
        </div>
        <textarea name="content_html" class="form-control" rows="6" placeholder="Article content..." required></textarea>
    </div>
    <div class="modal-footer"><button type="submit" class="btn btn-primary">Publish</button></div>
</form></div></div>
<?php endif; ?>
<?= $this->endSection(); ?>
<?= $this->section('scripts'); ?>
<script <?= csp_script_nonce(); ?>>
$('#misoKbSearch').on('input', function () {
    var q = $(this).val().toLowerCase();
    $('.miso-kb-card').each(function () {
        $(this).toggle($(this).text().toLowerCase().indexOf(q) !== -1);
    });
});
</script>
<?= $this->endSection(); ?>
