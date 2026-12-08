<?php
/** @var array $pbxSettings */
/** @var list<array> $pbxDepartmentMappings */
/** @var list<array> $pbxUserExtensions */
/** @var list<array> $pbxTtsPrompts */
/** @var list<array> $Offices */
/** @var list<array> $AllUsers */

$s = $pbxSettings ?? [];
$masterEnabled = ! empty($s['master_enabled']);
$hasClientSecret = ! empty($s['client_secret']);
$hasAmiSecret    = ! empty($s['ami_secret']);
$hasWebhookSec   = ! empty($s['webhook_secret']);
$hasTtsKey       = ! empty($s['tts_api_key']);
$hasSftpKey      = ! empty($s['tts_sftp_private_key']);
?>

<div class="mt-3">
    <!-- Top Health Banner -->
    <div class="alert <?= $masterEnabled ? 'alert-success' : 'alert-secondary'; ?> d-flex flex-wrap justify-content-between align-items-center gap-3 mb-3" id="pbxHealthBanner">
        <div>
            <div class="d-flex align-items-center gap-2">
                <span class="badge <?= $masterEnabled ? 'bg-success' : 'bg-secondary'; ?>" id="pbxStatusBadge">
                    <?= $masterEnabled ? 'Enabled (LAN)' : 'Disabled'; ?>
                </span>
                <strong>FreePBX Municipal Telephony, TTS &amp; Broadcast</strong>
            </div>
            <div class="small text-muted mt-1" id="pbxTestReadout">
                Target Server: <code><?= esc($s['base_url'] ?? 'http://192.168.10.45'); ?></code> &middot;
                AMI: <code><?= esc(($s['ami_host'] ?? '192.168.10.45') . ':' . ($s['ami_port'] ?? 5038)); ?></code> &middot;
                Timezone: <code><?= esc($s['pbx_timezone'] ?? 'Asia/Manila'); ?></code>
            </div>
        </div>
        <div class="d-flex flex-wrap align-items-center gap-2">
            <a href="<?= base_url('admin/pbx/call-logs'); ?>" class="btn btn-outline-secondary btn-sm">Call Logs</a>
            <a href="<?= base_url('admin/pbx/broadcasts'); ?>" class="btn btn-outline-secondary btn-sm">Broadcasts</a>
            <button type="button" class="btn btn-outline-primary btn-sm" id="btnPbxTestConnection">
                <span class="spinner-border spinner-border-sm me-1 d-none" id="pbxTestSpinner" role="status" aria-hidden="true"></span>
                Test Connection
            </button>
        </div>
    </div>

    <!-- Sub-Tabs Navigation -->
    <ul class="nav nav-pills mb-3 gap-1" id="pbxSubTabs" role="tablist">
        <li class="nav-item" role="presentation"><button class="nav-link active" id="pbx-sub-conn-tab" data-bs-toggle="pill" data-bs-target="#pbx-sub-conn" type="button" role="tab">1. Connection &amp; Auth</button></li>
        <li class="nav-item" role="presentation"><button class="nav-link" id="pbx-sub-routing-tab" data-bs-toggle="pill" data-bs-target="#pbx-sub-routing" type="button" role="tab">2. Department Routing</button></li>
        <li class="nav-item" role="presentation"><button class="nav-link" id="pbx-sub-ext-tab" data-bs-toggle="pill" data-bs-target="#pbx-sub-ext" type="button" role="tab">3. Agent Extensions</button></li>
        <li class="nav-item" role="presentation"><button class="nav-link" id="pbx-sub-tts-tab" data-bs-toggle="pill" data-bs-target="#pbx-sub-tts" type="button" role="tab">4. TTS &amp; Voice Prompts</button></li>
        <li class="nav-item" role="presentation"><button class="nav-link" id="pbx-sub-safe-tab" data-bs-toggle="pill" data-bs-target="#pbx-sub-safe" type="button" role="tab">5. Webhooks &amp; Safeguards</button></li>
    </ul>

    <div class="tab-content">
        <!-- Sub-tab 1 & 5 share the settings form; we wrap Sub-tabs 1 & 5 cleanly via form="pbxSettingsForm" -->
        <form id="pbxSettingsForm" action="<?= base_url('admin/pbx/settings/save'); ?>" method="post">
            <?= csrf_field(); ?>
        </form>

        <!-- 1. Connection & Auth -->
        <div class="tab-pane fade show active" id="pbx-sub-conn" role="tabpanel">
            <div class="card border">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <h3 class="h6 fw-bold mb-0">FreePBX GraphQL, OAuth2 &amp; AMI Socket</h3>
                            <small class="text-muted">Plain HTTP LAN profile supported (<span class="badge bg-info text-dark">Internal Municipal LAN</span>)</small>
                        </div>
                        <div class="form-check form-switch">
                            <input class="form-check-input" type="checkbox" id="pbxMasterEnabled" name="master_enabled" value="1" form="pbxSettingsForm" <?= $masterEnabled ? 'checked' : ''; ?>>
                            <label class="form-check-label fw-semibold" for="pbxMasterEnabled">Master Enabled</label>
                        </div>
                    </div>

                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold" for="pbxBaseUrl">Base URL</label>
                            <input type="url" class="form-control form-control-sm" id="pbxBaseUrl" name="base_url" form="pbxSettingsForm" value="<?= esc($s['base_url'] ?? 'http://192.168.10.45', 'attr'); ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold" for="pbxTokenUrl">OAuth2 Token URL</label>
                            <input type="url" class="form-control form-control-sm" id="pbxTokenUrl" name="oauth_token_url" form="pbxSettingsForm" value="<?= esc($s['oauth_token_url'] ?? 'http://192.168.10.45/admin/api/api/token', 'attr'); ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold" for="pbxGraphqlUrl">GraphQL URL</label>
                            <input type="url" class="form-control form-control-sm" id="pbxGraphqlUrl" name="graphql_url" form="pbxSettingsForm" value="<?= esc($s['graphql_url'] ?? 'http://192.168.10.45/admin/api/api/gql', 'attr'); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold" for="pbxScopes">OAuth2 Scopes (space-delimited, optional)</label>
                            <input type="text" class="form-control form-control-sm" id="pbxScopes" name="oauth_scopes" form="pbxSettingsForm" value="<?= esc($s['oauth_scopes'] ?? '', 'attr'); ?>" placeholder="Leave blank to use API app scopes">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold" for="pbxClientId">Client ID</label>
                            <input type="text" class="form-control form-control-sm" id="pbxClientId" name="client_id" form="pbxSettingsForm" value="<?= esc($s['client_id'] ?? '', 'attr'); ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold" for="pbxClientSecret">Client Secret <?= $hasClientSecret ? '<span class="badge bg-success">Saved</span>' : ''; ?></label>
                            <input type="password" class="form-control form-control-sm" id="pbxClientSecret" name="client_secret" form="pbxSettingsForm" placeholder="<?= $hasClientSecret ? '•••••••• (leave blank to keep)' : 'Enter client secret'; ?>">
                        </div>

                        <div class="col-md-3">
                            <label class="form-label small fw-semibold" for="pbxAmiHost">AMI Host</label>
                            <input type="text" class="form-control form-control-sm" id="pbxAmiHost" name="ami_host" form="pbxSettingsForm" value="<?= esc($s['ami_host'] ?? '192.168.10.45', 'attr'); ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-semibold" for="pbxAmiPort">AMI Port</label>
                            <input type="number" class="form-control form-control-sm" id="pbxAmiPort" name="ami_port" form="pbxSettingsForm" value="<?= esc((string) ($s['ami_port'] ?? 5038), 'attr'); ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold" for="pbxAmiUser">AMI Username</label>
                            <input type="text" class="form-control form-control-sm" id="pbxAmiUser" name="ami_user" form="pbxSettingsForm" value="<?= esc($s['ami_user'] ?? 'lgu_ci4_originate', 'attr'); ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold" for="pbxAmiSecret">AMI Secret <?= $hasAmiSecret ? '<span class="badge bg-success">Saved</span>' : ''; ?></label>
                            <input type="password" class="form-control form-control-sm" id="pbxAmiSecret" name="ami_secret" form="pbxSettingsForm" placeholder="<?= $hasAmiSecret ? '•••••••• (leave blank to keep)' : 'Enter AMI secret'; ?>">
                        </div>

                        <div class="col-md-3">
                            <label class="form-label small fw-semibold" for="pbxHttpTimeout">HTTP Timeout (sec)</label>
                            <input type="number" min="1" max="30" class="form-control form-control-sm" id="pbxHttpTimeout" name="http_timeout" form="pbxSettingsForm" value="<?= esc((string) ($s['http_timeout'] ?? 4), 'attr'); ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold" for="pbxTimezone">PBX Timezone</label>
                            <input type="text" class="form-control form-control-sm" id="pbxTimezone" name="pbx_timezone" form="pbxSettingsForm" value="<?= esc($s['pbx_timezone'] ?? 'Asia/Manila', 'attr'); ?>">
                        </div>
                        <div class="col-md-6 d-flex align-items-end">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="pbxVerifySsl" name="verify_ssl" value="1" form="pbxSettingsForm" <?= ! empty($s['verify_ssl']) ? 'checked' : ''; ?>>
                                <label class="form-check-label small" for="pbxVerifySsl">Verify SSL Certificates (keep unchecked for plain HTTP LAN <code>192.168.10.45</code>)</label>
                            </div>
                        </div>
                    </div>

                    <div class="mt-3 text-end">
                        <button type="submit" form="pbxSettingsForm" class="btn btn-primary btn-sm">Save All Settings</button>
                    </div>
                </div>
            </div>
        </div>

        <!-- 2. Department Routing -->
        <div class="tab-pane fade" id="pbx-sub-routing" role="tabpanel">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h3 class="h6 fw-bold mb-0">LGU Office &amp; Hotline Routing Mappings</h3>
                <div class="d-flex gap-2">
                    <button type="button" class="btn btn-outline-secondary btn-sm" id="btnPbxSyncDirectory">Sync PBX Directory</button>
                    <button type="button" class="btn btn-primary btn-sm" id="btnAddPbxMapping" data-bs-toggle="modal" data-bs-target="#pbxMappingModal">Add Routing</button>
                </div>
            </div>
            <div class="small text-muted mb-2" id="pbxDirectorySummary"></div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle data-table" id="pbxMappingsTable" width="100%">
                    <thead><tr><th>Office</th><th>Type</th><th>PBX Dest #</th><th>Inbound DID</th><th>Failover</th><th>Auto-Ticket</th><th>Status</th><th class="actions-column">Actions</th></tr></thead>
                    <tbody>
                        <?php foreach ($pbxDepartmentMappings as $map) : ?>
                            <tr>
                                <td><strong><?= esc($map['office_code']); ?></strong><div class="small text-muted"><?= esc($map['office_name']); ?></div></td>
                                <td><span class="badge bg-light text-dark border"><?= esc($map['destination_type']); ?></span></td>
                                <td><code><?= esc($map['pbx_destination_number']); ?></code></td>
                                <td><?= esc($map['inbound_did'] ?? '—'); ?></td>
                                <td><?= esc($map['failover_number'] ?? '—'); ?></td>
                                <td><?= (int) $map['auto_create_ticket'] === 1 ? '<span class="badge bg-info text-dark">Yes</span>' : 'No'; ?></td>
                                <td><span class="badge bg-<?= (int) $map['is_active'] === 1 ? 'success' : 'secondary'; ?>"><?= (int) $map['is_active'] === 1 ? 'Active' : 'Inactive'; ?></span></td>
                                <td class="text-nowrap">
                                    <button type="button" class="btn btn-outline-primary btn-sm btn-edit-pbx-mapping" data-mapping='<?= esc(json_encode($map), 'attr'); ?>'>Edit</button>
                                    <form action="<?= base_url('admin/pbx/mappings/delete/' . $map['id']); ?>" method="post" class="d-inline" data-confirm="Delete this routing mapping?">
                                        <?= csrf_field(); ?>
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 3. Agent Extensions -->
        <div class="tab-pane fade" id="pbx-sub-ext" role="tabpanel">
            <div class="d-flex justify-content-between align-items-center mb-2">
                <h3 class="h6 fw-bold mb-0">Staff Desk Extension Assignments</h3>
                <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#pbxExtensionModal">Assign Extension</button>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle data-table" id="pbxExtensionsTable" width="100%">
                    <thead><tr><th>Staff User</th><th>Extension</th><th>Office</th><th>Caller ID Label</th><th>Screen-Pop</th><th>Click-to-Call</th><th class="actions-column">Actions</th></tr></thead>
                    <tbody>
                        <?php foreach ($pbxUserExtensions as $ext) : ?>
                            <tr>
                                <td><strong><?= esc($ext['fullname'] ?? ('User #' . $ext['user_id'])); ?></strong><div class="small text-muted"><?= esc($ext['username'] ?? ''); ?></div></td>
                                <td><code><?= esc($ext['pbx_extension']); ?></code></td>
                                <td><?= esc($ext['office_code'] ?? '—'); ?></td>
                                <td><?= esc($ext['caller_id_label'] ?? '—'); ?></td>
                                <td><?= (int) $ext['enable_screenpop'] === 1 ? '<span class="badge bg-success">On</span>' : '<span class="badge bg-secondary">Off</span>'; ?></td>
                                <td><?= (int) $ext['enable_click_to_call'] === 1 ? '<span class="badge bg-success">On</span>' : '<span class="badge bg-secondary">Off</span>'; ?></td>
                                <td class="text-nowrap">
                                    <button type="button" class="btn btn-outline-primary btn-sm btn-edit-pbx-ext" data-ext='<?= esc(json_encode($ext), 'attr'); ?>'>Edit</button>
                                    <form action="<?= base_url('admin/pbx/extensions/delete/' . $ext['id']); ?>" method="post" class="d-inline" data-confirm="Remove extension assignment?">
                                        <?= csrf_field(); ?>
                                        <button type="submit" class="btn btn-outline-danger btn-sm">Delete</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 4. TTS & Voice Prompts -->
        <div class="tab-pane fade" id="pbx-sub-tts" role="tabpanel">
            <div class="card border mb-3">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h3 class="h6 fw-bold mb-0">TTS Engine &amp; SFTP Deployment</h3>
                        <a href="<?= base_url('tts'); ?>" target="_blank" class="btn btn-outline-secondary btn-sm">Open Voice Synthesis Studio</a>
                    </div>
                    <div class="row g-2">
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">TTS Engine</label>
                            <select class="form-select form-select-sm" name="tts_engine" form="pbxSettingsForm">
                                <?php $eng = $s['tts_engine'] ?? 'voice_studio'; ?>
                                <option value="voice_studio" <?= $eng === 'voice_studio' ? 'selected' : ''; ?>>Voice Synthesis Studio (Kokoro / Piper)</option>
                                <option value="local_piper" <?= $eng === 'local_piper' ? 'selected' : ''; ?>>Local Piper Endpoint</option>
                                <option value="google_cloud" <?= $eng === 'google_cloud' ? 'selected' : ''; ?>>Google Cloud TTS</option>
                                <option value="azure_speech" <?= $eng === 'azure_speech' ? 'selected' : ''; ?>>Azure Speech</option>
                                <option value="elevenlabs" <?= $eng === 'elevenlabs' ? 'selected' : ''; ?>>ElevenLabs</option>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-semibold">Language</label>
                            <input type="text" class="form-control form-control-sm" name="tts_default_language" form="pbxSettingsForm" value="<?= esc($s['tts_default_language'] ?? 'fil-PH', 'attr'); ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Default Voice</label>
                            <input type="text" class="form-control form-control-sm" name="tts_default_voice" form="pbxSettingsForm" value="<?= esc($s['tts_default_voice'] ?? 'fil-PH-Standard-A', 'attr'); ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">TTS API Key <?= $hasTtsKey ? '<span class="badge bg-success">Saved</span>' : ''; ?></label>
                            <input type="password" class="form-control form-control-sm" name="tts_api_key" form="pbxSettingsForm" placeholder="<?= $hasTtsKey ? '•••••••• (leave blank to keep)' : 'API Key'; ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">TTS Endpoint URL (optional)</label>
                            <input type="text" class="form-control form-control-sm" name="tts_api_endpoint" form="pbxSettingsForm" value="<?= esc($s['tts_api_endpoint'] ?? '', 'attr'); ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">SFTP Host</label>
                            <input type="text" class="form-control form-control-sm" name="tts_sftp_host" form="pbxSettingsForm" value="<?= esc($s['tts_sftp_host'] ?? '192.168.10.45', 'attr'); ?>">
                        </div>
                        <div class="col-md-2">
                            <label class="form-label small fw-semibold">SFTP User</label>
                            <input type="text" class="form-control form-control-sm" name="tts_sftp_user" form="pbxSettingsForm" value="<?= esc($s['tts_sftp_user'] ?? 'lgu-tts-deploy', 'attr'); ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">SFTP Private Key <?= $hasSftpKey ? '<span class="badge bg-success">Saved</span>' : ''; ?></label>
                            <input type="password" class="form-control form-control-sm" name="tts_sftp_private_key" form="pbxSettingsForm" placeholder="<?= $hasSftpKey ? '•••••••• (leave blank to keep)' : 'Paste PEM private key'; ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Remote Sounds Path</label>
                            <input type="text" class="form-control form-control-sm" name="tts_sftp_remote_path" form="pbxSettingsForm" value="<?= esc($s['tts_sftp_remote_path'] ?? '/var/lib/asterisk/sounds/en/custom/lgu', 'attr'); ?>">
                        </div>
                        <div class="col-md-3">
                            <label class="form-label small fw-semibold">Max Trunk Channels</label>
                            <input type="number" min="1" max="30" class="form-control form-control-sm" name="tts_max_trunk_channels" form="pbxSettingsForm" value="<?= esc((string) ($s['tts_max_trunk_channels'] ?? 5), 'attr'); ?>">
                        </div>
                        <div class="col-md-3 d-flex align-items-end justify-content-end gap-2">
                            <button type="button" class="btn btn-outline-info btn-sm" id="btnTestPbxSftp">
                                <span class="spinner-border spinner-border-sm me-1 d-none" id="pbxSftpSpinner" role="status" aria-hidden="true"></span>
                                Test SFTP
                            </button>
                            <button type="submit" form="pbxSettingsForm" class="btn btn-primary btn-sm">Save All Settings</button>
                        </div>
                    </div>
                    <div class="small text-muted mt-2" id="pbxSftpReadout"></div>
                </div>
            </div>

            <div class="d-flex justify-content-between align-items-center mb-2">
                <h3 class="h6 fw-bold mb-0">Managed Voice Prompts</h3>
                <button type="button" class="btn btn-primary btn-sm" id="btnAddPbxTts" data-bs-toggle="modal" data-bs-target="#pbxTtsModal">Create Voice Prompt</button>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle data-table" id="pbxTtsTable" width="100%">
                    <thead><tr><th>Slug / Title</th><th>Office</th><th>Category</th><th>Status</th><th>Preview</th><th class="actions-column">Actions</th></tr></thead>
                    <tbody>
                        <?php foreach ($pbxTtsPrompts as $prompt) : ?>
                            <tr>
                                <td><strong><?= esc($prompt['title']); ?></strong><div class="small text-muted"><code><?= esc($prompt['prompt_slug']); ?></code></div></td>
                                <td><?= esc($prompt['office_code'] ?? 'ALL'); ?></td>
                                <td><span class="badge bg-light text-dark border"><?= esc($prompt['prompt_category']); ?></span></td>
                                <td>
                                    <?php
                                    $st = $prompt['deploy_status'] ?? 'draft';
                                    $badge = match ($st) {
                                        'deployed'    => 'success',
                                        'synthesized' => 'info text-dark',
                                        'failed'      => 'danger',
                                        'outdated'    => 'warning text-dark',
                                        default       => 'secondary',
                                    };
                                    ?>
                                    <span class="badge bg-<?= $badge; ?>"><?= esc(ucfirst($st)); ?></span>
                                    <?php if (! empty($prompt['last_error'])) : ?><div class="small text-danger"><?= esc($prompt['last_error']); ?></div><?php endif; ?>
                                </td>
                                <td>
                                    <?php if (! empty($prompt['local_cache_path'])) : ?>
                                        <audio controls preload="none" style="height:28px;max-width:190px;">
                                            <source src="<?= base_url('admin/pbx/tts/' . $prompt['id'] . '/audio'); ?>" type="audio/wav">
                                        </audio>
                                    <?php else : ?>
                                        <span class="text-muted small">Not synthesized</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-nowrap">
                                    <button type="button" class="btn btn-outline-primary btn-sm btn-edit-pbx-tts" data-tts='<?= esc(json_encode($prompt), 'attr'); ?>'>Edit</button>
                                    <button type="button" class="btn btn-outline-secondary btn-sm btn-synth-tts" data-id="<?= (int) $prompt['id']; ?>">Synthesize</button>
                                    <button type="button" class="btn btn-outline-success btn-sm btn-deploy-tts" data-id="<?= (int) $prompt['id']; ?>">Deploy SFTP</button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- 5. Webhooks, Broadcast Pacing & Safeguards -->
        <div class="tab-pane fade" id="pbx-sub-safe" role="tabpanel">
            <div class="card border">
                <div class="card-body">
                    <h3 class="h6 fw-bold mb-3">Webhooks, CDR Sync &amp; RA 10173 Safeguards</h3>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Webhook Callback URL</label>
                            <div class="input-group input-group-sm">
                                <input type="text" class="form-control" id="pbxWebhookUrl" readonly value="<?= esc(base_url('api/pbx/webhook'), 'attr'); ?>">
                                <button type="button" class="btn btn-outline-secondary" id="btnCopyWebhookUrl">Copy</button>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Webhook HMAC-SHA256 Secret <?= $hasWebhookSec ? '<span class="badge bg-success">Configured</span>' : '<span class="badge bg-warning text-dark">Unset</span>'; ?></label>
                            <div class="input-group input-group-sm">
                                <input type="text" class="form-control" id="pbxWebhookSecretInput" name="webhook_secret" form="pbxSettingsForm" placeholder="<?= $hasWebhookSec ? '•••••••• (or click Regenerate)' : 'Click Regenerate'; ?>">
                                <button type="button" class="btn btn-outline-warning" id="btnRegenWebhookSecret">Regenerate</button>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Allowed Webhook Source IPs</label>
                            <input type="text" class="form-control form-control-sm" name="webhook_allowed_ips" form="pbxSettingsForm" value="<?= esc($s['webhook_allowed_ips'] ?? '192.168.10.45', 'attr'); ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Screen-Pop Transport</label>
                            <select class="form-select form-select-sm" name="screenpop_transport" form="pbxSettingsForm">
                                <option value="sse" <?= ($s['screenpop_transport'] ?? 'sse') === 'sse' ? 'selected' : ''; ?>>Server-Sent Events (SSE)</option>
                                <option value="poll" <?= ($s['screenpop_transport'] ?? 'sse') === 'poll' ? 'selected' : ''; ?>>AJAX Polling (5s)</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label small fw-semibold">Screen-Pop TTL (sec)</label>
                            <input type="number" class="form-control form-control-sm" name="screenpop_ttl_seconds" form="pbxSettingsForm" value="<?= esc((string) ($s['screenpop_ttl_seconds'] ?? 45), 'attr'); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Allowed Dial Regex</label>
                            <input type="text" class="form-control form-control-sm font-monospace" name="allowed_dial_regex" form="pbxSettingsForm" value="<?= esc($s['allowed_dial_regex'] ?? '^(09\d{9}|\+639\d{9}|0\d{7,9}|\d{3,4})$', 'attr'); ?>">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">CDR Recordings Base Path</label>
                            <input type="text" class="form-control form-control-sm font-monospace" name="recordings_base_path" form="pbxSettingsForm" value="<?= esc($s['recordings_base_path'] ?? '/var/spool/asterisk/monitor', 'attr'); ?>">
                        </div>
                        <div class="col-md-12">
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="checkbox" id="pbxWebhookEnabled" name="webhook_enabled" value="1" form="pbxSettingsForm" <?= ! empty($s['webhook_enabled']) ? 'checked' : ''; ?>>
                                <label class="form-check-label small" for="pbxWebhookEnabled">Enable Webhook Receiver</label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="checkbox" id="pbxCdrSyncEnabled" name="cdr_sync_enabled" value="1" form="pbxSettingsForm" <?= ! empty($s['cdr_sync_enabled']) ? 'checked' : ''; ?>>
                                <label class="form-check-label small" for="pbxCdrSyncEnabled">Enable GraphQL CDR Sync</label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="checkbox" id="pbxMaskExports" name="privacy_mask_exports_default" value="1" form="pbxSettingsForm" <?= ! empty($s['privacy_mask_exports_default']) ? 'checked' : ''; ?>>
                                <label class="form-check-label small" for="pbxMaskExports">Mask PII on Exports by Default (RA 10173)</label>
                            </div>
                            <div class="form-check form-check-inline">
                                <input class="form-check-input" type="checkbox" id="pbxMaskMswdo" name="privacy_mask_mswdo_strict" value="1" form="pbxSettingsForm" <?= ! empty($s['privacy_mask_mswdo_strict']) ? 'checked' : ''; ?>>
                                <label class="form-check-label small" for="pbxMaskMswdo">Strict Masking on MSWDO/MHO Logs</label>
                            </div>
                        </div>
                    </div>
                    <div class="mt-3 d-flex justify-content-between align-items-center">
                        <button type="button" class="btn btn-outline-secondary btn-sm" id="btnTriggerCdrSync">Run Manual CDR Sync Now</button>
                        <button type="submit" form="pbxSettingsForm" class="btn btn-primary btn-sm">Save All Settings</button>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
