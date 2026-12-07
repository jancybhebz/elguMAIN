<?php $this->extend('layouts/main'); ?>

<?= $this->section('content'); ?>
<?php
$suppliers   = is_array($suppliers ?? null) ? $suppliers : [];
$filters     = is_array($filters ?? null) ? $filters : [];
$permissions = is_array($procurementPermissions ?? null) ? $procurementPermissions : [];
$userRoles   = is_array($userRoles ?? null) ? $userRoles : [];

$canManage = in_array('suppliers.manage', $permissions, true)
    || in_array('administrator', $userRoles, true)
    || in_array('bac_secretariat', $userRoles, true)
    || in_array('gso', $userRoles, true);
?>
<div class="app-page" x-data="supplierRegistry()">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">RA 12009 (NGPA) &bull; Accredited Suppliers</div>
            <h1 class="app-header__title">Suppliers Registry (PhilGEPS)</h1>
        </div>
        <div class="app-header__actions d-flex flex-wrap gap-2">
            <a class="btn btn-outline-secondary" href="<?= base_url('procurement/awards'); ?>">Notice of Award (NOA)</a>
            <?php if ($canManage): ?>
                <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#supplierFormModal" @click="openCreate()">
                    <i data-feather="plus" aria-hidden="true"></i>
                    <span>Register Supplier</span>
                </button>
            <?php endif; ?>
        </div>
    </header>

    <div class="row g-3 mb-3">
        <div class="col-4">
            <div class="card shadow-sm h-100">
                <div class="card-body py-2 px-3">
                    <div class="text-muted small">Active Suppliers</div>
                    <div class="fs-5 fw-bold text-success"><?= (int) ($activeCount ?? 0); ?></div>
                </div>
            </div>
        </div>
        <div class="col-4">
            <div class="card shadow-sm h-100">
                <div class="card-body py-2 px-3">
                    <div class="text-muted small">PhilGEPS Platinum</div>
                    <div class="fs-5 fw-bold text-primary"><?= (int) ($platinumCount ?? 0); ?></div>
                </div>
            </div>
        </div>
        <div class="col-4">
            <div class="card shadow-sm h-100">
                <div class="card-body py-2 px-3">
                    <div class="text-muted small">Blacklisted</div>
                    <div class="fs-5 fw-bold text-danger"><?= (int) ($blacklistedCount ?? 0); ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="card shadow-sm mb-3">
        <div class="card-body">
            <form method="get" action="<?= base_url('procurement/suppliers'); ?>" class="row g-2 align-items-end">
                <div class="col-md-5">
                    <label class="form-label small mb-1" for="filter_search">Search Supplier / PhilGEPS / TIN</label>
                    <input type="text" class="form-control form-control-sm" id="filter_search" name="search"
                           value="<?= esc((string) ($filters['search'] ?? '')); ?>" placeholder="Name, Trade Name, PhilGEPS, TIN">
                </div>
                <div class="col-md-3">
                    <label class="form-label small mb-1" for="filter_membership">PhilGEPS Membership</label>
                    <select class="form-select form-select-sm" id="filter_membership" name="membership">
                        <option value="">All Types</option>
                        <option value="Platinum" <?= ($filters['membership'] ?? '') === 'Platinum' ? 'selected' : ''; ?>>Platinum</option>
                        <option value="Red" <?= ($filters['membership'] ?? '') === 'Red' ? 'selected' : ''; ?>>Red</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <label class="form-label small mb-1" for="filter_blacklisted">Status</label>
                    <select class="form-select form-select-sm" id="filter_blacklisted" name="blacklisted">
                        <option value="">All</option>
                        <option value="0" <?= ($filters['blacklisted'] ?? '') === '0' ? 'selected' : ''; ?>>Active</option>
                        <option value="1" <?= ($filters['blacklisted'] ?? '') === '1' ? 'selected' : ''; ?>>Blacklisted</option>
                    </select>
                </div>
                <div class="col-md-2 d-flex gap-1">
                    <button type="submit" class="btn btn-sm btn-primary w-100">Filter</button>
                    <a href="<?= base_url('procurement/suppliers'); ?>" class="btn btn-sm btn-outline-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>

    <div class="card shadow-sm">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>Supplier / Trade Name</th>
                        <th>PhilGEPS Reg. No.</th>
                        <th>TIN / Mayor's Permit</th>
                        <th>Contact Person</th>
                        <th>Status</th>
                        <?php if ($canManage): ?>
                            <th class="text-end">Actions</th>
                        <?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if ($suppliers === []): ?>
                        <tr>
                            <td colspan="<?= $canManage ? 6 : 5; ?>" class="text-center text-muted py-4">No suppliers found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($suppliers as $row): ?>
                            <?php $isBlacklisted = (int) ($row['is_blacklisted'] ?? 0) === 1; ?>
                            <tr class="<?= $isBlacklisted ? 'table-danger' : ''; ?>">
                                <td>
                                    <div class="fw-semibold"><?= esc($row['supplier_name']); ?></div>
                                    <?php if (! empty($row['trade_name'])): ?>
                                        <div class="small text-muted">DBA: <?= esc($row['trade_name']); ?></div>
                                    <?php endif; ?>
                                    <?php if (! empty($row['address'])): ?>
                                        <div class="small text-muted"><?= esc($row['address']); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if (! empty($row['philgeps_reg_no'])): ?>
                                        <div class="fw-semibold"><?= esc($row['philgeps_reg_no']); ?></div>
                                    <?php else: ?>
                                        <span class="text-danger small">Missing</span>
                                    <?php endif; ?>
                                    <span class="badge bg-<?= ($row['philgeps_membership_type'] ?? '') === 'Platinum' ? 'primary' : 'secondary'; ?>">
                                        <?= esc($row['philgeps_membership_type'] ?? 'Red'); ?>
                                    </span>
                                </td>
                                <td class="small">
                                    <div>TIN: <?= esc($row['tin'] ?: 'N/A'); ?></div>
                                    <div>Permit: <?= esc($row['mayors_permit_no'] ?: 'N/A'); ?></div>
                                </td>
                                <td class="small">
                                    <div><?= esc($row['contact_person'] ?: '—'); ?></div>
                                    <div class="text-muted"><?= esc($row['contact_no'] ?: ''); ?> <?= ! empty($row['email']) ? '• ' . esc($row['email']) : ''; ?></div>
                                </td>
                                <td>
                                    <?php if ($isBlacklisted): ?>
                                        <span class="badge bg-danger">Blacklisted</span>
                                    <?php else: ?>
                                        <span class="badge bg-success">Active</span>
                                    <?php endif; ?>
                                </td>
                                <?php if ($canManage): ?>
                                    <td class="text-end text-nowrap">
                                        <button type="button"
                                                class="btn btn-sm btn-outline-primary"
                                                data-bs-toggle="modal"
                                                data-bs-target="#supplierFormModal"
                                                @click='openEdit(<?= json_encode($row, JSON_HEX_APOS | JSON_HEX_QUOT); ?>)'>
                                            Edit
                                        </button>
                                        <form method="post" action="<?= base_url('procurement/suppliers/' . (int) $row['id'] . '/toggle-blacklist'); ?>" class="d-inline">
                                            <?= csrf_field(); ?>
                                            <button type="submit"
                                                    class="btn btn-sm btn-outline-<?= $isBlacklisted ? 'success' : 'danger'; ?>"
                                                    onclick="return confirm('<?= $isBlacklisted ? 'Restore this supplier to Active status?' : 'Blacklist this supplier from future awards?'; ?>');">
                                                <?= $isBlacklisted ? 'Restore' : 'Blacklist'; ?>
                                            </button>
                                        </form>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <?php if ($canManage): ?>
        <div class="modal fade app-form-modal" id="supplierFormModal" tabindex="-1" aria-labelledby="supplierModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down">
                <form method="post" :action="formAction" class="modal-content">
                    <?= csrf_field(); ?>
                    <div class="modal-header">
                        <h5 class="modal-title" id="supplierModalLabel" x-text="modalTitle">Register Supplier</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body row g-3">
                        <div class="col-md-6">
                            <label class="form-label" for="sup_name">Supplier / Legal Name <span class="text-danger">*</span></label>
                            <input type="text" class="form-control" id="sup_name" name="supplier_name" x-model="form.supplier_name" required>
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="sup_trade">Trade Name (DBA)</label>
                            <input type="text" class="form-control" id="sup_trade" name="trade_name" x-model="form.trade_name">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="sup_philgeps">PhilGEPS Reg. No.</label>
                            <input type="text" class="form-control" id="sup_philgeps" name="philgeps_reg_no" x-model="form.philgeps_reg_no">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="sup_membership">Membership Type</label>
                            <select class="form-select" id="sup_membership" name="philgeps_membership_type" x-model="form.philgeps_membership_type">
                                <option value="Platinum">Platinum</option>
                                <option value="Red">Red</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="sup_tin">TIN</label>
                            <input type="text" class="form-control" id="sup_tin" name="tin" x-model="form.tin">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label" for="sup_permit">Mayor's Permit No.</label>
                            <input type="text" class="form-control" id="sup_permit" name="mayors_permit_no" x-model="form.mayors_permit_no">
                        </div>
                        <div class="col-md-8">
                            <label class="form-label" for="sup_address">Business Address</label>
                            <input type="text" class="form-control" id="sup_address" name="address" x-model="form.address">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="sup_contact_person">Contact Person</label>
                            <input type="text" class="form-control" id="sup_contact_person" name="contact_person" x-model="form.contact_person">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="sup_contact_desig">Designation</label>
                            <input type="text" class="form-control" id="sup_contact_desig" name="contact_designation" x-model="form.contact_designation">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="sup_contact_no">Contact No.</label>
                            <input type="text" class="form-control" id="sup_contact_no" name="contact_no" x-model="form.contact_no">
                        </div>
                        <div class="col-md-6">
                            <label class="form-label" for="sup_email">Email</label>
                            <input type="email" class="form-control" id="sup_email" name="email" x-model="form.email">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary" x-text="submitLabel">Save Supplier</button>
                    </div>
                </form>
            </div>
        </div>
    <?php endif; ?>
