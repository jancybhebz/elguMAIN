<?php $this->extend('layouts/main'); ?>

<?= $this->section('content'); ?>
<?php
$perms = $swPermissions ?? [];
$canManage = in_array('sw.cases.manage', $perms, true);
?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">Confidential Case Management</div>
            <h1 class="app-header__title">Social Work Cases &amp; Encrypted Logs</h1>
        </div>
        <div class="app-header__actions">
            <?php if ($canManage): ?>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#caseModal">
                    <i data-feather="folder-plus" aria-hidden="true"></i>
                    <span>Open New Case</span>
                </button>
            <?php endif; ?>
        </div>
    </header>

    <div class="card shadow-sm">
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-hover align-middle data-table w-100">
                    <thead class="table-light">
                        <tr>
                            <th>Case No.</th>
                            <th>Beneficiary</th>
                            <th>Category</th>
                            <th>Risk Level</th>
                            <th>Assigned Social Worker</th>
                            <th>Status</th>
                            <th class="actions-column text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($cases as $c): ?>
                            <?php
                            $riskBadge = match ($c['risk_level']) {
                                'High' => 'danger',
                                'Medium' => 'warning',
                                default => 'info',
                            };
                            ?>
                            <tr>
                                <td class="fw-semibold"><?= esc($c['case_no']); ?></td>
                                <td><?= esc($c['last_name'] . ', ' . $c['first_name']); ?></td>
                                <td><?= esc($c['category']); ?></td>
                                <td><span class="badge bg-<?= $riskBadge; ?>"><?= esc($c['risk_level']); ?></span></td>
                                <td><?= esc($c['social_worker_name'] ?: 'Unassigned'); ?></td>
                                <td><span class="badge bg-secondary"><?= esc($c['status']); ?></span></td>
                                <td class="text-end">
                                    <button type="button" class="btn btn-sm btn-outline-primary btn-open-case" data-id="<?= (int) $c['id']; ?>">
                                        <i data-feather="lock" aria-hidden="true"></i> Case Folder
                                    </button>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Open Case Modal -->
