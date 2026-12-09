<?= $this->extend('layouts/main'); ?>

<?= $this->section('content'); ?>
<?php
$globalEnabled   = ! empty($settings['global_sync_enabled']);
$cbTripped       = ! empty($settings['circuit_breaker_tripped']);
$consecutiveFail = (int) ($settings['consecutive_failures'] ?? 0);
$failedTotal     = (int) ($stats['FAILED_RETRYABLE'] ?? 0) + (int) ($stats['FAILED_VALIDATION'] ?? 0);
?>

<div class="d-flex flex-column gap-3" id="wpIntegrationApp" x-data="wpIntegrationShell">
    <!-- Persistent Top Status Header -->
    <div class="card border-0 shadow-sm">
        <div class="card-body">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
                <div>
                    <div class="d-flex align-items-center gap-2 mb-1">
                        <h4 class="mb-0 fw-bold">WordPress Portal Integration</h4>
                        <?php if ($cbTripped) : ?>
                            <span class="badge bg-danger">Circuit Breaker Tripped (<?= esc((string) $consecutiveFail); ?> failures)</span>
                        <?php elseif ($globalEnabled && $hasSecret) : ?>
                            <span class="badge bg-success">Active &amp; Armed</span>
                        <?php elseif (! $hasSecret) : ?>
                            <span class="badge bg-warning text-dark">Secret Not Configured</span>
                        <?php else : ?>
                            <span class="badge bg-secondary">Paused</span>
                        <?php endif; ?>
                    </div>
                    <p class="text-muted small mb-0">
                        Municipal Government of Paete &mdash; Decoupled REST Bridge (<code><?= esc($apiNamespace); ?></code>) &bull; Display TZ: <code>Asia/Manila</code>
                    </p>
                </div>

                <div class="d-flex flex-wrap align-items-center gap-3">
                    <div class="form-check form-switch mb-0">
                        <input class="form-check-input" type="checkbox" role="switch" id="globalSyncSwitch"
                            <?= $globalEnabled ? 'checked' : ''; ?>>
                        <label class="form-check-label fw-semibold" for="globalSyncSwitch">
                            Global Master Sync
                        </label>
                    </div>

                    <?php if ($cbTripped) : ?>
                        <button type="button" class="btn btn-outline-danger btn-sm" id="btnResetCircuitBreaker">
                            <i data-feather="refresh-cw" style="width:14px;height:14px;"></i> Reset Circuit Breaker
                        </button>
                    <?php endif; ?>

                    <button type="button" class="btn btn-primary btn-sm" id="btnTestConnection">
                        <i data-feather="activity" style="width:14px;height:14px;"></i> Test Connection
                    </button>
                </div>
            </div>

            <!-- 4 KPI Counters -->
            <div class="row g-2 mt-3">
                <div class="col-6 col-md-3">
                    <div class="border rounded-3 p-2 bg-light">
                        <div class="text-muted small">Synced Records</div>
                        <div class="fs-4 fw-bold text-success"><?= esc((string) ($stats['SYNCED'] ?? 0)); ?></div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="border rounded-3 p-2 bg-light">
                        <div class="text-muted small">Pending Queue</div>
                        <div class="fs-4 fw-bold text-primary"><?= esc((string) ($stats['PENDING'] ?? 0)); ?></div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="border rounded-3 p-2 bg-light">
                        <div class="text-muted small">Failed / Retryable</div>
                        <div class="fs-4 fw-bold text-danger"><?= esc((string) $failedTotal); ?></div>
                    </div>
                </div>
                <div class="col-6 col-md-3">
                    <div class="border rounded-3 p-2 bg-light">
                        <div class="text-muted small">Archived</div>
                        <div class="fs-4 fw-bold text-secondary"><?= esc((string) ($stats['ARCHIVED'] ?? 0)); ?></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div id="wpToastArea"></div>

    <!-- 4-Tab Navigation -->
    <div class="card border-0 shadow-sm">
        <div class="card-header bg-white border-bottom-0 pt-3 pb-0">
            <ul class="nav nav-tabs card-header-tabs" id="wpSettingsTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="tab-credentials" data-bs-toggle="tab" data-bs-target="#pane-credentials" type="button" role="tab">
                        API Credentials
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="tab-mappings" data-bs-toggle="tab" data-bs-target="#pane-mappings" type="button" role="tab">
                        Module Mappings
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="tab-queue" data-bs-toggle="tab" data-bs-target="#pane-queue" type="button" role="tab">
                        Queue &amp; Retry Policy
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="tab-logs" data-bs-toggle="tab" data-bs-target="#pane-logs" type="button" role="tab">
                        Sync Logs
                    </button>
                </li>
            </ul>
        </div>

        <div class="card-body">
            <div class="tab-content" id="wpSettingsTabContent">
                <div class="tab-pane fade show active" id="pane-credentials" role="tabpanel" aria-labelledby="tab-credentials">
                    <?= $this->include('system_preferences/wordpress/partials/api_credentials'); ?>
                </div>
                <div class="tab-pane fade" id="pane-mappings" role="tabpanel" aria-labelledby="tab-mappings">
                    <?= $this->include('system_preferences/wordpress/partials/module_mappings'); ?>
                </div>
                <div class="tab-pane fade" id="pane-queue" role="tabpanel" aria-labelledby="tab-queue">
                    <?= $this->include('system_preferences/wordpress/partials/queue_policy'); ?>
                </div>
                <div class="tab-pane fade" id="pane-logs" role="tabpanel" aria-labelledby="tab-logs">
                    <?= $this->include('system_preferences/wordpress/partials/sync_logs'); ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modals placed outside .tab-content per docs/FORM_MODAL_PATTERN.md -->

