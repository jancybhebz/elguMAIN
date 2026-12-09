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
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white py-3 d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <h2 class="h6 mb-0">Notification Templates</h2>
                    <div class="small text-muted">Manage reusable notification templates, categories, and mapped variables.</div>
                </div>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <select class="form-select form-select-sm" id="tplCategoryFilter" style="width:auto;" aria-label="Filter templates by category">
                        <option value="">All Categories</option>
                        <?php foreach (($templateCategories ?? []) as $cat) : ?>
                            <option value="<?= esc($cat, 'attr'); ?>"><?= esc($cat); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="button" class="btn btn-primary btn-sm" id="btnNewTpl">+ New Template</button>
                </div>
            </div>
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-hover align-middle data-table" id="notifTemplatesTable" width="100%">
                        <thead>
                            <tr>
                                <th>Key</th>
                                <th>Category</th>
                                <th>Title &amp; Body</th>
                                <th>Mapped Variables</th>
                                <th>Priority</th>
                                <th>Status</th>
                                <th class="text-end">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $varMap = $templateVariableMap ?? [];
                            foreach ($templates as $tpl) :
                                $cat = (string) ($tpl['category'] ?? 'System');
                                $mappedVars = $varMap[$cat] ?? [];
                                preg_match_all('/\{[a-zA-Z0-9_]+\}/', (string) ($tpl['title_template'] ?? '') . ' ' . (string) ($tpl['body_template'] ?? '') . ' ' . (string) ($tpl['sms_body'] ?? ''), $matches);
                                $allVars = array_values(array_unique(array_merge($mappedVars, $matches[0] ?? [])));
                                $prio = (string) ($tpl['default_priority'] ?? 'normal');
                                $isActive = (int) ($tpl['active'] ?? 0) === 1;
                            ?>
                                <tr>
                                    <td><code><?= esc($tpl['template_key']); ?></code></td>
                                    <td><span class="badge bg-light text-dark border"><?= esc($cat); ?></span></td>
                                    <td>
                                        <div class="fw-semibold"><?= esc($tpl['title_template']); ?></div>
                                        <div class="small text-muted text-truncate" style="max-width:320px;"><?= esc($tpl['body_template']); ?></div>
                                    </td>
                                    <td>
                                        <?php if ($allVars === []) : ?>
                                            <span class="text-muted small">None</span>
                                        <?php else : ?>
                                            <div class="d-flex flex-wrap gap-1">
                                                <?php foreach ($allVars as $var) : ?>
                                                    <span class="badge bg-info-subtle text-info-emphasis border border-info-subtle"><?= esc($var); ?></span>
                                                <?php endforeach; ?>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                    <td><span class="badge bg-<?= $prio === 'urgent' ? 'danger' : ($prio === 'high' ? 'warning text-dark' : 'secondary'); ?>"><?= esc(ucfirst($prio)); ?></span></td>
                                    <td><span class="badge bg-<?= $isActive ? 'success' : 'secondary'; ?>"><?= $isActive ? 'Active' : 'Inactive'; ?></span></td>
                                    <td class="text-end text-nowrap">
                                        <button type="button" class="btn btn-outline-secondary btn-sm btn-view-tpl" data-tpl='<?= esc(json_encode($tpl), 'attr'); ?>'>View</button>
                                        <button type="button" class="btn btn-outline-primary btn-sm btn-edit-tpl" data-tpl='<?= esc(json_encode($tpl), 'attr'); ?>'>Edit</button>
                                        <button type="button" class="btn btn-outline-danger btn-sm btn-delete-tpl" data-id="<?= (int) $tpl['id']; ?>" data-key="<?= esc($tpl['template_key'], 'attr'); ?>">Delete</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Send Notification Modal -->
