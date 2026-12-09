<?php $this->extend('layouts/main'); ?>

<?= $this->section('content'); ?>
<?php
$perms = $swPermissions ?? [];
$canIntake = in_array('sw.assistance.intake', $perms, true);
$canAssess = in_array('sw.assistance.assess', $perms, true);
$canApprove = in_array('sw.assistance.approve', $perms, true);
$canDisburse = in_array('sw.assistance.disburse', $perms, true);
$canOverride = in_array('sw.assistance.override_cooldown', $perms, true);
$canFunds = in_array('sw.funds.manage', $perms, true);
?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">AICS Workflow Engine</div>
            <h1 class="app-header__title">Financial Assistance Requests</h1>
        </div>
        <div class="app-header__actions d-flex flex-wrap gap-2">
            <?php if ($canFunds): ?>
                <button type="button" class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#fundModal">
                    <i data-feather="layers" aria-hidden="true"></i>
                    <span>Fund Allocations</span>
                </button>
            <?php endif; ?>
            <?php if ($canIntake): ?>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#intakeModal">
                    <i data-feather="plus-circle" aria-hidden="true"></i>
                    <span>New AICS Request</span>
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
                            <th>Control No.</th>
                            <th>Beneficiary</th>
                            <th>Barangay</th>
                            <th>Type</th>
                            <th class="text-end">Requested</th>
                            <th class="text-end">Approved</th>
                            <th>Status</th>
                            <th class="actions-column text-end">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($requests as $r): ?>
                            <?php
                            $badge = match ($r['status']) {
                                'Disbursed' => 'success',
                                'Approved' => 'primary',
                                'Assessed', 'Intake' => 'warning',
                                'Rejected' => 'danger',
                                default => 'secondary',
                            };
                            ?>
                            <tr>
                                <td class="fw-semibold"><?= esc($r['control_no']); ?></td>
                                <td><?= esc($r['last_name'] . ', ' . $r['first_name']); ?></td>
                                <td><?= esc($r['barangay_name'] ?: '—'); ?></td>
                                <td><?= esc($r['assistance_type']); ?></td>
                                <td class="text-end">₱<?= number_format((float) $r['amount_requested'], 2); ?></td>
                                <td class="text-end">₱<?= number_format((float) $r['amount_approved'], 2); ?></td>
                                <td><span class="badge bg-<?= $badge; ?>"><?= esc($r['status']); ?></span></td>
                                <td class="text-end text-nowrap">
                                    <button type="button" class="btn btn-sm btn-outline-primary btn-open-workflow" data-id="<?= (int) $r['id']; ?>">
                                        <i data-feather="sliders" aria-hidden="true"></i> Process / Print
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

