<?= $this->extend('layouts/main') ?>
<?= $this->section('content') ?>
<?= $this->include('legislative/_nav') ?>

<div class="card border-0 shadow-sm mb-3">
    <div class="card-body">
        <form method="get" action="<?= site_url('sb-legislative/measures') ?>" class="row g-2 align-items-end">
            <div class="col-md-3">
                <label class="form-label small">Search</label>
                <input type="text" name="q" value="<?= esc($filterSearch ?? '') ?>" class="form-control form-control-sm" placeholder="Docket no., enacted no., title...">
            </div>
            <div class="col-md-2">
                <label class="form-label small">Type</label>
                <select name="type" class="form-select form-select-sm">
                    <option value="">All Types</option>
                    <option value="Ordinance" <?= ($filterType ?? '') === 'Ordinance' ? 'selected' : '' ?>>Ordinance</option>
                    <option value="Resolution" <?= ($filterType ?? '') === 'Resolution' ? 'selected' : '' ?>>Resolution</option>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label small">Status</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">All Statuses</option>
                    <?php foreach (['DRAFT','DOCKETED','FIRST_READING','IN_COMMITTEE','CALENDARED_2ND','SECOND_READING','THIRD_READING','ADOPTED','TRANSMITTED_MAYOR','MAYOR_APPROVED','VETOED','VETO_OVERRIDE_PASSED','LAPSED_INTO_LAW','TRANSMITTED_SP','SP_REVIEWED','VALID_BY_LAPSE','POSTING_PERIOD','ENACTED_EFFECTIVE','ARCHIVED','RETURNED_INVALIDATED'] as $st): ?>
                        <option value="<?= esc($st) ?>" <?= ($filterStatus ?? '') === $st ? 'selected' : '' ?>><?= esc($st) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-4 d-flex gap-2 justify-content-end">
                <button type="submit" class="btn btn-sm btn-outline-primary">Filter</button>
                <a href="<?= site_url('sb-legislative/measures') ?>" class="btn btn-sm btn-outline-secondary">Reset</a>
                <button type="button" class="btn btn-sm btn-primary" data-bs-toggle="modal" data-bs-target="#createMeasureModal">+ Draft Measure</button>
            </div>
        </form>
    </div>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-hover align-middle data-table">
                <thead>
                    <tr>
                        <th>Docket No.</th>
                        <th>Enacted No.</th>
                        <th>Type</th>
                        <th>Title &amp; Flags</th>
                        <th>Status</th>
                        <th>Created By</th>
                        <th class="actions-column">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($measures as $m): ?>
                        <tr>
                            <td class="fw-semibold"><?= esc($m['docket_no'] ?: 'DRAFT #' . $m['id']) ?></td>
                            <td><?= esc($m['enacted_no'] ?: '—') ?></td>
                            <td><?= esc($m['type']) ?></td>
                            <td>
                                <div><?= esc($m['title']) ?></div>
                                <div class="d-flex flex-wrap gap-1 mt-1">
                                    <?php if ((int) $m['is_urgent'] === 1): ?><span class="badge bg-danger">URGENT</span><?php endif; ?>
                                    <?php if ((int) $m['is_appropriation'] === 1): ?><span class="badge bg-warning text-dark">Appropriation</span><?php endif; ?>
                                    <?php if ((int) $m['is_penal'] === 1): ?><span class="badge bg-dark">Penal</span><?php endif; ?>
                                    <?php if ((int) $m['is_tax'] === 1): ?><span class="badge bg-info text-dark">Tax/Revenue</span><?php endif; ?>
                                </div>
                            </td>
                            <td><span class="badge bg-secondary"><?= esc($m['status']) ?></span></td>
                            <td class="small"><?= esc($m['creator_name'] ?? '—') ?></td>
                            <td>
                                <div class="btn-group btn-group-sm">
                                    <a href="<?= site_url('sb-legislative/measures/' . $m['id']) ?>" class="btn btn-outline-primary">View</a>
                                    <a href="<?= site_url('sb-legislative/measures/' . $m['id'] . '/edit') ?>" class="btn btn-outline-secondary">Edit</a>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Create Measure Modal -->
<div class="modal fade app-form-modal" id="createMeasureModal" tabindex="-1" aria-labelledby="createMeasureModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable modal-fullscreen-md-down">
        <div class="modal-content">
            <form method="post" action="<?= site_url('sb-legislative/measures/store') ?>">
                <?= csrf_field() ?>
                <div class="modal-header">
                    <h5 class="modal-title" id="createMeasureModalLabel">Draft New Legislative Measure</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-4">
                            <label class="form-label">Measure Type <span class="text-danger">*</span></label>
                            <select name="type" class="form-select" required>
                                <option value="Ordinance">Ordinance</option>
                                <option value="Resolution">Resolution</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Principal Author / Endorser <span class="text-danger">*</span></label>
                            <select name="principal_user_id" class="form-select" required>
                                <?php foreach ($users as $u): ?>
                                    <option value="<?= (int) $u['id'] ?>" <?= (int) $u['id'] === (int) ($currentUserId ?? 0) ? 'selected' : '' ?>>
                                        <?= esc($u['fullname']) ?> (<?= esc($u['username']) ?>)
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Sponsorship Role</label>
                            <select name="author_role" class="form-select">
                                <option value="Principal">Principal Author</option>
                                <option value="Executive_Endorsement">Executive Endorsement (Mayor)</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Measure Title <span class="text-danger">*</span></label>
                            <textarea name="title" rows="2" class="form-control" required placeholder="AN ORDINANCE ENACTING ..."></textarea>
                        </div>
                        <div class="col-12">
                            <div class="d-flex flex-wrap gap-3">
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="is_appropriation" value="1" id="createApprop">
                                    <label class="form-check-label" for="createApprop">Appropriation (Requires Majority of All Members)</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="is_penal" value="1" id="createPenal">
                                    <label class="form-check-label" for="createPenal">Penal Provision (Requires Newspaper Publication)</label>
                                </div>
                                <div class="form-check">
                                    <input class="form-check-input" type="checkbox" name="is_tax" value="1" id="createTax">
                                    <label class="form-check-label" for="createTax">Tax / Revenue / Loan (Requires 2/3 Supermajority &amp; Publication)</label>
                                </div>
                            </div>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Measure Body (HTML) <span class="text-danger">*</span></label>
                            <textarea name="body_html" rows="8" class="form-control font-monospace" required placeholder="<p><strong>SECTION 1. Title.</strong> ...</p>"></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label">Co-Authors (Optional)</label>
                            <select name="co_authors[]" class="form-select" multiple size="3">
                                <?php foreach ($users as $u): ?>
                                    <option value="<?= (int) $u['id'] ?>"><?= esc($u['fullname']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Draft</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
