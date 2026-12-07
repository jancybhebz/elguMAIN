<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
    <div>
        <h1 class="h3 mb-1">Notification Center</h1>
        <nav aria-label="breadcrumb"><ol class="breadcrumb mb-0 small"><li class="breadcrumb-item"><a href="<?= base_url('dashboard'); ?>">Dashboard</a></li><li class="breadcrumb-item active">Notifications</li></ol></nav>
    </div>
    <div class="d-flex gap-2">
        <form method="post" action="<?= base_url('notifications/mark-all-read'); ?>"><?= csrf_field(); ?><button type="submit" class="btn btn-outline-secondary btn-sm">Mark all as read</button></form>
        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#sendNotifModal">+ Send Notification</button>
    </div>
</div>

<ul class="nav nav-tabs mb-3" role="tablist">
    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#notifInboxTab" type="button">My Notifications</button></li>
    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#notifTemplatesTab" type="button">Notification Templates</button></li>
</ul>

<div class="tab-content">
    <div class="tab-pane fade show active" id="notifInboxTab">
        <form method="get" class="card border-0 shadow-sm mb-3"><div class="card-body py-2"><div class="row g-2 align-items-end">
            <div class="col-md-3"><label class="form-label form-label-sm mb-1">Category</label><select class="form-select form-select-sm" name="category"><option value="">All</option><option value="Transactions">Transactions</option><option value="Documents">Documents</option><option value="SLA">SLA</option><option value="Announcements">Announcements</option><option value="Messages">Messages</option><option value="System">System</option></select></div>
            <div class="col-md-2"><label class="form-label form-label-sm mb-1">Status</label><select class="form-select form-select-sm" name="status"><option value="">All</option><option value="unread" <?= ($filters['status'] ?? '') === 'unread' ? 'selected' : ''; ?>>Unread</option><option value="read" <?= ($filters['status'] ?? '') === 'read' ? 'selected' : ''; ?>>Read</option></select></div>
            <div class="col-md-2"><label class="form-label form-label-sm mb-1">View</label><select class="form-select form-select-sm" name="archived"><option value="0">Active</option><option value="1" <?= ($filters['archived'] ?? '') === '1' ? 'selected' : ''; ?>>Archived</option></select></div>
            <div class="col-md-2"><button type="submit" class="btn btn-primary btn-sm">Filter</button></div>
        </div></div></form>

        <div class="card border-0 shadow-sm"><div class="card-body"><div class="table-responsive">
            <table class="table table-hover align-middle data-table" width="100%">
                <thead><tr><th>Status</th><th>Category</th><th>Title &amp; Message</th><th>Priority</th><th>Date</th><th class="text-end">Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($notifications as $n) : ?>
                        <tr class="<?= (int) $n['is_read'] === 0 ? 'table-light fw-semibold' : ''; ?>">
                            <td><span class="badge bg-<?= (int) $n['is_read'] === 0 ? 'primary' : 'secondary'; ?>"><?= (int) $n['is_read'] === 0 ? 'Unread' : 'Read'; ?></span></td>
                            <td><?= esc($n['category']); ?></td>
                            <td>
                                <div><?= esc($n['title']); ?></div>
                                <div class="small text-muted fw-normal"><?= esc($n['message']); ?></div>
                            </td>
                            <td><span class="badge bg-<?= $n['priority'] === 'urgent' ? 'danger' : ($n['priority'] === 'high' ? 'warning text-dark' : 'secondary'); ?>"><?= esc(ucfirst((string) $n['priority'])); ?></span></td>
                            <td class="small text-nowrap"><?= esc($n['created_at']); ?></td>
                            <td class="text-end text-nowrap">
                                <?php if (! empty($n['link_url'])) : ?><a href="<?= base_url($n['link_url']); ?>" class="btn btn-outline-primary btn-sm">Open</a><?php endif; ?>
                                <?php if ((int) $n['is_read'] === 0) : ?>
                                    <form method="post" action="<?= base_url('notifications/' . (int) $n['recipient_id'] . '/read'); ?>" class="d-inline"><?= csrf_field(); ?><button class="btn btn-outline-success btn-sm" type="submit">Mark read</button></form>
                                <?php endif; ?>
                                <form method="post" action="<?= base_url('notifications/' . (int) $n['recipient_id'] . '/archive'); ?>" class="d-inline"><?= csrf_field(); ?><button class="btn btn-outline-secondary btn-sm" type="submit">Archive</button></form>
                                <form method="post" action="<?= base_url('notifications/' . (int) $n['recipient_id'] . '/delete'); ?>" class="d-inline"><?= csrf_field(); ?><button class="btn btn-outline-danger btn-sm" type="submit">Delete</button></form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div></div></div>
    </div>

    <div class="tab-pane fade" id="notifTemplatesTab">
        <div class="card border-0 shadow-sm"><div class="card-body"><div class="table-responsive">
            <table class="table table-hover align-middle" width="100%">
                <thead><tr><th>Key</th><th>Category</th><th>Title Template</th><th>Priority</th><th>Action</th></tr></thead>
                <tbody>
                    <?php foreach ($templates as $tpl) : ?>
                        <tr>
                            <td><code><?= esc($tpl['template_key']); ?></code></td>
                            <td><?= esc($tpl['category']); ?></td>
                            <td><?= esc($tpl['title_template']); ?></td>
                            <td><?= esc($tpl['default_priority']); ?></td>
                            <td><button type="button" class="btn btn-outline-primary btn-sm btn-edit-tpl" data-tpl='<?= esc(json_encode($tpl), 'attr'); ?>'>Edit</button></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div></div></div>
    </div>
</div>

