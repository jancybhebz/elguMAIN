<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h1 class="h3 mb-0"><?= esc($title); ?></h1>
        <small class="text-muted">Live 3-second polling enabled · Quorum: <span id="rc-quorum"><?= (int) $session['quorum_count']; ?></span></small>
    </div>
    <a href="<?= base_url('legislative/sessions/' . $session['id']); ?>" class="btn btn-sm btn-outline-secondary">Back to Session</a>
</div>

<?= $this->include('legislative/_nav'); ?>

<?php if (in_array('legis.voting.manage', $legisPermissions ?? [], true)): ?>
<form method="post" action="<?= base_url('legislative/sessions/' . $session['id'] . '/set-active-vote'); ?>" class="card shadow-sm mb-3">
    <?= csrf_field(); ?>
    <div class="card-body row g-2 align-items-end">
        <div class="col-md-6">
            <label class="form-label small">Active Measure on the Floor</label>
            <select name="measure_id" class="form-select form-select-sm" required>
                <option value="">Select Calendared Measure...</option>
                <?php foreach ($agenda as $item): ?>
                    <option value="<?= (int) $item['measure_id']; ?>" <?= (int) ($session['active_measure_id'] ?? 0) === (int) $item['measure_id'] ? 'selected' : ''; ?>>
                        <?= esc($item['tracking_no'] . ' — ' . mb_strimwidth((string) $item['title'], 0, 50, '...')); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="col-md-4">
            <label class="form-label small">Voting Stage</label>
            <select name="vote_context" class="form-select form-select-sm" required>
                <option value="SECOND_READING" <?= ($session['active_vote_context'] ?? '') === 'SECOND_READING' ? 'selected' : ''; ?>>Second Reading</option>
                <option value="THIRD_READING" <?= ($session['active_vote_context'] ?? '') === 'THIRD_READING' ? 'selected' : ''; ?>>Third & Final Reading</option>
                <option value="VETO_OVERRIDE" <?= ($session['active_vote_context'] ?? '') === 'VETO_OVERRIDE' ? 'selected' : ''; ?>>Veto Override (2/3 of All Members)</option>
            </select>
        </div>
        <div class="col-md-2">
            <button type="submit" class="btn btn-sm btn-primary w-100">Open Floor Vote</button>
        </div>
    </div>
