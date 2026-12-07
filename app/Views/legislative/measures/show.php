<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?= $this->include('legislative/_nav') ?>

<div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-3">
    <div>
        <div class="d-flex align-items-center gap-2 mb-1">
            <span class="badge bg-dark"><?= esc($measure['type']) ?></span>
            <span class="badge bg-primary"><?= esc($measure['status']) ?></span>
            <?php if ((int) $measure['is_urgent'] === 1): ?><span class="badge bg-danger">URGENT (3-Day Rule Waived)</span><?php endif; ?>
            <?php if ((int) $measure['is_appropriation'] === 1): ?><span class="badge bg-warning text-dark">Appropriation</span><?php endif; ?>
            <?php if ((int) $measure['is_penal'] === 1): ?><span class="badge bg-secondary">Penal</span><?php endif; ?>
            <?php if ((int) $measure['is_tax'] === 1): ?><span class="badge bg-info text-dark">Tax / Loan</span><?php endif; ?>
        </div>
        <h5 class="fw-bold mb-1"><?= esc($measure['enacted_no'] ?: ($measure['docket_no'] ?: 'DRAFT #' . $measure['id'])) ?></h5>
        <p class="mb-0 text-muted"><?= esc($measure['title']) ?></p>
    </div>

    <div class="d-flex flex-wrap gap-2">
        <a href="<?= site_url('sb-legislative/measures/' . $measure['id'] . '/edit') ?>" class="btn btn-sm btn-outline-primary">Edit / New Version</a>
        <a href="<?= site_url('sb-legislative/measures/' . $measure['id'] . '/diff') ?>" class="btn btn-sm btn-outline-secondary">Compare Versions</a>
        <?php if ($measure['status'] === 'DRAFT'): ?>
            <form method="post" action="<?= site_url('sb-legislative/measures/' . $measure['id'] . '/docket') ?>" data-confirm="Assign official docket number and lock DRAFT status?">
                <?= csrf_field() ?>
                <button type="submit" class="btn btn-sm btn-success">Docket Measure</button>
            </form>
        <?php endif; ?>
        <button type="button" class="btn btn-sm btn-outline-danger" data-bs-toggle="modal" data-bs-target="#urgencyModal">Attach Urgency Cert</button>
        <button type="button" class="btn btn-sm btn-outline-info" data-bs-toggle="modal" data-bs-target="#referCommitteeModal">Refer to Committee</button>
        <?php if (! empty($measure['enacted_no']) || ! empty($measure['docket_no'])): ?>
            <a href="<?= site_url('sb-legislative/measures/' . $measure['id'] . '/pdf') ?>" class="btn btn-sm btn-dark" target="_blank">Export PDF</a>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white d-flex justify-content-between align-items-center">
                <h6 class="mb-0 fw-semibold">Latest Version Text</h6>
                <?php if (! empty($versions)): ?>
                    <span class="badge bg-light text-dark border">v<?= (int) $versions[0]['version_no'] ?> &middot; <?= esc($versions[0]['stage']) ?></span>
                <?php endif; ?>
            </div>
            <div class="card-body">
                <?= $versions[0]['body_html'] ?? '<p class="text-muted">No text body recorded.</p>' ?>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white">
                <h6 class="mb-0 fw-semibold">Committee Referrals &amp; Reports</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th>Committee</th>
                                <th>Referred</th>
                                <th>Hearing</th>
                                <th>Report No.</th>
                                <th>Recommendation</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($committeeActions)): ?>
                                <tr><td colspan="6" class="text-center text-muted py-3">Not yet referred to any committee.</td></tr>
                            <?php else: ?>
                                <?php foreach ($committeeActions as $ca): ?>
                                    <tr>
                                        <td class="fw-semibold"><?= esc($ca['committee_name']) ?></td>
                                        <td><?= esc($ca['referral_date']) ?></td>
                                        <td><?= esc($ca['hearing_date'] ? $ca['hearing_date'] . ' (' . $ca['hearing_venue'] . ')' : '—') ?></td>
                                        <td><?= esc($ca['report_no'] ?: '—') ?></td>
                                        <td><span class="badge bg-secondary"><?= esc($ca['recommendation']) ?></span></td>
                                        <td>
                                            <?php if ($measure['status'] === 'IN_COMMITTEE' && ! empty($ca['report_file']) && in_array($ca['recommendation'], ['Approve', 'Amend'], true)): ?>
                                                <form method="post" action="<?= site_url('sb-legislative/committees/actions/' . $ca['id'] . '/calendar-2nd') ?>">
                                                    <?= csrf_field() ?>
                                                    <button type="submit" class="btn btn-xs btn-sm btn-primary">Calendar 2nd Reading</button>
                                                </form>
                                            <?php else: ?>
                                                <a href="<?= site_url('sb-legislative/committees') ?>" class="btn btn-sm btn-outline-secondary">Manage</a>
                                            <?php endif; ?>
                                        </td>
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
            <div class="card-header bg-white"><h6 class="mb-0 fw-semibold">Authors &amp; Sponsors</h6></div>
            <div class="card-body">
                <ul class="list-unstyled mb-0">
                    <?php foreach ($authors as $a): ?>
                        <li class="mb-1">
                            <strong><?= esc($a['fullname']) ?></strong>
                            <span class="badge bg-light text-dark border ms-1"><?= esc($a['role']) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>

        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white"><h6 class="mb-0 fw-semibold">Version Snapshots</h6></div>
            <div class="card-body">
                <ul class="list-group list-group-flush">
                    <?php foreach ($versions as $v): ?>
                        <li class="list-group-item px-0 d-flex justify-content-between align-items-center">
                            <div>
                                <div class="fw-semibold small">v<?= (int) $v['version_no'] ?> — <?= esc($v['stage']) ?></div>
                                <div class="small text-muted"><?= esc($v['remarks'] ?: '—') ?></div>
                            </div>
                            <span class="small text-muted"><?= esc($v['created_at']) ?></span>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>

        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white"><h6 class="mb-0 fw-semibold">Immutable Audit Trail</h6></div>
            <div class="card-body" style="max-height: 280px; overflow-y: auto;">
                <?php foreach ($auditLogs as $log): ?>
                    <div class="border-bottom pb-2 mb-2 small">
                        <div class="fw-semibold">
                            <?= esc($log['from_status']) ?> &rarr;
                            <span class="<?= $log['to_status'] === 'BLOCKED_ATTEMPT' ? 'text-danger' : 'text-primary' ?>">
                                <?= esc($log['to_status']) ?>
                            </span>
                        </div>
                        <div class="text-muted"><?= esc($log['actor_name'] ?? 'System') ?> &middot; <?= esc($log['created_at']) ?></div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