</div>

<script>
document.addEventListener('alpine:init', () => {
    Alpine.data('supplierRegistry', () => ({
        modalTitle: 'Register Supplier',
        submitLabel: 'Save Supplier',
        formAction: '<?= base_url('procurement/suppliers/store'); ?>',
        form: {
            supplier_name: '',
            trade_name: '',
            philgeps_reg_no: '',
            philgeps_membership_type: 'Red',
            tin: '',
            mayors_permit_no: '',
            address: '',
            contact_person: '',
            contact_designation: '',
            contact_no: '',
            email: '',
        },
        openCreate() {
            this.modalTitle = 'Register Supplier';
            this.submitLabel = 'Save Supplier';
            this.formAction = '<?= base_url('procurement/suppliers/store'); ?>';
            this.form = {
                supplier_name: '',
                trade_name: '',
                philgeps_reg_no: '',
                philgeps_membership_type: 'Red',
                tin: '',
                mayors_permit_no: '',
                address: '',
                contact_person: '',
                contact_designation: '',
                contact_no: '',
                email: '',
            };
        },
        openEdit(row) {
            this.modalTitle = 'Edit Supplier — ' + (row.supplier_name || '');
            this.submitLabel = 'Update Supplier';
            this.formAction = '<?= base_url('procurement/suppliers'); ?>/' + row.id + '/update';
            this.form = {
                supplier_name: row.supplier_name || '',
                trade_name: row.trade_name || '',
                philgeps_reg_no: row.philgeps_reg_no || '',
                philgeps_membership_type: row.philgeps_membership_type || 'Red',
                tin: row.tin || '',
                mayors_permit_no: row.mayors_permit_no || '',
                address: row.address || '',
                contact_person: row.contact_person || '',
                contact_designation: row.contact_designation || '',
                contact_no: row.contact_no || '',
                email: row.email || '',
            };
        }
    }));
});
</script>
<?= $this->endSection(); ?>
