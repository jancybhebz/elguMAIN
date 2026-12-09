<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
    <div>
        <h1 class="h3 mb-1">Internal Message Board</h1>
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0 small"><li class="breadcrumb-item"><a href="<?= base_url('dashboard'); ?>">Dashboard</a></li><li class="breadcrumb-item active">Messages</li></ol></nav>
    </div>
    <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#composeMsgModal">+ Compose Message</button>
</div>

<div class="row g-3">
    <div class="col-md-3">
        <div class="list-group shadow-sm">
            <?php foreach (['inbox' => 'Inbox', 'sent' => 'Sent Items', 'drafts' => 'Drafts', 'archive' => 'Archive', 'trash' => 'Trash'] as $fk => $fl) : ?>
                <a href="<?= base_url('messages?folder=' . $fk); ?>" class="list-group-item list-group-item-action <?= $folder === $fk ? 'active' : ''; ?>"><?= esc($fl); ?></a>
            <?php endforeach; ?>
        </div>
    </div>
    <div class="col-md-9">
        <div class="card border-0 shadow-sm"><div class="card-body">
            <form method="get" class="d-flex gap-2 mb-3">
                <input type="hidden" name="folder" value="<?= esc($folder, 'attr'); ?>">
                <input class="form-control form-control-sm" type="text" name="q" value="<?= esc($q ?? '', 'attr'); ?>" placeholder="Search subject...">
                <button class="btn btn-outline-primary btn-sm" type="submit">Search</button>
            </form>
            <div class="table-responsive">
                <table class="table table-hover align-middle" width="100%">
                    <thead><tr><th>Type</th><th>Subject</th><th>From</th><th>Updated</th><th class="text-end">Actions</th></tr></thead>
                    <tbody>
                        <?php if ($threads === []) : ?>
                            <tr><td colspan="5" class="text-center text-muted py-4">No messages in <?= esc($folder); ?>.</td></tr>
                        <?php else : foreach ($threads as $t) : ?>
                            <tr>
                                <td><span class="badge bg-light text-dark border"><?= esc(ucfirst((string) $t['thread_type'])); ?></span></td>
                                <td><strong><?= esc($t['subject']); ?></strong></td>
                                <td class="small"><?= esc($t['creator_name'] ?? 'Staff'); ?></td>
                                <td class="small text-nowrap"><?= esc($t['updated_at']); ?></td>
                                <td class="text-end text-nowrap">
                                    <button type="button" class="btn btn-outline-primary btn-sm btn-open-thread" data-id="<?= (int) $t['id']; ?>">Open</button>
                                    <form method="post" action="<?= base_url('messages/' . (int) $t['id'] . '/move/archive'); ?>" class="d-inline"><?= csrf_field(); ?><button class="btn btn-outline-secondary btn-sm" type="submit">Archive</button></form>
                                    <form method="post" action="<?= base_url('messages/' . (int) $t['id'] . '/move/trash'); ?>" class="d-inline"><?= csrf_field(); ?><button class="btn btn-outline-danger btn-sm" type="submit">Trash</button></form>
                                </td>
                            </tr>
                        <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div></div>
    </div>
</div>

<!-- Compose Modal -->
<div class="modal fade" id="composeMsgModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content">
    <form method="post" action="<?= base_url('messages/create'); ?>" enctype="multipart/form-data">
        <?= csrf_field(); ?>
        <div class="modal-header"><h2 class="modal-title fs-5">Compose Internal Message</h2><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body"><div class="row g-3">
            <div class="col-md-6"><label class="form-label">To Users</label><select class="form-select" name="recipient_user_ids[]" multiple size="4"><?php foreach ($users as $u) : ?><option value="<?= (int) $u['id']; ?>"><?= esc($u['fullname']); ?></option><?php endforeach; ?></select></div>
            <div class="col-md-6"><label class="form-label">To Departments</label><select class="form-select" name="recipient_office_ids[]" multiple size="4"><?php foreach ($offices as $o) : ?><option value="<?= (int) $o['id']; ?>"><?= esc($o['office_name']); ?></option><?php endforeach; ?></select></div>
            <div class="col-md-12"><label class="form-label">Subject</label><input class="form-control" type="text" name="subject" required maxlength="240"></div>
            <div class="col-md-12"><label class="form-label">Message</label><textarea class="form-control" name="body" rows="4" required></textarea></div>
            <div class="col-md-8"><label class="form-label">Attachments</label><input class="form-control" type="file" name="attachments[]" multiple></div>
            <div class="col-md-4 d-flex align-items-end"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_draft" value="1" id="msgDraftCheck"><label class="form-check-label" for="msgDraftCheck">Save as Draft</label></div></div>
        </div></div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Send Message</button></div>
    </form>
</div></div></div>

<!-- Thread Viewer & Reply Modal -->
<div class="modal fade" id="threadModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content">
    <div class="modal-header"><h2 class="modal-title fs-5" id="threadTitle">Message Thread</h2><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
    <div class="modal-body">
        <div id="threadMessages" class="mb-3" style="max-height:360px;overflow:auto;"></div>
        <form method="post" id="replyForm" enctype="multipart/form-data">
            <?= csrf_field(); ?>
            <div class="mb-2"><textarea class="form-control" name="body" rows="2" placeholder="Write a reply..." required></textarea></div>
            <div class="d-flex justify-content-between align-items-center">
                <input class="form-control form-control-sm w-50" type="file" name="attachments[]" multiple>
                <button type="submit" class="btn btn-primary btn-sm">Reply</button>
            </div>
        </form>
    </div>
</div></div></div>
<?= $this->endSection(); ?>
<?= $this->section('javascript'); ?>
<script <?= csp_script_nonce() ?>>
$(function () {
    $('.btn-open-thread').on('click', function () {
        const id = $(this).data('id');
        $('#replyForm').attr('action', '<?= base_url('messages'); ?>/' + id + '/reply');
        $.getJSON('<?= base_url('messages'); ?>/' + id + '/thread', function (t) {
            $('#threadTitle').text(t.subject);
            const wrap = $('#threadMessages').empty();
            (t.messages || []).forEach(m => {
                const rcpts = (m.receipts || []).map(r => r.fullname).join(', ');
                wrap.append('<div class="border rounded p-2 mb-2"><div class="small fw-bold">' + $('<span>').text(m.sender_name || 'Staff').html() + ' <span class="text-muted fw-normal">' + m.created_at + '</span></div><div class="mt-1">' + $('<div>').text(m.body).html().replace(/\n/g, '<br>') + '</div>' + (rcpts ? '<div class="small text-muted mt-1">Read by: ' + $('<span>').text(rcpts).html() + '</div>' : '') + '</div>');
            });
            bootstrap.Modal.getOrCreateInstance(document.getElementById('threadModal')).show();
        });
    });
});
</script>
<?= $this->endSection(); ?>
