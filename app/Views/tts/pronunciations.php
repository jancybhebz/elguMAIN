<?= $this->extend('layouts/main'); ?>

<?= $this->section('styles'); ?>
<meta name="csrf-token" content="<?= esc(csrf_hash(), 'attr'); ?>">
<?= $this->endSection(); ?>

<?= $this->section('content'); ?>
<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h4 class="mb-0 fw-bold">Pronunciation Lexicon</h4>
        <small class="text-muted">Manage Philippine LGU, Paete barangay, and personal phonetic rules</small>
    </div>
    <div class="d-flex gap-2">
        <a href="<?= esc(base_url('tts'), 'attr'); ?>" class="btn btn-sm btn-outline-secondary">Studio</a>
        <a href="<?= esc(base_url('tts/pronunciations'), 'attr'); ?>" class="btn btn-sm btn-primary">Lexicon</a>
        <?php if (in_array('tts.settings.manage', $permissions, true)) : ?>
            <a href="<?= esc(base_url('tts/settings'), 'attr'); ?>" class="btn btn-sm btn-outline-secondary">Settings</a>
        <?php endif; ?>
    </div>
</div>

<!-- Live Normalization Diff Sandbox -->
<div class="card border-0 shadow-sm mb-4">
    <div class="card-header bg-white fw-semibold">Live Normalization Diff Sandbox</div>
    <div class="card-body">
        <div class="row g-3">
            <div class="col-md-6">
                <label class="form-label small fw-semibold" for="ttsLexiconTestInput">Before (Raw Input)</label>
                <textarea id="ttsLexiconTestInput" class="form-control" rows="3">Hon. Punong Barangay of Brgy. Quinale announced Php 50,000.00 assistance under RA 7160 via MSWDO.</textarea>
            </div>
            <div class="col-md-6">
                <label class="form-label small fw-semibold" for="ttsLexiconTestOutput">After (Normalized Text)</label>
                <textarea id="ttsLexiconTestOutput" class="form-control bg-light" rows="3" readonly></textarea>
            </div>
        </div>
        <div class="d-flex justify-content-between align-items-center mt-2">
            <small class="text-muted" id="ttsLexiconTestMeta">Click Test Normalization to inspect rules applied.</small>
            <button type="button" id="ttsRunLexiconTestBtn" class="btn btn-sm btn-primary">Test Normalization</button>
        </div>
    </div>
</div>

<!-- Scope Tabs & Actions -->
<div class="card border-0 shadow-sm">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
        <ul class="nav nav-tabs card-header-tabs" role="tablist">
            <li class="nav-item">
                <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabGlobalLexicon" type="button">Global LGU Lexicon (<?= count($globalRules); ?>)</button>
            </li>
            <li class="nav-item">
                <button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabPersonalLexicon" type="button">Personal Rules (<?= count($personalRules); ?>)</button>
            </li>
        </ul>
        <div class="d-flex gap-2">
            <button type="button" id="ttsExportJsonBtn" class="btn btn-sm btn-outline-secondary">Export JSON</button>
            <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#ttsPronModal" id="ttsAddRuleBtn">Add Rule</button>
        </div>
    </div>
    <div class="card-body tab-content">
        <div class="tab-pane fade show active" id="tabGlobalLexicon">
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Priority</th>
                            <th>Pattern</th>
                            <th>Phonetic Replacement</th>
                            <th>Regex</th>
                            <th>Active</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($globalRules as $r) : ?>
                            <tr>
                                <td><?= (int) $r['priority_order']; ?></td>
                                <td><code><?= esc($r['term_pattern']); ?></code></td>
                                <td><?= esc($r['phonetic_replacement']); ?></td>
                                <td><?= (int) $r['is_regex'] === 1 ? '<span class="badge bg-info text-dark">Regex</span>' : 'Literal'; ?></td>
                                <td>
                                    <button type="button" class="btn btn-xs btn-outline-secondary tts-toggle-rule" data-id="<?= (int) $r['id']; ?>">
                                        <?= (int) $r['is_active'] === 1 ? 'Active' : 'Disabled'; ?>
                                    </button>
                                </td>
                                <td class="text-end">
                                    <?php if (in_array('tts.lexicon.global', $permissions, true)) : ?>
                                        <button type="button" class="btn btn-sm btn-outline-danger tts-delete-rule" data-id="<?= (int) $r['id']; ?>">Delete</button>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
        <div class="tab-pane fade" id="tabPersonalLexicon">
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Priority</th>
                            <th>Pattern</th>
                            <th>Phonetic Replacement</th>
                            <th>Regex</th>
                            <th>Active</th>
                            <th class="text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($personalRules)) : ?>
                            <tr><td colspan="6" class="text-center text-muted py-3">No personal rules yet.</td></tr>
                        <?php else : ?>
                            <?php foreach ($personalRules as $r) : ?>
                                <tr>
                                    <td><?= (int) $r['priority_order']; ?></td>
                                    <td><code><?= esc($r['term_pattern']); ?></code></td>
                                    <td><?= esc($r['phonetic_replacement']); ?></td>
                                    <td><?= (int) $r['is_regex'] === 1 ? '<span class="badge bg-info text-dark">Regex</span>' : 'Literal'; ?></td>
                                    <td>
                                        <button type="button" class="btn btn-xs btn-outline-secondary tts-toggle-rule" data-id="<?= (int) $r['id']; ?>">
                                            <?= (int) $r['is_active'] === 1 ? 'Active' : 'Disabled'; ?>
                                        </button>
                                    </td>
                                    <td class="text-end">
                                        <button type="button" class="btn btn-sm btn-outline-danger tts-delete-rule" data-id="<?= (int) $r['id']; ?>">Delete</button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Add/Edit Pronunciation Bootstrap Modal -->
