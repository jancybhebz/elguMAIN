<?php
/** @var array<string, string> $settings */
/** @var list<array<string, mixed>> $logs */
/** @var array{active: bool, state: string} $daemonInfo */
/** @var string $soundsDir */
/** @var bool $soundsOk */
/** @var bool $dialplanOk */

$esc = static fn (string $v): string => htmlspecialchars($v, ENT_QUOTES, 'UTF-8');
$enabled = ($settings['enabled'] ?? '1') === '1';
$verifySsl = ($settings['verify_ssl'] ?? '0') === '1';
$callbackDtmf = ($settings['broadcast_callback_dtmf'] ?? '1') === '1';
$hasWebhookSecret = ($settings['webhook_secret'] ?? '') !== '';
$hasAmiSecret = ($settings['ami_secret'] ?? '') !== '';
?>
<div class="container-fluid">
    <h1>eLGU Main Integration <small class="text-muted">FreePBX 17 / Asterisk 22</small></h1>

    <div class="row" style="margin-top: 15px;">
        <div class="col-md-4">
            <div class="panel panel-<?= $daemonInfo['active'] ? 'success' : 'warning'; ?>">
                <div class="panel-heading"><strong>AMI Webhook Daemon</strong></div>
                <div class="panel-body">
                    Status: <span class="label label-<?= $daemonInfo['active'] ? 'success' : 'warning'; ?>" id="elgumainDaemonBadge"><?= $esc($daemonInfo['state']); ?></span>
                    <div class="small text-muted" style="margin-top:6px;">Service: <code>elgumain-webhook.service</code></div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="panel panel-<?= $dialplanOk ? 'success' : 'danger'; ?>">
                <div class="panel-heading"><strong>TTS Broadcast Dialplan</strong></div>
                <div class="panel-body">
                    Context <code>[lgu-tts-broadcast]</code>:
                    <span class="label label-<?= $dialplanOk ? 'success' : 'danger'; ?>"><?= $dialplanOk ? 'Configured' : 'Pending Reload'; ?></span>
                    <div class="small text-muted" style="margin-top:6px;">File: <code>/etc/asterisk/extensions_elgumain.conf</code></div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="panel panel-<?= $soundsOk ? 'success' : 'danger'; ?>">
                <div class="panel-heading"><strong>TTS SFTP Audio Directory</strong></div>
                <div class="panel-body">
                    Directory: <span class="label label-<?= $soundsOk ? 'success' : 'danger'; ?>"><?= $soundsOk ? 'Writable' : 'Check Permissions'; ?></span>
                    <div class="small text-muted" style="margin-top:6px;"><code><?= $esc($soundsDir); ?></code></div>
                </div>
            </div>
        </div>
    </div>

    <div class="fpbx-container">
        <div class="display full-border">
            <ul class="nav nav-tabs" role="tablist">
                <li role="presentation" class="active"><a href="#elgumain-settings" aria-controls="elgumain-settings" role="tab" data-toggle="tab">Webhook &amp; AMI Settings</a></li>
                <li role="presentation"><a href="#elgumain-logs" aria-controls="elgumain-logs" role="tab" data-toggle="tab">Webhook Delivery Logs</a></li>
                <li role="presentation"><a href="#elgumain-checklist" aria-controls="elgumain-checklist" role="tab" data-toggle="tab">FreePBX 17 Setup Checklist</a></li>
            </ul>

            <div class="tab-content" style="padding-top: 20px;">
                <div role="tabpanel" class="tab-pane active" id="elgumain-settings">
                    <form class="fpbx-submit" name="elgumainForm" action="?display=elgumain" method="post">
                        <input type="hidden" name="action" value="save_settings">

                        <div class="element-container">
                            <div class="row">
                                <div class="col-md-3"><label class="control-label" for="elgumainEnabled">Enable Webhook Bridge</label></div>
                                <div class="col-md-9">
                                    <span class="radioset">
                                        <input type="radio" name="enabled" id="elgumainEnabledYes" value="1" <?= $enabled ? 'checked' : ''; ?>>
                                        <label for="elgumainEnabledYes">Yes</label>
                                        <input type="radio" name="enabled" id="elgumainEnabledNo" value="0" <?= ! $enabled ? 'checked' : ''; ?>>
                                        <label for="elgumainEnabledNo">No</label>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="element-container">
                            <div class="row">
                                <div class="col-md-3"><label class="control-label" for="elgumainWebhookUrl">elguMAIN Webhook URL</label></div>
                                <div class="col-md-9">
                                    <input type="url" class="form-control" id="elgumainWebhookUrl" name="webhook_url" value="<?= $esc($settings['webhook_url'] ?? 'https://main.paete.gov.ph/api/pbx/webhook'); ?>" required>
                                    <span class="help-block">Matches the Webhook Callback URL shown in elguMAIN System Preferences → FreePBX Telephony.</span>
                                </div>
                            </div>
                        </div>

                        <div class="element-container">
                            <div class="row">
                                <div class="col-md-3"><label class="control-label" for="elgumainWebhookSecret">Webhook HMAC-SHA256 Secret <?= $hasWebhookSecret ? '<span class="label label-success">Saved</span>' : ''; ?></label></div>
                                <div class="col-md-9">
                                    <input type="password" class="form-control" id="elgumainWebhookSecret" name="webhook_secret" placeholder="<?= $hasWebhookSecret ? '•••••••• (leave blank to keep existing)' : 'Paste Webhook HMAC secret from elguMAIN'; ?>">
                                </div>
                            </div>
                        </div>

                        <div class="element-container">
                            <div class="row">
                                <div class="col-md-3"><label class="control-label" for="elgumainVerifySsl">Verify SSL Certificates</label></div>
                                <div class="col-md-9">
                                    <span class="radioset">
                                        <input type="radio" name="verify_ssl" id="elgumainVerifySslYes" value="1" <?= $verifySsl ? 'checked' : ''; ?>>
                                        <label for="elgumainVerifySslYes">Yes</label>
                                        <input type="radio" name="verify_ssl" id="elgumainVerifySslNo" value="0" <?= ! $verifySsl ? 'checked' : ''; ?>>
                                        <label for="elgumainVerifySslNo">No (LAN / self-signed)</label>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="element-container">
                            <div class="row">
                                <div class="col-md-3"><label class="control-label" for="elgumainTimeout">HTTP Timeout (sec)</label></div>
                                <div class="col-md-9">
                                    <input type="number" min="1" max="30" class="form-control" id="elgumainTimeout" name="http_timeout" value="<?= $esc($settings['http_timeout'] ?? '4'); ?>">
                                </div>
                            </div>
                        </div>

                        <div class="element-container">
                            <div class="row">
                                <div class="col-md-3"><label class="control-label" for="elgumainAmiHost">Local AMI Host / Port</label></div>
                                <div class="col-md-5"><input type="text" class="form-control" id="elgumainAmiHost" name="ami_host" value="<?= $esc($settings['ami_host'] ?? '127.0.0.1'); ?>"></div>
                                <div class="col-md-4"><input type="number" class="form-control" id="elgumainAmiPort" name="ami_port" value="<?= $esc($settings['ami_port'] ?? '5038'); ?>"></div>
                            </div>
                        </div>

                        <div class="element-container">
                            <div class="row">
                                <div class="col-md-3"><label class="control-label" for="elgumainAmiUser">AMI Username / Secret <?= $hasAmiSecret ? '<span class="label label-success">Saved</span>' : ''; ?></label></div>
                                <div class="col-md-4"><input type="text" class="form-control" id="elgumainAmiUser" name="ami_user" value="<?= $esc($settings['ami_user'] ?? 'lgu_ci4_originate'); ?>"></div>
                                <div class="col-md-5"><input type="password" class="form-control" id="elgumainAmiSecret" name="ami_secret" placeholder="<?= $hasAmiSecret ? '•••••••• (leave blank to keep)' : 'Enter AMI secret'; ?>"></div>
                            </div>
                        </div>

                        <div class="element-container">
                            <div class="row">
                                <div class="col-md-3"><label class="control-label" for="elgumainCallbackDtmf">Broadcast Press-1 Callback</label></div>
                                <div class="col-md-9">
                                    <span class="radioset">
                                        <input type="radio" name="broadcast_callback_dtmf" id="elgumainCallbackYes" value="1" <?= $callbackDtmf ? 'checked' : ''; ?>>
                                        <label for="elgumainCallbackYes">Allow citizen to press 1 for LGU_CALLBACK_EXT</label>
                                        <input type="radio" name="broadcast_callback_dtmf" id="elgumainCallbackNo" value="0" <?= ! $callbackDtmf ? 'checked' : ''; ?>>
                                        <label for="elgumainCallbackNo">Play &amp; Hangup only</label>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="row" style="margin-top: 20px;">
                            <div class="col-md-12">
                                <button type="submit" class="btn btn-primary">Save Settings</button>
                                <button type="button" class="btn btn-default" id="btnElgumainTestWebhook">Test Webhook</button>
                                <span id="elgumainTestResult" class="small" style="margin-left: 10px;"></span>
                            </div>
                        </div>
                    </form>
                </div>

                <div role="tabpanel" class="tab-pane" id="elgumain-logs">
                    <table class="table table-striped table-condensed">
                        <thead>
                            <tr><th>Time</th><th>Event</th><th>Uniqueid</th><th>HTTP</th><th>Status</th><th>Error</th></tr>
                        </thead>
                        <tbody>
                            <?php if ($logs === []) : ?>
                                <tr><td colspan="6" class="text-muted">No webhook deliveries recorded yet.</td></tr>
                            <?php else : ?>
                                <?php foreach ($logs as $row) : ?>
                                    <tr>
                                        <td><?= $esc((string) ($row['created_at'] ?? '')); ?></td>
                                        <td><code><?= $esc((string) ($row['event_name'] ?? '')); ?></code></td>
                                        <td><code><?= $esc((string) ($row['uniqueid'] ?? '')); ?></code></td>
                                        <td><?= (int) ($row['http_status'] ?? 0); ?></td>
                                        <td><span class="label label-<?= ! empty($row['success']) ? 'success' : 'danger'; ?>"><?= ! empty($row['success']) ? 'OK' : 'FAIL'; ?></span></td>
                                        <td class="small text-danger"><?= $esc((string) ($row['error_message'] ?? '')); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div role="tabpanel" class="tab-pane" id="elgumain-checklist">
                    <ol>
                        <li><strong>GraphQL &amp; OAuth2 M2M App</strong>: In FreePBX <strong>Admin → API → Applications</strong>, create a Machine-to-Machine app with scopes <code>gql:cdr:read gql:core:read gql:ringgroups:read gql:queues:read</code> and copy Client ID/Secret to <code>elguMAIN</code>.</li>
                        <li><strong>AMI Manager User</strong>: In <strong>Settings → Asterisk Manager Users</strong>, create <code>lgu_ci4_originate</code>, permit <code>127.0.0.1</code> + your <code>elguMAIN</code> server IP, and enable <code>call</code>, <code>originate</code>, <code>reporting</code>, <code>system</code>, <code>user</code> permissions.</li>
                        <li><strong>Webhook Service</strong>: Enable and start <code>systemctl enable --now elgumain-webhook.service</code>.</li>
                        <li><strong>TTS SFTP Deployment</strong>: Ensure SSH/SFTP access for user <code>lgu-tts-deploy</code> (or <code>asterisk</code>) can write to <code><?= $esc($soundsDir); ?></code>.</li>
                    </ol>
                </div>
            </div>
        </div>
    </div>
</div>
