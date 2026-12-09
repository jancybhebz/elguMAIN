<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
    <div>
        <h1 class="h3 mb-1">Announcement Board</h1>
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0 small"><li class="breadcrumb-item"><a href="<?= base_url('dashboard'); ?>">Dashboard</a></li><li class="breadcrumb-item active">Announcements</li></ol></nav>
    </div>
    <button type="button" class="btn btn-primary btn-sm" id="addAnnBtn" data-bs-toggle="modal" data-bs-target="#annModal">+ New Announcement</button>
</div>

<div class="card border-0 shadow-sm"><div class="card-body"><div class="table-responsive">
    <table class="table table-hover align-middle data-table" width="100%">
        <thead><tr><th>Title</th><th>Category</th><th>Audience</th><th>Priority</th><th>Status</th><th>Publish / Expire</th><th class="text-end">Actions</th></tr></thead>
        <tbody>
            <?php foreach ($announcements as $a) : ?>
                <tr>
                    <td>
                        <?php if ((int) $a['is_pinned'] === 1) : ?><span class="badge bg-warning text-dark me-1">Pinned</span><?php endif; ?>
                        <?php if ((int) $a['is_featured'] === 1) : ?><span class="badge bg-info text-dark me-1">Featured</span><?php endif; ?>
                        <strong><?= esc($a['title']); ?></strong>
                    </td>
                    <td><?= esc($a['category']); ?></td>
                    <td class="small"><?= esc(ucwords(str_replace('_', ' ', (string) $a['audience_type']))); ?></td>
                    <td><span class="badge bg-<?= $a['priority'] === 'urgent' ? 'danger' : ($a['priority'] === 'high' ? 'warning text-dark' : 'secondary'); ?>"><?= esc(ucfirst((string) $a['priority'])); ?></span></td>
                    <td><span class="badge bg-<?= $a['status'] === 'published' ? 'success' : ($a['status'] === 'archived' ? 'secondary' : 'light text-dark border'); ?>"><?= esc(ucfirst((string) $a['status'])); ?></span></td>
                    <td class="small"><?= esc($a['publish_at'] ?? '—'); ?><div class="text-muted">Exp: <?= esc($a['expires_at'] ?? 'None'); ?></div></td>
                    <td class="text-end text-nowrap">
                        <button type="button" class="btn btn-outline-secondary btn-sm btn-view-ann" data-id="<?= (int) $a['id']; ?>">View</button>
                        <button type="button" class="btn btn-outline-primary btn-sm btn-edit-ann" data-ann='<?= esc(json_encode($a), 'attr'); ?>'>Edit</button>
                        <?php if ($a['status'] !== 'published') : ?>
                            <form method="post" action="<?= base_url('announcements/' . (int) $a['id'] . '/status/published'); ?>" class="d-inline"><?= csrf_field(); ?><button class="btn btn-outline-success btn-sm" type="submit">Publish</button></form>
                        <?php else : ?>
                            <form method="post" action="<?= base_url('announcements/' . (int) $a['id'] . '/status/draft'); ?>" class="d-inline"><?= csrf_field(); ?><button class="btn btn-outline-warning btn-sm" type="submit">Unpublish</button></form>
                        <?php endif; ?>
                        <form method="post" action="<?= base_url('announcements/' . (int) $a['id'] . '/status/archived'); ?>" class="d-inline"><?= csrf_field(); ?><button class="btn btn-outline-dark btn-sm" type="submit">Archive</button></form>
                        <form method="post" action="<?= base_url('announcements/' . (int) $a['id'] . '/delete'); ?>" class="d-inline" data-confirm="Delete this announcement?"><?= csrf_field(); ?><button class="btn btn-outline-danger btn-sm" type="submit">Delete</button></form>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div></div></div>

