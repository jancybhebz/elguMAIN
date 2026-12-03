<?= $this->extend('layouts/main'); ?>

<?= $this->section('styles'); ?>
<link href="<?= base_url('assets/css/business-permits.css'); ?>" rel="stylesheet">
<?= $this->endSection(); ?>

<?= $this->section('content'); ?>
<?php
$titles = [
    'compliance' => 'Compliance monitoring',
    'case' => 'Case management',
    'notice' => 'Notices',
    'issuance' => 'Issuances',
];
$permission = match ($recordType) {
    'compliance' => 'compliance.manage',
    'case' => 'cases.manage',
    'notice' => 'notices.manage',
    default => 'issuances.manage',
};
$statuses = match ($recordType) {
    'compliance' => ['open' => 'Open', 'compliant' => 'Compliant', 'non_compliant' => 'Non-compliant', 'follow_up' => 'Follow-up'],
    'case' => ['open' => 'Open', 'under_review' => 'Under review', 'resolved' => 'Resolved', 'closed' => 'Closed'],
    'notice' => ['draft' => 'Draft', 'issued' => 'Issued', 'served' => 'Served', 'cancelled' => 'Cancelled'],
    default => ['draft' => 'Draft', 'issued' => 'Issued', 'active' => 'Active', 'revoked' => 'Revoked'],
};
$statusTones = [
    'compliant' => 'bp-badge--success',
    'resolved' => 'bp-badge--success',
    'closed' => 'bp-badge--neutral',
    'served' => 'bp-badge--success',
    'active' => 'bp-badge--success',
    'open' => 'bp-badge--warning',
    'under_review' => 'bp-badge--info',
    'follow_up' => 'bp-badge--warning',
    'issued' => 'bp-badge--info',
    'draft' => 'bp-badge--neutral',
    'non_compliant' => 'bp-badge--danger',
    'cancelled' => 'bp-badge--danger',
    'revoked' => 'bp-badge--danger',
];
$routeSegment = $recordType === 'case' ? 'cases' : ($recordType === 'issuance' ? 'issuances' : $recordType);
$formActionBase = base_url('business-permits/' . $routeSegment);
$canManage = in_array($permission, $businessPermissions ?? [], true);
$isCase = $recordType === 'case';
$isNotice = $recordType === 'notice';
$usesOwnerRecipient = $isCase || $isNotice;
$showRecipientAndRef = in_array($recordType, ['case', 'notice', 'issuance'], true);
$showPrint = in_array($recordType, ['notice', 'issuance'], true);
$activeTemplates = is_array($templates ?? null) ? $templates : [];
$nextRecordNo = (string) ($nextRecordNo ?? '');
$systemName = (string) ($systemName ?? 'Municipal Government of Paete');
?>
<div class="bp-page">
    <header class="bp-header">
        <div>
            <div class="bp-eyebrow">Business Permit Office</div>
            <h1 class="bp-header__title"><?= esc($titles[$recordType]); ?></h1>
        </div>
        <div class="bp-header__actions">
            <?php if ($canManage): ?>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#recordModal" data-mode="create">
                    <i data-feather="plus" aria-hidden="true"></i>
                    <span>Add record</span>
                </button>
            <?php endif; ?>
        </div>
    </header>

    <?= $this->include('business_permits/_nav'); ?>

    <section class="bp-card">
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle data-table bp-table">
                <thead>
                    <tr>
                        <th>Business</th>
                        <th>BIN</th>
                        <th>Title</th>
                        <?php if ($recordType === 'issuance'): ?>
                            <th>Issuance type</th>
                        <?php endif; ?>
                        <th>Status</th>
                        <th>Start date</th>
                        <th>Due date</th>
                        <?php if ($showRecipientAndRef): ?>
                            <th><?= $usesOwnerRecipient ? 'Owner' : 'Recipient'; ?></th>
                            <th><?= $isCase ? 'Case Number' : ($isNotice ? 'Notice Number' : 'Reference'); ?></th>
                        <?php endif; ?>
                        <?php if ($isCase): ?>
                            <th>Attachments</th>
                        <?php endif; ?>
                        <th class="text-end actions-column">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($records as $row): ?>
                        <?php
                        $statusKey = (string) ($row['status'] ?? '');
                        $statusLabel = $statuses[$statusKey] ?? $statusKey;
                        $toneClass = $statusTones[$statusKey] ?? 'bp-badge--neutral';
                        ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= esc($row['business_name']); ?></div>
                                <?php if (! empty($row['permit_no'])): ?>
                                    <div class="small text-secondary"><?= esc($row['permit_no']); ?></div>
                                <?php endif; ?>
                            </td>
                            <td><code><?= esc($row['business_identification_number']); ?></code></td>
                            <td><?= esc($row['title']); ?></td>
                            <?php if ($recordType === 'issuance'): ?>
                                <?php $iType = (string) ($row['issuance_type'] ?? 'permit') ?: 'permit'; ?>
                                <td>
                                    <span class="bp-badge <?= $iType === 'certification' ? 'bp-badge--info' : 'bp-badge--neutral'; ?>">
                                        <?= esc(\App\Services\BusinessPermitService::ISSUANCE_TYPES[$iType] ?? ucfirst($iType)); ?>
                                    </span>
                                </td>
                            <?php endif; ?>
                            <td>
                                <span class="bp-badge <?= esc($toneClass, 'attr'); ?>"><?= esc($statusLabel); ?></span>
                            </td>
                            <td><?= esc($row['start_date'] ?: '—'); ?></td>
                            <td><?= esc($row['due_date'] ?: '—'); ?></td>
                            <?php if ($showRecipientAndRef): ?>
                                <td><?= esc($row['recipient'] ?: '—'); ?></td>
                                <td><?= esc($row['reference_no'] ?: '—'); ?></td>
                            <?php endif; ?>
                            <?php if ($isCase): ?>
                                <?php $rowAttachments = is_array($row['attachments'] ?? null) ? $row['attachments'] : []; ?>
                                <td>
                                    <?php if ($rowAttachments === []): ?>
                                        <span class="text-secondary">—</span>
                                    <?php else: ?>
                                        <div class="d-flex flex-column gap-1">
                                            <?php foreach ($rowAttachments as $att): ?>
                                                <a class="small text-decoration-none" href="<?= base_url('business-permits/attachments/' . (int) $att['id'] . '/download'); ?>">
                                                    <i data-feather="paperclip" aria-hidden="true"></i>
                                                    <?= esc($att['original_name']); ?>
                                                </a>
                                            <?php endforeach; ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                            <?php endif; ?>
                            <td class="text-end">
                                <div class="bp-table-actions">
                                    <?php if ($showPrint && $activeTemplates !== []): ?>
                                        <?php if (count($activeTemplates) === 1): ?>
                                            <a
                                                class="btn btn-sm btn-outline-secondary"
                                                href="<?= base_url('business-permits/records/' . (int) $row['id'] . '/print?template_id=' . (int) $activeTemplates[0]['id']); ?>"
                                                target="_blank"
                                                rel="noopener"
                                                title="Print using <?= esc($activeTemplates[0]['template_name'], 'attr'); ?>"
                                            >
                                                <i data-feather="printer" aria-hidden="true"></i>
                                                <span>Print</span>
                                            </a>
                                        <?php else: ?>
                                            <div class="btn-group btn-group-sm">
                                                <a
                                                    class="btn btn-outline-secondary"
                                                    href="<?= base_url('business-permits/records/' . (int) $row['id'] . '/print'); ?>"
                                                    target="_blank"
                                                    rel="noopener"
                                                >
                                                    <i data-feather="printer" aria-hidden="true"></i>
                                                    <span>Print</span>
                                                </a>
                                                <button type="button" class="btn btn-outline-secondary dropdown-toggle dropdown-toggle-split" data-bs-toggle="dropdown" aria-expanded="false">
                                                    <span class="visually-hidden">Choose template</span>
                                                </button>
                                                <ul class="dropdown-menu dropdown-menu-end">
                                                    <?php foreach ($activeTemplates as $tpl): ?>
                                                        <li>
                                                            <a
                                                                class="dropdown-item"
                                                                href="<?= base_url('business-permits/records/' . (int) $row['id'] . '/print?template_id=' . (int) $tpl['id']); ?>"
                                                                target="_blank"
                                                                rel="noopener"
                                                            >
                                                                <?= esc($tpl['template_name']); ?><?= (int) $tpl['is_default'] === 1 ? ' (Default)' : ''; ?>
                                                            </a>
                                                        </li>
                                                    <?php endforeach; ?>
                                                </ul>
                                            </div>
                                        <?php endif; ?>
                                    <?php endif; ?>
                                    <?php if ($canManage): ?>
                                        <button
                                            type="button"
                                            class="btn btn-sm btn-outline-primary"
                                            data-bs-toggle="modal"
                                            data-bs-target="#recordModal"
                                            data-mode="edit"
                                            data-id="<?= (int) $row['id']; ?>"
                                            data-record="<?= esc(json_encode($row, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE), 'attr'); ?>"
                                        >
                                            <i data-feather="edit-2" aria-hidden="true"></i>
                                            <span>Update</span>
                                        </button>
                                    <?php elseif (! ($showPrint && $activeTemplates !== [])): ?>
                                        <span class="text-secondary">—</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<div class="modal fade app-form-modal bp-modal" id="recordModal" tabindex="-1" aria-labelledby="recordModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form id="recordForm" method="post" enctype="multipart/form-data" class="modal-content" action="<?= esc($formActionBase, 'attr'); ?>">
            <?= csrf_field(); ?>
            <div class="modal-header">
                <div>
                    <div class="bp-eyebrow"><?= esc($titles[$recordType]); ?></div>
                    <h2 class="modal-title h5 mb-0" id="recordModalTitle">Add record</h2>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label" for="record-business-search">Business establishment</label>
                        <input class="form-control" type="search" id="record-business-search" placeholder="Search by business name or BIN" autocomplete="off" aria-controls="record-business-results" required>
                        <input type="hidden" name="establishment_id" id="record-business">
                        <div class="list-group mt-1" id="record-business-results" role="listbox" aria-label="Matching business establishments" hidden></div>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="record-title">Title</label>
                        <input class="form-control" id="record-title" name="title" maxlength="200" required>
                    </div>
                    <?php if ($recordType === 'issuance'): ?>
                        <div class="col-md-6">
                            <label class="form-label" for="record-issuance-type">Issuance type</label>
                            <select class="form-select" id="record-issuance-type" name="issuance_type" required>
                                <?php foreach (\App\Services\BusinessPermitService::ISSUANCE_TYPES as $value => $label): ?>
                                    <option value="<?= esc($value, 'attr'); ?>"><?= esc($label); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>
                    <div class="col-md-6">
                        <label class="form-label" for="record-status">Status</label>
                        <select class="form-select" id="record-status" name="status">
                            <?php foreach ($statuses as $value => $label): ?>
                                <option value="<?= esc($value, 'attr'); ?>"><?= esc($label); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label" for="record-reference"><?= $isCase ? 'Case Number' : ($isNotice ? 'Notice Number' : 'Reference number'); ?></label>
                        <input class="form-control" id="record-reference" name="reference_no" maxlength="100"<?= $usesOwnerRecipient ? ' readonly' : ''; ?>>
                    </div>
                    <?php if ($isNotice): ?>
                        <div class="col-md-6">
                            <label class="form-label" for="record-notice-template">Notice Template</label>
                            <select class="form-select" id="record-notice-template" name="template_id">
                                <option value="">Select a notice template</option>
                                <?php foreach ($activeTemplates as $tpl): ?>
                                    <option value="<?= (int) $tpl['id']; ?>"<?= (int) ($tpl['is_default'] ?? 0) === 1 ? ' data-default="1"' : ''; ?>>
                                        <?= esc($tpl['template_name']); ?><?= (int) ($tpl['is_default'] ?? 0) === 1 ? ' (Default)' : ''; ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    <?php endif; ?>
                    <div class="col-md-4">
                        <label class="form-label" for="record-start">Start / issue date</label>
                        <input class="form-control" type="date" id="record-start" name="start_date">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="record-due">Due date</label>
                        <input class="form-control" type="date" id="record-due" name="due_date">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="record-closed">Closed / served date</label>
                        <input class="form-control" type="date" id="record-closed" name="closed_date">
                    </div>
                    <?php if (! $usesOwnerRecipient): ?>
                        <div class="col-md-6">
                            <label class="form-label" for="record-recipient">Recipient</label>
                            <input class="form-control" id="record-recipient" name="recipient" maxlength="200">
                        </div>
                    <?php endif; ?>
                    <?php if ($isCase): ?>
                        <div class="col-12">
                            <label class="form-label" for="record-attachments">Attachment files</label>
                            <input class="form-control" type="file" id="record-attachments" name="attachments[]" multiple accept=".pdf,.jpg,.jpeg,.png,.doc,.docx,.xls,.xlsx,.txt">
                            <div class="form-text">Attach supporting case files (PDF, JPG, PNG, DOC, DOCX, XLS, XLSX, TXT; max 10 MB per file).</div>
                            <div id="record-existing-attachments" class="mt-2 d-none"></div>
                        </div>
                    <?php endif; ?>
                    <div class="col-12">
                        <label class="form-label" for="record-notes"><?= $isNotice ? 'Notice Contents' : 'Findings and notes'; ?></label>
                        <textarea class="form-control" id="record-notes" name="notes" rows="4"></textarea>
                    </div>
                    <?php if ($isNotice): ?>
                        <div class="col-12 d-none" id="record-email-feedback" role="status"></div>
                    <?php endif; ?>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <?php if ($isNotice): ?>
                    <button type="button" class="btn btn-outline-primary" id="record-send-email">Send as Email</button>
                <?php endif; ?>
                <button type="submit" class="btn btn-primary">Save record</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection(); ?>

