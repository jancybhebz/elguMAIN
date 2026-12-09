<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="page-heading">
    <div><h1 class="h3 mb-1">System Preferences</h1></div>
</div>

<ul class="nav nav-tabs management-tabs mt-3" id="systemPreferencesTabs" role="tablist">
    <li class="nav-item" role="presentation"><button class="nav-link active" id="application-tab" data-bs-toggle="tab" data-bs-target="#application-panel" type="button" role="tab" aria-controls="application-panel" aria-selected="true">Application</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link" id="offices-tab" data-bs-toggle="tab" data-bs-target="#offices-panel" type="button" role="tab" aria-controls="offices-panel" aria-selected="false">Departments &amp; Offices</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link" id="barangays-tab" data-bs-toggle="tab" data-bs-target="#barangays-panel" type="button" role="tab" aria-controls="barangays-panel" aria-selected="false">Barangays</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link" id="smtp-email-tab" data-bs-toggle="tab" data-bs-target="#smtp-email-panel" type="button" role="tab" aria-controls="smtp-email-panel" aria-selected="false">SMTP Email</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link" id="sms-settings-tab" data-bs-toggle="tab" data-bs-target="#sms-settings-panel" type="button" role="tab" aria-controls="sms-settings-panel" aria-selected="false">SMS Settings</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link" id="treasury-finance-tab" data-bs-toggle="tab" data-bs-target="#treasury-finance-panel" type="button" role="tab" aria-controls="treasury-finance-panel" aria-selected="false">Treasury &amp; Finance</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link" id="tdms-settings-tab" data-bs-toggle="tab" data-bs-target="#tdms-settings-panel" type="button" role="tab" aria-controls="tdms-settings-panel" aria-selected="false">Transactions &amp; Documents</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link" id="sso-login-tab" data-bs-toggle="tab" data-bs-target="#sso-login-panel" type="button" role="tab" aria-controls="sso-login-panel" aria-selected="false">SSO Login</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link" id="maintenance-tab" data-bs-toggle="tab" data-bs-target="#maintenance-panel" type="button" role="tab" aria-controls="maintenance-panel" aria-selected="false">Maintenance</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link" id="freepbx-integration-tab" data-bs-toggle="tab" data-bs-target="#freepbx-integration-panel" type="button" role="tab" aria-controls="freepbx-integration-panel" aria-selected="false">FreePBX Telephony</button></li>
    <li class="nav-item" role="presentation"><button class="nav-link" id="ui-theme-tab" data-bs-toggle="tab" data-bs-target="#ui-theme-panel" type="button" role="tab" aria-controls="ui-theme-panel" aria-selected="false">UI Theme</button></li>
</ul>

