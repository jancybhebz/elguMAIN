<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<?php
$activeTab = (string) ($activeTab ?? 'general');
$settings  = is_array($settings ?? null) ? $settings : [];

$permissionGroups = [
    'Registry & Households' => static fn (string $code): bool => str_starts_with($code, 'cims.dashboard.') || str_starts_with($code, 'cims.citizens.') || str_starts_with($code, 'cims.households.'),
    'Classifications & Governance' => static fn (string $code): bool => str_starts_with($code, 'cims.classifications.') || str_starts_with($code, 'cims.permissions.') || str_starts_with($code, 'cims.audit.'),
    'Identity, Verification & Documents' => static fn (string $code): bool => str_starts_with($code, 'cims.verification.') || str_starts_with($code, 'cims.documents.') || str_starts_with($code, 'cims.identification.') || str_starts_with($code, 'cims.identity.') || str_starts_with($code, 'cims.relationships.'),
    'Citizen Services & Portal' => static fn (string $code): bool => str_starts_with($code, 'cims.certificates.') || str_starts_with($code, 'cims.appointments.') || str_starts_with($code, 'cims.qr.') || str_starts_with($code, 'cims.portal.') || str_starts_with($code, 'cims.notifications.'),
    'Data Tools, CBMS & GIS' => static fn (string $code): bool => str_starts_with($code, 'cims.imports.') || str_starts_with($code, 'cims.exports.') || str_starts_with($code, 'cims.cbms.') || str_starts_with($code, 'cims.gis.') || str_starts_with($code, 'cims.reports.'),
];

$groupedPermissions = array_fill_keys(array_keys($permissionGroups), []);
$groupedPermissions['Other'] = [];
foreach ($permissions as $perm) {
    $code    = (string) ($perm['permission_code'] ?? '');
    $matched = false;
    foreach ($permissionGroups as $groupLabel => $matcher) {
        if ($matcher($code)) {
            $groupedPermissions[$groupLabel][] = $perm;
            $matched = true;
            break;
        }
    }
    if (! $matched) {
        $groupedPermissions['Other'][] = $perm;
    }
}
$groupedPermissions = array_filter($groupedPermissions, static fn (array $items): bool => $items !== []);
?>