<!-- New AICS Intake Modal -->
<div class="modal fade app-form-modal" id="intakeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <form method="post" action="<?= base_url('social-welfare/assistance/save'); ?>" class="modal-content">
            <?= csrf_field(); ?>
            <div class="modal-header">
                <h5 class="modal-title">New AICS Assistance Request (Intake)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-8">
                        <label class="form-label">Beneficiary <span class="text-danger">*</span></label>
                        <select class="form-select" name="beneficiary_id" id="in_beneficiary_id" required>
                            <option value="">-- Select Registered Beneficiary --</option>
                            <?php foreach ($beneficiaries as $b): ?>
                                <option value="<?= (int) $b['id']; ?>"><?= esc($b['last_name'] . ', ' . $b['first_name'] . ' (' . $b['birthdate'] . ')'); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Mode of Admission</label>
                        <select class="form-select" name="mode_of_admission">
                            <option value="Walk-in">Walk-in</option>
                            <option value="Referral">Referral</option>
                            <option value="Off-site">Off-site</option>
                        </select>
                    </div>

                    <div class="col-12 d-none" id="intakeCooldownAlert">
                        <div class="alert alert-warning mb-0">
                            <div id="intakeCooldownMsg"></div>
                            <?php if ($canOverride): ?>
                                <div class="form-check mt-2">
                                    <input class="form-check-input" type="checkbox" name="cooldown_overridden" value="1" id="in_override">
                                    <label class="form-check-label fw-semibold" for="in_override">Supervisor Cooldown Override</label>
                                </div>
                                <input type="text" class="form-control form-control-sm mt-1" name="cooldown_override_reason" placeholder="Reason for overriding 90-day cooldown...">
                            <?php endif; ?>
                        </div>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Assistance Type</label>
                        <select class="form-select" name="assistance_type" required>
                            <option value="Medical">Medical</option>
                            <option value="Burial">Burial</option>
                            <option value="Educational">Educational</option>
                            <option value="Food">Food</option>
                            <option value="Other">Other</option>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Amount Requested (PHP)</label>
                        <input type="number" step="0.01" min="1" class="form-control" name="amount_requested" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Fund Source</label>
                        <select class="form-select" name="fund_source">
                            <option value="">-- Select Later / Optional --</option>
                            <?php foreach ($ledger as $l): ?>
                                <option value="<?= esc($l['fund_source']); ?>"><?= esc($l['fund_source']); ?> (Avail: ₱<?= number_format($l['available_balance'], 2); ?>)</option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-md-4">
                        <label class="form-label">Is Claimant the Beneficiary?</label>
                        <select class="form-select" name="client_is_beneficiary" id="in_client_is_ben">
                            <option value="1">Yes (Self)</option>
                            <option value="0">No (Representative)</option>
                        </select>
                    </div>
                    <div class="col-md-4 rep-field d-none">
                        <label class="form-label">Representative Name</label>
                        <input type="text" class="form-control" name="client_name">
                    </div>
                    <div class="col-md-4 rep-field d-none">
                        <label class="form-label">Relationship to Beneficiary</label>
                        <input type="text" class="form-control" name="client_relationship" placeholder="Mother, Spouse, etc.">
                    </div>

                    <div class="col-12">
                        <label class="form-label d-block">Requirements Checklist (Printed on Certificate of Eligibility)</label>
                        <div class="d-flex flex-wrap gap-3">
                            <?php
                            $items = [
                                'valid_id' => 'Valid ID',
                                'indigency' => 'Brgy. Indigency',
                                'medical_abstract' => 'Medical Abstract',
                                'hospital_bill' => 'Hospital Bill',
                                'death_cert' => 'Death Certificate',
                                'school_reg' => 'School Reg./Assessment',
                            ];
                            foreach ($items as $k => $lbl):
                            ?>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="checklist_items[<?= $k; ?>]" value="1" id="chk_<?= $k; ?>">
                                    <label class="form-check-label" for="chk_<?= $k; ?>"><?= esc($lbl); ?></label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <div class="col-12">
                        <label class="form-label">Purpose / Intake Remarks</label>
                        <textarea class="form-control" name="purpose_remarks" rows="2"></textarea>
                    </div>

                    <div class="col-12">
                        <div class="border rounded p-2 bg-light small">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" name="data_privacy_consented" value="1" id="in_privacy" required>
                                <label class="form-check-label" for="in_privacy">
                                    <strong>RA 10173 Data Privacy Consent:</strong> Client/Beneficiary consents to the collection and processing of personal data for DSWD/LGU AICS validation and COA audit.
                                </label>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="submit" name="submit_intake" value="0" class="btn btn-outline-secondary">Save as Draft</button>
                <button type="submit" name="submit_intake" value="1" class="btn btn-primary">Submit for Assessment (Intake)</button>
            </div>
        </form>
    </div>
</div>

<!-- Workflow Action & Print Modal -->
<div class="modal fade" id="workflowModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="wfModalTitle">Assistance Request</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="d-flex flex-wrap gap-2 mb-3" id="wfPrintLinks"></div>
                <div id="wfDetailsBox" class="border rounded p-3 bg-light mb-3 small"></div>

                <form method="post" id="wfTransitionForm" action="">
                    <?= csrf_field(); ?>
                    <input type="hidden" name="target_status" id="wf_target_status" value="">
                    <div id="wfDynamicFields" class="row g-3"></div>
                    <div class="mt-3 d-flex flex-wrap gap-2 justify-content-end" id="wfActionButtons"></div>
                </form>
            </div>
        </div>
    </div>
</div>

