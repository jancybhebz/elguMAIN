<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0"><?= esc($title); ?></h1>
    <?php if (in_array('legis.measures.manage', $legisPermissions ?? [], true)): ?>
        <a href="<?= base_url('legislative/measures/create'); ?>" class="btn btn-primary btn-sm">+ Draft Measure</a>
    <?php endif; ?>
</div>

<?= $this->include('legislative/_nav'); ?>

<form method="get" class="row g-2 mb-3">
    <div class="col-md-3">
        <select name="type" class="form-select form-select-sm">
            <option value="">All Types</option>
            <option value="ORDINANCE" <?= $filterType === 'ORDINANCE' ? 'selected' : ''; ?>>Ordinances</option>
            <option value="RESOLUTION" <?= $filterType === 'RESOLUTION' ? 'selected' : ''; ?>>Resolutions</option>
        </select>
    </div>
    <div class="col-md-4">
        <select name="status" class="form-select form-select-sm">
            <option value="">All Statuses</option>
            <?php foreach ($statusLabels as $code => $label): ?>
                <option value="<?= esc($code, 'attr'); ?>" <?= $filterStatus === $code ? 'selected' : ''; ?>><?= esc($label); ?></option>
            <?php endforeach; ?>
        </select>
    </div>
    <div class="col-md-2">
        <button type="submit" class="btn btn-sm btn-secondary">Filter</button>
    </div>
</form>

<div class="card shadow-sm">
    <div class="card-body table-responsive">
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
            <?php foreach ($measures as $m): ?>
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
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection(); ?>
