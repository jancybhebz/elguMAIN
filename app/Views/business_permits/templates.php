<?= $this->extend('layouts/main'); ?>

<?= $this->section('styles'); ?>
<link href="<?= base_url('assets/css/business-permits.css'); ?>" rel="stylesheet">
<?= $this->endSection(); ?>

<?= $this->section('content'); ?>
<?php
$canManage = in_array('templates.manage', $businessPermissions ?? [], true);
$templates = is_array($templates ?? null) ? $templates : [];
$tokenCatalog = is_array($tokenCatalog ?? null) ? $tokenCatalog : [];
$sampleTokens = is_array($sampleTokens ?? null) ? $sampleTokens : [];
$starterTemplates = is_array($starterTemplates ?? null) ? $starterTemplates : [];
?>
<div class="bp-page">
    <header class="bp-header">
        <div>
            <div class="bp-eyebrow">Business Permit Office</div>
            <h1 class="bp-header__title">Business templates</h1>
            <p class="bp-header__subtitle">Design printable Notice and Issuance templates with TinyMCE, HTML/CSS, and Business Permit tokens.</p>
        </div>
        <div class="bp-header__actions">
            <?php if ($canManage): ?>
                <button type="button" class="btn btn-primary" id="newBusinessTemplateBtn">
                    <i data-feather="plus" aria-hidden="true"></i>
                    <span>New template</span>
                </button>
            <?php endif; ?>
        </div>
    </header>

    <?= $this->include('business_permits/_nav'); ?>

    <section class="bp-card">
        <div class="bp-card__header">
            <div class="btn-group btn-group-sm" role="group" aria-label="Filter templates by type" id="templateTypeFilter">
                <button type="button" class="btn btn-outline-secondary active" data-filter="all">All</button>
                <button type="button" class="btn btn-outline-secondary" data-filter="notice">Notices</button>
                <button type="button" class="btn btn-outline-secondary" data-filter="issuance">Issuances</button>
            </div>
            <span class="small text-secondary"><?= count($templates); ?> template(s)</span>
        </div>
        <div class="table-responsive">
            <table id="business-templates-table" class="table table-hover table-sm align-middle bp-table">
                <thead>
                    <tr>
                        <th>Template</th>
                        <th>Type</th>
                        <th>Status</th>
                        <th>Updated</th>
                        <th class="text-end actions-column">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($templates as $tpl): ?>
                        <?php $tplType = (string) ($tpl['template_type'] ?? 'notice'); ?>
                        <tr data-template-id="<?= (int) $tpl['id']; ?>" data-template-type="<?= esc($tplType, 'attr'); ?>">
                            <td>
                                <div class="fw-semibold"><?= esc($tpl['template_name']); ?></div>
                                <?php if (! empty($tpl['description'])): ?>
                                    <div class="small text-secondary"><?= esc($tpl['description']); ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span class="bp-badge <?= $tplType === 'notice' ? 'bp-badge--warning' : 'bp-badge--info'; ?>">
                                    <?= esc(ucfirst($tplType)); ?>
                                </span>
                            </td>
                            <td>
                                <?php if ((int) ($tpl['is_default'] ?? 0) === 1): ?>
                                    <span class="bp-badge bp-badge--success">Default</span>
                                <?php elseif ((int) ($tpl['active'] ?? 0) === 1): ?>
                                    <span class="bp-badge bp-badge--neutral">Active</span>
                                <?php else: ?>
                                    <span class="bp-badge bp-badge--danger">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td class="small text-secondary"><?= esc($tpl['updated_at'] ?: $tpl['created_at']); ?></td>
                            <td class="text-end">
                                <div class="bp-table-actions">
                                    <button type="button" class="btn btn-sm btn-outline-secondary js-tpl-preview" data-template-id="<?= (int) $tpl['id']; ?>" title="Preview template">
                                        <i data-feather="eye" aria-hidden="true"></i>
                                        <span>Preview</span>
                                    </button>
                                    <?php if ($canManage): ?>
                                        <button type="button" class="btn btn-sm btn-outline-primary js-tpl-edit" data-template-id="<?= (int) $tpl['id']; ?>" title="Edit template">
                                            <i data-feather="edit-2" aria-hidden="true"></i>
                                            <span>Edit</span>
                                        </button>
                                        <button type="button" class="btn btn-sm btn-outline-danger js-tpl-delete" data-template-id="<?= (int) $tpl['id']; ?>" title="Delete template">
                                            <i data-feather="trash-2" aria-hidden="true"></i>
                                            <span>Delete</span>
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($templates === []): ?>
                        <tr>
                            <td colspan="5" class="text-center text-secondary py-4">No business templates configured yet.</td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<div class="modal fade app-form-modal bp-modal" id="businessTemplateModal" tabindex="-1" aria-labelledby="businessTemplateModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-fullscreen-xl-down modal-xl modal-dialog-scrollable">
        <form method="post" action="<?= base_url('business-permits/templates'); ?>" id="businessTemplateForm" class="modal-content">
            <?= csrf_field(); ?>
            <input type="hidden" name="id" id="tpl-id">
            <input type="hidden" name="content_html" id="tpl-hidden-html">
            <input type="hidden" name="content_css" id="tpl-hidden-css">

            <div class="modal-header">
                <div>
                    <div class="bp-eyebrow">WYSIWYG Template Designer</div>
                    <h2 class="modal-title h5 mb-0" id="businessTemplateModalTitle">New business template</h2>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>

            <div class="modal-body">
                <div class="alert alert-warning py-2" id="tinyEditorError" hidden>
                    TinyMCE could not initialize. Use the HTML and CSS tabs to continue editing.
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-md-3">
                        <label class="form-label" for="tpl-type">Template type</label>
                        <select class="form-select" id="tpl-type" name="template_type" required>
                            <option value="notice">Notice</option>
                            <option value="issuance">Issuance</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label" for="tpl-name">Template name</label>
                        <input class="form-control" id="tpl-name" name="template_name" maxlength="150" required>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label" for="tpl-description">Description</label>
                        <input class="form-control" id="tpl-description" name="description" maxlength="255" placeholder="Optional usage note">
                    </div>
                    <div class="col-12 d-flex flex-wrap gap-3 pt-1">
                        <label class="form-check">
                            <input class="form-check-input" type="checkbox" name="active" id="tpl-active" value="1" checked>
                            <span class="form-check-label">Active</span>
                        </label>
                        <label class="form-check">
                            <input class="form-check-input" type="checkbox" name="is_default" id="tpl-default" value="1">
                            <span class="form-check-label">Default for this type</span>
                        </label>
                    </div>
                </div>

                <div class="bp-template-toolbar">
                    <div class="btn-group btn-group-sm" role="group" aria-label="Template editor mode">
                        <button type="button" class="btn btn-outline-secondary active" id="mode-wysiwyg">WYSIWYG</button>
                        <button type="button" class="btn btn-outline-secondary" id="mode-html">HTML</button>
                        <button type="button" class="btn btn-outline-secondary" id="mode-css">CSS</button>
                        <button type="button" class="btn btn-outline-secondary" id="mode-preview">Live Preview</button>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-sm btn-outline-secondary" id="loadStarterBtn">Load starter layout</button>
                    </div>
                </div>

                <div class="bp-template-workspace" id="templateWorkspace">
                    <div class="bp-template-editor-pane">
                        <div id="pane-wysiwyg">
                            <textarea id="tpl-wysiwyg"></textarea>
                        </div>
                        <div id="pane-html" class="d-none">
                            <label class="form-label" for="tpl-html-source">HTML Markup</label>
                            <textarea class="form-control bp-code-textarea" id="tpl-html-source" rows="16" spellcheck="false"></textarea>
                        </div>
                        <div id="pane-css" class="d-none">
                            <label class="form-label" for="tpl-css-source">CSS Stylesheet</label>
                            <textarea class="form-control bp-code-textarea" id="tpl-css-source" rows="16" spellcheck="false"></textarea>
                        </div>
                        <div id="pane-preview" class="d-none">
                            <iframe id="tpl-inline-preview" class="bp-preview-frame" title="Live template preview" sandbox></iframe>
                        </div>
                    </div>

                    <aside class="bp-template-palette" aria-label="Drag and drop blocks and tokens">
                        <div>
                            <h3 class="bp-palette-group__title">Drag or Click Layout Blocks</h3>
                            <div class="bp-block-list" id="blockPalette">
                                <button type="button" class="bp-block-item" draggable="true" data-block="header">
                                    <span>Official LGU Header</span>
                                    <span class="bp-token-item__code">+ Block</span>
                                </button>
                                <button type="button" class="bp-block-item" draggable="true" data-block="details">
                                    <span>Establishment Details Table</span>
                                    <span class="bp-token-item__code">+ Block</span>
                                </button>
                                <button type="button" class="bp-block-item" draggable="true" data-block="callout">
                                    <span>Highlighted Callout Box</span>
                                    <span class="bp-token-item__code">+ Block</span>
                                </button>
                                <button type="button" class="bp-block-item" draggable="true" data-block="signatures">
                                    <span>Signatory Block (2-Column)</span>
                                    <span class="bp-token-item__code">+ Block</span>
                                </button>
                            </div>
                        </div>

                        <div>
                            <h3 class="bp-palette-group__title">Business Permit Tokens</h3>
                            <input type="search" class="form-control form-control-sm mb-2" id="tokenSearch" placeholder="Filter tokens...">
                            <div id="tokenPalette">
                                <?php foreach ($tokenCatalog as $groupName => $tokens): ?>
                                    <div class="mb-2 bp-token-group">
                                        <div class="small fw-semibold text-secondary mb-1"><?= esc($groupName); ?></div>
                                        <div class="bp-token-list">
                                            <?php foreach ($tokens as $key => $label): ?>
                                                <button
                                                    type="button"
                                                    class="bp-token-item"
                                                    draggable="true"
                                                    data-token="{{<?= esc($key, 'attr'); ?>}}"
                                                    data-search="<?= esc(strtolower($groupName . ' ' . $label . ' ' . $key), 'attr'); ?>"
                                                    title="Drag into editor or click to insert {{<?= esc($key, 'attr'); ?>}}"
                                                >
                                                    <span><?= esc($label); ?></span>
                                                    <span class="bp-token-item__code">{{<?= esc($key); ?>}}</span>
                                                </button>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </aside>
                </div>
            </div>

            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Save template</button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade bp-modal bp-modal--preview" id="previewBusinessTemplateModal" tabindex="-1" aria-labelledby="previewBusinessTemplateTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <div class="bp-eyebrow">Sample preview</div>
                    <h2 class="modal-title h5 mb-0" id="previewBusinessTemplateTitle">Template preview</h2>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="bp-preview-toolbar">
                <div class="bp-preview-toolbar__meta" id="previewBusinessTemplateMeta"></div>
                <div class="small text-secondary" id="previewBusinessTemplateDesc"></div>
            </div>
            <div class="modal-body">
                <iframe id="tpl-modal-preview-frame" class="bp-preview-frame bp-preview-frame--modal" title="Template preview" sandbox></iframe>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                <?php if ($canManage): ?>
                    <button type="button" class="btn btn-primary" id="previewToEditTemplateBtn">Edit template</button>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<div class="modal fade bp-modal" id="deleteBusinessTemplateModal" tabindex="-1" aria-labelledby="deleteBusinessTemplateTitle" aria-hidden="true">
    <div class="modal-dialog">
        <form method="post" id="deleteBusinessTemplateForm" class="modal-content">
            <?= csrf_field(); ?>
            <div class="modal-header">
                <h2 class="modal-title h5 mb-0" id="deleteBusinessTemplateTitle">Delete business template?</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                This template will be deleted. If it is the last template for its type, the default starter template will be restored.
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-danger">Delete</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection(); ?>

