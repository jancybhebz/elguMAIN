<?php $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<?php $s = $settings ?? []; ?>
<div class="app-page miso-shell">
    <header class="app-header"><div><div class="app-eyebrow">Configuration &amp; Governance</div><h1 class="app-header__title">MISO Module Settings</h1></div></header>
    <?= $this->include('miso/partials/nav'); ?>

    <form method="post" action="<?= base_url('miso/settings/save'); ?>" class="card border-0 shadow-sm mb-4">
        <?= csrf_field(); ?>
        <div class="card-body row g-3">
            <div class="col-md-3"><label class="form-label">Ticket Prefix</label><input type="text" name="ticket_prefix" class="form-control" value="<?= esc($s['ticket_prefix'] ?? 'MISO'); ?>"></div>
            <div class="col-md-3"><label class="form-label">Document Control Code</label><input type="text" name="document_control_code" class="form-control" value="<?= esc($s['document_control_code'] ?? 'MISO-FM-001'); ?>"></div>
            <div class="col-md-3"><label class="form-label">Approval Threshold (PHP)</label><input type="text" name="approval_cost_threshold" class="form-control" value="<?= esc($s['approval_cost_threshold'] ?? '5000.00'); ?>"></div>
            <div class="col-md-3"><label class="form-label">Max Attachment (MB)</label><input type="number" name="max_attachment_mb" class="form-control" value="<?= esc($s['max_attachment_mb'] ?? '10'); ?>"></div>
            <div class="col-md-6"><label class="form-label">LGU Header Office</label><input type="text" name="lgu_header_office" class="form-control" value="<?= esc($s['lgu_header_office'] ?? ''); ?>"></div>
            <div class="col-md-6"><label class="form-label">LGU Municipality</label><input type="text" name="lgu_header_municipality" class="form-control" value="<?= esc($s['lgu_header_municipality'] ?? ''); ?>"></div>
            <div class="col-12"><hr class="my-1"><h6>Microsoft Entra ID OIDC (Authorization Code + PKCE)</h6></div>
            <div class="col-md-3"><label class="form-label">Enable Entra OIDC</label><select name="entra_oidc_enabled" class="form-select"><option value="0" <?= ($s['entra_oidc_enabled'] ?? '0') === '0' ? 'selected' : ''; ?>>Disabled</option><option value="1" <?= ($s['entra_oidc_enabled'] ?? '0') === '1' ? 'selected' : ''; ?>>Enabled</option></select></div>
            <div class="col-md-3"><label class="form-label">Tenant ID</label><input type="text" name="entra_tenant_id" class="form-control" value="<?= esc($s['entra_tenant_id'] ?? ''); ?>"></div>
            <div class="col-md-3"><label class="form-label">Client ID</label><input type="text" name="entra_client_id" class="form-control" value="<?= esc($s['entra_client_id'] ?? ''); ?>"></div>
            <div class="col-md-3"><label class="form-label">Client Secret (leave blank to keep)</label><input type="password" name="entra_client_secret" class="form-control" autocomplete="new-password"></div>
            <div class="col-12"><button type="submit" class="btn btn-primary">Save Settings</button></div>
        </div>
    </form>

    <div class="card border-0 shadow-sm mb-4"><div class="card-header bg-transparent fw-semibold">SLA Policies</div><div class="card-body">
        <table class="table table-sm"><thead><tr><th>Policy</th><th>Priority</th><th>Response (min)</th><th>Resolution (min)</th></tr></thead><tbody>
        <?php foreach (($slaPolicies ?? []) as $sp): ?>
            <tr><td><?= esc($sp['name']); ?></td><td><?= esc($sp['priority_name']); ?></td><td><?= (int) $sp['response_minutes']; ?></td><td><?= (int) $sp['resolution_minutes']; ?></td></tr>
        <?php endforeach; ?>
        </tbody></table>
    </div></div>
</div>
<?= $this->endSection(); ?>
