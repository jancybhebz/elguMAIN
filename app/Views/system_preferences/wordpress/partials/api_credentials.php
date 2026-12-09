<form id="wpConnectionForm" class="row g-3">
    <div class="col-md-6">
        <label for="wpBaseUrl" class="form-label fw-semibold">WordPress Base URL</label>
        <input type="url" class="form-control" id="wpBaseUrl" name="wp_base_url"
            value="<?= esc((string) ($settings['wp_base_url'] ?? 'https://paete.gov.ph'), 'attr'); ?>"
            placeholder="https://paete.gov.ph" required>
        <div class="form-text">Public WordPress site URL hosting <code>lgu-ci4-bridge</code>.</div>
    </div>

    <div class="col-md-3">
        <label for="wpHmacKeyId" class="form-label fw-semibold">HMAC Key ID</label>
        <input type="text" class="form-control font-monospace" id="wpHmacKeyId" name="hmac_key_id"
            value="<?= esc((string) ($settings['hmac_key_id'] ?? 'lgu_paete_prod_v1'), 'attr'); ?>" required>
    </div>

    <div class="col-md-3">
        <label for="wpHttpTimeout" class="form-label fw-semibold">HTTP Timeout (sec)</label>
        <input type="number" class="form-control" id="wpHttpTimeout" name="http_timeout_seconds" min="3" max="120"
            value="<?= esc((string) ($settings['http_timeout_seconds'] ?? 15), 'attr'); ?>" required>
    </div>

    <div class="col-md-6">
        <label for="wpMaskedSecretInput" class="form-label fw-semibold">HMAC-SHA256 Shared Secret</label>
        <div class="input-group">
            <input type="text" class="form-control font-monospace" id="wpMaskedSecretInput"
                value="<?= esc($hasSecret ? $maskedSecret : 'Not yet generated', 'attr'); ?>" readonly>
            <button type="button" class="btn btn-outline-danger" id="btnOpenRotateSecretModal">
                Rotate Secret
            </button>
        </div>
        <div class="form-text">Encrypted at rest using CI4 Encrypter. Plaintext is shown once upon rotation.</div>
    </div>

    <div class="col-md-6">
        <label for="wpWebhookCallbackUrl" class="form-label fw-semibold">Inbound Webhook Callback URL</label>
        <div class="input-group">
            <input type="text" class="form-control font-monospace" id="wpWebhookCallbackUrl"
                value="<?= esc($webhookUrl, 'attr'); ?>" readonly>
            <button type="button" class="btn btn-outline-secondary" id="btnCopyWebhookUrl">Copy</button>
        </div>
        <div class="form-text">Paste this URL into WordPress <strong>Settings &gt; LGU CI4 Bridge</strong>.</div>
    </div>

    <div class="col-12">
        <div class="accordion" id="wpAppPassAccordion">
            <div class="accordion-item">
                <h2 class="accordion-header" id="headingAppPass">
                    <button class="accordion-button collapsed py-2" type="button" data-bs-toggle="collapse" data-bs-target="#collapseAppPass" aria-expanded="false">
                        Optional WordPress Application Password (Basic Auth)
                    </button>
                </h2>
                <div id="collapseAppPass" class="accordion-collapse collapse" aria-labelledby="headingAppPass" data-bs-parent="#wpAppPassAccordion">
                    <div class="accordion-body row g-3">
                        <div class="col-md-6">
                            <label for="wpAppUsername" class="form-label">WP Service Username</label>
                            <input type="text" class="form-control" id="wpAppUsername" name="wp_app_username"
                                value="<?= esc((string) ($settings['wp_app_username'] ?? ''), 'attr'); ?>"
                                placeholder="lgu-sync-bot">
                        </div>
                        <div class="col-md-6">
                            <label for="wpAppPassword" class="form-label">WP Application Password</label>
                            <input type="password" class="form-control" id="wpAppPassword" name="wp_app_password"
                                placeholder="<?= $hasAppPassword ? '•••••••• (leave blank to keep existing)' : 'Enter application password'; ?>">
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 d-flex justify-content-end">
        <button type="submit" class="btn btn-primary">
            <span class="spinner-border spinner-border-sm me-1 d-none" role="status" aria-hidden="true"></span>
            Save Connection Settings
        </button>
    </div>
</form>
