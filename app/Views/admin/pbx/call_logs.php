<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h1 class="h3 mb-1">LGU Call Logs</h1>
        <p class="text-muted small mb-0">Municipal FreePBX CDR &amp; real-time webhook log with RA 10173 privacy masking.</p>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= base_url('admin/pbx/broadcasts'); ?>" class="btn btn-outline-secondary btn-sm">Broadcasts</a>
        <a href="<?= base_url('system-preferences#freepbx-integration'); ?>" class="btn btn-outline-primary btn-sm">PBX Settings</a>
    </div>
</div>

<!-- 4-Card KPI Strip -->
<div class="row g-3 mb-3">
    <div class="col-6 col-lg-3">
        <div class="card border h-100"><div class="card-body py-2 px-3">
            <div class="small text-muted">Total Calls (Scoped)</div>
            <div class="fs-4 fw-bold"><?= number_format($kpi['total'] ?? 0); ?></div>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card border h-100"><div class="card-body py-2 px-3">
            <div class="small text-muted">Answered</div>
            <div class="fs-4 fw-bold text-success"><?= number_format($kpi['answered'] ?? 0); ?></div>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card border h-100"><div class="card-body py-2 px-3">
            <div class="small text-muted">Unresolved Missed</div>
            <div class="fs-4 fw-bold text-danger"><?= number_format($kpi['missed_unresolved'] ?? 0); ?></div>
        </div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="card border h-100"><div class="card-body py-2 px-3">
            <div class="small text-muted">Avg Talk Time</div>
            <div class="fs-4 fw-bold"><?= (int) ($kpi['avg_billsec'] ?? 0); ?>s</div>
        </div></div>
    </div>
</div>

<!-- Quick Filters -->
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div class="btn-group btn-group-sm" role="group">
        <a href="<?= base_url('admin/pbx/call-logs'); ?>" class="btn <?= $activeFilter === '' ? 'btn-primary' : 'btn-outline-secondary'; ?>">All Calls</a>
        <a href="<?= base_url('admin/pbx/call-logs?filter=unresolved_missed'); ?>" class="btn <?= $activeFilter === 'unresolved_missed' ? 'btn-danger' : 'btn-outline-danger'; ?>">Unresolved Missed Calls</a>
    </div>
    <form method="get" action="<?= base_url('admin/pbx/call-logs'); ?>" class="d-flex gap-2">
        <?php if ($activeFilter !== '') : ?><input type="hidden" name="filter" value="<?= esc($activeFilter, 'attr'); ?>"><?php endif; ?>
        <select name="office" class="form-select form-select-sm" style="width:180px;">
            <option value="">All Offices</option>
            <?php foreach ($officeMappings as $m) : ?>
                <option value="<?= esc($m['office_code'], 'attr'); ?>" <?= $activeOffice === $m['office_code'] ? 'selected' : ''; ?>><?= esc($m['office_code'] . ' — ' . $m['office_name']); ?></option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="btn btn-sm btn-outline-secondary">Filter</button>
    </form>
</div>

