<?= $this->extend('layouts/main'); ?>

<?= $this->section('content'); ?>
<div class="container-fluid px-0">
    <?= $this->include('budget/partials/_context_bar'); ?>
    <?= $this->include('budget/partials/_lifecycle_stepper'); ?>

    <div class="d-flex flex-wrap justify-content-between align-items-center mb-3 gap-2">
        <h4 class="mb-0 fw-bold">Budget Preparation (LBP Forms 2, 2-A, 3, 4 & 5)</h4>
        <div class="d-flex flex-wrap gap-2">
            <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#modalNewProposal">New Proposal</button>
            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalAddPlantilla">Add Plantilla (LBP 3)</button>
            <button class="btn btn-sm btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#modalAddDebt">Add Debt (LBP 5)</button>
        </div>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-12 col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-semibold">Department Proposals</div>
                <div class="list-group list-group-flush small">
                    <?php if ($proposals === []): ?>
                        <div class="p-3 text-muted">No proposals yet. Click "New Proposal" to start.</div>
                    <?php else: ?>
                        <?php foreach ($proposals as $p): ?>
                            <a href="<?= base_url('budget/preparation?proposal_id=' . (int) $p['id']); ?>" class="list-group-item list-group-item-action <?= ((int) ($selectedProposal['id'] ?? 0) === (int) $p['id']) ? 'active' : ''; ?>">
                                <div class="d-flex justify-content-between">
                                    <strong><?= esc($p['office_name']); ?></strong>
                                    <span class="badge bg-light text-dark"><?= esc($p['status']); ?></span>
                                </div>
                                <small><?= esc($p['proposal_type']); ?></small>
                            </a>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-8">
            <?php if ($selectedProposal !== null): ?>
                <div class="card border-0 shadow-sm mb-3">
                    <div class="card-header bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <span class="fw-semibold">LBP Form 4 — MFO Targets (Zero-Orphan Verification)</span>
                        <div class="d-flex gap-2">
                            <button class="btn btn-sm btn-outline-primary" data-bs-toggle="modal" data-bs-target="#modalAddMfo">Add MFO Target</button>
                            <?php if ($selectedProposal['status'] === 'Draft'): ?>
                                <form method="post" action="<?= base_url('budget/preparation/proposals/' . (int) $selectedProposal['id'] . '/submit'); ?>">
                                    <?= csrf_field(); ?>
                                    <button type="submit" class="btn btn-sm btn-success">Submit to LFC</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="card-body table-responsive">
                        <table class="table table-sm align-middle">
                            <thead><tr><th>MFO Code</th><th>Description & Indicator</th><th>BY Target</th><th>Status</th><th>Action</th></tr></thead>
                            <tbody>
                                <?php foreach ($mfos as $m): ?>
                                    <tr>
                                        <td><?= esc($m['mfo_code']); ?></td>
                                        <td><strong><?= esc($m['mfo_description']); ?></strong><br><small class="text-muted"><?= esc($m['performance_indicator']); ?></small></td>
                                        <td><?= esc($m['budget_year_target']); ?></td>
                                        <td><span class="badge bg-info text-dark"><?= esc($m['status']); ?></span></td>
                                        <td>
                                            <?php if ($m['status'] === 'Draft'): ?>
                                                <form method="post" action="<?= base_url('budget/preparation/mfo/' . (int) $m['id'] . '/verify'); ?>">
                                                    <?= csrf_field(); ?>
                                                    <button class="btn btn-xs btn-outline-success btn-sm">MPDC Verify</button>
                                                </form>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="card border-0 shadow-sm">
                    <div class="card-header bg-white d-flex justify-content-between align-items-center">
                        <span class="fw-semibold">LBP Form 2 / 2-A — UACS Line Items</span>
                        <button class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#modalAddLineItem">Add Line Item</button>
                    </div>
                    <form method="post" action="<?= base_url('budget/preparation/proposals/' . (int) $selectedProposal['id'] . '/lfc-evaluate'); ?>">
                        <?= csrf_field(); ?>
                        <div class="card-body table-responsive">
                            <table class="table table-sm align-middle">
                                <thead>
                                    <tr>
                                        <th>UACS & Object</th>
                                        <th>AIP / MFO</th>
                                        <th class="text-end">Proposed</th>
                                        <th class="text-end">LFC Recommended</th>
                                    </tr>
                                </thead>
                                <tbody style="font-variant-numeric: tabular-nums;">
                                    <?php foreach ($lineItems as $li): ?>
                                        <tr>
                                            <td>
                                                <strong><?= esc($li['uacs_object_code']); ?></strong> <?= esc($li['account_title']); ?>
                                                <?= (int) $li['is_spa_item'] === 1 ? '<span class="badge bg-warning text-dark">SPA</span>' : ''; ?>
                                            </td>
                                            <td><small><?= esc($li['aip_reference_code'] ?? 'SPA'); ?> &middot; <?= esc($li['mfo_code'] ?? '-'); ?></small></td>
                                            <td class="text-end">₱<?= number_format((float) $li['budget_year_proposed'], 2); ?></td>
                                            <td class="text-end" style="width:160px;">
                                                <input type="number" step="0.01" name="lfc_recommended[<?= (int) $li['id']; ?>]" value="<?= esc((string) $li['lfc_recommended']); ?>" class="form-control form-control-sm text-end">
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                        <div class="card-footer bg-white text-end">
                            <button type="submit" class="btn btn-sm btn-success">Save LFC Recommended Column</button>
                        </div>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Plantilla & Indebtedness Summary -->
    <div class="row g-3" id="plantilla">
        <div class="col-12 col-xl-6">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-semibold">LBP Forms 3 & 3-A — Plantilla Schedule (<?= count($plantilla); ?>)</div>
                <div class="card-body table-responsive">
                    <table class="table table-sm">
                        <thead><tr><th>Item No.</th><th>Position / Incumbent</th><th class="text-end">Total PS Cost</th></tr></thead>
                        <tbody style="font-variant-numeric: tabular-nums;">
                            <?php foreach ($plantilla as $pl): ?>
                                <tr>
                                    <td><?= esc($pl['item_no_new'] ?: ($pl['item_no_old'] ?? '-')); ?></td>
                                    <td><?= esc($pl['position_title']); ?> <small class="text-muted">(<?= esc($pl['incumbent_name'] ?: 'Vacant'); ?>)</small></td>
                                    <td class="text-end">₱<?= number_format((float) $pl['total_ps_cost'], 2); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
        <div class="col-12 col-xl-6" id="indebtedness">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white fw-semibold">LBP Form 5 — Statement of Indebtedness (<?= count($debts); ?>)</div>
                <div class="card-body table-responsive">
                    <table class="table table-sm">
                        <thead><tr><th>Creditor</th><th class="text-end">Due Principal + Interest</th><th class="text-end">Balance</th></tr></thead>
                        <tbody style="font-variant-numeric: tabular-nums;">
                            <?php foreach ($debts as $d): ?>
                                <tr>
                                    <td><?= esc($d['creditor']); ?></td>
                                    <td class="text-end">₱<?= number_format((float) $d['due_principal'] + (float) $d['due_interest'], 2); ?></td>
                                    <td class="text-end">₱<?= number_format((float) $d['remaining_principal_balance'], 2); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal: New Proposal -->
