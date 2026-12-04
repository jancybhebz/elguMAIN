<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="page-heading">
    <div><h1 class="h3 mb-1">System Preferences</h1></div>
</div>

<ul class="nav nav-tabs management-tabs mt-3" id="systemPreferencesTabs" role="tablist">
    <li class="nav-item" role="presentation"><button class="nav-link active" id="application-tab" data-bs-toggle="tab" data-bs-target="#application-panel" type="button" role="tab" aria-controls="application-panel" aria-selected="true">Application</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link" id="offices-tab" data-bs-toggle="tab" data-bs-target="#offices-panel" type="button" role="tab" aria-controls="offices-panel" aria-selected="false">Offices</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link" id="barangays-tab" data-bs-toggle="tab" data-bs-target="#barangays-panel" type="button" role="tab" aria-controls="barangays-panel" aria-selected="false">Barangays</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link" id="smtp-email-tab" data-bs-toggle="tab" data-bs-target="#smtp-email-panel" type="button" role="tab" aria-controls="smtp-email-panel" aria-selected="false">SMTP Email</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link" id="sms-settings-tab" data-bs-toggle="tab" data-bs-target="#sms-settings-panel" type="button" role="tab" aria-controls="sms-settings-panel" aria-selected="false">SMS Settings</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link" id="treasury-finance-tab" data-bs-toggle="tab" data-bs-target="#treasury-finance-panel" type="button" role="tab" aria-controls="treasury-finance-panel" aria-selected="false">Treasury &amp; Finance</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link" id="tdms-settings-tab" data-bs-toggle="tab" data-bs-target="#tdms-settings-panel" type="button" role="tab" aria-controls="tdms-settings-panel" aria-selected="false">Transactions &amp; Documents</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link" id="sso-login-tab" data-bs-toggle="tab" data-bs-target="#sso-login-panel" type="button" role="tab" aria-controls="sso-login-panel" aria-selected="false">SSO Login</button></li>
</ul>