<div class="card border">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-sm table-hover align-middle data-table" id="pbxCallLogsTable" width="100%">
                <thead>
                    <tr>
                        <th>Started</th>
                        <th>Dir</th>
                        <th>Caller</th>
                        <th>Dialed / Office</th>
                        <th>Duration</th>
                        <th>Disposition</th>
                        <th>Case Link</th>
                        <th class="actions-column">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($logs as $log) : ?>
                        <?php
                        $disp = strtoupper((string) ($log['disposition'] ?? 'UNKNOWN'));
                        $dispClass = match ($disp) {
                            'ANSWERED' => 'success',
                            'NO ANSWER', 'BUSY', 'FAILED' => 'danger',
                            default => 'secondary',
                        };
                        ?>
                        <tr data-log-id="<?= (int) $log['id']; ?>">
                            <td class="text-nowrap small"><?= esc($log['call_started_at']); ?></td>
                            <td><span class="badge bg-light text-dark border"><?= esc(ucfirst($log['call_direction'])); ?></span></td>
                            <td>
                                <span class="fw-semibold pbx-caller-num"><?= esc($log['display_caller_number']); ?></span>
                                <?php if (! empty($log['display_caller_name'])) : ?>
                                    <div class="small text-muted pbx-caller-name"><?= esc($log['display_caller_name']); ?></div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <code><?= esc($log['dialed_number']); ?></code>
                                <?php if (! empty($log['office_code'])) : ?>
                                    <span class="badge bg-info text-dark ms-1"><?= esc($log['office_code']); ?></span>
                                <?php endif; ?>
                            </td>
                            <td class="small"><?= (int) $log['billsec']; ?>s / <?= (int) $log['duration_sec']; ?>s</td>
                            <td><span class="badge bg-<?= $dispClass; ?>"><?= esc($disp); ?></span></td>
                            <td class="small">
                                <?php if (! empty($log['linked_reference_type'])) : ?>
                                    <span class="badge bg-primary"><?= esc($log['linked_reference_type'] . ' #' . $log['linked_reference_id']); ?></span>
                                <?php else : ?>
                                    <span class="text-muted">Unlinked</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-nowrap">
                                <?php if (! empty($log['_is_masked']) && $canUnmask) : ?>
                                    <button type="button" class="btn btn-outline-warning btn-sm btn-reveal-pii" data-id="<?= (int) $log['id']; ?>">Reveal</button>
                                <?php endif; ?>
                                <?php if (! empty($log['pbx_linkedid'])) : ?>
                                    <button type="button" class="btn btn-outline-secondary btn-sm btn-view-thread" data-linkedid="<?= esc($log['pbx_linkedid'], 'attr'); ?>">Thread</button>
                                <?php endif; ?>
                                <?php if (! empty($log['recording_file']) && $canPlayAudio) : ?>
                                    <button type="button" class="btn btn-outline-primary btn-sm btn-play-rec" data-id="<?= (int) $log['id']; ?>">Play</button>
                                <?php endif; ?>
                                <button type="button" class="btn btn-outline-success btn-sm btn-link-case" data-id="<?= (int) $log['id']; ?>">Link</button>
                                <?php if ($canOriginate && empty($log['_is_masked'])) : ?>
                                    <button type="button" class="btn btn-outline-dark btn-sm" data-pbx-dial="<?= esc($log['caller_number'], 'attr'); ?>" data-pbx-ref-type="call_log" data-pbx-ref-id="<?= (int) $log['id']; ?>">Dial</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Multi-Leg Thread Modal -->
<div class="modal fade app-form-modal" id="pbxThreadModal" tabindex="-1" aria-labelledby="pbxThreadModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="pbxThreadModalTitle">Call Thread Legs</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="pbxThreadBody">Loading...</div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Link / Convert Missed Call Modal -->
<div class="modal fade app-form-modal" id="pbxLinkCaseModal" tabindex="-1" aria-labelledby="pbxLinkCaseModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content">
            <form method="post" id="pbxLinkCaseForm" action="">
                <?= csrf_field(); ?>
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="pbxLinkCaseModalTitle">Link Call to Case / Ticket</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label" for="pbxLinkRefType">Module / Reference Type</label>
                        <select class="form-select" id="pbxLinkRefType" name="linked_reference_type" required>
                            <option value="miso_ticket">MISO Helpdesk Ticket</option>
                            <option value="cims_case">CIMS Citizen Request</option>
                            <option value="bplo_case">BPLO Compliance Case</option>
                            <option value="tdms_transaction">TDMS Transaction</option>
                            <option value="manual_followup">Manual Callback Follow-up</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="pbxLinkRefId">Reference Record ID</label>
                        <input type="number" min="1" class="form-control" id="pbxLinkRefId" name="linked_reference_id" required>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Link</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Audio Recording Player Modal -->
<div class="modal fade app-form-modal" id="pbxAudioModal" tabindex="-1" aria-labelledby="pbxAudioModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="pbxAudioModalTitle">Call Recording Playback</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body text-center">
                <audio id="pbxAudioPlayer" controls class="w-100" preload="metadata"></audio>
                <div class="small text-muted mt-2">Streamed via authenticated HTTP 206 byte-range endpoint.</div>
            </div>
        </div>
    </div>
