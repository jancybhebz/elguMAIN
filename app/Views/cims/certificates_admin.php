<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">CIMS · Services</div>
            <h1 class="app-header__title">Certificate services</h1>
        </div>
        <div class="app-header__actions">
            <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#certificateTypeModal">
                <i data-feather="plus" aria-hidden="true"></i><span>Add or update type</span>
            </button>
        </div>
    </header>

    <section class="app-card">
        <div class="app-card__header"><h2 class="app-card__title">Certificate types</h2></div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead><tr><th>Type</th><th>Office</th><th>Version</th><th>Active</th></tr></thead>
                <tbody>
                    <?php foreach ($types as $type): ?>
                        <tr>
                            <td class="fw-semibold"><?= esc($type['title']) ?> <code class="ms-1"><?= esc($type['code']) ?></code></td>
                            <td><?= esc($type['issuing_office']) ?></td>
                            <td><?= (int) $type['template_version'] ?></td>
                            <td><span class="badge <?= ! empty($type['active']) ? 'text-bg-success' : 'text-bg-secondary' ?>"><?= ! empty($type['active']) ? 'Yes' : 'No' ?></span></td>
                        </tr>
                    <?php endforeach ?>
                    <?php if ($types === []): ?><tr><td colspan="4" class="text-secondary">No certificate types configured.</td></tr><?php endif ?>
                </tbody>
            </table>
        </div>
    </section>

    <section class="app-card">
        <div class="app-card__header"><h2 class="app-card__title">Requests</h2></div>
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead><tr><th>Request</th><th>Citizen</th><th>Purpose</th><th>Status</th><th class="text-end actions-column">Review / issue</th></tr></thead>
                <tbody>
                    <?php foreach ($requests as $row): ?>
                        <tr>
                            <td class="fw-semibold"><?= esc($row['request_no'] . ' · ' . $row['certificate_title']) ?></td>
                            <td><?= esc($row['cid'] . ' · ' . $row['first_name'] . ' ' . $row['last_name']) ?></td>
                            <td><?= esc($row['purpose']) ?></td>
                            <td><span class="badge text-bg-light border"><?= esc($row['status']) ?></span></td>
                            <td class="text-end">
                                <?php if ($row['status'] === 'pending'): ?>
                                    <div class="app-table-actions">
                                        <form method="post" action="<?= base_url('cims/certificates/' . (int) $row['id'] . '/approve') ?>" class="d-inline-flex gap-1">
                                            <?= csrf_field() ?>
                                            <input class="form-control form-control-sm" name="note" placeholder="Reasoned review note" required minlength="5" style="max-width:170px">
                                            <button class="btn btn-sm btn-success" type="submit"><i data-feather="check" aria-hidden="true"></i><span>Approve</span></button>
                                        </form>
                                        <form method="post" action="<?= base_url('cims/certificates/' . (int) $row['id'] . '/reject') ?>" class="d-inline-flex gap-1">
                                            <?= csrf_field() ?>
                                            <input class="form-control form-control-sm" name="note" placeholder="Reason for rejection" minlength="5" required style="max-width:170px">
                                            <button class="btn btn-sm btn-outline-danger" type="submit"><i data-feather="x" aria-hidden="true"></i><span>Reject</span></button>
                                        </form>
                                    </div>
                                <?php elseif ($row['status'] === 'approved'): ?>
                                    <form method="post" action="<?= base_url('cims/certificates/' . (int) $row['id'] . '/issue') ?>">
                                        <?= csrf_field() ?>
                                        <button class="btn btn-sm btn-primary" type="submit"><i data-feather="award" aria-hidden="true"></i><span>Issue certificate</span></button>
                                    </form>
                                <?php else: ?>
                                    <span class="text-secondary">—</span>
                                <?php endif ?>
                            </td>
                        </tr>
                    <?php endforeach ?>
                    <?php if ($requests === []): ?><tr><td colspan="5" class="text-secondary">No certificate requests.</td></tr><?php endif ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<div class="modal fade app-form-modal" id="certificateTypeModal" tabindex="-1" aria-labelledby="certificateTypeModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-xl modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header"><div><div class="app-eyebrow">Certificates</div><h2 class="modal-title fs-5" id="certificateTypeModalTitle">Add or update certificate type</h2></div><button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button></div>
            <form method="post" action="<?= base_url('cims/certificate-types') ?>">
                <?= csrf_field() ?>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-3"><label class="form-label">Code</label><input class="form-control" name="code" pattern="[a-z0-9_-]{3,50}" required></div>
                        <div class="col-md-4"><label class="form-label">Title</label><input class="form-control" name="title" maxlength="120" required></div>
                        <div class="col-md-5"><label class="form-label">Issuing office</label><input class="form-control" name="issuing_office" maxlength="150" required></div>
                        <div class="col-12"><label class="form-label">Requirements</label><textarea class="form-control" name="requirements_text" maxlength="3000" rows="2"></textarea></div>
                        <div class="col-md-3"><label class="form-label">Validity in days</label><input class="form-control" type="number" name="validity_days" min="1" max="3650"></div>
                        <div class="col-md-9">
                            <label class="form-label">Sanitized HTML template</label>
                            <textarea class="form-control font-monospace" name="template_html" maxlength="10000" rows="5" required>&lt;h2&gt;CERTIFICATION&lt;/h2&gt;&lt;p&gt;This certifies that {{citizen_name}} ({{cid}}) {{purpose}}.&lt;/p&gt;&lt;p&gt;Issued {{issued_date}} by {{issuing_office}}.&lt;/p&gt;</textarea>
                            <div class="form-text">Placeholders: {{citizen_name}}, {{cid}}, {{purpose}}, {{certificate_no}}, {{issued_date}}, {{issuing_office}}, {{barangay}}</div>
                        </div>
                        <?php $certRoleIds = \App\Models\ApplicationModel::resolveSessionRoleIds(); if ($certRoleIds !== [] && db_connect()->table('cims_role_permissions rp')->join('cims_permissions p', 'p.id = rp.permission_id')->whereIn('rp.role_id', $certRoleIds)->where('p.permission_code', 'cims.certificates.activate')->countAllResults() > 0): ?>
                            <div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" id="cert-activate" name="activate" value="1"><label class="form-check-label" for="cert-activate">Activate for portal requests</label></div></div>
                        <?php endif ?>
                    </div>
                </div>
                <div class="modal-footer"><button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary" type="submit"><i data-feather="save" aria-hidden="true"></i><span>Save type</span></button></div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
