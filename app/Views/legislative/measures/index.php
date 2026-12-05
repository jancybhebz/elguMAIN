<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="legis-page-header d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0"><?= esc($title); ?></h1>
    <?php if (in_array('legis.measures.manage', $legisPermissions ?? [], true)): ?>
        <a href="<?= base_url('legislative/measures/create'); ?>" class="btn btn-primary btn-sm">+ Draft Measure</a>
    <?php endif; ?>
</div>

<?= $this->include('legislative/_nav'); ?>

<form method="get" action="<?= base_url('legislative/measures'); ?>" class="legis-filter-bar row g-2 align-items-end mb-3">
    <div class="col-12 col-lg-5">
        <label class="form-label small mb-1" for="measure-search">Search measures</label>
        <input id="measure-search" type="search" name="q" value="<?= esc($search, 'attr'); ?>" class="form-control form-control-sm" placeholder="Tracking no., official no., title, or author">
    </div>
    <div class="col-6 col-lg-2">
        <label class="form-label small mb-1" for="measure-type">Type</label>
        <select id="measure-type" name="type" class="form-select form-select-sm">
            <option value="">All Types</option>
            <option value="ORDINANCE" <?= $filterType === 'ORDINANCE' ? 'selected' : ''; ?>>Ordinances</option>
            <option value="RESOLUTION" <?= $filterType === 'RESOLUTION' ? 'selected' : ''; ?>>Resolutions</option>
        </select>
    </div>
    <div class="col-6 col-lg-3">
        <label class="form-label small mb-1" for="measure-status">Status</label>
        <select id="measure-status" name="status" class="form-select form-select-sm">
            <option value="">All Statuses</option>
            <?php foreach ($statusLabels as $code => $label): ?>
                <option value="<?= esc($code, 'attr'); ?>" <?= $filterStatus === $code ? 'selected' : ''; ?>><?= esc($label); ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-6 col-lg-1">
        <button type="submit" class="btn btn-sm btn-primary w-100">Apply</button>
    </div>
    <div class="col-6 col-lg-1">
        <a href="<?= base_url('legislative/measures'); ?>" class="btn btn-sm btn-outline-secondary w-100">Reset</a>
    </div>
</form>

<div class="card border shadow-sm">
    <div class="d-flex justify-content-between align-items-center px-3 py-2 border-bottom">
        <div class="small text-muted" aria-live="polite">
            <?php if ($total === 0): ?>No measures found<?php else: ?>Showing <?= (int) $firstResult; ?>–<?= (int) $lastResult; ?> of <?= (int) $total; ?> measures<?php endif; ?>
        </div>
        <?php if ($search !== '' || $filterType !== null || $filterStatus !== null): ?><span class="badge bg-light text-dark border">Filters applied</span><?php endif; ?>
    </div>
    <div class="legis-table-wrap">
        <table class="table table-hover align-middle" id="legis-measures-table">
            <thead>
                <tr>
                    <th>Tracking No.</th>
                    <th>Official No.</th>
                    <th>Type</th>
                    <th>Title</th>
                    <th>Author</th>
                    <th>Status</th>
                    <th>Flags</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
            <?php if ($measures === []): ?>
                <tr><td colspan="8" class="text-center text-muted py-5">No measures match these filters.</td></tr>
            <?php else: foreach ($measures as $m): ?>
                <tr>
                    <td class="fw-semibold"><?= esc($m['tracking_no']); ?></td>
                    <td><?= esc($m['measure_no'] ?: '—'); ?></td>
                    <td><span class="badge <?= $m['type'] === 'ORDINANCE' ? 'bg-dark' : 'bg-info text-dark'; ?>"><?= esc($m['type']); ?></span></td>
                    <td><?= esc(mb_strimwidth((string) $m['title'], 0, 75, '...')); ?></td>
                    <td><?= esc($m['author_name'] ?? '—'); ?></td>
                    <td><span class="badge bg-primary"><?= esc($statusLabels[$m['status']] ?? $m['status']); ?></span></td>
                    <td>
                        <?php if (! empty($m['is_urgent'])): ?><span class="badge bg-danger">Urgent</span><?php endif; ?>
                        <?php if (! empty($m['is_appropriation'])): ?><span class="badge bg-warning text-dark">Appropriation</span><?php endif; ?>
                    </td>
                    <td class="text-end">
                        <a href="<?= base_url('legislative/measures/' . $m['id']); ?>" class="btn btn-sm btn-outline-primary">Open</a>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
    <?php if ($totalPages > 1): ?>
        <?php $queryParams = array_filter(['q' => $search, 'type' => $filterType, 'status' => $filterStatus], static fn ($value) => $value !== null && $value !== ''); ?>
        <div class="legis-pager">
            <span class="small text-muted">Page <?= (int) $page; ?> of <?= (int) $totalPages; ?></span>
            <nav class="d-flex gap-2" aria-label="Measure pages">
                <?php if ($page > 1): ?>
                    <a class="btn btn-sm btn-outline-secondary" href="<?= base_url('legislative/measures?' . http_build_query($queryParams + ['page' => $page - 1])); ?>" rel="prev">Previous</a>
                <?php else: ?>
                    <button class="btn btn-sm btn-outline-secondary" type="button" disabled>Previous</button>
                <?php endif; ?>
                <?php if ($page < $totalPages): ?>
                    <a class="btn btn-sm btn-outline-secondary" href="<?= base_url('legislative/measures?' . http_build_query($queryParams + ['page' => $page + 1])); ?>" rel="next">Next</a>
                <?php else: ?>
                    <button class="btn btn-sm btn-outline-secondary" type="button" disabled>Next</button>
                <?php endif; ?>
            </nav>
        </div>
    <?php endif; ?>
</div>
<?= $this->endSection(); ?>
