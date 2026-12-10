<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?= $this->include('legislative/_nav') ?>

<div class="row g-3 mb-4">
    <div class="col-6 col-md-2">
        <div class="card h-100 border-0 shadow-sm">
            <div class="card-body">
                <div class="small text-muted">Total Measures</div>
                <div class="fs-3 fw-bold"><?= (int) $counts['total'] ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-2">
        <div class="card h-100 border-0 shadow-sm">
            <div class="card-body">
                <div class="small text-muted">Draft / Docketed</div>
                <div class="fs-3 fw-bold text-secondary"><?= (int) $counts['draft_docketed'] ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-2">
        <div class="card h-100 border-0 shadow-sm">
            <div class="card-body">
                <div class="small text-muted">In Committee</div>
                <div class="fs-3 fw-bold text-info"><?= (int) $counts['in_committee'] ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-2">
        <div class="card h-100 border-0 shadow-sm">
            <div class="card-body">
                <div class="small text-muted">Floor Readings</div>
                <div class="fs-3 fw-bold text-primary"><?= (int) $counts['floor_reading'] ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-2">
        <div class="card h-100 border-0 shadow-sm">
            <div class="card-body">
                <div class="small text-muted">Mayor / SP SLA</div>
                <div class="fs-3 fw-bold text-warning"><?= (int) ($counts['mayor_pending'] + $counts['sp_pending']) ?></div>
            </div>
        </div>
    </div>
    <div class="col-6 col-md-2">
        <div class="card h-100 border-0 shadow-sm">
            <div class="card-body">
                <div class="small text-muted">Enacted &amp; Effective</div>
                <div class="fs-3 fw-bold text-success"><?= (int) $counts['enacted_effective'] ?></div>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-semibold">Recent Legislative Measures</h6>
                <div class="d-flex flex-wrap gap-2">
                    <?php if (! empty($canViewLibrary)): ?>
                        <a href="<?= site_url('sb-legislative/library') ?>" class="btn btn-sm btn-outline-primary">Library Archives</a>
                    <?php endif; ?>
                    <a href="<?= site_url('sb-legislative/measures/create') ?>" class="btn btn-sm btn-primary">+ Draft Measure</a>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Docket / Enacted No.</th>
                                <th>Type</th>
                                <th>Title</th>
                                <th>Status</th>
                                <th>Author</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($recentMeasures)): ?>
                                <tr><td colspan="5" class="text-center text-muted py-4">No legislative measures recorded yet.</td></tr>
                            <?php else: ?>
                                <?php foreach ($recentMeasures as $m): ?>
                                    <tr>
                                        <td>
                                            <a href="<?= site_url('sb-legislative/measures/' . $m['id']) ?>" class="fw-semibold text-decoration-none">
                                                <?= esc($m['enacted_no'] ?: ($m['docket_no'] ?: 'DRAFT #' . $m['id'])) ?>
                                            </a>
                                        </td>
                                        <td><span class="badge bg-light text-dark border"><?= esc($m['type']) ?></span></td>
                                        <td class="text-truncate" style="max-width: 320px;"><?= esc($m['title']) ?></td>
                                        <td><span class="badge bg-secondary"><?= esc($m['status']) ?></span></td>
                                        <td class="small"><?= esc($m['creator_name'] ?? '—') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white">
                <h6 class="mb-0 fw-semibold">Mayor 10-Day SLA Watchlist</h6>
            </div>
            <div class="card-body">
                <?php if (empty($mayorWatchlist)): ?>
                    <p class="small text-muted mb-0">No measures awaiting Mayoral action.</p>
                <?php else: ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($mayorWatchlist as $item): ?>
                            <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                                <div>
                                    <a href="<?= site_url('sb-legislative/measures/' . $item['measure_id']) ?>" class="fw-semibold text-decoration-none">
                                        <?= esc($item['docket_no']) ?>
                                    </a>
                                    <div class="small text-muted">Due: <?= esc($item['deadline_date']) ?></div>
                                </div>
                                <span class="badge bg-warning text-dark">Pending</span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white">
                <h6 class="mb-0 fw-semibold">Upcoming Public Hearings</h6>
            </div>
            <div class="card-body">
                <?php if (empty($upcomingHearings)): ?>
                    <p class="small text-muted mb-0">No upcoming committee hearings scheduled.</p>
                <?php else: ?>
                    <ul class="list-group list-group-flush">
                        <?php foreach ($upcomingHearings as $h): ?>
                            <li class="list-group-item px-0">
                                <div class="fw-semibold small"><?= esc($h['committee_name']) ?></div>
                                <div class="small text-muted"><?= esc($h['docket_no'] ?: 'Measure #' . $h['measure_id']) ?> &middot; <?= esc($h['hearing_date']) ?> (<?= esc($h['hearing_venue']) ?>)</div>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