<div class="tab-content management-content">
    <section class="tab-pane fade show active" id="application-panel" role="tabpanel" aria-labelledby="application-tab" tabindex="0">
        <form action="<?= base_url('system-preferences/save'); ?>" method="post" enctype="multipart/form-data" class="mt-4" style="max-width:760px">
            <?= csrf_field(); ?>
            <div class="row g-3 mb-3">
                <div class="col-md-8">
                    <label for="applicationName" class="form-label">System / Application name</label>
                    <input class="form-control" type="text" id="applicationName" name="applicationName" maxlength="150" value="<?= esc(old('applicationName', $SystemPreferences['application_name'])); ?>" required>
                </div>
                <div class="col-md-4">
                    <label for="systemAbbreviation" class="form-label">System abbreviation</label>
                    <input class="form-control" type="text" id="systemAbbreviation" name="systemAbbreviation" maxlength="40" value="<?= esc(old('systemAbbreviation', $SystemPreferences['system_abbreviation'] ?? 'eLGU-Paete')); ?>">
                </div>
                <div class="col-md-6">
                    <label for="lguName" class="form-label">LGU name</label>
                    <input class="form-control" type="text" id="lguName" name="lguName" maxlength="180" value="<?= esc(old('lguName', $SystemPreferences['lgu_name'] ?? 'Municipal Government of Paete')); ?>">
                </div>
                <div class="col-md-3">
                    <label for="municipalityName" class="form-label">Municipality</label>
                    <input class="form-control" type="text" id="municipalityName" name="municipalityName" maxlength="120" value="<?= esc(old('municipalityName', $SystemPreferences['municipality_name'] ?? 'Paete')); ?>">
                </div>
                <div class="col-md-3">
                    <label for="province" class="form-label">Province</label>
                    <input class="form-control" type="text" id="province" name="province" maxlength="120" value="<?= esc(old('province', $SystemPreferences['province'] ?? 'Laguna')); ?>">
                </div>
                <div class="col-md-4">
                    <label for="region" class="form-label">Region</label>
                    <input class="form-control" type="text" id="region" name="region" maxlength="120" value="<?= esc(old('region', $SystemPreferences['region'] ?? 'Region IV-A (CALABARZON)')); ?>">
                </div>
                <div class="col-md-4">
                    <label for="officialEmail" class="form-label">Official email</label>
                    <input class="form-control" type="email" id="officialEmail" name="officialEmail" maxlength="150" value="<?= esc(old('officialEmail', $SystemPreferences['official_email'] ?? '')); ?>">
                </div>
                <div class="col-md-4">
                    <label for="contactInformation" class="form-label">Contact information</label>
                    <input class="form-control" type="text" id="contactInformation" name="contactInformation" maxlength="150" value="<?= esc(old('contactInformation', $SystemPreferences['contact_information'] ?? '')); ?>">
                </div>
                <div class="col-md-8">
                    <label for="officialAddress" class="form-label">Official address</label>
                    <input class="form-control" type="text" id="officialAddress" name="officialAddress" maxlength="255" value="<?= esc(old('officialAddress', $SystemPreferences['official_address'] ?? '')); ?>">
                </div>
                <div class="col-md-4">
                    <label for="website" class="form-label">Website</label>
                    <input class="form-control" type="text" id="website" name="website" maxlength="180" value="<?= esc(old('website', $SystemPreferences['website'] ?? '')); ?>">
                </div>
                <div class="col-md-3">
                    <label for="defaultTimezone" class="form-label">Default timezone</label>
                    <input class="form-control" type="text" id="defaultTimezone" name="defaultTimezone" maxlength="64" value="<?= esc(old('defaultTimezone', $SystemPreferences['default_timezone'] ?? 'Asia/Manila')); ?>">
                </div>
                <div class="col-md-3">
                    <label for="dateFormat" class="form-label">Date format</label>
                    <input class="form-control" type="text" id="dateFormat" name="dateFormat" maxlength="30" value="<?= esc(old('dateFormat', $SystemPreferences['date_format'] ?? 'Y-m-d')); ?>">
                </div>
                <div class="col-md-3">
                    <label for="timeFormat" class="form-label">Time format</label>
                    <input class="form-control" type="text" id="timeFormat" name="timeFormat" maxlength="30" value="<?= esc(old('timeFormat', $SystemPreferences['time_format'] ?? 'h:i A')); ?>">
                </div>
                <div class="col-md-3">
                    <label for="defaultLanguage" class="form-label">Default language</label>
                    <input class="form-control" type="text" id="defaultLanguage" name="defaultLanguage" maxlength="20" value="<?= esc(old('defaultLanguage', $SystemPreferences['default_language'] ?? 'en')); ?>">
                </div>
            </div>
            <div class="mb-3">
                <label for="versionNumber" class="form-label">Version number</label>
                <input class="form-control" type="text" id="versionNumber" name="versionNumber" maxlength="30" value="<?= esc(old('versionNumber', $SystemPreferences['version_number'])); ?>" required>
            </div>
            <div class="mb-3">
                <label for="applicationLogo" class="form-label">Application logo</label>
                <input class="form-control" type="file" id="applicationLogo" name="applicationLogo" accept="image/png,image/jpeg,image/gif,image/webp">
                <div class="form-text">PNG (alpha transparency preserved), JPEG, GIF, or WebP; maximum 2 MB. A transparent favicon is generated automatically.</div>
                <?php $hasLogo = ! empty($SystemPreferences['logo_path']); ?>
                <div class="mt-3<?= $hasLogo ? '' : ' d-none'; ?>" id="applicationLogoPreviewWrap">
                    <div class="application-logo-preview-box" title="Checkerboard indicates transparent logo areas">
                        <img src="<?= $hasLogo ? esc(base_url($SystemPreferences['logo_path']), 'attr') : ''; ?>" alt="Current application logo" class="application-logo application-logo--preview" id="applicationLogoPreviewImg">
                    </div>
                    <div class="form-text mt-1">Checkerboard pattern indicates transparent background areas.</div>
                </div>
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
            <h2 class="h5 mb-0">Departments &amp; Offices</h2>
            <button type="button" class="btn btn-primary btn-sm" id="addOfficeButton" data-bs-toggle="modal" data-bs-target="#officeModal">Add department</button>
        </div>
        <div class="table-responsive">
            <table class="table table-hover align-middle data-table" id="officesTable" width="100%">
                <thead><tr><th>Code</th><th>Abbr</th><th>Department / Office</th><th>Classification</th><th>Department Head</th><th>RC Code</th><th>Status</th><th>Accounts</th><th class="actions-column">Actions</th></tr></thead>
                <tbody>
                    <?php foreach ($Offices as $office) : ?>
                        <tr>
                            <td><code><?= esc($office['department_code'] ?? '—'); ?></code></td>
                            <td><span class="badge bg-light text-dark border"><?= esc($office['department_abbreviation'] ?? '—'); ?></span></td>
                            <td>
                                <strong><?= esc($office['office_name']); ?></strong>
                                <?php if (! empty($office['parent_office_name'])) : ?><div class="small text-muted">Parent: <?= esc($office['parent_office_name']); ?></div><?php endif; ?>
                            </td>
                            <td><?= esc($office['office_classification'] ?? '—'); ?></td>
                            <td><?= esc(! empty($office['department_head_name']) ? $office['department_head_name'] : '—'); ?></td>
                            <td><?= esc(! empty($office['responsibility_center_code']) ? $office['responsibility_center_code'] : '—'); ?></td>
                            <td><span class="badge bg-<?= $office['status'] === 'active' ? 'success' : 'secondary'; ?>"><?= esc(ucfirst($office['status'])); ?></span></td>
                            <td><?= esc($office['account_count'] ?? '0'); ?></td>
                            <td class="text-nowrap">
                                <button type="button" class="btn btn-outline-secondary btn-sm view-office-details" data-id="<?= (int) $office['id']; ?>" data-name="<?= esc($office['office_name'], 'attr'); ?>">Manage</button>
                                <button type="button" class="btn btn-outline-primary btn-sm edit-office" data-bs-toggle="modal" data-bs-target="#officeModal"
                                    data-id="<?= esc($office['id']); ?>"
                                    data-name="<?= esc($office['office_name'], 'attr'); ?>"
                                    data-code="<?= esc($office['department_code'] ?? '', 'attr'); ?>"
                                    data-abbr="<?= esc($office['department_abbreviation'] ?? '', 'attr'); ?>"
                                    data-parent-id="<?= esc($office['parent_office_id'] ?? '', 'attr'); ?>"
                                    data-classification="<?= esc($office['office_classification'] ?? '', 'attr'); ?>"
                                    data-contact="<?= esc($office['contact_number'] ?? '', 'attr'); ?>"
                                    data-email="<?= esc($office['email_address'] ?? '', 'attr'); ?>"
                                    data-location="<?= esc($office['physical_location'] ?? '', 'attr'); ?>"
                                    data-txn-prefix="<?= esc($office['txn_number_prefix'] ?? '', 'attr'); ?>"
                                    data-doc-prefix="<?= esc($office['doc_number_prefix'] ?? '', 'attr'); ?>"
                                    data-responsibility-center-code="<?= esc($office['responsibility_center_code'] ?? '', 'attr'); ?>"
                                    data-department-head="<?= esc($office['department_head_emp_number'] ?? '', 'attr'); ?>"
                                    data-department-head-name="<?= esc($office['department_head_name'] ?? '', 'attr'); ?>"
                                    data-status="<?= esc($office['status'], 'attr'); ?>">Edit</button>
                                <form action="<?= base_url('system-preferences/offices/delete/' . $office['id']); ?>" method="post" class="d-inline" data-confirm="Delete this department? Accounts assigned to it must be reassigned first.">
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

    <section class="tab-pane fade" id="maintenance-panel" role="tabpanel" aria-labelledby="maintenance-tab" tabindex="0">
        <div class="row g-4 mt-2">
            <div class="col-12 col-lg-6">
                <div class="card border">
                    <div class="card-body">
                        <h2 class="h6 fw-bold mb-3">Maintenance Mode</h2>
                        <form action="<?= base_url('system-preferences/maintenance/save'); ?>" method="post">
                            <?= csrf_field(); ?>
                            <div class="form-check form-switch mb-3">
                                <input class="form-check-input" type="checkbox" id="maintenanceModeToggle" name="maintenance_mode" value="1" <?= (int) ($SystemPreferences['maintenance_mode'] ?? 0) === 1 ? 'checked' : ''; ?>>
                                <label class="form-check-label fw-semibold" for="maintenanceModeToggle">Enable Maintenance Mode (Administrators bypass)</label>
                            </div>
                            <div class="mb-3">
                                <label class="form-label" for="maintenanceMessage">Maintenance Notice</label>
                                <input class="form-control" type="text" id="maintenanceMessage" name="maintenance_message" value="<?= esc($SystemPreferences['maintenance_message'] ?? '', 'attr'); ?>">
                            </div>
                            <button type="submit" class="btn btn-primary btn-sm">Save maintenance settings</button>
                        </form>
                        <hr>
                        <h3 class="h6 fw-bold mb-2">Cache &amp; Session Cleanup</h3>
                        <div class="d-flex flex-wrap gap-2">
                            <form action="<?= base_url('system-preferences/maintenance/clear-cache'); ?>" method="post"><?= csrf_field(); ?><button class="btn btn-outline-secondary btn-sm" type="submit">Clear cache</button></form>
                            <form action="<?= base_url('system-preferences/maintenance/clear-sessions'); ?>" method="post"><?= csrf_field(); ?><button class="btn btn-outline-secondary btn-sm" type="submit">Clear expired sessions</button></form>
                            <form action="<?= base_url('system-preferences/maintenance/backup'); ?>" method="post"><?= csrf_field(); ?><button class="btn btn-outline-primary btn-sm" type="submit">Create SQL backup</button></form>
                        </div>
                    </div>
                </div>
                <div class="card border mt-3">
                    <div class="card-body">
                        <h2 class="h6 fw-bold mb-3">Database Backups</h2>
                        <?php $backups = $maintenanceDiagnostics['backups'] ?? []; ?>
                        <?php if ($backups === []) : ?>
                            <p class="text-muted small mb-0">No backups recorded in <code>writable/backups/</code>.</p>
                        <?php else : ?>
                            <div class="table-responsive">
                                <table class="table table-sm align-middle mb-0">
                                    <thead><tr><th>File</th><th>Size</th><th>Date</th><th>Action</th></tr></thead>
                                    <tbody>
                                        <?php foreach ($backups as $b) : ?>
                                            <tr>
                                                <td class="small"><code><?= esc($b['name']); ?></code></td>
                                                <td class="small"><?= number_format(((int) $b['size']) / 1024, 1); ?> KB</td>
                                                <td class="small"><?= esc($b['date']); ?></td>
                                                <td>
                                                    <form action="<?= base_url('system-preferences/maintenance/restore'); ?>" method="post" data-confirm="Restore database from this backup? Current data may be overwritten.">
                                                        <?= csrf_field(); ?>
                                                        <input type="hidden" name="backup_file" value="<?= esc($b['name'], 'attr'); ?>">
                                                        <button type="submit" class="btn btn-outline-danger btn-sm">Restore</button>
                                                    </form>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <div class="col-12 col-lg-6">
                <div class="card border">
                    <div class="card-body">
                        <h2 class="h6 fw-bold mb-3">System Diagnostics &amp; Storage</h2>
                        <dl class="row small mb-3">
                            <dt class="col-sm-5">PHP / CI4</dt><dd class="col-sm-7"><?= esc($maintenanceDiagnostics['php_version'] ?? ''); ?> / <?= esc($maintenanceDiagnostics['ci_version'] ?? ''); ?></dd>
                            <dt class="col-sm-5">Database</dt><dd class="col-sm-7"><?= esc(($maintenanceDiagnostics['db_driver'] ?? '') . ' ' . ($maintenanceDiagnostics['db_version'] ?? '') . ' (' . ($maintenanceDiagnostics['table_count'] ?? 0) . ' tables)'); ?></dd>
                            <dt class="col-sm-5">Memory / Upload</dt><dd class="col-sm-7"><?= esc(($maintenanceDiagnostics['memory_limit'] ?? '') . ' / ' . ($maintenanceDiagnostics['upload_max'] ?? '')); ?></dd>
                        </dl>
                        <h3 class="h6 fw-bold mb-2">Storage Usage</h3>
                        <div class="row g-2 mb-3">
                            <?php foreach (($maintenanceDiagnostics['storage_usage'] ?? []) as $dir => $bytes) : ?>
                                <div class="col-6"><div class="border rounded p-2 small"><strong><?= esc($dir); ?>:</strong> <?= number_format(((int) $bytes) / 1024 / 1024, 2); ?> MB</div></div>
                            <?php endforeach; ?>
                        </div>
                        <h3 class="h6 fw-bold mb-2">Recent Application Logs <?= ! empty($maintenanceLogs['file']) ? '(' . esc($maintenanceLogs['file']) . ')' : ''; ?></h3>
                        <pre class="bg-light border rounded p-2 small mb-0" style="max-height:220px;overflow:auto;"><?= esc(implode("\n", $maintenanceLogs['lines'] ?? ['No log entries found.'])); ?></pre>
                    </div>
                </div>
            </div>
        </div>
    </section>
    <section class="tab-pane fade" id="freepbx-integration-panel" role="tabpanel" aria-labelledby="freepbx-integration-tab" tabindex="0">
        <?= $this->include('admin/system_preferences/tabs/freepbx_integration'); ?>
    </section>
    <section class="tab-pane fade" id="ui-theme-panel" role="tabpanel" aria-labelledby="ui-theme-tab" tabindex="0">
        <?= $this->include('admin/system_preferences/tabs/ui_theme'); ?>
    </section>
