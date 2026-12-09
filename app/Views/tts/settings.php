<?= $this->extend('layouts/main'); ?>

<?= $this->section('styles'); ?>
<meta name="csrf-token" content="<?= esc(csrf_hash(), 'attr'); ?>">
<?= $this->endSection(); ?>

<?= $this->section('content'); ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="mb-0 fw-bold">TTS Engine, Queue &amp; RBAC Settings</h4>
        <small class="text-muted">Configure local Kokoro-82M, Piper ONNX, FFmpeg, quotas, and role permissions</small>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= esc(base_url('tts'), 'attr'); ?>" class="btn btn-sm btn-outline-secondary">Studio</a>
        <a href="<?= esc(base_url('tts/pronunciations'), 'attr'); ?>" class="btn btn-sm btn-outline-secondary">Lexicon</a>
        <a href="<?= esc(base_url('tts/settings'), 'attr'); ?>" class="btn btn-sm btn-primary">Settings</a>
    </div>
</div>

<!-- Live Health Diagnostics Probe Cards -->
<div class="row g-3 mb-4" id="ttsDiagCards">
    <div class="col-md-3">
        <div class="card border-0 shadow-sm h-100"><div class="card-body">
            <div class="small text-muted">Kokoro HTTP</div>
            <div class="fw-bold" id="diagKokoroStatus">Probing...</div>
            <small class="text-muted" id="diagKokoroDetail"></small>
        </div></div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm h-100"><div class="card-body">
            <div class="small text-muted">Piper Binary</div>
            <div class="fw-bold" id="diagPiperStatus">Probing...</div>
            <small class="text-muted" id="diagPiperDetail"></small>
        </div></div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm h-100"><div class="card-body">
            <div class="small text-muted">FFmpeg Binary</div>
            <div class="fw-bold" id="diagFfmpegStatus">Probing...</div>
            <small class="text-muted" id="diagFfmpegDetail"></small>
        </div></div>
    </div>
    <div class="col-md-3">
        <div class="card border-0 shadow-sm h-100"><div class="card-body">
            <div class="small text-muted">Queue Worker</div>
            <div class="fw-bold" id="diagWorkerStatus">Probing...</div>
            <small class="text-muted" id="diagWorkerDetail"></small>
        </div></div>
    </div>
</div>

<form id="ttsSettingsForm" class="card border-0 shadow-sm">
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Primary Engine</label>
                <select name="tts_primary_engine" class="form-select">
                    <option value="kokoro" <?= ($settings['tts_primary_engine'] ?? 'kokoro') === 'kokoro' ? 'selected' : ''; ?>>Kokoro-82M</option>
                    <option value="piper" <?= ($settings['tts_primary_engine'] ?? '') === 'piper' ? 'selected' : ''; ?>>Piper ONNX</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Fallback Engine</label>
                <select name="tts_fallback_engine" class="form-select">
                    <option value="piper" <?= ($settings['tts_fallback_engine'] ?? 'piper') === 'piper' ? 'selected' : ''; ?>>Piper ONNX</option>
                    <option value="kokoro" <?= ($settings['tts_fallback_engine'] ?? '') === 'kokoro' ? 'selected' : ''; ?>>Kokoro-82M</option>
                </select>
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Auto Failover</label>
                <select name="tts_auto_failover" class="form-select">
                    <option value="1" <?= ($settings['tts_auto_failover'] ?? '1') === '1' ? 'selected' : ''; ?>>Enabled (Recommended)</option>
                    <option value="0" <?= ($settings['tts_auto_failover'] ?? '') === '0' ? 'selected' : ''; ?>>Disabled</option>
                </select>
            </div>

            <div class="col-md-6">
                <label class="form-label small fw-semibold">Kokoro Loopback Endpoint (SSRF Guarded)</label>
                <input type="url" name="tts_kokoro_endpoint" class="form-control" value="<?= esc($settings['tts_kokoro_endpoint'] ?? 'http://127.0.0.1:8880', 'attr'); ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Kokoro Timeout (seconds)</label>
                <input type="number" name="tts_kokoro_timeout_sec" class="form-control" value="<?= esc($settings['tts_kokoro_timeout_sec'] ?? '30', 'attr'); ?>">
            </div>

            <div class="col-md-4">
                <label class="form-label small fw-semibold">Piper Binary Path</label>
                <input type="text" name="tts_piper_bin_path" class="form-control" value="<?= esc($settings['tts_piper_bin_path'] ?? '/opt/piper/piper', 'attr'); ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">Piper Models Directory</label>
                <input type="text" name="tts_piper_models_dir" class="form-control" value="<?= esc($settings['tts_piper_models_dir'] ?? '/opt/piper/voices', 'attr'); ?>">
            </div>
            <div class="col-md-4">
                <label class="form-label small fw-semibold">FFmpeg Binary Path</label>
                <input type="text" name="tts_ffmpeg_bin_path" class="form-control" value="<?= esc($settings['tts_ffmpeg_bin_path'] ?? '/usr/bin/ffmpeg', 'attr'); ?>">
            </div>

            <div class="col-md-3">
                <label class="form-label small fw-semibold">Sync Threshold (chars)</label>
                <input type="number" name="tts_sync_threshold_chars" class="form-control" value="<?= esc($settings['tts_sync_threshold_chars'] ?? '400', 'attr'); ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Chunk Target (chars)</label>
                <input type="number" name="tts_chunk_target_chars" class="form-control" value="<?= esc($settings['tts_chunk_target_chars'] ?? '380', 'attr'); ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Max Request (chars)</label>
                <input type="number" name="tts_max_request_chars" class="form-control" value="<?= esc($settings['tts_max_request_chars'] ?? '25000', 'attr'); ?>">
            </div>
            <div class="col-md-3">
                <label class="form-label small fw-semibold">Retention (days)</label>
                <input type="number" name="tts_retention_days" class="form-control" value="<?= esc($settings['tts_retention_days'] ?? '90', 'attr'); ?>">
            </div>

            <div class="col-md-6">
                <label class="form-label small fw-semibold">Default Daily Quota (chars/user)</label>
                <input type="number" name="tts_default_daily_quota" class="form-control" value="<?= esc($settings['tts_default_daily_quota'] ?? '50000', 'attr'); ?>">
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold">Default Output Format</label>
                <select name="tts_default_format" class="form-select">
                    <option value="mp3_128" <?= ($settings['tts_default_format'] ?? 'mp3_128') === 'mp3_128' ? 'selected' : ''; ?>>MP3 128kbps</option>
                    <option value="mp3_192" <?= ($settings['tts_default_format'] ?? '') === 'mp3_192' ? 'selected' : ''; ?>>MP3 192kbps</option>
                    <option value="wav_24k" <?= ($settings['tts_default_format'] ?? '') === 'wav_24k' ? 'selected' : ''; ?>>WAV 24kHz</option>
                </select>
            </div>
        </div>

        <hr class="my-4">
        <h6 class="fw-semibold mb-2">Role-to-TTS Permission Mapping (Integrated with <code>user_role</code>)</h6>
        <p class="small text-muted mb-2">Role ID 1 (System Administrator) always holds <code>TTS_ADMIN</code>. Customize JSON mapping below for other roles:</p>
        <?php if (! empty($systemRoles)) : ?>
            <div class="mb-2 small text-muted">
                Active System Roles:
                <?php foreach ($systemRoles as $sr) : ?>
                    <span class="badge bg-light text-dark border me-1">#<?= (int) $sr['id']; ?> <?= esc($sr['role_name']); ?></span>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
        <textarea name="tts_role_permission_map" class="form-control font-monospace small" rows="5"><?= esc($settings['tts_role_permission_map'] ?? '{}'); ?></textarea>
    </div>
    <div class="card-footer bg-white d-flex justify-content-between align-items-center">
        <div id="ttsSettingsAlert" class="small"></div>
        <button type="submit" class="btn btn-primary">Save Settings</button>
    </div>
