<?php
$ppmp               = is_array($ppmp ?? null) ? $ppmp : [];
$supportingDocTypes = is_array($supportingDocTypes ?? null) ? $supportingDocTypes : ['Market Scoping Checklist'];
$existingScopings   = is_array($existingScopings ?? null) ? $existingScopings : [];
$suggestedCode      = (string) ($suggestedCode ?? ('MS-' . date('Y') . '-001'));
?>
<!-- Attach / Create Market Scoping Modal (Col 11) -->
<div class="modal fade ppmp-submodal" id="attachMarketScopingModal" tabindex="-1" aria-labelledby="attachMarketScopingLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="attachMarketScopingLabel">Attach Market Scoping (Col 11: Supporting Docs)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <ul class="nav nav-tabs mb-3" role="tablist">
                    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#scopingCreateTab" type="button" role="tab">Create New Market Scoping Item</button></li>
                    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#scopingSelectTab" type="button" role="tab">Select Existing</button></li>
                </ul>

                <div class="tab-content">
                    <div class="tab-pane fade show active" id="scopingCreateTab" role="tabpanel">
                        <div id="scopingModalAlert" class="alert alert-danger d-none"></div>
                        <form id="createMarketScopingForm" enctype="multipart/form-data">
                            <input type="hidden" name="ppmp_id" id="ms_ppmp_id" value="<?= (int) ($ppmp['id'] ?? 0); ?>">
                            <input type="hidden" name="fiscal_year" id="ms_fiscal_year" value="<?= esc((string) ($ppmp['fiscal_year'] ?? date('Y')), 'attr'); ?>">
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <label class="form-label" for="ms_code">Scoping Code <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="ms_code" name="scoping_code" value="<?= esc($suggestedCode, 'attr'); ?>" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="ms_date">Scoping Date <span class="text-danger">*</span></label>
                                    <input type="date" class="form-control" id="ms_date" name="scoping_date" value="<?= date('Y-m-d'); ?>" required>
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="ms_doc_type">Supporting Doc Type <span class="text-danger">*</span></label>
                                    <select class="form-select" id="ms_doc_type" name="doc_type" required>
                                        <?php foreach ($supportingDocTypes as $sdt): ?>
                                            <option value="<?= esc($sdt, 'attr'); ?>"><?= esc($sdt); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                </div>
                                <div class="col-md-8">
                                    <label class="form-label" for="ms_title">Market Scoping Title / Project Item <span class="text-danger">*</span></label>
                                    <input type="text" class="form-control" id="ms_title" name="scoping_title" required placeholder="e.g. Price Canvass for Office Supplies">
                                </div>
                                <div class="col-md-4">
                                    <label class="form-label" for="ms_price">Est. Market Price (PhP)</label>
                                    <input type="number" step="0.01" min="0" class="form-control text-end" id="ms_price" name="estimated_market_price" placeholder="0.00">
                                </div>
                                <div class="col-12">
                                    <label class="form-label" for="ms_suppliers">Suppliers Consulted / Market Survey Notes</label>
                                    <textarea class="form-control" id="ms_suppliers" name="suppliers_consulted" rows="2" placeholder="List prospective suppliers, PhilGEPS references, or canvassed unit prices"></textarea>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="ms_file">Attachment (PDF/JPG/PNG)</label>
                                    <input type="file" class="form-control" id="ms_file" name="attachment_file" accept=".pdf,.jpg,.jpeg,.png">
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label" for="ms_notes">Additional Notes</label>
                                    <input type="text" class="form-control" id="ms_notes" name="notes">
                                </div>
                            </div>
                            <div class="mt-3 text-end">
                                <button type="submit" class="btn btn-primary" id="saveMarketScopingBtn">Create &amp; Attach to Line Item</button>
                            </div>
                        </form>
                    </div>

                    <div class="tab-pane fade" id="scopingSelectTab" role="tabpanel">
                        <div class="list-group" id="existingScopingList">
                            <?php if ($existingScopings === []): ?>
                                <div class="text-muted small py-3 text-center">No existing Market Scoping items yet. Create one in the first tab.</div>
                            <?php endif; ?>
                            <?php foreach ($existingScopings as $sc): ?>
                                <?php $lbl = $sc['scoping_code'] . ' — ' . $sc['doc_type'] . ' (' . $sc['scoping_title'] . ')'; ?>
                                <button type="button" class="list-group-item list-group-item-action select-existing-scoping text-break"
                                    data-id="<?= (int) $sc['id']; ?>"
                                    data-label="<?= esc(mb_substr($lbl, 0, 255), 'attr'); ?>">
                                    <div class="fw-semibold"><?= esc($sc['scoping_code']); ?> &bull; <?= esc($sc['doc_type']); ?></div>
                                    <div class="small text-muted"><?= esc($sc['scoping_title']); ?> (<?= esc($sc['scoping_date']); ?>)</div>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Import Items from Excel Modal -->
