<?= $this->extend('layouts/main'); ?>

<?= $this->section('styles'); ?>
<meta name="csrf-token" content="<?= esc(csrf_hash(), 'attr'); ?>">
<style <?= csp_style_nonce() ?>>
    .tts-waveform-canvas {
        width: 100%;
        height: 48px;
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 0.375rem;
        cursor: pointer;
    }
    .tts-docked-player {
        position: sticky;
        bottom: 0.75rem;
        z-index: 20;
    }
</style>
<?= $this->endSection(); ?>

<?= $this->section('content'); ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="mb-0 fw-bold">Voice Synthesis Studio</h4>
        <small class="text-muted">Local CPU Generative Voice (Kokoro-82M / Piper ONNX + FFmpeg Mastering)</small>
    </div>
    <div class="d-flex flex-wrap align-items-center gap-2">
        <span id="ttsHealthBadge" class="badge bg-secondary px-3 py-2">Checking Engine...</span>
        <a href="<?= esc(base_url('tts'), 'attr'); ?>" class="btn btn-sm btn-primary">Studio</a>
        <?php if (in_array('tts.lexicon.personal', $permissions, true) || in_array('tts.lexicon.global', $permissions, true)) : ?>
            <a href="<?= esc(base_url('tts/pronunciations'), 'attr'); ?>" class="btn btn-sm btn-outline-secondary">Lexicon</a>
        <?php endif; ?>
        <?php if (in_array('tts.settings.manage', $permissions, true)) : ?>
            <a href="<?= esc(base_url('tts/settings'), 'attr'); ?>" class="btn btn-sm btn-outline-secondary">Settings</a>
        <?php endif; ?>
    </div>
</div>