<!-- Fund Allocations Modal -->
<?php if ($canFunds): ?>
<div class="modal fade app-form-modal" id="fundModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Fund Utilization &amp; Allocations (<?= date('Y'); ?>)</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <form method="post" action="<?= base_url('social-welfare/fund-allocations/save'); ?>" class="row g-2 mb-3 align-items-end">
                    <?= csrf_field(); ?>
                    <div class="col-md-2"><label class="form-label small">Year</label><input type="number" name="fiscal_year" class="form-control form-control-sm" value="<?= date('Y'); ?>" required></div>
                    <div class="col-md-4"><label class="form-label small">Fund Source</label><input type="text" name="fund_source" class="form-control form-control-sm" placeholder="General Fund - MOOE" required></div>
                    <div class="col-md-3"><label class="form-label small">Allocated (PHP)</label><input type="number" step="0.01" name="allocated_amount" class="form-control form-control-sm" required></div>
                    <div class="col-md-3"><button type="submit" class="btn btn-sm btn-primary w-100">Save Allocation</button></div>
                </form>
                <table class="table table-sm table-bordered">
                    <thead class="table-light"><tr><th>Fund Source</th><th class="text-end">Allocated</th><th class="text-end">Obligated</th><th class="text-end">Disbursed</th><th class="text-end">Available</th></tr></thead>
                    <tbody>
                        <?php foreach ($ledger as $l): ?>
                            <tr>
                                <td><?= esc($l['fund_source']); ?></td>
                                <td class="text-end">₱<?= number_format($l['allocated_amount'], 2); ?></td>
                                <td class="text-end">₱<?= number_format($l['obligated_amount'], 2); ?></td>
                                <td class="text-end">₱<?= number_format($l['disbursed_amount'], 2); ?></td>
                                <td class="text-end fw-bold">₱<?= number_format($l['available_balance'], 2); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>
<?= $this->endSection(); ?>

