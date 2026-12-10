<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?= $this->include('legislative/_nav') ?>

<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
    <div><h5 class="mb-1">Library Archives</h5><div class="small text-muted">Historical ordinances, resolutions, and legislative records</div></div>
    <?php if ($canManageLibrary): ?>
        <button type="button" class="btn btn-primary btn-sm" id="newLibraryEntry"><i class="bi bi-plus-lg me-1" aria-hidden="true"></i>New Library Entry</button>
    <?php endif; ?>
</div>

<div class="table-responsive">
    <table class="table table-hover table-striped align-middle w-100" id="libraryTable">
        <thead class="table-light"><tr><th>Library No.</th><th>Document Type</th><th>Document Title</th><th>Added</th><th class="text-end">Actions</th></tr></thead>
    </table>
</div>

<div class="modal fade app-form-modal" id="libraryFormModal" tabindex="-1" aria-labelledby="libraryFormTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content">
            <form id="libraryForm" action="<?= site_url('sb-legislative/library/store') ?>" method="post" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <input type="hidden" name="upload_token" id="libraryUploadToken" value="">
                <div class="modal-header"><h5 class="modal-title" id="libraryFormTitle">New Library Entry</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
                <div class="modal-body">
                    <div id="libraryFormAlert" class="alert d-none" role="alert"></div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-4"><label class="form-label" for="libraryArchiveNo">Assigned Number</label><input class="form-control" id="libraryArchiveNo" value="Assigned when saved" readonly></div>
                        <div class="col-md-4"><label class="form-label" for="libraryDocumentType">Document Type</label><select class="form-select" name="document_type" id="libraryDocumentType" required><?php foreach ($documentTypes as $type): ?><option value="<?= esc($type, 'attr') ?>"><?= esc($type) ?></option><?php endforeach; ?></select></div>
                        <div class="col-md-4"><label class="form-label" for="libraryTitle">Document Title</label><input class="form-control" name="title" id="libraryTitle" maxlength="255" required></div>
                    </div>
                    <div class="border-top pt-3 mb-3">
                        <label class="form-label" for="libraryFile">Document upload <span class="text-muted fw-normal">(up to 20 MB; PDF, common Office/OpenDocument files, or scan images)</span></label>
                        <input class="form-control" type="file" id="libraryFile" accept=".doc,.docx,.xls,.xlsx,.ppt,.pptx,.odt,.ods,.odp,.rtf,.txt,.csv,.pdf,.jpg,.jpeg,.png,.tif,.tiff" <?= $canManageLibrary ? '' : 'disabled' ?>>
                        <div class="progress mt-2 d-none" id="libraryUploadProgress" role="progressbar" aria-label="Document processing progress"><div class="progress-bar" style="width:0%">0%</div></div>
                        <div class="small text-muted mt-2" id="libraryUploadStatus">Select a document to convert it to PDF and extract its text.</div>
                        <div class="small mt-1"><a id="libraryPdfLink" class="d-none" target="_blank" rel="noopener">Open current PDF</a></div>
                    </div>
                    <div><label class="form-label" for="libraryFulltext">Fulltext body</label><textarea class="form-control font-monospace" name="fulltext_body" id="libraryFulltext" rows="18" required></textarea></div>
                </div>
                <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary" id="librarySaveButton"><span class="spinner-border spinner-border-sm me-1 d-none" id="librarySaveSpinner" role="status" aria-hidden="true"></span>Save Entry</button></div>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="libraryViewModal" tabindex="-1" aria-labelledby="libraryViewTitle" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable modal-fullscreen-md-down"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title" id="libraryViewTitle">Library Entry</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
        <div class="modal-body"><div class="mb-3"><div class="small text-muted" id="libraryViewMeta"></div><h6 class="mt-2" id="libraryViewDocumentTitle"></h6></div><iframe id="libraryPdfFrame" class="w-100 border rounded" style="height:55vh" title="Archived PDF"></iframe><h6 class="mt-3">Fulltext body</h6><pre id="libraryViewFulltext" class="border rounded p-3 bg-light text-wrap" style="white-space:pre-wrap;max-height:36vh;overflow:auto"></pre></div>
    </div></div>