<div class="modal fade ppmp-submodal" id="importExcelItemsModal" tabindex="-1" aria-labelledby="importExcelItemsLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable modal-fullscreen-md-down">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="importExcelItemsLabel">Import 12-Column NGPA PPMP Items from Excel</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="importExcelAlert" class="alert alert-danger d-none"></div>

                <form id="importExcelUploadForm" enctype="multipart/form-data" class="row g-2 align-items-end mb-3">
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="import_excel_file">Excel / CSV File (.xlsx, .xls, .csv) <span class="text-danger">*</span></label>
                        <input type="file" class="form-control form-control-sm" id="import_excel_file" name="excel_file" accept=".xlsx,.xls,.csv" required>
                    </div>
                    <div class="col-12 col-md-6">
                        <label class="form-label" for="import_sheet_index">Worksheet</label>
                        <select class="form-select form-select-sm" id="import_sheet_index" name="sheet_index" disabled>
                            <option value="">Auto-detect</option>
                        </select>
                    </div>
                    <div class="col-4 col-md-3">
                        <label class="form-label" for="import_def_start">Start</label>
                        <input type="text" class="form-control form-control-sm" id="import_def_start" name="default_start" value="01/<?= esc((string) ($ppmp['fiscal_year'] ?? date('Y')), 'attr'); ?>" placeholder="MM/YYYY">
                    </div>
                    <div class="col-4 col-md-3">
                        <label class="form-label" for="import_def_end">End</label>
                        <input type="text" class="form-control form-control-sm" id="import_def_end" name="default_end" value="03/<?= esc((string) ($ppmp['fiscal_year'] ?? date('Y')), 'attr'); ?>" placeholder="MM/YYYY">
                    </div>
                    <div class="col-4 col-md-3">
                        <label class="form-label" for="import_def_delivery">Delivery</label>
                        <input type="text" class="form-control form-control-sm" id="import_def_delivery" name="default_delivery" value="04/<?= esc((string) ($ppmp['fiscal_year'] ?? date('Y')), 'attr'); ?>" placeholder="MM/YYYY">
                    </div>
                    <div class="col-12 col-md-3 d-flex gap-2">
                        <button type="submit" class="btn btn-sm btn-primary w-100" id="parseExcelBtn">Parse &amp; Map Columns</button>
                    </div>
                </form>

                <div id="importPreviewSection" class="d-none">
                    <div class="alert alert-info py-2 d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                        <div class="small" id="importMetaSummary"></div>
                        <div class="d-flex align-items-center gap-3">
                            <div class="form-check form-check-inline mb-0 small">
                                <input class="form-check-input" type="checkbox" id="importApplyMeta" checked>
                                <label class="form-check-label" for="importApplyMeta">Fill empty header fields</label>
                            </div>
                            <select class="form-select form-select-sm w-auto" id="importInsertMode">
                                <option value="replace">Replace current rows</option>
                                <option value="append">Append to current rows</option>
                            </select>
                        </div>
                    </div>

                    <div class="table-responsive" style="max-height: 360px; overflow-y: auto;">
                        <table class="table table-bordered table-sm align-middle mb-0 ppmp-import-preview-table">
                            <thead class="table-light sticky-top">
                                <tr>
                                    <th class="text-center" style="width: 4%;"><input type="checkbox" id="importSelectAll" checked></th>
                                    <th style="width: 22%;">1. Description</th>
                                    <th style="width: 10%;">2. Type</th>
                                    <th style="width: 12%;">3. Qty &amp; Size</th>
                                    <th style="width: 12%;">4. Mode</th>
                                    <th style="width: 16%;">6-8. Timeline</th>
                                    <th style="width: 12%;">9. Source of Funds</th>
                                    <th class="text-end" style="width: 12%;">10. Budget (PhP)</th>
                                </tr>
                            </thead>
                            <tbody id="importPreviewBody"></tbody>
                        </table>
                    </div>
                </div>
            </div>
            <div class="modal-footer justify-content-between">
                <div class="small fw-semibold" id="importSelectionSummary">Upload a file to preview mapped items.</div>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Close</button>
                    <button type="button" class="btn btn-success d-none" id="confirmImportItemsBtn">Import Selected Items into Form</button>
                </div>
            </div>
        </div>
    </div>
</div>