<div class="tab-content management-content">
    <section class="tab-pane fade show active" id="application-panel" role="tabpanel" aria-labelledby="application-tab" tabindex="0">
        <form action="<?= base_url('system-preferences/save'); ?>" method="post" enctype="multipart/form-data" class="mt-4" style="max-width:760px">
            <?= csrf_field(); ?>
            <div class="mb-3">
                <label for="applicationName" class="form-label">Application name</label>
                <input class="form-control" type="text" id="applicationName" name="applicationName" maxlength="150" value="<?= esc(old('applicationName', $SystemPreferences['application_name'])); ?>" required>
            </div>
            <div class="mb-3">
                <label for="versionNumber" class="form-label">Version number</label>
                <input class="form-control" type="text" id="versionNumber" name="versionNumber" maxlength="30" value="<?= esc(old('versionNumber', $SystemPreferences['version_number'])); ?>" required>
            </div>
            <div class="mb-3">
                <label for="applicationLogo" class="form-label">Application logo</label>
                <input class="form-control" type="file" id="applicationLogo" name="applicationLogo" accept="image/png,image/jpeg,image/gif,image/webp">
                <div class="form-text">PNG, JPEG, GIF, or WebP; maximum 2 MB. A favicon is generated automatically.</div>
                <?php if (! empty($SystemPreferences['logo_path'])) : ?>
                    <div class="mt-3"><img src="<?= esc(base_url($SystemPreferences['logo_path']), 'attr'); ?>" alt="Current application logo" class="application-logo application-logo--preview"></div>
                <?php endif; ?>
            </div>
            <div class="mb-4">
                <label for="footerText" class="form-label">Footer text</label>
                <input class="form-control" type="text" id="footerText" name="footerText" maxlength="500" value="<?= esc(old('footerText', $SystemPreferences['footer_text'])); ?>">
            </div>
            <button type="submit" class="btn btn-primary">Save preferences</button>
        </form>
    </section>

    <section class="tab-pane fade" id="offices-panel" role="tabpanel" aria-labelledby="offices-tab" tabindex="0">
        <div class="section-heading">
            <h2 class="h5 mb-0">Offices</h2>
            <button type="button" class="btn btn-primary btn-sm" id="addOfficeButton" data-bs-toggle="modal" data-bs-target="#officeModal">Add office</button>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle data-table" id="officesTable" width="100%">
                <thead><tr><th>Office</th><th>Responsibility Center Code</th><th>Department Head</th><th>Status</th><th>Accounts</th><th class="actions-column">Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($Offices as $office) : ?>
                        <tr>
                            <td><?= esc($office['office_name']); ?></td>
                            <td><?= esc(! empty($office['responsibility_center_code']) ? $office['responsibility_center_code'] : '—'); ?></td>
                            <td><?= esc(! empty($office['department_head_name']) ? $office['department_head_name'] : '—'); ?></td>
                            <td><?= esc(ucfirst($office['status'])); ?></td>
                            <td><?= esc($office['account_count'] ?? ''); ?></td>
                            <td class="text-nowrap">
                                <button type="button" class="btn btn-outline-primary btn-sm edit-office" data-bs-toggle="modal" data-bs-target="#officeModal" data-id="<?= esc($office['id']); ?>" data-name="<?= esc($office['office_name'], 'attr'); ?>" data-responsibility-center-code="<?= esc($office['responsibility_center_code'] ?? '', 'attr'); ?>" data-department-head="<?= esc($office['department_head_emp_number'] ?? '', 'attr'); ?>" data-department-head-name="<?= esc($office['department_head_name'] ?? '', 'attr'); ?>" data-status="<?= esc($office['status'], 'attr'); ?>">Edit</button>
                                <form action="<?= base_url('system-preferences/offices/delete/' . $office['id']); ?>" method="post" class="d-inline" data-confirm="Delete this office? Accounts assigned to it must be reassigned first.">
                                    <?= csrf_field(); ?>
                                    <input type="hidden" name="_method" value="DELETE"><button type="submit" class="btn btn-outline-danger btn-sm">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
    <section class="tab-pane fade" id="barangays-panel" role="tabpanel" aria-labelledby="barangays-tab" tabindex="0">
        <div class="section-heading">
            <h2 class="h5 mb-0">Barangays</h2>
            <button type="button" class="btn btn-primary btn-sm" id="addBarangayButton" data-bs-toggle="modal" data-bs-target="#barangayModal">Add barangay</button>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle data-table" id="barangaysTable" width="100%">
                <thead><tr><th>Barangay</th><th>PSGC code</th><th>Status</th><th class="actions-column">Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($Barangays as $barangay) : ?>
                        <tr>
                            <td><?= esc($barangay['name']); ?></td>
                            <td><?= esc($barangay['official_code'] ?? '—'); ?></td>
                            <td><?= ! empty($barangay['active']) ? 'Active' : 'Inactive'; ?></td>
                            <td class="text-nowrap">
                                <button type="button" class="btn btn-outline-primary btn-sm edit-barangay" data-bs-toggle="modal" data-bs-target="#barangayModal" data-id="<?= esc($barangay['id']); ?>" data-name="<?= esc($barangay['name'], 'attr'); ?>" data-code="<?= esc($barangay['official_code'] ?? '', 'attr'); ?>" data-status="<?= ! empty($barangay['active']) ? 'active' : 'inactive'; ?>">Edit</button>
                                <form action="<?= base_url('system-preferences/barangays/delete/' . $barangay['id']); ?>" method="post" class="d-inline" data-confirm="Remove this barangay? It will be deactivated if existing addresses use it.">
                                    <?= csrf_field(); ?>
                                    <input type="hidden" name="_method" value="DELETE"><button type="submit" class="btn btn-outline-danger btn-sm">Delete</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </section>
    <section class="tab-pane fade" id="smtp-email-panel" role="tabpanel" aria-labelledby="smtp-email-tab" tabindex="0">
        <form action="<?= base_url('system-preferences/email/save'); ?>" method="post" class="mt-4" style="max-width:760px">
            <?= csrf_field(); ?>
            <?php
            $emailProvider = $emailSettings['provider'] ?? '';
            $rawAuth = $emailSettings['auth'] ?? ($emailProvider === 'custom' ? 'authlogin' : ($emailProvider !== '' ? 'xoauth2' : 'authlogin'));
            $emailAuth = match ($rawAuth) {
                'oauth', 'xoauth2' => 'xoauth2',
                default => 'authlogin',
            };
            $smtpHostValue = $emailSettings['host'] ?? ($emailProvider === 'gmail' ? 'smtp.gmail.com' : ($emailProvider === 'office365' ? 'smtp.office365.com' : ''));
            $smtpPortValue = $emailSettings['port'] ?? 587;
            $smtpEncryptionValue = $emailSettings['encryption'] ?? 'tls';
            ?>
            <div class="row">
                <div class="col-md-6 mb-3"><label class="form-label" for="emailProvider">Provider</label><select class="form-select" id="emailProvider" name="provider"><option value="custom" <?= $emailProvider === 'custom' || $emailProvider === '' ? 'selected' : ''; ?>>Custom SMTP</option><option value="gmail" <?= $emailProvider === 'gmail' ? 'selected' : ''; ?>>Gmail SMTP</option><option value="office365" <?= $emailProvider === 'office365' ? 'selected' : ''; ?>>Office 365</option></select></div>
                <div class="col-md-6 mb-3"><label class="form-label" for="smtpAuth">Authentication</label><select class="form-select" id="smtpAuth" name="auth"><option value="authlogin" <?= $emailAuth === 'authlogin' ? 'selected' : ''; ?>>Auth Login</option><option value="xoauth2" <?= $emailAuth === 'xoauth2' ? 'selected' : ''; ?>>XOAUTH2</option></select></div>
            </div>
            <div class="mb-3"><label class="form-label" for="smtpHost">Mail host</label><input class="form-control" type="text" id="smtpHost" name="host" value="<?= esc($smtpHostValue, 'attr'); ?>" maxlength="255" required></div>
            <div class="row">
                <div class="col-md-4 mb-3"><label class="form-label" for="smtpPort">Port</label><input class="form-control" type="number" id="smtpPort" name="port" value="<?= esc($smtpPortValue, 'attr'); ?>" min="1" max="65535" required></div>
                <div class="col-md-8 mb-3"><label class="form-label" for="smtpEncryption">Encryption (SSL / TLS)</label><select class="form-select" id="smtpEncryption" name="encryption"><option value="tls" <?= $smtpEncryptionValue === 'tls' ? 'selected' : ''; ?>>TLS (STARTTLS)</option><option value="ssl" <?= $smtpEncryptionValue === 'ssl' ? 'selected' : ''; ?>>SSL (SMTPS)</option><option value="none" <?= $smtpEncryptionValue === 'none' ? 'selected' : ''; ?>>None</option></select></div>
            </div>
            <div class="mb-3"><label class="form-label" for="smtpUsername">SMTP username / Mailbox email</label><input class="form-control" type="text" id="smtpUsername" name="username" value="<?= esc($emailSettings['username'] ?? '', 'attr'); ?>" required></div>
            <div class="mb-3"><label class="form-label" for="smtpFromEmail">Sender email</label><input class="form-control" type="email" id="smtpFromEmail" name="from_email" value="<?= esc($emailSettings['from_email'] ?? '', 'attr'); ?>" required></div>
            <div class="mb-3"><label class="form-label" for="smtpFromName">Sender name</label><input class="form-control" type="text" id="smtpFromName" name="from_name" value="<?= esc($emailSettings['from_name'] ?? ''); ?>" maxlength="150" required></div>
            <div class="mb-3"><label class="form-label" for="smtpPassword">SMTP Secret Password</label><input class="form-control" type="password" id="smtpPassword" name="password" autocomplete="new-password" placeholder="Leave blank to keep saved password"></div>
            <div id="oauthFields" class="<?= $emailAuth === 'xoauth2' ? '' : 'd-none'; ?>">
                <p class="form-text">XOAUTH2 requires Gmail or Office 365 as the provider. Register this callback URL with the provider: <code><?= esc(site_url('system-preferences/email/oauth-callback')); ?></code></p>
                <p><?= ! empty($emailSettings['refresh_token']) ? 'Mailbox connected.' : 'Mailbox not connected.'; ?></p>
            </div>
            <button type="submit" class="btn btn-primary">Save email settings</button>
        </form>
        <?php if ($emailAuth === 'xoauth2' && in_array($emailProvider, ['gmail', 'office365'], true)) : ?><form action="<?= base_url('system-preferences/email/connect'); ?>" method="get" class="mt-3"><button class="btn btn-outline-primary" type="submit">Connect mailbox with OAuth</button></form><?php endif; ?>
        <form action="<?= base_url('system-preferences/email/test'); ?>" method="post" class="mt-3" style="max-width:760px"><?= csrf_field(); ?><div class="input-group"><input class="form-control" type="email" name="recipient" placeholder="Test recipient email" required><button class="btn btn-outline-secondary" type="submit">Test email</button></div></form>
    </section>
    <section class="tab-pane fade" id="sms-settings-panel" role="tabpanel" aria-labelledby="sms-settings-tab" tabindex="0">
        <?php $smsProvider = $smsSettings['provider'] ?? ''; ?>
        <form action="<?= base_url('system-preferences/sms/save'); ?>" method="post" class="mt-4" style="max-width:760px">
            <?= csrf_field(); ?>
            <div class="mb-3"><label class="form-label" for="smsProvider">Provider</label><select class="form-select" id="smsProvider" disabled><option selected>Huawei HiLink</option></select><input type="hidden" name="provider" value="huawei"></div>
            <div class="mb-3"><label class="form-label" for="huaweiUrl">Modem URL</label><input class="form-control" type="url" id="huaweiUrl" name="api_url" value="<?= esc($smsSettings['api_url'] ?? '', 'attr'); ?>" placeholder="http://192.168.8.1" required></div>
            <div class="mb-3"><label class="form-label" for="huaweiUsername">Username</label><input class="form-control" type="text" id="huaweiUsername" name="username" value="<?= esc($smsSettings['username'] ?? 'admin', 'attr'); ?>" required></div>
            <div class="mb-3"><label class="form-label" for="huaweiPassword">Modem password</label><input class="form-control" type="password" id="huaweiPassword" name="password" autocomplete="new-password" placeholder="Leave blank to keep saved password"></div>
            <button type="submit" class="btn btn-primary">Save SMS settings</button>
        </form>
        <?php if ($smsProvider === 'huawei') : ?>
            <div class="d-flex flex-wrap gap-2 mt-3">
                <form action="<?= base_url('system-preferences/sms/test-connection'); ?>" method="post"><?= csrf_field(); ?><button class="btn btn-outline-primary" type="submit">Test connection</button></form>
                <form action="<?= base_url('system-preferences/sms/inbox'); ?>" method="post"><?= csrf_field(); ?><button class="btn btn-outline-secondary" type="submit">Retrieve inbox</button></form>
            </div>
            <form action="<?= base_url('system-preferences/sms/test-send'); ?>" method="post" class="mt-3" style="max-width:760px"><?= csrf_field(); ?><div class="input-group"><input class="form-control" type="tel" name="recipient" placeholder="Test mobile number" pattern="\+?[0-9]{7,18}" required><button class="btn btn-outline-secondary" type="submit">Send test SMS</button></div></form>
            <?php $messages = $smsInbox['Messages']['Message'] ?? $smsInbox['messages'] ?? []; if (! is_array($messages)) $messages = []; ?>
            <?php if ($messages !== []) : ?><div class="table-responsive mt-4"><table class="table table-sm"><thead><tr><th>Sender</th><th>Message</th><th>Received</th></tr></thead><tbody><?php foreach ($messages as $message) : ?><tr><td><?= esc($message['Phone'] ?? $message['sender'] ?? ''); ?></td><td><?= esc($message['Content'] ?? $message['message'] ?? ''); ?></td><td><?= esc($message['Date'] ?? $message['date'] ?? ''); ?></td></tr><?php endforeach; ?></tbody></table></div><?php endif; ?>
        <?php endif; ?>
    </section>
    <section class="tab-pane fade" id="treasury-finance-panel" role="tabpanel" aria-labelledby="treasury-finance-tab" tabindex="0">
        <?php $ts = $treasurySettings ?? []; ?>
        <div class="row g-4 mt-1">
            <div class="col-12 col-xl-7">
                <h2 class="h5">FORM-51 receipt and assessment rules</h2>
                <form action="<?= base_url('system-preferences/treasury/save'); ?>" method="post" class="border-top pt-3">
                    <?= csrf_field(); ?>
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label" for="treasuryReceiptPrefix">Receipt prefix</label><input class="form-control" id="treasuryReceiptPrefix" name="receipt_prefix" value="<?= esc($ts['receipt_prefix'] ?? 'FORM51-', 'attr'); ?>" maxlength="100" required></div>
                        <div class="col-md-6"><label class="form-label" for="treasuryReceiptNext">Next receipt number</label><input class="form-control" id="treasuryReceiptNext" name="receipt_next" type="number" min="1" value="<?= esc($ts['receipt_next'] ?? '1', 'attr'); ?>" required></div>
                        <div class="col-12"><label class="form-label" for="treasuryReceiptHeader">Receipt header</label><input class="form-control" id="treasuryReceiptHeader" name="receipt_header" value="<?= esc($ts['receipt_header'] ?? 'Municipal Treasury', 'attr'); ?>" maxlength="180" required></div>
                        <div class="col-md-4"><label class="form-label" for="treasuryDiscount">Discount (%)</label><input class="form-control" id="treasuryDiscount" name="discount_percent" type="number" step="0.001" min="0" max="1000" value="<?= esc($ts['discount_percent'] ?? '0', 'attr'); ?>" required></div>
                        <div class="col-md-4"><label class="form-label" for="treasuryPenalty">Penalty (%)</label><input class="form-control" id="treasuryPenalty" name="penalty_percent" type="number" step="0.001" min="0" max="1000" value="<?= esc($ts['penalty_percent'] ?? '0', 'attr'); ?>" required></div>
                        <div class="col-md-2"><label class="form-label" for="treasuryDueMonth">Due month</label><input class="form-control" id="treasuryDueMonth" name="due_month" type="number" min="1" max="12" value="<?= esc($ts['due_month'] ?? '3', 'attr'); ?>" required></div>
                        <div class="col-md-2"><label class="form-label" for="treasuryDueDay">Due day</label><input class="form-control" id="treasuryDueDay" name="due_day" type="number" min="1" max="31" value="<?= esc($ts['due_day'] ?? '31', 'attr'); ?>" required></div>
                    </div>
                    <button class="btn btn-primary mt-3" type="submit">Save receipt and assessment settings</button>
                </form>
                <h3 class="h6 mt-4">Tax classes</h3>
                <div class="table-responsive"><table class="table table-sm align-middle"><thead><tr><th>Class</th><th>Annual rate (%)</th><th>Status</th></tr></thead><tbody>
                    <?php foreach (($treasuryTaxClasses ?? []) as $taxClass): ?><tr><td colspan="3"><form action="<?= base_url('system-preferences/treasury/tax-classes'); ?>" method="post" class="row g-2 align-items-end"><?= csrf_field(); ?><input type="hidden" name="id" value="<?= (int)$taxClass['id']; ?>"><div class="col-md-5"><label class="form-label" for="taxClassName<?= (int)$taxClass['id']; ?>">Tax class</label><input class="form-control" id="taxClassName<?= (int)$taxClass['id']; ?>" name="name" value="<?= esc($taxClass['name'],'attr'); ?>" maxlength="120" required></div><div class="col-md-3"><label class="form-label" for="taxClassRate<?= (int)$taxClass['id']; ?>">Annual rate (%)</label><input class="form-control" id="taxClassRate<?= (int)$taxClass['id']; ?>" name="annual_rate" type="number" min="0" max="100" step="0.000001" value="<?= esc($taxClass['annual_rate'],'attr'); ?>" required></div><div class="col-md-2"><div class="form-check"><input class="form-check-input" type="checkbox" name="active" id="taxClassActive<?= (int)$taxClass['id']; ?>" <?= (int)$taxClass['active'] ? 'checked' : ''; ?>><label class="form-check-label" for="taxClassActive<?= (int)$taxClass['id']; ?>">Active</label></div></div><div class="col-md-2"><button class="btn btn-sm btn-outline-primary" type="submit">Save</button></div></form></td></tr><?php endforeach; ?>
                    <?php if (empty($treasuryTaxClasses)): ?><tr><td colspan="3" class="text-secondary">No tax classes configured.</td></tr><?php endif; ?>
                </tbody></table></div>
                <form action="<?= base_url('system-preferences/treasury/tax-classes'); ?>" method="post" class="row g-2 align-items-end border-top pt-3">
                    <?= csrf_field(); ?>
                    <div class="col-md-6"><label class="form-label" for="treasuryTaxClassName">Tax class</label><input class="form-control" id="treasuryTaxClassName" name="name" maxlength="120" required></div>
                    <div class="col-md-4"><label class="form-label" for="treasuryTaxClassRate">Annual rate (%)</label><input class="form-control" id="treasuryTaxClassRate" name="annual_rate" type="number" min="0" max="100" step="0.000001" required></div>
                    <div class="col-md-2"><button class="btn btn-outline-primary w-100" type="submit">Add class</button></div>
                </form>
            </div>
            <div class="col-12 col-xl-5">
                <h2 class="h5">Provider readiness</h2>
                <p class="text-secondary">Credentials are encrypted at rest. Saving settings does not connect to a provider or enable live payments.</p>
                <form action="<?= base_url('system-preferences/treasury/save'); ?>" method="post" class="border-top pt-3">
                    <?= csrf_field(); ?>
                    <?php foreach (['receipt_prefix','receipt_next','receipt_header','discount_percent','penalty_percent','due_month','due_day'] as $settingKey): ?><input type="hidden" name="<?= esc($settingKey); ?>" value="<?= esc($ts[$settingKey] ?? ''); ?>"><?php endforeach; ?>
                    <h3 class="h6">ePayment adapter</h3>
                    <div class="mb-3"><label class="form-label" for="treasuryPaymentProvider">Provider</label><select class="form-select" id="treasuryPaymentProvider" name="payment_provider"><option value="">Not configured</option><?php foreach (['gcash'=>'GCash','landbank'=>'LandBank','egovpay'=>'eGovPay'] as $key=>$label): ?><option value="<?= esc($key); ?>" <?= ($ts['payment_provider'] ?? '') === $key ? 'selected' : ''; ?>><?= esc($label); ?></option><?php endforeach; ?></select></div>
                    <div class="mb-3"><label class="form-label" for="treasuryPaymentEndpoint">Adapter endpoint</label><input class="form-control" id="treasuryPaymentEndpoint" name="payment_endpoint" type="url" value="<?= esc($ts['payment_endpoint'] ?? '', 'attr'); ?>" maxlength="255"></div>
                    <div class="mb-3"><label class="form-label" for="treasuryPaymentMerchant">Merchant or account ID</label><input class="form-control" id="treasuryPaymentMerchant" name="payment_merchant" value="<?= esc($ts['payment_merchant'] ?? '', 'attr'); ?>" maxlength="180"></div>
                    <div class="mb-4"><label class="form-label" for="treasuryPaymentSecret">Provider secret</label><input class="form-control" id="treasuryPaymentSecret" name="payment_secret" type="password" autocomplete="new-password" placeholder="Leave blank to keep saved secret"></div>
                    <h3 class="h6">GIS adapter</h3>
                    <div class="mb-3"><label class="form-label" for="treasuryGisProvider">Provider</label><select class="form-select" id="treasuryGisProvider" name="gis_provider"><option value="">Not configured</option><?php foreach (['arcgis'=>'ArcGIS','geojson'=>'GeoJSON service','other'=>'Other'] as $key=>$label): ?><option value="<?= esc($key); ?>" <?= ($ts['gis_provider'] ?? '') === $key ? 'selected' : ''; ?>><?= esc($label); ?></option><?php endforeach; ?></select></div>
                    <div class="mb-3"><label class="form-label" for="treasuryGisEndpoint">GIS endpoint</label><input class="form-control" id="treasuryGisEndpoint" name="gis_endpoint" type="url" value="<?= esc($ts['gis_endpoint'] ?? '', 'attr'); ?>" maxlength="255"></div>
                    <div class="mb-3"><label class="form-label" for="treasuryGisKey">GIS API key</label><input class="form-control" id="treasuryGisKey" name="gis_key" type="password" autocomplete="new-password" placeholder="Leave blank to keep saved key"></div>
                    <button class="btn btn-primary" type="submit">Save provider settings</button>
                </form>
            </div>
        </div>
    </section>
    <section class="tab-pane fade" id="tdms-settings-panel" role="tabpanel" aria-labelledby="tdms-settings-tab" tabindex="0">
        <form action="<?= base_url('system-preferences/tdms/save'); ?>" method="post" class="mt-4" style="max-width:900px">
            <?= csrf_field(); ?>
            <h2 class="h5">Transaction numbering and service levels</h2>
            <div class="row g-3 mb-4">
                <div class="col-md-4"><label class="form-label" for="tdmsPrefix">Transaction prefix</label><input class="form-control" id="tdmsPrefix" name="transaction_prefix" maxlength="20" value="<?= esc($tdmsSettings['transaction_prefix']); ?>" required></div>
                <div class="col-md-4"><label class="form-label" for="tdmsNext">Next sequence</label><input class="form-control" id="tdmsNext" name="transaction_next" type="number" min="1" value="<?= esc($tdmsSettings['transaction_next']); ?>" required></div>
                <div class="col-md-4"><label class="form-label" for="tdmsSla">Default SLA (days)</label><input class="form-control" id="tdmsSla" name="default_sla_days" type="number" min="1" max="3650" value="<?= esc($tdmsSettings['default_sla_days']); ?>" required></div>
            </div>
            <h2 class="h5">Notifications and archive settings</h2>
            <div class="row g-3 mb-4">
                <div class="col-md-4"><label class="form-label" for="tdmsChannel">Citizen notification channel</label><select class="form-select" id="tdmsChannel" name="notification_channel"><option value="email" <?= $tdmsSettings['notification_channel']==='email'?'selected':''; ?>>Email</option><option value="sms" <?= $tdmsSettings['notification_channel']==='sms'?'selected':''; ?>>SMS</option><option value="both" <?= $tdmsSettings['notification_channel']==='both'?'selected':''; ?>>Email and SMS</option></select></div>
                <div class="col-md-4"><label class="form-label" for="tdmsUpload">Maximum document size (MB)</label><input class="form-control" id="tdmsUpload" name="max_document_mb" type="number" min="1" max="50" value="<?= esc($tdmsSettings['max_document_mb']); ?>" required></div>
                <div class="col-md-4"><label class="form-label" for="tdmsRetention">Archive retention (years)</label><input class="form-control" id="tdmsRetention" name="archive_retention_years" type="number" min="1" max="3650" value="<?= esc($tdmsSettings['archive_retention_years']); ?>" required></div>
            </div>
            <p class="form-text">Email and SMS use the providers configured in their respective tabs. Retention is stored as policy metadata; automated deletion is not enabled.</p>
            <div class="d-flex flex-wrap gap-2"><button type="submit" class="btn btn-primary">Save settings</button><a class="btn btn-outline-secondary" href="<?= base_url('transaction-documents/workflow'); ?>">Open routing workflow designer</a></div>
        </form>
        <div class="row g-4 mt-2">
            <section class="col-xl-6" aria-labelledby="requestTypesTitle"><div class="d-flex justify-content-between align-items-center mb-2"><h2 class="h5 mb-0" id="requestTypesTitle">Request types</h2><button class="btn btn-sm btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#requestTypeModal" data-mode="create">Add request type</button></div><div class="table-responsive"><table class="table table-sm table-hover align-middle data-table" id="tdmsRequestTypesTable"><thead><tr><th>Name</th><th>Status</th><th>Actions</th></tr></thead><tbody><?php foreach($tdmsRequestTypes as $type): ?><tr><td><?= esc($type['name']); ?></td><td><?= (int)$type['active']===1?'Active':'Inactive'; ?></td><td class="text-nowrap"><button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#requestTypeModal" data-mode="edit" data-id="<?= (int)$type['id']; ?>" data-name="<?= esc($type['name'],'attr'); ?>" data-active="<?= (int)$type['active']; ?>">Edit</button> <form class="d-inline" method="post" action="<?= base_url('system-preferences/tdms/request-types/'.$type['id'].'/delete'); ?>" data-confirm="Delete this request type? Types already used by transactions will be deactivated instead."><?= csrf_field(); ?><button class="btn btn-sm btn-outline-danger" type="submit">Delete</button></form></td></tr><?php endforeach; ?></tbody></table></div></section>
            <section class="col-xl-6" aria-labelledby="documentTypesTitle"><div class="d-flex justify-content-between align-items-center mb-2"><h2 class="h5 mb-0" id="documentTypesTitle">Document types</h2><button class="btn btn-sm btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#documentTypeModal" data-mode="create">Add document type</button></div><div class="table-responsive"><table class="table table-sm table-hover align-middle data-table" id="tdmsDocumentTypesTable"><thead><tr><th>Name</th><th>Status</th><th>Actions</th></tr></thead><tbody><?php foreach($tdmsDocumentTypes as $type): ?><tr><td><?= esc($type['name']); ?></td><td><?= (int)$type['active']===1?'Active':'Inactive'; ?></td><td class="text-nowrap"><button type="button" class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#documentTypeModal" data-mode="edit" data-id="<?= (int)$type['id']; ?>" data-name="<?= esc($type['name'],'attr'); ?>" data-active="<?= (int)$type['active']; ?>">Edit</button> <form class="d-inline" method="post" action="<?= base_url('system-preferences/tdms/document-types/'.$type['id'].'/delete'); ?>" data-confirm="Delete this document type? Types already used by documents or workflows will be deactivated instead."><?= csrf_field(); ?><button class="btn btn-sm btn-outline-danger" type="submit">Delete</button></form></td></tr><?php endforeach; ?></tbody></table></div></section>
        </div>
        <div class="modal fade" id="requestTypeModal" tabindex="-1" aria-labelledby="requestTypeModalTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><form method="post" action="<?= base_url('system-preferences/tdms/request-types/save'); ?>" id="requestTypeForm"><?= csrf_field(); ?><input type="hidden" name="id"><div class="modal-header"><h2 class="modal-title fs-5" id="requestTypeModalTitle">Add request type</h2><button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button></div><div class="modal-body"><label class="form-label" for="requestTypeName">Name</label><input class="form-control mb-3" id="requestTypeName" name="name" maxlength="100" required><label class="form-label" for="requestTypeActive">Status</label><select class="form-select" id="requestTypeActive" name="active"><option value="1">Active</option><option value="0">Inactive</option></select></div><div class="modal-footer"><button class="btn btn-primary">Save request type</button></div></form></div></div></div>
        <div class="modal fade" id="documentTypeModal" tabindex="-1" aria-labelledby="documentTypeModalTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered"><div class="modal-content"><form method="post" action="<?= base_url('system-preferences/tdms/document-types/save'); ?>" id="documentTypeForm"><?= csrf_field(); ?><input type="hidden" name="id"><div class="modal-header"><h2 class="modal-title fs-5" id="documentTypeModalTitle">Add document type</h2><button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button></div><div class="modal-body"><label class="form-label" for="documentTypeName">Name</label><input class="form-control mb-3" id="documentTypeName" name="name" maxlength="100" required><label class="form-label" for="documentTypeActive">Status</label><select class="form-select" id="documentTypeActive" name="active"><option value="1">Active</option><option value="0">Inactive</option></select></div><div class="modal-footer"><button class="btn btn-primary">Save document type</button></div></form></div></div></div>
    </section>
    <section class="tab-pane fade" id="sso-login-panel" role="tabpanel" aria-labelledby="sso-login-tab" tabindex="0">
        <?php
        $sso = $ssoSettings ?? [];
        $ssoEnabled = ! empty($sso['enabled']);
        $ssoProvider = $sso['provider'] ?? 'entra_saml';
        $spEntityId = trim((string) ($sso['sp_entity_id'] ?? '')) !== '' ? $sso['sp_entity_id'] : site_url('auth/sso/metadata');
        ?>
        <div class="row g-4 mt-2">
            <div class="col-12 col-xl-7">
                <form action="<?= base_url('system-preferences/sso/save'); ?>" method="post" style="max-width:760px">
                    <?= csrf_field(); ?>
                    <div class="form-check form-switch mb-3">
                        <input class="form-check-input" type="checkbox" role="switch" id="ssoEnabled" name="enabled" value="1" <?= $ssoEnabled ? 'checked' : ''; ?>>
                        <label class="form-check-label fw-semibold" for="ssoEnabled">Enable SSO Login</label>
                        <div class="form-text">Show the Single Sign-On button on the login page and allow SAML 2.0 authentication.</div>
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="ssoProvider">Identity Provider</label>
                            <select class="form-select" id="ssoProvider" name="provider">
                                <option value="entra_saml" <?= $ssoProvider === 'entra_saml' ? 'selected' : ''; ?>>Microsoft Entra ID (SAML 2.0)</option>
                                <option value="saml2" <?= $ssoProvider === 'saml2' ? 'selected' : ''; ?>>Generic SAML 2.0</option>
                            </select>
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="ssoButtonLabel">Login button label</label>
                            <input class="form-control" type="text" id="ssoButtonLabel" name="button_label" maxlength="80" value="<?= esc($sso['button_label'] ?? 'Sign in with Microsoft', 'attr'); ?>">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="ssoMetadataUrl">Federation Metadata URL</label>
                        <div class="input-group">
                            <input class="form-control" type="url" id="ssoMetadataUrl" name="metadata_url" value="<?= esc($sso['metadata_url'] ?? '', 'attr'); ?>" placeholder="https://login.microsoftonline.com/&lt;tenant-id&gt;/federationmetadata/2007-06/federationmetadata.xml?appid=...">
                            <button class="btn btn-outline-secondary" type="submit" formaction="<?= base_url('system-preferences/sso/fetch-metadata'); ?>" formnovalidate>Fetch metadata</button>
                        </div>
                        <div class="form-text">Imports IdP Entity ID, SSO/SLO endpoints, and the X.509 signing certificate directly from Microsoft Entra ID.</div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="ssoIdpEntityId">IdP Entity ID (Issuer)</label>
                        <input class="form-control" type="text" id="ssoIdpEntityId" name="idp_entity_id" value="<?= esc($sso['idp_entity_id'] ?? '', 'attr'); ?>" placeholder="https://sts.windows.net/...">
                    </div>

                    <div class="row">
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="ssoIdpSsoUrl">IdP Login URL (SSO)</label>
                            <input class="form-control" type="url" id="ssoIdpSsoUrl" name="idp_sso_url" value="<?= esc($sso['idp_sso_url'] ?? '', 'attr'); ?>" placeholder="https://login.microsoftonline.com/.../saml2">
                        </div>
                        <div class="col-md-6 mb-3">
                            <label class="form-label" for="ssoIdpSloUrl">IdP Logout URL (SLO)</label>
                            <input class="form-control" type="url" id="ssoIdpSloUrl" name="idp_slo_url" value="<?= esc($sso['idp_slo_url'] ?? '', 'attr'); ?>" placeholder="https://login.microsoftonline.com/.../saml2">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label" for="ssoIdpCert">IdP X.509 Signing Certificate (Base64 / PEM)</label>
                        <textarea class="form-control font-monospace" id="ssoIdpCert" name="idp_x509_cert" rows="4" placeholder="Paste X.509 certificate or click Fetch metadata above"><?= esc($sso['idp_x509_cert'] ?? ''); ?></textarea>
                    </div>

                    <div class="mb-4">
                        <label class="form-label" for="ssoSpEntityId">SP Entity ID (Optional override)</label>
                        <input class="form-control" type="text" id="ssoSpEntityId" name="sp_entity_id" value="<?= esc($sso['sp_entity_id'] ?? '', 'attr'); ?>" placeholder="<?= esc(site_url('auth/sso/metadata'), 'attr'); ?>">
                        <div class="form-text">Leave blank to use the default Service Provider Metadata URL.</div>
                    </div>

                    <button type="submit" class="btn btn-primary">Save SSO settings</button>
                </form>
            </div>
            <div class="col-12 col-xl-5">
                <div class="card border">
                    <div class="card-body">
                        <h2 class="h6 mb-3">Service Provider (SP) Configuration</h2>
                        <p class="small text-muted">Register these values in your Microsoft Entra ID Enterprise Application &rarr; Single Sign-On (SAML):</p>
                        <dl class="small mb-3">
                            <dt>Identifier (Entity ID)</dt>
                            <dd class="mb-2"><code><?= esc($spEntityId); ?></code></dd>
                            <dt>Reply URL (Assertion Consumer Service URL)</dt>
                            <dd class="mb-2"><code><?= esc(site_url('auth/sso/acs')); ?></code></dd>
                            <dt>Logout URL (SLS)</dt>
                            <dd class="mb-0"><code><?= esc(site_url('auth/sso/sls')); ?></code></dd>
                        </dl>
                        <a class="btn btn-sm btn-outline-primary" href="<?= base_url('auth/sso/metadata'); ?>" target="_blank" rel="noopener">Download SP Metadata XML</a>
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>