</div>
<?= $this->include('admin/system_preferences/tabs/freepbx_modals'); ?>

<div class="modal fade" id="officeModal" tabindex="-1" aria-labelledby="officeModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content">
        <form action="<?= base_url('system-preferences/offices/create'); ?>" method="post" id="officeForm">
            <?= csrf_field(); ?>
            <div class="modal-header"><h2 class="modal-title fs-5" id="officeModalTitle">Add department</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <div class="modal-body">
                <input type="hidden" name="officeID" id="officeID">
                <div class="row g-3">
                    <div class="col-md-6"><label for="officeName" class="form-label">Department / Office name</label><input class="form-control" type="text" id="officeName" name="officeName" maxlength="150" required></div>
                    <div class="col-md-3"><label for="departmentCode" class="form-label">Department code</label><input class="form-control" type="text" id="departmentCode" name="departmentCode" maxlength="30" placeholder="DEPT-MO"></div>
                    <div class="col-md-3"><label for="departmentAbbreviation" class="form-label">Abbreviation</label><input class="form-control" type="text" id="departmentAbbreviation" name="departmentAbbreviation" maxlength="20" placeholder="MO"></div>
                    <div class="col-md-4"><label for="officeClassification" class="form-label">Classification</label><select class="form-select" id="officeClassification" name="officeClassification"><option value="">Select</option><optgroup label="Department classifications"><option value="Executive">Executive</option><option value="Legislative">Legislative</option><option value="Administrative">Administrative</option><option value="Finance">Finance</option><option value="Technical">Technical</option><option value="Regulatory">Regulatory</option><option value="Social Services">Social Services</option><option value="Economic">Economic</option><option value="Operations">Operations</option></optgroup><optgroup label="Office types"><option value="External">External</option><option value="National Attached Agencies">National Attached Agencies</option><option value="Others">Others</option></optgroup></select></div>
                    <div class="col-md-4"><label for="parentOfficeId" class="form-label">Parent office</label><select class="form-select" id="parentOfficeId" name="parentOfficeId"><option value="">None</option><?php foreach ($Offices as $optOffice) : ?><option value="<?= (int) $optOffice['id']; ?>"><?= esc($optOffice['office_name']); ?></option><?php endforeach; ?></select></div>
                    <div class="col-md-4"><label for="responsibilityCenterCode" class="form-label">Responsibility Center Code</label><input class="form-control" type="text" id="responsibilityCenterCode" name="responsibilityCenterCode" maxlength="50"></div>
                    <div class="col-md-6">
                        <label for="departmentHead" class="form-label">Department Head</label>
                        <select class="form-select" id="departmentHead" name="departmentHead">
                            <option value="">Select department head</option>
                            <?php foreach (($HrEmployees ?? []) as $employee) : ?>
                                <?php
                                $empNumber = (string) ($employee['empNumber'] ?? '');
                                $empLabel = trim(($employee['surname'] ?? '') . ', ' . ($employee['firstname'] ?? '') . ' ' . ($employee['middleInitial'] ?? '') . ' ' . ($employee['nameExtension'] ?? ''));
                                $empLabel = (string) preg_replace('/\s+/', ' ', trim($empLabel, " \t\n\r\0\x0B,"));
                                if (! empty($employee['positionDesc'])) { $empLabel .= ' — ' . $employee['positionDesc']; }
                                ?>
                                <option value="<?= esc($empNumber, 'attr'); ?>"><?= esc($empLabel); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-3"><label for="contactNumber" class="form-label">Contact number</label><input class="form-control" type="text" id="contactNumber" name="contactNumber" maxlength="50"></div>
                    <div class="col-md-3"><label for="emailAddress" class="form-label">Email address</label><input class="form-control" type="email" id="emailAddress" name="emailAddress" maxlength="150"></div>
                    <div class="col-md-4"><label for="physicalLocation" class="form-label">Physical location</label><input class="form-control" type="text" id="physicalLocation" name="physicalLocation" maxlength="180"></div>
                    <div class="col-md-3"><label for="txnNumberPrefix" class="form-label">TXN number prefix</label><input class="form-control" type="text" id="txnNumberPrefix" name="txnNumberPrefix" maxlength="30" placeholder="TXN-YYYY-DEPT-"></div>
                    <div class="col-md-3"><label for="docNumberPrefix" class="form-label">DOC number prefix</label><input class="form-control" type="text" id="docNumberPrefix" name="docNumberPrefix" maxlength="30" placeholder="DOC-YYYY-DEPT-"></div>
                    <div class="col-md-2"><label for="officeStatus" class="form-label">Status</label><select class="form-select" id="officeStatus" name="officeStatus" required><option value="active">Active</option><option value="inactive">Inactive</option></select></div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary" id="officeSubmit">Create department</button></div>
        </form>
    </div></div>