</form>
<?php endif; ?>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card shadow-sm mb-3">
            <div class="card-header fw-semibold d-flex justify-content-between">
                <span>Active Measure</span>
                <span id="rc-lock-badge" class="badge <?= ! empty($session['voting_locked']) ? 'bg-danger' : 'bg-success'; ?>">
                    <?= ! empty($session['voting_locked']) ? 'LOCKED' : 'OPEN'; ?>
                </span>
            </div>
            <div class="card-body">
                <h5 id="rc-measure-title"><?= $activeMeasure ? esc($activeMeasure['tracking_no'] . ' — ' . $activeMeasure['title']) : 'No active measure open for voting.'; ?></h5>
                <div class="text-muted small mb-3" id="rc-context"><?= esc((string) ($session['active_vote_context'] ?? '—')); ?></div>

                <?php if ($activeMeasure && empty($session['voting_locked']) && $session['status'] === 'ONGOING' && in_array('legis.voting.cast', $legisPermissions ?? [], true)): ?>
                    <form method="post" action="<?= base_url('legislative/sessions/' . $session['id'] . '/cast-vote'); ?>" class="mb-3">
                        <?= csrf_field(); ?>
                        <?php if (in_array('legis.voting.manage', $legisPermissions ?? [], true)): ?>
                            <div class="mb-2">
                                <label class="form-label small">Cast Vote For (Secretary Entry / Self)</label>
                                <select name="councilor_id" class="form-select form-select-sm">
                                    <?php foreach ($users as $u): ?>
                                        <option value="<?= (int) $u['id']; ?>" <?= (int) $u['id'] === $currentUserId ? 'selected' : ''; ?>>
                                            <?= esc($u['fullname']); ?><?= (int) $u['id'] === (int) $session['presiding_officer_id'] ? ' (Presiding Officer - Tiebreaker)' : ''; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endif; ?>
                        <div class="d-grid gap-2 d-md-flex">
                            <button type="submit" name="vote" value="AYE" class="btn btn-lg btn-success flex-fill">AYE</button>
                            <button type="submit" name="vote" value="NAY" class="btn btn-lg btn-danger flex-fill">NAY</button>
                            <button type="submit" name="vote" value="ABSTAIN" class="btn btn-lg btn-warning flex-fill">ABSTAIN</button>
                        </div>
                    </form>
                <?php endif; ?>

                <?php if ($activeMeasure && empty($session['voting_locked']) && in_array('legis.voting.manage', $legisPermissions ?? [], true)): ?>
                    <form method="post" action="<?= base_url('legislative/sessions/' . $session['id'] . '/lock-vote'); ?>">
                        <?= csrf_field(); ?>
                        <button type="submit" class="btn btn-dark w-100">Close & Lock Roll-Call Vote</button>
                    </form>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card shadow-sm">
            <div class="card-header fw-semibold">Live Roll-Call Tally</div>
            <div class="card-body">
                <div class="row text-center mb-3" id="rc-summary">
                    <div class="col-3"><div class="h3 text-success mb-0" id="rc-ayes"><?= (int) ($evaluation['ayes'] ?? 0); ?></div><small>AYE</small></div>
                    <div class="col-3"><div class="h3 text-danger mb-0" id="rc-nays"><?= (int) ($evaluation['nays'] ?? 0); ?></div><small>NAY</small></div>
                    <div class="col-3"><div class="h3 text-warning mb-0" id="rc-abstain"><?= (int) ($evaluation['abstain'] ?? 0); ?></div><small>ABSTAIN</small></div>
                    <div class="col-3"><div class="h3 text-primary mb-0" id="rc-req"><?= (int) ($evaluation['required'] ?? 0); ?></div><small>REQUIRED</small></div>
                </div>
                <table class="table table-sm" id="rc-votes-table">
                    <thead><tr><th>Councilor</th><th>Vote</th><th>Role</th></tr></thead>
                    <tbody>
                    <?php foreach ($votes as $v): ?>
                        <tr>
                            <td><?= esc($v['councilor_name'] ?? ('#' . $v['councilor_id'])); ?></td>
                            <td><span class="badge bg-secondary"><?= esc($v['vote']); ?></span></td>
                            <td><?= ! empty($v['is_tiebreaker']) ? 'Tie-Breaker' : 'Regular'; ?></td>
                        </tr>
                    <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<script <?= csp_script_nonce(); ?>>
(function () {
    const liveUrl = <?= json_encode(base_url('legislative/sessions/' . $session['id'] . '/live-state')); ?>;
    function refreshLive() {
        fetch(liveUrl, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(r => r.ok ? r.json() : null)
            .then(data => {
                if (!data || !data.success) return;
                document.getElementById('rc-quorum').textContent = data.quorum_count;
                const lockBadge = document.getElementById('rc-lock-badge');
                lockBadge.textContent = data.voting_locked ? 'LOCKED' : 'OPEN';
                lockBadge.className = 'badge ' + (data.voting_locked ? 'bg-danger' : 'bg-success');
                if (data.active_measure) {
                    document.getElementById('rc-measure-title').textContent = data.active_measure.tracking_no + ' — ' + data.active_measure.title;
                }
                document.getElementById('rc-context').textContent = data.active_vote_context || '—';
                if (data.evaluation) {
                    document.getElementById('rc-ayes').textContent = data.evaluation.ayes;
                    document.getElementById('rc-nays').textContent = data.evaluation.nays;
                    document.getElementById('rc-abstain').textContent = data.evaluation.abstain;
                    document.getElementById('rc-req').textContent = data.evaluation.required;
                }
                const tbody = document.querySelector('#rc-votes-table tbody');
                tbody.innerHTML = '';
                (data.votes || []).forEach(v => {
                    const tr = document.createElement('tr');
                    const td1 = document.createElement('td');
                    td1.textContent = v.councilor_name || ('#' + v.councilor_id);
                    const td2 = document.createElement('td');
                    const sp = document.createElement('span');
                    sp.className = 'badge bg-secondary';
                    sp.textContent = v.vote;
                    td2.appendChild(sp);
                    const td3 = document.createElement('td');
                    td3.textContent = Number(v.is_tiebreaker) === 1 ? 'Tie-Breaker' : 'Regular';
                    tr.append(td1, td2, td3);
                    tbody.appendChild(tr);
                });
            })
            .catch(() => {});
    }
    setInterval(refreshLive, 3000);
})();
</script>
<?= $this->endSection(); ?>
