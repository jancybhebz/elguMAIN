<?= $this->extend('layouts/main'); ?>

<?= $this->section('content'); ?>
<div class="container-fluid px-0">
    <?= $this->include('budget/partials/_context_bar'); ?>

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <h4 class="mb-0 fw-bold">Budget Settings, AIP Registry & UACS Chart</h4>
        <div class="d-flex gap-2">
            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#modalNewFy">New Fiscal Year</button>
            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalNewAip">Register AIP Item</button>
            <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modalNewUacs">Add UACS Code</button>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-12 col-xl-6" id="aip">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-semibold">AIP Registry (<?= count($aipItems); ?>)</div>
                <div class="card-body table-responsive">
                    <table class="table table-sm data-table">
                        <thead><tr><th>AIP Code</th><th>Office / PPA</th><th>Source</th><th class="text-end">Ceiling</th></tr></thead>
                        <tbody style="font-variant-numeric: tabular-nums;">
                            <?php foreach ($aipItems as $a): ?>
                                <tr>
                                    <td><strong><?= esc($a['aip_reference_code']); ?></strong></td>
                                    <td><small><?= esc($a['office_name'] ?? ''); ?></small><br><?= esc($a['ppa_description']); ?></td>
                                    <td><span class="badge bg-light text-dark border"><?= esc($a['funding_source']); ?></span></td>
                                    <td class="text-end">₱<?= number_format((float) $a['aip_total_amount'], 2); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-12 col-xl-6" id="uacs">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-semibold">UACS Object Codes (<?= count($accountCodes); ?>)</div>
                <div class="card-body table-responsive">
                    <table class="table table-sm data-table">
                        <thead><tr><th>UACS Code</th><th>Title</th><th>Class</th><th>Flags</th></tr></thead>
                        <tbody>
                            <?php foreach ($accountCodes as $ac): ?>
                                <tr>
                                    <td><strong><?= esc($ac['uacs_object_code']); ?></strong></td>
                                    <td><?= esc($ac['account_title']); ?></td>
                                    <td><span class="badge bg-primary-subtle text-primary"><?= esc($ac['expense_class']); ?></span></td>
                                    <td>
                                        <?= (int) $ac['is_waived_ps'] === 1 ? '<span class="badge bg-success">Waived PS</span>' : ''; ?>
                                        <?= (int) $ac['is_20df_prohibited'] === 1 ? '<span class="badge bg-danger">20%DF Blocked</span>' : ''; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal: New Fiscal Year -->
<div class="modal fade app-form-modal" id="modalNewFy" tabindex="-1" aria-labelledby="modalNewFyLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-md-down">
        <form method="post" action="<?= base_url('budget/settings/fiscal-year/store'); ?>" class="modal-content">
            <?= csrf_field(); ?>
            <div class="modal-header"><h5 class="modal-title" id="modalNewFyLabel">Create Fiscal Year</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-3">
                <div class="col-md-4"><label class="form-label">Fiscal Year</label><input type="number" name="fiscal_year" class="form-control" value="<?= date('Y') + 1; ?>" required></div>
                <div class="col-md-4"><label class="form-label">Income Class</label><select name="income_class" class="form-select"><option value="1st">1st</option><option value="2nd">2nd</option><option value="3rd">3rd</option><option value="4th" selected>4th</option><option value="5th">5th</option><option value="6th">6th</option></select></div>
                <div class="col-md-4"><label class="form-label">Barangay Count</label><input type="number" name="barangay_count" class="form-control" value="9" required></div>
                <div class="col-md-4"><label class="form-label">Prior Year Regular Income</label><input type="number" step="0.01" name="prior_year_regular_income" class="form-control" required></div>
                <div class="col-md-4"><label class="form-label">Prior Year Actual RPT</label><input type="number" step="0.01" name="prior_year_actual_rpt" class="form-control" required></div>
                <div class="col-md-4"><label class="form-label">NTA Share Amount</label><input type="number" step="0.01" name="nta_share_amount" class="form-control" required></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Save Fiscal Year</button></div>
        </form>
    </div>
</div>

