<?php
$dispatchMode = (string) ($settings['dispatch_mode'] ?? 'async_queue');
?>
<form id="wpQueuePolicyForm" class="row g-3">
    <div class="col-md-4">
        <label for="wpDispatchMode" class="form-label fw-semibold">Dispatch Mode</label>
        <select class="form-select" id="wpDispatchMode" name="dispatch_mode">
            <option value="async_queue" <?= $dispatchMode === 'async_queue' ? 'selected' : ''; ?>>
                Async Queue (CLI Worker — Recommended)
            </option>
            <option value="immediate_non_blocking" <?= $dispatchMode === 'immediate_non_blocking' ? 'selected' : ''; ?>>
                Immediate Non-Blocking (On Event)
            </option>
        </select>
        <div class="form-text">Core LGU CRUD controllers never block regardless of mode.</div>
    </div>

    <div class="col-md-2">
        <label for="wpBatchSize" class="form-label fw-semibold">Worker Batch Size</label>
        <input type="number" class="form-control" id="wpBatchSize" name="worker_batch_size" min="1" max="200"
            value="<?= esc((string) ($settings['worker_batch_size'] ?? 20), 'attr'); ?>" required>
    </div>

    <div class="col-md-2">
        <label for="wpMaxRetries" class="form-label fw-semibold">Max Retry Attempts</label>
        <input type="number" class="form-control" id="wpMaxRetries" name="max_retry_attempts" min="1" max="15"
            value="<?= esc((string) ($settings['max_retry_attempts'] ?? 5), 'attr'); ?>" required>
        <div class="form-text">Backoff: 1m, 5m, 15m, 45m, 2h</div>
    </div>

    <div class="col-md-2">
        <label for="wpCbThreshold" class="form-label fw-semibold">Circuit Breaker Threshold</label>
        <input type="number" class="form-control" id="wpCbThreshold" name="circuit_breaker_threshold" min="1" max="50"
            value="<?= esc((string) ($settings['circuit_breaker_threshold'] ?? 5), 'attr'); ?>" required>
    </div>

    <div class="col-md-2">
        <label for="wpLogRetention" class="form-label fw-semibold">Log Retention (Days)</label>
        <input type="number" class="form-control" id="wpLogRetention" name="log_retention_days" min="7" max="365"
            value="<?= esc((string) ($settings['log_retention_days'] ?? 90), 'attr'); ?>" required>
    </div>

    <div class="col-12 d-flex justify-content-between align-items-center pt-2">
        <button type="button" class="btn btn-outline-warning btn-sm" id="btnBulkResyncFailed">
            <span class="spinner-border spinner-border-sm me-1 d-none" role="status" aria-hidden="true"></span>
            Bulk Re-Sync Failed Mappings
        </button>
        <button type="submit" class="btn btn-primary">
            <span class="spinner-border spinner-border-sm me-1 d-none" role="status" aria-hidden="true"></span>
            Save Queue Policy
        </button>
    </div>
</form>
