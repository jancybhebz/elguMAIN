(() => {
  'use strict';

  const modal = document.getElementById('documentViewModal');
  if (!modal) return;

  const loading = document.getElementById('documentViewLoading');
  const error = document.getElementById('documentViewError');
  const body = document.getElementById('documentViewBody');
  const status = document.getElementById('documentViewStatus');
  const fileBase = modal.dataset.fileBase.replace(/\/$/, '');

  function text(nodeId, value) {
    document.getElementById(nodeId).textContent = value || '—';
  }

  function fileLink(url, label, forceDownload = false) {
    const link = document.createElement('a');
    link.className = 'btn btn-sm btn-outline-secondary me-1';
    link.href = forceDownload ? `${url}?download=1` : url;
    link.textContent = label;
    if (!forceDownload) {
      link.target = '_blank';
      link.rel = 'noopener';
    }
    return link;
  }

  function loadAttachments(attachments) {
    const list = document.getElementById('documentViewAttachments');
    list.replaceChildren();
    if (!attachments.length) {
      const empty = document.createElement('li');
      empty.className = 'list-group-item px-0 text-secondary';
      empty.textContent = 'No attached documents.';
      list.append(empty);
      return;
    }

    attachments.forEach((file) => {
      const item = document.createElement('li');
      item.className = 'list-group-item px-0';
      const name = document.createElement('div');
      name.className = 'fw-semibold text-break';
      name.textContent = file.original_name || file.title || 'Document';
      const details = document.createElement('div');
      details.className = 'small text-secondary';
      details.textContent = `${file.document_type || 'Document'} · ${file.mime_type || 'Unknown type'} · ${Math.ceil(Number(file.file_size || 0) / 1024)} KB`;
      const actions = document.createElement('div');
      actions.className = 'mt-2';
      const url = `${fileBase}/${encodeURIComponent(file.id)}/file`;
      actions.append(fileLink(url, 'Open'), fileLink(url, 'Download', true));
      item.append(name, details, actions);
      list.append(item);
    });
  }

  modal.addEventListener('show.bs.modal', async (event) => {
    const trigger = event.relatedTarget;
    if (!trigger?.dataset.documentUrl) return;

    loading.hidden = false;
    error.hidden = true;
    body.hidden = true;
    status.textContent = '';
    document.getElementById('documentViewAttachments').replaceChildren();

    try {
      const response = await fetch(trigger.dataset.documentUrl, {
        headers: { Accept: 'application/json' },
        credentials: 'same-origin',
      });
      if (!response.ok || !response.headers.get('content-type')?.includes('application/json')) {
        throw new Error(response.status === 404 ? 'Document not found.' : 'Document details could not be loaded.');
      }
      const documentData = await response.json();

      text('documentViewTitle', documentData.title || documentData.original_name);
      text('documentViewType', `${documentData.direction || ''} · ${documentData.document_type || ''}`.trim());
      text('documentViewTransaction', documentData.transaction_number
        ? `${documentData.transaction_number} · ${documentData.request_type || ''} · ${documentData.transaction_subject || ''}`
        : 'No linked transaction');
      text('documentViewCreated', documentData.created_at);
      text('documentViewContents', documentData.search_text || 'No indexed text is stored for this document.');
      const fileUrl = trigger.dataset.fileUrl;
      const fileContainer = document.getElementById('documentViewFile');
      fileContainer.replaceChildren();
      const fileName = document.createElement('span');
      fileName.className = 'me-2';
      fileName.textContent = `${documentData.original_name || ''} · ${documentData.mime_type || ''} · ${Math.ceil(Number(documentData.file_size || 0) / 1024)} KB`;
      fileContainer.append(fileName, fileLink(fileUrl, 'Open'), fileLink(fileUrl, 'Download', true));
      const extractionStatus = String(documentData.text_extraction_status || 'not processed').replaceAll('_', ' ');
      text('documentViewExtractionStatus', documentData.text_extraction_error
        ? `${extractionStatus}: ${documentData.text_extraction_error}`
        : `Text indexing: ${extractionStatus}`);
      loadAttachments(Array.isArray(documentData.attachments) ? documentData.attachments : []);
      body.hidden = false;
    } catch (exception) {
      error.textContent = exception.message || 'Document details could not be loaded.';
      error.hidden = false;
    } finally {
      loading.hidden = true;
    }
  });
})();