</div>

<div class="modal fade" id="libraryDeleteModal" tabindex="-1" aria-labelledby="libraryDeleteTitle" aria-hidden="true">
    <div class="modal-dialog modal-sm modal-dialog-centered"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title" id="libraryDeleteTitle">Archive Library Entry</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
        <div class="modal-body">Move <strong id="libraryDeleteNumber"></strong> out of the active Library Archives?</div>
        <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="button" class="btn btn-danger" id="libraryConfirmDelete">Archive Entry</button></div>
    </div></div>
</div>
<?= $this->endSection() ?>

<?= $this->section('javascript') ?>
<script <?= csp_script_nonce() ?>>
document.addEventListener('DOMContentLoaded', function () {
    const canManage = <?= $canManageLibrary ? 'true' : 'false' ?>;
    const urls = {
        data: <?= json_encode(site_url('sb-legislative/library/data')) ?>,
        process: <?= json_encode(site_url('sb-legislative/library/process-upload')) ?>,
        show: <?= json_encode(site_url('sb-legislative/library/')) ?>,
        store: <?= json_encode(site_url('sb-legislative/library/store')) ?>,
        update: <?= json_encode(site_url('sb-legislative/library/')) ?>
    };
    const formModalEl = document.getElementById('libraryFormModal');
    const viewModalEl = document.getElementById('libraryViewModal');
    const deleteModalEl = document.getElementById('libraryDeleteModal');
    const formModal = bootstrap.Modal.getInstance(formModalEl) || new bootstrap.Modal(formModalEl);
    const viewModal = bootstrap.Modal.getInstance(viewModalEl) || new bootstrap.Modal(viewModalEl);
    const deleteModal = bootstrap.Modal.getInstance(deleteModalEl) || new bootstrap.Modal(deleteModalEl);
    const form = document.getElementById('libraryForm');
    const fileInput = document.getElementById('libraryFile');
    const fulltext = document.getElementById('libraryFulltext');
    const tokenInput = document.getElementById('libraryUploadToken');
    const progress = document.getElementById('libraryUploadProgress');
    const progressBar = progress.querySelector('.progress-bar');
    let deleteId = null;

    function setCsrf(payload) {
        if (!payload || !payload.csrfHash) return;
        const input = form.querySelector('input[name="<?= csrf_token() ?>"]');
        if (input) input.value = payload.csrfHash;
    }
    function showAlert(message, kind) {
        const box = document.getElementById('libraryFormAlert');
        box.className = 'alert alert-' + (kind || 'danger');
        box.textContent = message;
    }
    function clearAlert() {
        const box = document.getElementById('libraryFormAlert');
        box.className = 'alert d-none';
        box.textContent = '';
    }
    function resetForm() {
        form.reset();
        const saveButton = document.getElementById('librarySaveButton');
        saveButton.type = 'submit'; saveButton.onclick = null;
        saveButton.innerHTML = '<span class="spinner-border spinner-border-sm me-1 d-none" id="librarySaveSpinner" role="status" aria-hidden="true"></span>Save Entry';
        form.action = urls.store;
        tokenInput.value = '';
        document.getElementById('libraryFormTitle').textContent = 'New Library Entry';
        document.getElementById('libraryArchiveNo').value = 'Assigned when saved';
        document.getElementById('libraryUploadStatus').textContent = 'Select a document to convert it to PDF and extract its text.';
        document.getElementById('libraryPdfLink').classList.add('d-none');
        progress.classList.add('d-none');
        clearAlert();
    }
    function openForm(entry) {
        resetForm();
        if (entry) {
            form.action = urls.update + entry.id + '/update';
            document.getElementById('libraryFormTitle').textContent = 'Edit Library Entry';
            document.getElementById('libraryArchiveNo').value = entry.archive_no;
            document.getElementById('libraryDocumentType').value = entry.document_type;
            document.getElementById('libraryTitle').value = entry.title;
            fulltext.value = entry.fulltext_body;
            document.getElementById('libraryUploadStatus').textContent = 'Choose a replacement document to update the stored PDF and extracted text.';
            const pdf = document.getElementById('libraryPdfLink');
            pdf.href = urls.show + entry.id + '/pdf';
            pdf.textContent = 'Open current PDF';
            pdf.classList.remove('d-none');
        }
        formModal.show();
        setTimeout(() => document.getElementById('libraryTitle').focus(), 200);
    }
    function csrfFormData(data) {
        const input = form.querySelector('input[name="<?= csrf_token() ?>"]');
        if (input) data.set(input.name, input.value);
        return data;
    }

    const table = new DataTable('#libraryTable', {
        processing: true, serverSide: true, responsive: true, pageLength: 25,
        order: [[3, 'desc']],
        ajax: { url: urls.data, type: 'GET' },
        columns: [
            { data: 'archive_no', render: DataTable.render.text() },
            { data: 'document_type', render: DataTable.render.text() },
            { data: 'title', render: DataTable.render.text() },
            { data: 'created_at', render: function (value) { return DataTable.render.text().display((value || '').slice(0, 10)); } },
            { data: null, orderable: false, searchable: false, className: 'text-end text-nowrap', render: function (row) {
                const id = Number(row.id) || 0;
                return '<button type="button" class="btn btn-sm btn-outline-secondary library-view" data-id="' + id + '" title="View entry" aria-label="View entry"><i class="bi bi-eye" aria-hidden="true"></i></button>' +
                    (canManage ? ' <button type="button" class="btn btn-sm btn-outline-primary library-edit" data-id="' + id + '" title="Edit entry" aria-label="Edit entry"><i class="bi bi-pencil" aria-hidden="true"></i></button> <button type="button" class="btn btn-sm btn-outline-danger library-delete" data-id="' + id + '" data-number="' + String(row.archive_no).replace(/[^A-Za-z0-9]/g, '') + '" title="Archive entry" aria-label="Archive entry"><i class="bi bi-archive" aria-hidden="true"></i></button>' : '');
            }}
        ]
    });

    document.getElementById('newLibraryEntry')?.addEventListener('click', () => openForm(null));
    document.addEventListener('click', async function (event) {
        const view = event.target.closest('.library-view');
        const edit = event.target.closest('.library-edit');
        const remove = event.target.closest('.library-delete');
        if (view || edit) {
            const id = Number((view || edit).dataset.id);
            try {
                const response = await fetch(urls.show + id, { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
                const data = await response.json();
                if (!response.ok || !data.success) throw new Error(data.message || 'Could not load the Library entry.');
                if (edit) { openForm(data.entry); return; }
                document.getElementById('libraryViewTitle').textContent = data.entry.archive_no;
                document.getElementById('libraryViewMeta').textContent = data.entry.document_type + ' · Added ' + (data.entry.created_at || '').slice(0, 10);
                document.getElementById('libraryViewDocumentTitle').textContent = data.entry.title;
                document.getElementById('libraryPdfFrame').src = urls.show + id + '/pdf';
                document.getElementById('libraryViewFulltext').textContent = data.entry.fulltext_body;
                viewModal.show();
            } catch (error) { window.alert(error.message); }
        }
        if (remove) {
            deleteId = Number(remove.dataset.id);
            document.getElementById('libraryDeleteNumber').textContent = remove.dataset.number;
            deleteModal.show();
        }
    });

    fileInput.addEventListener('change', function () {
        const file = this.files && this.files[0];
        if (!file) return;
        tokenInput.value = '';
        clearAlert();
        progress.classList.remove('d-none');
        progressBar.classList.remove('bg-success');
        progressBar.style.width = '0%';
        progressBar.textContent = '0%';
        document.getElementById('libraryUploadStatus').textContent = 'Uploading document…';
        const data = csrfFormData(new FormData());
        data.append('document', file);
        const xhr = new XMLHttpRequest();
        xhr.open('POST', urls.process);
        xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');
        xhr.setRequestHeader('<?= csrf_token() ?>', form.querySelector('input[name="<?= csrf_token() ?>"]').value);
        xhr.upload.onprogress = function (event) {
            if (!event.lengthComputable) return;
            const percent = Math.round(event.loaded * 100 / event.total);
            progressBar.style.width = percent + '%';
            progressBar.textContent = percent + '%';
            if (percent === 100) document.getElementById('libraryUploadStatus').textContent = 'Processing document on the server…';
        };
        xhr.onload = function () {
            let payload;
            try { payload = JSON.parse(xhr.responseText); } catch (error) { payload = { success: false, message: 'The server did not return a processing result (HTTP ' + xhr.status + '). Check the application log and try again.' }; }
            setCsrf(payload);
            if (xhr.status < 200 || xhr.status >= 300 || !payload.success) {
                fileInput.disabled = false;
                tokenInput.value = '';
                document.getElementById('libraryUploadStatus').textContent = 'Document processing failed.';
                showAlert(payload.message || 'The document could not be processed (HTTP ' + xhr.status + '). Check the application log and try again.');
                return;
            }
            tokenInput.value = payload.token;
            fulltext.value = payload.text;
            document.getElementById('libraryUploadStatus').textContent = 'PDF is ready. Review and edit the recognized text before saving.';
            progressBar.classList.add('bg-success');
            fileInput.disabled = false;
        };
        fileInput.disabled = true;
        xhr.onerror = function () { fileInput.disabled = false; document.getElementById('libraryUploadStatus').textContent = 'Document upload failed.'; showAlert('Could not reach the server. Try again.'); };
        xhr.send(data);
    });

    form.addEventListener('submit', async function (event) {
        event.preventDefault();
        const button = document.getElementById('librarySaveButton');
        const spinner = document.getElementById('librarySaveSpinner');
        button.disabled = true; spinner.classList.remove('d-none'); clearAlert();
        try {
            const response = await fetch(form.action, { method: 'POST', body: csrfFormData(new FormData(form)), headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            const payload = await response.json(); setCsrf(payload);
            if (!response.ok || !payload.success) throw new Error(payload.message || 'The Library entry could not be saved.');
            document.getElementById('libraryArchiveNo').value = payload.archive_no || '';
            showAlert('Library entry ' + (payload.archive_no || '') + ' has been saved.', 'success');
            table.ajax.reload(null, false);
            button.type = 'button'; button.textContent = 'Done';
            button.onclick = () => formModal.hide();
        } catch (error) { showAlert(error.message); }
        finally { button.disabled = false; spinner.classList.add('d-none'); }
    });

    document.getElementById('libraryConfirmDelete').addEventListener('click', async function () {
        if (!deleteId) return;
        this.disabled = true;
        try {
            const data = csrfFormData(new FormData());
            const response = await fetch(urls.update + deleteId + '/delete', { method: 'POST', body: data, headers: { 'X-Requested-With': 'XMLHttpRequest' } });
            const payload = await response.json(); setCsrf(payload);
            if (!response.ok || !payload.success) throw new Error(payload.message || 'The Library entry could not be archived.');
            deleteModal.hide(); table.ajax.reload(null, false);
        } catch (error) { window.alert(error.message); }
        finally { this.disabled = false; }
    });
    formModalEl.addEventListener('hidden.bs.modal', resetForm);
    viewModalEl.addEventListener('hidden.bs.modal', () => { document.getElementById('libraryPdfFrame').src = 'about:blank'; });
});
</script>
<?= $this->endSection() ?>
