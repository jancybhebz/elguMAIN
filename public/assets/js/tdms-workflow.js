(() => {
  'use strict';

  const form = document.getElementById('workflowForm');
  if (!form) return;

  const list = document.getElementById('workflowSteps');
  const template = document.getElementById('workflowStepTemplate');
  const addButtons = [document.getElementById('addWorkflowStep'), document.getElementById('addWorkflowStepBottom')];
  const count = document.getElementById('workflowStepCount');
  const saveState = document.getElementById('workflowSaveState');
  const previewType = document.getElementById('workflowPreviewType');
  const previewList = document.getElementById('workflowPreviewList');
  const previewCount = document.getElementById('workflowPreviewCount');
  const previewEmpty = document.getElementById('workflowPreviewEmpty');
  const knownDocumentTypes = Array.from(previewType.options).slice(1).map((option) => option.value);
  const limit = Number.parseInt(form.dataset.stepLimit || '30', 10);
  let dirty = false;

  const rows = () => Array.from(list.querySelectorAll('[data-workflow-step]'));
  const field = (row, name) => row.querySelector(`[data-field="${name}"]`);

  function markDirty() {
    dirty = true;
    saveState.textContent = 'Unsaved changes';
  }

  function syncRows() {
    const currentRows = rows();
    const empty = document.getElementById('workflowEmptyState');
    if (empty) empty.hidden = currentRows.length > 0;

    currentRows.forEach((row, index) => {
      const number = index + 1;
      row.querySelector('[data-step-number]').textContent = String(number);
      row.querySelector('[data-step-label]').textContent = String(number);
      row.querySelector('[data-label-for="name"]').htmlFor = `workflow-step-${number}-name`;
      row.querySelector('[data-label-for="office"]').htmlFor = `workflow-step-${number}-office`;
      row.querySelector('[data-label-for="role"]').htmlFor = `workflow-step-${number}-role`;
      row.querySelector('[data-label-for="type"]').htmlFor = `workflow-step-${number}-type`;
      ['name', 'office', 'role', 'type'].forEach((name) => {
        field(row, name).id = `workflow-step-${number}-${name}`;
      });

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
    addButtons.forEach((button) => { button.disabled = currentRows.length >= limit; });
    updatePreview();
  }

  function updatePreview() {
    const selectedType = previewType.value;
    const configuredTypes = rows().map((row) => field(row, 'type').value.trim()).filter(Boolean);
    const availableTypes = Array.from(new Set([...knownDocumentTypes, ...configuredTypes]))
      .sort((first, second) => first.localeCompare(second, undefined, { numeric: true, sensitivity: 'base' }));
    previewType.replaceChildren(new Option('Shared steps only', ''));
    availableTypes.forEach((type) => previewType.add(new Option(type, type)));
    previewType.value = availableTypes.includes(selectedType) ? selectedType : '';
    const requestedType = previewType.value;
    const matchingRows = rows().filter((row) => {
      const type = field(row, 'type').value.trim();
      return requestedType === '' ? type === '' : type === '' || type === requestedType;
    });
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
      assignment.textContent = `${office} · ${role}`;

      detail.append(name, assignment);
      item.append(index, detail);
      previewList.append(item);
    });

    previewCount.textContent = `${matchingRows.length} ${matchingRows.length === 1 ? 'step' : 'steps'}`;
    previewEmpty.hidden = matchingRows.length > 0;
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

  addButtons.forEach((button) => button.addEventListener('click', addStep));
  list.addEventListener('click', (event) => {
    const button = event.target.closest('button');
    if (!button) return;
    const row = button.closest('[data-workflow-step]');
    if (!row) return;

    if (button.matches('.workflow-remove')) {
      row.remove();
    } else if (button.matches('.workflow-move-up') && row.previousElementSibling?.matches('[data-workflow-step]')) {
      list.insertBefore(row, row.previousElementSibling);
    } else if (button.matches('.workflow-move-down') && row.nextElementSibling?.matches('[data-workflow-step]')) {
      list.insertBefore(row.nextElementSibling, row);
    } else {
      return;
    }

    markDirty();
    syncRows();
  });

  form.addEventListener('input', (event) => {
    if (event.target.matches('[data-field]')) {
      markDirty();
      updatePreview();
    }
  });
  form.addEventListener('change', (event) => {
    if (event.target.matches('[data-field]')) {
      markDirty();
      updatePreview();
    }
  });
  previewType.addEventListener('change', updatePreview);
  form.addEventListener('submit', () => { dirty = false; });
  window.addEventListener('beforeunload', (event) => {
    if (!dirty) return;
    event.preventDefault();
    event.returnValue = '';
  });

  syncRows();
})();
