<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h1 class="h3 mb-0"><?= esc($measure['tracking_no']); ?> <?= $measure['measure_no'] ? '— ' . esc($measure['measure_no']) : ''; ?></h1>
        <span class="badge bg-dark"><?= esc($measure['type']); ?></span>
        <span class="badge bg-primary"><?= esc($statusLabels[$measure['status']] ?? $measure['status']); ?></span>
        <?php if (! empty($measure['is_urgent'])): ?><span class="badge bg-danger">Certified Urgent</span><?php endif; ?>
        <?php if (! empty($measure['is_appropriation'])): ?><span class="badge bg-warning text-dark">Appropriation</span><?php endif; ?>
    </div>
    <div class="d-flex gap-2">
        <?php if (in_array('legis.measures.manage', $legisPermissions ?? [], true)): ?>
            <a href="<?= base_url('legislative/measures/' . $measure['id'] . '/edit'); ?>" class="btn btn-sm btn-outline-secondary">Edit</a>
        <?php endif; ?>
        <?php if (! empty($measure['final_pdf_path'])): ?>
            <a href="<?= base_url('legislative/measures/' . $measure['id'] . '/pdf'); ?>" class="btn btn-sm btn-success">Download Enacted PDF</a>
        <?php endif; ?>
        <?php if (! empty($measure['qr_hash'])): ?>
            <a href="<?= base_url('legislative/verify/' . $measure['qr_hash']); ?>" target="_blank" class="btn btn-sm btn-outline-info">Public QR Page</a>
        <?php endif; ?>
    </div>
</div>

