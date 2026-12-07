<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?= $this->include('legislative/_nav') ?>

<div class="d-flex justify-content-between align-items-center mb-3">
    <h5 class="mb-0 fw-semibold">Sangguniang Bayan Sessions</h5>
    <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#scheduleSessionModal">+ Schedule Session</button>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle data-table">
                <thead>
                    <tr>
                        <th>Session No.</th>
                        <th>Date</th>
                        <th>Type</th>
                        <th>Presiding Officer</th>
                        <th>Status</th>
                        <th class="actions-column">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($sessions as $s): ?>
                        <tr>
                            <td class="fw-semibold"><?= esc($s['session_no']) ?></td>
                            <td><?= esc($s['session_date']) ?></td>
                            <td><?= esc($s['type']) ?></td>
                            <td><?= esc($s['presiding_officer_name'] ?? '—') ?></td>
                            <td><span class="badge bg-secondary"><?= esc($s['status']) ?></span></td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <a href="<?= site_url('sb-legislative/sessions/' . $s['id'] . '/builder') ?>" class="btn btn-outline-primary">OoB Builder</a>
                                    <a href="<?= site_url('sb-legislative/sessions/' . $s['id'] . '/plenary') ?>" class="btn btn-success">Plenary Console</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Schedule Session Modal -->
<div class="modal fade app-form-modal" id="scheduleSessionModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content">
            <form method="post" action="<?= site_url('sb-legislative/sessions/store') ?>">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title">Schedule SB Session</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Session No. <span class="text-danger">*</span></label>
                        <input type="text" name="session_no" class="form-control" required placeholder="e.g. 12th-SB-REG-2026-045">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Session Date <span class="text-danger">*</span></label>
                        <input type="date" name="session_date" value="<?= date('Y-m-d') ?>" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Type <span class="text-danger">*</span></label>
                        <select name="type" class="form-select" required>
                            <option value="Regular">Regular Session</option>
                            <option value="Special">Special Session</option>
                        </select>
                    </div>
                    <div>
                        <label class="form-label">Presiding Officer (Vice Mayor) <span class="text-danger">*</span></label>
                        <select name="presiding_officer_id" class="form-select" required>
                            <?php foreach ($users as $u): ?>
                                <option value="<?= (int) $u['id'] ?>" <?= (int) $u['id'] === (int) ($currentUserId ?? 0) ? 'selected' : '' ?>>
                                    <?= esc($u['fullname']) ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Create Session</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
