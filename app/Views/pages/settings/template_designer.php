<?= $this->extend('layouts/main'); ?>

<?= $this->section('styles'); ?>
<link rel="stylesheet" href="<?= base_url('assets/js/grapesjs/grapes.min.css'); ?>">
<link rel="stylesheet" href="<?= base_url('assets/css/template-designer.css'); ?>">
<?= $this->endSection(); ?>

<?= $this->section('content'); ?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">System Administration</div>
            <h1 class="app-header__title">Template Designer</h1>
            <p class="app-header__subtitle">Manage shared document, email, and SMS templates across modules.</p>
        </div>
        <div class="app-header__actions">
            <button class="btn btn-primary" type="button" id="newTemplate">
                <i data-feather="plus" aria-hidden="true"></i>
                <span>New template</span>
            </button>
        </div>
    </header>

    <?php if (session()->getFlashdata('template_error')): ?>
        <div class="alert alert-danger mb-0" role="alert"><?= esc(session()->getFlashdata('template_error')); ?></div>
    <?php endif; ?>
    <?php if (session()->getFlashdata('template_success')): ?>
        <div class="alert alert-success mb-0" role="status"><?= esc(session()->getFlashdata('template_success')); ?></div>
    <?php endif; ?>

    <section class="app-card">
        <div class="app-card__header">
            <div>
                <h2 class="app-card__title">Registered Templates</h2>
                <p class="app-card__subtitle">Active templates override module defaults for their assigned output.</p>
            </div>
        </div>
        <div class="table-responsive">
            <table id="templates-table" class="table table-hover table-sm align-middle w-100">
                <thead>
                    <tr>
                        <th>Template</th>
                        <th>Module</th>
                        <th>Output</th>
                        <th>Format</th>
                        <th>Status</th>
                        <th>Updated</th>
                        <th class="text-end actions-column">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($templates as $template): ?>
                        <?php $isActive = (int) $template['active'] === 1; ?>
                        <tr data-template-id="<?= (int) $template['id']; ?>">
                            <td class="fw-semibold"><?= esc($template['template_name']); ?></td>
                            <td><?= esc($template['module_name']); ?></td>
                            <td><?= esc($outputs[$template['template_code']]['name'] ?? $template['template_code']); ?></td>
                            <td><span class="badge text-bg-light border"><?= esc(strtoupper($template['template_format'])); ?></span></td>
                            <td>
                                <span class="badge <?= $isActive ? 'text-bg-success' : 'text-bg-secondary'; ?>">
                                    <?= $isActive ? 'Active' : 'Inactive'; ?>
                                </span>
                            </td>
                            <td class="text-secondary small"><?= esc($template['updated_at']); ?></td>
                            <td class="text-end text-nowrap">
                                <div class="app-table-actions">
                                    <button type="button" class="btn btn-sm btn-outline-secondary js-view" data-template-id="<?= (int) $template['id']; ?>" title="Preview template" aria-label="Preview template">
                                        <i data-feather="eye" aria-hidden="true"></i>
                                        <span>Preview</span>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-primary js-edit" data-template-id="<?= (int) $template['id']; ?>" title="Edit template" aria-label="Edit template">
                                        <i data-feather="edit-2" aria-hidden="true"></i>
                                        <span>Edit</span>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-outline-danger js-delete" data-template-id="<?= (int) $template['id']; ?>" title="Delete template" aria-label="Delete template">
                                        <i data-feather="trash-2" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<div class="modal fade app-form-modal" id="templateEditorModal" tabindex="-1" aria-labelledby="templateEditorTitle" aria-hidden="true">
    <div class="modal-dialog modal-fullscreen-xl-down modal-xl modal-dialog-scrollable">
        <form method="post" action="<?= base_url('template-designer/save'); ?>" id="template-form" class="modal-content">
            <?= csrf_field(); ?>
            <input type="hidden" name="id" id="template-id">
            <input type="hidden" name="content_html" id="template-html">
            <input type="hidden" name="content_css" id="template-css">
            <div class="modal-header">
                <div>
                    <div class="app-eyebrow">Template Designer</div>
                    <h2 class="modal-title h5 mb-0" id="templateEditorTitle">New template</h2>
                    <div class="small text-secondary" id="template-output-label"></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-warning py-2" id="designer-editor-error" hidden>The visual editor could not start. Use HTML/CSS mode to continue editing.</div>
                <div class="row g-3 mb-3">
                    <div class="col-md-4">
                        <label class="form-label" for="template-code">Module output</label>
                        <select class="form-select" id="template-code" name="template_code" required>
                            <option value="">Choose an output</option>
                            <?php foreach ($outputs as $code => $output): ?>
                                <option value="<?= esc($code); ?>" data-format="<?= esc($output['format']); ?>"><?= esc($output['module'] . ' · ' . $output['name'] . ' (' . $output['format'] . ')'); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-5">
                        <label class="form-label" for="template-name">Template name</label>
                        <input class="form-control" id="template-name" name="template_name" maxlength="120" required>
                    </div>
                    <div class="col-md-3 d-flex align-items-end">
                        <div class="form-check mb-2">
                            <input class="form-check-input" type="checkbox" name="active" id="template-active" value="1" checked>
                            <label class="form-check-label" for="template-active">Active</label>
                        </div>
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2 align-items-center border-bottom pb-2 mb-3">
                    <div class="btn-group btn-group-sm" role="group" aria-label="Editor mode">
                        <button type="button" class="btn btn-outline-secondary active" id="visual-mode">
                            <i data-feather="layout" aria-hidden="true"></i>
                            <span>Visual</span>
                        </button>
                        <button type="button" class="btn btn-outline-secondary" id="rich-mode">
                            <i data-feather="type" aria-hidden="true"></i>
                            <span>Rich text</span>
                        </button>
                        <button type="button" class="btn btn-outline-secondary" id="source-mode">
                            <i data-feather="code" aria-hidden="true"></i>
                            <span>HTML/CSS</span>
                        </button>
                    </div>
                    <select class="form-select form-select-sm template-token-picker" id="token-picker" aria-label="Template token">
                        <option value="">Insert a field or repeatable block</option>
                    </select>
                    <button type="button" class="btn btn-sm btn-outline-secondary" id="insert-token">
                        <i data-feather="plus-circle" aria-hidden="true"></i>
                        <span>Insert</span>
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-primary ms-auto" id="preview-template">
                        <i data-feather="eye" aria-hidden="true"></i>
                        <span>Preview</span>
                    </button>
                </div>
                <div id="visual-workspace" class="row g-3">
                    <div class="col-lg-9"><div id="visual-editor"></div></div>
                    <aside class="col-lg-3 template-designer-sidebar">
                        <div id="editor-blocks" class="template-designer-panel"></div>
                        <div id="editor-style" class="template-designer-panel"></div>
                    </aside>
                </div>
                <div id="rich-editor" class="d-none">
                    <div class="alert alert-warning py-2" id="tiny-editor-error" hidden>The rich text editor could not start. Use HTML/CSS mode to continue editing.</div>
                    <label class="form-label" for="rich-html">Rich text content</label>
                    <textarea class="form-control" id="rich-html"></textarea>
                </div>
                <div id="source-editor" class="d-none">
                    <label class="form-label" for="html-source">HTML / text content</label>
                    <textarea class="form-control font-monospace mb-2" id="html-source" rows="12" spellcheck="false"></textarea>
                </div>
                <div id="css-editor" class="d-none">
                    <label class="form-label" for="css-source">CSS</label>
                    <textarea class="form-control font-monospace" id="css-source" rows="8" spellcheck="false"></textarea>
                </div>
                <div class="small text-secondary mt-2" id="editor-help">Use registered fields for the selected output. Repeat collections use {{#payments}} … {{/payments}} blocks.</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button class="btn btn-primary" type="submit">
                    <i data-feather="save" aria-hidden="true"></i>
                    <span>Save template</span>
                </button>
            </div>
        </form>
    </div>
</div>

<div class="modal fade" id="viewTemplateModal" tabindex="-1" aria-labelledby="viewTemplateTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title h5 mb-0" id="viewTemplateTitle">Template preview</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <iframe id="template-preview-frame" class="template-preview-frame" title="Template preview" sandbox></iframe>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="deleteTemplateModal" tabindex="-1" aria-labelledby="deleteTemplateTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form method="post" id="delete-template-form" class="modal-content">
            <?= csrf_field(); ?>
            <div class="modal-header">
                <h2 class="modal-title h5 mb-0" id="deleteTemplateTitle">Delete template?</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">This template will be permanently deleted. The module default will be restored for future output.</div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-danger">
                    <i data-feather="trash-2" aria-hidden="true"></i>
                    <span>Delete</span>
                </button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection(); ?>

<?= $this->section('javascript'); ?>
<script src="<?= base_url('assets/js/grapesjs/grapes.min.js'); ?>"></script>
<script src="<?= base_url('assets/js/tinymce/tinymce.min.js'); ?>"></script>
<script <?= csp_script_nonce(); ?>>
(() => {
    const outputs = <?= json_encode($outputs, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
    const rows = <?= json_encode($templates, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
    const editorModalElement = document.getElementById('templateEditorModal');
    const previewModalElement = document.getElementById('viewTemplateModal');
    const deleteModalElement = document.getElementById('deleteTemplateModal');
    const modal = new bootstrap.Modal(editorModalElement);
    const previewModal = new bootstrap.Modal(previewModalElement);
    const deleteModal = new bootstrap.Modal(deleteModalElement);
    const visualMode = document.getElementById('visual-mode');
    const richMode = document.getElementById('rich-mode');
    const srcMode = document.getElementById('source-mode');
    const visualWorkspace = document.getElementById('visual-workspace');
    const richWorkspace = document.getElementById('rich-editor');
    const sourceWorkspace = document.getElementById('source-editor');
    const cssWorkspace = document.getElementById('css-editor');
    const htmlSource = document.getElementById('html-source');
    const richHtml = document.getElementById('rich-html');
    const cssSource = document.getElementById('css-source');
    const code = document.getElementById('template-code');
    const picker = document.getElementById('token-picker');
    const templateBase = <?= json_encode(base_url('assets/js/tinymce'), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT); ?>;
    let editor, richEditor = null, richEditorPromise = null, activeMode = 'source';

    try {
        editor = window.grapesjs?.init({
            container: '#visual-editor',
            height: '58vh',
            storageManager: false,
            fromElement: false,
            telemetry: false,
            cssIcons: '',
            panels: { defaults: [] },
            blockManager: {
                appendTo: '#editor-blocks',
                blocks: [
                    { id: 'section', label: 'Section', content: '<section class="template-section"><h2>Section heading</h2><p>Write content here.</p></section>' },
                    { id: 'text', label: 'Text', content: '<p>Text</p>' },
                    { id: 'table', label: 'Table', content: '<table><tbody><tr><th>Label</th><td>Value</td></tr></tbody></table>' },
                    { id: 'signatures', label: 'Signatures', content: '<div class="template-signatures"><div>Prepared by</div><div>Approved by</div></div>' }
                ]
            },
            traitManager: { appendTo: '#editor-style' },
            selectorManager: { appendTo: '#editor-style' },
            styleManager: { appendTo: '#editor-style' },
            canvas: { styles: [] }
        });
        if (!editor) throw new Error('GrapesJS is unavailable.');
    } catch (error) {
        console.error(error);
        document.getElementById('designer-editor-error')?.removeAttribute('hidden');
    }
    if (!editor) visualMode.disabled = true;

    function refreshVisual() {
        requestAnimationFrame(() => { editor?.refresh(); editor?.Canvas?.refresh(); });
    }
    function syncFromVisual() {
        if (!editor) return;
        htmlSource.value = editor.getHtml();
        cssSource.value = editor.getCss();
    }
    function syncFromRich() {
        if (richEditor) htmlSource.value = richEditor.getContent();
    }
    function syncToVisual() {
        if (!editor) return;
        editor.setComponents(htmlSource.value);
        editor.setStyle(cssSource.value);
    }

    async function ensureRichEditor() {
        richHtml.value = htmlSource.value;
        if (richEditor) {
            richEditor.setContent(htmlSource.value);
            return richEditor;
        }
        if (richEditorPromise) return richEditorPromise;
        if (!window.tinymce) {
            document.getElementById('tiny-editor-error')?.removeAttribute('hidden');
            return null;
        }
        richEditorPromise = window.tinymce.init({
            target: richHtml,
            base_url: templateBase,
            suffix: '.min',
            license_key: 'gpl',
            skin: 'oxide',
            skin_url: templateBase + '/skins/ui/oxide',
            content_css: templateBase + '/skins/content/default/content.min.css',
            icons: 'default',
            icons_url: templateBase + '/icons/default/icons.min.js',
            plugins: 'lists link table code fullscreen autoresize',
            toolbar: 'undo redo | blocks | bold italic underline | alignleft aligncenter alignright | bullist numlist | link table | removeformat | fullscreen code',
            menubar: false,
            branding: false,
            promotion: false,
            statusbar: true,
            height: 440,
            resize: true,
            convert_urls: false,
            relative_urls: false,
            setup(instance) {
                instance.on('init', () => {
                    richEditor = instance;
                    instance.setContent(htmlSource.value);
                });
            }
        }).then(instances => {
            richEditor = instances[0] || window.tinymce.get('rich-html');
            return richEditor;
        }).catch(error => {
            console.error(error);
            document.getElementById('tiny-editor-error')?.removeAttribute('hidden');
            return null;
        });
        return richEditorPromise;
    }

    function displayMode(mode) {
        activeMode = mode;
        visualWorkspace.classList.toggle('d-none', mode !== 'visual');
        richWorkspace.classList.toggle('d-none', mode !== 'rich');
        sourceWorkspace.classList.toggle('d-none', mode !== 'source');
        cssWorkspace.classList.toggle('d-none', mode === 'visual');
        visualMode.classList.toggle('active', mode === 'visual');
        richMode.classList.toggle('active', mode === 'rich');
        srcMode.classList.toggle('active', mode === 'source');
        if (mode === 'visual') refreshVisual();
    }

    async function changeMode(mode) {
        if (mode === activeMode) return;
        if (activeMode === 'visual') syncFromVisual();
        else if (activeMode === 'rich') syncFromRich();
        if (mode === 'visual') syncToVisual();
        displayMode(mode);
        if (mode === 'rich') await ensureRichEditor();
    }

    visualMode.addEventListener('click', () => changeMode('visual'));
    richMode.addEventListener('click', () => changeMode('rich'));
    srcMode.addEventListener('click', () => changeMode('source'));
    editorModalElement.addEventListener('shown.bs.modal', () => {
        if (activeMode === 'visual') refreshVisual();
    });

    function updateTokens() {
        const out = outputs[code.value];
        picker.replaceChildren(new Option('Insert a field or repeatable block', ''));
        if (!out) return;
        for (const key of out.tokens) picker.add(new Option('{{' + key + '}}', '{{' + key + '}}'));
        for (const [group, fields] of Object.entries(out.collections || {})) {
            const value = '{{#' + group + '}}<tr>' + fields.map(f => '<td>{{' + f + '}}</td>').join('') + '</tr>{{/' + group + '}}';
            picker.add(new Option('Repeatable rows: ' + group, value));
        }
    }

    function updateFormatControls() {
        const isSms = code.options[code.selectedIndex]?.dataset.format === 'sms';
        richMode.disabled = isSms;
        richMode.title = isSms ? 'Rich text editing is unavailable for SMS templates' : '';
        if (isSms && activeMode === 'rich') changeMode('source');
    }

    code.addEventListener('change', () => {
        updateTokens();
        updateFormatControls();
        document.getElementById('template-output-label').textContent = code.options[code.selectedIndex]?.text || '';
        if (!document.getElementById('template-id').value) {
            const active = rows.find(row => row.template_code === code.value && Number(row.active) === 1);
            if (active) {
                htmlSource.value = active.content_html;
                cssSource.value = active.content_css || '';
                if (editor) {
                    editor.setComponents(htmlSource.value);
                    editor.setStyle(cssSource.value);
                }
                if (richEditor) richEditor.setContent(htmlSource.value);
            }
        }
    });

    document.getElementById('insert-token').addEventListener('click', async () => {
        const value = picker.value;
        if (!value) return;
        if (activeMode === 'rich') {
            const instance = await ensureRichEditor();
            instance?.insertContent(value);
        } else if (activeMode === 'source') {
            const start = htmlSource.selectionStart, end = htmlSource.selectionEnd;
            htmlSource.setRangeText(value, start, end, 'end');
            htmlSource.focus();
        } else {
            editor?.addComponents(value);
        }
    });

    function loadTemplate(row) {
        document.getElementById('template-id').value = row?.id || '';
        document.getElementById('template-name').value = row?.template_name || '';
        document.getElementById('template-active').checked = !row || Number(row.active) === 1;
        code.value = row?.template_code || '';
        code.disabled = !!row;
        updateTokens();
        updateFormatControls();
        document.getElementById('template-output-label').textContent = code.options[code.selectedIndex]?.text || '';
        htmlSource.value = row?.content_html || '';
        cssSource.value = row?.content_css || '';
        if (editor) {
            editor.setComponents(htmlSource.value);
            editor.setStyle(cssSource.value);
        }
        if (richEditor) richEditor.setContent(htmlSource.value);
        document.getElementById('templateEditorTitle').textContent = row ? 'Edit template' : 'New template';
        displayMode(editor ? 'visual' : 'source');
        modal.show();
    }

    document.getElementById('newTemplate').addEventListener('click', () => {
        code.disabled = false;
        loadTemplate(null);
    });

    const samplePhotoUri = 'data:image/svg+xml;utf8,' + encodeURIComponent('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 120 150"><rect width="120" height="150" fill="#e2e8f0"/><circle cx="60" cy="52" r="24" fill="#94a3b8"/><path d="M20 142c4-28 24-42 40-42s36 14 40 42" fill="#94a3b8"/></svg>');
    const sampleQrUri = 'data:image/svg+xml;utf8,' + encodeURIComponent('<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" fill="#fff"/><rect x="4" y="4" width="18" height="18" fill="none" stroke="#183b36" stroke-width="4"/><rect x="10" y="10" width="6" height="6" fill="#183b36"/><rect x="42" y="4" width="18" height="18" fill="none" stroke="#183b36" stroke-width="4"/><rect x="48" y="10" width="6" height="6" fill="#183b36"/><rect x="4" y="42" width="18" height="18" fill="none" stroke="#183b36" stroke-width="4"/><rect x="10" y="48" width="6" height="6" fill="#183b36"/><rect x="28" y="8" width="6" height="6" fill="#183b36"/><rect x="28" y="20" width="8" height="8" fill="#183b36"/><rect x="38" y="28" width="10" height="6" fill="#183b36"/><rect x="28" y="38" width="8" height="8" fill="#183b36"/><rect x="44" y="42" width="14" height="14" fill="#183b36"/></svg>');
    const previewSamples = {
        '{{system_name}}': 'Municipal Government of Paete',
        '{{citizen_name}}': 'Juan Carlos Dela Cruz',
        '{{cid}}': 'PAE-2026-000142',
        '{{birth_date}}': '1990-06-15',
        '{{barangay}}': 'Ermita (Poblacion)',
        '{{verification_status}}': 'Verified',
        '{{issued_date}}': 'December 4, 2026',
        '{{expiry_date}}': 'Valid through December 4, 2027',
        '{{photo_data_uri}}': samplePhotoUri,
        '{{qr_data_uri}}': sampleQrUri,
        '{{notice}}': 'This is not a PhilSys National ID. Validate through authorized municipal channels.'
    };

    function applyPreviewSamples(html, templateCode) {
        let out = String(html || '').replace(/^\s*<body[^>]*>|<\/body>\s*$/gi, '');
        if (templateCode !== 'cims.citizen-id' && !out.includes('{{photo_data_uri}}') && !out.includes('{{qr_data_uri}}')) {
            return out;
        }
        for (const [token, sample] of Object.entries(previewSamples)) {
            out = out.split(token).join(sample);
        }
        return out;
    }

    function openPreview(title, html, css, templateCode = '') {
        document.getElementById('viewTemplateTitle').textContent = title;
        const renderedHtml = applyPreviewSamples(html, templateCode);
        const isCitizenCard = templateCode === 'cims.citizen-id' || renderedHtml.includes('citizen-id-card-v2');
        const previewBodyStyle = isCitizenCard
            ? 'html,body{margin:0;padding:0;background:#f1f5f9}body{padding:20px 16px;text-align:center}.preview-stage{display:inline-block;width:85.6mm;height:54mm;text-align:left;transform:scale(1.35);transform-origin:top center;margin-bottom:19mm;box-shadow:0 8px 24px rgba(15,23,42,0.12);border-radius:2.5mm}'
            : '';
        const wrappedHtml = isCitizenCard ? '<div class="preview-stage">' + renderedHtml + '</div>' : renderedHtml;
        document.getElementById('template-preview-frame').srcdoc = '<!doctype html><html><head><meta charset="utf-8"><meta http-equiv="Content-Security-Policy" content="default-src \'none\'; img-src data:; style-src \'unsafe-inline\'"><style>' + css + previewBodyStyle + '</style></head><body>' + wrappedHtml + '</body></html>';
        previewModal.show();
    }

    document.getElementById('templates-table').addEventListener('click', event => {
        const button = event.target.closest('button.js-view,button.js-edit,button.js-delete');
        if (!button) return;
        const row = rows.find(item => Number(item.id) === Number(button.dataset.templateId));
        if (!row) return;
        if (button.classList.contains('js-edit')) loadTemplate(row);
        else if (button.classList.contains('js-view')) openPreview(row.template_name, row.content_html, row.content_css || '', row.template_code || '');
        else {
            document.getElementById('delete-template-form').action = '<?= base_url('template-designer/delete'); ?>/' + row.id;
            deleteModal.show();
        }
    });

    document.getElementById('preview-template').addEventListener('click', () => {
        if (activeMode === 'visual') syncFromVisual();
        else if (activeMode === 'rich') syncFromRich();
        openPreview(document.getElementById('template-name').value || 'Template preview', htmlSource.value, cssSource.value, code.value || '');
    });

    document.getElementById('template-form').addEventListener('submit', () => {
        if (activeMode === 'visual') syncFromVisual();
        else if (activeMode === 'rich') syncFromRich();
        document.getElementById('template-html').value = htmlSource.value;
        document.getElementById('template-css').value = cssSource.value;
        code.disabled = false;
    });

    if (window.DataTable) {
        new DataTable('#templates-table', {
            responsive: true,
            pageLength: 25,
            order: [[1, 'asc'], [0, 'asc']],
            columnDefs: [{ targets: 'actions-column', orderable: false, searchable: false }]
        });
    }
})();
</script>
<?= $this->endSection(); ?>
