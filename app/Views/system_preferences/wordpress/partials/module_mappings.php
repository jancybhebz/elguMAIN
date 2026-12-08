<div class="accordion" id="wpModulesAccordion">
    <?php $idx = 0; ?>
    <?php foreach ($modules as $modKey => $modCfg) : ?>
        <?php
        $idx++;
        $collapseId = 'collapseModule_' . preg_replace('/[^a-z0-9_]/i', '_', (string) $modKey);
        $isEnabled  = ! empty($modCfg['enabled']);
        $mimesStr   = implode(', ', (array) ($modCfg['allowed_mimes'] ?? ['application/pdf']));
        $taxJson    = json_encode($modCfg['taxonomies'] ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
        ?>
        <div class="accordion-item mb-2 border rounded">
            <h2 class="accordion-header" id="heading_<?= esc($collapseId, 'attr'); ?>">
                <button class="accordion-button <?= $idx > 1 ? 'collapsed' : ''; ?> py-2" type="button"
                    data-bs-toggle="collapse" data-bs-target="#<?= esc($collapseId, 'attr'); ?>">
                    <span class="fw-semibold me-2"><?= esc((string) ($modCfg['label'] ?? $modKey)); ?></span>
                    <span class="badge <?= $isEnabled ? 'bg-success' : 'bg-secondary'; ?> ms-auto me-2">
                        <?= $isEnabled ? 'Enabled' : 'Disabled'; ?>
                    </span>
                </button>
            </h2>
            <div id="<?= esc($collapseId, 'attr'); ?>" class="accordion-collapse collapse <?= $idx === 1 ? 'show' : ''; ?>"
                data-bs-parent="#wpModulesAccordion">
                <div class="accordion-body">
                    <form class="wp-module-mapping-form row g-3" data-module="<?= esc((string) $modKey, 'attr'); ?>">
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">WordPress CPT Slug</label>
                            <input type="text" class="form-control font-monospace" name="wp_post_type"
                                value="<?= esc((string) ($modCfg['wp_post_type'] ?? ''), 'attr'); ?>" required>
                        </div>
                        <div class="col-md-3">
                            <label class="form-label fw-semibold">Default Post Status</label>
                            <select class="form-select" name="default_post_status">
                                <?php $curStatus = (string) ($modCfg['default_post_status'] ?? 'publish'); ?>
                                <?php foreach (['publish', 'draft', 'pending', 'private'] as $st) : ?>
                                    <option value="<?= esc($st, 'attr'); ?>" <?= $curStatus === $st ? 'selected' : ''; ?>>
                                        <?= esc(ucfirst($st)); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label fw-semibold">Max File Size (MB)</label>
                            <input type="number" class="form-control" name="max_file_size_mb" min="1" max="100"
                                value="<?= esc((string) ($modCfg['max_file_size_mb'] ?? 15), 'attr'); ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label fw-semibold">Allowed MIME Types</label>
                            <input type="text" class="form-control font-monospace" name="allowed_mimes"
                                value="<?= esc($mimesStr, 'attr'); ?>">
                        </div>

                        <div class="col-md-8">
                            <label class="form-label fw-semibold">Taxonomy Slug Map (JSON)</label>
                            <textarea class="form-control font-monospace small" name="taxonomies_json" rows="3"><?= esc((string) $taxJson); ?></textarea>
                        </div>

                        <div class="col-md-4 d-flex flex-column justify-content-center gap-2">
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="enabled" value="1"
                                    <?= $isEnabled ? 'checked' : ''; ?>>
                                <label class="form-check-label">Module Sync Enabled</label>
                            </div>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="allow_auto_terms" value="1"
                                    <?= ! empty($modCfg['allow_auto_terms']) ? 'checked' : ''; ?>>
                                <label class="form-check-label">Auto-Create Taxonomy Terms</label>
                            </div>
                            <div class="form-check form-switch">
                                <input class="form-check-input" type="checkbox" name="in_place_media_replace" value="1"
                                    <?= ! empty($modCfg['in_place_media_replace']) ? 'checked' : ''; ?>>
                                <label class="form-check-label">In-Place Media Replacement</label>
                            </div>
                        </div>

                        <div class="col-12 d-flex justify-content-between">
                            <button type="button" class="btn btn-outline-secondary btn-sm btn-reset-module"
                                data-module="<?= esc((string) $modKey, 'attr'); ?>">
                                Reset to Seed Defaults
                            </button>
                            <button type="submit" class="btn btn-primary btn-sm">
                                <span class="spinner-border spinner-border-sm me-1 d-none" role="status" aria-hidden="true"></span>
                                Save <?= esc((string) $modKey); ?>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    <?php endforeach; ?>
</div>