<?= $this->section('javascript'); ?>
<script src="<?= base_url('assets/js/tinymce/tinymce.min.js'); ?>"></script>
<script <?= csp_script_nonce(); ?>>
(() => {
    const templates = <?= json_encode($templates, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
    const sampleTokens = <?= json_encode($sampleTokens, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
    const starterTemplates = <?= json_encode($starterTemplates, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
    const tinyBase = <?= json_encode(base_url('assets/js/tinymce'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
    const deleteBase = '<?= base_url('business-permits/templates'); ?>';

    const editorModalEl = document.getElementById('businessTemplateModal');
    const previewModalEl = document.getElementById('previewBusinessTemplateModal');
    const deleteModalEl = document.getElementById('deleteBusinessTemplateModal');

    const editorModal = new bootstrap.Modal(editorModalEl);
    const previewModal = new bootstrap.Modal(previewModalEl);
    const deleteModal = new bootstrap.Modal(deleteModalEl);

    const form = document.getElementById('businessTemplateForm');
    const tplId = document.getElementById('tpl-id');
    const tplType = document.getElementById('tpl-type');
    const tplName = document.getElementById('tpl-name');
    const tplDesc = document.getElementById('tpl-description');
    const tplActive = document.getElementById('tpl-active');
    const tplDefault = document.getElementById('tpl-default');
    const htmlSource = document.getElementById('tpl-html-source');
    const cssSource = document.getElementById('tpl-css-source');
    const wysiwygTarget = document.getElementById('tpl-wysiwyg');

    const modeButtons = {
        wysiwyg: document.getElementById('mode-wysiwyg'),
        html: document.getElementById('mode-html'),
        css: document.getElementById('mode-css'),
        preview: document.getElementById('mode-preview')
    };
    const panes = {
        wysiwyg: document.getElementById('pane-wysiwyg'),
        html: document.getElementById('pane-html'),
        css: document.getElementById('pane-css'),
        preview: document.getElementById('pane-preview')
    };

    const blocks = {
        header: '<div class="bp-doc-header"><p class="bp-doc-eyebrow">Republic of the Philippines</p><h1>{{system_name}}</h1><p class="bp-doc-office">Business Permits and Licensing Office</p></div>',
        details: '<table class="bp-doc-meta"><tbody><tr><th>Business Name</th><td>{{business_name}}</td><th>BIN</th><td>{{business_identification_number}}</td></tr><tr><th>Permit No.</th><td>{{permit_no}}</td><th>Owner</th><td>{{owner_full_name}}</td></tr><tr><th>Address</th><td colspan="3">{{business_address}}</td></tr></tbody></table>',
        callout: '<div class="bp-permit-highlight"><h3>{{business_name}}</h3><p>{{trade_name}} · BIN {{business_identification_number}}</p></div>',
        signatures: '<div class="bp-doc-signatures"><div><p class="bp-sig-line">Prepared by</p><p class="bp-sig-role">BPLO Officer</p></div><div><p class="bp-sig-line">Approved by</p><p class="bp-sig-role">Municipal Mayor</p></div></div>'
    };

    let activeMode = 'wysiwyg';
    let tinyEditor = null;
    let tinyPromise = null;

    const escapeHtml = (value) => String(value ?? '').replace(/[&<>"']/g, (char) => ({
        '&': '&amp;',
        '<': '&lt;',
        '>': '&gt;',
        '"': '&quot;',
        "'": '&#39;'
    }[char]));

    const buildPreviewDoc = (html, css) => {
        let rendered = String(html || '');
        Object.entries(sampleTokens).forEach(([key, val]) => {
            rendered = rendered.replaceAll('{{' + key + '}}', escapeHtml(val));
        });
        const paperCss = 'html{background:#eef2f6;padding:20px;box-sizing:border-box;}body{max-width:820px;margin:0 auto!important;background:#fff;padding:28px 32px;box-shadow:0 2px 12px rgba(15,23,42,.08);border-radius:4px;min-height:calc(100vh - 40px);box-sizing:border-box;}';
        return '<!doctype html><html><head><meta charset="utf-8"><meta http-equiv="Content-Security-Policy" content="default-src \'none\'; img-src data:; style-src \'unsafe-inline\'"><style>' + String(css || '') + '\n' + paperCss + '</style></head><body>' + rendered + '</body></html>';
    };

    const injectLiveCssIntoTiny = () => {
        if (!tinyEditor) return;
        const doc = tinyEditor.getDoc();
        if (!doc || !doc.head) return;
        let styleEl = doc.getElementById('bp-live-template-css');
        if (!styleEl) {
            styleEl = doc.createElement('style');
            styleEl.id = 'bp-live-template-css';
            doc.head.appendChild(styleEl);
        }
        styleEl.textContent = cssSource.value || '';
    };

    const ensureTinyEditor = async () => {
        wysiwygTarget.value = htmlSource.value;
        if (tinyEditor) {
            tinyEditor.setContent(htmlSource.value);
            injectLiveCssIntoTiny();
            return tinyEditor;
        }
        if (tinyPromise) return tinyPromise;
        if (!window.tinymce) {
            document.getElementById('tinyEditorError')?.removeAttribute('hidden');
            return null;
        }
        tinyPromise = window.tinymce.init({
            target: wysiwygTarget,
            base_url: tinyBase,
            suffix: '.min',
            license_key: 'gpl',
            skin: 'oxide',
            skin_url: tinyBase + '/skins/ui/oxide',
            content_css: tinyBase + '/skins/content/default/content.min.css',
            icons: 'default',
            icons_url: tinyBase + '/icons/default/icons.min.js',
            plugins: 'lists link table code fullscreen autoresize',
            toolbar: 'undo redo | blocks | bold italic underline | alignleft aligncenter alignright | bullist numlist | link table | removeformat | fullscreen code',
            menubar: false,
            branding: false,
            promotion: false,
            statusbar: true,
            min_height: 420,
            autoresize_bottom_margin: 16,
            convert_urls: false,
            relative_urls: false,
            valid_children: '+body[style]',
            setup(instance) {
                instance.on('init', () => {
                    tinyEditor = instance;
                    instance.setContent(htmlSource.value || '');
                    injectLiveCssIntoTiny();
                });
            }
        }).then((instances) => {
            tinyEditor = instances[0] || window.tinymce.get('tpl-wysiwyg');
            return tinyEditor;
        }).catch((err) => {
            console.error(err);
            document.getElementById('tinyEditorError')?.removeAttribute('hidden');
            return null;
        });
        return tinyPromise;
    };

    const syncFromTiny = () => {
        if (tinyEditor) {
            htmlSource.value = tinyEditor.getContent();
        }
    };

    const switchMode = async (nextMode) => {
        if (activeMode === 'wysiwyg') {
            syncFromTiny();
        }
        activeMode = nextMode;
        Object.keys(panes).forEach((key) => {
            panes[key].classList.toggle('d-none', key !== nextMode);
            modeButtons[key].classList.toggle('active', key === nextMode);
        });
        if (nextMode === 'wysiwyg') {
            await ensureTinyEditor();
        } else if (nextMode === 'preview') {
            document.getElementById('tpl-inline-preview').srcdoc = buildPreviewDoc(htmlSource.value, cssSource.value);
        }
    };

    Object.entries(modeButtons).forEach(([mode, btn]) => {
        btn.addEventListener('click', () => switchMode(mode));
    });

    const insertSnippet = async (snippet) => {
        if (activeMode === 'wysiwyg') {
            const instance = await ensureTinyEditor();
            if (instance) {
                instance.focus();
                instance.insertContent(snippet);
                return;
            }
        }
        if (activeMode !== 'html') {
            await switchMode('html');
        }
        const start = htmlSource.selectionStart ?? htmlSource.value.length;
        const end = htmlSource.selectionEnd ?? htmlSource.value.length;
        htmlSource.setRangeText(snippet, start, end, 'end');
        htmlSource.focus();
    };

    document.getElementById('blockPalette').addEventListener('dragstart', (event) => {
        const item = event.target.closest('[data-block]');
        if (!item) return;
        const snippet = blocks[item.dataset.block] || '';
        event.dataTransfer.effectAllowed = 'copy';
        event.dataTransfer.setData('text/html', snippet);
        event.dataTransfer.setData('text/plain', snippet);
    });

    document.getElementById('blockPalette').addEventListener('click', (event) => {
        const item = event.target.closest('[data-block]');
        if (!item) return;
        insertSnippet(blocks[item.dataset.block] || '');
    });

    document.getElementById('tokenPalette').addEventListener('dragstart', (event) => {
        const item = event.target.closest('[data-token]');
        if (!item) return;
        const token = item.dataset.token || '';
        event.dataTransfer.effectAllowed = 'copy';
        event.dataTransfer.setData('text/html', token);
        event.dataTransfer.setData('text/plain', token);
    });

    document.getElementById('tokenPalette').addEventListener('click', (event) => {
        const item = event.target.closest('[data-token]');
        if (!item) return;
        insertSnippet(item.dataset.token || '');
    });

    document.getElementById('tokenSearch').addEventListener('input', (event) => {
        const query = event.target.value.trim().toLowerCase();
        document.querySelectorAll('#tokenPalette .bp-token-item').forEach((item) => {
            item.classList.toggle('d-none', query !== '' && !(item.dataset.search || '').includes(query));
        });
        document.querySelectorAll('#tokenPalette .bp-token-group').forEach((group) => {
            const visibleCount = group.querySelectorAll('.bp-token-item:not(.d-none)').length;
            group.classList.toggle('d-none', visibleCount === 0);
        });
    });

    const loadStarter = (type) => {
        const starter = starterTemplates.find((s) => s.template_type === type) || starterTemplates[0];
        if (!starter) return;
        htmlSource.value = starter.content_html || '';
        cssSource.value = starter.content_css || '';
        if (tinyEditor) {
            tinyEditor.setContent(htmlSource.value);
            injectLiveCssIntoTiny();
        }
        if (activeMode === 'preview') {
            document.getElementById('tpl-inline-preview').srcdoc = buildPreviewDoc(htmlSource.value, cssSource.value);
        }
    };

    document.getElementById('loadStarterBtn').addEventListener('click', () => loadStarter(tplType.value));

    const openEditor = async (row) => {
        tplId.value = row?.id || '';
        tplType.value = row?.template_type || 'notice';
        tplName.value = row?.template_name || '';
        tplDesc.value = row?.description || '';
        tplActive.checked = !row || Number(row.active) === 1;
        tplDefault.checked = !!row && Number(row.is_default) === 1;
        document.getElementById('businessTemplateModalTitle').textContent = row ? 'Edit business template' : 'New business template';

        if (row) {
            htmlSource.value = row.content_html || '';
            cssSource.value = row.content_css || '';
        } else {
            loadStarter(tplType.value);
        }

        await switchMode('wysiwyg');
        editorModal.show();
    };

    editorModalEl.addEventListener('shown.bs.modal', () => {
        if (activeMode === 'wysiwyg') {
            ensureTinyEditor();
        }
    });

    const newBtn = document.getElementById('newBusinessTemplateBtn');
    if (newBtn) {
        newBtn.addEventListener('click', () => openEditor(null));
    }

    let activePreviewRow = null;

    document.getElementById('business-templates-table').addEventListener('click', (event) => {
        const btn = event.target.closest('.js-tpl-preview, .js-tpl-edit, .js-tpl-delete');
        if (!btn) return;
        const row = templates.find((t) => Number(t.id) === Number(btn.dataset.templateId));
        if (!row) return;

        if (btn.classList.contains('js-tpl-preview')) {
            activePreviewRow = row;
            document.getElementById('previewBusinessTemplateTitle').textContent = row.template_name;
            const metaHost = document.getElementById('previewBusinessTemplateMeta');
            const typeBadge = '<span class="bp-badge ' + (row.template_type === 'notice' ? 'bp-badge--warning' : 'bp-badge--info') + '">' + escapeHtml(row.template_type === 'notice' ? 'Notice' : 'Issuance') + '</span>';
            const statusBadge = Number(row.is_default) === 1
                ? '<span class="bp-badge bp-badge--success">Default</span>'
                : (Number(row.active) === 1 ? '<span class="bp-badge bp-badge--neutral">Active</span>' : '<span class="bp-badge bp-badge--danger">Inactive</span>');
            metaHost.innerHTML = typeBadge + statusBadge;
            document.getElementById('previewBusinessTemplateDesc').textContent = row.description || 'Rendered with sample Business Permit data.';
            document.getElementById('tpl-modal-preview-frame').srcdoc = buildPreviewDoc(row.content_html, row.content_css || '');
            previewModal.show();
        } else if (btn.classList.contains('js-tpl-edit')) {
            openEditor(row);
        } else if (btn.classList.contains('js-tpl-delete')) {
            document.getElementById('deleteBusinessTemplateForm').action = deleteBase + '/' + row.id + '/delete';
            deleteModal.show();
        }
    });

    const previewToEditBtn = document.getElementById('previewToEditTemplateBtn');
    if (previewToEditBtn) {
        previewToEditBtn.addEventListener('click', () => {
            if (!activePreviewRow) return;
            const targetRow = activePreviewRow;
            previewModalEl.addEventListener('hidden.bs.modal', () => openEditor(targetRow), { once: true });
            previewModal.hide();
        });
    }

    document.getElementById('templateTypeFilter').addEventListener('click', (event) => {
        const btn = event.target.closest('[data-filter]');
        if (!btn) return;
        const filter = btn.dataset.filter;
        document.querySelectorAll('#templateTypeFilter [data-filter]').forEach((b) => b.classList.toggle('active', b === btn));
        document.querySelectorAll('#business-templates-table tbody tr[data-template-type]').forEach((tr) => {
            tr.classList.toggle('d-none', filter !== 'all' && tr.dataset.templateType !== filter);
        });
    });

    form.addEventListener('submit', () => {
        if (activeMode === 'wysiwyg') {
            syncFromTiny();
        }
        document.getElementById('tpl-hidden-html').value = htmlSource.value;
        document.getElementById('tpl-hidden-css').value = cssSource.value;
    });
})();
</script>
<?= $this->endSection(); ?>
