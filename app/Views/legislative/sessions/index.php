<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h1 class="h3 mb-0"><?= esc($title); ?></h1>
        <small class="text-muted">Required Quorum: <strong><?= (int) $requiredQuorum; ?></strong> members present</small>
    </div>
</div>

<?= $this->include('legislative/_nav'); ?>

<div class="row g-3">
    <div class="col-lg-8">
        <div class="card shadow-sm">
            <div class="card-body table-responsive">
                <table class="table table-hover align-middle">
                    <thead><tr><th>Session No.</th><th>Type</th><th>Date</th><th>Presiding Officer</th><th>Quorum</th><th>Status</th><th></th></tr></thead>
                    <tbody>
                    <?php if ($sessions === []): ?>
                        <tr><td colspan="7" class="text-center text-muted py-3">No SB sessions recorded.</td></tr>
                    <?php else: foreach ($sessions as $s): ?>
                        <tr>
                            <td class="fw-semibold"><?= esc($s['session_no']); ?></td>
                            <td><?= esc($s['session_type']); ?></td>
                            <td><?= esc(date('M d, Y h:i A', strtotime((string) $s['session_date']))); ?></td>
                            <td><?= esc($s['presiding_officer_name'] ?? '—'); ?></td>
                            <td><?= (int) $s['quorum_count']; ?> / <?= (int) $requiredQuorum; ?></td>
                            <td><span class="badge <?= $s['status'] === 'ONGOING' ? 'bg-success' : ($s['status'] === 'ADJOURNED' ? 'bg-secondary' : 'bg-info text-dark'); ?>"><?= esc($s['status']); ?></span></td>
                            <td class="text-end">
                                <a href="<?= base_url('legislative/sessions/' . $s['id']); ?>" class="btn btn-sm btn-outline-primary">Agenda</a>
                                <a href="<?= base_url('legislative/sessions/' . $s['id'] . '/roll-call'); ?>" class="btn btn-sm btn-primary">Roll Call</a>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <?php if (in_array('legis.sessions.manage', $legisPermissions ?? [], true)): ?>
    <div class="col-lg-4">
        <form method="post" action="<?= base_url('legislative/sessions/store'); ?>" class="card shadow-sm">
            <?= csrf_field(); ?>
            <div class="card-header fw-semibold">Schedule SB Session</div>
            <div class="card-body">
                <div class="mb-2">
                    <label class="form-label small">Session No.</label>
                    <input type="text" name="session_no" class="form-control form-control-sm" placeholder="12th Regular Session" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small">Session Type</label>
                    <select name="session_type" class="form-select form-select-sm">
                        <option value="REGULAR">Regular Session</option>
                        <option value="SPECIAL">Special Session</option>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small">Date & Time</label>
                    <input type="datetime-local" name="session_date" class="form-control form-control-sm" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small">Venue</label>
                    <input type="text" name="venue" class="form-control form-control-sm" value="SB Session Hall">
                </div>
                <div class="mb-2">
                    <label class="form-label small">Presiding Officer (Vice Mayor)</label>
                    <select name="presiding_officer_id" class="form-select form-select-sm" required>
                        <option value="">Select Presiding Officer</option>
                        <?php foreach ($users as $u): ?>
                            <option value="<?= (int) $u['id']; ?>"><?= esc($u['fullname']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="card-footer">
                <button type="submit" class="btn btn-sm btn-primary w-100">Create Session</button>
            </div>
        </form>
    </div>
    <?php endif; ?>
</div>
<?= $this->endSection(); ?>
