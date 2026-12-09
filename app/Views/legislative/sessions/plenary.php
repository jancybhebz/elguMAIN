<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?= $this->include('legislative/_nav') ?>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body d-flex flex-wrap justify-content-between align-items-center gap-3">
        <div>
            <h5 class="mb-0 fw-bold">Plenary Console — <?= esc($session['session_no']) ?></h5>
            <div class="small text-muted">
                Date: <?= esc($session['session_date']) ?> &middot;
                Session State: <span class="badge bg-primary"><?= esc($session['status']) ?></span>
            </div>
        </div>

        <!-- Quorum Gauge -->
        <div class="d-flex align-items-center gap-3">
            <div class="text-end">
                <div class="small text-muted">RA 7160 Sec. 53 Quorum (VM Excluded)</div>
                <div class="fw-bold <?= $quorum['has_quorum'] ? 'text-success' : 'text-danger' ?>">
                    <?= (int) $quorum['present_members'] ?> / <?= (int) $quorum['total_members'] ?> Present
                    (Need <?= (int) $quorum['quorum_required'] ?>)
                </div>
            </div>
            <form method="post" action="<?= site_url('sb-legislative/sessions/' . $session['id'] . '/status') ?>" class="d-flex gap-1">
                <?= csrf_field() ?>
                <select name="status" class="form-select form-select-sm">
                    <?php foreach (['SCHEDULED', 'IN_SESSION', 'VOTING_OPEN', 'VOTING_LOCKED', 'ADJOURNED'] as $st): ?>
                        <option value="<?= esc($st) ?>" <?= $session['status'] === $st ? 'selected' : '' ?>><?= esc($st) ?></option>
                    <?php endforeach; ?>
                </select>
                <button type="submit" class="btn btn-sm btn-dark">Set State</button>
            </form>
        </div>
    </div>
</div>

<!-- Roll Call Card -->
<div class="card border-0 shadow-sm mb-3">
    <div class="card-header bg-white d-flex justify-content-between align-items-center">
        <h6 class="mb-0 fw-semibold">Roll Call Attendance (Regular SB Councilors)</h6>
        <span class="badge <?= $quorum['has_quorum'] ? 'bg-success' : 'bg-danger' ?>">
            <?= $quorum['has_quorum'] ? 'QUORUM PRESENT' : 'NO QUORUM' ?>
        </span>
    </div>
    <div class="card-body">
        <form method="post" action="<?= site_url('sb-legislative/sessions/' . $session['id'] . '/status') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="update_roll_call" value="1">
            <div class="row g-2 mb-2">
                <?php if (empty($councilors)): ?>
                    <div class="col-12 small text-muted">No users with COUNCILOR role found. Assign COUNCILOR roles in User Management.</div>
                <?php else: ?>
                    <?php foreach ($councilors as $c): ?>
                        <div class="col-6 col-md-3">
                            <div class="form-check border rounded p-2">
                                <input class="form-check-input ms-1" type="checkbox" name="present_user_ids[]" value="<?= (int) $c['id'] ?>" id="rc<?= (int) $c['id'] ?>" <?= in_array((int) $c['id'], $presentIds, true) ? 'checked' : '' ?>>
                                <label class="form-check-label ms-2 small fw-semibold" for="rc<?= (int) $c['id'] ?>"><?= esc($c['fullname']) ?></label>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <button type="submit" class="btn btn-sm btn-outline-primary">Update Roll Call</button>
        </form>
    </div>
</div>

<!-- Slotted Measures Floor Workspace -->
<?php if (empty($slottedMeasures)): ?>
    <div class="alert alert-info">No measures are slotted in this session's Order of Business yet. Use the <a href="<?= site_url('sb-legislative/sessions/' . $session['id'] . '/builder') ?>">OoB Builder</a> first.</div>
