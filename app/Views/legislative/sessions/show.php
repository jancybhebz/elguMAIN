<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h1 class="h3 mb-0"><?= esc($session['session_no']); ?></h1>
        <small class="text-muted">
            <?= esc($session['session_type']); ?> · <?= esc(date('M d, Y h:i A', strtotime((string) $session['session_date']))); ?> · <?= esc($session['venue'] ?? 'SB Session Hall'); ?>
        </small>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= base_url('legislative/sessions/' . $session['id'] . '/roll-call'); ?>" class="btn btn-sm btn-primary">Live Roll-Call Voting</a>
        <a href="<?= base_url('legislative/sessions/' . $session['id'] . '/minutes-pdf'); ?>" class="btn btn-sm btn-outline-secondary">Generate Minutes PDF</a>
        <?php if (in_array('legis.sessions.manage', $legisPermissions ?? [], true)): ?>
            <form method="post" action="<?= base_url('legislative/sessions/' . $session['id'] . '/status'); ?>" class="d-inline">
                <?= csrf_field(); ?>
                <?php if ($session['status'] === 'SCHEDULED'): ?>
                    <button type="submit" name="status" value="ONGOING" class="btn btn-sm btn-success">Open Session</button>
                <?php elseif ($session['status'] === 'ONGOING'): ?>
                    <button type="submit" name="status" value="ADJOURNED" class="btn btn-sm btn-danger">Adjourn Session</button>
                <?php endif; ?>
            </form>
        <?php endif; ?>
    </div>
</div>

<?= $this->include('legislative/_nav'); ?>

<div class="alert <?= $hasQuorum ? 'alert-success' : 'alert-warning'; ?> py-2">
    Quorum Tracker: <strong><?= (int) $session['quorum_count']; ?></strong> present / <strong><?= (int) $requiredQuorum; ?></strong> required
    (<?= $hasQuorum ? 'Quorum Met' : 'No Quorum Yet'; ?>) · Session Status: <strong><?= esc($session['status']); ?></strong>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card shadow-sm mb-3">
            <div class="card-header fw-semibold">Order of Business (Session Agenda)</div>
            <div class="card-body p-0">
                <table class="table table-sm mb-0 align-middle">
                    <thead><tr><th>Section</th><th>Measure</th><th>Floor Action Note</th><th></th></tr></thead>
                    <tbody>
                    <?php if ($agenda === []): ?>
                        <tr><td colspan="4" class="text-center text-muted py-3">No items on the Order of Business.</td></tr>
                    <?php else: foreach ($agenda as $item): ?>
                        <tr>
                            <td><span class="badge bg-secondary"><?= esc($item['order_section']); ?></span> #<?= (int) $item['sequence_no']; ?></td>
                            <td>
                                <a href="<?= base_url('legislative/measures/' . $item['measure_id']); ?>" class="fw-semibold"><?= esc($item['tracking_no']); ?></a>
                                <div class="small text-muted"><?= esc(mb_strimwidth((string) $item['title'], 0, 50, '...')); ?></div>
                            </td>
                            <td>
                                <form method="post" action="<?= base_url('legislative/sessions/' . $session['id'] . '/agenda/' . $item['id'] . '/note'); ?>" class="d-flex gap-1">
                                    <?= csrf_field(); ?>
                                    <input type="text" name="floor_action_note" class="form-control form-control-sm" value="<?= esc((string) ($item['floor_action_note'] ?? ''), 'attr'); ?>" placeholder="Floor action...">
                                    <button type="submit" class="btn btn-xs btn-outline-primary">Save</button>
                                </form>
                            </td>
                            <td>
                                <?php if (in_array('legis.sessions.manage', $legisPermissions ?? [], true)): ?>
                                    <form method="post" action="<?= base_url('legislative/sessions/' . $session['id'] . '/agenda/' . $item['id'] . '/delete'); ?>">
                                        <?= csrf_field(); ?>
                                        <button type="submit" class="btn btn-xs btn-outline-danger">&times;</button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; endif; ?>
                    </tbody>
                </table>
            </div>
            <?php if (in_array('legis.sessions.manage', $legisPermissions ?? [], true)): ?>
            <div class="card-footer">
                <form method="post" action="<?= base_url('legislative/sessions/' . $session['id'] . '/agenda'); ?>" class="row g-2">
                    <?= csrf_field(); ?>
                    <div class="col-md-5">
                        <select name="measure_id" class="form-select form-select-sm" required>
                            <option value="">Add Measure to Agenda...</option>
                            <?php foreach ($calendarMeasures as $cm): ?>
                                <option value="<?= (int) $cm['id']; ?>"><?= esc($cm['tracking_no'] . ' — ' . mb_strimwidth((string) $cm['title'], 0, 35, '...')); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <select name="order_section" class="form-select form-select-sm" required>
                            <option value="FIRST_READING">First Reading</option>
                            <option value="COMMITTEE_REPORTS">Committee Reports</option>
                            <option value="UNFINISHED_BUSINESS">Unfinished Business</option>
                            <option value="SECOND_READING">Second Reading</option>
                            <option value="THIRD_READING">Third Reading</option>
                        </select>
                    </div>
                    <div class="col-md-1">
                        <input type="number" name="sequence_no" class="form-control form-control-sm" value="1" min="1">
                    </div>
                    <div class="col-md-2">
                        <button type="submit" class="btn btn-sm btn-primary w-100">Add</button>
                    </div>
                </form>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-lg-5">
        <form method="post" action="<?= base_url('legislative/sessions/' . $session['id'] . '/attendance'); ?>" class="card shadow-sm">
            <?= csrf_field(); ?>
            <div class="card-header fw-semibold">Attendance & Quorum Roll</div>
            <div class="card-body p-0" style="max-height: 420px; overflow-y: auto;">
                <?php
                $attMap = [];
                foreach ($attendance as $a) {
                    $attMap[(int) ($a['user_id'] ?? 0)] = $a['status'] ?? 'ABSENT';
                }
                ?>
                <table class="table table-sm mb-0">
                    <thead><tr><th>Member</th><th>Status</th></tr></thead>
                    <tbody>
                    <?php foreach ($users as $u): ?>
                        <?php $st = $attMap[(int) $u['id']] ?? 'ABSENT'; ?>
                        <tr>
                            <td><?= esc($u['fullname']); ?> <small class="text-muted">(<?= esc($u['role_name'] ?? 'Staff'); ?>)</small></td>
                            <td>
                                <select name="attendance_status[<?= (int) $u['id']; ?>]" class="form-select form-select-sm">
                                    <option value="PRESENT" <?= $st === 'PRESENT' ? 'selected' : ''; ?>>PRESENT</option>
                                    <option value="ABSENT" <?= $st === 'ABSENT' ? 'selected' : ''; ?>>ABSENT</option>
                                    <option value="ON_LEAVE" <?= $st === 'ON_LEAVE' ? 'selected' : ''; ?>>ON LEAVE</option>
                                </select>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php if (in_array('legis.sessions.manage', $legisPermissions ?? [], true)): ?>
                <div class="card-footer text-end">
                    <button type="submit" class="btn btn-sm btn-primary">Save Attendance & Recalculate Quorum</button>
                </div>
            <?php endif; ?>
        </form>
    </div>
</div>
<?= $this->endSection(); ?>