</div>

<?= $this->endSection(); ?>
<?= $this->section('javascript'); ?>
<script <?= csp_script_nonce() ?>>
$(function () {
    const csrfName = <?= json_encode(csrf_token()); ?>;
    const csrfCookie = <?= json_encode(config(\Config\Security::class)->cookieName); ?>;
    let csrfHash = <?= json_encode(csrf_hash()); ?>;

    function getLiveCsrf() {
        const prefix = csrfCookie + '=';
        const hit = document.cookie.split('; ').find(row => row.startsWith(prefix));
        if (hit) csrfHash = decodeURIComponent(hit.slice(prefix.length));
        return csrfHash;
    }

    $(document).on('click', '.btn-reveal-pii', function () {
        const btn = $(this);
        const id = btn.data('id');
        const body = new URLSearchParams();
        body.append(csrfName, getLiveCsrf());

        fetch('<?= base_url('admin/pbx/call-logs'); ?>/' + id + '/reveal', {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/x-www-form-urlencoded' },
            body: body.toString()
        })
        .then(r => {
            const fresh = getLiveCsrf();
            document.querySelectorAll('input[name="' + csrfName + '"]').forEach(el => { el.value = fresh; });
            return r.json();
        })
        .then(res => {
            if (res.success) {
                const row = btn.closest('tr');
                row.find('.pbx-caller-num').text(res.caller_number || '');
                row.find('.pbx-caller-name').text(res.caller_name || '');
                btn.remove();
            } else {
                alert(res.message || 'Unable to reveal PII.');
            }
        });
    });

    $(document).on('click', '.btn-view-thread', function () {
        const linkedid = encodeURIComponent($(this).data('linkedid'));
        $('#pbxThreadBody').html('<div class="text-muted small">Loading call legs...</div>');
        const el = document.getElementById('pbxThreadModal');
        (bootstrap.Modal.getInstance(el) || new bootstrap.Modal(el)).show();

        fetch('<?= base_url('admin/pbx/call-logs/thread'); ?>/' + linkedid, { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(r => r.json())
            .then(res => {
                if (!res.legs || res.legs.length === 0) {
                    $('#pbxThreadBody').html('<div class="text-muted small">No legs found.</div>');
                    return;
                }
                let html = '<ul class="list-group list-group-flush small">';
                res.legs.forEach(l => {
                    html += `<li class="list-group-item d-flex justify-content-between">
                        <span><strong>${$('<span>').text(l.call_started_at).html()}</strong> &middot; ${$('<span>').text(l.caller_number).html()} &rarr; ${$('<span>').text(l.dialed_number).html()}</span>
                        <span class="badge bg-secondary">${$('<span>').text(l.disposition).html()} (${l.billsec}s)</span>
                    </li>`;
                });
                html += '</ul>';
                $('#pbxThreadBody').html(html);
            });
    });

    $(document).on('click', '.btn-link-case', function () {
        const id = $(this).data('id');
        $('#pbxLinkCaseForm').attr('action', '<?= base_url('admin/pbx/call-logs'); ?>/' + id + '/link');
        const el = document.getElementById('pbxLinkCaseModal');
        (bootstrap.Modal.getInstance(el) || new bootstrap.Modal(el)).show();
    });

    $(document).on('click', '.btn-play-rec', function () {
        const id = $(this).data('id');
        const player = document.getElementById('pbxAudioPlayer');
        player.src = '<?= base_url('admin/pbx/call-logs'); ?>/' + id + '/recording';
        const el = document.getElementById('pbxAudioModal');
        (bootstrap.Modal.getInstance(el) || new bootstrap.Modal(el)).show();
    });

    document.getElementById('pbxAudioModal')?.addEventListener('hidden.bs.modal', function () {
        const player = document.getElementById('pbxAudioPlayer');
        if (player) { player.pause(); player.src = ''; }
    });
});
</script>
<?= $this->endSection(); ?>
