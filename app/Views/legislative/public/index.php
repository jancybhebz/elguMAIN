<?= $this->extend('legislative/public/_layout') ?>
<?= $this->section('content') ?>

<ul class="nav nav-tabs mb-3">
    <li class="nav-item">
        <a class="nav-link <?= $activeTab !== 'hearings' ? 'active' : '' ?>" href="<?= site_url('ordinances') ?>">Enacted Ordinances &amp; Resolutions</a>
    </li>
    <li class="nav-item">
        <a class="nav-link <?= $activeTab === 'hearings' ? 'active' : '' ?>" href="<?= site_url('ordinances?tab=hearings') ?>">
            Upcoming Public Hearings <span class="badge bg-primary ms-1"><?= count($hearings) ?></span>
        </a>
    </li>
</ul>

<?php if ($activeTab === 'hearings'): ?>
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <h5 class="fw-semibold mb-3">Scheduled Committee Public Hearings</h5>
            <?php if (empty($hearings)): ?>
                <p class="text-muted mb-0">No upcoming public hearings are currently scheduled.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table table-hover align-middle">
                        <thead class="table-light">
                            <tr>
                                <th>Date</th>
                                <th>Venue</th>
                                <th>Committee</th>
                                <th>Measure</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($hearings as $h): ?>
                                <tr>
                                    <td class="fw-semibold"><?= esc($h['hearing_date']) ?></td>
                                    <td><?= esc($h['hearing_venue']) ?></td>
                                    <td><?= esc($h['committee_name']) ?></td>
                                    <td>
                                        <span class="badge bg-secondary me-1"><?= esc($h['docket_no'] ?: 'DRAFT') ?></span>
                                        <?= esc($h['measure_title']) ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
<?php else: ?>
    <div class="card border-0 shadow-sm mb-3">
        <div class="card-body">
            <form method="get" action="<?= site_url('ordinances') ?>" class="row g-2 align-items-end">
                <div class="col-md-6">
                    <label class="form-label small">Search Enacted Measures</label>
                    <input type="text" name="q" value="<?= esc($filterSearch ?? '') ?>" class="form-control" placeholder="Search by Ordinance No., Docket No., or Title...">
                </div>
                <div class="col-md-3">
                    <label class="form-label small">Type</label>
                    <select name="type" class="form-select">
                        <option value="">All Types</option>
                        <option value="Ordinance" <?= ($filterType ?? '') === 'Ordinance' ? 'selected' : '' ?>>Ordinance</option>
                        <option value="Resolution" <?= ($filterType ?? '') === 'Resolution' ? 'selected' : '' ?>>Resolution</option>
                    </select>
                </div>
                <div class="col-md-3 d-flex gap-2">
                    <button type="submit" class="btn btn-primary flex-grow-1">Search</button>
                    <a href="<?= site_url('ordinances') ?>" class="btn btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card border-0 shadow-sm">
        <div class="card-body p-0">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Enacted No.</th>
                            <th>Type</th>
                            <th>Title</th>
                            <th>Effectivity Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($measures)): ?>
                            <tr><td colspan="5" class="text-center text-muted py-4">No enacted ordinances or resolutions found.</td></tr>
                        <?php else: ?>
                            <?php foreach ($measures as $m): ?>
                                <tr>
                                    <td class="fw-bold"><?= esc($m['enacted_no']) ?></td>
                                    <td><span class="badge bg-light text-dark border"><?= esc($m['type']) ?></span></td>
                                    <td><?= esc($m['title']) ?></td>
                                    <td><?= esc($m['effectivity_date'] ?: '—') ?></td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a href="<?= site_url('ordinances/' . $m['id']) ?>" class="btn btn-outline-primary">Read</a>
                                            <a href="<?= site_url('ordinances/' . $m['id'] . '/pdf') ?>" class="btn btn-outline-dark" target="_blank">PDF</a>
                                            <?php if (! empty($m['short_token'])): ?>
                                                <a href="<?= site_url('ordinances/verify/' . $m['short_token']) ?>" class="btn btn-outline-success">Verify</a>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>
