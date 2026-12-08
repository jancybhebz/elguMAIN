<?php
/** @var array $pbxExt */
/** @var string $transport */
/** @var bool $canOriginate */
/** @var bool $enableScreenpop */
?>
<div id="pbxAgentDock"
     x-data="pbxAgentDock()"
     x-init="init()"
     class="position-fixed bottom-0 end-0 p-3"
     style="z-index: 1080; max-width: 360px;">

    <!-- Incoming Call Screen-Pop Toast -->
    <div class="card border-primary shadow-lg mb-2 d-none" id="pbxScreenpopCard" role="alert" aria-live="assertive">
        <div class="card-header bg-primary text-white d-flex justify-content-between align-items-center py-2">
            <span class="fw-semibold small"><i data-feather="phone-incoming" class="me-1" style="width:14px;height:14px;"></i> Incoming Call &middot; Ext <?= esc($pbxExt['pbx_extension']); ?></span>
            <button type="button" class="btn-close btn-close-white btn-sm" id="pbxDismissScreenpop" aria-label="Dismiss"></button>
        </div>
        <div class="card-body py-2 px-3 small">
            <div class="fw-bold fs-6" id="pbxPopCallerName">Caller</div>
            <div class="text-muted mb-1" id="pbxPopCallerNumber">—</div>
            <div class="d-flex justify-content-between align-items-center">
                <span class="badge bg-light text-dark border" id="pbxPopOffice">—</span>
                <a href="<?= base_url('admin/pbx/call-logs'); ?>" class="btn btn-outline-primary btn-sm py-0 px-2">Open Call Logs</a>
            </div>
        </div>
    </div>

    <!-- Compact Desk Status Pill -->
    <div class="bg-white border rounded-pill shadow-sm px-3 py-1 d-inline-flex align-items-center gap-2 small">
        <span class="rounded-circle bg-success d-inline-block" style="width:8px;height:8px;"></span>
        <span class="fw-semibold">PBX Ext <?= esc($pbxExt['pbx_extension']); ?></span>
        <?php if (! empty($pbxExt['office_code'])) : ?>
            <span class="badge bg-light text-dark border"><?= esc($pbxExt['office_code']); ?></span>
        <?php endif; ?>
        <a href="<?= base_url('admin/pbx/call-logs'); ?>" class="text-decoration-none" title="Call Logs">Logs</a>
    </div>
</div>

<script <?= csp_script_nonce() ?>>
(function () {
    const enableScreenpop = <?= $enableScreenpop ? 'true' : 'false'; ?>;
    const canOriginate = <?= $canOriginate ? 'true' : 'false'; ?>;
    const transport = <?= json_encode($transport); ?>;
    const csrfName = <?= json_encode(csrf_token()); ?>;
    const csrfCookie = <?= json_encode(config(\Config\Security::class)->cookieName); ?>;
    let csrfHash = <?= json_encode(csrf_hash()); ?>;

    function getLiveCsrf() {
        const prefix = csrfCookie + '=';
        const hit = document.cookie.split('; ').find(row => row.startsWith(prefix));
        if (hit) csrfHash = decodeURIComponent(hit.slice(prefix.length));
        return csrfHash;
    }

    function showScreenpop(call) {
        if (!call || !call.uniqueid) return;
        const card = document.getElementById('pbxScreenpopCard');
        if (!card) return;
        document.getElementById('pbxPopCallerName').textContent = call.caller_name || 'Unknown Caller';
        document.getElementById('pbxPopCallerNumber').textContent = call.caller_number || '—';
        document.getElementById('pbxPopOffice').textContent = call.office_name || call.office_code || ('Dialed ' + (call.dialed_number || ''));
        card.classList.remove('d-none');
    }

    document.getElementById('pbxDismissScreenpop')?.addEventListener('click', function () {
        document.getElementById('pbxScreenpopCard')?.classList.add('d-none');
    });

    if (enableScreenpop) {
        if (transport === 'sse' && typeof EventSource !== 'undefined') {
            const es = new EventSource('<?= base_url('admin/pbx/screenpop-stream'); ?>');
            es.addEventListener('screenpop', function (ev) {
                try { showScreenpop(JSON.parse(ev.data)); } catch (e) {}
            });
            es.addEventListener('disabled', function () { es.close(); });
        } else {
            setInterval(function () {
                fetch('<?= base_url('admin/pbx/screenpop-poll'); ?>', { headers: { 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(r => r.json())
                    .then(res => { if (res && res.call) showScreenpop(res.call); })
                    .catch(() => {});
            }, 5000);
        }
    }

    // Global click-to-call handler for [data-pbx-dial] buttons
    if (canOriginate) {
        document.addEventListener('click', function (e) {
            const btn = e.target.closest('[data-pbx-dial]');
            if (!btn) return;
            e.preventDefault();
            const target = btn.getAttribute('data-pbx-dial');
            if (!target) return;
            const body = new URLSearchParams();
            body.append(csrfName, getLiveCsrf());
            body.append('target_number', target);
            if (btn.getAttribute('data-pbx-ref-type')) body.append('ref_type', btn.getAttribute('data-pbx-ref-type'));
            if (btn.getAttribute('data-pbx-ref-id')) body.append('ref_id', btn.getAttribute('data-pbx-ref-id'));

            btn.disabled = true;
            fetch('<?= base_url('admin/pbx/originate'); ?>', {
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
                alert(res.message || (res.success ? 'Dialing extension...' : 'Failed to originate call.'));
            })
            .catch(() => alert('Unable to reach PBX originate endpoint.'))
            .finally(() => { btn.disabled = false; });
        });
    }
})();
</script>