<?php else: ?>
    <?php foreach ($slottedMeasures as $m): ?>
        <?php $eval = $m['vote_eval']; ?>
        <div class="card border-0 shadow-sm mb-3">
            <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                <div>
                    <span class="badge bg-dark me-1"><?= esc($m['type']) ?></span>
                    <span class="fw-bold"><?= esc($m['docket_no'] ?: 'Measure #' . $m['id']) ?></span>
                    <span class="badge bg-primary ms-1"><?= esc($m['status']) ?></span>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <?php if ($m['status'] === 'DOCKETED'): ?>
                        <form method="post" action="<?= site_url('sb-legislative/sessions/' . $session['id'] . '/transition') ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="measure_id" value="<?= (int) $m['id'] ?>">
                            <input type="hidden" name="target_status" value="FIRST_READING">
                            <button type="submit" class="btn btn-sm btn-primary">Call 1st Reading</button>
                        </form>
                    <?php elseif ($m['status'] === 'FIRST_READING'): ?>
                        <form method="post" action="<?= site_url('sb-legislative/sessions/' . $session['id'] . '/transition') ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="measure_id" value="<?= (int) $m['id'] ?>">
                            <input type="hidden" name="target_status" value="IN_COMMITTEE">
                            <button type="submit" class="btn btn-sm btn-info">Refer to Committee</button>
                        </form>
                    <?php elseif ($m['status'] === 'CALENDARED_2ND'): ?>
                        <form method="post" action="<?= site_url('sb-legislative/sessions/' . $session['id'] . '/transition') ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="measure_id" value="<?= (int) $m['id'] ?>">
                            <input type="hidden" name="target_status" value="SECOND_READING">
                            <button type="submit" class="btn btn-sm btn-primary">Open 2nd Reading</button>
                        </form>
                    <?php elseif ($m['status'] === 'SECOND_READING'): ?>
                        <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#amendModal<?= (int) $m['id'] ?>">Floor Amendment</button>
                        <?php if ($m['type'] === 'Resolution' && (int) $m['is_appropriation'] === 0 && (int) $m['is_penal'] === 0): ?>
                            <form method="post" action="<?= site_url('sb-legislative/sessions/' . $session['id'] . '/transition') ?>">
                                <?= csrf_field() ?>
                                <input type="hidden" name="measure_id" value="<?= (int) $m['id'] ?>">
                                <input type="hidden" name="target_status" value="ADOPTED">
                                <button type="submit" class="btn btn-sm btn-success">Adopt Resolution (2nd Reading)</button>
                            </form>
                        <?php endif; ?>
                        <form method="post" action="<?= site_url('sb-legislative/sessions/' . $session['id'] . '/transition') ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="measure_id" value="<?= (int) $m['id'] ?>">
                            <input type="hidden" name="target_status" value="THIRD_READING">
                            <button type="submit" class="btn btn-sm btn-warning">Freeze Clean Copy &rarr; 3rd Reading</button>
                        </form>
                    <?php elseif ($m['status'] === 'THIRD_READING'): ?>
                        <form method="post" action="<?= site_url('sb-legislative/sessions/' . $session['id'] . '/transition') ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="measure_id" value="<?= (int) $m['id'] ?>">
                            <input type="hidden" name="target_status" value="TRANSMITTED_MAYOR">
                            <button type="submit" class="btn btn-sm btn-success">Pass 3rd Reading &rarr; Transmit to Mayor</button>
                        </form>
                    <?php elseif ($m['status'] === 'VETOED'): ?>
                        <form method="post" action="<?= site_url('sb-legislative/sessions/' . $session['id'] . '/transition') ?>">
                            <?= csrf_field() ?>
                            <input type="hidden" name="measure_id" value="<?= (int) $m['id'] ?>">
                            <input type="hidden" name="target_status" value="VETO_OVERRIDE_PASSED">
                            <button type="submit" class="btn btn-sm btn-danger">Pass 2/3 Veto Override</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card-body">
                <p class="fw-semibold mb-2"><?= esc($m['title']) ?></p>

                <?php if ($m['status'] === 'THIRD_READING'): ?>
                    <div class="alert <?= $m['three_day']['satisfied'] ? 'alert-success' : 'alert-warning' ?> py-2 small">
                        <?= esc($m['three_day']['message']) ?>
                    </div>
                <?php endif; ?>

                <?php if (in_array($m['status'], ['SECOND_READING', 'THIRD_READING', 'VETOED'], true)): ?>
                    <div class="border rounded p-3 bg-light">
                        <div class="d-flex flex-wrap justify-content-between align-items-center mb-2">
                            <div>
                                <span class="fw-semibold small"><?= esc($eval['rule_label']) ?></span>
                                <span class="ms-2 badge <?= $eval['passed'] ? 'bg-success' : 'bg-secondary' ?>">
                                    Yes: <?= (int) $eval['effective_yes'] ?> / Need <?= (int) $eval['required_yes'] ?>
                                </span>
                            </div>
                            <div class="small text-muted">
                                Yes: <?= (int) $eval['yes'] ?> &middot; No: <?= (int) $eval['no'] ?> &middot; Abstain: <?= (int) $eval['abstain'] ?> &middot; Absent: <?= (int) $eval['absent'] ?>
                            </div>
                        </div>

                        <!-- Progress Bar -->
                        <?php $pct = $eval['required_yes'] > 0 ? min(100, (int) round(($eval['effective_yes'] / $eval['required_yes']) * 100)) : 0; ?>
                        <div class="progress mb-3" style="height: 10px;">
                            <div class="progress-bar <?= $eval['passed'] ? 'bg-success' : 'bg-primary' ?>" style="width: <?= $pct ?>%;"></div>
                        </div>

                        <!-- Nominal Voting Grid -->
                        <div class="row g-2">
                            <?php foreach ($councilors as $c): ?>
                                <div class="col-12 col-md-6 col-lg-4">
                                    <form method="post" action="<?= site_url('sb-legislative/sessions/' . $session['id'] . '/vote') ?>" class="d-flex align-items-center justify-content-between border bg-white rounded p-2">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="measure_id" value="<?= (int) $m['id'] ?>">
                                        <input type="hidden" name="reading_stage" value="<?= esc($m['reading_stage'], 'attr') ?>">
                                        <input type="hidden" name="user_id" value="<?= (int) $c['id'] ?>">
                                        <span class="small fw-semibold text-truncate me-2"><?= esc($c['fullname']) ?></span>
                                        <div class="btn-group btn-group-sm">
                                            <button type="submit" name="vote" value="Yes" class="btn btn-outline-success">Yes</button>
                                            <button type="submit" name="vote" value="No" class="btn btn-outline-danger">No</button>
                                            <button type="submit" name="vote" value="Abstain" class="btn btn-outline-secondary">Abs</button>
                                        </div>
                                    </form>
                                </div>
                            <?php endforeach; ?>
                        </div>

                        <!-- Conditional Vice Mayor Tie-Breaker Drawer -->
                        <?php if ($eval['tie_breaker_allowed'] && $eval['is_tied']): ?>
                            <div class="alert alert-warning mt-3 mb-0 d-flex justify-content-between align-items-center">
                                <div class="small fw-semibold">
                                    TIE DETECTED (<?= (int) $eval['yes'] ?> Yes vs <?= (int) $eval['no'] ?> No) — Vice Mayor Tie-Breaker Unlocked (Simple Majority Only)
                                </div>
                                <form method="post" action="<?= site_url('sb-legislative/sessions/' . $session['id'] . '/vote') ?>" class="d-flex gap-2">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="measure_id" value="<?= (int) $m['id'] ?>">
                                    <input type="hidden" name="reading_stage" value="<?= esc($m['reading_stage'], 'attr') ?>">
                                    <input type="hidden" name="user_id" value="<?= (int) $session['presiding_officer_id'] ?>">
                                    <input type="hidden" name="is_tie_breaker" value="1">
                                    <button type="submit" name="vote" value="Yes" class="btn btn-sm btn-success">Break Tie: YES</button>
                                    <button type="submit" name="vote" value="No" class="btn btn-sm btn-danger">Break Tie: NO</button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <!-- 2nd Reading Floor Amendment Modal -->
        <div class="modal fade app-form-modal" id="amendModal<?= (int) $m['id'] ?>" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
                <div class="modal-content">
                    <form method="post" action="<?= site_url('sb-legislative/sessions/' . $session['id'] . '/amendment') ?>">
                        <?= csrf_field() ?>
                        <input type="hidden" name="measure_id" value="<?= (int) $m['id'] ?>">
                        <div class="modal-header">
                            <h5 class="modal-title">2nd Reading Floor Amendment</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-3">
                                <label class="form-label">Amendment Remarks</label>
                                <input type="text" name="remarks" class="form-control" required placeholder="e.g. Amended Section 3 penalty clause">
                            </div>
                            <div>
                                <label class="form-label">Amended Measure Text (HTML)</label>
                                <textarea name="body_html" rows="10" class="form-control font-monospace" required><?= esc($m['latest_version']['body_html'] ?? '') ?></textarea>
                            </div>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                            <button type="submit" class="btn btn-primary">Save Floor Amendment</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
<?php endif; ?>
<?= $this->endSection() ?>
