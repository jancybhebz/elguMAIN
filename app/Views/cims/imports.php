<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">CIMS · Registry tools</div>
            <h1 class="app-header__title">Citizen imports</h1>
        </div>
        <div class="app-header__actions">
            <a class="btn btn-outline-secondary" href="<?= base_url('cims/citizens'); ?>">
                <i data-feather="users" aria-hidden="true"></i><span>Citizen registry</span>
            </a>
        </div>
    </header>

    <?php if ($canImport): ?>
        <section class="app-card">
            <div class="app-card__header">
                <div>
                    <h2 class="app-card__title">Import from CBMS</h2>
                    <p class="app-card__subtitle">Sync directly from the CBMS API (<code>/api/integrations/v1</code>) or import exported CSV files from CBMS (<code>/households</code> and <code>/residents</code>). Preserves household relationships and tags imported records as CBMS.</p>
                </div>
                <?php if (! empty($cbmsApiConfig['last_synced_at'])): ?>
                    <span class="badge text-bg-light border">Last synced: <?= esc($cbmsApiConfig['last_synced_at']); ?> UTC</span>
                <?php endif; ?>
            </div>
            <div class="app-card__body">
                <h3 class="h6 mb-2">Sync directly from CBMS API</h3>
                <form method="post" action="<?= base_url('cims/imports/cbms-sync'); ?>" class="row g-3 align-items-end">
                    <?= csrf_field(); ?>
                    <div class="col-12 col-lg-4">
                        <label for="cbms_api_base_url" class="form-label">CBMS API base URL</label>
                        <input id="cbms_api_base_url" class="form-control" type="url" name="cbms_api_base_url" value="<?= esc($cbmsApiConfig['base_url'] ?? '', 'attr'); ?>" placeholder="http://localhost:3000" maxlength="255">
                    </div>
                    <div class="col-12 col-lg-4">
                        <label for="cbms_api_key" class="form-label">CBMS API key</label>
                        <input id="cbms_api_key" class="form-control" type="password" name="cbms_api_key" autocomplete="new-password" placeholder="<?= ! empty($cbmsApiConfig['has_api_key']) ? 'Saved — leave blank to keep existing key' : 'cbms_live_...'; ?>">
                    </div>
                    <div class="col-6 col-lg-2">
                        <label for="cbms_municipality_code" class="form-label">Municipality code</label>
                        <input id="cbms_municipality_code" class="form-control" type="text" name="cbms_municipality_code" value="<?= esc($cbmsApiConfig['municipality_code'] ?? '', 'attr'); ?>" placeholder="Optional" maxlength="20">
                    </div>
                    <div class="col-6 col-lg-2">
                        <label for="cbms_barangay_code" class="form-label">Barangay code</label>
                        <input id="cbms_barangay_code" class="form-control" type="text" name="cbms_barangay_code" value="<?= esc($cbmsApiConfig['barangay_code'] ?? '', 'attr'); ?>" placeholder="Optional" maxlength="20">
                    </div>
                    <div class="col-12 d-flex flex-wrap gap-2">
                        <button class="btn btn-primary" type="submit" formaction="<?= base_url('cims/imports/cbms-sync'); ?>" data-confirm="Sync households and residents directly from the CBMS API?">
                            <i data-feather="refresh-cw" aria-hidden="true"></i><span>Sync from CBMS API</span>
                        </button>
                        <button class="btn btn-outline-secondary" type="submit" formaction="<?= base_url('cims/imports/cbms-api-test'); ?>">
                            <i data-feather="activity" aria-hidden="true"></i><span>Test connection</span>
                        </button>
                        <button class="btn btn-outline-primary" type="submit" formaction="<?= base_url('cims/imports/cbms-api-settings'); ?>">
                            <i data-feather="save" aria-hidden="true"></i><span>Save API settings</span>
                        </button>
                    </div>
                </form>

                <hr class="my-4">

                <h3 class="h6 mb-2">Or import from CBMS CSV exports</h3>
                <form method="post" action="<?= base_url('cims/imports/cbms-csv'); ?>" enctype="multipart/form-data" class="row g-3 align-items-end">
                    <?= csrf_field(); ?>
                    <div class="col-12 col-md-4">
                        <label for="cbms_households_csv" class="form-label">CBMS Households CSV</label>
                        <input id="cbms_households_csv" class="form-control" type="file" name="households_csv" accept=".csv,text/csv" required>
                    </div>
                    <div class="col-12 col-md-4">
                        <label for="cbms_residents_csv" class="form-label">CBMS Residents CSV</label>
                        <input id="cbms_residents_csv" class="form-control" type="file" name="residents_csv" accept=".csv,text/csv" required>
                    </div>
                    <div class="col-12 col-md-auto">
                        <button class="btn btn-outline-primary" type="submit">
                            <i data-feather="upload" aria-hidden="true"></i><span>Import CBMS CSV</span>
                        </button>
                    </div>
                </form>
                <?php if (! empty($cbmsImportResults)): ?>
                    <div class="table-responsive mt-3">
                        <table class="table table-sm align-middle mb-0">
                            <thead><tr><th>Households created</th><th>Households updated</th><th>Citizens created</th><th>Citizens updated</th><th>Relationships linked</th><th>Skipped</th><th>Failed</th></tr></thead>
                            <tbody>
                                <tr>
                                    <td><?= (int) ($cbmsImportResults['households_created'] ?? 0); ?></td>
                                    <td><?= (int) ($cbmsImportResults['households_updated'] ?? 0); ?></td>
                                    <td><?= (int) ($cbmsImportResults['citizens_created'] ?? 0); ?></td>
                                    <td><?= (int) ($cbmsImportResults['citizens_updated'] ?? 0); ?></td>
                                    <td><?= (int) ($cbmsImportResults['memberships_linked'] ?? 0); ?></td>
                                    <td><?= (int) ($cbmsImportResults['skipped'] ?? 0); ?></td>
                                    <td><?= (int) ($cbmsImportResults['failed'] ?? 0); ?></td>
                                </tr>
                            </tbody>
                        </table>
                        <?php if (! empty($cbmsImportResults['errors'])): ?>
                            <ul class="small text-danger mt-2 mb-0">
                                <?php foreach ($cbmsImportResults['errors'] as $err): ?>
                                    <li><?= esc($err); ?></li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>

        <section class="app-card">
            <div class="app-card__header">
                <div>
                    <h2 class="app-card__title">Stage a CSV import</h2>
                    <p class="app-card__subtitle">Required headers: <code>first_name</code> and <code>last_name</code>. Optional headers include birth date, residency, barangay and address fields. Up to 5,000 rows per file.</p>
                </div>
            </div>
            <div class="app-card__body">
                <form method="post" action="<?= base_url('cims/imports'); ?>" enctype="multipart/form-data" class="d-flex flex-wrap gap-2 align-items-end">
                    <?= csrf_field(); ?>
                    <div>
                        <label for="csv_file" class="form-label">CSV file</label>
                        <input id="csv_file" class="form-control" type="file" name="csv_file" accept=".csv,text/csv" required>
                    </div>
                    <button class="btn btn-primary" type="submit">
                        <i data-feather="upload" aria-hidden="true"></i><span>Create preview</span>
                    </button>
                </form>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($canPurge): ?>
        <section class="app-card border-danger-subtle">
            <div class="app-card__header">
                <div>
                    <h2 class="app-card__title text-danger">Data Tools</h2>
                    <p class="app-card__subtitle">This permanently removes the listed CIMS operational records, related private files, and Waterworks citizen links. CIMS setup and source-module records remain.</p>
                </div>
            </div>
            <div class="app-card__body">
                <div class="table-responsive mb-3">
                    <table class="table table-sm align-middle">
                        <thead><tr><th>Records included in purge</th><th class="text-end">Count</th></tr></thead>
                        <tbody>
                            <?php foreach ($purgePreview['groups'] as $label => $count): ?>
                                <tr><td><?= esc($label); ?></td><td class="text-end"><?= number_format((int) $count); ?></td></tr>
                            <?php endforeach; ?>
                            <tr class="fw-semibold"><td>Total records</td><td class="text-end"><?= number_format((int) $purgePreview['total']); ?></td></tr>
                        </tbody>
                    </table>
                </div>
                <form method="post" action="<?= base_url('cims/imports/purge'); ?>" class="row g-2 align-items-end">
                    <input type="hidden" name="<?= csrf_token(); ?>" value="<?= csrf_hash(); ?>">
                    <div class="col-12 col-md-5">
                        <label class="form-label" for="purge-confirmation">Type <code>PURGE CIMS</code> to confirm</label>
                        <input class="form-control" id="purge-confirmation" name="confirmation" autocomplete="off" pattern="PURGE CIMS" required>
                    </div>
                    <div class="col-auto">
                        <button class="btn btn-danger" type="submit"><i data-feather="trash-2" aria-hidden="true"></i><span>Purge Records</span></button>
                    </div>
                </form>
                <?php if (! empty($purgeResult)): ?>
                    <div class="table-responsive mt-3">
                        <table class="table table-sm">
                            <thead><tr><th>Purged records by group</th><th class="text-end">Count</th></tr></thead>
                            <tbody>
                                <?php foreach ($purgeResult['groups'] as $label => $count): ?>
                                    <tr><td><?= esc($label); ?></td><td class="text-end"><?= number_format((int) $count); ?></td></tr>
                                <?php endforeach; ?>
                                <tr class="fw-semibold"><td>Total</td><td class="text-end"><?= number_format((int) $purgeResult['total']); ?></td></tr>
                            </tbody>
                        </table>
                        <p class="small text-secondary mb-0">Private files deleted: <?= number_format((int) $purgeResult['files_deleted']); ?></p>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    <?php endif; ?>

    <?php if ($canImport): ?>
        <section class="app-card">
            <div class="app-card__header">
                <div>
                    <h2 class="app-card__title">Sync module records</h2>
                    <p class="app-card__subtitle">Import and refresh citizen records from Waterworks, Business Establishments, and HR System.</p>
                </div>
                <form id="moduleSyncForm" method="post" action="<?= base_url('cims/imports/sync-modules'); ?>">
                    <?= csrf_field(); ?>
                    <button id="moduleSyncBtn" class="btn btn-outline-primary" type="submit"><i data-feather="refresh-cw" aria-hidden="true"></i><span>Sync modules</span></button>
                </form>
            </div>
            <div id="moduleSyncResultsContainer" class="app-card__body<?= (empty($moduleSyncResults) && empty($moduleSyncProgress)) ? ' d-none' : ''; ?>">
                <?php if (! empty($moduleSyncResults)): ?>
                    <div class="table-responsive">
                        <table class="table table-sm align-middle">
                            <thead><tr><th>Source</th><th>Created</th><th>Updated</th><th>Skipped</th><th>Failed</th><th>Status</th></tr></thead>
                            <tbody>
                                <?php foreach ($moduleSyncResults as $result): ?>
                                    <tr><td><?= esc($result['label']); ?></td><td><?= (int) $result['created']; ?></td><td><?= (int) $result['updated']; ?></td><td><?= (int) $result['skipped']; ?></td><td><?= (int) $result['failed']; ?></td><td><?= esc($result['error'] ?? 'Complete'); ?></td></tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
                <?php if (! empty($moduleSyncProgress)): ?>
                    <div class="mt-3" role="status">Processed <?= (int) $moduleSyncProgress['scanned']; ?> records · <?= esc($moduleSyncProgress['source']); ?></div>
                    <form id="moduleSyncContinue" method="post" action="<?= base_url('cims/imports/sync-modules'); ?>" class="d-none"><?= csrf_field(); ?><button type="submit">Continue synchronization</button></form>
                    <script <?= csp_script_nonce(); ?>>(function(){const form=document.getElementById('moduleSyncContinue');if(form)window.setTimeout(()=>form.requestSubmit(),150);})();</script>
                <?php endif; ?>
            </div>
        </section>

        <div class="modal fade" id="moduleSyncModal" tabindex="-1" aria-labelledby="moduleSyncModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="modal-title fs-5" id="moduleSyncModalLabel">Module synchronization status</h2>
                    </div>
                    <div class="modal-body">
                        <div class="d-flex justify-content-between align-items-center mb-2">
                            <span id="moduleSyncStatusText" class="fw-semibold">Preparing module synchronization…</span>
                            <span id="moduleSyncPercent" class="badge text-bg-primary">0%</span>
                        </div>
                        <div class="progress mb-2" style="height: 18px;" role="progressbar" aria-label="Module synchronization progress" aria-valuenow="0" aria-valuemin="0" aria-valuemax="100" id="moduleSyncProgressWrap">
                            <div id="moduleSyncProgressBar" class="progress-bar progress-bar-striped progress-bar-animated" style="width: 0%">0%</div>
                        </div>
                        <div id="moduleSyncCounter" class="small text-secondary mb-3">0 of 0 records processed</div>
                        <div id="moduleSyncError" class="alert alert-danger d-none mb-3" role="alert"></div>
                        <div class="table-responsive">
                            <table class="table table-sm align-middle mb-0">
                                <thead>
                                    <tr>
                                        <th>Source</th>
                                        <th class="text-end">Created</th>
                                        <th class="text-end">Updated</th>
                                        <th class="text-end">Skipped</th>
                                        <th class="text-end">Failed</th>
                                        <th>Status</th>
                                    </tr>
                                </thead>
                                <tbody id="moduleSyncModalTableBody">
                                    <tr><td colspan="6" class="text-secondary text-center py-3">Starting…</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button id="moduleSyncCloseBtn" type="button" class="btn btn-secondary" data-bs-dismiss="modal" disabled>Close</button>
                    </div>
                </div>
            </div>
        </div>
        <script <?= csp_script_nonce(); ?>>
        (function () {
            const form = document.getElementById('moduleSyncForm');
            const modalEl = document.getElementById('moduleSyncModal');
            if (!form || !modalEl || typeof bootstrap === 'undefined') return;

            const statusText = document.getElementById('moduleSyncStatusText');
            const percentEl = document.getElementById('moduleSyncPercent');
            const progressWrap = document.getElementById('moduleSyncProgressWrap');
            const progressBar = document.getElementById('moduleSyncProgressBar');
            const counterEl = document.getElementById('moduleSyncCounter');
            const errorEl = document.getElementById('moduleSyncError');
            const tableBody = document.getElementById('moduleSyncModalTableBody');
            const closeBtn = document.getElementById('moduleSyncCloseBtn');
            const resultsContainer = document.getElementById('moduleSyncResultsContainer');
            const syncUrl = form.getAttribute('action');
            const csrfName = <?= json_encode(csrf_token()); ?>;
            let csrfHash = <?= json_encode(csrf_hash()); ?>;

            const esc = (val) => String(val ?? '').replace(/[&<>"']/g, (ch) => ({
                '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
            }[ch]));

            const statusBadge = (row) => {
                if (row.error) return '<span class="badge text-bg-warning">' + esc(row.error) + '</span>';
                switch (row.status) {
                    case 'syncing': return '<span class="badge text-bg-primary">Syncing…</span>';
                    case 'complete': return '<span class="badge text-bg-success">Complete</span>';
                    case 'unavailable': return '<span class="badge text-bg-secondary">Unavailable</span>';
                    case 'error': return '<span class="badge text-bg-danger">Error</span>';
                    default: return '<span class="badge text-bg-light border">Pending</span>';
                }
            };

            const renderRows = (results) => {
                if (!Array.isArray(results) || results.length === 0) return;
                tableBody.innerHTML = results.map((row) =>
                    '<tr>' +
                        '<td>' + esc(row.label) + '</td>' +
                        '<td class="text-end">' + Number(row.created || 0) + '</td>' +
                        '<td class="text-end">' + Number(row.updated || 0) + '</td>' +
                        '<td class="text-end">' + Number(row.skipped || 0) + '</td>' +
                        '<td class="text-end">' + Number(row.failed || 0) + '</td>' +
                        '<td>' + statusBadge(row) + '</td>' +
                    '</tr>'
                ).join('');
            };

            const updateProgress = (percent, scanned, total, label, isError, isComplete) => {
                const pct = Math.max(0, Math.min(100, Number(percent || 0)));
                percentEl.textContent = pct + '%';
                progressBar.style.width = pct + '%';
                progressBar.textContent = pct + '%';
                progressWrap.setAttribute('aria-valuenow', String(pct));
                counterEl.textContent = Number(scanned || 0).toLocaleString() + ' of ' + Number(total || 0).toLocaleString() + ' records processed';
                statusText.textContent = label;

                progressBar.classList.remove('bg-success', 'bg-danger', 'progress-bar-striped', 'progress-bar-animated');
                percentEl.classList.remove('text-bg-primary', 'text-bg-success', 'text-bg-danger');
                if (isError) {
                    progressBar.classList.add('bg-danger');
                    percentEl.classList.add('text-bg-danger');
                } else if (isComplete) {
                    progressBar.classList.add('bg-success');
                    percentEl.classList.add('text-bg-success');
                } else {
                    progressBar.classList.add('progress-bar-striped', 'progress-bar-animated');
                    percentEl.classList.add('text-bg-primary');
                }
            };

            const renderInlineResults = (results) => {
                if (!resultsContainer || !Array.isArray(results) || results.length === 0) return;
                resultsContainer.classList.remove('d-none');
                resultsContainer.innerHTML =
                    '<div class="table-responsive"><table class="table table-sm align-middle">' +
                    '<thead><tr><th>Source</th><th>Created</th><th>Updated</th><th>Skipped</th><th>Failed</th><th>Status</th></tr></thead>' +
                    '<tbody>' + results.map((r) =>
                        '<tr><td>' + esc(r.label) + '</td><td>' + Number(r.created || 0) + '</td><td>' + Number(r.updated || 0) + '</td><td>' + Number(r.skipped || 0) + '</td><td>' + Number(r.failed || 0) + '</td><td>' + esc(r.error || 'Complete') + '</td></tr>'
                    ).join('') + '</tbody></table></div>';
            };

            form.addEventListener('submit', async function (event) {
                event.preventDefault();
                if (!window.confirm('Synchronize citizen records from all available modules?')) return;

                const modal = bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl);
                errorEl.classList.add('d-none');
                errorEl.textContent = '';
                closeBtn.disabled = true;
                tableBody.innerHTML = '<tr><td colspan="6" class="text-secondary text-center py-3">Preparing module synchronization…</td></tr>';
                updateProgress(0, 0, 0, 'Connecting to source modules…', false, false);
                modal.show();

                let reset = true;
                try {
                    while (true) {
                        const body = new URLSearchParams();
                        body.set(csrfName, csrfHash);
                        if (reset) {
                            body.set('reset', '1');
                            reset = false;
                        }
                        const response = await fetch(syncUrl, {
                            method: 'POST',
                            credentials: 'same-origin',
                            headers: {
                                'Accept': 'application/json',
                                'X-Requested-With': 'XMLHttpRequest',
                                'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8'
                            },
                            body: body.toString()
                        });
                        const data = await response.json();
                        if (data && data.csrf_hash) {
                            csrfHash = data.csrf_hash;
                            const hidden = form.querySelector('input[name="' + csrfName + '"]');
                            if (hidden) hidden.value = csrfHash;
                        }
                        if (!response.ok || !data || !data.success) {
                            throw new Error((data && data.message) ? data.message : 'Module synchronization failed.');
                        }
                        renderRows(data.results);
                        if (data.complete) {
                            updateProgress(100, data.scanned, data.total, 'Synchronization complete.', false, true);
                            renderInlineResults(data.results);
                            closeBtn.disabled = false;
                            break;
                        }
                        updateProgress(
                            data.percent,
                            data.scanned,
                            data.total,
                            'Syncing ' + (data.source_label || 'modules') + '…',
                            false,
                            false
                        );
                    }
                } catch (err) {
                    errorEl.textContent = err && err.message ? err.message : 'Module synchronization failed.';
                    errorEl.classList.remove('d-none');
                    updateProgress(progressWrap.getAttribute('aria-valuenow') || 0, 0, 0, 'Synchronization stopped with an error.', true, false);
                    closeBtn.disabled = false;
                }
            });
        })();
        </script>
    <?php endif; ?>

    <section class="app-card">
        <div class="app-card__header"><h2 class="app-card__title">Recent batches</h2></div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead><tr><th>File</th><th>Status</th><th>Rows</th><th>Valid</th><th>Invalid</th><th>Created</th><th class="text-end actions-column">Action</th></tr></thead>
                <tbody>
                    <?php foreach ($batches as $batch): ?>
                        <tr>
                            <td class="fw-semibold"><?= esc($batch['original_name']); ?></td>
                            <td><span class="badge text-bg-light border"><?= esc(ucfirst($batch['status'])); ?></span></td>
                            <td><?= (int) $batch['row_count']; ?></td>
                            <td><?= (int) $batch['valid_count']; ?></td>
                            <td><?= (int) $batch['invalid_count']; ?></td>
                            <td class="text-secondary small"><?= esc($batch['created_at']); ?></td>
                            <td class="text-end"><a class="btn btn-sm btn-outline-primary" href="<?= base_url('cims/imports/' . (int) $batch['id']); ?>"><i data-feather="eye" aria-hidden="true"></i><span>Review</span></a></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($batches === []): ?><tr><td colspan="7" class="text-secondary">No import batches.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>
<?= $this->endSection(); ?>