<div class="modal fade" id="officeModal" tabindex="-1" aria-labelledby="officeModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <form action="<?= base_url('system-preferences/offices/create'); ?>" method="post" id="officeForm">
            <?= csrf_field(); ?>
            <div class="modal-header"><h2 class="modal-title fs-5" id="officeModalTitle">Add office</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body">
                <input type="hidden" name="officeID" id="officeID">
                <div class="mb-3"><label for="officeName" class="form-label">Office name</label><input class="form-control" type="text" id="officeName" name="officeName" maxlength="150" required></div>
                <div class="mb-3"><label for="responsibilityCenterCode" class="form-label">Responsibility Center Code</label><input class="form-control" type="text" id="responsibilityCenterCode" name="responsibilityCenterCode" maxlength="50"></div>
                <div class="mb-3">
                    <label for="departmentHead" class="form-label">Department Head</label>
                    <select class="form-select" id="departmentHead" name="departmentHead">
                        <option value="">Select department head</option>
                        <?php foreach (($HrEmployees ?? []) as $employee) : ?>
                            <?php
                            $empNumber = (string) ($employee['empNumber'] ?? '');
                            $empLabel = trim(
                                ($employee['surname'] ?? '') . ', '
                                . ($employee['firstname'] ?? '') . ' '
                                . ($employee['middleInitial'] ?? '') . ' '
                                . ($employee['nameExtension'] ?? '')
                            );
                            $empLabel = (string) preg_replace('/\s+/', ' ', trim($empLabel, " \t\n\r\0\x0B,"));
                            if (! empty($employee['positionDesc'])) {
                                $empLabel .= ' — ' . $employee['positionDesc'];
                            }
                            ?>
                            <option value="<?= esc($empNumber, 'attr'); ?>"><?= esc($empLabel); ?></option>
                        <?php endforeach; ?>
                    </select>
                    <?php if (empty($HrSchemaReady)) : ?>
                        <div class="form-text">HR System employee records are not available yet.</div>
                    <?php endif; ?>
                </div>
                <div><label for="officeStatus" class="form-label">Status</label><select class="form-select" id="officeStatus" name="officeStatus" required><option value="active">Active</option><option value="inactive">Inactive</option></select></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary" id="officeSubmit">Create office</button></div>
        </form>
    </div></div>