<!-- Modal: New AIP -->
<div class="modal fade app-form-modal" id="modalNewAip" tabindex="-1" aria-labelledby="modalNewAipLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-md-down">
        <form method="post" action="<?= base_url('budget/settings/aip/store'); ?>" class="modal-content">
            <?= csrf_field(); ?>
            <div class="modal-header"><h5 class="modal-title" id="modalNewAipLabel">Register AIP Item</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-3">
                <div class="col-md-6"><label class="form-label">Department</label><select name="department_id" class="form-select" required><?php foreach ($offices as $o): ?><option value="<?= (int) $o['id']; ?>"><?= esc($o['office_name']); ?></option><?php endforeach; ?></select></div>
                <div class="col-md-6"><label class="form-label">AIP Reference Code</label><input type="text" name="aip_reference_code" class="form-control" required placeholder="1000-000-3-1-01-001-001"></div>
                <div class="col-md-4"><label class="form-label">Sector Code</label><select name="sector_code" class="form-select"><option value="1000">1000 - General Public</option><option value="3000">3000 - Social</option><option value="8000">8000 - Economic</option><option value="9000">9000 - Other</option></select></div>
                <div class="col-md-4"><label class="form-label">Funding Source</label><select name="funding_source" class="form-select"><option value="GF">General Fund</option><option value="20_DF">20% Development Fund</option><option value="LDRRMF">LDRRMF</option><option value="SEF">SEF</option><option value="TF">Trust Fund</option></select></div>
                <div class="col-md-4"><label class="form-label">PPA Type</label><select name="ppa_type" class="form-select"><option value="PROGRAM">PROGRAM</option><option value="PROJECT">PROJECT</option><option value="ACTIVITY" selected>ACTIVITY</option></select></div>
                <div class="col-12"><label class="form-label">PPA Description</label><input type="text" name="ppa_description" class="form-control" required></div>
                <div class="col-md-4"><label class="form-label">PS Ceiling</label><input type="number" step="0.01" name="aip_ps_ceiling" class="form-control" value="0"></div>
                <div class="col-md-4"><label class="form-label">MOOE Ceiling</label><input type="number" step="0.01" name="aip_mooe_ceiling" class="form-control" value="0"></div>
                <div class="col-md-4"><label class="form-label">CO Ceiling</label><input type="number" step="0.01" name="aip_co_ceiling" class="form-control" value="0"></div>
                <div class="col-md-6"><div class="form-check mt-2"><input class="form-check-input" type="checkbox" name="is_gad_tagged" value="1" id="chkGad"><label class="form-check-label" for="chkGad">GAD Tagged</label></div></div>
                <div class="col-md-6"><label class="form-label">GAD Attributed Amount</label><input type="number" step="0.01" name="gad_attributed_amount" class="form-control" value="0"></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Save AIP</button></div>
        </form>
    </div>
</div>

<!-- Modal: New UACS -->
<div class="modal fade app-form-modal" id="modalNewUacs" tabindex="-1" aria-labelledby="modalNewUacsLabel" aria-hidden="true">
    <div class="modal-dialog modal-md modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
        <form method="post" action="<?= base_url('budget/settings/uacs/store'); ?>" class="modal-content">
            <?= csrf_field(); ?>
            <div class="modal-header"><h5 class="modal-title" id="modalNewUacsLabel">Add UACS Object Code</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2"><label class="form-label">UACS Object Code</label><input type="text" name="uacs_object_code" class="form-control" required placeholder="5-02-99-990"></div>
                <div class="mb-2"><label class="form-label">Account Title</label><input type="text" name="account_title" class="form-control" required></div>
                <div class="mb-2"><label class="form-label">Expense Class</label><select name="expense_class" class="form-select"><option value="PS">PS</option><option value="MOOE">MOOE</option><option value="CO">CO</option><option value="FE">FE</option></select></div>
                <div class="mb-2"><label class="form-label">Major Account Group</label><input type="text" name="major_account_group" class="form-control" required></div>
                <div class="form-check"><input class="form-check-input" type="checkbox" name="is_waived_ps" value="1" id="chkWaived"><label class="form-check-label" for="chkWaived">Waived PS (excluded from 45%/55% cap)</label></div>
                <div class="form-check"><input class="form-check-input" type="checkbox" name="is_20df_prohibited" value="1" id="chk20df"><label class="form-check-label" for="chk20df">Prohibited under 20% DF (JMC No. 1)</label></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Save UACS</button></div>
        </form>
    </div>
</div>
<?= $this->endSection(); ?>
