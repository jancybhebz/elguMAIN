<div class="table-responsive">
    <table class="table table-sm table-hover align-middle data-table w-100" id="wpSyncLogsTable">
        <thead class="table-light">
            <tr>
                <th>Time (UTC)</th>
                <th>Direction</th>
                <th>Event</th>
                <th>Module / Record</th>
                <th>HTTP</th>
                <th>Duration</th>
                <th class="actions-column">Actions</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($logs as $log) : ?>
                <?php
                $status = (int) ($log['http_status'] ?? 0);
                $badge  = ($status >= 200 && $status < 300) ? 'bg-success' : ($status >= 400 ? 'bg-danger' : 'bg-secondary');
                ?>
                <tr>
                    <td class="small text-nowrap"><?= esc((string) ($log['created_at'] ?? '')); ?></td>
                    <td>
                        <span class="badge <?= ($log['direction'] ?? '') === 'INBOUND_WP_TO_CI4' ? 'bg-info text-dark' : 'bg-primary'; ?>">
                            <?= esc((string) ($log['direction'] ?? '')); ?>
                        </span>
                    </td>
                    <td class="small font-monospace"><?= esc((string) ($log['event_type'] ?? '')); ?></td>
                    <td class="small">
                        <?php if (! empty($log['lgu_module'])) : ?>
                            <code><?= esc((string) $log['lgu_module']); ?>#<?= esc((string) ($log['lgu_record_id'] ?? '')); ?></code>
                        <?php else : ?>
                            <span class="text-muted">&mdash;</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <span class="badge <?= $badge; ?>"><?= $status > 0 ? esc((string) $status) : 'ERR'; ?></span>
                    </td>
                    <td class="small"><?= $log['duration_ms'] !== null ? esc((string) $log['duration_ms']) . ' ms' : '&mdash;'; ?></td>
                    <td class="text-nowrap">
                        <button type="button" class="btn btn-outline-secondary btn-sm btn-inspect-log"
                            data-request="<?= esc((string) ($log['request_summary_json'] ?? '{}'), 'attr'); ?>"
                            data-response="<?= esc((string) ($log['response_body_json'] ?? '{}'), 'attr'); ?>">
                            Inspect
                        </button>
                        <?php if (! empty($log['lgu_module']) && ! empty($log['lgu_record_id'])) : ?>
                            <button type="button" class="btn btn-outline-primary btn-sm btn-resync-row"
                                data-module="<?= esc((string) $log['lgu_module'], 'attr'); ?>"
                                data-record-id="<?= esc((string) $log['lgu_record_id'], 'attr'); ?>">
                                <span class="spinner-border spinner-border-sm me-1 d-none" role="status" aria-hidden="true"></span>
                                Re-Sync Now
                            </button>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>
