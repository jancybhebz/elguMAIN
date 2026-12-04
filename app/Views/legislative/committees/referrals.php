<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <h1 class="h3 mb-0"><?= esc($title); ?></h1>
    <div class="btn-group btn-group-sm">
        <a href="<?= base_url('legislative/committees/referrals'); ?>" class="btn <?= ! $mineOnly ? 'btn-primary' : 'btn-outline-primary'; ?>">All Referrals</a>
        <a href="<?= base_url('legislative/committees/referrals?mine=1'); ?>" class="btn <?= $mineOnly ? 'btn-primary' : 'btn-outline-primary'; ?>">My Chairmanship</a>
    </div>
</div>

<?= $this->include('legislative/_nav'); ?>

<div class="card shadow-sm">
    <div class="card-body table-responsive">
        <table class="table table-hover align-middle">
            <thead>
                <tr>
                    <th>Measure</th>
                    <th>Committee</th>
                    <th>Referred</th>
                    <th>Status</th>
                    <th>Submit / Update Report</th>
                </tr>
            </thead>
            <tbody>
            <?php if ($referrals === []): ?>
                <tr><td colspan="5" class="text-center text-muted py-3">No referrals found.</td></tr>
            <?php else: foreach ($referrals as $r): ?>
                <tr>
                    <td>
                        <a href="<?= base_url('legislative/measures/' . $r['measure_id']); ?>" class="fw-semibold"><?= esc($r['tracking_no']); ?></a>
                        <div class="small text-muted"><?= esc(mb_strimwidth((string) $r['measure_title'], 0, 55, '...')); ?></div>
                    </td>
                    <td><?= esc($r['committee_name']); ?></td>
                    <td><?= esc($r['referred_date']); ?></td>
                    <td>
                        <span class="badge <?= $r['report_status'] === 'REPORTED_OUT' ? 'bg-success' : 'bg-warning text-dark'; ?>">
                            <?= esc($r['report_status']); ?>
                        </span>
                    </td>
                    <td>
                        <?php if (in_array('legis.committees.manage', $legisPermissions ?? [], true)): ?>
                        <form method="post" action="<?= base_url('legislative/committees/referrals/' . $r['id'] . '/report'); ?>" enctype="multipart/form-data" class="row g-1 align-items-center">
                            <?= csrf_field(); ?>
                            <div class="col-md-3">
                                <input type="text" name="report_no" class="form-control form-control-sm" value="<?= esc((string) ($r['report_no'] ?? ''), 'attr'); ?>" placeholder="CR No.">
                            </div>
                            <div class="col-md-3">
                                <select name="report_status" class="form-select form-select-sm">
                                    <option value="PENDING" <?= $r['report_status'] === 'PENDING' ? 'selected' : ''; ?>>PENDING</option>
                                    <option value="HEARING_SCHEDULED" <?= $r['report_status'] === 'HEARING_SCHEDULED' ? 'selected' : ''; ?>>HEARING</option>
                                    <option value="REPORTED_OUT" <?= $r['report_status'] === 'REPORTED_OUT' ? 'selected' : ''; ?>>REPORTED OUT</option>
                                </select>
                            </div>
                            <div class="col-md-4">
                                <input type="file" name="report_file" accept="application/pdf" class="form-control form-control-sm" title="Committee Report PDF">
                            </div>
                            <div class="col-md-2">
                                <button type="submit" class="btn btn-sm btn-primary w-100">Save</button>
                            </div>
                        </form>
                        <?php else: ?>
                            <span class="text-muted small">View only</span>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection(); ?>