<div class="modal fade app-form-modal" id="caseModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form method="post" action="<?= base_url('social-welfare/cases/save'); ?>" class="modal-content">
            <?= csrf_field(); ?>
            <div class="modal-header">
                <h5 class="modal-title">Open Social Work Case</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="form-label">Beneficiary <span class="text-danger">*</span></label>
                        <select name="beneficiary_id" class="form-select" required>
                            <option value="">-- Select Beneficiary --</option>
                            <?php foreach ($beneficiaries as $b): ?>
                                <option value="<?= (int) $b['id']; ?>"><?= esc($b['last_name'] . ', ' . $b['first_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Assigned Social Worker <span class="text-danger">*</span></label>
                        <select name="social_worker_id" class="form-select" required>
                            <?php foreach ($socialWorkers as $sw): ?>
                                <option value="<?= (int) $sw['id']; ?>"><?= esc($sw['fullname'] ?: $sw['username']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Category</label>
                        <select name="category" class="form-select">
                            <option value="VAWC">VAWC</option>
                            <option value="CICL">CICL</option>
                            <option value="Neglect">Neglect</option>
                            <option value="Crisis">Crisis</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Risk Level</label>
                        <select name="risk_level" class="form-select">
                            <option value="Low">Low</option>
                            <option value="Medium" selected>Medium</option>
                            <option value="High">High</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Status</label>
                        <select name="status" class="form-select">
                            <option value="Open">Open</option>
                            <option value="Monitoring">Monitoring</option>
                            <option value="Closed">Closed</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Intake Summary</label>
                        <textarea name="intake_summary" class="form-control" rows="3"></textarea>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary">Create Case</button>
            </div>
        </form>
    </div>
</div>

<!-- Case Detail, Encrypted Logs & Referrals Modal -->
<div class="modal fade" id="caseDetailModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="caseDetailTitle">Case Folder</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="caseMetaBanner" class="alert alert-light border small mb-3"></div>
                <ul class="nav nav-tabs mb-3" role="tablist">
                    <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#tabCaseLogs" type="button">Encrypted Activity Logs</button></li>
                    <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#tabReferrals" type="button">Agency Referrals</button></li>
                </ul>

                <div class="tab-content">
                    <div class="tab-pane fade show active" id="tabCaseLogs">
                        <?php if ($canManage): ?>
                            <form id="caseLogForm" enctype="multipart/form-data" class="border rounded p-3 mb-3 bg-light">
                                <div class="row g-2">
                                    <div class="col-md-4">
                                        <label class="form-label small">Activity Type</label>
                                        <select name="activity_type" class="form-select form-select-sm">
                                            <option value="Home Visit">Home Visit</option>
                                            <option value="Counseling">Counseling</option>
                                            <option value="Referral">Referral</option>
                                            <option value="Case Conference">Case Conference</option>
                                        </select>
                                    </div>
                                    <div class="col-md-8">
                                        <label class="form-label small">Optional Attachment (PDF/Image)</label>
                                        <input type="file" name="attachment" class="form-control form-control-sm" accept=".pdf,.jpg,.jpeg,.png">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label small">Confidential Notes (Encrypted at rest)</label>
                                        <textarea name="notes" class="form-control form-control-sm" rows="2" required></textarea>
                                    </div>
                                    <div class="col-12 text-end">
                                        <button type="submit" class="btn btn-sm btn-primary">Record Encrypted Log</button>
                                    </div>
                                </div>
                            </form>
                        <?php endif; ?>
                        <div id="caseLogsTimeline" class="vstack gap-2"></div>
                    </div>

                    <div class="tab-pane fade" id="tabReferrals">
                        <?php if ($canManage): ?>
                            <form id="referralForm" class="row g-2 mb-3 align-items-end border rounded p-3 bg-light">
                                <div class="col-md-4"><label class="form-label small">Partner Agency</label><input type="text" name="agency_name" class="form-control form-control-sm" placeholder="DSWD / Hospital / NGO" required></div>
                                <div class="col-md-3"><label class="form-label small">Agency Address</label><input type="text" name="agency_address" class="form-control form-control-sm"></div>
                                <div class="col-md-3"><label class="form-label small">Follow-up Deadline</label><input type="date" name="follow_up_deadline" class="form-control form-control-sm"></div>
                                <div class="col-md-2"><button type="submit" class="btn btn-sm btn-primary w-100">Add Referral</button></div>
                                <div class="col-12"><label class="form-label small">Reason / Endorsement</label><input type="text" name="reason" class="form-control form-control-sm" required></div>
                            </form>
                        <?php endif; ?>
                        <table class="table table-sm table-bordered">
                            <thead class="table-light"><tr><th>Referral No.</th><th>Agency</th><th>Reason</th><th>Deadline</th><th>Status</th><th>Letter</th></tr></thead>
                            <tbody id="referralsTableBody"></tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection(); ?>

<?= $this->section('javascript'); ?>
<script <?= csp_script_nonce() ?>>
$(function () {
    const csrfName = '<?= csrf_token(); ?>';
    const csrfHash = '<?= csrf_hash(); ?>';
    const baseUrl = '<?= rtrim(base_url('social-welfare'), '/'); ?>';
    const detailModal = new bootstrap.Modal('#caseDetailModal');
    let activeCaseId = 0;

    function loadCase(id) {
        activeCaseId = id;
        $.get(baseUrl + '/cases/' + id, function (res) {
            if (!res.success) return;
            const c = res.case;
            const b = res.beneficiary || {};
            $('#caseDetailTitle').text(`${c.case_no} — ${c.category} (${c.risk_level} Risk)`);
            $('#caseMetaBanner').html(`<strong>Beneficiary:</strong> ${$('<div>').text((b.last_name || '') + ', ' + (b.first_name || '')).html()} | <strong>Social Worker:</strong> ${$('<div>').text(res.social_worker_name || '').html()} | <strong>Status:</strong> ${c.status}`);

            const tl = $('#caseLogsTimeline').empty();
            (res.logs || []).forEach(l => {
                let attHtml = '';
                (l.attachments || []).forEach(a => {
                    attHtml += `<a class="badge bg-secondary text-decoration-none me-1" target="_blank" href="${baseUrl}/documents/${a.document_id}/download?inline=1">${$('<div>').text(a.name).html()}</a>`;
                });
                tl.append(`<div class="border rounded p-2"><div class="d-flex justify-content-between small text-muted"><span><strong>${$('<div>').text(l.activity_type).html()}</strong> by ${$('<div>').text(l.author_name).html()}</span><span>${l.logged_at}</span></div><div class="mt-1">${$('<div>').text(l.notes_decrypted).html()}</div><div class="mt-1">${attHtml}</div></div>`);
            });

            const refBody = $('#referralsTableBody').empty();
            (res.referrals || []).forEach(rf => {
                refBody.append(`<tr><td>${$('<div>').text(rf.referral_no).html()}</td><td>${$('<div>').text(rf.agency_name).html()}</td><td>${$('<div>').text(rf.reason).html()}</td><td>${rf.follow_up_deadline || '—'}</td><td>${rf.status}</td><td><a class="btn btn-sm btn-outline-dark" target="_blank" href="${baseUrl}/referrals/${rf.id}/print">Print Letter</a></td></tr>`);
            });

            detailModal.show();
        }).fail(function (xhr) {
            alert((xhr.responseJSON && xhr.responseJSON.message) || 'Access denied.');
        });
    }

    $(document).on('click', '.btn-open-case', function () {
        loadCase($(this).data('id'));
    });

    $('#caseLogForm').on('submit', function (e) {
        e.preventDefault();
        const fd = new FormData(this);
        fd.append(csrfName, csrfHash);
        $.ajax({
            url: baseUrl + '/cases/' + activeCaseId + '/logs',
            type: 'POST',
            data: fd,
            processData: false,
            contentType: false,
            success: function (res) {
                if (res.success) {
                    $('#caseLogForm')[0].reset();
                    loadCase(activeCaseId);
                }
            },
            error: function (xhr) {
                alert((xhr.responseJSON && xhr.responseJSON.message) || 'Failed to save log.');
            }
        });
    });

    $('#referralForm').on('submit', function (e) {
        e.preventDefault();
        const data = $(this).serialize() + `&${encodeURIComponent(csrfName)}=${encodeURIComponent(csrfHash)}`;
        $.post(baseUrl + '/cases/' + activeCaseId + '/referrals', data, function (res) {
            if (res.success) {
                $('#referralForm')[0].reset();
                loadCase(activeCaseId);
            }
        });
    });
});
</script>
<?= $this->endSection(); ?>