<!-- Send Notification Modal -->
<div class="modal fade" id="sendNotifModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable"><div class="modal-content">
    <form method="post" action="<?= base_url('notifications/send'); ?>" id="sendNotifForm">
        <?= csrf_field(); ?>
        <div class="modal-header"><h2 class="modal-title fs-5">Send Notification</h2><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body"><div class="row g-3">
            <div class="col-md-4"><label class="form-label">Audience</label><select class="form-select" name="target_type" id="notifTargetType"><option value="system">System-wide</option><option value="departments">Selected Departments</option><option value="users">Selected Users</option></select></div>
            <div class="col-md-4"><label class="form-label">Category</label><select class="form-select" name="category"><option value="System">System</option><option value="Transactions">Transactions</option><option value="Documents">Documents</option><option value="Announcements">Announcements</option></select></div>
            <div class="col-md-4"><label class="form-label">Priority</label><select class="form-select" name="priority"><option value="normal">Normal</option><option value="high">High</option><option value="urgent">Urgent</option></select></div>
            <div class="col-md-12 d-none" id="notifDeptWrap"><label class="form-label">Departments</label><select class="form-select" name="office_ids[]" multiple size="4"><?php foreach ($offices as $o) : ?><option value="<?= (int) $o['id']; ?>"><?= esc($o['office_name']); ?></option><?php endforeach; ?></select></div>
            <div class="col-md-12 d-none" id="notifUserWrap"><label class="form-label">Users</label><select class="form-select" name="user_ids[]" multiple size="4"><?php foreach ($users as $u) : ?><option value="<?= (int) $u['id']; ?>"><?= esc($u['fullname']); ?></option><?php endforeach; ?></select></div>
            <div class="col-md-12"><label class="form-label">Title</label><input class="form-control" type="text" name="title" required maxlength="240"></div>
            <div class="col-md-12"><label class="form-label">Message</label><textarea class="form-control" name="message" rows="3" required></textarea></div>
            <div class="col-md-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="send_email" value="1" id="notifEmailCheck"><label class="form-check-label" for="notifEmailCheck">Also send via Email (when configured)</label></div></div>
            <div class="col-md-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="send_sms" value="1" id="notifSmsCheck"><label class="form-check-label" for="notifSmsCheck">Also send via SMS (when configured)</label></div></div>
            <div class="col-md-12 d-none" id="notifSmsMobileWrap">
                <label class="form-label" for="notifSmsMobile">Mobile Number</label>
                <input class="form-control" type="tel" name="sms_mobile" id="notifSmsMobile" placeholder="e.g. +639171234567 or 09171234567" pattern="\s*\+?[0-9]{7,18}(\s*,\s*\+?[0-9]{7,18})*\s*">
                <div class="form-text">Enter one or more mobile numbers (7–18 digits, optional leading +) separated by commas.</div>
            </div>
        </div></div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary" id="sendNotifSubmitBtn"><span class="spinner-border spinner-border-sm me-1 d-none" role="status" aria-hidden="true"></span><span class="btn-label">Send</span></button></div>
    </form>
</div></div></div>

<!-- Edit Template Modal -->
<div class="modal fade" id="editTplModal" tabindex="-1" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content">
    <form method="post" id="editTplForm">
        <?= csrf_field(); ?>
        <div class="modal-header"><h2 class="modal-title fs-5">Edit Notification Template</h2><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <div class="modal-body"><div class="row g-3">
            <div class="col-md-8"><label class="form-label">Title Template</label><input class="form-control" type="text" name="title_template" id="tplTitle" required></div>
            <div class="col-md-4"><label class="form-label">Default Priority</label><select class="form-select" name="default_priority" id="tplPrio"><option value="normal">Normal</option><option value="high">High</option><option value="urgent">Urgent</option></select></div>
            <div class="col-md-12"><label class="form-label">Body Template</label><textarea class="form-control" name="body_template" id="tplBody" rows="3" required></textarea></div>
            <div class="col-md-12"><label class="form-label">SMS Body</label><input class="form-control" type="text" name="sms_body" id="tplSms"></div>
            <div class="col-md-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="active" value="1" id="tplActive"><label class="form-check-label" for="tplActive">Active</label></div></div>
        </div></div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Save Template</button></div>
    </form>
</div></div></div>
<?= $this->endSection(); ?>
<?= $this->section('javascript'); ?>
<script <?= csp_script_nonce() ?>>
$(function () {
    $('#notifTargetType').on('change', function () {
        $('#notifDeptWrap').toggleClass('d-none', this.value !== 'departments');
        $('#notifUserWrap').toggleClass('d-none', this.value !== 'users');
    });
    $('#notifSmsCheck').on('change', function () {
        const checked = this.checked;
        $('#notifSmsMobileWrap').toggleClass('d-none', !checked);
        $('#notifSmsMobile').prop('required', checked);
        if (!checked) {
            $('#notifSmsMobile').val('');
        }
    });
    $('#sendNotifForm').on('submit', function () {
        const $btn = $('#sendNotifSubmitBtn');
        $btn.prop('disabled', true);
        $btn.find('.spinner-border').removeClass('d-none');
        $btn.find('.btn-label').text('Sending...');
    });
    $('.btn-edit-tpl').on('click', function () {
        const t = $(this).data('tpl');
        $('#editTplForm').attr('action', '<?= base_url('notifications/templates'); ?>/' + t.id);
        $('#tplTitle').val(t.title_template);
        $('#tplBody').val(t.body_template);
        $('#tplSms').val(t.sms_body || '');
        $('#tplPrio').val(t.default_priority || 'normal');
        $('#tplActive').prop('checked', Number(t.active) === 1);
        bootstrap.Modal.getOrCreateInstance(document.getElementById('editTplModal')).show();
    });
});
</script>
<?= $this->endSection(); ?>