<?= $this->section('javascript'); ?>
<script <?= csp_script_nonce() ?>>
$(function () {
    const baseUrl = '<?= rtrim(base_url('social-welfare'), '/'); ?>';
    const canIntake = <?= $canIntake ? 'true' : 'false'; ?>;
    const canAssess = <?= $canAssess ? 'true' : 'false'; ?>;
    const canApprove = <?= $canApprove ? 'true' : 'false'; ?>;
    const canDisburse = <?= $canDisburse ? 'true' : 'false'; ?>;
    const ledger = <?= json_encode($ledger); ?>;
    const wfModal = new bootstrap.Modal('#workflowModal');

    $('#in_client_is_ben').on('change', function () {
        $('.rep-field').toggleClass('d-none', $(this).val() === '1');
    });

    $('#in_beneficiary_id').on('change', function () {
        const bid = $(this).val();
        if (!bid) {
            $('#intakeCooldownAlert').addClass('d-none');
            return;
        }
        $.get(baseUrl + '/beneficiaries/' + bid, function (res) {
            if (res.cooldown && !res.cooldown.eligible) {
                $('#intakeCooldownMsg').text(res.cooldown.reason);
                $('#intakeCooldownAlert').removeClass('d-none');
            } else {
                $('#intakeCooldownAlert').addClass('d-none');
            }
        });
    });

    $(document).on('click', '.btn-open-workflow', function () {
        const id = $(this).data('id');
        $.get(baseUrl + '/assistance/' + id, function (res) {
            if (!res.success) return;
            const r = res.request;
            $('#wfModalTitle').text(`${r.control_no} — ${r.status}`);
            $('#wfTransitionForm').attr('action', `${baseUrl}/assistance/${r.id}/transition`);

            $('#wfPrintLinks').html(`
                <a class="btn btn-sm btn-outline-dark" target="_blank" href="${baseUrl}/reports/gis/${r.id}">Print GIS (GF-011)</a>
                <a class="btn btn-sm btn-outline-dark" target="_blank" href="${baseUrl}/reports/ce/${r.id}">Print Certificate of Eligibility (GF-013)</a>
                <a class="btn btn-sm btn-outline-dark" target="_blank" href="${baseUrl}/reports/scsr/${r.id}">Print SCSR</a>
            `);

            $('#wfDetailsBox').html(`
                <div><strong>Beneficiary:</strong> ${$('<div>').text(r.last_name + ', ' + r.first_name).html()} (${$('<div>').text(r.barangay_name || '—').html()})</div>
                <div><strong>Type:</strong> ${$('<div>').text(r.assistance_type).html()} | <strong>Requested:</strong> ₱${Number(r.amount_requested).toFixed(2)} | <strong>Approved:</strong> ₱${Number(r.amount_approved).toFixed(2)}</div>
                <div><strong>Fund Source:</strong> ${$('<div>').text(r.fund_source || '—').html()} | <strong>DV / Voucher:</strong> ${$('<div>').text(r.cash_advance_dv_no || r.voucher_no || '—').html()}</div>
                <div><strong>Remarks:</strong> ${$('<div>').text(r.purpose_remarks || '—').html()}</div>
            `);

            const fields = $('#wfDynamicFields').empty();
            const btns = $('#wfActionButtons').empty();

            if (r.status === 'Draft' && canIntake) {
                fields.append(`<div class="col-12"><div class="form-check"><input class="form-check-input" type="checkbox" name="data_privacy_consented" value="1" ${r.data_privacy_consented == 1 ? 'checked' : ''} required><label class="form-check-label">Data Privacy Consent (RA 10173) Acknowledged</label></div></div>`);
                btns.append(`<button type="submit" class="btn btn-primary" onclick="$('#wf_target_status').val('Intake')">Submit to Intake</button>`);
            } else if (r.status === 'Intake' && canAssess) {
                fields.append(`<div class="col-md-4"><label class="form-label">Recommended Amount (PHP)</label><input type="number" step="0.01" name="amount_approved" class="form-control" value="${r.amount_requested}" required></div>`);
                fields.append(`<div class="col-md-8"><label class="form-label">Assessment Notes</label><input type="text" name="assessment_notes" class="form-control" value="${$('<div>').text(r.assessment_notes || '').html()}"></div>`);
                fields.append(`<div class="col-12"><label class="form-label">Social Case Study Report (SCSR) Narrative (Required if > ₱5,000)</label><textarea name="scsr_narrative" class="form-control" rows="3">${$('<div>').text(r.scsr_narrative || '').html()}</textarea></div>`);
                btns.append(`<button type="submit" class="btn btn-warning" onclick="$('#wf_target_status').val('Assessed')">Complete Assessment</button>`);
            } else if (r.status === 'Assessed' && canApprove) {
                let fundOpts = '<option value="">-- Select Fund Source --</option>';
                ledger.forEach(l => {
                    const sel = r.fund_source === l.fund_source ? 'selected' : '';
                    fundOpts += `<option value="${$('<div>').text(l.fund_source).html()}" ${sel}>${$('<div>').text(l.fund_source).html()} (Avail: ₱${Number(l.available_balance).toFixed(2)})</option>`;
                });
                fields.append(`<div class="col-md-4"><label class="form-label">Approved Amount (PHP)</label><input type="number" step="0.01" name="amount_approved" class="form-control" value="${r.amount_approved}" required></div>`);
                fields.append(`<div class="col-md-8"><label class="form-label">Fund Source</label><select name="fund_source" class="form-select" required>${fundOpts}</select></div>`);
                if (Number(r.amount_approved) > 5000 && !r.scsr_narrative) {
                    fields.append(`<div class="col-12"><label class="form-label text-danger">SCSR Narrative Required (> ₱5,000)</label><textarea name="scsr_narrative" class="form-control" rows="2" required></textarea></div>`);
                }
                fields.append(`<div class="col-12"><label class="form-label small text-muted">Rejection Reason (only if rejecting)</label><input type="text" name="rejected_reason" class="form-control form-control-sm"></div>`);
                btns.append(`<button type="submit" class="btn btn-outline-danger" onclick="$('#wf_target_status').val('Rejected')">Reject</button>`);
                btns.append(`<button type="submit" class="btn btn-primary" onclick="$('#wf_target_status').val('Approved')">Approve &amp; Obligate</button>`);
            } else if (r.status === 'Approved' && canDisburse) {
                fields.append(`<div class="col-md-4"><label class="form-label">Voucher / Check / OR No.</label><input type="text" name="voucher_no" class="form-control" required></div>`);
                fields.append(`<div class="col-md-4"><label class="form-label">Cash Advance DV No.</label><input type="text" name="cash_advance_dv_no" class="form-control" value="${$('<div>').text(r.cash_advance_dv_no || '').html()}"></div>`);
                fields.append(`<div class="col-md-4"><label class="form-label">Refund OR No. (Optional)</label><input type="text" name="or_refund_no" class="form-control"></div>`);
                btns.append(`<button type="submit" class="btn btn-success" onclick="$('#wf_target_status').val('Disbursed')">Confirm Disbursement &amp; Lock</button>`);
            } else if (r.status === 'Disbursed' || r.status === 'Rejected') {
                fields.append(`<div class="col-12"><div class="alert alert-secondary mb-0">This record is locked in <strong>${r.status}</strong> status for COA audit integrity.</div></div>`);
            }

            wfModal.show();
        });
    });
});
</script>
<?= $this->endSection(); ?>
