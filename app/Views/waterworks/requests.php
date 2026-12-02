<?= $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="app-page">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">Waterworks Operations</div>
            <h1 class="app-header__title">Service requests</h1>
        </div>
        <div class="app-header__actions">
            <button class="btn btn-primary" type="button" data-bs-toggle="modal" data-bs-target="#serviceRequestModal">
                <i data-feather="plus" aria-hidden="true"></i>
                <span>New service request</span>
            </button>
        </div>
    </header>

    <?= $this->include('waterworks/_nav'); ?>

    <form class="app-filter-bar" method="get">
        <div style="min-width:220px">
            <label class="visually-hidden" for="status">Filter status</label>
            <select class="form-select" id="status" name="status">
                <option value="">All request stages</option>
                <?php foreach (['pending_building_inspection', 'pending_waterworks_inspection', 'pending_engineer_approval', 'pending_for_payment', 'ready', 'finished'] as $status): ?>
                    <option value="<?= esc($status); ?>" <?= ($_GET['status'] ?? '') === $status ? 'selected' : ''; ?>><?= esc(ucwords(str_replace('_', ' ', $status))); ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="flex-grow-1" style="max-width:320px">
            <label class="visually-hidden" for="q">Search</label>
            <input class="form-control" id="q" name="q" value="<?= esc($_GET['q'] ?? ''); ?>" placeholder="Request, account, or consumer">
        </div>
        <button class="btn btn-outline-primary" type="submit">
            <i data-feather="filter" aria-hidden="true"></i>
            <span>Filter</span>
        </button>
    </form>

    <section class="app-card">
        <div class="table-responsive">
            <table class="table table-hover align-middle">
                <thead>
                    <tr>
                        <th>Request</th>
                        <th>Consumer</th>
                        <th>Service</th>
                        <th>Current stage</th>
                        <th>Submitted</th>
                        <th class="text-end actions-column">Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($requests as $r): ?>
                        <tr>
                            <td>
                                <span class="fw-semibold"><?= esc($r['request_number']); ?></span>
                                <div class="small text-secondary"><?= esc($r['customer_id']); ?></div>
                            </td>
                            <td>
                                <?= esc($r['last_name'] . ', ' . $r['first_name']); ?>
                                <div class="small text-secondary"><?= esc($r['contact_number']); ?></div>
                            </td>
                            <td><?= esc(ucwords(str_replace('_', ' ', $r['type_of_service']))); ?></td>
                            <td><span class="badge text-bg-light border"><?= esc(ucwords(str_replace('_', ' ', $r['status']))); ?></span></td>
                            <td class="text-secondary small"><?= esc($r['created_at']); ?></td>
                            <td class="text-end">
                                <?php $stage = ['pending_building_inspection' => 'building', 'pending_waterworks_inspection' => 'waterworks', 'pending_engineer_approval' => 'engineer'][$r['status']] ?? null; ?>
                                <?php if ($stage !== null): ?>
                                    <div class="app-table-actions">
                                        <form method="post" action="<?= base_url('waterworks/requests/' . $r['id'] . '/' . $stage . '/approve'); ?>">
                                            <?= csrf_field(); ?>
                                            <button class="btn btn-sm btn-outline-success" type="submit">
                                                <i data-feather="check" aria-hidden="true"></i>
                                                <span>Approve</span>
                                            </button>
                                        </form>
                                        <form method="post" action="<?= base_url('waterworks/requests/' . $r['id'] . '/' . $stage . '/reject'); ?>">
                                            <?= csrf_field(); ?>
                                            <button class="btn btn-sm btn-outline-danger" type="submit">
                                                <i data-feather="corner-up-left" aria-hidden="true"></i>
                                                <span>Return</span>
                                            </button>
                                        </form>
                                    </div>
                                <?php elseif ($r['status'] === 'pending_for_payment'): ?>
                                    <form class="d-inline-flex flex-wrap justify-content-end gap-1" method="post" action="<?= base_url('waterworks/requests/' . $r['id'] . '/payment'); ?>">
                                        <?= csrf_field(); ?>
                                        <input class="form-control form-control-sm" name="or_no" placeholder="Receipt no." required style="max-width:125px">
                                        <input class="form-control form-control-sm" name="payment_amount" type="number" min="0.01" step="0.01" placeholder="Amount" required style="max-width:100px">
                                        <input class="form-control form-control-sm" name="remarks" placeholder="Note" maxlength="500" style="max-width:110px">
                                        <button class="btn btn-sm btn-primary" type="submit">
                                            <i data-feather="dollar-sign" aria-hidden="true"></i>
                                            <span>Record payment</span>
                                        </button>
                                    </form>
                                <?php elseif ($r['status'] === 'ready'): ?>
                                    <a class="btn btn-sm btn-outline-primary" href="<?= base_url('waterworks/work-orders'); ?>">
                                        <i data-feather="tool" aria-hidden="true"></i>
                                        <span>Work order</span>
                                    </a>
                                <?php else: ?>
                                    <span class="text-secondary">—</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if ($requests === []): ?>
                        <tr><td colspan="6" class="text-secondary">No service requests found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </section>
</div>

<div class="modal fade app-form-modal" id="serviceRequestModal" tabindex="-1" aria-labelledby="serviceRequestModalTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <div class="app-eyebrow">Waterworks Services</div>
                    <h2 class="modal-title fs-5" id="serviceRequestModalTitle">New service request</h2>
                </div>
                <button class="btn-close" type="button" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form method="post" action="<?= base_url('waterworks/requests'); ?>">
                <?= csrf_field(); ?>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="account_number">Consumer account</label>
                            <input class="form-control" id="account_number" name="account_number" required>
                        </div>
                        <div class="col-12 col-md-6">
                            <label class="form-label" for="type_of_service">Service type</label>
                            <select class="form-select" id="type_of_service" name="type_of_service" required>
                                <?php foreach ($types as $key => $label): ?>
                                    <option value="<?= esc($key); ?>"><?= esc($label); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="remarks">Remarks</label>
                            <textarea class="form-control" id="remarks" name="remarks" maxlength="1000" rows="3"></textarea>
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="landmarks">Location / landmark</label>
                            <input class="form-control" id="landmarks" name="landmarks" maxlength="255">
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-outline-secondary" type="button" data-bs-dismiss="modal">Cancel</button>
                    <button class="btn btn-primary" type="submit">
                        <i data-feather="send" aria-hidden="true"></i>
                        <span>Submit request</span>
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection(); ?>
