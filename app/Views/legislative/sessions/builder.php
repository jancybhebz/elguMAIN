<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?= $this->include('legislative/_nav') ?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h5 class="mb-0 fw-semibold">Order of Business Builder — <?= esc($session['session_no']) ?></h5>
        <div class="small text-muted">Session Date: <?= esc($session['session_date']) ?> &middot; Status: <span class="badge bg-secondary"><?= esc($session['status']) ?></span></div>
    </div>
    <div class="d-flex gap-2">
        <button type="button" class="btn btn-sm btn-primary" id="saveOobBtn">Save Order of Business</button>
        <a href="<?= site_url('sb-legislative/sessions/' . $session['id'] . '/plenary') ?>" class="btn btn-sm btn-success">Open Plenary Console</a>
    </div>
</div>

<div id="oobAlert" class="alert d-none"></div>

<div class="row g-3">
    <!-- Pane 1: Available Measures Pool -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white">
                <h6 class="mb-0 fw-semibold">1. Available Measures Pool</h6>
                <div class="small text-muted">Drag measures into any parliamentary section</div>
            </div>
            <div class="card-body p-2" id="measurePool" style="max-height: 680px; overflow-y: auto;">
                <?php foreach ($measures as $m): ?>
                    <?php $td = $m['three_day'] ?? ['satisfied' => false, 'message' => '']; ?>
                    <div class="card mb-2 border oob-item" draggable="true"
                         data-measure-id="<?= (int) $m['id'] ?>"
                         data-docket="<?= esc($m['docket_no'] ?: 'DRAFT #' . $m['id'], 'attr') ?>"
                         data-title="<?= esc($m['title'], 'attr') ?>"
                         data-status="<?= esc($m['status'], 'attr') ?>"
                         data-three-day="<?= $td['satisfied'] ? '1' : '0' ?>"
                         data-three-day-msg="<?= esc($td['message'], 'attr') ?>">
                        <div class="card-body p-2">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="fw-semibold small"><?= esc($m['docket_no'] ?: 'DRAFT #' . $m['id']) ?></span>
                                <span class="badge bg-secondary"><?= esc($m['status']) ?></span>
                            </div>
                            <div class="small text-truncate mt-1"><?= esc($m['title']) ?></div>
                            <div class="mt-1 d-flex flex-wrap gap-1">
                                <?php if ((int) $m['is_urgent'] === 1): ?>
                                    <span class="badge bg-danger">URGENT</span>
                                <?php endif; ?>
                                <?php if ($m['status'] === 'THIRD_READING'): ?>
                                    <span class="badge <?= $td['satisfied'] ? 'bg-success' : 'bg-warning text-dark' ?>">
                                        <?= $td['satisfied'] ? '3-Day Rule OK' : '3-Day Rule Blocked' ?>
                                    </span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Pane 2: 10 Parliamentary Sections -->
    <div class="col-lg-5">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white">
                <h6 class="mb-0 fw-semibold">2. Parliamentary Sections (1–10)</h6>
            </div>
            <div class="card-body p-2" style="max-height: 680px; overflow-y: auto;">
                <?php foreach ($sections as $secKey => $secTitle): ?>
                    <div class="border rounded p-2 mb-2 bg-light">
                        <div class="fw-semibold small mb-2"><?= esc($secTitle) ?></div>
                        <div class="oob-dropzone min-vh-0 p-2 bg-white border rounded" data-section="<?= esc($secKey, 'attr') ?>" style="min-height: 44px;">
                            <?php foreach ((array) ($oob['sections'][$secKey] ?? []) as $slot): ?>
                                <?php
                                $mid = is_array($slot) ? (int) ($slot['measure_id'] ?? 0) : (int) $slot;
                                $m   = $measureMap[$mid] ?? null;
                                if (! $m) continue;
                                $td  = $m['three_day'] ?? ['satisfied' => false, 'message' => ''];
                                ?>
                                <div class="card mb-1 border oob-item" draggable="true"
                                     data-measure-id="<?= (int) $m['id'] ?>"
                                     data-docket="<?= esc($m['docket_no'] ?: 'DRAFT #' . $m['id'], 'attr') ?>"
                                     data-title="<?= esc($m['title'], 'attr') ?>"
                                     data-status="<?= esc($m['status'], 'attr') ?>"
                                     data-three-day="<?= $td['satisfied'] ? '1' : '0' ?>"
                                     data-three-day-msg="<?= esc($td['message'], 'attr') ?>">
                                    <div class="card-body p-2 d-flex justify-content-between align-items-center">
                                        <div>
                                            <span class="fw-semibold small"><?= esc($m['docket_no'] ?: 'DRAFT #' . $m['id']) ?></span>
                                            <span class="badge bg-secondary ms-1"><?= esc($m['status']) ?></span>
                                            <div class="small text-muted text-truncate" style="max-width: 220px;"><?= esc($m['title']) ?></div>
                                        </div>
                                        <button type="button" class="btn btn-sm btn-outline-danger oob-remove">&times;</button>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Pane 3: Measure & 3-Day Rule Inspector -->
    <div class="col-lg-3">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white">
                <h6 class="mb-0 fw-semibold">3. Inspector &amp; 3-Day Rule</h6>
            </div>
            <div class="card-body" id="oobInspector">
                <p class="small text-muted">Click any measure card to inspect its RA 7160 readiness and 3-Day Clean Copy status.</p>
            </div>
        </div>
    </div>
