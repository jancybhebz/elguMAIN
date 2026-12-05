<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="legis-page-header d-flex justify-content-between align-items-center mb-3">
    <div>
        <h1 class="h3 mb-0"><?= esc($title); ?></h1>
        <small class="text-muted"><?= esc($legisSettings['sanggunian_title'] ?? 'Office of the Sangguniang Bayan'); ?> — RA 7160 Legislative Tracker</small>
    </div>
    <?php if (in_array('legis.measures.manage', $legisPermissions ?? [], true)): ?>
        <a href="<?= base_url('legislative/measures/create'); ?>" class="btn btn-primary btn-sm">+ Draft Measure</a>
    <?php endif; ?>
</div>

<?= $this->include('legislative/_nav'); ?>

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card border shadow-sm legis-stat-card"><div class="card-body">
            <div class="text-muted small">Total Measures</div>
            <div class="h3 mb-0"><?= (int) $counts['total_measures']; ?></div>
            <small class="text-muted"><?= (int) $counts['ordinances']; ?> Ordinances · <?= (int) $counts['resolutions']; ?> Resolutions</small>
        </div></div>
    </div>
    <div class="col-md-3">
        <div class="card border shadow-sm legis-stat-card is-warning"><div class="card-body">
            <div class="text-muted small">In Committee</div>
            <div class="h3 mb-0 text-warning"><?= (int) $counts['in_committee']; ?></div>
            <small class="text-muted">Awaiting Committee Report</small>
        </div></div>
    </div>
    <div class="col-md-3">
        <div class="card border shadow-sm legis-stat-card is-info"><div class="card-body">
            <div class="text-muted small">For Mayor's Action (10-Day)</div>
            <div class="h3 mb-0 text-info"><?= (int) $counts['for_mayor_action']; ?></div>
            <small class="<?= $counts['deemed_approved'] > 0 ? 'text-danger fw-bold' : 'text-muted'; ?>">
                <?= (int) $counts['deemed_approved']; ?> Deemed Approved (&ge;10d)
            </small>
        </div></div>
    </div>
    <div class="col-md-3">
        <div class="card border shadow-sm legis-stat-card is-success"><div class="card-body">
            <div class="text-muted small">Enacted Measures</div>
            <div class="h3 mb-0 text-success"><?= (int) $counts['enacted']; ?></div>
            <small class="<?= $counts['sp_overdue'] > 0 ? 'text-danger fw-bold' : 'text-muted'; ?>">
                <?= (int) $counts['sp_overdue']; ?> SP Transmittal Overdue (&gt;3d)
            </small>
        </div></div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card shadow-sm mb-3">
            <div class="card-header fw-semibold">10-Day Municipal Mayor Action Watchlist (RA 7160, Sec. 54)</div>
            <div class="card-body p-0 legis-table-wrap">
                <table class="table table-sm mb-0 legis-dashboard-table">
                    <thead><tr><th>Tracking No.</th><th>Title</th><th>Elapsed</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php if ($mayorWatchlist === []): ?>
                        <tr><td colspan="4" class="text-center text-muted py-3">No ordinances pending Mayor's action.</td></tr>
                    <?php else: foreach ($mayorWatchlist as $m): ?>
                        <tr>
                            <td><a href="<?= base_url('legislative/measures/' . $m['id']); ?>"><?= esc($m['tracking_no']); ?></a></td>
                            <td><?= esc(mb_strimwidth((string) $m['title'], 0, 50, '...')); ?></td>
                            <td><?= (int) $m['mayor_tracker']['days_elapsed']; ?> / <?= (int) ($legisSettings['mayor_action_days'] ?? 10); ?>d</td>
                            <td>
                                <?php if ($m['mayor_tracker']['is_deemed_approved']): ?>
                                    <span class="badge bg-danger">Deemed Approved</span>
                                <?php else: ?>
                                    <span class="badge bg-info text-dark"><?= (int) $m['mayor_tracker']['days_remaining']; ?>d left</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card shadow-sm mb-3">
            <div class="card-header fw-semibold">Sangguniang Panlalawigan Transmittal Overdue</div>
            <div class="card-body p-0 legis-table-wrap">
                <table class="table table-sm mb-0 legis-dashboard-table">
                    <thead><tr><th>Tracking No.</th><th>Title</th><th>Days Since Enactment</th><th></th></tr></thead>
                    <tbody>
                    <?php if ($spWatchlist === []): ?>
                        <tr><td colspan="4" class="text-center text-muted py-3">No ordinances are overdue for transmittal.</td></tr>
                    <?php else: foreach (array_slice($spWatchlist, 0, 8) as $m): ?>
                        <tr>
                            <td><a href="<?= base_url('legislative/measures/' . $m['id']); ?>"><?= esc($m['tracking_no']); ?></a></td>
                            <td><?= esc(mb_strimwidth((string) $m['title'], 0, 45, '...')); ?></td>
                            <td class="text-danger fw-semibold"><?= (int) $m['sp_tracker']['days_since_enacted']; ?> days</td>
                            <td><a href="<?= base_url('legislative/measures/' . $m['id']); ?>" class="btn btn-sm btn-outline-secondary">Review</a></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header fw-semibold">Pending Committee Referrals</div>
            <div class="card-body p-0 legis-table-wrap">
                <table class="table table-sm mb-0 legis-dashboard-table">
                    <thead><tr><th>Measure</th><th>Committee</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php if ($pendingReferrals === []): ?>
                        <tr><td colspan="3" class="text-center text-muted py-3">No pending committee referrals.</td></tr>
                    <?php else: foreach ($pendingReferrals as $r): ?>
                        <tr>
                            <td><a href="<?= base_url('legislative/measures/' . $r['measure_id']); ?>"><?= esc($r['tracking_no']); ?></a></td>
                            <td><?= esc($r['committee_name']); ?></td>
                            <td><span class="badge bg-warning text-dark"><?= esc($r['report_status']); ?></span></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card shadow-sm mb-3">
            <div class="card-header fw-semibold">Recent SB Sessions</div>
            <div class="card-body p-0 legis-table-wrap">
                <table class="table table-sm mb-0 legis-dashboard-table">
                    <thead><tr><th>Session</th><th>Date</th><th>Quorum</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    <?php if ($upcomingSessions === []): ?>
                        <tr><td colspan="5" class="text-center text-muted py-3">No sessions scheduled.</td></tr>
                    <?php else: foreach ($upcomingSessions as $s): ?>
                        <tr>
                            <td><a href="<?= base_url('legislative/sessions/' . $s['id']); ?>"><?= esc($s['session_no']); ?></a></td>
                            <td><?= esc(date('M d, Y h:i A', strtotime((string) $s['session_date']))); ?></td>
                            <td><?= (int) $s['quorum_count']; ?></td>
                            <td><span class="badge bg-secondary"><?= esc($s['status']); ?></span></td>
                            <td><a href="<?= base_url('legislative/sessions/' . $s['id'] . '/roll-call'); ?>" class="btn btn-xs btn-outline-primary">Roll Call</a></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <div class="card shadow-sm">
            <div class="card-header fw-semibold">Recent Legislative Measures</div>
            <div class="card-body p-0 legis-table-wrap">
                <table class="table table-sm mb-0 legis-dashboard-table">
                    <thead><tr><th>Tracking No.</th><th>Type</th><th>Title</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php if ($recentMeasures === []): ?>
                        <tr><td colspan="4" class="text-center text-muted py-3">No measures filed yet.</td></tr>
                    <?php else: foreach ($recentMeasures as $m): ?>
                        <tr>
                            <td><a href="<?= base_url('legislative/measures/' . $m['id']); ?>"><?= esc($m['tracking_no']); ?></a></td>
                            <td><span class="badge bg-light text-dark border"><?= esc($m['type']); ?></span></td>
                            <td><?= esc(mb_strimwidth((string) $m['title'], 0, 45, '...')); ?></td>
                            <td><span class="badge bg-primary"><?= esc($m['status']); ?></span></td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection(); ?>