<div class="modal fade" id="ttsPronModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Add Pronunciation Rule</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3">
                    <label class="form-label" for="ttsRuleScope">Scope</label>
                    <select id="ttsRuleScope" class="form-select">
                        <option value="personal">Personal</option>
                        <?php if (in_array('tts.lexicon.global', $permissions, true)) : ?>
                            <option value="global">Global (All Offices)</option>
                        <?php endif; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="ttsRulePattern">Term / Regex Pattern</label>
                    <input type="text" id="ttsRulePattern" class="form-control" maxlength="191" placeholder="e.g., Brgy\.? or Quinale">
                </div>
                <div class="mb-3">
                    <label class="form-label" for="ttsRuleReplacement">Phonetic Replacement</label>
                    <input type="text" id="ttsRuleReplacement" class="form-control" maxlength="255" placeholder="e.g., Kee-nah-leh">
                </div>
                <div class="row g-2">
                    <div class="col-6">
                        <label class="form-label" for="ttsRulePriority">Priority Order</label>
                        <input type="number" id="ttsRulePriority" class="form-control" value="50" min="1" max="9999">
                    </div>
                    <div class="col-6 pt-4">
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="ttsRuleIsRegex">
                            <label class="form-check-label" for="ttsRuleIsRegex">PCRE Regex</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="button" id="ttsSaveRuleBtn" class="btn btn-primary">Save Rule</button>
            </div>
        </div>
    </div>
</div>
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
    async function apiCall(url, payload) {
        const res = await fetch(url, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': getCsrf() },
            body: JSON.stringify(payload)
        });
        setCsrf(res.headers.get('X-CSRF-TOKEN'));
        const json = await res.json();
        if (json?.meta?.csrf_hash) setCsrf(json.meta.csrf_hash);
        return { ok: res.ok, json };
    }

    document.getElementById('ttsRunLexiconTestBtn').addEventListener('click', async () => {
        const text = document.getElementById('ttsLexiconTestInput').value;
        const { ok, json } = await apiCall('<?= esc(base_url('tts/api/pronunciations/test'), 'js'); ?>', { text });
        if (ok) {
            document.getElementById('ttsLexiconTestOutput').value = json.data.normalized_text;
            document.getElementById('ttsLexiconTestMeta').textContent =
                `Applied ${json.data.rules_applied} rule(s) across ${json.data.chunk_count} chunk(s).`;
        }
    });

    document.getElementById('ttsSaveRuleBtn').addEventListener('click', async () => {
        const { ok, json } = await apiCall('<?= esc(base_url('tts/api/pronunciations'), 'js'); ?>', {
            scope: document.getElementById('ttsRuleScope').value,
            term_pattern: document.getElementById('ttsRulePattern').value,
            phonetic_replacement: document.getElementById('ttsRuleReplacement').value,
            priority_order: document.getElementById('ttsRulePriority').value,
            is_regex: document.getElementById('ttsRuleIsRegex').checked ? 1 : 0
        });
        if (ok) window.location.reload();
        else alert(json.errors?.[0]?.message || 'Failed to save rule');
    });

    document.querySelectorAll('.tts-toggle-rule').forEach(btn => {
        btn.addEventListener('click', async () => {
            await apiCall('<?= esc(base_url('tts/api/pronunciations'), 'js'); ?>', { action: 'toggle', id: btn.dataset.id });
            window.location.reload();
        });
    });

    document.querySelectorAll('.tts-delete-rule').forEach(btn => {
        btn.addEventListener('click', async () => {
            if (!confirm('Delete this rule?')) return;
            await apiCall('<?= esc(base_url('tts/api/pronunciations'), 'js'); ?>', { action: 'delete', id: btn.dataset.id });
            window.location.reload();
        });
    });

    document.getElementById('ttsExportJsonBtn').addEventListener('click', () => {
        const data = <?= json_encode(array_merge($globalRules, $personalRules)); ?>;
        const blob = new Blob([JSON.stringify(data, null, 2)], { type: 'application/json' });
        const a = document.createElement('a');
        a.href = URL.createObjectURL(blob);
        a.download = 'paete-tts-pronunciations.json';
        a.click();
    });
})();
</script>
<?= $this->endSection(); ?>