<div class="modal fade app-form-modal" id="modalNewProposal" tabindex="-1" aria-labelledby="modalNewProposalLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-md-down">
        <form method="post" action="<?= base_url('budget/preparation/proposals/store'); ?>" class="modal-content">
            <?= csrf_field(); ?>
            <div class="modal-header"><h5 class="modal-title" id="modalNewProposalLabel">New Department Budget Proposal</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-3">
                <div class="col-md-8">
                    <label class="form-label">Department / Office</label>
                    <select name="department_id" class="form-select" required>
                        <?php foreach ($offices as $o): ?>
                            <option value="<?= (int) $o['id']; ?>"><?= esc($o['office_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4">
                    <label class="form-label">Type</label>
                    <select name="proposal_type" class="form-select"><option value="ANNUAL">ANNUAL</option><option value="SUPPLEMENTAL">SUPPLEMENTAL</option></select>
                </div>
                <div class="col-12"><label class="form-label">Mandate (LBP Form 4)</label><textarea name="mandate" class="form-control" rows="2"></textarea></div>
                <div class="col-md-6"><label class="form-label">Vision</label><textarea name="vision" class="form-control" rows="2"></textarea></div>
                <div class="col-md-6"><label class="form-label">Mission</label><textarea name="mission" class="form-control" rows="2"></textarea></div>
                <div class="col-12"><label class="form-label">Organizational Outcome</label><textarea name="organizational_outcome" class="form-control" rows="2"></textarea></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Create Proposal</button></div>
        </form>
    </div>
</div>

<!-- Modal: Add MFO -->
<div class="modal fade app-form-modal" id="modalAddMfo" tabindex="-1" aria-labelledby="modalAddMfoLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-md-down">
        <form method="post" action="<?= base_url('budget/preparation/mfo/store'); ?>" class="modal-content">
            <?= csrf_field(); ?>
            <input type="hidden" name="proposal_id" value="<?= (int) ($selectedProposal['id'] ?? 0); ?>">
            <div class="modal-header"><h5 class="modal-title" id="modalAddMfoLabel">Add LBP Form 4 MFO Target</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-3">
                <div class="col-md-8">
                    <label class="form-label">Linked AIP Item</label>
                    <select name="aip_item_id" class="form-select" required>
                        <?php foreach ($aipItems as $a): ?>
                            <option value="<?= (int) $a['id']; ?>"><?= esc($a['aip_reference_code']); ?> — <?= esc($a['ppa_description']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4"><label class="form-label">MFO Code</label><input type="text" name="mfo_code" class="form-control" required placeholder="MFO-01"></div>
                <div class="col-12"><label class="form-label">MFO Description</label><input type="text" name="mfo_description" class="form-control" required></div>
                <div class="col-md-8"><label class="form-label">Performance Indicator</label><input type="text" name="performance_indicator" class="form-control" required></div>
                <div class="col-md-4"><label class="form-label">Budget Year Target</label><input type="text" name="budget_year_target" class="form-control" required></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Save MFO</button></div>
        </form>
    </div>
</div>

<!-- Modal: Add Line Item -->
<div class="modal fade app-form-modal" id="modalAddLineItem" tabindex="-1" aria-labelledby="modalAddLineItemLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-md-down">
        <form method="post" action="<?= base_url('budget/preparation/line-items/store'); ?>" class="modal-content">
            <?= csrf_field(); ?>
            <input type="hidden" name="proposal_id" value="<?= (int) ($selectedProposal['id'] ?? 0); ?>">
            <div class="modal-header"><h5 class="modal-title" id="modalAddLineItemLabel">Add Budget Line Item (LBP Form 2 / 2-A)</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-3">
                <div class="col-md-6">
                    <label class="form-label">AIP Reference</label>
                    <select name="aip_item_id" class="form-select">
                        <option value="">-- Select AIP --</option>
                        <?php foreach ($aipItems as $a): ?>
                            <option value="<?= (int) $a['id']; ?>"><?= esc($a['aip_reference_code']); ?> (<?= esc($a['funding_source']); ?>)</option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-6">
                    <label class="form-label">MFO Target</label>
                    <select name="mfo_target_id" class="form-select">
                        <option value="">-- Select MFO --</option>
                        <?php foreach ($mfos as $m): ?>
                            <option value="<?= (int) $m['id']; ?>"><?= esc($m['mfo_code']); ?> — <?= esc($m['mfo_description']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-8">
                    <label class="form-label">UACS Account Code</label>
                    <select name="account_code_id" class="form-select" required>
                        <?php foreach ($accountCodes as $ac): ?>
                            <option value="<?= (int) $ac['id']; ?>">[<?= esc($ac['expense_class']); ?>] <?= esc($ac['uacs_object_code']); ?> — <?= esc($ac['account_title']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-md-4"><label class="form-label">Proposed Amount (PHP)</label><input type="number" step="0.01" name="budget_year_proposed" class="form-control" required></div>
                <div class="col-md-4"><label class="form-label">SPA Item?</label><select name="is_spa_item" class="form-select"><option value="0">No (LBP 2)</option><option value="1">Yes (LBP 2-A)</option></select></div>
                <div class="col-md-4">
                    <label class="form-label">SPA Category</label>
                    <select name="spa_category" class="form-select">
                        <option value="">None</option>
                        <option value="20_DF">20% Development Fund</option>
                        <option value="LDRRMF_QRF">LDRRMF - QRF (30%)</option>
                        <option value="LDRRMF_MITIGATION">LDRRMF - Mitigation (70%)</option>
                        <option value="AID_BARANGAY">Aid to Barangays</option>
                        <option value="SC_PWD">Senior Citizens & PWD</option>
                        <option value="LCPC">LCPC (1%)</option>
                        <option value="DEBT_SERVICE">Debt Service</option>
                        <option value="OTHER_SPA">Other SPA</option>
                    </select>
                </div>
                <div class="col-md-4"><label class="form-label">Discretionary?</label><select name="is_discretionary" class="form-select"><option value="0">No</option><option value="1">Yes (Mayor 2% RPT Cap)</option></select></div>
                <div class="col-12"><label class="form-label">Justification</label><textarea name="justification_notes" class="form-control" rows="2"></textarea></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Save Line Item</button></div>
        </form>
    </div>
</div>

<!-- Modal: Add Plantilla -->
<div class="modal fade app-form-modal" id="modalAddPlantilla" tabindex="-1" aria-labelledby="modalAddPlantillaLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable modal-fullscreen-md-down">
        <form method="post" action="<?= base_url('budget/preparation/plantilla/store'); ?>" class="modal-content">
            <?= csrf_field(); ?>
            <div class="modal-header"><h5 class="modal-title" id="modalAddPlantillaLabel">Add Plantilla Position (LBP Forms 3 & 3-A)</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-3">
                <div class="col-md-4"><label class="form-label">Department</label><select name="department_id" class="form-select"><?php foreach ($offices as $o): ?><option value="<?= (int) $o['id']; ?>"><?= esc($o['office_name']); ?></option><?php endforeach; ?></select></div>
                <div class="col-md-4"><label class="form-label">Position Title</label><input type="text" name="position_title" class="form-control" required></div>
                <div class="col-md-4"><label class="form-label">Incumbent (blank = Vacant)</label><input type="text" name="incumbent_name" class="form-control"></div>
                <div class="col-md-3"><label class="form-label">Item No. (New)</label><input type="text" name="item_no_new" class="form-control"></div>
                <div class="col-md-3"><label class="form-label">Proposed SG</label><input type="number" name="proposed_sg" class="form-control" value="11"></div>
                <div class="col-md-3"><label class="form-label">Proposed Annual Salary</label><input type="number" step="0.01" name="proposed_annual_salary" class="form-control" required></div>
                <div class="col-md-3"><label class="form-label">Waived PS (Sec. 325)?</label><select name="is_waived_ps" class="form-select"><option value="0">No</option><option value="1">Yes (Magna Carta/Terminal)</option></select></div>
                <div class="col-md-3"><label class="form-label">PERA</label><input type="number" step="0.01" name="pera" class="form-control" value="24000"></div>
                <div class="col-md-3"><label class="form-label">Clothing</label><input type="number" step="0.01" name="clothing_allowance" class="form-control" value="7000"></div>
                <div class="col-md-3"><label class="form-label">Mid-Year + Year-End</label><input type="number" step="0.01" name="mid_year_bonus" class="form-control" value="0"></div>
                <div class="col-md-3"><label class="form-label">GSIS Share</label><input type="number" step="0.01" name="gsis_share" class="form-control" value="0"></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Save Plantilla Item</button></div>
        </form>
    </div>
</div>

<!-- Modal: Add Indebtedness -->
<div class="modal fade app-form-modal" id="modalAddDebt" tabindex="-1" aria-labelledby="modalAddDebtLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-md-down">
        <form method="post" action="<?= base_url('budget/preparation/indebtedness/store'); ?>" class="modal-content">
            <?= csrf_field(); ?>
            <div class="modal-header"><h5 class="modal-title" id="modalAddDebtLabel">Add Indebtedness Record (LBP Form 5)</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-3">
                <div class="col-md-6"><label class="form-label">Creditor</label><input type="text" name="creditor" class="form-control" required></div>
                <div class="col-md-3"><label class="form-label">Date Contracted</label><input type="date" name="date_contracted" class="form-control" required></div>
                <div class="col-md-3"><label class="form-label">Term (Years)</label><input type="number" name="term_years" class="form-control" value="10" required></div>
                <div class="col-md-4"><label class="form-label">Principal Amount</label><input type="number" step="0.01" name="principal_amount" class="form-control" required></div>
                <div class="col-md-4"><label class="form-label">Due Principal (BY)</label><input type="number" step="0.01" name="due_principal" class="form-control" required></div>
                <div class="col-md-4"><label class="form-label">Due Interest (BY)</label><input type="number" step="0.01" name="due_interest" class="form-control" required></div>
                <div class="col-md-4"><label class="form-label">Remaining Balance</label><input type="number" step="0.01" name="remaining_principal_balance" class="form-control" required></div>
                <div class="col-md-8"><label class="form-label">Purpose</label><input type="text" name="purpose" class="form-control" required></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Save Debt Record</button></div>
        </form>
    </div>
</div>
<?= $this->endSection(); ?>