</form>
<?= $this->endSection(); ?>

<?= $this->section('javascript'); ?>
<script <?= csp_script_nonce() ?>>
(function () {
    function getCsrf() {
        const m = document.querySelector('meta[name="csrf-token"]');
        return m ? m.getAttribute('content') : '';
    }
    function setCsrf(t) {
        if (!t) return;
        const m = document.querySelector('meta[name="csrf-token"]');
        if (m) m.setAttribute('content', t);
        document.querySelectorAll('input[name="<?= esc(csrf_token(), 'js'); ?>"]').forEach(el => {
            el.value = t;
        });
    }

    fetch('<?= esc(base_url('tts/api/health-probe'), 'js'); ?>', {
        method: 'POST',
        headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': getCsrf() }
    }).then(async r => {
        setCsrf(r.headers.get('X-CSRF-TOKEN'));
        const j = await r.json();
        if (j?.meta?.csrf_hash) setCsrf(j.meta.csrf_hash);
        const d = j.data;
        const setCard = (idPrefix, item) => {
            const st = document.getElementById(idPrefix + 'Status');
            const dt = document.getElementById(idPrefix + 'Detail');
            st.textContent = item.ok ? 'Healthy' : 'Offline';
            st.className = 'fw-bold ' + (item.ok ? 'text-success' : 'text-danger');
            dt.textContent = item.detail;
        };
        setCard('diagKokoro', d.kokoro);
        setCard('diagPiper', d.piper);
        setCard('diagFfmpeg', d.ffmpeg);
        setCard('diagWorker', d.worker);
    }).catch(() => {});

    document.getElementById('ttsSettingsForm').addEventListener('submit', async (e) => {
        e.preventDefault();
        const fd = new FormData(e.target);
        const payload = {};
        fd.forEach((v, k) => payload[k] = v);

        const res = await fetch('<?= esc(base_url('tts/api/settings'), 'js'); ?>', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': getCsrf() },
            body: JSON.stringify(payload)
        });
        setCsrf(res.headers.get('X-CSRF-TOKEN'));
        const json = await res.json();
        if (json?.meta?.csrf_hash) setCsrf(json.meta.csrf_hash);

        const alertEl = document.getElementById('ttsSettingsAlert');
        if (res.ok) {
            alertEl.className = 'small text-success fw-semibold';
            alertEl.textContent = 'Settings saved and cache invalidated.';
        } else {
            alertEl.className = 'small text-danger fw-semibold';
            alertEl.textContent = json.errors?.[0]?.message || 'Failed to save settings.';
        }
    });
})();
</script>
<?= $this->endSection(); ?>
