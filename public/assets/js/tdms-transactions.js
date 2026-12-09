(() => {
  'use strict';

  const modal = document.getElementById('transactionViewModal');
  if (!modal) return;

  const loading = document.getElementById('transactionViewLoading');
  const errorBox = document.getElementById('transactionViewError');
  const alertBox = document.getElementById('transactionViewAlert');
  const body = document.getElementById('transactionViewBody');
  const titleEl = document.getElementById('transactionViewTitle');
  const statusBadge = document.getElementById('transactionViewStatusBadge');
  const priorityBadge = document.getElementById('transactionViewPriorityBadge');
  const fullLink = document.getElementById('transactionViewFullLink');
  const imsLink = document.getElementById('transactionViewImsLink');
  const assignForm = document.getElementById('transactionViewAssignForm');
  const statusForm = document.getElementById('transactionViewStatusForm');
  const documentsBase = (modal.dataset.documentsBase || '').replace(/\/$/, '');
  const transactionsBase = (modal.dataset.transactionsBase || '').replace(/\/$/, '');
  let activeRecordId = null;

  function setText(id, value, fallback = '—') {
    const el = document.getElementById(id);
    if (el) el.textContent = value ? String(value) : fallback;
  }

  function formatStatus(status) {
    return String(status || '')
      .replaceAll('_', ' ')
      .replace(/\b\w/g, (ch) => ch.toUpperCase()) || '—';
  }

  function formatPriority(priority) {
    const val = String(priority || 'normal').toLowerCase();
    return val.charAt(0).toUpperCase() + val.slice(1);
  }

  function showAlert(message, isError = false) {
    if (!alertBox) return;
    alertBox.textContent = message;
    alertBox.className = isError ? 'alert alert-danger mb-3' : 'alert alert-success mb-3';
    alertBox.hidden = false;
  }

  function clearAlert() {
    if (!alertBox) return;
    alertBox.textContent = '';
    alertBox.hidden = true;
  }

  function syncCsrfTokens(tokenName, tokenHash) {
    if (!tokenName || !tokenHash) return;
    document.querySelectorAll(`input[name="${CSS.escape(tokenName)}"]`).forEach((input) => {
      input.value = tokenHash;
    });
  }

  function updateTableRow(record) {
    if (!record || !record.id) return;
    const row = document.querySelector(`tr[data-transaction-id="${CSS.escape(String(record.id))}"]`);
    if (!row) return;
    const statusCell = row.querySelector('[data-col="status"]');
    const officeCell = row.querySelector('[data-col="office"]');
    const roleCell = row.querySelector('[data-col="role"]');
    if (statusCell) statusCell.textContent = formatStatus(record.status);
    if (officeCell) officeCell.textContent = record.office_name || '—';
    if (roleCell) roleCell.textContent = record.role_name || '—';
  }

  function renderHistory(history) {
    const list = document.getElementById('transactionViewHistory');
    if (!list) return;
    list.replaceChildren();
    if (!Array.isArray(history) || !history.length) {
      const empty = document.createElement('li');
      empty.className = 'text-secondary small';
      empty.textContent = 'No status updates recorded yet.';
      list.append(empty);
      return;
    }

    history.forEach((item) => {
      const li = document.createElement('li');
      li.className = 'tdms-timeline__item';

      const head = document.createElement('div');
      head.className = 'tdms-timeline__head';

      const st = document.createElement('span');
      st.className = 'tdms-timeline__status';
      st.textContent = formatStatus(item.status);

      const time = document.createElement('span');
      time.className = 'tdms-timeline__time';
      time.textContent = item.created_at || '';

      head.append(st, time);
      li.append(head);

      if (item.remarks) {
        const remarks = document.createElement('div');
        remarks.className = 'tdms-timeline__remarks';
        remarks.textContent = item.remarks;
        li.append(remarks);
      }
      list.append(li);
    });
  }

  function renderDocuments(documents) {
    const container = document.getElementById('transactionViewDocuments');
    if (!container) return;
    container.replaceChildren();

    if (!Array.isArray(documents) || !documents.length) {
      const empty = document.createElement('p');
      empty.className = 'text-secondary small mb-0';
      empty.textContent = 'No documents are attached to this transaction.';
      container.append(empty);
      return;
    }

    const list = document.createElement('ul');
    list.className = 'list-group list-group-flush';

    documents.forEach((doc) => {
      const li = document.createElement('li');
      li.className = 'list-group-item px-0 d-flex flex-wrap justify-content-between align-items-start gap-2';

      const info = document.createElement('div');
      info.className = 'min-w-0';

      const name = document.createElement('div');
      name.className = 'fw-semibold text-break';
      name.textContent = doc.original_name || doc.title || 'Document';

      const kb = (Number(doc.file_size || 0) / 1024).toFixed(1);
      const extraction = String(doc.text_extraction_status || 'pending').replaceAll('_', ' ');
      const meta = document.createElement('div');
      meta.className = 'small text-secondary';
      meta.textContent = `${kb} KB · ${doc.mime_type || 'Unknown'} · Indexing: ${extraction}`;

      info.append(name, meta);

      if (doc.text_extraction_status === 'failed' && doc.text_extraction_error) {
        const err = document.createElement('div');
        err.className = 'small text-danger mt-1';
        err.textContent = doc.text_extraction_error;
        info.append(err);
      }

      const action = document.createElement('a');
      action.className = 'btn btn-sm btn-outline-secondary text-nowrap';
      action.href = `${documentsBase}?q=${encodeURIComponent(doc.original_name || '')}`;
      action.textContent = 'Open archive';

      li.append(info, action);
      list.append(li);
    });

    container.append(list);
  }

  function renderRecord(record) {
    activeRecordId = record.id;
    titleEl.textContent = record.transaction_number || 'Transaction details';

    const statusKey = String(record.status || 'received').toLowerCase();
    statusBadge.textContent = formatStatus(statusKey);
    statusBadge.className = `tdms-pill tdms-pill--${statusKey}`;
    statusBadge.hidden = false;

    const priorityKey = String(record.priority || 'normal').toLowerCase();
    priorityBadge.textContent = `${formatPriority(priorityKey)} priority`;
    priorityBadge.className = `tdms-pill tdms-pill--priority-${priorityKey}`;
    priorityBadge.hidden = false;

    if (fullLink && transactionsBase) {
      fullLink.href = `${transactionsBase}/${encodeURIComponent(record.id)}`;
      fullLink.hidden = false;
    }

    setText('transactionViewSubject', record.subject);
    setText('transactionViewType', record.request_type);
    setText('transactionViewDescription', record.description, 'No description provided.');
    setText('transactionViewCitizen', record.citizen_name);
    setText('transactionViewEmail', record.citizen_email);
    setText('transactionViewMobile', record.citizen_mobile);
    setText('transactionViewOffice', record.office_name, 'Unassigned');
    setText('transactionViewRole', record.role_name, 'Unassigned');
    setText('transactionViewDue', record.due_at);
    setText('transactionViewCreated', record.created_at);

    if (imsLink) {
      if (record.ims_request && record.ims_request.request_number) {
        imsLink.textContent = `Routed to IMS: ${record.ims_request.request_number}`;
        imsLink.hidden = false;
      } else {
        imsLink.hidden = true;
      }
    }

    if (assignForm && transactionsBase) {
      assignForm.action = `${transactionsBase}/${encodeURIComponent(record.id)}/assignment`;
      const officeSelect = document.getElementById('transactionViewOfficeSelect');
      const roleSelect = document.getElementById('transactionViewRoleSelect');
      if (officeSelect) officeSelect.value = record.office_id ? String(record.office_id) : '';
      if (roleSelect) roleSelect.value = record.assigned_role_id ? String(record.assigned_role_id) : '';
    }

    if (statusForm && transactionsBase) {
      statusForm.action = `${transactionsBase}/${encodeURIComponent(record.id)}/status`;
      const statusSelect = document.getElementById('transactionViewStatusSelect');
      const remarksInput = document.getElementById('transactionViewRemarks');
      if (statusSelect) statusSelect.value = record.status || 'received';
      if (remarksInput) remarksInput.value = '';
    }

    renderHistory(record.history);
    renderDocuments(record.documents);
  }

  async function submitModalForm(form) {
    if (!activeRecordId) return;
    clearAlert();
    const submitBtn = form.querySelector('button[type="submit"], button:not([type])');
    if (submitBtn) submitBtn.disabled = true;

    try {
      const response = await fetch(form.action, {
        method: 'POST',
        body: new FormData(form),
        headers: {
          Accept: 'application/json',
          'X-Requested-With': 'XMLHttpRequest',
        },
        credentials: 'same-origin',
      });
      const payload = await response.json().catch(() => ({}));
      if (payload.csrfToken && payload.csrfHash) {
        syncCsrfTokens(payload.csrfToken, payload.csrfHash);
      }
      if (!response.ok || !payload.ok) {
        throw new Error(payload.error || 'Could not save changes.');
      }
      if (payload.record) {
        renderRecord(payload.record);
        updateTableRow(payload.record);
      }
      showAlert(payload.message || 'Changes saved.');
    } catch (err) {
      showAlert(err.message || 'Could not save changes.', true);
    } finally {
      if (submitBtn) submitBtn.disabled = false;
    }
  }

  if (assignForm) {
    assignForm.addEventListener('submit', (event) => {
      event.preventDefault();
      submitModalForm(assignForm);
    });
  }

  if (statusForm) {
    statusForm.addEventListener('submit', (event) => {
      event.preventDefault();
      submitModalForm(statusForm);
    });
  }

  modal.addEventListener('show.bs.modal', async (event) => {
    const trigger = event.relatedTarget;
    const url = trigger?.dataset.transactionUrl;
    if (!url) return;

    activeRecordId = null;
    loading.hidden = false;
    errorBox.hidden = true;
    body.hidden = true;
    clearAlert();
    titleEl.textContent = 'Transaction details';
    statusBadge.hidden = true;
    priorityBadge.hidden = true;
    if (fullLink) fullLink.hidden = true;

    try {
      const response = await fetch(url, {
        headers: { Accept: 'application/json' },
        credentials: 'same-origin',
      });
      if (!response.ok || !response.headers.get('content-type')?.includes('application/json')) {
        throw new Error(response.status === 404 ? 'Transaction not found.' : 'Transaction details could not be loaded.');
      }
      const record = await response.json();
      renderRecord(record);
      body.hidden = false;
    } catch (err) {
      errorBox.textContent = err.message || 'Transaction details could not be loaded.';
      errorBox.hidden = false;
    } finally {
      loading.hidden = true;
    }
  });
})();