</div>

<!-- Urgency Certification Modal -->
<div class="modal fade app-form-modal" id="urgencyModal" tabindex="-1" aria-labelledby="urgencyModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content">
            <form method="post" action="<?= site_url('sb-legislative/measures/' . $measure['id'] . '/urgency') ?>" enctype="multipart/form-data">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title" id="urgencyModalLabel">Attach Mayor's Certification of Urgency</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted">Waives the RA 7160 3-Day Clean Copy waiting period before 3rd Reading.</p>
                    <label class="form-label">Signed Certification PDF <span class="text-danger">*</span></label>
                    <input type="file" name="urgency_cert_file" accept="application/pdf" class="form-control" required>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Certify Urgent</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Refer to Committee Modal -->
<div class="modal fade app-form-modal" id="referCommitteeModal" tabindex="-1" aria-labelledby="referCommitteeModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content">
            <form method="post" action="<?= site_url('sb-legislative/committees/refer') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="measure_id" value="<?= (int) $measure['id'] ?>">
                <div class="modal-header">
                    <h5 class="modal-title" id="referCommitteeModalLabel">Refer Measure to Committee</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Committee <span class="text-danger">*</span></label>
                        <select name="committee_id" class="form-select" required>
                            <?php foreach ($committees as $c): ?>
                                <option value="<?= (int) $c['id'] ?>"><?= esc($c['code']) ?> — <?= esc($c['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Referral Date <span class="text-danger">*</span></label>
                        <input type="date" name="referral_date" value="<?= date('Y-m-d') ?>" class="form-control" required>
                    </div>
                    <div>
                        <label class="form-label">Remarks</label>
                        <textarea name="remarks" rows="2" class="form-control"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Refer Measure</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
