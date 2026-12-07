<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?= $this->include('legislative/_nav') ?>

<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white">
        <h6 class="mb-0 fw-semibold">Executive (10-Day) &amp; Sangguniang Panlalawigan (30-Day) Transmittals</h6>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle data-table">
                <thead>
                    <tr>
                        <th>Measure</th>
                        <th>Target</th>
                        <th>Received</th>
                        <th>Deadline</th>
                        <th>Action Taken</th>
                        <th class="actions-column">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($transmittals as $tx): ?>
                        <tr>
                            <td>
                                <a href="<?= site_url('sb-legislative/measures/' . $tx['measure_id']) ?>" class="fw-semibold text-decoration-none">
                                    <?= esc($tx['docket_no']) ?>
                                </a>
                                <div class="small text-muted text-truncate" style="max-width: 260px;"><?= esc($tx['title']) ?></div>
                            </td>
                            <td><?= esc($tx['target']) ?></td>
                            <td><?= esc($tx['date_received']) ?></td>
                            <td>
                                <span class="badge <?= $tx['action_taken'] === 'Pending' && $tx['deadline_date'] < date('Y-m-d') ? 'bg-danger' : 'bg-light text-dark border' ?>">
                                    <?= esc($tx['deadline_date']) ?>
                                </span>
                            </td>
                            <td><span class="badge bg-secondary"><?= esc($tx['action_taken']) ?></span></td>
                            <td>
                                <?php if ($tx['target'] === 'Mayor' && $tx['action_taken'] === 'Pending'): ?>
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#mayorModal<?= (int) $tx['id'] ?>">Record Mayor Action</button>
                                <?php elseif ($tx['target'] === 'Sangguniang_Panlalawigan' && $tx['action_taken'] === 'Pending'): ?>
                                    <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#spModal<?= (int) $tx['id'] ?>">Record SP Action</button>
                                <?php else: ?>
                                    <span class="small text-muted"><?= esc($tx['reference_no'] ?: 'Completed') ?></span>
                                <?php endif; ?>
                            </td>
                        </tr>

                        <?php if ($tx['target'] === 'Mayor' && $tx['action_taken'] === 'Pending'): ?>
                            <div class="modal fade app-form-modal" id="mayorModal<?= (int) $tx['id'] ?>" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-md modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
                                    <div class="modal-content">
                                        <form method="post" action="<?= site_url('sb-legislative/transmittals/' . $tx['measure_id'] . '/mayor-action') ?>" enctype="multipart/form-data">
                                            <?= csrf_field() ?>
                                            <div class="modal-header">
                                                <h5 class="modal-title">Record Mayoral Action — <?= esc($tx['docket_no']) ?></h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <div class="mb-3">
                                                    <label class="form-label">Action <span class="text-danger">*</span></label>
                                                    <select name="action" class="form-select" required>
                                                        <option value="Approved">Approved</option>
                                                        <option value="Vetoed">Vetoed (Requires Veto Message PDF)</option>
                                                    </select>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Date Acted <span class="text-danger">*</span></label>
                                                    <input type="date" name="date_acted" value="<?= date('Y-m-d') ?>" class="form-control" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Written Veto Message PDF (Required if Vetoed)</label>
                                                    <input type="file" name="veto_file" accept="application/pdf" class="form-control">
                                                </div>
                                                <div>
                                                    <label class="form-label">Remarks</label>
                                                    <textarea name="remarks" rows="2" class="form-control"></textarea>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                                <button type="submit" class="btn btn-primary">Save Action</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php elseif ($tx['target'] === 'Sangguniang_Panlalawigan' && $tx['action_taken'] === 'Pending'): ?>
                            <div class="modal fade app-form-modal" id="spModal<?= (int) $tx['id'] ?>" tabindex="-1" aria-hidden="true">
                                <div class="modal-dialog modal-md modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
                                    <div class="modal-content">
                                        <form method="post" action="<?= site_url('sb-legislative/transmittals/' . $tx['measure_id'] . '/sp-action') ?>" enctype="multipart/form-data">
                                            <?= csrf_field() ?>
                                            <div class="modal-header">
                                                <h5 class="modal-title">Record SP Review — <?= esc($tx['docket_no']) ?></h5>
                                                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                            </div>
                                            <div class="modal-body">
                                                <div class="mb-3">
                                                    <label class="form-label">SP Action <span class="text-danger">*</span></label>
                                                    <select name="action" class="form-select" required>
                                                        <option value="Declared_Valid">Declared Valid</option>
                                                        <option value="Returned_Invalidated">Returned / Invalidated</option>
                                                    </select>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">SP Resolution No. <span class="text-danger">*</span></label>
                                                    <input type="text" name="reference_no" class="form-control" required placeholder="e.g. SP-RES-2026-102">
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">Date Acted <span class="text-danger">*</span></label>
                                                    <input type="date" name="date_acted" value="<?= date('Y-m-d') ?>" class="form-control" required>
                                                </div>
                                                <div class="mb-3">
                                                    <label class="form-label">SP Resolution PDF (Optional)</label>
                                                    <input type="file" name="sp_attachment" accept="application/pdf" class="form-control">
                                                </div>
                                                <div>
                                                    <label class="form-label">Remarks</label>
                                                    <textarea name="remarks" rows="2" class="form-control"></textarea>
                                                </div>
                                            </div>
                                            <div class="modal-footer">
                                                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                                <button type="submit" class="btn btn-primary">Save SP Review</button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-header bg-white">
        <h6 class="mb-0 fw-semibold">Post-Approval Pipeline (SP Transmittal, 21-Day Posting &amp; Enactment)</h6>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle data-table">
                <thead>
                    <tr>
                        <th>Docket No.</th>
                        <th>Title</th>
                        <th>Status</th>
                        <th>Posting Start</th>
                        <th class="actions-column">Next Step</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($postable as $pm): ?>
                        <tr>
                            <td class="fw-semibold"><?= esc($pm['docket_no']) ?></td>
                            <td class="text-truncate" style="max-width: 280px;"><?= esc($pm['title']) ?></td>
                            <td><span class="badge bg-secondary"><?= esc($pm['status']) ?></span></td>
                            <td><?= esc($pm['posting_start_date'] ?: '—') ?></td>
                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    <?php if (in_array($pm['status'], ['MAYOR_APPROVED', 'LAPSED_INTO_LAW', 'VETO_OVERRIDE_PASSED'], true)): ?>
                                        <form method="post" action="<?= site_url('sb-legislative/transmittals/' . $pm['id'] . '/sp') ?>">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-sm btn-outline-info">Transmit to SP</button>
                                        </form>
                                    <?php endif; ?>
                                    <?php if (in_array($pm['status'], ['SP_REVIEWED', 'VALID_BY_LAPSE', 'MAYOR_APPROVED', 'LAPSED_INTO_LAW', 'VETO_OVERRIDE_PASSED', 'ADOPTED'], true)): ?>
                                        <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#postingModal<?= (int) $pm['id'] ?>">Start 21-Day Posting</button>
                                    <?php endif; ?>
                                    <?php if ($pm['status'] === 'POSTING_PERIOD'): ?>
                                        <form method="post" action="<?= site_url('sb-legislative/transmittals/' . $pm['id'] . '/enact') ?>">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-sm btn-success">Finalize &amp; Enact</button>
                                        </form>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>

                        <div class="modal fade app-form-modal" id="postingModal<?= (int) $pm['id'] ?>" tabindex="-1" aria-hidden="true">
                            <div class="modal-dialog modal-md modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
                                <div class="modal-content">
                                    <form method="post" action="<?= site_url('sb-legislative/transmittals/' . $pm['id'] . '/posting') ?>">
                                        <?= csrf_field() ?>
                                        <div class="modal-header">
                                            <h5 class="modal-title">Start 21-Day Bulletin Posting — <?= esc($pm['docket_no']) ?></h5>
                                            <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                                        </div>
                                        <div class="modal-body">
                                            <div class="mb-3">
                                                <label class="form-label">Posting Start Date <span class="text-danger">*</span></label>
                                                <input type="date" name="posting_start_date" value="<?= date('Y-m-d') ?>" class="form-control" required>
                                            </div>
                                            <?php $reqPub = (int) $pm['is_penal'] === 1 || (int) $pm['is_tax'] === 1; ?>
                                            <div class="mb-3">
                                                <label class="form-label">Newspaper Name <?= $reqPub ? '<span class="text-danger">* (Required for Penal/Tax)</span>' : '' ?></label>
                                                <input type="text" name="newspaper_name" class="form-control" <?= $reqPub ? 'required' : '' ?>>
                                            </div>
                                            <div>
                                                <label class="form-label">Publication Date <?= $reqPub ? '<span class="text-danger">*</span>' : '' ?></label>
                                                <input type="date" name="publication_date" class="form-control" <?= $reqPub ? 'required' : '' ?>>
                                            </div>
                                        </div>
                                        <div class="modal-footer">
                                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                                            <button type="submit" class="btn btn-primary">Start Posting</button>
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
<?= $this->endSection() ?>