<?= $this->include('legislative/_nav'); ?>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card shadow-sm mb-3">
            <div class="card-header fw-semibold">Measure Details</div>
            <div class="card-body">
                <h5><?= esc($measure['title']); ?></h5>
                <p class="text-muted small mb-3">
                    Principal Author: <strong><?= esc($measure['author_name'] ?? '—'); ?></strong>
                    <?php if (! empty($measure['co_author_names'])): ?>
                        · Co-Authors: <?= esc(implode(', ', $measure['co_author_names'])); ?>
                    <?php endif; ?>
                </p>
                <div class="border rounded p-3 bg-light">
                    <?= $measure['content_body']; ?>
                </div>
                <?php if (! empty($measure['attachment_path'])): ?>
                    <div class="mt-3">
                        <a href="<?= base_url('legislative/measures/' . $measure['id'] . '/attachment'); ?>" class="btn btn-sm btn-outline-primary">Download Supporting PDF Attachment</a>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="card shadow-sm mb-3">
            <div class="card-header fw-semibold">Committee Referrals & Reports</div>
            <div class="card-body">
                <?php if ($referrals !== []): ?>
                    <table class="table table-sm">
                        <thead><tr><th>Committee</th><th>Lead</th><th>Referred</th><th>Status</th><th>Files</th></tr></thead>
                        <tbody>
                        <?php foreach ($referrals as $r): ?>
                            <tr>
                                <td><?= esc($r['committee_name']); ?></td>
                                <td><?= ! empty($r['is_lead']) ? 'Lead' : 'Joint'; ?></td>
                                <td><?= esc($r['referred_date']); ?></td>
                                <td><span class="badge bg-secondary"><?= esc($r['report_status']); ?></span> <?= esc($r['report_no'] ?? ''); ?></td>
                                <td>
                                    <?php if (! empty($r['report_file_path'])): ?>
                                        <a href="<?= base_url('legislative/committees/referrals/' . $r['id'] . '/file/report'); ?>" class="btn btn-xs btn-outline-primary">Report PDF</a>
                                    <?php endif; ?>
                                    <?php if (! empty($r['minutes_file_path'])): ?>
                                        <a href="<?= base_url('legislative/committees/referrals/' . $r['id'] . '/file/minutes'); ?>" class="btn btn-xs btn-outline-secondary">Minutes PDF</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p class="text-muted small mb-2">No committee referrals recorded yet.</p>
                <?php endif; ?>

                <?php if (in_array('legis.committees.manage', $legisPermissions ?? [], true) && in_array($measure['status'], ['CALENDARED_1ST', 'IN_COMMITTEE'], true)): ?>
                    <form method="post" action="<?= base_url('legislative/committees/refer'); ?>" class="row g-2 mt-2">
                        <?= csrf_field(); ?>
                        <input type="hidden" name="measure_id" value="<?= (int) $measure['id']; ?>">
                        <div class="col-md-6">
                            <select name="committee_id" class="form-select form-select-sm" required>
                                <option value="">Refer to Committee...</option>
                                <?php foreach ($committees as $c): ?>
                                    <option value="<?= (int) $c['id']; ?>"><?= esc($c['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3 d-flex align-items-center">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="is_lead" value="1" checked id="ref-lead">
                                <label class="form-check-label small" for="ref-lead">Lead Committee</label>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <button type="submit" class="btn btn-sm btn-outline-primary w-100">Refer</button>
                        </div>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-4">
        <?php if ($measure['status'] === 'TRANSMITTED_MAYOR'): ?>
            <div class="card shadow-sm border-info mb-3">
                <div class="card-header bg-info text-dark fw-semibold">10-Day Municipal Mayor Action (RA 7160)</div>
                <div class="card-body">
                    <p class="mb-2">Elapsed: <strong><?= (int) $mayorTracker['days_elapsed']; ?></strong> days · Remaining: <strong><?= (int) $mayorTracker['days_remaining']; ?></strong> days</p>
                    <?php if ($mayorTracker['is_deemed_approved']): ?>
                        <div class="alert alert-danger py-2 small">10 days elapsed without action — <strong>Deemed Approved</strong> under RA 7160, Sec. 54.</div>
                    <?php endif; ?>
                    <?php if (in_array('legis.executive.act', $legisPermissions ?? [], true)): ?>
                        <form method="post" action="<?= base_url('legislative/measures/' . $measure['id'] . '/executive-action'); ?>">
                            <?= csrf_field(); ?>
                            <textarea name="remarks" class="form-control form-control-sm mb-2" rows="2" placeholder="Approval note or Veto message..."></textarea>
                            <div class="d-flex gap-2">
                                <button type="submit" name="decision" value="APPROVE" class="btn btn-sm btn-success w-50">Approve / Sign</button>
                                <button type="submit" name="decision" value="VETO" class="btn btn-sm btn-danger w-50">Veto</button>
                            </div>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($measure['type'] === 'ORDINANCE' && in_array($measure['status'], ['ENACTED', 'TRANSMITTED_SP'], true) && in_array('legis.executive.act', $legisPermissions ?? [], true)): ?>
            <div class="card shadow-sm border-secondary mb-3">
                <div class="card-header fw-semibold">Sangguniang Panlalawigan Review (Sec. 56)</div>
                <div class="card-body">
                    <?php if ($spTracker['is_overdue']): ?>
                        <div class="alert alert-warning py-2 small">Enacted <?= (int) $spTracker['days_since_enacted']; ?> days ago — SP transmittal exceeds 3-day window.</div>
                    <?php endif; ?>
                    <form method="post" action="<?= base_url('legislative/measures/' . $measure['id'] . '/sp-action'); ?>">
                        <?= csrf_field(); ?>
                        <input type="hidden" name="target_status" value="<?= $measure['status'] === 'ENACTED' ? 'TRANSMITTED_SP' : 'SP_APPROVED'; ?>">
                        <textarea name="sp_remarks" class="form-control form-control-sm mb-2" rows="2" placeholder="SP Resolution / Review remarks..."></textarea>
                        <button type="submit" class="btn btn-sm btn-outline-dark w-100">
                            <?= $measure['status'] === 'ENACTED' ? 'Mark Transmitted to SP' : 'Mark SP Review Approved'; ?>
                        </button>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <?php if ($nextStatuses !== [] && in_array('legis.measures.calendar', $legisPermissions ?? [], true)): ?>
            <div class="card shadow-sm mb-3">
                <div class="card-header fw-semibold">Workflow Transition</div>
                <div class="card-body">
                    <form method="post" action="<?= base_url('legislative/measures/' . $measure['id'] . '/transition'); ?>">
                        <?= csrf_field(); ?>
                        <select name="target_status" class="form-select form-select-sm mb-2" required>
                            <?php foreach ($nextStatuses as $st): ?>
                                <option value="<?= esc($st, 'attr'); ?>"><?= esc($statusLabels[$st] ?? $st); ?></option>
                            <?php endforeach; ?>
                        </select>
                        <textarea name="remarks" class="form-control form-control-sm mb-2" rows="2" placeholder="Transition remarks..."></textarea>
                        <button type="submit" class="btn btn-sm btn-primary w-100">Advance Stage</button>
                    </form>
                </div>
            </div>
        <?php endif; ?>

        <div class="card shadow-sm">
            <div class="card-header fw-semibold">Immutable Audit Trail</div>
            <div class="card-body p-0">
                <ul class="list-group list-group-flush small">
                    <?php foreach ($auditLogs as $log): ?>
                        <li class="list-group-item">
                            <div class="fw-semibold"><?= esc($log['action']); ?></div>
                            <div class="text-muted"><?= esc($log['actor_name'] ?? 'System'); ?> · <?= esc($log['created_at']); ?></div>
                            <?php if (! empty($log['remarks'])): ?>
                                <div class="mt-1"><?= esc($log['remarks']); ?></div>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection(); ?>