<div class="row g-3">
    <!-- Left 65% Pane -->
    <div class="col-lg-8">
        <div class="card border-0 shadow-sm h-100">
            <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-2">
                <div class="btn-group btn-group-sm" role="group" aria-label="SSML-Lite Toolbar">
                    <button type="button" class="btn btn-outline-secondary tts-insert-tag" data-tag="[pause:250ms]">+250ms Pause</button>
                    <button type="button" class="btn btn-outline-secondary tts-insert-tag" data-tag="[pause:600ms]">+600ms Pause</button>
                    <button type="button" class="btn btn-outline-secondary tts-insert-tag" data-tag="[pause:1.5s]">+1.5s Pause</button>
                    <button type="button" class="btn btn-outline-secondary" id="ttsWrapPhoneticBtn">[say as="phonetic"]</button>
                </div>
                <button type="button" id="ttsPreviewSelectionBtn" class="btn btn-sm btn-outline-primary">
                    Preview Selection
                </button>
            </div>
            <div class="card-body d-flex flex-column">
                <textarea id="ttsInputText"
                    class="form-control flex-grow-1 font-monospace"
                    rows="14"
                    maxlength="<?= (int) $maxRequestChars; ?>"
                    placeholder="Enter municipal advisory, executive bulletin, or legislative announcement..."></textarea>

                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-2 pt-2 border-top small text-muted">
                    <div>
                        <span id="ttsCharCount">0</span> / <?= number_format((int) $maxRequestChars); ?> chars
                        &bull; ~<span id="ttsEstChunks">0</span> chunk(s)
                        &bull; ~<span id="ttsEstDuration">0.0s</span>
                        &bull; <span id="ttsModeBadge" class="badge bg-info text-dark">Sync</span>
                    </div>
                    <div>
                        Daily Quota: <strong><?= number_format((int) $dailyUsed); ?></strong> / <?= number_format((int) $dailyLimit); ?> chars
                    </div>
                </div>

                <!-- Real-time Queue Progress -->
                <div id="ttsQueueProgressWrap" class="mt-3 d-none">
                    <div class="d-flex justify-content-between small mb-1">
                        <span id="ttsQueueStatusText">Queued for worker...</span>
                        <span id="ttsQueuePercentText">0%</span>
                    </div>
                    <div class="progress" style="height: 10px;">
                        <div id="ttsQueueProgressBar" class="progress-bar progress-bar-striped progress-bar-animated" style="width: 0%"></div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Right 35% Pane -->
    <div class="col-lg-4">
        <div class="card border-0 shadow-sm">
            <div class="card-header bg-white d-flex justify-content-between align-items-center py-2">
                <span class="fw-semibold">Voice &amp; Acoustic Controls</span>
                <button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#ttsSavePresetModal">
                    Save Preset
                </button>
            </div>
            <div class="card-body">
                <div class="mb-3">
                    <label class="form-label small fw-semibold" for="ttsPresetSelect">Voice Preset</label>
                    <select id="ttsPresetSelect" class="form-select form-select-sm">
                        <option value="">-- Custom Settings --</option>
                        <?php foreach ($presets as $preset) : ?>
                            <option value="<?= (int) $preset['id']; ?>"
                                data-engine="<?= esc($preset['engine_driver'], 'attr'); ?>"
                                data-voice="<?= esc($preset['voice_code'], 'attr'); ?>"
                                data-rate="<?= esc($preset['speech_rate'], 'attr'); ?>"
                                data-pitch="<?= esc($preset['pitch_shift'], 'attr'); ?>"
                                data-padding="<?= (int) $preset['silence_padding_ms']; ?>">
                                <?= esc($preset['preset_name']); ?><?= (int) $preset['is_shared'] === 1 ? ' (Shared)' : ' (Personal)'; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-5">
                        <label class="form-label small fw-semibold" for="ttsEngineSelect">Engine</label>
                        <select id="ttsEngineSelect" class="form-select form-select-sm">
                            <option value="kokoro" <?= ($settings['tts_primary_engine'] ?? 'kokoro') === 'kokoro' ? 'selected' : ''; ?>>Kokoro-82M</option>
                            <option value="piper" <?= ($settings['tts_primary_engine'] ?? '') === 'piper' ? 'selected' : ''; ?>>Piper ONNX</option>
                        </select>
                    </div>
                    <div class="col-7">
                        <label class="form-label small fw-semibold" for="ttsVoiceSelect">Voice</label>
                        <div class="input-group input-group-sm">
                            <select id="ttsVoiceSelect" class="form-select form-select-sm"></select>
                            <button type="button" id="ttsAuditionBtn" class="btn btn-outline-secondary" title="Audition Voice">Audition</button>
                        </div>
                    </div>
                </div>

                <div class="mb-2">
                    <div class="d-flex justify-content-between small">
                        <label for="ttsRateSlider">Speech Rate</label>
                        <span id="ttsRateVal">1.00x</span>
                    </div>
                    <input type="range" id="ttsRateSlider" class="form-range" min="0.75" max="1.50" step="0.05" value="1.00">
                </div>

                <div class="mb-2">
                    <div class="d-flex justify-content-between small">
                        <label for="ttsPitchSlider">Pitch Shift (semitones)</label>
                        <span id="ttsPitchVal">0.0</span>
                    </div>
                    <input type="range" id="ttsPitchSlider" class="form-range" min="-4.0" max="4.0" step="0.5" value="0.0">
                </div>

                <div class="mb-2">
                    <div class="d-flex justify-content-between small">
                        <label for="ttsPauseMultSlider">Sentence Pause Multiplier</label>
                        <span id="ttsPauseMultVal">1.0x</span>
                    </div>
                    <input type="range" id="ttsPauseMultSlider" class="form-range" min="0.5" max="2.0" step="0.1" value="1.0">
                </div>

                <div class="mb-3">
                    <div class="d-flex justify-content-between small">
                        <label for="ttsTailPaddingSlider">Tail Padding (ms)</label>
                        <span id="ttsTailPaddingVal">250ms</span>
                    </div>
                    <input type="range" id="ttsTailPaddingSlider" class="form-range" min="0" max="1000" step="50" value="250">
                </div>

                <div class="row g-2 align-items-center mb-3">
                    <div class="col-6">
                        <label class="form-label small fw-semibold" for="ttsFormatSelect">Output Format</label>
                        <select id="ttsFormatSelect" class="form-select form-select-sm">
                            <option value="mp3_128" <?= ($settings['tts_default_format'] ?? 'mp3_128') === 'mp3_128' ? 'selected' : ''; ?>>MP3 128kbps</option>
                            <option value="mp3_192" <?= ($settings['tts_default_format'] ?? '') === 'mp3_192' ? 'selected' : ''; ?>>MP3 192kbps</option>
                            <option value="wav_24k" <?= ($settings['tts_default_format'] ?? '') === 'wav_24k' ? 'selected' : ''; ?>>WAV 24kHz</option>
                        </select>
                    </div>
                    <div class="col-6 pt-3">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="ttsLoudnormToggle" <?= ($settings['tts_default_loudnorm'] ?? '1') === '1' ? 'checked' : ''; ?>>
                            <label class="form-check-label small" for="ttsLoudnormToggle">-16 LUFS Norm</label>
                        </div>
                    </div>
                </div>

                <button type="button" id="ttsSynthesizeBtn" class="btn btn-primary w-100 fw-semibold">
                    Generate Speech
                </button>
                <div id="ttsAlertBox" class="alert mt-3 d-none small mb-0"></div>
            </div>
        </div>
    </div>