<!-- 5-Step Diagnostics Modal -->
<div class="modal fade app-form-modal" id="wpDiagnosticsModal" tabindex="-1" aria-labelledby="wpDiagnosticsModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="wpDiagnosticsModalLabel">WordPress Bridge 5-Step Diagnostics</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="wpDiagnosticsBody">
                <div class="text-center py-4 text-muted">Click "Run Diagnostics" to verify connectivity.</div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-primary btn-sm" id="btnReRunDiagnostics">
                    <span class="spinner-border spinner-border-sm me-1 d-none" role="status" aria-hidden="true"></span>
                    Re-run Diagnostics
                </button>
            </div>
        </div>
    </div>
</div>

<!-- One-Time Secret Rotation Modal -->
<div class="modal fade app-form-modal" id="wpRotateSecretModal" tabindex="-1" aria-labelledby="wpRotateSecretModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="wpRotateSecretModalLabel">Rotate HMAC-SHA256 Secret</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-warning small">
                    Generating a new 64-character hex secret immediately invalidates the previous secret. Update WordPress <strong>Settings &gt; LGU CI4 Bridge</strong> right away.
                </div>
                <div id="wpNewSecretBox" class="d-none">
                    <label class="form-label fw-semibold">New One-Time HMAC Secret (Copy Now)</label>
                    <div class="input-group">
                        <input type="text" class="form-control font-monospace" id="wpNewSecretValue" readonly>
                        <button class="btn btn-outline-secondary" type="button" id="btnCopyNewSecret">Copy</button>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
                <button type="button" class="btn btn-danger btn-sm" id="btnConfirmRotateSecret">
                    <span class="spinner-border spinner-border-sm me-1 d-none" role="status" aria-hidden="true"></span>
                    Generate New Secret
                </button>
            </div>
        </div>
    </div>
</div>

<!-- JSON Payload Inspector Modal -->
<div class="modal fade app-form-modal" id="wpLogInspectorModal" tabindex="-1" aria-labelledby="wpLogInspectorModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable modal-fullscreen-md-down">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="wpLogInspectorModalLabel">Audit Log Payload Inspector</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <h6>Request Summary (Redacted)</h6>
                        <pre class="bg-light border rounded p-2 small mb-0" style="max-height:420px;overflow:auto;" id="wpInspectorRequest"></pre>
                    </div>
                    <div class="col-md-6">
                        <h6>Response Body (Redacted)</h6>
                        <pre class="bg-light border rounded p-2 small mb-0" style="max-height:420px;overflow:auto;" id="wpInspectorResponse"></pre>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection(); ?>