</div>

<script <?= csp_script_nonce() ?>>
(function () {
    let dragged = null;

    document.addEventListener('dragstart', function (e) {
        const card = e.target.closest('.oob-item');
        if (!card) return;
        dragged = card;
        e.dataTransfer.effectAllowed = 'move';
        e.dataTransfer.setData('text/plain', card.getAttribute('data-measure-id'));
    });

    document.querySelectorAll('.oob-dropzone').forEach(function (zone) {
        zone.addEventListener('dragover', function (e) {
            e.preventDefault();
            zone.classList.add('border-primary');
        });
        zone.addEventListener('dragleave', function () {
            zone.classList.remove('border-primary');
        });
        zone.addEventListener('drop', function (e) {
            e.preventDefault();
            zone.classList.remove('border-primary');
            if (!dragged) return;
            const clone = dragged.cloneNode(true);
            if (!clone.querySelector('.oob-remove')) {
                const body = clone.querySelector('.card-body');
                const btn = document.createElement('button');
                btn.type = 'button';
                btn.className = 'btn btn-sm btn-outline-danger mt-1 oob-remove';
                btn.textContent = 'Remove';
                body.appendChild(btn);
            }
            zone.appendChild(clone);
        });
    });

    document.addEventListener('click', function (e) {
        if (e.target.classList.contains('oob-remove')) {
            const item = e.target.closest('.oob-item');
            if (item) item.remove();
            return;
        }
        const card = e.target.closest('.oob-item');
        if (card) {
            const inspector = document.getElementById('oobInspector');
            const ok = card.getAttribute('data-three-day') === '1';
            inspector.innerHTML =
                '<div class="fw-bold mb-1">' + $('<span>').text(card.getAttribute('data-docket')).html() + '</div>' +
                '<div class="badge bg-secondary mb-2">' + $('<span>').text(card.getAttribute('data-status')).html() + '</div>' +
                '<p class="small">' + $('<span>').text(card.getAttribute('data-title')).html() + '</p>' +
                '<div class="alert ' + (ok ? 'alert-success' : 'alert-warning') + ' small mb-0">' +
                $('<span>').text(card.getAttribute('data-three-day-msg') || 'Ready').html() +
                '</div>';
        }
    });

    document.getElementById('saveOobBtn').addEventListener('click', function () {
        const sections = {};
        document.querySelectorAll('.oob-dropzone').forEach(function (zone) {
            const sec = zone.getAttribute('data-section');
            sections[sec] = [];
            zone.querySelectorAll('.oob-item').forEach(function (item) {
                sections[sec].push({ measure_id: Number(item.getAttribute('data-measure-id')) });
            });
        });

        fetch('<?= site_url('sb-legislative/sessions/' . $session['id'] . '/builder/save') ?>', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-Requested-With': 'XMLHttpRequest',
                '<?= csrf_header() ?>': '<?= csrf_hash() ?>'
            },
            body: JSON.stringify({ sections: sections })
        })
        .then(r => r.json())
        .then(res => {
            const box = document.getElementById('oobAlert');
            box.className = 'alert ' + (res.success ? 'alert-success' : 'alert-danger');
            box.textContent = res.message || 'Saved.';
        });
    });
})();
</script>
<?= $this->endSection() ?>