<div class="modal fade app-form-modal" id="sendNotifModal" tabindex="-1" aria-labelledby="sendNotifModalLabel" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down"><div class="modal-content">
    <form method="post" action="<?= base_url('notifications/send'); ?>" id="sendNotifForm">
        <?= csrf_field(); ?>
        <div class="modal-header"><h2 class="modal-title fs-5" id="sendNotifModalLabel">Send Notification</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
        <div class="modal-body"><div class="row g-3">
            <div class="col-md-12">
                <label class="form-label" for="notifTemplateSelect">Template (Optional)</label>
                <select class="form-select" name="template_key" id="notifTemplateSelect">
                    <option value="">-- Custom / Manual Message --</option>
                    <?php foreach (($templates ?? []) as $tpl) : ?>
                        <?php if ((int) ($tpl['active'] ?? 1) !== 1) : continue; endif; ?>
                        <option
                            value="<?= esc($tpl['template_key'], 'attr'); ?>"
                            data-category="<?= esc($tpl['category'] ?? 'System', 'attr'); ?>"
                            data-priority="<?= esc($tpl['default_priority'] ?? 'normal', 'attr'); ?>"
                            data-title="<?= esc($tpl['title_template'] ?? '', 'attr'); ?>"
                            data-body="<?= esc($tpl['body_template'] ?? '', 'attr'); ?>">
                            <?= esc(($tpl['category'] ?? 'System') . ' — ' . $tpl['template_key']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <div class="form-text d-none" id="notifTemplateHint"></div>
            </div>
            <div class="col-md-4"><label class="form-label" for="notifTargetType">Audience</label><select class="form-select" name="target_type" id="notifTargetType"><option value="system">System-wide</option><option value="departments">Selected Departments</option><option value="users">Selected Users</option></select></div>
            <div class="col-md-4"><label class="form-label" for="notifCategory">Category</label><select class="form-select" name="category" id="notifCategory"><?php foreach (($templateCategories ?? ['System', 'Transactions', 'Documents', 'Announcements']) as $cat) : ?><option value="<?= esc($cat, 'attr'); ?>"><?= esc($cat); ?></option><?php endforeach; ?></select></div>
            <div class="col-md-4"><label class="form-label" for="notifPriority">Priority</label><select class="form-select" name="priority" id="notifPriority"><option value="normal">Normal</option><option value="high">High</option><option value="urgent">Urgent</option></select></div>
            <div class="col-md-12 d-none" id="notifDeptWrap"><label class="form-label" for="notifOfficeIds">Departments</label><select class="form-select" name="office_ids[]" id="notifOfficeIds" multiple size="4"><?php foreach ($offices as $o) : ?><option value="<?= (int) $o['id']; ?>"><?= esc($o['office_name']); ?></option><?php endforeach; ?></select></div>
            <div class="col-md-12 d-none" id="notifUserWrap">
                <label class="form-label" for="notifUserIds">Users (Attached HR Employee Mobile)</label>
                <select class="form-select" name="user_ids[]" id="notifUserIds" multiple size="5">
                    <?php foreach ($users as $u) : ?>
                        <?php $hrMobile = (string) ($u['hr_mobile'] ?? ''); ?>
                        <option value="<?= (int) $u['id']; ?>" data-mobile="<?= esc($hrMobile, 'attr'); ?>">
                            <?= esc($u['fullname']); ?><?= $hrMobile !== '' ? ' (' . esc($hrMobile) . ')' : ' (No HR mobile)'; ?>
                        </option>
                    <?php endforeach; ?>
                </select>
                <div class="form-text">Hold Ctrl/Cmd to select multiple employees. Mobile numbers are mapped from each user's attached HR Employee.</div>
            </div>
            <div class="col-md-12"><label class="form-label" for="notifTitle">Title</label><input class="form-control" type="text" name="title" id="notifTitle" required maxlength="240"></div>
            <div class="col-md-12"><label class="form-label" for="notifMessage">Message</label><textarea class="form-control" name="message" id="notifMessage" rows="3" required></textarea></div>
            <div class="col-md-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="send_email" value="1" id="notifEmailCheck"><label class="form-check-label" for="notifEmailCheck">Also send via Email (when configured)</label></div></div>
            <div class="col-md-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="send_sms" value="1" id="notifSmsCheck"><label class="form-check-label" for="notifSmsCheck">Also send via SMS (when configured)</label></div></div>
            <div class="col-md-12 d-none" id="notifSmsMobileWrap">
                <label class="form-label" for="notifSmsMobile">Mobile Number</label>
                <input class="form-control" type="tel" name="sms_mobile" id="notifSmsMobile" placeholder="e.g. +639171234567 or 09171234567" pattern="\s*\+?[0-9]{7,18}(\s*,\s*\+?[0-9]{7,18})*\s*">
                <div class="form-text" id="notifSmsMappedHint">Enter one or more mobile numbers (7–18 digits, optional leading +) separated by commas.</div>
            </div>
        </div></div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary" id="sendNotifSubmitBtn"><span class="spinner-border spinner-border-sm me-1 d-none" role="status" aria-hidden="true"></span><span class="btn-label">Send</span></button></div>
    </form>
</div></div></div>

<!-- Create / Edit Template Modal -->
<div class="modal fade app-form-modal" id="templateFormModal" tabindex="-1" aria-labelledby="templateFormModalLabel" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down"><div class="modal-content">
    <form method="post" id="templateForm" action="<?= base_url('notifications/templates/create'); ?>">
        <?= csrf_field(); ?>
        <div class="modal-header"><h2 class="modal-title fs-5" id="templateFormModalLabel">New Notification Template</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
        <div class="modal-body"><div class="row g-3">
            <div class="col-md-5"><label class="form-label" for="tplKey">Template Key</label><input class="form-control" type="text" name="template_key" id="tplKey" required maxlength="60" pattern="[A-Za-z0-9_-]{2,60}" placeholder="e.g. document_ready"></div>
            <div class="col-md-4"><label class="form-label" for="tplCategory">Category</label><select class="form-select" name="category" id="tplCategory" required><?php foreach (($templateCategories ?? []) as $cat) : ?><option value="<?= esc($cat, 'attr'); ?>"><?= esc($cat); ?></option><?php endforeach; ?></select></div>
            <div class="col-md-3"><label class="form-label" for="tplPrio">Default Priority</label><select class="form-select" name="default_priority" id="tplPrio"><option value="normal">Normal</option><option value="high">High</option><option value="urgent">Urgent</option></select></div>
            <div class="col-md-12">
                <div class="border rounded p-2 bg-light">
                    <div class="small fw-semibold mb-1">Mapped Variables for Category <span class="text-muted fw-normal">(click to insert into focused field)</span></div>
                    <div class="d-flex flex-wrap gap-1" id="tplVariablesWrap"></div>
                </div>
            </div>
            <div class="col-md-12"><label class="form-label" for="tplTitle">Title Template</label><input class="form-control tpl-var-target" type="text" name="title_template" id="tplTitle" required maxlength="240"></div>
            <div class="col-md-12"><label class="form-label" for="tplBody">Body Template</label><textarea class="form-control tpl-var-target" name="body_template" id="tplBody" rows="3" required></textarea></div>
            <div class="col-md-12"><label class="form-label" for="tplEmailSubject">Email Subject</label><input class="form-control tpl-var-target" type="text" name="email_subject" id="tplEmailSubject" maxlength="240"></div>
            <div class="col-md-12"><label class="form-label" for="tplEmailBody">Email Body</label><textarea class="form-control tpl-var-target" name="email_body" id="tplEmailBody" rows="2"></textarea></div>
            <div class="col-md-12"><label class="form-label" for="tplSms">SMS Body</label><input class="form-control tpl-var-target" type="text" name="sms_body" id="tplSms" maxlength="320"></div>
            <div class="col-md-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="active" value="1" id="tplActive" checked><label class="form-check-label" for="tplActive">Active</label></div></div>
        </div></div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary" id="tplFormSubmitBtn"><span class="spinner-border spinner-border-sm me-1 d-none" role="status" aria-hidden="true"></span><span class="btn-label">Save Template</span></button></div>
    </form>
</div></div></div>

<!-- View Template Modal -->
<div class="modal fade app-form-modal" id="viewTplModal" tabindex="-1" aria-labelledby="viewTplModalLabel" aria-hidden="true"><div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down"><div class="modal-content">
    <div class="modal-header"><h2 class="modal-title fs-5" id="viewTplModalLabel">Notification Template Details</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
    <div class="modal-body">
        <dl class="row mb-0">
            <dt class="col-sm-3">Template Key</dt><dd class="col-sm-9"><code id="viewTplKey"></code></dd>
            <dt class="col-sm-3">Category</dt><dd class="col-sm-9" id="viewTplCategory"></dd>
            <dt class="col-sm-3">Priority</dt><dd class="col-sm-9" id="viewTplPrio"></dd>
            <dt class="col-sm-3">Status</dt><dd class="col-sm-9" id="viewTplStatus"></dd>
            <dt class="col-sm-3">Mapped Variables</dt><dd class="col-sm-9" id="viewTplVars"></dd>
            <dt class="col-sm-3">Title Template</dt><dd class="col-sm-9" id="viewTplTitle"></dd>
            <dt class="col-sm-3">Body Template</dt><dd class="col-sm-9" id="viewTplBody"></dd>
            <dt class="col-sm-3">Email Subject</dt><dd class="col-sm-9" id="viewTplEmailSubject"></dd>
            <dt class="col-sm-3">Email Body</dt><dd class="col-sm-9" id="viewTplEmailBody"></dd>
            <dt class="col-sm-3">SMS Body</dt><dd class="col-sm-9" id="viewTplSms"></dd>
        </dl>
    </div>
    <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button></div>
</div></div></div>

<!-- Delete Template Modal -->
<div class="modal fade app-form-modal" id="deleteTplModal" tabindex="-1" aria-labelledby="deleteTplModalLabel" aria-hidden="true"><div class="modal-dialog modal-md modal-dialog-centered modal-fullscreen-sm-down"><div class="modal-content">
    <form method="post" id="deleteTplForm">
        <?= csrf_field(); ?>
        <div class="modal-header"><h2 class="modal-title fs-5" id="deleteTplModalLabel">Delete Notification Template</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
        <div class="modal-body">
            <p class="mb-0">Are you sure you want to delete the notification template <code id="deleteTplKey"></code>? This action cannot be undone.</p>
        </div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-danger" id="deleteTplSubmitBtn"><span class="spinner-border spinner-border-sm me-1 d-none" role="status" aria-hidden="true"></span><span class="btn-label">Delete</span></button></div>
    </form>
</div></div></div>
<?= $this->endSection(); ?>
<?= $this->section('javascript'); ?>
<script <?= csp_script_nonce() ?>>
$(function () {
    const variableMap = <?= json_encode($templateVariableMap ?? [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
    let lastFocusedField = document.getElementById('tplBody');

    function showModal(id) {
        const el = document.getElementById(id);
        if (!el || !window.bootstrap || !bootstrap.Modal) return;
        const modal = bootstrap.Modal.getInstance(el) || new bootstrap.Modal(el);
        modal.show();
    }

    function parseTemplateData(el) {
        try {
            const raw = el.getAttribute('data-tpl');
            if (raw) return JSON.parse(raw);
        } catch (e) {}
        return $(el).data('tpl') || {};
    }

    function setBtnLoading($btn, loadingLabel) {
        $btn.prop('disabled', true);
        $btn.find('.spinner-border').removeClass('d-none');
        $btn.find('.btn-label').text(loadingLabel);
    }

    function syncMappedUserMobiles() {
        const isUsers = $('#notifTargetType').val() === 'users';
        const smsChecked = $('#notifSmsCheck').is(':checked');
        if (!smsChecked) {
            $('#notifSmsMobile').prop('required', false);
            return;
        }
        if (isUsers) {
            const mapped = [];
            $('#notifUserIds option:selected').each(function () {
                const mobile = String($(this).data('mobile') || '').trim();
                if (mobile !== '' && !mapped.includes(mobile)) {
                    mapped.push(mobile);
                }
            });
            $('#notifSmsMobile').val(mapped.join(', '));
            $('#notifSmsMobile').prop('required', mapped.length === 0);
            $('#notifSmsMappedHint').text(
                mapped.length > 0
                    ? 'Mapped ' + mapped.length + ' mobile number(s) from attached HR Employee(s).'
                    : 'No HR mobile number mapped for selected employee(s); enter a mobile number manually.'
            );
        } else {
            $('#notifSmsMobile').prop('required', true);
            $('#notifSmsMappedHint').text('Enter one or more mobile numbers (7–18 digits, optional leading +) separated by commas.');
        }
    }

    function renderCategoryVariables(category) {
        const vars = variableMap[category] || [];
        const $wrap = $('#tplVariablesWrap').empty();
        if (vars.length === 0) {
            $wrap.append('<span class="small text-muted">No mapped variables for this category.</span>');
            return;
        }
        vars.forEach(function (token) {
            $('<button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2 btn-insert-var"></button>')
                .text(token)
                .attr('data-token', token)
                .appendTo($wrap);
        });
    }

    $('#notifTemplateSelect').on('change', function () {
        const $opt = $(this).find('option:selected');
        const val = $(this).val();
        if (!val) {
            $('#notifTemplateHint').addClass('d-none').text('');
            return;
        }
        const cat = String($opt.attr('data-category') || 'System');
        const prio = String($opt.attr('data-priority') || 'normal');
        const title = String($opt.attr('data-title') || '');
        const body = String($opt.attr('data-body') || '');
        if ($('#notifCategory option[value="' + cat + '"]').length) {
            $('#notifCategory').val(cat);
        }
        if ($('#notifPriority option[value="' + prio + '"]').length) {
            $('#notifPriority').val(prio);
        }
        $('#notifTitle').val(title);
        $('#notifMessage').val(body);
        const tokens = (title + ' ' + body).match(/\{[a-zA-Z0-9_]+\}/g) || [];
        const uniqueTokens = Array.from(new Set(tokens));
        if (uniqueTokens.length > 0) {
            $('#notifTemplateHint').removeClass('d-none').text('Template variables: ' + uniqueTokens.join(', ') + ' — replace placeholders before sending.');
        } else {
            $('#notifTemplateHint').addClass('d-none').text('');
        }
    });

    $('#notifTargetType').on('change', function () {
        $('#notifDeptWrap').toggleClass('d-none', this.value !== 'departments');
        $('#notifUserWrap').toggleClass('d-none', this.value !== 'users');
        syncMappedUserMobiles();
    });
    $('#notifUserIds').on('change', syncMappedUserMobiles);
    $('#notifSmsCheck').on('change', function () {
        const checked = this.checked;
        $('#notifSmsMobileWrap').toggleClass('d-none', !checked);
        if (!checked) {
            $('#notifSmsMobile').val('').prop('required', false);
        } else {
            syncMappedUserMobiles();
        }
    });

    $('#sendNotifForm').on('submit', function () {
        setBtnLoading($('#sendNotifSubmitBtn'), 'Sending...');
    });
    $('#templateForm').on('submit', function () {
        setBtnLoading($('#tplFormSubmitBtn'), 'Saving...');
    });
    $('#deleteTplForm').on('submit', function () {
        setBtnLoading($('#deleteTplSubmitBtn'), 'Deleting...');
    });

    $(document).on('focus', '.tpl-var-target', function () {
        lastFocusedField = this;
    });
    $(document).on('click', '.btn-insert-var', function () {
        const token = $(this).data('token');
        const el = lastFocusedField || document.getElementById('tplBody');
        if (!el) return;
        const start = el.selectionStart ?? el.value.length;
        const end = el.selectionEnd ?? el.value.length;
        el.value = el.value.slice(0, start) + token + el.value.slice(end);
        el.focus();
        el.setSelectionRange(start + token.length, start + token.length);
    });
    $('#tplCategory').on('change', function () {
        renderCategoryVariables(this.value);
    });

    $('#btnNewTpl').on('click', function () {
        $('#templateFormModalLabel').text('New Notification Template');
        $('#templateForm').attr('action', '<?= base_url('notifications/templates/create'); ?>');
        $('#tplKey').val('');
        const defaultCat = $('#tplCategory option:first').val() || 'System';
        $('#tplCategory').val(defaultCat);
        $('#tplPrio').val('normal');
        $('#tplTitle').val('');
        $('#tplBody').val('');
        $('#tplEmailSubject').val('');
        $('#tplEmailBody').val('');
        $('#tplSms').val('');
        $('#tplActive').prop('checked', true);
        renderCategoryVariables(defaultCat);
        showModal('templateFormModal');
    });

    $(document).on('click', '.btn-edit-tpl', function () {
        const t = parseTemplateData(this);
        $('#templateFormModalLabel').text('Edit Notification Template');
        $('#templateForm').attr('action', '<?= base_url('notifications/templates'); ?>/' + t.id);
        $('#tplKey').val(t.template_key || '');
        $('#tplCategory').val(t.category || 'System');
        $('#tplPrio').val(t.default_priority || 'normal');
        $('#tplTitle').val(t.title_template || '');
        $('#tplBody').val(t.body_template || '');
        $('#tplEmailSubject').val(t.email_subject || '');
        $('#tplEmailBody').val(t.email_body || '');
        $('#tplSms').val(t.sms_body || '');
        $('#tplActive').prop('checked', Number(t.active) === 1);
        renderCategoryVariables(t.category || 'System');
        showModal('templateFormModal');
    });

    $(document).on('click', '.btn-view-tpl', function () {
        const t = parseTemplateData(this);
        const cat = t.category || 'System';
        const vars = variableMap[cat] || [];
        $('#viewTplKey').text(t.template_key || '');
        $('#viewTplCategory').text(cat);
        $('#viewTplPrio').text((t.default_priority || 'normal').toUpperCase());
        $('#viewTplStatus').text(Number(t.active) === 1 ? 'Active' : 'Inactive');
        $('#viewTplVars').text(vars.length ? vars.join(', ') : 'None');
        $('#viewTplTitle').text(t.title_template || '');
        $('#viewTplBody').text(t.body_template || '');
        $('#viewTplEmailSubject').text(t.email_subject || '—');
        $('#viewTplEmailBody').text(t.email_body || '—');
        $('#viewTplSms').text(t.sms_body || '—');
        showModal('viewTplModal');
    });

    $(document).on('click', '.btn-delete-tpl', function () {
        const id = $(this).data('id');
        const key = $(this).data('key');
        $('#deleteTplForm').attr('action', '<?= base_url('notifications/templates'); ?>/' + id + '/delete');
        $('#deleteTplKey').text(key || '');
        showModal('deleteTplModal');
    });

    $('#tplCategoryFilter').on('change', function () {
        const tableEl = document.getElementById('notifTemplatesTable');
        if ($.fn.dataTable && $.fn.dataTable.isDataTable(tableEl)) {
            const val = this.value;
            $(tableEl).DataTable().column(1).search(val ? '^' + $.fn.dataTable.util.escapeRegex(val) + '$' : '', true, false).draw();
        }
    });

    if (window.location.hash === '#templates') {
        const tabBtn = document.querySelector('[data-bs-target="#notifTemplatesTab"]');
        if (tabBtn && window.bootstrap && bootstrap.Tab) {
            (bootstrap.Tab.getInstance(tabBtn) || new bootstrap.Tab(tabBtn)).show();
        }
    }
});
</script>
<?= $this->endSection(); ?>
