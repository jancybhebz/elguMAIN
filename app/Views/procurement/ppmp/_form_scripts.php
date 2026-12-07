<script <?= csp_script_nonce() ?>>
(function () {
    let activeRow = null;
    let submodalsBound = false;
    let parentModalToRestore = null;

    function formatPeso(val) {
        return '\u20B1' + Number(val || 0).toLocaleString('en-PH', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
    }

    function applyScopingToRow(row, id, label) {
        if (!row) return;
        const idInput = row.querySelector('.scoping-id-input');
        const docsInput = row.querySelector('.supporting-docs-input');
        const labelElement = row.querySelector('.scoping-label');
        if (idInput) idInput.value = id;
        if (docsInput) docsInput.value = label;
        if (labelElement) labelElement.textContent = label;
    }

    function closeScopingModal() {
        const modalEl = document.getElementById('attachMarketScopingModal');
        const modal = modalEl ? bootstrap.Modal.getInstance(modalEl) : null;
        if (modal) modal.hide();
    }

    function openScopingModal() {
        const modalEl = document.getElementById('attachMarketScopingModal');
        if (!modalEl) return;

        const parentModal = activeRow ? activeRow.closest('.modal.show') : null;
        if (parentModal && parentModal !== modalEl && !parentModalToRestore) {
            parentModalToRestore = parentModal;
            parentModal.addEventListener('hidden.bs.modal', function showScopingAfterParentCloses() {
                if (!parentModalToRestore) return;
                (bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl)).show();
            }, { once: true });
            const parentInstance = bootstrap.Modal.getInstance(parentModal);
            if (parentInstance) {
                parentInstance.hide();
                return;
            }
            parentModalToRestore = null;
        }

        (bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl)).show();
    }

    function ensureSelectOption(selectEl, value) {
        if (!selectEl || !value) return;
        const exists = Array.from(selectEl.options).some(function (opt) { return opt.value === value; });
        if (!exists) {
            const opt = document.createElement('option');
            opt.value = value;
            opt.textContent = value;
            selectEl.appendChild(opt);
        }
        selectEl.value = value;
    }

    function bindSubmodalsOnce() {
        if (submodalsBound) return;
        submodalsBound = true;

        const modalEl = document.getElementById('attachMarketScopingModal');
        const modalAlert = document.getElementById('scopingModalAlert');
        const createForm = document.getElementById('createMarketScopingForm');
        const existingList = document.getElementById('existingScopingList');

        if (modalEl) {
            modalEl.addEventListener('hidden.bs.modal', function () {
                const parentModal = parentModalToRestore;
                parentModalToRestore = null;
                if (parentModal) {
                    (bootstrap.Modal.getInstance(parentModal) || new bootstrap.Modal(parentModal)).show();
                }
            });
        }

        if (existingList) {
            existingList.addEventListener('click', function (e) {
                const btn = e.target.closest('.select-existing-scoping');
                if (!btn) return;
                applyScopingToRow(activeRow, btn.getAttribute('data-id'), btn.getAttribute('data-label'));
                closeScopingModal();
            });
        }

        if (createForm) {
            createForm.addEventListener('submit', function (e) {
                e.preventDefault();
                modalAlert.classList.add('d-none');
                const btn = document.getElementById('saveMarketScopingBtn');
                btn.disabled = true;

                const formData = new FormData(createForm);
                const mainCsrf = document.querySelector('#ppmpForm input[name="<?= csrf_token(); ?>"]');
                if (mainCsrf) {
                    formData.append(mainCsrf.name, mainCsrf.value);
                }

                fetch('<?= base_url('procurement/ppmp/market-scoping/create'); ?>', {
                    method: 'POST',
                    body: formData,
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                })
                .then(function (res) { return res.json(); })
                .then(function (json) {
                    if (json.csrf_token && json.csrf_hash) {
                        document.querySelectorAll('input[name="' + json.csrf_token + '"]').forEach(function (el) {
                            el.value = json.csrf_hash;
                        });
                    }
                    if (!json.success) {
                        modalAlert.textContent = json.message || 'Failed to save Market Scoping item.';
                        modalAlert.classList.remove('d-none');
                        return;
                    }
                    applyScopingToRow(activeRow, json.data.id, json.data.label);
                    const itemBtn = document.createElement('button');
                    itemBtn.type = 'button';
                    itemBtn.className = 'list-group-item list-group-item-action select-existing-scoping';
                    itemBtn.setAttribute('data-id', json.data.id);
                    itemBtn.setAttribute('data-label', json.data.label);
                    itemBtn.innerHTML = '<div class="fw-semibold"></div><div class="small text-muted"></div>';
                    itemBtn.querySelector('.fw-semibold').textContent = json.data.scoping_code + ' \u2022 ' + json.data.doc_type;
                    itemBtn.querySelector('.small').textContent = json.data.scoping_title;
                    existingList.prepend(itemBtn);

                    createForm.reset();
                    closeScopingModal();
                })
                .catch(function () {
                    modalAlert.textContent = 'Network or server error while saving Market Scoping item.';
                    modalAlert.classList.remove('d-none');
                })
                .finally(function () {
                    btn.disabled = false;
                });
            });
        }

        // Import Items from Excel Modal Logic
        const importForm = document.getElementById('importExcelUploadForm');
        const importAlert = document.getElementById('importExcelAlert');
        const sheetSelect = document.getElementById('import_sheet_index');
        const previewSection = document.getElementById('importPreviewSection');
        const previewBody = document.getElementById('importPreviewBody');
        const metaSummary = document.getElementById('importMetaSummary');
        const selectionSummary = document.getElementById('importSelectionSummary');
        const confirmImportBtn = document.getElementById('confirmImportItemsBtn');
        const selectAllChk = document.getElementById('importSelectAll');
        let parsedImportData = null;

        function updateImportSelectionSummary() {
            if (!parsedImportData) return;
            let count = 0;
            let sum = 0;
            previewBody.querySelectorAll('.import-row-chk:checked').forEach(function (chk) {
                const idx = parseInt(chk.value, 10);
                const item = parsedImportData.items[idx];
                if (item) {
                    count++;
                    sum += Number(item.estimated_budget || 0);
                }
            });
            selectionSummary.textContent = count + ' item(s) selected — Total: ' + formatPeso(sum);
            confirmImportBtn.classList.toggle('d-none', count === 0);
        }

        function runExcelParse(useSelectedSheet) {
            importAlert.classList.add('d-none');
            const fileInput = document.getElementById('import_excel_file');
            if (!fileInput.files || !fileInput.files.length) {
                importAlert.textContent = 'Please select an Excel or CSV file first.';
                importAlert.classList.remove('d-none');
                return;
            }

            const parseBtn = document.getElementById('parseExcelBtn');
            parseBtn.disabled = true;

            const formData = new FormData(importForm);
            if (!useSelectedSheet) {
                formData.set('sheet_index', '');
            }
            const fyEl = document.getElementById('fiscal_year');
            formData.append('fiscal_year', fyEl ? fyEl.value : '');
            const mainCsrf = document.querySelector('#ppmpForm input[name="<?= csrf_token(); ?>"]');
            if (mainCsrf) {
                formData.append(mainCsrf.name, mainCsrf.value);
            }

            fetch('<?= base_url('procurement/ppmp/import-preview'); ?>', {
                method: 'POST',
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(function (res) { return res.json(); })
            .then(function (json) {
                if (json.csrf_token && json.csrf_hash) {
                    document.querySelectorAll('input[name="' + json.csrf_token + '"]').forEach(function (el) {
                        el.value = json.csrf_hash;
                    });
                }
                if (!json.success) {
                    importAlert.textContent = json.message || 'Failed to parse Excel file.';
                    importAlert.classList.remove('d-none');
                    return;
                }

                parsedImportData = json.data;
                sheetSelect.innerHTML = '';
                (parsedImportData.sheets || []).forEach(function (s) {
                    const opt = document.createElement('option');
                    opt.value = s.index;
                    opt.textContent = s.title + (s.score > 50 ? ' (NGPA 12-Col)' : '');
                    if (s.index === parsedImportData.selected_sheet) opt.selected = true;
                    sheetSelect.appendChild(opt);
                });
                sheetSelect.disabled = false;

                const meta = parsedImportData.metadata || {};
                metaSummary.textContent = 'Detected FY: ' + (meta.fiscal_year || '—')
                    + ' | Unit: ' + (meta.end_user_unit || '—')
                    + ' | Prepared By: ' + (meta.prepared_by_name || '—');

                previewBody.innerHTML = '';
                if (!parsedImportData.items || !parsedImportData.items.length) {
                    previewBody.innerHTML = '<tr><td colspan="8" class="text-center text-muted py-3">No 12-column PPMP line items found on this worksheet. Try switching worksheets above.</td></tr>';
                } else {
                    parsedImportData.items.forEach(function (item, idx) {
                        const tr = document.createElement('tr');
                        tr.innerHTML = '<td class="text-center"><input type="checkbox" class="import-row-chk" value="' + idx + '" checked></td>'
                            + '<td class="small"></td><td class="small"></td><td class="small"></td><td class="small"></td><td class="small"></td><td class="small"></td><td class="small text-end fw-semibold"></td>';
                        const cells = tr.querySelectorAll('td');
                        cells[1].textContent = item.project_description;
                        cells[2].textContent = item.project_type;
                        cells[3].textContent = item.quantity_size;
                        cells[4].textContent = item.procurement_mode;
                        cells[5].textContent = item.start_procurement + ' \u2192 ' + item.end_procurement + ' (' + item.delivery_period + ')';
                        cells[6].textContent = item.source_of_funds;
                        cells[7].textContent = formatPeso(item.estimated_budget);
                        previewBody.appendChild(tr);
                    });
                }

                selectAllChk.checked = true;
                previewSection.classList.remove('d-none');
                updateImportSelectionSummary();
            })
            .catch(function () {
                importAlert.textContent = 'Network or server error while parsing Excel file.';
                importAlert.classList.remove('d-none');
            })
            .finally(function () {
                parseBtn.disabled = false;
            });
        }

        if (importForm) {
            importForm.addEventListener('submit', function (e) {
                e.preventDefault();
                runExcelParse(false);
            });
            sheetSelect.addEventListener('change', function () {
                if (parsedImportData) runExcelParse(true);
            });
            selectAllChk.addEventListener('change', function () {
                previewBody.querySelectorAll('.import-row-chk').forEach(function (chk) {
                    chk.checked = selectAllChk.checked;
                });
                updateImportSelectionSummary();
            });
            previewBody.addEventListener('change', function (e) {
                if (e.target.classList.contains('import-row-chk')) {
                    updateImportSelectionSummary();
                }
            });
            confirmImportBtn.addEventListener('click', function () {
                const tbody = document.getElementById('ppmpItemsBody');
                if (!parsedImportData || !tbody) return;
                const selectedItems = [];
                previewBody.querySelectorAll('.import-row-chk:checked').forEach(function (chk) {
                    const item = parsedImportData.items[parseInt(chk.value, 10)];
                    if (item) selectedItems.push(item);
                });
                if (!selectedItems.length) return;

                const templateRow = tbody.querySelector('.ppmp-item-row').cloneNode(true);
                if (document.getElementById('importInsertMode').value === 'replace') {
                    tbody.innerHTML = '';
                }

                selectedItems.forEach(function (item) {
                    const row = templateRow.cloneNode(true);
                    row.querySelector('textarea[name*="[project_description]"]').value = item.project_description || '';
                    ensureSelectOption(row.querySelector('select[name*="[project_type]"]'), item.project_type || 'Goods');
                    row.querySelector('textarea[name*="[quantity_size]"]').value = item.quantity_size || '';
                    ensureSelectOption(row.querySelector('select[name*="[procurement_mode]"]'), item.procurement_mode || 'Competitive Bidding');
                    row.querySelector('input[name*="[pre_proc_conference]"]').checked = !!item.pre_proc_conference;
                    row.querySelector('input[name*="[start_procurement]"]').value = item.start_procurement || '';
                    row.querySelector('input[name*="[end_procurement]"]').value = item.end_procurement || '';
                    row.querySelector('input[name*="[delivery_period]"]').value = item.delivery_period || '';
                    ensureSelectOption(row.querySelector('select[name*="[source_of_funds]"]'), item.source_of_funds || 'General Fund');
                    row.querySelector('.budget-input').value = Number(item.estimated_budget || 0).toFixed(2);
                    row.querySelector('.scoping-id-input').value = '';
                    row.querySelector('.supporting-docs-input').value = item.supporting_docs || '';
                    row.querySelector('.scoping-label').textContent = item.supporting_docs || 'No Market Scoping attached';
                    row.querySelector('input[name*="[remarks]"]').value = item.remarks || '';
                    tbody.appendChild(row);
                });

                if (document.getElementById('importApplyMeta').checked && parsedImportData.metadata) {
                    const meta = parsedImportData.metadata;
                    const fyEl = document.getElementById('fiscal_year');
                    const prepEl = document.getElementById('prepared_by_name');
                    if (meta.fiscal_year && fyEl) fyEl.value = meta.fiscal_year;
                    if (meta.prepared_by_name && prepEl && !prepEl.value.trim()) prepEl.value = meta.prepared_by_name;
                }

                if (typeof window._ppmpReindexAndRecalc === 'function') {
                    window._ppmpReindexAndRecalc();
                }
                bootstrap.Modal.getInstance(document.getElementById('importExcelItemsModal')).hide();
            });
        }
    }

    window.initPpmpItemSearch = function (container) {
        const root = container || document;
        const searchInput = root.querySelector('.ppmp-item-search');
        const itemsBody = root.querySelector('#ppmpItemsBody');
        const viewTable = root.querySelector('.ppmp-view-items-table tbody');
        const badge = root.querySelector('.ppmp-item-count-badge');
        const itemRoot = itemsBody || viewTable;
        if (!searchInput || !itemRoot) return;

        function getRows() {
            return itemsBody
                ? Array.from(itemsBody.querySelectorAll('.ppmp-item-row'))
                : Array.from(viewTable.querySelectorAll('tr'));
        }

        function applyFilter() {
            const q = (searchInput.value || '').trim().toLowerCase();
            const rows = getRows();
            let visible = 0;
            rows.forEach(function (row) {
                if (!q) {
                    row.classList.remove('d-none');
                    visible++;
                    return;
                }
                let text = (row.textContent || '').toLowerCase();
                row.querySelectorAll('input, textarea, select').forEach(function (el) {
                    if (el.type !== 'hidden' && el.type !== 'checkbox') {
                        text += ' ' + (el.value || '').toLowerCase();
                    }
                });
                const match = text.indexOf(q) !== -1;
                row.classList.toggle('d-none', !match);
                if (match) visible++;
            });
            if (badge) {
                badge.textContent = q ? (visible + ' / ' + rows.length) : String(rows.length);
            }
        }

        searchInput.addEventListener('input', applyFilter);
        window._ppmpRefreshItemSearch = applyFilter;
    };

    window.initPpmpForm = function () {
        bindSubmodalsOnce();

        const form = document.getElementById('ppmpForm');
        const tbody = document.getElementById('ppmpItemsBody');
        const addBtn = document.getElementById('addItemRowBtn');
        const totalEl = document.getElementById('ppmpGrandTotal');
        if (!form || !tbody || !addBtn || !totalEl) return;

        window.initPpmpItemSearch(form);

        // Sync sub-modal hidden metadata with current form
        const ppmpId = form.getAttribute('data-ppmp-id') || '0';
        const fiscalYear = form.getAttribute('data-fiscal-year') || '';
        const suggestedCode = form.getAttribute('data-suggested-code') || '';
        const msPpmpId = document.getElementById('ms_ppmp_id');
        const msFy = document.getElementById('ms_fiscal_year');
        const msCode = document.getElementById('ms_code');
        if (msPpmpId) msPpmpId.value = ppmpId;
        if (msFy && fiscalYear) msFy.value = fiscalYear;
        if (msCode && suggestedCode) msCode.value = suggestedCode;
        if (fiscalYear) {
            const ds = document.getElementById('import_def_start');
            const de = document.getElementById('import_def_end');
            const dd = document.getElementById('import_def_delivery');
            if (ds) ds.value = '01/' + fiscalYear;
            if (de) de.value = '03/' + fiscalYear;
            if (dd) dd.value = '04/' + fiscalYear;
        }

        function recalcTotal() {
            let sum = 0;
            tbody.querySelectorAll('.budget-input').forEach(function (inp) {
                const v = parseFloat(inp.value);
                if (!isNaN(v)) sum += v;
            });
            totalEl.textContent = formatPeso(sum);
        }

        function reindexRows() {
            tbody.querySelectorAll('.ppmp-item-row').forEach(function (row, idx) {
                const badgeEl = row.querySelector('.ppmp-item-number');
                if (badgeEl) {
                    badgeEl.textContent = 'Item #' + (idx + 1);
                }
                row.querySelectorAll('[name]').forEach(function (el) {
                    el.name = el.name.replace(/items\[\d+\]/, 'items[' + idx + ']');
                });
            });
        }

        window._ppmpReindexAndRecalc = function () {
            reindexRows();
            recalcTotal();
            if (typeof window._ppmpRefreshItemSearch === 'function') {
                window._ppmpRefreshItemSearch();
            }
        };

        addBtn.addEventListener('click', function () {
            const firstRow = tbody.querySelector('.ppmp-item-row');
            if (!firstRow) return;
            const clone = firstRow.cloneNode(true);
            clone.classList.remove('d-none');
            clone.querySelectorAll('input[type="text"], textarea').forEach(function (el) {
                if (!el.name.includes('start_procurement') && !el.name.includes('end_procurement') && !el.name.includes('delivery_period')) {
                    el.value = '';
                }
            });
            clone.querySelectorAll('.scoping-id-input, .supporting-docs-input').forEach(function (el) { el.value = ''; });
            clone.querySelectorAll('.scoping-label').forEach(function (el) { el.textContent = 'No Market Scoping attached'; });
            clone.querySelectorAll('.budget-input').forEach(function (el) { el.value = '0.00'; });
            clone.querySelectorAll('input[type="checkbox"]').forEach(function (el) { el.checked = false; });
            tbody.appendChild(clone);
            window._ppmpReindexAndRecalc();
        });

        tbody.addEventListener('click', function (e) {
            const dupBtn = e.target.closest('.duplicate-row-btn');
            if (dupBtn) {
                const sourceRow = dupBtn.closest('.ppmp-item-row');
                if (!sourceRow) return;
                const clone = sourceRow.cloneNode(true);
                const srcSelects = sourceRow.querySelectorAll('select');
                const dstSelects = clone.querySelectorAll('select');
                srcSelects.forEach(function (sel, i) {
                    if (dstSelects[i]) dstSelects[i].value = sel.value;
                });
                sourceRow.insertAdjacentElement('afterend', clone);
                window._ppmpReindexAndRecalc();
                return;
            }
            const removeBtn = e.target.closest('.remove-row-btn');
            if (removeBtn) {
                if (tbody.querySelectorAll('.ppmp-item-row').length <= 1) {
                    alert('At least one line item is required.');
                    return;
                }
                removeBtn.closest('.ppmp-item-row').remove();
                window._ppmpReindexAndRecalc();
                return;
            }
            if (e.target.classList.contains('attach-scoping-btn')) {
                activeRow = e.target.closest('.ppmp-item-row');
                const modalAlert = document.getElementById('scopingModalAlert');
                if (modalAlert) modalAlert.classList.add('d-none');
                const descInput = activeRow.querySelector('textarea[name*="[project_description]"]');
                const titleInput = document.getElementById('ms_title');
                if (descInput && titleInput && !titleInput.value.trim()) {
                    titleInput.value = descInput.value.trim().slice(0, 180);
                }
                openScopingModal();
            }
        });

        tbody.addEventListener('input', function (e) {
            if (e.target.classList.contains('budget-input')) {
                recalcTotal();
            }
        });

        recalcTotal();
    };
})();
</script>