</div>

<!-- Docked Interactive Waveform Player -->
<div id="ttsPlayerDock" class="card border-0 shadow mt-3 tts-docked-player d-none">
    <div class="card-body py-2 px-3">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
            <div class="small fw-semibold text-truncate" style="max-width: 420px;" id="ttsPlayerTitle">Ready</div>
            <div class="d-flex align-items-center gap-1">
                <span class="small text-muted me-1">Speed:</span>
                <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2 tts-speed-btn" data-speed="0.8">0.8x</button>
                <button type="button" class="btn btn-xs btn-primary py-0 px-2 tts-speed-btn" data-speed="1.0">1.0x</button>
                <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2 tts-speed-btn" data-speed="1.25">1.25x</button>
                <button type="button" class="btn btn-xs btn-outline-secondary py-0 px-2 tts-speed-btn" data-speed="1.5">1.5x</button>
                <a id="ttsPlayerDownloadBtn" href="#" class="btn btn-sm btn-success ms-2">Download</a>
            </div>
        </div>
        <canvas id="ttsWaveformCanvas" class="tts-waveform-canvas mb-1" width="900" height="48"></canvas>
        <audio id="ttsAudioElement" controls class="w-100" style="height:34px;"></audio>
    </div>
</div>

<?= $this->include('tts/partials/history_table'); ?>

<!-- Save Preset Bootstrap Modal -->
<div class="modal fade" id="ttsSavePresetModal" tabindex="-1" aria-labelledby="ttsSavePresetLabel" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="ttsSavePresetLabel">Save Voice Preset</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label" for="ttsNewPresetName">Preset Name</label>
                    <input type="text" id="ttsNewPresetName" class="form-control" maxlength="120" placeholder="e.g., MDRRMO Weather Advisory">
                </div>
                <?php if (in_array('tts.presets.shared', $permissions, true)) : ?>
                    <div class="form-check form-switch">
                        <input class="form-check-input" type="checkbox" id="ttsNewPresetShared">
                        <label class="form-check-label" for="ttsNewPresetShared">Share with all LGU offices</label>
                    </div>
                <?php endif; ?>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" id="ttsConfirmSavePresetBtn" class="btn btn-primary">Save Preset</button>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection(); ?>

