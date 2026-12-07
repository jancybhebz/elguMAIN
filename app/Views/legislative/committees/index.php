<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?= $this->include('legislative/_nav') ?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0 fw-semibold">Standing &amp; Special Committees</h5>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#referMeasureModal">Refer Measure</button>
        <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#committeeModal">+ Add Committee</button>
    </div>
</div>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle data-table">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Committee Name</th>
                        <th>Chairperson</th>
                        <th>Vice Chairperson</th>
                        <th>Mandatory</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($committees as $c): ?>
                        <tr>
                            <td class="fw-semibold"><?= esc($c['code']) ?></td>
                            <td><?= esc($c['name']) ?></td>
                            <td><?= esc($c['chair_name'] ?? 'Unassigned') ?></td>
                            <td><?= esc($c['vice_chair_name'] ?? 'Unassigned') ?></td>
                            <td><?= (int) $c['is_mandatory'] === 1 ? '<span class="badge bg-info text-dark">RA 7160</span>' : '<span class="badge bg-light text-dark border">Special</span>' ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white">
        <h6 class="mb-0 fw-semibold">Committee Referrals, Hearings &amp; Reports</h6>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle data-table">
                <thead>
                    <tr>
                        <th>Measure</th>
                        <th>Committee</th>
                        <th>Referral Date</th>
                        <th>Hearing</th>
                        <th>Report No.</th>
                        <th>Recommendation</th>
                        <th class="actions-column">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($committeeActions as $ca): ?>
                        <tr>
                            <td>
                                <a href="<?= site_url('sb-legislative/measures/' . $ca['measure_id']) ?>" class="fw-semibold text-decoration-none">
                                    <?= esc($ca['docket_no'] ?: 'DRAFT #' . $ca['measure_id']) ?>
                                </a>
                                <div class="small text-muted text-truncate" style="max-width: 240px;"><?= esc($ca['measure_title']) ?></div>
                            </td>
                            <td><?= esc($ca['committee_code']) ?> — <?= esc($ca['committee_name']) ?></td>
                            <td><?= esc($ca['referral_date']) ?></td>
                            <td class="small"><?= esc($ca['hearing_date'] ? $ca['hearing_date'] . ' @ ' . $ca['hearing_venue'] : 'Not scheduled') ?></td>
                            <td><?= esc($ca['report_no'] ?: '—') ?></td>
                            <td><span class="badge bg-secondary"><?= esc($ca['recommendation']) ?></span></td>
                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    <button type="button" class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#hearingModal<?= (int) $ca['id'] ?>">Hearing</button>
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#reportModal<?= (int) $ca['id'] ?>">Report PDF</button>
                                    <?php if ($ca['measure_status'] === 'IN_COMMITTEE' && ! empty($ca['report_file']) && in_array($ca['recommendation'], ['Approve', 'Amend'], true)): ?>
                                        <form method="post" action="<?= site_url('sb-legislative/committees/actions/' . $ca['id'] . '/calendar-2nd') ?>">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-sm btn-success">Calendar 2nd</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>

                        <!-- Hearing Modal -->
                        <div class="modal fade app-form-modal" id="hearingModal<?= (int) $ca['id'] ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-md modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
                                <div class="modal-content">
                                    <form method="post" action="<?= site_url('sb-legislative/committees/actions/' . $ca['id'] . '/hearing') ?>">
                                        <?= csrf_field() ?>
                                        <div class="modal-header">
                                            <h5 class="modal-title">Schedule Public Hearing</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="mb-3">
                                                <label class="form-label">Hearing Date</label>
                                                <input type="date" name="hearing_date" value="<?= esc($ca['hearing_date'] ?? '') ?>" class="form-control" required>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Venue</label>
                                                <input type="text" name="hearing_venue" value="<?= esc($ca['hearing_venue'] ?? 'SB Session Hall, Paete') ?>" class="form-control" required>
                                            </div>
                                            <div>
                                                <label class="form-label">Remarks</label>
                                                <textarea name="remarks" rows="2" class="form-control"><?= esc($ca['remarks'] ?? '') ?></textarea>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" class="btn btn-primary">Save Hearing</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>

                        <!-- Committee Report Modal -->
                        <div class="modal fade app-form-modal" id="reportModal<?= (int) $ca['id'] ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-md modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
                                <div class="modal-content">
                                    <form method="post" action="<?= site_url('sb-legislative/committees/actions/' . $ca['id'] . '/report') ?>" enctype="multipart/form-data">
                                        <?= csrf_field() ?>
                                        <div class="modal-header">
                                            <h5 class="modal-title">Upload Signed Committee Report</h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="mb-3">
                                                <label class="form-label">Recommendation <span class="text-danger">*</span></label>
                                                <select name="recommendation" class="form-select" required>
                                                    <option value="Approve">Approve (As Drafted)</option>
                                                    <option value="Amend">Amend (Requires Committee_Amended Version)</option>
                                                    <option value="Archive">Archive</option>
                                                </select>
                                            </div>
                                            <div class="mb-3">
                                                <label class="form-label">Signed Committee Report PDF <span class="text-danger">*</span></label>
                                                <input type="file" name="report_file" accept="application/pdf" class="form-control" required>
                                            </div>
                                            <div>
                                                <label class="form-label">Remarks</label>
                                                <textarea name="remarks" rows="2" class="form-control"></textarea>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" class="btn btn-primary">Upload Report</button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Committee Modal -->
<div class="modal fade app-form-modal" id="committeeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content">
            <form method="post" action="<?= site_url('sb-legislative/committees/store') ?>">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title">Add Legislative Committee</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Committee Code <span class="text-danger">*</span></label>
                        <input type="text" name="code" class="form-control" required placeholder="e.g. TOUR-COM">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Committee Name <span class="text-danger">*</span></label>
                        <input type="text" name="name" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Chairperson</label>
                        <select name="chair_user_id" class="form-select">
                            <option value="">-- Unassigned --</option>
                            <?php foreach ($users as $u): ?>
                                <option value="<?= (int) $u['id'] ?>"><?= esc($u['fullname']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Vice Chairperson</label>
                        <select name="vice_chair_user_id" class="form-select">
                            <option value="">-- Unassigned --</option>
                            <?php foreach ($users as $u): ?>
                                <option value="<?= (int) $u['id'] ?>"><?= esc($u['fullname']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Committee</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Refer Measure Modal -->
<div class="modal fade app-form-modal" id="referMeasureModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content">
            <form method="post" action="<?= site_url('sb-legislative/committees/refer') ?>">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title">Refer Measure to Committee</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Measure <span class="text-danger">*</span></label>
                        <select name="measure_id" class="form-select" required>
                            <?php foreach ($referrable as $rm): ?>
                                <option value="<?= (int) $rm['id'] ?>"><?= esc($rm['docket_no'] ?: 'DRAFT #' . $rm['id']) ?> — <?= esc(mb_substr($rm['title'], 0, 70)) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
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
