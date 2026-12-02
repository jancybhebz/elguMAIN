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
                <form method="post" action="<?= base_url('cims/imports/sync-modules'); ?>" data-confirm="Synchronize citizen records from all available modules?">
                    <?= csrf_field(); ?>
                    <button class="btn btn-outline-primary" type="submit"><i data-feather="refresh-cw" aria-hidden="true"></i><span>Sync modules</span></button>
                </form>
            </div>
            <?php if (! empty($moduleSyncResults) || ! empty($moduleSyncProgress)): ?>
                <div class="app-card__body">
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
            <?php endif; ?>
        </section>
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