<?= $this->section('javascript'); ?>
<script <?= csp_script_nonce() ?>>
(function () {
    const syncThreshold = <?= (int) ($settings['tts_sync_threshold_chars'] ?? 400); ?>;
    const chunkTarget = <?= (int) ($settings['tts_chunk_target_chars'] ?? 380); ?>;
    const canRetry = <?= (in_array('tts.synthesize.sync', $permissions, true) || in_array('tts.synthesize.queue', $permissions, true)) ? 'true' : 'false'; ?>;
    const canDelete = <?= in_array('tts.audio.delete', $permissions, true) ? 'true' : 'false'; ?>;
    const canDownload = <?= in_array('tts.audio.download', $permissions, true) ? 'true' : 'false'; ?>;
    const streamBaseUrl = '<?= esc(base_url('tts/stream'), 'js'); ?>';
    const downloadBaseUrl = '<?= esc(base_url('tts/download'), 'js'); ?>';
    const voicesByEngine = {
        kokoro: <?= json_encode($kokoroVoices); ?>,
        piper: <?= json_encode($piperVoices); ?>
    };

    function getCsrfToken() {
        const meta = document.querySelector('meta[name="csrf-token"]');
        return meta ? meta.getAttribute('content') : '';
    }

    function updateCsrfToken(newToken) {
        if (!newToken) return;
        const meta = document.querySelector('meta[name="csrf-token"]');
        if (meta) meta.setAttribute('content', newToken);
        document.querySelectorAll('input[name="<?= esc(csrf_token(), 'js'); ?>"]').forEach(el => {
            el.value = newToken;
        });
    }

    async function ttsFetch(url, options = {}) {
        const headers = Object.assign({
            'Accept': 'application/json',
            'X-CSRF-TOKEN': getCsrfToken()
        }, options.headers || {});
        if (options.body && typeof options.body === 'string' && !headers['Content-Type']) {
            headers['Content-Type'] = 'application/json';
        }
        const res = await fetch(url, Object.assign({}, options, { headers }));
        const hdrToken = res.headers.get('X-CSRF-TOKEN');
        if (hdrToken) updateCsrfToken(hdrToken);
        let json = null;
        const contentType = res.headers.get('Content-Type') || '';
        if (contentType.includes('application/json')) {
            try {
                json = await res.json();
            } catch (e) {
                json = null;
            }
        }
        if (json && json.meta && json.meta.csrf_hash) {
            updateCsrfToken(json.meta.csrf_hash);
        }
        return { ok: res.ok, status: res.status, json };
    }

    const inputText = document.getElementById('ttsInputText');
    const engineSelect = document.getElementById('ttsEngineSelect');
    const voiceSelect = document.getElementById('ttsVoiceSelect');
    const rateSlider = document.getElementById('ttsRateSlider');
    const pitchSlider = document.getElementById('ttsPitchSlider');
    const pauseMultSlider = document.getElementById('ttsPauseMultSlider');
    const tailPadSlider = document.getElementById('ttsTailPaddingSlider');
    const alertBox = document.getElementById('ttsAlertBox');

    function populateVoices() {
        const eng = engineSelect.value;
        const list = voicesByEngine[eng] || [];
        voiceSelect.innerHTML = '';
        list.forEach(v => {
            const opt = document.createElement('option');
            opt.value = v.code;
            opt.textContent = v.label;
            voiceSelect.appendChild(opt);
        });
    }
    populateVoices();
    engineSelect.addEventListener('change', populateVoices);

    function updateTelemetry() {
        const len = inputText.value.length;
        document.getElementById('ttsCharCount').textContent = len;
        const chunks = len === 0 ? 0 : Math.max(1, Math.ceil(len / chunkTarget));
        document.getElementById('ttsEstChunks').textContent = chunks;
        const estSec = (len / 14.5) / parseFloat(rateSlider.value || '1');
        document.getElementById('ttsEstDuration').textContent = estSec.toFixed(1) + 's';
        const modeBadge = document.getElementById('ttsModeBadge');
        if (len <= syncThreshold) {
            modeBadge.textContent = 'Sync';
            modeBadge.className = 'badge bg-info text-dark';
        } else {
            modeBadge.textContent = 'Queued';
            modeBadge.className = 'badge bg-warning text-dark';
        }
    }
    inputText.addEventListener('input', updateTelemetry);
    rateSlider.addEventListener('input', () => {
        document.getElementById('ttsRateVal').textContent = parseFloat(rateSlider.value).toFixed(2) + 'x';
        updateTelemetry();
    });
    pitchSlider.addEventListener('input', () => {
        document.getElementById('ttsPitchVal').textContent = parseFloat(pitchSlider.value).toFixed(1);
    });
    pauseMultSlider.addEventListener('input', () => {
        document.getElementById('ttsPauseMultVal').textContent = parseFloat(pauseMultSlider.value).toFixed(1) + 'x';
    });
    tailPadSlider.addEventListener('input', () => {
        document.getElementById('ttsTailPaddingVal').textContent = tailPadSlider.value + 'ms';
    });

    document.getElementById('ttsPresetSelect').addEventListener('change', function () {
        const opt = this.options[this.selectedIndex];
        if (!opt || !opt.value) return;
        engineSelect.value = opt.dataset.engine || 'kokoro';
        populateVoices();
        if (opt.dataset.voice) voiceSelect.value = opt.dataset.voice;
        rateSlider.value = opt.dataset.rate || '1.00';
        pitchSlider.value = opt.dataset.pitch || '0.0';
        tailPadSlider.value = opt.dataset.padding || '250';
        rateSlider.dispatchEvent(new Event('input'));
        pitchSlider.dispatchEvent(new Event('input'));
        tailPadSlider.dispatchEvent(new Event('input'));
    });

    document.querySelectorAll('.tts-insert-tag').forEach(btn => {
        btn.addEventListener('click', () => {
            const start = inputText.selectionStart;
            const end = inputText.selectionEnd;
            const tag = btn.dataset.tag;
            inputText.value = inputText.value.slice(0, start) + tag + inputText.value.slice(end);
            inputText.focus();
            updateTelemetry();
        });
    });

    document.getElementById('ttsWrapPhoneticBtn').addEventListener('click', () => {
        const start = inputText.selectionStart;
        const end = inputText.selectionEnd;
        const selected = inputText.value.slice(start, end) || 'word';
        const wrapped = `[say as="phonetic"]${selected}[/say]`;
        inputText.value = inputText.value.slice(0, start) + wrapped + inputText.value.slice(end);
        updateTelemetry();
    });

    function showAlert(msg, type = 'danger') {
        alertBox.className = `alert alert-${type} mt-3 small mb-0`;
        alertBox.textContent = msg;
        alertBox.classList.remove('d-none');
    }

    const audioEl = document.getElementById('ttsAudioElement');
    const canvas = document.getElementById('ttsWaveformCanvas');
    const ctx = canvas.getContext('2d');

    function drawWaveformPlaceholder(progress = 0) {
        const w = canvas.width;
        const h = canvas.height;
        ctx.clearRect(0, 0, w, h);
        const bars = 90;
        const barW = w / bars;
        for (let i = 0; i < bars; i++) {
            const amp = 0.25 + 0.65 * Math.abs(Math.sin(i * 0.45) * Math.cos(i * 0.17));
            const barH = h * amp;
            const x = i * barW;
            const y = (h - barH) / 2;
            ctx.fillStyle = (i / bars) <= progress ? '#0d6efd' : '#cbd5e1';
            ctx.fillRect(x + 1, y, Math.max(2, barW - 2), barH);
        }
    }
    drawWaveformPlaceholder(0);

    audioEl.addEventListener('timeupdate', () => {
        if (audioEl.duration > 0) {
            drawWaveformPlaceholder(audioEl.currentTime / audioEl.duration);
        }
    });

    canvas.addEventListener('click', (e) => {
        if (!audioEl.duration) return;
        const rect = canvas.getBoundingClientRect();
        const pct = Math.max(0, Math.min(1, (e.clientX - rect.left) / rect.width));
        audioEl.currentTime = pct * audioEl.duration;
    });

    document.querySelectorAll('.tts-speed-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            audioEl.playbackRate = parseFloat(btn.dataset.speed);
            document.querySelectorAll('.tts-speed-btn').forEach(b => b.className = 'btn btn-xs btn-outline-secondary py-0 px-2 tts-speed-btn');
            btn.className = 'btn btn-xs btn-primary py-0 px-2 tts-speed-btn';
        });
    });

    function loadPlayer(streamUrl, downloadUrl, label) {
        document.getElementById('ttsPlayerDock').classList.remove('d-none');
        document.getElementById('ttsPlayerTitle').textContent = label || 'Generated Audio';
        document.getElementById('ttsPlayerDownloadBtn').href = downloadUrl;
        audioEl.src = streamUrl;
        audioEl.play().catch(() => {});
    }

    async function runPreview(textOverride) {
        const res = await ttsFetch('<?= esc(base_url('tts/api/preview'), 'js'); ?>', {
            method: 'POST',
            body: JSON.stringify({
                text: textOverride,
                engine_driver: engineSelect.value,
                voice_code: voiceSelect.value,
                speech_rate: rateSlider.value
            })
        });
        if (!res.ok) {
            showAlert(res.json.errors?.[0]?.message || 'Preview failed');
            return;
        }
        const b64 = res.json.data.audio_base64;
        audioEl.src = 'data:audio/wav;base64,' + b64;
        document.getElementById('ttsPlayerDock').classList.remove('d-none');
        document.getElementById('ttsPlayerTitle').textContent = 'Audition Preview';
        audioEl.play().catch(() => {});
    }

    document.getElementById('ttsAuditionBtn').addEventListener('click', () => {
        runPreview('Good day, citizens of Paete! This is a voice audition preview.');
    });

    document.getElementById('ttsPreviewSelectionBtn').addEventListener('click', () => {
        const sel = inputText.value.slice(inputText.selectionStart, inputText.selectionEnd).trim();
        runPreview(sel || inputText.value.slice(0, 200) || 'Preview text sample.');
    });

    function updateHistoryRow(d) {
        const row = document.querySelector(`#ttsHistoryBody tr[data-uuid="${CSS.escape(d.uuid)}"]`);
        if (!row) return;
        row.dataset.status = d.status;

        const durCell = row.querySelector('td:nth-child(4)');
        if (durCell && d.duration_seconds !== undefined) {
            durCell.textContent = Number(d.duration_seconds || 0).toFixed(2) + 's';
        }

        const badgeCell = row.querySelector('td:nth-child(5)');
        if (badgeCell) {
            const badge = document.createElement('span');
            if (d.status === 'completed') {
                badge.className = 'badge bg-success';
                badge.textContent = 'Completed';
            } else if (d.status === 'processing') {
                badge.className = 'badge bg-primary';
                badge.textContent = `Processing (${d.completed_chunks}/${d.total_chunks})`;
            } else if (d.status === 'queued') {
                badge.className = 'badge bg-warning text-dark';
                badge.textContent = 'Queued';
            } else if (d.status === 'failed') {
                badge.className = 'badge bg-danger';
                badge.textContent = 'Failed';
                if (d.error_message) badge.title = d.error_message;
            } else {
                badge.className = 'badge bg-secondary';
                badge.textContent = 'Cancelled';
            }
            badgeCell.replaceChildren(badge);
        }

        const actCell = row.querySelector('td:nth-child(7)');
        if (actCell) {
            const frag = document.createDocumentFragment();
            const label = row.dataset.label || ('Job ' + d.uuid.slice(0, 8));
            if (d.status === 'completed') {
                const playBtn = document.createElement('button');
                playBtn.type = 'button';
                playBtn.className = 'btn btn-sm btn-outline-primary tts-play-history me-1';
                playBtn.dataset.uuid = d.uuid;
                playBtn.dataset.stream = d.stream_url || `${streamBaseUrl}/${d.uuid}`;
                playBtn.dataset.download = d.download_url || `${downloadBaseUrl}/${d.uuid}`;
                playBtn.dataset.label = label;
                playBtn.textContent = 'Play';
                frag.appendChild(playBtn);

                if (canDownload) {
                    const dlLink = document.createElement('a');
                    dlLink.href = d.download_url || `${downloadBaseUrl}/${d.uuid}`;
                    dlLink.className = 'btn btn-sm btn-outline-success me-1';
                    dlLink.textContent = 'Download';
                    frag.appendChild(dlLink);
                }
            } else if (d.status === 'queued' || d.status === 'processing') {
                const cancelBtn = document.createElement('button');
                cancelBtn.type = 'button';
                cancelBtn.className = 'btn btn-sm btn-outline-warning tts-cancel-history me-1';
                cancelBtn.dataset.uuid = d.uuid;
                cancelBtn.textContent = 'Cancel';
                frag.appendChild(cancelBtn);
            } else if ((d.status === 'failed' || d.status === 'cancelled') && canRetry) {
                const retryBtn = document.createElement('button');
                retryBtn.type = 'button';
                retryBtn.className = 'btn btn-sm btn-outline-info tts-retry-history me-1';
                retryBtn.dataset.uuid = d.uuid;
                retryBtn.textContent = 'Retry';
                frag.appendChild(retryBtn);
            }

            if (canDelete) {
                const delBtn = document.createElement('button');
                delBtn.type = 'button';
                delBtn.className = 'btn btn-sm btn-outline-danger tts-delete-history';
                delBtn.dataset.uuid = d.uuid;
                delBtn.textContent = 'Delete';
                frag.appendChild(delBtn);
            }
            actCell.replaceChildren(frag);
        }
    }

    let pollTimer = null;
    function startPolling(uuid) {
        const wrap = document.getElementById('ttsQueueProgressWrap');
        const bar = document.getElementById('ttsQueueProgressBar');
        const txt = document.getElementById('ttsQueueStatusText');
        const pct = document.getElementById('ttsQueuePercentText');
        wrap.classList.remove('d-none');

        const pollOnce = async () => {
            const res = await ttsFetch('<?= esc(base_url('tts/api/status'), 'js'); ?>/' + uuid, { method: 'GET' });
            if (!res.ok || !res.json || !res.json.data) {
                if (res.status === 401 || res.status === 403 || res.status === 404) {
                    clearInterval(pollTimer);
                    showAlert(res.json?.errors?.[0]?.message || 'Session or job status unavailable. Please refresh.');
                }
                return;
            }
            const d = res.json.data;
            bar.style.width = d.progress_percent + '%';
            pct.textContent = d.progress_percent + '%';
            if (d.status === 'processing' && d.completed_chunks >= d.total_chunks) {
                txt.textContent = `Status: processing (finalizing & mastering audio...)`;
            } else {
                txt.textContent = `Status: ${d.status} (${d.completed_chunks}/${d.total_chunks} chunks)`;
            }
            updateHistoryRow(d);
            if (d.status === 'completed') {
                clearInterval(pollTimer);
                loadPlayer(d.stream_url, d.download_url, 'Completed Job ' + uuid.slice(0, 8));
                showAlert('Queued synthesis completed!', 'success');
            } else if (d.status === 'failed' || d.status === 'cancelled') {
                clearInterval(pollTimer);
                showAlert(d.error_message || ('Job ' + d.status));
            }
        };

        if (pollTimer) clearInterval(pollTimer);
        pollOnce();
        pollTimer = setInterval(pollOnce, 2000);
    }

    document.getElementById('ttsSynthesizeBtn').addEventListener('click', async () => {
        alertBox.classList.add('d-none');
        const btn = document.getElementById('ttsSynthesizeBtn');
        btn.disabled = true;
        btn.textContent = 'Synthesizing...';
        try {
            const res = await ttsFetch('<?= esc(base_url('tts/api/synthesize'), 'js'); ?>', {
                method: 'POST',
                body: JSON.stringify({
                    text: inputText.value,
                    preset_id: document.getElementById('ttsPresetSelect').value || null,
                    engine_driver: engineSelect.value,
                    voice_code: voiceSelect.value,
                    speech_rate: rateSlider.value,
                    pitch_shift: pitchSlider.value,
                    pause_multiplier: pauseMultSlider.value,
                    tail_padding_ms: tailPadSlider.value,
                    file_format: document.getElementById('ttsFormatSelect').value,
                    loudnorm: document.getElementById('ttsLoudnormToggle').checked ? 1 : 0
                })
            });
            if (!res.ok) {
                showAlert(res.json.errors?.[0]?.message || 'Synthesis failed');
            } else {
                const d = res.json.data;
                if (d.mode === 'queued') {
                    showAlert(`Queued (${d.total_chunks} chunks). Processing in background...`, 'info');
                    startPolling(d.uuid);
                } else {
                    loadPlayer(d.stream_url, d.download_url, inputText.value.slice(0, 50));
                    showAlert(d.mode === 'cache_hit' ? 'Loaded from deduplication cache (0 quota used).' : 'Synthesis completed!', 'success');
                }
            }
        } finally {
            btn.disabled = false;
            btn.textContent = 'Generate Speech';
        }
    });

    document.getElementById('ttsConfirmSavePresetBtn').addEventListener('click', async () => {
        const name = document.getElementById('ttsNewPresetName').value.trim();
        const sharedEl = document.getElementById('ttsNewPresetShared');
        const res = await ttsFetch('<?= esc(base_url('tts/api/presets'), 'js'); ?>', {
            method: 'POST',
            body: JSON.stringify({
                preset_name: name,
                engine_driver: engineSelect.value,
                voice_code: voiceSelect.value,
                speech_rate: rateSlider.value,
                pitch_shift: pitchSlider.value,
                silence_padding_ms: tailPadSlider.value,
                is_shared: sharedEl && sharedEl.checked ? 1 : 0
            })
        });
        if (res.ok) {
            window.location.reload();
        } else {
            alert(res.json.errors?.[0]?.message || 'Failed to save preset');
        }
    });

    const historyBody = document.getElementById('ttsHistoryBody');
    if (historyBody) {
        historyBody.addEventListener('click', async (e) => {
            const playBtn = e.target.closest('.tts-play-history');
            if (playBtn) {
                loadPlayer(playBtn.dataset.stream, playBtn.dataset.download, playBtn.dataset.label);
                return;
            }

            const cancelBtn = e.target.closest('.tts-cancel-history');
            if (cancelBtn) {
                cancelBtn.disabled = true;
                await ttsFetch('<?= esc(base_url('tts/api/cancel'), 'js'); ?>/' + cancelBtn.dataset.uuid, { method: 'POST' });
                window.location.reload();
                return;
            }

            const retryBtn = e.target.closest('.tts-retry-history');
            if (retryBtn) {
                retryBtn.disabled = true;
                retryBtn.textContent = 'Retrying...';
                try {
                    const res = await ttsFetch('<?= esc(base_url('tts/api/retry'), 'js'); ?>/' + retryBtn.dataset.uuid, { method: 'POST' });
                    if (!res.ok || !res.json || !res.json.data) {
                        showAlert(res.json?.errors?.[0]?.message || 'Retry failed');
                        retryBtn.disabled = false;
                        retryBtn.textContent = 'Retry';
                        return;
                    }
                    const d = res.json.data;
                    updateHistoryRow({
                        uuid: d.uuid,
                        status: 'queued',
                        completed_chunks: 0,
                        total_chunks: d.total_chunks
                    });
                    showAlert(`Re-queued (${d.total_chunks} chunks). Processing in background...`, 'info');
                    startPolling(d.uuid);
                } catch (err) {
                    showAlert('Retry request failed.');
                    retryBtn.disabled = false;
                    retryBtn.textContent = 'Retry';
                }
                return;
            }

            const delBtn = e.target.closest('.tts-delete-history');
            if (delBtn) {
                if (!confirm('Delete this audio generation?')) return;
                await ttsFetch('<?= esc(base_url('tts/api/history'), 'js'); ?>/' + delBtn.dataset.uuid, { method: 'DELETE' });
                window.location.reload();
            }
        });

        const activeRow = historyBody.querySelector('tr[data-status="processing"], tr[data-status="queued"]');
        if (activeRow && activeRow.dataset.uuid) {
            startPolling(activeRow.dataset.uuid);
        }
    }

    // Live health badge probe
    ttsFetch('<?= esc(base_url('tts/api/health-probe'), 'js'); ?>', { method: 'POST' })
        .then(({ ok, json }) => {
            const badge = document.getElementById('ttsHealthBadge');
            if (!ok) {
                badge.textContent = 'Engine Probe Error';
                badge.className = 'badge bg-danger px-3 py-2';
                return;
            }
            const d = json.data;
            if (d.kokoro.ok) {
                badge.textContent = `Kokoro Online (${d.kokoro.latency_ms}ms)`;
                badge.className = 'badge bg-success px-3 py-2';
            } else if (d.piper.ok) {
                badge.textContent = 'Kokoro Offline • Piper Ready';
                badge.className = 'badge bg-warning text-dark px-3 py-2';
            } else {
                badge.textContent = 'Engines Offline';
                badge.className = 'badge bg-danger px-3 py-2';
            }
        }).catch(() => {});
})();
</script>
<?= $this->endSection(); ?>