<style>
.cims-pref-groups {
    display: flex;
    flex-wrap: wrap;
    gap: 1rem;
    margin-bottom: 1.25rem;
}
.cims-pref-group {
    background: #fff;
    border: 1px solid var(--bs-border-color, #e2e8f0);
    border-radius: 0.75rem;
    padding: 0.5rem 0.75rem 0.65rem;
    flex: 1 1 auto;
}
.cims-pref-group__label {
    font-size: 0.7rem;
    font-weight: 700;
    letter-spacing: 0.06em;
    text-transform: uppercase;
    color: var(--bs-secondary-color, #64748b);
    margin-bottom: 0.4rem;
    padding-left: 0.25rem;
}
.cims-pref-group .nav-pills {
    gap: 0.35rem;
}
.cims-pref-group .nav-pills .nav-link {
    display: inline-flex;
    align-items: center;
    gap: 0.4rem;
    font-size: 0.875rem;
    font-weight: 500;
    padding: 0.42rem 0.75rem;
    border-radius: 0.5rem;
    color: var(--bs-body-color, #334155);
}
.cims-pref-group .nav-pills .nav-link.active {
    background-color: var(--bs-primary, #0d6efd);
    color: #fff;
}
.cims-pref-group .nav-pills .nav-link.active .badge {
    background-color: rgba(255, 255, 255, 0.22) !important;
    color: #fff !important;
}
</style>

<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">CIMS &middot; Administration &amp; Configuration</div>
            <h1 class="app-header__title">CIMS Preferences</h1>
            <p class="app-header__subtitle">Manage registry settings, ID card customizations, reference catalogs, role permissions, and audit history.</p>
        </div>
        <div class="app-header__actions">
            <?php if (! empty($isAdmin)): ?>
                <a class="btn btn-outline-primary" href="<?= base_url('template-designer'); ?>">
                    <i data-feather="layout" aria-hidden="true"></i><span>Template Designer</span>
                </a>
            <?php endif; ?>
            <a class="btn btn-outline-secondary" href="<?= base_url('cims/dashboard'); ?>">
                <i data-feather="grid" aria-hidden="true"></i><span>Dashboard</span>
            </a>
        </div>
    </header>

    <div class="cims-pref-groups" role="tablist" aria-label="CIMS Preferences sections">
        <?php if ($canManageSettings): ?>
            <div class="cims-pref-group">
                <div class="cims-pref-group__label">Configuration</div>
                <ul class="nav nav-pills">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link <?= $activeTab === 'general' ? 'active' : ''; ?>" id="tab-btn-general" data-bs-toggle="tab" data-bs-target="#tab-general" data-cims-tab="general" type="button" role="tab" aria-controls="tab-general" aria-selected="<?= $activeTab === 'general' ? 'true' : 'false'; ?>">
                            <i data-feather="sliders" aria-hidden="true"></i>
                            <span>General &amp; ID Card</span>
                        </button>
                    </li>
                </ul>
            </div>
        <?php endif; ?>

        <?php if ($canViewClassifications || $canManageCertificates || $canManageAppointments): ?>
            <div class="cims-pref-group">
                <div class="cims-pref-group__label">Catalogs &amp; Item CRUDs</div>
                <ul class="nav nav-pills">
                    <?php if ($canViewClassifications): ?>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link <?= $activeTab === 'classifications' ? 'active' : ''; ?>" id="tab-btn-classifications" data-bs-toggle="tab" data-bs-target="#tab-classifications" data-cims-tab="classifications" type="button" role="tab" aria-controls="tab-classifications" aria-selected="<?= $activeTab === 'classifications' ? 'true' : 'false'; ?>">
                                <i data-feather="tag" aria-hidden="true"></i>
                                <span>Classifications</span>
                                <span class="badge text-bg-light border"><?= count($classifications); ?></span>
                            </button>
                        </li>
                    <?php endif; ?>
                    <?php if ($canManageCertificates): ?>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link <?= $activeTab === 'certificates' ? 'active' : ''; ?>" id="tab-btn-certificates" data-bs-toggle="tab" data-bs-target="#tab-certificates" data-cims-tab="certificates" type="button" role="tab" aria-controls="tab-certificates" aria-selected="<?= $activeTab === 'certificates' ? 'true' : 'false'; ?>">
                                <i data-feather="award" aria-hidden="true"></i>
                                <span>Certificate Types</span>
                                <span class="badge text-bg-light border"><?= count($certificateTypes); ?></span>
                            </button>
                        </li>
                    <?php endif; ?>
                    <?php if ($canManageAppointments): ?>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link <?= $activeTab === 'appointments' ? 'active' : ''; ?>" id="tab-btn-appointments" data-bs-toggle="tab" data-bs-target="#tab-appointments" data-cims-tab="appointments" type="button" role="tab" aria-controls="tab-appointments" aria-selected="<?= $activeTab === 'appointments' ? 'true' : 'false'; ?>">
                                <i data-feather="calendar" aria-hidden="true"></i>
                                <span>Appointment Services</span>
                                <span class="badge text-bg-light border"><?= count($appointmentServices); ?></span>
                            </button>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        <?php endif; ?>

        <?php if ($canManagePermissions || $canViewAudit): ?>
            <div class="cims-pref-group">
                <div class="cims-pref-group__label">Governance &amp; Security</div>
                <ul class="nav nav-pills">
                    <?php if ($canManagePermissions): ?>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link <?= $activeTab === 'permissions' ? 'active' : ''; ?>" id="tab-btn-permissions" data-bs-toggle="tab" data-bs-target="#tab-permissions" data-cims-tab="permissions" type="button" role="tab" aria-controls="tab-permissions" aria-selected="<?= $activeTab === 'permissions' ? 'true' : 'false'; ?>">
                                <i data-feather="shield" aria-hidden="true"></i>
                                <span>Role Permissions</span>
                            </button>
                        </li>
                    <?php endif; ?>
                    <?php if ($canViewAudit): ?>
                        <li class="nav-item" role="presentation">
                            <button class="nav-link <?= $activeTab === 'audit' ? 'active' : ''; ?>" id="tab-btn-audit" data-bs-toggle="tab" data-bs-target="#tab-audit" data-cims-tab="audit" type="button" role="tab" aria-controls="tab-audit" aria-selected="<?= $activeTab === 'audit' ? 'true' : 'false'; ?>">
                                <i data-feather="activity" aria-hidden="true"></i>
                                <span>Audit Log</span>
                            </button>
                        </li>
                    <?php endif; ?>
                </ul>
            </div>
        <?php endif; ?>
    </div>

    <div class="tab-content">
        <?php if ($canManageSettings): ?>
            <section class="tab-pane fade <?= $activeTab === 'general' ? 'show active' : ''; ?>" id="tab-general" role="tabpanel" aria-labelledby="tab-btn-general">
                <div class="row g-4">
                    <div class="col-12 col-xl-8">
                        <form method="post" action="<?= base_url('cims/preferences/settings'); ?>" class="app-card">
                            <?= csrf_field(); ?>
                            <div class="app-card__header">
                                <h2 class="app-card__title">Registry &amp; Citizen ID Card Settings</h2>
                            </div>
                            <div class="app-card__body">
                                <div class="row g-3">
                                    <div class="col-12">
                                        <label class="form-label" for="id_card_authority">Issuing LGU / Authority Name</label>
                                        <input class="form-control" id="id_card_authority" name="id_card_authority" maxlength="150" value="<?= esc((string) ($settings['id_card_authority'] ?? 'Municipal Government of Paete'), 'attr'); ?>" required>
                                        <div class="form-text">Displayed on Citizen ID cards and verification headers.</div>
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label" for="id_card_notice">Citizen ID Card Legal Notice</label>
                                        <textarea class="form-control" id="id_card_notice" name="id_card_notice" rows="2" maxlength="500" required><?= esc((string) ($settings['id_card_notice'] ?? '')); ?></textarea>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label" for="qr_default_valid_days">Default QR Validity (Days)</label>
                                        <input class="form-control" type="number" id="qr_default_valid_days" name="qr_default_valid_days" min="1" max="3650" value="<?= esc((string) ($settings['qr_default_valid_days'] ?? '365'), 'attr'); ?>" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label" for="max_document_upload_mb">Max Document Upload (MB)</label>
                                        <input class="form-control" type="number" id="max_document_upload_mb" name="max_document_upload_mb" min="1" max="50" value="<?= esc((string) ($settings['max_document_upload_mb'] ?? '10'), 'attr'); ?>" required>
                                    </div>
                                    <div class="col-md-4">
                                        <label class="form-label" for="audit_log_limit">Audit Log Row Limit</label>
                                        <input class="form-control" type="number" id="audit_log_limit" name="audit_log_limit" min="50" max="1000" value="<?= esc((string) ($settings['audit_log_limit'] ?? '250'), 'attr'); ?>" required>
                                    </div>
                                    <div class="col-12">
                                        <div class="form-check form-switch">
                                            <input class="form-check-input" type="checkbox" id="portal_self_service_enabled" name="portal_self_service_enabled" value="1" <?= (($settings['portal_self_service_enabled'] ?? '1') === '1') ? 'checked' : ''; ?>>
                                            <label class="form-check-label" for="portal_self_service_enabled">
                                                Enable Citizen Portal self-service requests (profile updates, certificates, appointments)
                                            </label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="card-footer bg-transparent d-flex justify-content-end gap-2 p-3 border-top">
                                <button class="btn btn-primary" type="submit">
                                    <i data-feather="save" aria-hidden="true"></i><span>Save General Settings</span>
                                </button>
                            </div>
                        </form>
                    </div>
                    <div class="col-12 col-xl-4">
                        <section class="app-card h-100">
                            <div class="app-card__header">
                                <h2 class="app-card__title">Quick Links &amp; Templates</h2>
                            </div>
                            <div class="app-card__body d-flex flex-column gap-3">
                                <div class="p-3 border rounded bg-light-subtle">
                                    <div class="fw-semibold mb-1">Citizen ID Card Layout</div>
                                    <p class="text-secondary small mb-2">Customize the CR80 HTML/CSS layout for <code>cims.citizen-id</code> and certificate templates.</p>
                                    <?php if (! empty($isAdmin)): ?>
                                        <a class="btn btn-sm btn-outline-primary" href="<?= base_url('template-designer'); ?>">
                                            <i data-feather="layout" aria-hidden="true"></i><span>Open Template Designer</span>
                                        </a>
                                    <?php else: ?>
                                        <span class="badge text-bg-light border">Administrator access required</span>
                                    <?php endif; ?>
                                </div>
                                <div class="p-3 border rounded bg-light-subtle">
                                    <div class="fw-semibold mb-1">Barangay Reference List</div>
                                    <p class="text-secondary small mb-2">CIMS shares municipal barangays with System Preferences.</p>
                                    <?php if (! empty($isAdmin)): ?>
                                        <a class="btn btn-sm btn-outline-secondary" href="<?= base_url('system-preferences#barangays-panel'); ?>">
                                            <i data-feather="map-pin" aria-hidden="true"></i><span>Manage Barangays</span>
                                        </a>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </section>
                    </div>
                </div>
            </section>
        <?php endif; ?>

        <?php if ($canViewClassifications): ?>
            <section class="tab-pane fade <?= $activeTab === 'classifications' ? 'show active' : ''; ?>" id="tab-classifications" role="tabpanel" aria-labelledby="tab-btn-classifications">
                <div class="row g-4">
                    <div class="col-12 col-xl-5">
                        <section class="app-card h-100">
                            <div class="app-card__header">
                                <h2 class="app-card__title">Classification Groups</h2>
                                <?php if ($canManageClassifications): ?>
                                    <button class="btn btn-sm btn-outline-primary" type="button" id="addClassificationGroupBtn" data-bs-toggle="modal" data-bs-target="#classificationGroupModal">
                                        <i data-feather="plus" aria-hidden="true"></i><span>Add group</span>
                                    </button>
                                <?php endif; ?>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle">
                                    <thead>
                                        <tr>
                                            <th>Group</th>
                                            <th>Code</th>
                                            <th>Multi</th>
                                            <th>Status</th>
                                            <?php if ($canManageClassifications): ?>
                                                <th class="text-end actions-column">Actions</th>
                                            <?php endif; ?>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($classificationGroups as $group): ?>
                                            <tr>
                                                <td class="fw-semibold"><?= esc($group['name']); ?></td>
                                                <td><code><?= esc($group['code']); ?></code></td>
                                                <td><?= ! empty($group['is_multiple']) ? 'Yes' : 'Single'; ?></td>
                                                <td>
                                                    <span class="badge <?= ! empty($group['active']) ? 'text-bg-success' : 'text-bg-secondary'; ?>">
                                                        <?= ! empty($group['active']) ? 'Active' : 'Inactive'; ?>
                                                    </span>
                                                </td>
                                                <?php if ($canManageClassifications): ?>
                                                    <td class="text-end">
                                                        <div class="app-table-actions">
                                                            <button type="button" class="btn btn-sm btn-outline-primary edit-classification-group"
                                                                data-bs-toggle="modal" data-bs-target="#classificationGroupModal"
                                                                data-id="<?= (int) $group['id']; ?>"
                                                                data-code="<?= esc($group['code'], 'attr'); ?>"
                                                                data-name="<?= esc($group['name'], 'attr'); ?>"
                                                                data-multiple="<?= ! empty($group['is_multiple']) ? '1' : '0'; ?>">
                                                                Edit
                                                            </button>
                                                            <form method="post" action="<?= base_url('cims/preferences/classification-groups/' . (int) $group['id'] . '/toggle'); ?>" class="d-inline">
                                                                <?= csrf_field(); ?>
                                                                <button type="submit" class="btn btn-sm btn-outline-secondary">
                                                                    <?= ! empty($group['active']) ? 'Deactivate' : 'Activate'; ?>
                                                                </button>
                                                            </form>
                                                        </div>
                                                    </td>
                                                <?php endif; ?>
                                            </tr>
                                        <?php endforeach; ?>
                                        <?php if ($classificationGroups === []): ?>
                                            <tr><td colspan="<?= $canManageClassifications ? 5 : 4; ?>" class="text-secondary">No classification groups configured.</td></tr>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    </div>

                    <div class="col-12 col-xl-7">
                        <section class="app-card h-100">
                            <div class="app-card__header">
                                <h2 class="app-card__title">Classifications</h2>
                                <?php if ($canManageClassifications): ?>
                                    <button class="btn btn-sm btn-primary" type="button" id="addClassificationBtn" data-bs-toggle="modal" data-bs-target="#classificationModal">
                                        <i data-feather="plus" aria-hidden="true"></i><span>Add classification</span>
                                    </button>
                                <?php endif; ?>
                            </div>
                            <div class="table-responsive">
                                <table class="table table-hover align-middle data-table" id="cimsClassificationsTable" width="100%">
                                    <thead>
                                        <tr>
                                            <th>Group</th>
                                            <th>Classification</th>
                                            <th>Code</th>
                                            <th>Status</th>
                                            <?php if ($canManageClassifications): ?>
                                                <th class="text-end actions-column">Actions</th>
                                            <?php endif; ?>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($classifications as $item): ?>
                                            <tr>
                                                <td><?= esc($item['group_name']); ?></td>
                                                <td class="fw-semibold"><?= esc($item['name']); ?></td>
                                                <td><code><?= esc($item['code'] ?? ''); ?></code></td>
                                                <td>
                                                    <span class="badge <?= ! empty($item['active']) ? 'text-bg-success' : 'text-bg-secondary'; ?>">
                                                        <?= ! empty($item['active']) ? 'Active' : 'Inactive'; ?>
                                                    </span>
                                                </td>
                                                <?php if ($canManageClassifications): ?>
                                                    <td class="text-end">
                                                        <div class="app-table-actions">
                                                            <button type="button" class="btn btn-sm btn-outline-primary edit-classification"
                                                                data-bs-toggle="modal" data-bs-target="#classificationModal"
                                                                data-id="<?= (int) $item['id']; ?>"
                                                                data-group-id="<?= (int) $item['group_id']; ?>"
                                                                data-code="<?= esc($item['code'] ?? '', 'attr'); ?>"
                                                                data-name="<?= esc($item['name'], 'attr'); ?>">
                                                                Edit
                                                            </button>
                                                            <form method="post" action="<?= base_url('cims/preferences/classifications/' . (int) $item['id'] . '/toggle'); ?>" class="d-inline">
                                                                <?= csrf_field(); ?>
                                                                <button type="submit" class="btn btn-sm btn-outline-secondary">
                                                                    <?= ! empty($item['active']) ? 'Deactivate' : 'Activate'; ?>
                                                                </button>
                                                            </form>
                                                        </div>
                                                    </td>
                                                <?php endif; ?>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    </div>
                </div>
            </section>
        <?php endif; ?>

        <?php if ($canManageCertificates): ?>
            <section class="tab-pane fade <?= $activeTab === 'certificates' ? 'show active' : ''; ?>" id="tab-certificates" role="tabpanel" aria-labelledby="tab-btn-certificates">
                <section class="app-card">
                    <div class="app-card__header">
                        <h2 class="app-card__title">Certificate Types Catalog</h2>
                        <div class="d-flex gap-2">
                            <a class="btn btn-sm btn-outline-secondary" href="<?= base_url('cims/certificates'); ?>">
                                <i data-feather="external-link" aria-hidden="true"></i><span>Requests Queue</span>
                            </a>
                            <button class="btn btn-sm btn-primary" type="button" id="addCertificateTypeBtn" data-bs-toggle="modal" data-bs-target="#certificateTypeModal">
                                <i data-feather="plus" aria-hidden="true"></i><span>Add certificate type</span>
                            </button>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle data-table" id="cimsCertificateTypesTable" width="100%">
                            <thead>
                                <tr>
                                    <th>Title &amp; Code</th>
                                    <th>Issuing Office</th>
                                    <th>Validity</th>
                                    <th>Version</th>
                                    <th>Status</th>
                                    <th class="text-end actions-column">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($certificateTypes as $type): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-semibold"><?= esc($type['title']); ?></div>
                                            <code><?= esc($type['code']); ?></code>
                                        </td>
                                        <td><?= esc($type['issuing_office']); ?></td>
                                        <td><?= ! empty($type['validity_days']) ? (int) $type['validity_days'] . ' days' : 'No expiry'; ?></td>
                                        <td>v<?= (int) $type['template_version']; ?></td>
                                        <td>
                                            <span class="badge <?= ! empty($type['active']) ? 'text-bg-success' : 'text-bg-secondary'; ?>">
                                                <?= ! empty($type['active']) ? 'Active' : 'Inactive'; ?>
                                            </span>
                                        </td>
                                        <td class="text-end">
                                            <div class="app-table-actions">
                                                <button type="button" class="btn btn-sm btn-outline-primary edit-certificate-type"
                                                    data-bs-toggle="modal" data-bs-target="#certificateTypeModal"
                                                    data-code="<?= esc($type['code'], 'attr'); ?>"
                                                    data-title="<?= esc($type['title'], 'attr'); ?>"
                                                    data-office="<?= esc($type['issuing_office'], 'attr'); ?>"
                                                    data-requirements="<?= esc((string) ($type['requirements_text'] ?? ''), 'attr'); ?>"
                                                    data-validity="<?= esc((string) ($type['validity_days'] ?? ''), 'attr'); ?>"
                                                    data-template="<?= esc((string) ($type['template_html'] ?? ''), 'attr'); ?>"
                                                    data-active="<?= ! empty($type['active']) ? '1' : '0'; ?>">
                                                    Edit
                                                </button>
                                                <?php if ($canActivateCertificates): ?>
                                                    <form method="post" action="<?= base_url('cims/preferences/certificate-types/' . (int) $type['id'] . '/toggle'); ?>" class="d-inline">
                                                        <?= csrf_field(); ?>
                                                        <button type="submit" class="btn btn-sm btn-outline-secondary">
                                                            <?= ! empty($type['active']) ? 'Deactivate' : 'Activate'; ?>
                                                        </button>
                                                    </form>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </section>
        <?php endif; ?>

        <?php if ($canManageAppointments): ?>
            <section class="tab-pane fade <?= $activeTab === 'appointments' ? 'show active' : ''; ?>" id="tab-appointments" role="tabpanel" aria-labelledby="tab-btn-appointments">
                <section class="app-card">
                    <div class="app-card__header">
                        <h2 class="app-card__title">Appointment Services Catalog</h2>
                        <div class="d-flex gap-2">
                            <a class="btn btn-sm btn-outline-secondary" href="<?= base_url('cims/appointments'); ?>">
                                <i data-feather="external-link" aria-hidden="true"></i><span>Slots &amp; Check-in</span>
                            </a>
                            <button class="btn btn-sm btn-primary" type="button" id="addAppointmentServiceBtn" data-bs-toggle="modal" data-bs-target="#appointmentServiceModal">
                                <i data-feather="plus" aria-hidden="true"></i><span>Add service</span>
                            </button>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle data-table" id="cimsAppointmentServicesTable" width="100%">
                            <thead>
                                <tr>
                                    <th>Service &amp; Code</th>
                                    <th>Office</th>
                                    <th>Duration</th>
                                    <th>Default Capacity</th>
                                    <th>Status</th>
                                    <th class="text-end actions-column">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($appointmentServices as $svc): ?>
                                    <tr>
                                        <td>
                                            <div class="fw-semibold"><?= esc($svc['name']); ?></div>
                                            <code><?= esc($svc['service_code']); ?></code>
                                        </td>
                                        <td><?= esc($svc['office_name']); ?></td>
                                        <td><?= (int) $svc['duration_minutes']; ?> mins</td>
                                        <td><?= (int) $svc['default_capacity']; ?></td>
                                        <td>
                                            <span class="badge <?= ! empty($svc['active']) ? 'text-bg-success' : 'text-bg-secondary'; ?>">
                                                <?= ! empty($svc['active']) ? 'Active' : 'Inactive'; ?>
                                            </span>
                                        </td>
                                        <td class="text-end">
                                            <div class="app-table-actions">
                                                <button type="button" class="btn btn-sm btn-outline-primary edit-appointment-service"
                                                    data-bs-toggle="modal" data-bs-target="#appointmentServiceModal"
                                                    data-id="<?= (int) $svc['id']; ?>"
                                                    data-code="<?= esc($svc['service_code'], 'attr'); ?>"
                                                    data-name="<?= esc($svc['name'], 'attr'); ?>"
                                                    data-office="<?= esc($svc['office_name'], 'attr'); ?>"
                                                    data-duration="<?= (int) $svc['duration_minutes']; ?>"
                                                    data-capacity="<?= (int) $svc['default_capacity']; ?>"
                                                    data-description="<?= esc((string) ($svc['description'] ?? ''), 'attr'); ?>"
                                                    data-active="<?= ! empty($svc['active']) ? '1' : '0'; ?>">
                                                    Edit
                                                </button>
                                                <form method="post" action="<?= base_url('cims/preferences/appointment-services/' . (int) $svc['id'] . '/toggle'); ?>" class="d-inline">
                                                    <?= csrf_field(); ?>
                                                    <button type="submit" class="btn btn-sm btn-outline-secondary">
                                                        <?= ! empty($svc['active']) ? 'Deactivate' : 'Activate'; ?>
                                                    </button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </section>
        <?php endif; ?>

        <?php if ($canManagePermissions): ?>
            <section class="tab-pane fade <?= $activeTab === 'permissions' ? 'show active' : ''; ?>" id="tab-permissions" role="tabpanel" aria-labelledby="tab-btn-permissions">
                <?php foreach ($roles as $role): ?>
                    <?php $roleId = (int) $role['id']; $isSystemAdmin = ($roleId === 1); ?>
                    <section class="app-card mb-4">
                        <div class="app-card__header">
                            <h2 class="app-card__title"><?= esc($role['role_name']); ?></h2>
                            <?php if ($isSystemAdmin): ?>
                                <span class="badge text-bg-light border">System administrator permissions are fixed</span>
                            <?php else: ?>
                                <div class="d-flex gap-2">
                                    <button type="button" class="btn btn-sm btn-outline-secondary role-perm-select-all" data-role-id="<?= $roleId; ?>">Select all</button>
                                    <button type="button" class="btn btn-sm btn-outline-secondary role-perm-clear-all" data-role-id="<?= $roleId; ?>">Clear</button>
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="app-card__body">
                            <form method="post" action="<?= base_url('cims/preferences/permissions'); ?>" class="role-permissions-form" data-role-id="<?= $roleId; ?>">
                                <?= csrf_field(); ?>
                                <input type="hidden" name="role_id" value="<?= $roleId; ?>">
                                <?php foreach ($groupedPermissions as $groupLabel => $groupPerms): ?>
                                    <div class="mb-3">
                                        <div class="small fw-bold text-uppercase text-secondary mb-2"><?= esc($groupLabel); ?></div>
                                        <div class="row g-2">
                                            <?php foreach ($groupPerms as $permission): ?>
                                                <?php $permId = (int) $permission['id']; ?>
                                                <div class="col-12 col-md-6 col-xl-4">
                                                    <div class="form-check p-2 border rounded bg-light-subtle h-100">
                                                        <input class="form-check-input ms-0 me-2 role-perm-checkbox" type="checkbox"
                                                            id="pref-role-<?= $roleId; ?>-perm-<?= $permId; ?>"
                                                            name="permission_ids[]"
                                                            value="<?= $permId; ?>"
                                                            <?= in_array($permId, $rolePermissions[$roleId] ?? [], true) ? 'checked' : ''; ?>
                                                            <?= $isSystemAdmin ? 'disabled' : ''; ?>>
                                                        <label class="form-check-label" for="pref-role-<?= $roleId; ?>-perm-<?= $permId; ?>">
                                                            <span class="d-block fw-semibold small"><?= esc($permission['permission_code']); ?></span>
                                                            <small class="text-secondary"><?= esc($permission['description']); ?></small>
                                                        </label>
                                                    </div>
                                                </div>
                                            <?php endforeach; ?>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                                <?php if (! $isSystemAdmin): ?>
                                    <div class="mt-3 pt-2 border-top d-flex justify-content-end">
                                        <button class="btn btn-primary" type="submit">
                                            <i data-feather="save" aria-hidden="true"></i><span>Save <?= esc($role['role_name']); ?> permissions</span>
                                        </button>
                                    </div>
                                <?php endif; ?>
                            </form>
                        </div>
                    </section>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>

        <?php if ($canViewAudit): ?>
            <section class="tab-pane fade <?= $activeTab === 'audit' ? 'show active' : ''; ?>" id="tab-audit" role="tabpanel" aria-labelledby="tab-btn-audit">
                <section class="app-card">
                    <div class="app-card__header">
                        <h2 class="app-card__title">CIMS Audit Log</h2>
                        <span class="badge text-bg-light border">Latest <?= count($logs); ?> events</span>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-hover align-middle data-table" id="cimsAuditTable" width="100%">
                            <thead>
                                <tr>
                                    <th>Time (UTC)</th>
                                    <th>Actor</th>
                                    <th>Action</th>
                                    <th>Record</th>
                                    <th>Reference</th>
                                    <th class="text-end actions-column">Details</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($logs as $log): ?>
                                    <tr>
                                        <td class="text-secondary small text-nowrap"><?= esc($log['created_at']); ?></td>
                                        <td class="fw-semibold"><?= esc($log['actor_name'] ?: 'System'); ?></td>
                                        <td><code><?= esc($log['action']); ?></code></td>
                                        <td><?= esc($log['subject_type']); ?></td>
                                        <td><?= esc($log['subject_id'] ?? '—'); ?></td>
                                        <td class="text-end">
                                            <?php if (! empty($log['metadata_json'])): ?>
                                                <button type="button" class="btn btn-sm btn-outline-secondary view-audit-metadata"
                                                    data-bs-toggle="modal" data-bs-target="#auditMetadataModal"
                                                    data-action="<?= esc($log['action'], 'attr'); ?>"
                                                    data-actor="<?= esc($log['actor_name'] ?: 'System', 'attr'); ?>"
                                                    data-time="<?= esc($log['created_at'], 'attr'); ?>"
                                                    data-meta="<?= esc((string) $log['metadata_json'], 'attr'); ?>">
                                                    Inspect
                                                </button>
                                            <?php else: ?>
                                                <span class="text-secondary small">—</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </section>
        <?php endif; ?>
    </div>
</div>

<?php if ($canManageClassifications): ?>
    <div class="modal fade app-form-modal" id="classificationGroupModal" tabindex="-1" aria-labelledby="classificationGroupModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <div class="app-eyebrow">CIMS &middot; Classifications</div>
                        <h2 class="modal-title fs-5" id="classificationGroupModalTitle">Add classification group</h2>
                    </div>
                    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="post" action="<?= base_url('cims/preferences/classification-groups'); ?>">
                    <?= csrf_field(); ?>
                    <input type="hidden" name="id" id="cg-id" value="">
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-12">
                                <label class="form-label" for="cg-code">Group Code</label>
                                <input class="form-control" id="cg-code" name="code" pattern="[a-zA-Z0-9_]{2,60}" maxlength="60" required>
                                <div class="form-text">Lowercase letters, numbers, and underscores only.</div>
                            </div>
                            <div class="col-12">
                                <label class="form-label" for="cg-name">Group Name</label>
                                <input class="form-control" id="cg-name" name="name" maxlength="120" required>
                            </div>
                            <div class="col-12">
                                <div class="form-check form-switch">
                                    <input class="form-check-input" type="checkbox" id="cg-multiple" name="is_multiple" value="1" checked>
                                    <label class="form-check-label" for="cg-multiple">Allow multiple selections per citizen</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button>
                        <button class="btn btn-primary" type="submit">
                            <i data-feather="save" aria-hidden="true"></i><span>Save group</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="modal fade app-form-modal" id="classificationModal" tabindex="-1" aria-labelledby="classificationModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg modal-fullscreen-sm-down">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <div class="app-eyebrow">CIMS &middot; Classifications</div>
                        <h2 class="modal-title fs-5" id="classificationModalTitle">Add classification</h2>
                    </div>
                    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="post" action="<?= base_url('cims/preferences/classifications'); ?>">
                    <?= csrf_field(); ?>
                    <input type="hidden" name="id" id="cls-id" value="">
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-12 col-md-4">
                                <label class="form-label" for="cls-group-id">Group</label>
                                <select id="cls-group-id" name="group_id" class="form-select" required>
                                    <option value="">Select group</option>
                                    <?php foreach ($classificationGroups as $group): ?>
                                        <?php if (! empty($group['active'])): ?>
                                            <option value="<?= (int) $group['id']; ?>"><?= esc($group['name']); ?></option>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label" for="cls-code">Code</label>
                                <input class="form-control" id="cls-code" name="code" pattern="[a-zA-Z0-9_]{2,60}" maxlength="60" required>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label" for="cls-name">Name</label>
                                <input class="form-control" id="cls-name" name="name" maxlength="120" required>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button>
                        <button class="btn btn-primary" type="submit">
                            <i data-feather="save" aria-hidden="true"></i><span>Save classification</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php if ($canManageCertificates): ?>
    <div class="modal fade app-form-modal" id="certificateTypeModal" tabindex="-1" aria-labelledby="certificateTypeModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-xl modal-fullscreen-sm-down">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <div class="app-eyebrow">CIMS &middot; Certificate Catalog</div>
                        <h2 class="modal-title fs-5" id="certificateTypeModalTitle">Add certificate type</h2>
                    </div>
                    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="post" action="<?= base_url('cims/preferences/certificate-types'); ?>">
                    <?= csrf_field(); ?>
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-3"><label class="form-label" for="cert-code">Code</label><input class="form-control" id="cert-code" name="code" pattern="[a-z0-9_-]{3,50}" required></div>
                            <div class="col-md-4"><label class="form-label" for="cert-title">Title</label><input class="form-control" id="cert-title" name="title" maxlength="120" required></div>
                            <div class="col-md-5"><label class="form-label" for="cert-office">Issuing office</label><input class="form-control" id="cert-office" name="issuing_office" maxlength="150" required></div>
                            <div class="col-12"><label class="form-label" for="cert-requirements">Requirements</label><textarea class="form-control" id="cert-requirements" name="requirements_text" maxlength="3000" rows="2"></textarea></div>
                            <div class="col-md-3"><label class="form-label" for="cert-validity">Validity in days</label><input class="form-control" id="cert-validity" type="number" name="validity_days" min="1" max="3650"></div>
                            <div class="col-md-9">
                                <label class="form-label" for="cert-template">Sanitized HTML template</label>
                                <textarea class="form-control font-monospace" id="cert-template" name="template_html" maxlength="10000" rows="5" required>&lt;h2&gt;CERTIFICATION&lt;/h2&gt;&lt;p&gt;This certifies that {{citizen_name}} ({{cid}}) {{purpose}}.&lt;/p&gt;&lt;p&gt;Issued {{issued_date}} by {{issuing_office}}.&lt;/p&gt;</textarea>
                                <div class="form-text">Placeholders: {{citizen_name}}, {{cid}}, {{purpose}}, {{certificate_no}}, {{issued_date}}, {{issuing_office}}, {{barangay}}</div>
                            </div>
                            <?php if ($canActivateCertificates): ?>
                                <div class="col-12">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" id="cert-activate" name="activate" value="1">
                                        <label class="form-check-label" for="cert-activate">Activate for portal requests</label>
                                    </div>
                                </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button>
                        <button class="btn btn-primary" type="submit">
                            <i data-feather="save" aria-hidden="true"></i><span>Save certificate type</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php if ($canManageAppointments): ?>
    <div class="modal fade app-form-modal" id="appointmentServiceModal" tabindex="-1" aria-labelledby="appointmentServiceModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg modal-fullscreen-sm-down">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <div class="app-eyebrow">CIMS &middot; Appointment Catalog</div>
                        <h2 class="modal-title fs-5" id="appointmentServiceModalTitle">Create appointment service</h2>
                    </div>
                    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form method="post" action="<?= base_url('cims/preferences/appointment-services'); ?>">
                    <?= csrf_field(); ?>
                    <input type="hidden" name="id" id="svc-id" value="">
                    <div class="modal-body">
                        <div class="row g-3">
                            <div class="col-md-4"><label class="form-label" for="svc-code">Service code</label><input class="form-control" id="svc-code" name="service_code" pattern="[a-z0-9_-]{3,50}" required></div>
                            <div class="col-md-4"><label class="form-label" for="svc-name">Service name</label><input class="form-control" id="svc-name" name="name" maxlength="150" required></div>
                            <div class="col-md-4"><label class="form-label" for="svc-office">Office</label><input class="form-control" id="svc-office" name="office_name" maxlength="150" required></div>
                            <div class="col-md-6"><label class="form-label" for="svc-duration">Duration (minutes)</label><input class="form-control" id="svc-duration" type="number" name="duration_minutes" min="5" max="480" value="30"></div>
                            <div class="col-md-6"><label class="form-label" for="svc-capacity">Default capacity</label><input class="form-control" id="svc-capacity" type="number" name="default_capacity" min="1" max="500" value="1"></div>
                            <div class="col-12"><label class="form-label" for="svc-description">Description</label><input class="form-control" id="svc-description" name="description" maxlength="500"></div>
                            <div class="col-12">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" id="svc-active" name="active" value="1" checked>
                                    <label class="form-check-label" for="svc-active">Active for booking</label>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button>
                        <button class="btn btn-primary" type="submit">
                            <i data-feather="save" aria-hidden="true"></i><span>Save service</span>
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php if ($canViewAudit): ?>
    <div class="modal fade app-form-modal" id="auditMetadataModal" tabindex="-1" aria-labelledby="auditMetadataModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <div class="app-eyebrow">CIMS &middot; Audit Log</div>
                        <h2 class="modal-title fs-5" id="auditMetadataModalTitle">Event Metadata</h2>
                    </div>
                    <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="small text-secondary mb-2" id="audit-meta-summary"></div>
                    <pre class="p-3 bg-light border rounded small mb-0" id="audit-meta-json" style="max-height: 360px; overflow: auto;"></pre>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Close</button>
                </div>
            </div>
        </div>
    </div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function () {
    document.querySelectorAll('[data-cims-tab]').forEach(function (btn) {
        btn.addEventListener('shown.bs.tab', function () {
            var tab = btn.getAttribute('data-cims-tab');
            if (tab && window.history && window.history.replaceState) {
                var url = new URL(window.location.href);
                url.searchParams.set('tab', tab);
                window.history.replaceState({}, '', url.toString());
            }
        });
    });

    var addGroupBtn = document.getElementById('addClassificationGroupBtn');
    if (addGroupBtn) {
        addGroupBtn.addEventListener('click', function () {
            document.getElementById('classificationGroupModalTitle').textContent = 'Add classification group';
            document.getElementById('cg-id').value = '';
            document.getElementById('cg-code').value = '';
            document.getElementById('cg-name').value = '';
            document.getElementById('cg-multiple').checked = true;
        });
    }
    document.querySelectorAll('.edit-classification-group').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('classificationGroupModalTitle').textContent = 'Edit classification group';
            document.getElementById('cg-id').value = btn.dataset.id || '';
            document.getElementById('cg-code').value = btn.dataset.code || '';
            document.getElementById('cg-name').value = btn.dataset.name || '';
            document.getElementById('cg-multiple').checked = btn.dataset.multiple === '1';
        });
    });

    var addClsBtn = document.getElementById('addClassificationBtn');
    if (addClsBtn) {
        addClsBtn.addEventListener('click', function () {
            document.getElementById('classificationModalTitle').textContent = 'Add classification';
            document.getElementById('cls-id').value = '';
            document.getElementById('cls-group-id').value = '';
            document.getElementById('cls-code').value = '';
            document.getElementById('cls-name').value = '';
        });
    }
    document.querySelectorAll('.edit-classification').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('classificationModalTitle').textContent = 'Edit classification';
            document.getElementById('cls-id').value = btn.dataset.id || '';
            document.getElementById('cls-group-id').value = btn.dataset.groupId || '';
            document.getElementById('cls-code').value = btn.dataset.code || '';
            document.getElementById('cls-name').value = btn.dataset.name || '';
        });
    });

    var addCertBtn = document.getElementById('addCertificateTypeBtn');
    if (addCertBtn) {
        addCertBtn.addEventListener('click', function () {
            document.getElementById('certificateTypeModalTitle').textContent = 'Add certificate type';
            document.getElementById('cert-code').value = '';
            document.getElementById('cert-title').value = '';
            document.getElementById('cert-office').value = '';
            document.getElementById('cert-requirements').value = '';
            document.getElementById('cert-validity').value = '';
            document.getElementById('cert-template').value = '<h2>CERTIFICATION</h2><p>This certifies that {{citizen_name}} ({{cid}}) {{purpose}}.</p><p>Issued {{issued_date}} by {{issuing_office}}.</p>';
            var act = document.getElementById('cert-activate');
            if (act) act.checked = false;
        });
    }
    document.querySelectorAll('.edit-certificate-type').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('certificateTypeModalTitle').textContent = 'Edit certificate type';
            document.getElementById('cert-code').value = btn.dataset.code || '';
            document.getElementById('cert-title').value = btn.dataset.title || '';
            document.getElementById('cert-office').value = btn.dataset.office || '';
            document.getElementById('cert-requirements').value = btn.dataset.requirements || '';
            document.getElementById('cert-validity').value = btn.dataset.validity || '';
            document.getElementById('cert-template').value = btn.dataset.template || '';
            var act = document.getElementById('cert-activate');
            if (act) act.checked = btn.dataset.active === '1';
        });
    });

    var addSvcBtn = document.getElementById('addAppointmentServiceBtn');
    if (addSvcBtn) {
        addSvcBtn.addEventListener('click', function () {
            document.getElementById('appointmentServiceModalTitle').textContent = 'Create appointment service';
            document.getElementById('svc-id').value = '';
            document.getElementById('svc-code').value = '';
            document.getElementById('svc-name').value = '';
            document.getElementById('svc-office').value = '';
            document.getElementById('svc-duration').value = '30';
            document.getElementById('svc-capacity').value = '1';
            document.getElementById('svc-description').value = '';
            document.getElementById('svc-active').checked = true;
        });
    }
    document.querySelectorAll('.edit-appointment-service').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('appointmentServiceModalTitle').textContent = 'Edit appointment service';
            document.getElementById('svc-id').value = btn.dataset.id || '';
            document.getElementById('svc-code').value = btn.dataset.code || '';
            document.getElementById('svc-name').value = btn.dataset.name || '';
            document.getElementById('svc-office').value = btn.dataset.office || '';
            document.getElementById('svc-duration').value = btn.dataset.duration || '30';
            document.getElementById('svc-capacity').value = btn.dataset.capacity || '1';
            document.getElementById('svc-description').value = btn.dataset.description || '';
            document.getElementById('svc-active').checked = btn.dataset.active === '1';
        });
    });

    document.querySelectorAll('.role-perm-select-all').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var form = document.querySelector('.role-permissions-form[data-role-id="' + btn.dataset.roleId + '"]');
            if (form) {
                form.querySelectorAll('.role-perm-checkbox:not(:disabled)').forEach(function (cb) { cb.checked = true; });
            }
        });
    });
    document.querySelectorAll('.role-perm-clear-all').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var form = document.querySelector('.role-permissions-form[data-role-id="' + btn.dataset.roleId + '"]');
            if (form) {
                form.querySelectorAll('.role-perm-checkbox:not(:disabled)').forEach(function (cb) { cb.checked = false; });
            }
        });
    });

    document.querySelectorAll('.view-audit-metadata').forEach(function (btn) {
        btn.addEventListener('click', function () {
            document.getElementById('audit-meta-summary').textContent =
                (btn.dataset.action || '') + ' · ' + (btn.dataset.actor || 'System') + ' · ' + (btn.dataset.time || '');
            var raw = btn.dataset.meta || '{}';
            try {
                document.getElementById('audit-meta-json').textContent = JSON.stringify(JSON.parse(raw), null, 2);
            } catch (e) {
                document.getElementById('audit-meta-json').textContent = raw;
            }
        });
    });
});
</script>
<?= $this->endSection(); ?>
