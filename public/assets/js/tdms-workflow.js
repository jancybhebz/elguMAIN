(() => {
  'use strict';

  const form = document.getElementById('workflowForm');
  if (!form) return;

  const list = document.getElementById('workflowSteps');
  const template = document.getElementById('workflowStepTemplate');
  const addButtons = [document.getElementById('addWorkflowStep'), document.getElementById('addWorkflowStepBottom')];
  const count = document.getElementById('workflowStepCount');
  const saveState = document.getElementById('workflowSaveState');
  const previewRequestType = document.getElementById('workflowPreviewRequestType');
  const previewDocumentType = document.getElementById('workflowPreviewDocumentType');
  const previewList = document.getElementById('workflowPreviewList');
  const previewCount = document.getElementById('workflowPreviewCount');
  const previewEmpty = document.getElementById('workflowPreviewEmpty');
  const limit = Number.parseInt(form.dataset.stepLimit || '30', 10);
  let dirty = false;

  if (!list || !template || !count || !saveState || !previewRequestType || !previewDocumentType || !previewList || !previewCount || !previewEmpty) return;

  const rows = () => Array.from(list.querySelectorAll('[data-workflow-step]'));
  const field = (row, name) => row.querySelector(`[data-field="${name}"]`);
  const fieldNames = ['name', 'office', 'role', 'requestType', 'documentType', 'allowApprove', 'allowReject'];

  function markDirty() {
    dirty = true;
    saveState.textContent = 'Unsaved changes';
  }

  function hasDecision(row) {
    return field(row, 'allowApprove').checked || field(row, 'allowReject').checked;
  }

  function syncRows() {
    const currentRows = rows();
    const empty = document.getElementById('workflowEmptyState');
    if (empty) empty.hidden = currentRows.length > 0;

    currentRows.forEach((row, index) => {
      const number = index + 1;
      row.querySelector('[data-step-number]').textContent = String(number);
      row.querySelector('[data-step-label]').textContent = String(number);
      fieldNames.forEach((name) => {
        const input = field(row, name);
        input.id = `workflow-step-${number}-${name}`;
        row.querySelector(`[data-label-for="${name}"]`).htmlFor = input.id;
      });
      row.querySelector('[data-action-value="allowApprove"]').value = field(row, 'allowApprove').checked ? '1' : '0';
      row.querySelector('[data-action-value="allowReject"]').value = field(row, 'allowReject').checked ? '1' : '0';
      const up = row.querySelector('.workflow-move-up');
      const down = row.querySelector('.workflow-move-down');
      const remove = row.querySelector('.workflow-remove');
      up.disabled = index === 0;
      down.disabled = index === currentRows.length - 1;
      up.setAttribute('aria-label', `Move step ${number} up`);
      down.setAttribute('aria-label', `Move step ${number} down`);
      remove.setAttribute('aria-label', `Remove step ${number}`);
    });

    count.textContent = `${currentRows.length} of ${limit} steps`;
    addButtons.filter(Boolean).forEach((button) => { button.disabled = currentRows.length >= limit; });
    updatePreview();
  }

  function updatePreview() {
    const requestedType = previewRequestType.value === '__unlinked__' ? '' : previewRequestType.value;
    const documentType = previewDocumentType.value;
    const matchingRows = documentType ? rows().filter((row) => {
      const stepRequestType = field(row, 'requestType').value;
      const stepDocumentType = field(row, 'documentType').value;
      const requestMatches = stepRequestType === '' || stepRequestType === requestedType;
      const documentMatches = stepDocumentType === '' || stepDocumentType === documentType;
      return requestMatches && documentMatches;
    }) : [];

    previewList.replaceChildren();
    matchingRows.forEach((row) => {
      const item = document.createElement('li');
      item.className = 'tdms-workflow-preview__item';
      const index = document.createElement('span');
      index.className = 'tdms-workflow-preview__index';
      index.setAttribute('aria-hidden', 'true');
      index.textContent = String(previewList.children.length + 1);
      const detail = document.createElement('div');
      const name = document.createElement('div');
      name.className = 'tdms-workflow-preview__name';
      name.textContent = field(row, 'name').value.trim() || 'Unnamed step';
      const assignment = document.createElement('div');
      assignment.className = 'tdms-workflow-preview__assignment';
      const office = field(row, 'office').selectedOptions[0]?.textContent.trim() || 'Any office';
      const role = field(row, 'role').selectedOptions[0]?.textContent.trim() || 'Any role';
      const request = field(row, 'requestType').selectedOptions[0]?.textContent.trim() || 'Any request type';
      const documentLabel = field(row, 'documentType').selectedOptions[0]?.textContent.trim() || 'Any document type';
      const actions = [field(row, 'allowApprove').checked ? 'Approve' : null, field(row, 'allowReject').checked ? 'Reject' : null].filter(Boolean).join(', ');
      assignment.textContent = `${office} · ${role} · ${request} · ${documentLabel} · Actions: ${actions || 'None'}`;
      detail.append(name, assignment);
      item.append(index, detail);
      previewList.append(item);
    });

    previewCount.textContent = `${matchingRows.length} ${matchingRows.length === 1 ? 'step' : 'steps'}`;
    previewEmpty.hidden = matchingRows.length > 0;
    if (!documentType) previewEmpty.textContent = 'Select a document type to preview its route.';
    else previewEmpty.textContent = 'No steps apply to this transaction and document type.';
  }

  function addStep() {
    if (rows().length >= limit) return;
    const fragment = template.content.cloneNode(true);
    const row = fragment.querySelector('[data-workflow-step]');
    list.append(fragment);
    markDirty();
    syncRows();
    field(row, 'name').focus();
  }

  addButtons.filter(Boolean).forEach((button) => button.addEventListener('click', addStep));
  list.addEventListener('click', (event) => {
    const button = event.target.closest('button');
    if (!button) return;
    const row = button.closest('[data-workflow-step]');
    if (!row) return;

    if (button.matches('.workflow-remove')) row.remove();
    else if (button.matches('.workflow-move-up') && row.previousElementSibling?.matches('[data-workflow-step]')) list.insertBefore(row, row.previousElementSibling);
    else if (button.matches('.workflow-move-down') && row.nextElementSibling?.matches('[data-workflow-step]')) list.insertBefore(row.nextElementSibling, row);
    else return;

    markDirty();
    syncRows();
  });

  form.addEventListener('input', (event) => {
    if (event.target.matches('[data-field]')) { markDirty(); updatePreview(); }
  });
  form.addEventListener('change', (event) => {
    const row = event.target.closest('[data-workflow-step]');
    if (row && ['allowApprove', 'allowReject'].includes(event.target.dataset.field) && !hasDecision(row)) {
      event.target.checked = true;
      saveState.textContent = 'Each step must allow Approve, Reject, or both.';
      updatePreview();
      return;
    }
    if (event.target.matches('[data-field]')) { markDirty(); syncRows(); }
  });
  previewRequestType.addEventListener('change', updatePreview);
  previewDocumentType.addEventListener('change', updatePreview);
  form.addEventListener('submit', (event) => {
    const invalidRow = rows().find((row) => !hasDecision(row));
    if (invalidRow) {
      event.preventDefault();
      saveState.textContent = 'Each step must allow Approve, Reject, or both.';
      field(invalidRow, 'allowApprove').focus();
      return;
    }
    dirty = false;
  });
  window.addEventListener('beforeunload', (event) => {
    if (!dirty) return;
    event.preventDefault();
    event.returnValue = '';
  });

  syncRows();
})();
