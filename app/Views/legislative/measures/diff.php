<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?= $this->include('legislative/_nav') ?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h5 class="mb-0 fw-semibold">Side-by-Side Version Diff — <?= esc($measure['docket_no'] ?: 'DRAFT #' . $measure['id']) ?></h5>
        <div class="small text-muted"><?= esc($measure['title']) ?></div>
    </div>
    <a href="<?= site_url('sb-legislative/measures/' . $measure['id']) ?>" class="btn btn-sm btn-outline-secondary">Back to Measure</a>
</div>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <form method="get" action="<?= site_url('sb-legislative/measures/' . $measure['id'] . '/diff') ?>" class="row g-2 align-items-end">
            <div class="col-md-5">
                <label class="form-label small">Base Version (Left)</label>
                <select name="left" class="form-select form-select-sm">
                    <?php foreach ($versions as $v): ?>
                        <option value="<?= (int) $v['id'] ?>" <?= (int) ($leftVersion['id'] ?? 0) === (int) $v['id'] ? 'selected' : '' ?>>
                            v<?= (int) $v['version_no'] ?> — <?= esc($v['stage']) ?> (<?= esc($v['created_at']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-5">
                <label class="form-label small">Target Version (Right)</label>
                <select name="right" class="form-select form-select-sm">
                    <?php foreach ($versions as $v): ?>
                        <option value="<?= (int) $v['id'] ?>" <?= (int) ($rightVersion['id'] ?? 0) === (int) $v['id'] ? 'selected' : '' ?>>
                            v<?= (int) $v['version_no'] ?> — <?= esc($v['stage']) ?> (<?= esc($v['created_at']) ?>)
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-2">
                <button type="submit" class="btn btn-sm btn-primary w-100">Compare</button>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="table-responsive">
        <table class="table table-bordered table-sm mb-0 font-monospace small">
            <thead class="table-light">
                <tr>
                    <th style="width: 50%;">v<?= (int) ($leftVersion['version_no'] ?? 0) ?> (<?= esc($leftVersion['stage'] ?? '—') ?>)</th>
                    <th style="width: 50%;">v<?= (int) ($rightVersion['version_no'] ?? 0) ?> (<?= esc($rightVersion['stage'] ?? '—') ?>)</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($diffRows)): ?>
                    <tr><td colspan="2" class="text-center text-muted py-4">No comparable text lines found.</td></tr>
                <?php else: ?>
                    <?php foreach ($diffRows as $row): ?>
                        <tr>
                            <td class="<?= $row['type'] === 'removed' ? 'table-danger' : '' ?>">
                                <?= $row['left'] !== null ? esc($row['left']) : '&nbsp;' ?>
                            </td>
                            <td class="<?= $row['type'] === 'added' ? 'table-success' : '' ?>">
                                <?= $row['right'] !== null ? esc($row['right']) : '&nbsp;' ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>