<!-- Add/Edit Announcement Modal -->
<div class="modal fade" id="annModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content">
    <form method="post" action="<?= base_url('announcements/save'); ?>" enctype="multipart/form-data" id="annForm">
        <?= csrf_field(); ?>
        <input type="hidden" name="id" id="annId">
        <div class="modal-header"><h2 class="modal-title fs-5" id="annModalTitle">New Announcement</h2><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body"><div class="row g-3">
            <div class="col-md-8"><label class="form-label">Title</label><input class="form-control" type="text" name="title" id="annTitle" required maxlength="240"></div>
            <div class="col-md-4"><label class="form-label">Category</label><input class="form-control" type="text" name="category" id="annCat" value="General"></div>
            <div class="col-md-4"><label class="form-label">Priority</label><select class="form-select" name="priority" id="annPrio"><option value="low">Low</option><option value="normal" selected>Normal</option><option value="high">High</option><option value="urgent">Urgent</option></select></div>
            <div class="col-md-4"><label class="form-label">Audience</label><select class="form-select" name="audience_type" id="annAud"><option value="all">All Employees</option><option value="dept_heads">Department Heads</option><option value="departments">Selected Departments</option><option value="roles">Selected Roles</option><option value="users">Selected Users</option><option value="executive">Executive Offices</option><option value="admins">System Administrators</option></select></div>
            <div class="col-md-4"><label class="form-label">Mode</label><select class="form-select" name="status" id="annStatus"><option value="draft">Draft</option><option value="published">Published</option></select></div>
            <div class="col-md-6"><label class="form-label">Publish Date</label><input class="form-control" type="datetime-local" name="publish_at" id="annPubAt"></div>
            <div class="col-md-6"><label class="form-label">Expiration Date</label><input class="form-control" type="datetime-local" name="expires_at" id="annExpAt"></div>
            <div class="col-md-12"><label class="form-label">Target Departments / Users (if applicable)</label><select class="form-select" name="audience_targets[]" multiple size="3"><?php foreach ($offices as $o) : ?><option value="<?= (int) $o['id']; ?>"><?= esc($o['office_name']); ?></option><?php endforeach; ?></select></div>
            <div class="col-md-12"><label class="form-label">Announcement Body</label><textarea class="form-control" name="body" id="annBody" rows="4" required></textarea></div>
            <div class="col-md-6"><label class="form-label">Attachment</label><input class="form-control" type="file" name="attachment"></div>
            <div class="col-md-6 d-flex align-items-end gap-3">
                <div class="form-check"><input class="form-check-input" type="checkbox" name="is_pinned" value="1" id="annPin"><label class="form-check-label" for="annPin">Pin announcement</label></div>
                <div class="form-check"><input class="form-check-input" type="checkbox" name="is_featured" value="1" id="annFeat"><label class="form-check-label" for="annFeat">Featured</label></div>
            </div>
        </div></div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Save Announcement</button></div>
    </form>
</div></div></div>

<!-- View & Recipient Modal -->
<div class="modal fade" id="viewAnnModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content">
    <div class="modal-header"><h2 class="modal-title fs-5" id="viewAnnTitle">Announcement</h2><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body" id="viewAnnBody"></div>
</div></div></div>
<?= $this->endSection(); ?>
<?= $this->section('javascript'); ?>
<script <?= csp_script_nonce() ?>>
$(function () {
    $('#addAnnBtn').on('click', function () {
        $('#annForm')[0].reset(); $('#annId').val(''); $('#annModalTitle').text('New Announcement');
    });
    $('.btn-edit-ann').on('click', function () {
        const a = $(this).data('ann');
        $('#annId').val(a.id); $('#annTitle').val(a.title); $('#annCat').val(a.category); $('#annPrio').val(a.priority);
        $('#annAud').val(a.audience_type); $('#annStatus').val(a.status); $('#annBody').val(a.body);
        $('#annPin').prop('checked', Number(a.is_pinned) === 1); $('#annFeat').prop('checked', Number(a.is_featured) === 1);
        $('#annModalTitle').text('Edit Announcement');
        bootstrap.Modal.getOrCreateInstance(document.getElementById('annModal')).show();
    });
    $('.btn-view-ann').on('click', function () {
        $.getJSON('<?= base_url('announcements'); ?>/' + $(this).data('id') + '/view', function (a) {
            $('#viewAnnTitle').text(a.title);
            let html = '<p class="small text-muted">By ' + $('<span>').text(a.author_name || 'Staff').html() + ' &bull; ' + (a.publish_at || a.created_at) + '</p>';
            html += '<div class="mb-3">' + $('<div>').text(a.body).html().replace(/\n/g, '<br>') + '</div><hr>';
            html += '<h6 class="fw-bold small">Recipients Read (' + (a.reads ? a.reads.length : 0) + ')</h6><ul class="list-unstyled small">';
            (a.reads || []).forEach(r => { html += '<li>' + $('<span>').text(r.fullname).html() + ' — ' + r.read_at + '</li>'; });
            html += '</ul>';
            $('#viewAnnBody').html(html);
            bootstrap.Modal.getOrCreateInstance(document.getElementById('viewAnnModal')).show();
        });
    });
});
</script>
<?= $this->endSection(); ?>
