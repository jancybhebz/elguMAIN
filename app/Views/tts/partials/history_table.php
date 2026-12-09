<div class="card border-0 shadow-sm mt-4">
    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2 py-3">
        <h5 class="mb-0 fw-semibold">
            <i data-feather="clock" class="me-1" style="width:16px;height:16px;"></i>
            Synthesis History
        </h5>
        <div class="d-flex flex-wrap gap-2">
            <input type="text" id="ttsHistorySearch" class="form-control form-control-sm" style="width:200px;" placeholder="Search script text...">
            <select id="ttsHistoryStatusFilter" class="form-select form-select-sm" style="width:140px;">
                <option value="">All Statuses</option>
                <option value="completed">Completed</option>
                <option value="queued">Queued</option>
                <option value="processing">Processing</option>
                <option value="failed">Failed</option>
                <option value="cancelled">Cancelled</option>
            </select>
            <button type="button" id="ttsRefreshHistoryBtn" class="btn btn-sm btn-outline-secondary">Refresh</button>
        </div>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0" id="ttsHistoryTable">
            <thead class="table-light">
                <tr>
                    <th>Script Excerpt</th>
                    <th>Engine / Voice</th>
                    <th>Format</th>
                    <th>Duration</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody id="ttsHistoryBody">
                <?php if (empty($recentHistory)) : ?>
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">No synthesis generations yet.</td>
                    </tr>
                <?php else : ?>
                    <?php foreach ($recentHistory as $item) : ?>
                        <?php
                        $statusBadge = match ($item['status'] ?? '') {
                            'completed'  => 'bg-success',
                            'processing' => 'bg-primary',
                            'queued'     => 'bg-warning text-dark',
                            'failed'     => 'bg-danger',
                            default      => 'bg-secondary',
                        };
                        $excerpt = mb_strimwidth((string) ($item['input_text'] ?? ''), 0, 75, '...');
                        ?>
                        <tr data-uuid="<?= esc($item['uuid'], 'attr'); ?>" data-status="<?= esc($item['status'] ?? '', 'attr'); ?>" data-label="<?= esc($excerpt, 'attr'); ?>">
                            <td class="small"><?= esc($excerpt); ?></td>
                            <td class="small">
                                <span class="badge bg-light text-dark border"><?= esc($item['engine_driver']); ?></span>
                                <code><?= esc($item['voice_code']); ?></code>
                            </td>
                            <td class="small"><?= esc($item['file_format']); ?></td>
                            <td class="small"><?= number_format((float) ($item['duration_seconds'] ?? 0), 2); ?>s</td>
                            <td>
                                <?php
                                $errTitle = '';
                                if (($item['status'] ?? '') === 'failed' && ! empty($item['error_message'])) {
                                    $decodedErr = json_decode((string) $item['error_message'], true);
                                    if (! is_array($decodedErr)) {
                                        $errTitle = (string) $item['error_message'];
                                    }
                                }
                                $statusLabel = ucfirst((string) $item['status']);
                                if (($item['status'] ?? '') === 'processing') {
                                    $statusLabel .= ' (' . (int) ($item['completed_chunks'] ?? 0) . '/' . (int) ($item['total_chunks'] ?? 1) . ')';
                                }
                                ?>
                                <span class="badge <?= $statusBadge; ?>"<?= $errTitle !== '' ? ' title="' . esc($errTitle, 'attr') . '"' : ''; ?>><?= esc($statusLabel); ?></span>
                            </td>
                            <td class="small text-muted"><?= esc((string) ($item['created_at'] ?? '')); ?></td>
                            <td class="text-end">
                                <?php if (($item['status'] ?? '') === 'completed') : ?>
                                    <button type="button"
                                        class="btn btn-sm btn-outline-primary tts-play-history"
                                        data-uuid="<?= esc($item['uuid'], 'attr'); ?>"
                                        data-stream="<?= esc(base_url('tts/stream/' . $item['uuid']), 'attr'); ?>"
                                        data-download="<?= esc(base_url('tts/download/' . $item['uuid']), 'attr'); ?>"
                                        data-label="<?= esc($excerpt, 'attr'); ?>">
                                        Play
                                    </button>
                                    <a href="<?= esc(base_url('tts/download/' . $item['uuid']), 'attr'); ?>" class="btn btn-sm btn-outline-success">Download</a>
                                <?php elseif (in_array($item['status'] ?? '', ['queued', 'processing'], true)) : ?>
                                    <button type="button" class="btn btn-sm btn-outline-warning tts-cancel-history" data-uuid="<?= esc($item['uuid'], 'attr'); ?>">Cancel</button>
                                <?php elseif (in_array($item['status'] ?? '', ['failed', 'cancelled'], true)
                                    && (in_array('tts.synthesize.sync', $permissions ?? [], true) || in_array('tts.synthesize.queue', $permissions ?? [], true))) : ?>
                                    <button type="button" class="btn btn-sm btn-outline-info tts-retry-history" data-uuid="<?= esc($item['uuid'], 'attr'); ?>">Retry</button>
                                <?php endif; ?>
                                <?php if (in_array('tts.audio.delete', $permissions ?? [], true)) : ?>
                                    <button type="button" class="btn btn-sm btn-outline-danger tts-delete-history" data-uuid="<?= esc($item['uuid'], 'attr'); ?>">Delete</button>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