<?= $this->section('javascript'); ?>
<?php if ($isNotice): ?>
<script src="<?= base_url('assets/js/tinymce/tinymce.min.js'); ?>"></script>
<?php endif; ?>
<script <?= csp_script_nonce(); ?>>
(() => {
    const type = <?= json_encode($recordType); ?>;
    const base = '<?= esc($formActionBase, 'js'); ?>';
    const nextRecordNo = <?= json_encode($nextRecordNo, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
    const systemName = <?= json_encode($systemName, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
    const noticeTemplates = <?= json_encode($isNotice ? $activeTemplates : [], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
    const tinyBase = <?= json_encode(base_url('assets/js/tinymce'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
    const attachmentDownloadBase = '<?= base_url('business-permits/attachments'); ?>';
    const modal = document.getElementById('recordModal');
    const form = document.getElementById('recordForm');
    const businessSearch = document.getElementById('record-business-search');
    const businessSelect = document.getElementById('record-business');
    const businessResults = document.getElementById('record-business-results');
    const templateSelect = document.getElementById('record-notice-template');
    const existingAttachmentsHost = document.getElementById('record-existing-attachments');
    const todayIso = new Date().toISOString().slice(0, 10);
    const establishments = <?= json_encode(array_map(static function (array $e): array {
        $raw = json_decode((string) ($e['raw_data_json'] ?? ''), true);
        $raw = is_array($raw) ? $raw : [];
        return array_merge($raw, [
            'id' => (int) $e['id'],
            'name' => (string) $e['business_name'],
            'bin' => (string) $e['business_identification_number'],
            'business_name' => (string) $e['business_name'],
            'business_identification_number' => (string) $e['business_identification_number'],
            'permit_no' => (string) ($e['permit_no'] ?? ''),
            'first_name' => (string) ($e['first_name'] ?? ''),
            'middle_name' => (string) ($e['middle_name'] ?? ''),
            'last_name' => (string) ($e['last_name'] ?? ''),
            'extension_name' => (string) ($e['extension_name'] ?? ''),
            'business_address' => (string) ($e['business_address'] ?? ($raw['business_address'] ?? '')),
        ]);
    }, $establishments), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
    const defaultStatus = ['notice', 'issuance'].includes(type) ? 'draft' : 'open';
    const fieldMap = [
        ['establishment_id', 'record-business'],
        ['issuance_type', 'record-issuance-type'],
        ['template_id', 'record-notice-template'],
        ['title', 'record-title'],
        ['status', 'record-status'],
        ['reference_no', 'record-reference'],
        ['start_date', 'record-start'],
        ['due_date', 'record-due'],
        ['closed_date', 'record-closed'],
        ['recipient', 'record-recipient'],
        ['notes', 'record-notes']
    ];
    let selectedEstablishment = null;
    let noticeTinyEditor = null;

    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
    }[char]));

    const ownerFullName = (est) => [est?.first_name, est?.middle_name, est?.last_name, est?.extension_name]
        .map((p) => String(p || '').trim())
        .filter(Boolean)
        .join(' ');

    const destroyNoticeEditor = () => {
        if (window.tinymce) {
            const existing = tinymce.get('record-notes');
            if (existing) existing.remove();
        }
        noticeTinyEditor = null;
    };

    const renderNoticeContentFromTemplate = (templateId) => {
        if (type !== 'notice') return;
        const tpl = noticeTemplates.find((t) => Number(t.id) === Number(templateId));
        if (!tpl) return;
        const est = selectedEstablishment || {};
        const owner = ownerFullName(est);
        const statusEl = document.getElementById('record-status');
        const statusLabel = statusEl?.options[statusEl.selectedIndex]?.textContent || 'Draft';
        const tokens = {
            ...est,
            owner_full_name: owner,
            recipient: owner,
            reference_no: document.getElementById('record-reference')?.value || nextRecordNo,
            record_title: document.getElementById('record-title')?.value || tpl.template_name || 'Notice',
            record_status: statusLabel,
            start_date: document.getElementById('record-start')?.value || todayIso,
            due_date: document.getElementById('record-due')?.value || '',
            closed_date: document.getElementById('record-closed')?.value || '',
            notes: '',
            system_name: systemName,
            current_date: todayIso,
            current_year: todayIso.slice(0, 4)
        };
        let html = String(tpl.content_html || '');
        Object.entries(tokens).forEach(([key, val]) => {
            html = html.replace(new RegExp('\\{\\{\\s*' + key.replace(/[.*+?^${}()|[\]\\]/g, '\\$&') + '\\s*\\}\\}', 'g'), escapeHtml(val ?? ''));
        });
        if (noticeTinyEditor) {
            noticeTinyEditor.setContent(html);
        } else {
            document.getElementById('record-notes').value = html;
        }
    };

    const initNoticeEditor = (templateId, initialHtml = null) => {
        destroyNoticeEditor();
        if (type !== 'notice') return;
        const tpl = noticeTemplates.find((t) => Number(t.id) === Number(templateId));
        if (!window.tinymce) {
            if (initialHtml !== null) document.getElementById('record-notes').value = initialHtml;
            else if (templateId) renderNoticeContentFromTemplate(templateId);
            return;
        }
        tinymce.init({
            selector: '#record-notes',
            base_url: tinyBase,
            suffix: '.min',
            license_key: 'gpl',
            menubar: false,
            statusbar: false,
            height: 320,
            plugins: 'lists table code',
            toolbar: 'undo redo | blocks | bold italic underline | alignleft aligncenter alignright | bullist numlist | table | code',
            content_style: String(tpl?.content_css || '') + '\nbody{font-family:Arial,sans-serif;padding:12px;}',
            setup: (editor) => {
                editor.on('init', () => {
                    noticeTinyEditor = editor;
                    if (initialHtml !== null) {
                        editor.setContent(initialHtml);
                    } else if (templateId) {
                        renderNoticeContentFromTemplate(templateId);
                    }
                });
            }
        });
    };

    if (templateSelect) {
        templateSelect.addEventListener('change', () => {
            if (type !== 'notice') return;
            const tplId = templateSelect.value;
            if (!tplId) return;
            if (noticeTinyEditor) {
                renderNoticeContentFromTemplate(tplId);
            } else {
                initNoticeEditor(tplId);
            }
        });
    }

    const renderBusinessResults = () => {
        const query = businessSearch.value.trim().toLocaleLowerCase();
        businessSelect.value = '';
        businessResults.replaceChildren();
        if (!query) {
            businessResults.hidden = true;
            return;
        }
        const matches = establishments
            .filter((item) => `${item.name} ${item.bin}`.toLocaleLowerCase().includes(query))
            .sort((a, b) => {
                const aStarts = `${a.name} ${a.bin}`.toLocaleLowerCase().startsWith(query);
                const bStarts = `${b.name} ${b.bin}`.toLocaleLowerCase().startsWith(query);
                return Number(bStarts) - Number(aStarts) || a.name.localeCompare(b.name);
            })
            .slice(0, 20);
        matches.forEach((item) => {
            const option = document.createElement('button');
            option.type = 'button';
            option.className = 'list-group-item list-group-item-action';
            option.setAttribute('role', 'option');
            option.textContent = `${item.name} · ${item.bin}`;
            option.addEventListener('click', () => {
                businessSelect.value = String(item.id);
                selectedEstablishment = item;
                businessSearch.value = option.textContent;
                businessResults.hidden = true;
                businessSearch.setCustomValidity('');
                if (type === 'notice' && templateSelect?.value) {
                    renderNoticeContentFromTemplate(templateSelect.value);
                }
            });
            businessResults.append(option);
        });
        if (matches.length === 0) {
            const empty = document.createElement('div');
            empty.className = 'list-group-item text-secondary';
            empty.textContent = 'No matching businesses';
            businessResults.append(empty);
        }
        businessResults.hidden = false;
    };
    businessSearch.addEventListener('input', renderBusinessResults);
    businessSearch.addEventListener('change', () => {
        if (!businessSelect.value) businessSearch.setCustomValidity('Select a business from the matching list.');
        else businessSearch.setCustomValidity('');
    });
    form.addEventListener('submit', (event) => {
        if (!businessSelect.value) {
            event.preventDefault();
            businessSearch.setCustomValidity('Select a business from the matching list.');
            businessSearch.reportValidity();
            return;
        }
        if (window.tinymce && type === 'notice') {
            tinymce.triggerSave();
        }
    });

    const sendEmailBtn = document.getElementById('record-send-email');
    const emailFeedback = document.getElementById('record-email-feedback');
    if (sendEmailBtn && emailFeedback) {
        sendEmailBtn.addEventListener('click', async () => {
            if (type !== 'notice') return;
            if (!businessSelect.value) {
                businessSearch.setCustomValidity('Select a business from the matching list.');
                businessSearch.reportValidity();
                return;
            }
            const titleEl = document.getElementById('record-title');
            if (!titleEl.value.trim()) {
                titleEl.reportValidity();
                return;
            }
            if (window.tinymce) tinymce.triggerSave();
            emailFeedback.className = 'col-12 d-none';
            emailFeedback.textContent = '';
            const originalText = sendEmailBtn.textContent;
            sendEmailBtn.disabled = true;
            sendEmailBtn.textContent = 'Sending...';
            try {
                const body = new FormData(form);
                const response = await fetch('<?= base_url('business-permits/notices/send-email'); ?>', {
                    method: 'POST',
                    headers: { 'X-Requested-With': 'XMLHttpRequest' },
                    body
                });
                const result = await response.json();
                if (result.csrfToken) {
                    const csrfInput = form.querySelector('input[name="<?= csrf_token(); ?>"]');
                    if (csrfInput) csrfInput.value = result.csrfToken;
                }
                emailFeedback.className = 'col-12 alert mb-0 ' + (response.ok && result.ok ? 'alert-success' : 'alert-danger');
                emailFeedback.textContent = result.message || (response.ok ? 'Notice emailed.' : 'Unable to send email.');
            } catch (err) {
                emailFeedback.className = 'col-12 alert alert-danger mb-0';
                emailFeedback.textContent = 'Unable to send notice email.';
            } finally {
                sendEmailBtn.disabled = false;
                sendEmailBtn.textContent = originalText;
            }
        });
    }

    modal.addEventListener('show.bs.modal', (event) => {
        if (emailFeedback) {
            emailFeedback.className = 'col-12 d-none';
            emailFeedback.textContent = '';
        }
        const button = event.relatedTarget;
        const isEdit = button?.dataset.mode === 'edit';
        const record = isEdit ? JSON.parse(button.dataset.record || '{}') : {};
        document.getElementById('recordModalTitle').textContent = isEdit ? 'Update record' : 'Add record';
        form.action = isEdit ? base + '/' + button.dataset.id : base;

        destroyNoticeEditor();
        businessSearch.value = '';
        businessSearch.disabled = isEdit;
        businessSearch.setCustomValidity('');
        businessSelect.value = '';
        selectedEstablishment = isEdit
            ? (establishments.find((e) => Number(e.id) === Number(record.establishment_id)) || null)
            : null;
        businessResults.replaceChildren();
        businessResults.hidden = true;

        fieldMap.forEach(([name, id]) => {
            const el = document.getElementById(id);
            if (!el) return;
            if (name === 'establishment_id' && isEdit) {
                el.value = record.establishment_id ?? '';
                businessSearch.value = `${record.business_name || ''}${record.business_identification_number ? ' · ' + record.business_identification_number : ''}`;
                return;
            }
            if (name === 'issuance_type') {
                el.value = record[name] || 'permit';
                return;
            }
            if (name === 'reference_no' && !isEdit && ['case', 'notice'].includes(type)) {
                el.value = nextRecordNo;
                return;
            }
            el.value = record[name] ?? (name === 'status' ? defaultStatus : '');
        });

        if (existingAttachmentsHost) {
            existingAttachmentsHost.replaceChildren();
            const attachments = isEdit && Array.isArray(record.attachments) ? record.attachments : [];
            existingAttachmentsHost.classList.toggle('d-none', attachments.length === 0);
            if (attachments.length > 0) {
                const heading = document.createElement('div');
                heading.className = 'small fw-semibold mb-1';
                heading.textContent = 'Existing attachments';
                existingAttachmentsHost.append(heading);
                attachments.forEach((att) => {
                    const link = document.createElement('a');
                    link.className = 'd-block small text-decoration-none';
                    link.href = attachmentDownloadBase + '/' + encodeURIComponent(att.id) + '/download';
                    link.textContent = att.original_name;
                    existingAttachmentsHost.append(link);
                });
            }
        }

        if (type === 'notice') {
            let tplId = isEdit ? (record.template_id || '') : '';
            if (!isEdit && templateSelect && !tplId) {
                const defaultOption = templateSelect.querySelector('option[data-default="1"]') || templateSelect.options[1];
                tplId = defaultOption ? defaultOption.value : '';
            }
            if (templateSelect) templateSelect.value = tplId;
            initNoticeEditor(tplId, isEdit ? (record.notes || '') : null);
        }
    });
})();
</script>
<?= $this->endSection(); ?>