</div>

<div class="modal fade" id="barangayModal" tabindex="-1" aria-labelledby="barangayModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered"><div class="modal-content">
        <form action="<?= base_url('system-preferences/barangays/create'); ?>" method="post" id="barangayForm">
            <?= csrf_field(); ?>
            <div class="modal-header"><h2 class="modal-title fs-5" id="barangayModalTitle">Add barangay</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body">
                <input type="hidden" name="barangayID" id="barangayID">
                <div class="mb-3"><label for="barangayName" class="form-label">Barangay name</label><input class="form-control" type="text" id="barangayName" name="barangayName" maxlength="120" required></div>
                <div class="mb-3"><label for="barangayCode" class="form-label">PSGC code</label><input class="form-control" type="text" id="barangayCode" name="barangayCode" maxlength="30" inputmode="numeric"></div>
                <div><label for="barangayStatus" class="form-label">Status</label><select class="form-select" id="barangayStatus" name="barangayStatus" required><option value="active">Active</option><option value="inactive">Inactive</option></select></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary" id="barangaySubmit">Create barangay</button></div>
        </form>
    </div></div>
</div>
<?= $this->endSection(); ?>

<?= $this->section('javascript'); ?>
<script <?= csp_script_nonce() ?>>
$(function () {
    const officeModal = $('#officeModal');
    $('#addOfficeButton').on('click', function () {
        $('#officeForm').attr('action', '<?= base_url('system-preferences/offices/create'); ?>')[0].reset();
        $('#departmentHead option.temp-department-head').remove();
        $('#responsibilityCenterCode').val('');
        $('#departmentHead').val('');
        $('#officeID').val('');
        $('#officeModalTitle').text('Add office');
        $('#officeSubmit').text('Create office');
    });
    $('.edit-office').on('click', function () {
        const $button = $(this);
        const office = $button.data();
        const headEmpNumber = $button.attr('data-department-head') || '';
        const headName = $button.attr('data-department-head-name') || headEmpNumber;
        $('#officeForm').attr('action', '<?= base_url('system-preferences/offices/update'); ?>');
        $('#officeModalTitle').text('Edit office');
        $('#officeSubmit').text('Save changes');
        $('#officeID').val(office.id);
        $('#officeName').val(office.name);
        $('#responsibilityCenterCode').val($button.attr('data-responsibility-center-code') || '');
        $('#departmentHead option.temp-department-head').remove();
        if (headEmpNumber !== '' && $('#departmentHead option').filter(function () { return this.value === headEmpNumber; }).length === 0) {
            $('<option>', { value: headEmpNumber, text: headName, class: 'temp-department-head' }).appendTo('#departmentHead');
        }
        $('#departmentHead').val(headEmpNumber);
        $('#officeStatus').val(office.status);
    });
    $('#addBarangayButton').on('click', function () {
        $('#barangayForm').attr('action', '<?= base_url('system-preferences/barangays/create'); ?>')[0].reset();
        $('#barangayID').val('');
        $('#barangayModalTitle').text('Add barangay');
        $('#barangaySubmit').text('Create barangay');
    });
    $('.edit-barangay').on('click', function () {
        const barangay = $(this).data();
        $('#barangayForm').attr('action', '<?= base_url('system-preferences/barangays/update'); ?>');
        $('#barangayModalTitle').text('Edit barangay');
        $('#barangaySubmit').text('Save changes');
        $('#barangayID').val(barangay.id);
        $('#barangayName').val(barangay.name);
        $('#barangayCode').val(barangay.code);
        $('#barangayStatus').val(barangay.status);
    });
    if (window.location.hash === '#offices') {
        bootstrap.Tab.getOrCreateInstance(document.querySelector('#offices-tab')).show();
    }
    if (window.location.hash === '#barangays') {
        bootstrap.Tab.getOrCreateInstance(document.querySelector('#barangays-tab')).show();
    }
    if (window.location.hash === '#smtp-email') bootstrap.Tab.getOrCreateInstance(document.querySelector('#smtp-email-tab')).show();
    if (window.location.hash === '#sms-settings') bootstrap.Tab.getOrCreateInstance(document.querySelector('#sms-settings-tab')).show();
    if (window.location.hash === '#treasury-finance-panel') bootstrap.Tab.getOrCreateInstance(document.querySelector('#treasury-finance-tab')).show();
    if (window.location.hash === '#tdms-settings') bootstrap.Tab.getOrCreateInstance(document.querySelector('#tdms-settings-tab')).show();
    if (window.location.hash === '#sso-login') bootstrap.Tab.getOrCreateInstance(document.querySelector('#sso-login-tab')).show();
    document.getElementById('requestTypeModal')?.addEventListener('show.bs.modal', event => {
        const button = event.relatedTarget, form = document.getElementById('requestTypeForm'), editing = button?.dataset.mode === 'edit';
        form.reset(); form.elements.namedItem('id').value = editing ? button.dataset.id : '';
        form.elements.namedItem('name').value = editing ? button.dataset.name : '';
        form.elements.namedItem('active').value = editing ? button.dataset.active : '1';
        document.getElementById('requestTypeModalTitle').textContent = editing ? 'Edit request type' : 'Add request type';
    });
    document.getElementById('documentTypeModal')?.addEventListener('show.bs.modal', event => {
        const button = event.relatedTarget, form = document.getElementById('documentTypeForm'), editing = button?.dataset.mode === 'edit';
        form.reset(); form.elements.namedItem('id').value = editing ? button.dataset.id : '';
        form.elements.namedItem('name').value = editing ? button.dataset.name : '';
        form.elements.namedItem('active').value = editing ? button.dataset.active : '1';
        document.getElementById('documentTypeModalTitle').textContent = editing ? 'Edit document type' : 'Add document type';
    });
    $('#smtpAuth').on('change', function () {
        const xoauth2 = this.value === 'xoauth2';
        $('#oauthFields').toggleClass('d-none', !xoauth2);
    });
    $('#emailProvider').on('change', function () {
        const presets = {
            gmail: { host: 'smtp.gmail.com', port: 587, encryption: 'tls' },
            office365: { host: 'smtp.office365.com', port: 587, encryption: 'tls' },
        };
        const preset = presets[this.value];
        if (preset) {
            $('#smtpHost').val(preset.host);
            $('#smtpPort').val(preset.port);
            $('#smtpEncryption').val(preset.encryption);
        }
    });
});
</script>
<?= $this->endSection(); ?>