<?= $this->section('javascript'); ?>
<script defer src="https://cdn.jsdelivr.net/npm/@alpinejs/csp@3.14.8/dist/cdn.min.js" <?= csp_script_nonce() ?>></script>
<script <?= csp_script_nonce() ?>>
document.addEventListener('alpine:init', function () {
    Alpine.data('wpIntegrationShell', function () {
        return { ready: true };
    });
});

(function () {
    const csrfName = '<?= esc(csrf_token(), 'js'); ?>';
    let csrfHash = '<?= esc(csrf_hash(), 'js'); ?>';
    const baseUrl = '<?= esc(rtrim(base_url('system-preferences/wordpress'), '/'), 'js'); ?>';

    function openModal(id) {
        const el = document.getElementById(id);
        if (!el) return;
        const modal = bootstrap.Modal.getInstance(el) || new bootstrap.Modal(el);
        modal.show();
    }

    function showAlert(message, type) {
        const area = document.getElementById('wpToastArea');
        if (!area) return;
        area.innerHTML = '<div class="alert alert-' + (type || 'info') + ' alert-dismissible fade show" role="alert">' +
            $('<div>').text(message).html() +
            '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
    }

    function postForm(path, formData, btn) {
        const fd = formData instanceof FormData ? formData : new FormData();
        if (!fd.has(csrfName)) fd.append(csrfName, csrfHash);

        const spinner = btn ? btn.querySelector('.spinner-border') : null;
        if (btn) btn.disabled = true;
        if (spinner) spinner.classList.remove('d-none');

        return fetch(baseUrl + path, {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
            body: fd
        }).then(function (res) {
            return res.json().then(function (data) {
                return { ok: res.ok, data: data };
            });
        }).finally(function () {
            if (btn) btn.disabled = false;
            if (spinner) spinner.classList.add('d-none');
        });
    }

    document.getElementById('globalSyncSwitch')?.addEventListener('change', function (e) {
        const fd = new FormData();
        fd.append('enabled', e.target.checked ? '1' : '0');
        postForm('/toggle-global', fd).then(function (r) {
            showAlert(r.data.message || 'Updated.', r.data.success ? 'success' : 'danger');
        });
    });

    document.getElementById('btnResetCircuitBreaker')?.addEventListener('click', function () {
        postForm('/reset-circuit-breaker', new FormData(), this).then(function (r) {
            showAlert(r.data.message || 'Reset.', r.data.success ? 'success' : 'danger');
            if (r.data.success) window.location.reload();
        });
    });

    function runDiagnostics(btn) {
        const body = document.getElementById('wpDiagnosticsBody');
        body.innerHTML = '<div class="text-center py-4"><span class="spinner-border spinner-border-sm me-2"></span>Running 5-step diagnostics...</div>';
        postForm('/test-connection', new FormData(), btn).then(function (r) {
            const steps = r.data.steps || [];
            let html = '<div class="list-group">';
            steps.forEach(function (s) {
                const badge = s.status === 'pass' ? 'bg-success' : (s.status === 'warn' ? 'bg-warning text-dark' : (s.status === 'skip' ? 'bg-secondary' : 'bg-danger'));
                html += '<div class="list-group-item d-flex justify-content-between align-items-start gap-2">' +
                    '<div><div class="fw-semibold">Step ' + s.step + ': ' + $('<div>').text(s.title).html() + '</div>' +
                    '<div class="small text-muted">' + $('<div>').text(s.detail).html() + '</div></div>' +
                    '<span class="badge ' + badge + ' text-uppercase">' + s.status + '</span></div>';
            });
            html += '</div>';
            body.innerHTML = html;
        });
    }

    document.getElementById('btnTestConnection')?.addEventListener('click', function () {
        openModal('wpDiagnosticsModal');
        runDiagnostics(document.getElementById('btnReRunDiagnostics'));
    });

    document.getElementById('btnReRunDiagnostics')?.addEventListener('click', function () {
        runDiagnostics(this);
    });

    document.getElementById('wpConnectionForm')?.addEventListener('submit', function (e) {
        e.preventDefault();
        const btn = this.querySelector('button[type="submit"]');
        postForm('/connection', new FormData(this), btn).then(function (r) {
            showAlert(r.data.message || 'Saved.', r.data.success ? 'success' : 'danger');
        });
    });

    document.getElementById('btnOpenRotateSecretModal')?.addEventListener('click', function () {
        document.getElementById('wpNewSecretBox').classList.add('d-none');
        document.getElementById('wpNewSecretValue').value = '';
        openModal('wpRotateSecretModal');
    });

    document.getElementById('btnConfirmRotateSecret')?.addEventListener('click', function () {
        postForm('/rotate-secret', new FormData(), this).then(function (r) {
            if (r.data.success && r.data.secret) {
                document.getElementById('wpNewSecretValue').value = r.data.secret;
                document.getElementById('wpNewSecretBox').classList.remove('d-none');
                const maskedEl = document.getElementById('wpMaskedSecretInput');
                if (maskedEl) maskedEl.value = r.data.masked_secret || '';
            }
            showAlert(r.data.message || 'Secret rotated.', r.data.success ? 'success' : 'danger');
        });
    });

    document.getElementById('btnCopyNewSecret')?.addEventListener('click', function () {
        const val = document.getElementById('wpNewSecretValue').value;
        if (val && navigator.clipboard) navigator.clipboard.writeText(val);
    });

    document.getElementById('btnCopyWebhookUrl')?.addEventListener('click', function () {
        const val = document.getElementById('wpWebhookCallbackUrl').value;
        if (val && navigator.clipboard) {
            navigator.clipboard.writeText(val);
            showAlert('Webhook URL copied to clipboard.', 'success');
        }
    });

    document.querySelectorAll('.wp-module-mapping-form').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            const mod = form.getAttribute('data-module');
            const btn = form.querySelector('button[type="submit"]');
            postForm('/mappings/' + encodeURIComponent(mod), new FormData(form), btn).then(function (r) {
                showAlert(r.data.message || 'Saved.', r.data.success ? 'success' : 'danger');
            });
        });
    });

    document.querySelectorAll('.btn-reset-module').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const mod = btn.getAttribute('data-module');
            if (!window.confirm('Reset "' + mod + '" mapping to seed defaults?')) return;
            postForm('/mappings/' + encodeURIComponent(mod) + '/reset', new FormData(), btn).then(function (r) {
                showAlert(r.data.message || 'Reset.', r.data.success ? 'success' : 'danger');
                if (r.data.success) window.location.reload();
            });
        });
    });

    document.getElementById('wpQueuePolicyForm')?.addEventListener('submit', function (e) {
        e.preventDefault();
        const btn = this.querySelector('button[type="submit"]');
        postForm('/queue-policy', new FormData(this), btn).then(function (r) {
            showAlert(r.data.message || 'Saved.', r.data.success ? 'success' : 'danger');
        });
    });

    document.getElementById('btnBulkResyncFailed')?.addEventListener('click', function () {
        if (!window.confirm('Re-sync all unresolved failed records to WordPress now?')) return;
        postForm('/resync-bulk', new FormData(), this).then(function (r) {
            showAlert(r.data.message || 'Done.', r.data.success ? 'success' : 'warning');
        });
    });

    $(document).on('click', '.btn-inspect-log', function () {
        const req = this.getAttribute('data-request') || '{}';
        const res = this.getAttribute('data-response') || '{}';
        try {
            document.getElementById('wpInspectorRequest').textContent = JSON.stringify(JSON.parse(req), null, 2);
        } catch (e) {
            document.getElementById('wpInspectorRequest').textContent = req;
        }
        try {
            document.getElementById('wpInspectorResponse').textContent = JSON.stringify(JSON.parse(res), null, 2);
        } catch (e) {
            document.getElementById('wpInspectorResponse').textContent = res;
        }
        openModal('wpLogInspectorModal');
    });

    $(document).on('click', '.btn-resync-row', function () {
        const mod = this.getAttribute('data-module');
        const id = this.getAttribute('data-record-id');
        const fd = new FormData();
        fd.append('lgu_module', mod);
        fd.append('lgu_record_id', id);
        postForm('/resync', fd, this).then(function (r) {
            showAlert(r.data.message || 'Done.', r.data.success ? 'success' : 'danger');
        });
    });
})();
</script>
<?= $this->endSection(); ?>