</div>

<div class="modal fade" id="officeDetailsModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered"><div class="modal-content">
        <div class="modal-header"><h2 class="modal-title fs-5" id="officeDetailsTitle">Manage Department</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div>
        <div class="modal-body">
            <h3 class="h6 fw-bold">Department Services</h3>
            <form action="<?= base_url('system-preferences/offices/services/save'); ?>" method="post" class="row g-2 mb-3">
                <?= csrf_field(); ?>
                <input type="hidden" name="office_id" id="serviceOfficeId">
                <div class="col-md-5"><input class="form-control form-control-sm" type="text" name="service_name" placeholder="Service name" required></div>
                <div class="col-md-3"><input class="form-control form-control-sm" type="text" name="service_code" placeholder="Code"></div>
                <div class="col-md-2"><input class="form-control form-control-sm" type="number" name="default_sla_days" min="1" value="5" placeholder="SLA days" required></div>
                <div class="col-md-2"><button type="submit" class="btn btn-primary btn-sm w-100">Add</button></div>
            </form>
            <ul class="list-group list-group-flush mb-4" id="officeServicesList"></ul>
            <h3 class="h6 fw-bold">Assign Employees to Department</h3>
            <form action="<?= base_url('system-preferences/offices/assign-users'); ?>" method="post" class="row g-2">
                <?= csrf_field(); ?>
                <input type="hidden" name="office_id" id="assignUsersOfficeId">
                <div class="col-md-9">
                    <select class="form-select form-select-sm" name="user_ids[]" id="assignUsersSelect" multiple size="4">
                        <?php foreach (($AllUsers ?? []) as $u) : ?>
                            <option value="<?= (int) $u['id']; ?>"><?= esc($u['fullname'] . ' (' . $u['username'] . ')'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-3 d-flex align-items-end"><button type="submit" class="btn btn-outline-primary btn-sm w-100">Assign selected</button></div>
            </form>
        </div>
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
    if (window.location.hash) {
        const targetTab = document.querySelector('#systemPreferencesTabs button[data-bs-target="' + window.location.hash + '"]');
        if (targetTab && window.bootstrap && window.bootstrap.Tab) {
            window.bootstrap.Tab.getOrCreateInstance(targetTab).show();
        }
    }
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
        $('#officeModalTitle').text('Edit department');
        $('#officeSubmit').text('Save changes');
        $('#officeID').val(office.id);
        $('#officeName').val(office.name);
        $('#departmentCode').val($button.attr('data-code') || '');
        $('#departmentAbbreviation').val($button.attr('data-abbr') || '');
        $('#parentOfficeId').val($button.attr('data-parent-id') || '');
        $('#officeClassification').val($button.attr('data-classification') || '');
        $('#contactNumber').val($button.attr('data-contact') || '');
        $('#emailAddress').val($button.attr('data-email') || '');
        $('#physicalLocation').val($button.attr('data-location') || '');
        $('#txnNumberPrefix').val($button.attr('data-txn-prefix') || '');
        $('#docNumberPrefix').val($button.attr('data-doc-prefix') || '');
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
    if (window.location.hash === '#maintenance') bootstrap.Tab.getOrCreateInstance(document.querySelector('#maintenance-tab')).show();
    if (window.location.hash === '#freepbx-integration') {
        const fpbxTab = document.querySelector('#freepbx-integration-tab');
        if (fpbxTab) (bootstrap.Tab.getInstance(fpbxTab) || new bootstrap.Tab(fpbxTab)).show();
    }

    const pbxCsrfName = <?= json_encode(csrf_token()); ?>;
    const pbxCsrfCookie = <?= json_encode(config(\Config\Security::class)->cookieName); ?>;
    const pbxCsrfHeader = <?= json_encode(csrf_header()); ?>;
    let pbxCsrfHash = <?= json_encode(csrf_hash()); ?>;

    function getLiveCsrfToken() {
        const prefix = pbxCsrfCookie + '=';
        const hit = document.cookie.split('; ').find(row => row.startsWith(prefix));
        if (hit) {
            pbxCsrfHash = decodeURIComponent(hit.slice(prefix.length));
        }
        return pbxCsrfHash;
    }

    function syncCsrfInputs(freshToken) {
        if (freshToken) {
            pbxCsrfHash = freshToken;
        }
        const fresh = getLiveCsrfToken();
        document.querySelectorAll('input[name="' + pbxCsrfName + '"]').forEach(el => {
            el.value = fresh;
        });
    }

    function pbxPost(url, dataObj) {
        const body = new URLSearchParams();
        body.append(pbxCsrfName, getLiveCsrfToken());
        Object.keys(dataObj || {}).forEach(k => body.append(k, dataObj[k]));
        return fetch(url, {
            method: 'POST',
            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Content-Type': 'application/x-www-form-urlencoded' },
            body: body.toString()
        }).then(r => {
            syncCsrfInputs(r.headers.get(pbxCsrfHeader));
            return r.json().then(data => {
                if (data && data.csrf_hash) {
                    syncCsrfInputs(data.csrf_hash);
                }
                return data;
            });
        });
    }

    $('#btnPbxTestConnection').on('click', function () {
        const btn = $(this);
        $('#pbxTestSpinner').removeClass('d-none');
        btn.prop('disabled', true);
        pbxPost('<?= base_url('admin/pbx/settings/test-connection'); ?>', {})
            .then(res => {
                const details = [
                    !res.oauth.ok && res.oauth.message ? `OAuth2: ${res.oauth.message}` : null,
                    !res.graphql.ok && res.graphql.message ? `GraphQL: ${res.graphql.message}` : null,
                    !res.ami.ok && res.ami.message ? `AMI: ${res.ami.message}` : null,
                ].filter(Boolean);
                const msg = `OAuth2: ${res.oauth.ok ? 'OK' : 'FAIL'} (${res.oauth.latency_ms}ms) | `
                    + `GraphQL: ${res.graphql.ok ? 'OK' : 'FAIL'} (${res.graphql.latency_ms}ms) | `
                    + `AMI 5038: ${res.ami.ok ? 'OK' : 'FAIL'} (${res.ami.latency_ms}ms)`
                    + (details.length ? ` — ${details.join(' | ')}` : '');
                $('#pbxTestReadout').text(msg);
                $('#pbxStatusBadge')
                    .removeClass('bg-success bg-secondary bg-danger')
                    .addClass(res.success ? 'bg-success' : 'bg-danger')
                    .text(res.success ? 'Connected' : 'Auth / Socket Error');
            })
            .catch(() => $('#pbxTestReadout').text('Test Connection request failed.'))
            .finally(() => {
                $('#pbxTestSpinner').addClass('d-none');
                btn.prop('disabled', false);
            });
    });

    $('#btnRegenWebhookSecret').on('click', function () {
        if (!confirm('Regenerate webhook HMAC secret? Update FreePBX with the new secret.')) return;
        pbxPost('<?= base_url('admin/pbx/settings/regenerate-webhook-secret'); ?>', {})
            .then(res => {
                if (res.secret) $('#pbxWebhookSecretInput').val(res.secret);
                alert(res.message || 'Secret regenerated.');
            });
    });

    $('#btnCopyWebhookUrl').on('click', function () {
        const el = document.getElementById('pbxWebhookUrl');
        if (el) {
            navigator.clipboard?.writeText(el.value);
            alert('Webhook URL copied.');
        }
    });

    $('#btnPbxSyncDirectory').on('click', function () {
        pbxPost('<?= base_url('admin/pbx/settings/sync-directory'); ?>', {})
            .then(res => {
                const extCount = (res.extensions || []).length;
                const rgCount = (res.ring_groups || []).length;
                const qCount = (res.queues || []).length;
                $('#pbxDirectorySummary').text(`Synced FreePBX Directory: ${extCount} extensions, ${rgCount} ring groups, ${qCount} queues.`);
            });
    });

    $('#btnTriggerCdrSync').on('click', function () {
        pbxPost('<?= base_url('admin/pbx/settings/sync-cdrs'); ?>', {})
            .then(res => alert(res.message || 'CDR Sync completed.'));
    });

    $(document).on('click', '.btn-edit-pbx-mapping', function () {
        const raw = this.getAttribute('data-mapping');
        const m = raw ? JSON.parse(raw) : {};
        $('#pbxMapId').val(m.id || '');
        $('#pbxMapOfficeCode').val(m.office_code || '');
        $('#pbxMapOfficeName').val(m.office_name || '');
        $('#pbxMapDestType').val(m.destination_type || 'extension');
        $('#pbxMapDestNum').val(m.pbx_destination_number || '');
        $('#pbxMapDid').val(m.inbound_did || '');
        $('#pbxMapFailover').val(m.failover_number || '');
        $('#pbxMapAutoTicket').prop('checked', Number(m.auto_create_ticket) === 1);
        $('#pbxMapActive').prop('checked', Number(m.is_active) === 1);
        const modalEl = document.getElementById('pbxMappingModal');
        (bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl)).show();
    });

    $(document).on('click', '.btn-edit-pbx-ext', function () {
        const raw = this.getAttribute('data-ext');
        const e = raw ? JSON.parse(raw) : {};
        $('#pbxExtUserId').val(e.user_id || '');
        $('#pbxExtNumber').val(e.pbx_extension || '');
        $('#pbxExtOffice').val(e.office_code || '');
        $('#pbxExtCidLabel').val(e.caller_id_label || '');
        $('#pbxExtScreenpop').prop('checked', Number(e.enable_screenpop) === 1);
        $('#pbxExtClickCall').prop('checked', Number(e.enable_click_to_call) === 1);
        $('#pbxExtPrimary').prop('checked', Number(e.is_primary_desk) === 1);
        const modalEl = document.getElementById('pbxExtensionModal');
        (bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl)).show();
    });

    $(document).on('click', '.btn-edit-pbx-tts', function () {
        const raw = this.getAttribute('data-tts');
        const t = raw ? JSON.parse(raw) : {};
        $('#pbxTtsId').val(t.id || '');
        $('#pbxTtsTitle').val(t.title || '');
        $('#pbxTtsSlug').val(t.prompt_slug || '');
        $('#pbxTtsOffice').val(t.office_code || '');
        $('#pbxTtsCat').val(t.prompt_category || 'outbound_notice');
        $('#pbxTtsLang').val(t.language_code || 'fil-PH');
        $('#pbxTtsVoice').val(t.voice_id || '');
        $('#pbxTtsRate').val(t.speaking_rate || '0.95');
        $('#pbxTtsScript').val(t.raw_script || '');
        $('#pbxSsmlPreview').text(t.compiled_ssml || '');
        const modalEl = document.getElementById('pbxTtsModal');
        (bootstrap.Modal.getInstance(modalEl) || new bootstrap.Modal(modalEl)).show();
    });

    $('#btnPreviewSsml').on('click', function () {
        pbxPost('<?= base_url('admin/pbx/tts/preview-ssml'); ?>', {
            raw_script: $('#pbxTtsScript').val(),
            speaking_rate: $('#pbxTtsRate').val()
        }).then(res => {
            if (res.ssml) $('#pbxSsmlPreview').text(res.ssml);
        });
    });

    $(document).on('click', '.btn-synth-tts', function () {
        const id = $(this).data('id');
        pbxPost('<?= base_url('admin/pbx/tts'); ?>/' + id + '/synthesize', {})
            .then(res => { alert(res.message || 'Done'); location.reload(); });
    });

    $(document).on('click', '.btn-deploy-tts', function () {
        const id = $(this).data('id');
        pbxPost('<?= base_url('admin/pbx/tts'); ?>/' + id + '/deploy', {})
            .then(res => { alert(res.message || 'Done'); location.reload(); });
    });

    $('#btnTestPbxSftp').on('click', function () {
        const btn = $(this);
        $('#pbxSftpSpinner').removeClass('d-none');
        btn.prop('disabled', true);
        pbxPost('<?= base_url('admin/pbx/tts/test-sftp'); ?>', {})
            .then(res => {
                $('#pbxSftpReadout')
                    .removeClass('text-muted text-success text-danger')
                    .addClass(res.success ? 'text-success' : 'text-danger')
                    .text((res.success ? 'SFTP OK' : 'SFTP Error') + ` (${res.latency_ms || 0}ms): ` + (res.message || ''));
            })
            .catch(() => $('#pbxSftpReadout').removeClass('text-muted text-success').addClass('text-danger').text('Test SFTP request failed.'))
            .finally(() => {
                $('#pbxSftpSpinner').addClass('d-none');
                btn.prop('disabled', false);
            });
    });
    $('.view-office-details').on('click', function () {
        const id = $(this).data('id');
        const name = $(this).data('name');
        $('#officeDetailsTitle').text('Manage: ' + name);
        $('#serviceOfficeId').val(id);
        $('#assignUsersOfficeId').val(id);
        $('#officeServicesList').html('<li class="list-group-item text-muted small">Loading...</li>');
        $.getJSON('<?= base_url('system-preferences/offices'); ?>/' + id + '/details', function (res) {
            const list = $('#officeServicesList').empty();
            if (!res.services || res.services.length === 0) {
                list.append('<li class="list-group-item text-muted small">No department services configured yet.</li>');
            } else {
                res.services.forEach(function (svc) {
                    list.append('<li class="list-group-item d-flex justify-content-between align-items-center small"><span><strong>' + $('<span>').text(svc.service_name).html() + '</strong> (' + svc.default_sla_days + 'd SLA)</span></li>');
                });
            }
            const assignedIds = (res.users || []).map(function (u) { return String(u.id); });
            $('#assignUsersSelect option').each(function () { $(this).prop('selected', assignedIds.includes(this.value)); });
            bootstrap.Modal.getOrCreateInstance(document.getElementById('officeDetailsModal')).show();
        });
    });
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
    $('#applicationLogo').on('change', function () {
        const file = this.files && this.files[0] ? this.files[0] : null;
        if (!file) return;
        const reader = new FileReader();
        reader.onload = function (ev) {
            if (ev.target && typeof ev.target.result === 'string') {
                $('#applicationLogoPreviewImg').attr('src', ev.target.result);
                $('#applicationLogoPreviewWrap').removeClass('d-none');
            }
        };
        reader.readAsDataURL(file);
    });
});
</script>
<?= $this->endSection(); ?>
