<?php $this->extend('layouts/main'); ?>

<?= $this->section('styles'); ?>
<style>
.ims-shell .ims-tab-list { flex-wrap: nowrap; overflow-x: auto; scrollbar-width: thin; }
.ims-shell .ims-tab-list .nav-link { display: inline-flex; align-items: center; gap: .4rem; white-space: nowrap; }
.ims-shell .ims-tab-list .nav-link .feather { width: 15px; height: 15px; flex: 0 0 auto; }
.ims-shell .management-content { padding: 1.25rem 0 0; }
</style>
<?= $this->endSection(); ?>

<?= $this->section('content'); ?>
<?php
if (!function_exists('ims_label')) {
    function ims_label($value): string { return ucwords(str_replace('_', ' ', strtolower((string) $value))); }
    function ims_status_class($value): string {
        $value = strtolower((string) $value);
        if (in_array($value, ['operational', 'active', 'resolved', 'closed', 'completed', 'good', 'stock_in', 'return'], true)) return 'success';
        if (in_array($value, ['pending', 'assigned', 'in_progress', 'waiting_parts', 'under_repair', 'scheduled', 'fair', 'adjustment'], true)) return 'warning';
        if (in_array($value, ['cancelled', 'archived', 'retired', 'for_disposal', 'poor', 'defective', 'stock_out', 'high'], true)) return 'danger';
        return 'secondary';
    }
}
$perms = $imsPermissions ?? [];
$summary = is_array($summary) ? $summary : [];
$requests = is_array($requests) ? $requests : [];
$equipment = is_array($equipment) ? $equipment : [];
$assignments = is_array($assignments) ? $assignments : [];
$supplies = is_array($supplies) ? $supplies : [];
$activeSupplies = is_array($activeSupplies) ? $activeSupplies : [];
$movements = is_array($movements) ? $movements : [];
$maintenance = is_array($maintenance) ? $maintenance : [];
$offices = is_array($offices) ? $offices : [];
$users = is_array($users) ? $users : [];
?>

<div class="app-page ims-shell">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">Information Management Systems</div>
            <h1 class="app-header__title">IMS Operations &amp; IT Inventory</h1>
        </div>
        <div class="app-header__actions d-flex flex-wrap gap-2">
            <a class="btn btn-outline-primary" href="<?= base_url('transaction-documents/transactions'); ?>">
                <i data-feather="external-link" aria-hidden="true"></i>
                <span>Register IT Request in TDMS</span>
            </a>
            <?php if (in_array('permissions.manage', $perms, true)): ?>
                <a class="btn btn-outline-secondary" href="<?= base_url('ims/permissions'); ?>">
                    <i data-feather="shield" aria-hidden="true"></i>
                    <span>Permissions</span>
                </a>
            <?php endif; ?>
        </div>
    </header>

    <div class="management-tabs">
        <ul class="nav nav-tabs ims-tab-list" role="tablist" aria-label="IMS sections">
            <?php if (in_array('dashboard.view', $perms, true)): ?>
                <li class="nav-item"><button class="nav-link active" type="button" data-bs-toggle="tab" data-bs-target="#dashboard" role="tab"><i data-feather="grid" aria-hidden="true"></i><span>Dashboard</span></button></li>
            <?php endif; ?>
            <?php if (in_array('requests.view', $perms, true)): ?>
                <li class="nav-item"><button class="nav-link" type="button" data-bs-toggle="tab" data-bs-target="#requests" role="tab"><i data-feather="tool" aria-hidden="true"></i><span>Service Requests</span></button></li>
            <?php endif; ?>
            <?php if (in_array('equipment.view', $perms, true)): ?>
                <li class="nav-item"><button class="nav-link" type="button" data-bs-toggle="tab" data-bs-target="#equipment" role="tab"><i data-feather="monitor" aria-hidden="true"></i><span>IT Equipment</span></button></li>
            <?php endif; ?>
            <?php if (in_array('supplies.view', $perms, true)): ?>
                <li class="nav-item"><button class="nav-link" type="button" data-bs-toggle="tab" data-bs-target="#supplies" role="tab"><i data-feather="package" aria-hidden="true"></i><span>IT Supplies</span></button></li>
            <?php endif; ?>
            <?php if (in_array('maintenance.view', $perms, true)): ?>
                <li class="nav-item"><button class="nav-link" type="button" data-bs-toggle="tab" data-bs-target="#maintenance" role="tab"><i data-feather="calendar" aria-hidden="true"></i><span>Preventive Maintenance</span></button></li>
            <?php endif; ?>
            <?php if (in_array('reports.view', $perms, true)): ?>
                <li class="nav-item"><button class="nav-link" type="button" data-bs-toggle="tab" data-bs-target="#reports" role="tab"><i data-feather="bar-chart-2" aria-hidden="true"></i><span>Reports &amp; Exports</span></button></li>
            <?php endif; ?>
        </ul>

        <div class="tab-content management-content">
            <?php if (in_array('dashboard.view', $perms, true)): ?>
            <div class="tab-pane fade show active" id="dashboard">
                <div class="row row-cols-2 row-cols-md-3 row-cols-xl-5 g-3 mb-4">
                    <?php
                    $cards = [
                        ['Open IT Requests', (int) ($summary['open_requests'] ?? 0), 'tool', 'app-stat-card__icon--warning'],
                        ['Resolved / Closed', (int) ($summary['resolved_requests'] ?? 0), 'check-circle', 'app-stat-card__icon--success'],
                        ['Overdue SLA', (int) ($summary['overdue_requests'] ?? 0), 'alert-circle', 'app-stat-card__icon--danger'],
                        ['SLA Compliance', ($summary['sla_rate'] ?? 100) . '%', 'clock', 'app-stat-card__icon--info'],
                        ['Operational Equipment', (int) ($summary['operational_equipment'] ?? 0), 'monitor', 'app-stat-card__icon--success'],
                        ['Under Repair', (int) ($summary['under_repair_equipment'] ?? 0), 'settings', 'app-stat-card__icon--warning'],
                        ['Total IT Assets', (int) ($summary['total_equipment'] ?? 0), 'hard-drive', ''],
                        ['Active IT Supplies', (int) ($summary['active_supplies'] ?? 0), 'package', ''],
                        ['Low Stock Alerts', (int) ($summary['low_stock_count'] ?? 0), 'alert-triangle', 'app-stat-card__icon--danger'],
                        ['Due PM (7 days)', (int) ($summary['due_maintenance_count'] ?? 0), 'calendar', 'app-stat-card__icon--warning'],
                    ];
                    foreach ($cards as [$label, $val, $icon, $cls]): ?>
                        <div class="col">
                            <div class="app-stat-card h-100">
                                <div class="app-stat-card__icon <?= $cls; ?>"><i data-feather="<?= $icon; ?>" aria-hidden="true"></i></div>
                                <div class="app-stat-card__body">
                                    <div class="app-stat-card__label"><?= esc($label); ?></div>
                                    <div class="app-stat-card__value"><?= esc((string) $val); ?></div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="row g-3 mb-4">
                    <div class="col-lg-6">
                        <section class="app-card h-100">
                            <div class="app-card__header">
                                <div>
                                    <h2 class="app-card__title">Technician Workload</h2>
                                    <p class="app-card__subtitle">Open and resolved IT service tickets per assignee.</p>
                                </div>
                            </div>
                            <div class="app-card__body table-responsive">
                                <table class="table table-sm align-middle mb-0">
                                    <thead><tr><th>Technician</th><th>Open</th><th>Resolved</th><th>Total</th></tr></thead>
                                    <tbody>
                                        <?php if (empty($summary['workload'])): ?>
                                            <tr><td colspan="4" class="text-muted text-center py-3">No service requests routed yet.</td></tr>
                                        <?php else: foreach ($summary['workload'] as $w): ?>
                                            <tr>
                                                <td><?= esc($w['technician_name']); ?></td>
                                                <td><span class="badge bg-warning text-dark"><?= (int) $w['open_count']; ?></span></td>
                                                <td><span class="badge bg-success"><?= (int) $w['resolved_count']; ?></span></td>
                                                <td><?= (int) $w['total_count']; ?></td>
                                            </tr>
                                        <?php endforeach; endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    </div>
                    <div class="col-lg-6">
                        <section class="app-card h-100">
                            <div class="app-card__header">
                                <div>
                                    <h2 class="app-card__title">Low-Stock IT Supplies</h2>
                                    <p class="app-card__subtitle">Items at or below their configured reorder threshold.</p>
                                </div>
                            </div>
                            <div class="app-card__body table-responsive">
                                <table class="table table-sm align-middle mb-0">
                                    <thead><tr><th>Code</th><th>Item</th><th>Stock</th><th>Reorder</th></tr></thead>
                                    <tbody>
                                        <?php if (empty($summary['low_stock_supplies'])): ?>
                                            <tr><td colspan="4" class="text-muted text-center py-3">All IT supplies are above reorder levels.</td></tr>
                                        <?php else: foreach ($summary['low_stock_supplies'] as $ls): ?>
                                            <tr>
                                                <td><?= esc($ls['item_code']); ?></td>
                                                <td><?= esc($ls['item_name']); ?></td>
                                                <td><span class="badge bg-danger"><?= (int) $ls['current_stock']; ?> <?= esc($ls['unit']); ?></span></td>
                                                <td><?= (int) $ls['reorder_level']; ?></td>
                                            </tr>
                                        <?php endforeach; endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    </div>
                </div>

                <section class="app-card">
                    <div class="app-card__header">
                        <div>
                            <h2 class="app-card__title">Recent Routed IT Service Requests</h2>
                            <p class="app-card__subtitle">Latest tickets routed from TDMS ("Repair and Maintenance - ITE").</p>
                        </div>
                    </div>
                    <div class="app-card__body table-responsive">
                        <table class="table table-sm table-hover align-middle mb-0">
                            <thead><tr><th>IMS No.</th><th>TDMS No.</th><th>Subject</th><th>Requester</th><th>Technician</th><th>Status</th><th>SLA Due</th></tr></thead>
                            <tbody>
                                <?php if (empty($summary['recent_requests'])): ?>
                                    <tr><td colspan="7" class="text-muted text-center py-3">No routed IT requests yet. Register one in TDMS with type "Repair and Maintenance - ITE".</td></tr>
                                <?php else: foreach ($summary['recent_requests'] as $r): ?>
                                    <tr>
                                        <td><?= esc($r['request_number']); ?></td>
                                        <td><a href="<?= base_url('transaction-documents/transactions/' . (int) $r['tdms_transaction_id']); ?>"><?= esc($r['tdms_transaction_number']); ?></a></td>
                                        <td><?= esc($r['subject']); ?></td>
                                        <td><?= esc($r['requester_name']); ?></td>
                                        <td><?= esc($r['technician_name'] ?? 'Unassigned'); ?></td>
                                        <td><span class="badge bg-<?= ims_status_class($r['status']); ?>"><?= esc(ims_label($r['status'])); ?></span></td>
                                        <td><?= esc($r['due_at'] ?? '—'); ?></td>
                                    </tr>
                                <?php endforeach; endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
            <?php endif; ?>

            <?php if (in_array('requests.view', $perms, true)): ?>
            <div class="tab-pane fade" id="requests">
                <div class="alert alert-info d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div>
                        <strong>TDMS Intake Rule:</strong> All new IT Repair &amp; Maintenance requests must be registered via <strong>TDMS &rarr; Register transaction request</strong> using request type <code>Repair and Maintenance - ITE</code>.
                    </div>
                    <a class="btn btn-sm btn-primary" href="<?= base_url('transaction-documents/transactions'); ?>">Go to TDMS Register Request</a>
                </div>
                <section class="app-card">
                    <div class="app-card__header">
                        <div>
                            <h2 class="app-card__title">IT Service Requests</h2>
                            <p class="app-card__subtitle">Manage diagnosis, technician assignment, status updates (synced to TDMS), and IT supply consumption.</p>
                        </div>
                    </div>
                    <div class="app-card__body table-responsive">
                        <table class="table table-hover align-middle data-table w-100" id="ims-requests-table">
                            <thead>
                                <tr>
                                    <th>IMS No.</th>
                                    <th>TDMS No.</th>
                                    <th>Subject</th>
                                    <th>Requester</th>
                                    <th>Office</th>
                                    <th>Equipment</th>
                                    <th>Technician</th>
                                    <th>Priority</th>
                                    <th>Status</th>
                                    <th class="actions-column">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($requests as $r): ?>
                                    <tr>
                                        <td><strong><?= esc($r['request_number']); ?></strong></td>
                                        <td><a href="<?= base_url('transaction-documents/transactions/' . (int) $r['tdms_transaction_id']); ?>"><?= esc($r['tdms_transaction_number']); ?></a></td>
                                        <td><?= esc($r['subject']); ?></td>
                                        <td><?= esc($r['requester_name']); ?></td>
                                        <td><?= esc($r['office_name'] ?? '—'); ?></td>
                                        <td><?= $r['asset_code'] ? esc($r['asset_code'] . ' · ' . $r['equipment_name']) : '—'; ?></td>
                                        <td><?= esc($r['technician_name'] ?? 'Unassigned'); ?></td>
                                        <td><span class="badge bg-<?= ims_status_class($r['priority']); ?>"><?= esc(ucfirst($r['priority'])); ?></span></td>
                                        <td><span class="badge bg-<?= ims_status_class($r['status']); ?>"><?= esc(ims_label($r['status'])); ?></span></td>
                                        <td>
                                            <div class="btn-group btn-group-sm">
                                                <button type="button" class="btn btn-outline-secondary ims-view-request-btn"
                                                    data-bs-toggle="modal" data-bs-target="#imsViewRequestModal"
                                                    data-request='<?= esc(json_encode($r, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT), 'attr'); ?>'>View</button>
                                                <?php if (in_array('requests.manage', $perms, true)): ?>
                                                    <button type="button" class="btn btn-outline-primary ims-assign-request-btn"
                                                        data-bs-toggle="modal" data-bs-target="#imsAssignRequestModal"
                                                        data-id="<?= (int) $r['id']; ?>"
                                                        data-number="<?= esc($r['request_number'], 'attr'); ?>"
                                                        data-tech="<?= (int) ($r['assigned_technician_id'] ?? 0); ?>"
                                                        data-equip="<?= (int) ($r['equipment_id'] ?? 0); ?>">Assign</button>
                                                    <button type="button" class="btn btn-outline-success ims-status-request-btn"
                                                        data-bs-toggle="modal" data-bs-target="#imsStatusRequestModal"
                                                        data-id="<?= (int) $r['id']; ?>"
                                                        data-number="<?= esc($r['request_number'], 'attr'); ?>"
                                                        data-status="<?= esc($r['status'], 'attr'); ?>"
                                                        data-diagnosis="<?= esc($r['diagnosis'] ?? '', 'attr'); ?>"
                                                        data-resolution="<?= esc($r['resolution_notes'] ?? '', 'attr'); ?>">Status</button>
                                                    <?php if (!in_array($r['status'], ['closed', 'cancelled'], true)): ?>
                                                        <button type="button" class="btn btn-outline-warning ims-issue-supply-btn"
                                                            data-bs-toggle="modal" data-bs-target="#imsIssueSupplyModal"
                                                            data-id="<?= (int) $r['id']; ?>"
                                                            data-number="<?= esc($r['request_number'], 'attr'); ?>">Supplies</button>
                                                    <?php endif; ?>
                                                <?php endif; ?>
                                                <a class="btn btn-outline-dark" target="_blank" href="<?= base_url('ims/requests/' . (int) $r['id'] . '/print'); ?>">Print</a>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
            <?php endif; ?>

            <?php if (in_array('equipment.view', $perms, true)): ?>
            <div class="tab-pane fade" id="equipment">
                <section class="app-card mb-4">
                    <div class="app-card__header d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <h2 class="app-card__title">IT Equipment &amp; Asset Registry</h2>
                            <p class="app-card__subtitle">Track hardware assets, accountability assignments, warranty, and condition.</p>
                        </div>
                        <?php if (in_array('equipment.manage', $perms, true)): ?>
                            <button type="button" class="btn btn-primary" id="imsNewEquipmentBtn" data-bs-toggle="modal" data-bs-target="#imsEquipmentModal">Add IT Equipment</button>
                        <?php endif; ?>
                    </div>
                    <div class="app-card__body table-responsive">
                        <table class="table table-hover align-middle data-table w-100" id="ims-equipment-table">
                            <thead>
                                <tr>
                                    <th>Asset Code</th>
                                    <th>Equipment</th>
                                    <th>Category</th>
                                    <th>Serial No.</th>
                                    <th>Office</th>
                                    <th>Assigned To</th>
                                    <th>Condition</th>
                                    <th>Status</th>
                                    <th>Next PM</th>
                                    <th class="actions-column">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($equipment as $eq): ?>
                                    <tr>
                                        <td><strong><?= esc($eq['asset_code']); ?></strong></td>
                                        <td><?= esc($eq['equipment_name']); ?><div class="small text-muted"><?= esc(trim(($eq['brand'] ?? '') . ' ' . ($eq['model'] ?? ''))); ?></div></td>
                                        <td><?= esc($eq['category']); ?></td>
                                        <td><?= esc($eq['serial_number'] ?? '—'); ?></td>
                                        <td><?= esc($eq['office_name'] ?? '—'); ?></td>
                                        <td><?= esc($eq['assigned_to_name'] ?: ($eq['assigned_user_name'] ?? 'Unassigned')); ?></td>
                                        <td><span class="badge bg-<?= ims_status_class($eq['condition_status']); ?>"><?= esc(ims_label($eq['condition_status'])); ?></span></td>
                                        <td><span class="badge bg-<?= ims_status_class($eq['status']); ?>"><?= esc(ims_label($eq['status'])); ?></span></td>
                                        <td><?= esc($eq['next_maintenance_at'] ?? '—'); ?></td>
                                        <td>
                                            <?php if (in_array('equipment.manage', $perms, true)): ?>
                                                <div class="btn-group btn-group-sm">
                                                    <button type="button" class="btn btn-outline-primary ims-edit-equipment-btn"
                                                        data-bs-toggle="modal" data-bs-target="#imsEquipmentModal"
                                                        data-equipment='<?= esc(json_encode($eq, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT), 'attr'); ?>'>Edit</button>
                                                    <button type="button" class="btn btn-outline-secondary ims-assign-equipment-btn"
                                                        data-bs-toggle="modal" data-bs-target="#imsAssignEquipmentModal"
                                                        data-id="<?= (int) $eq['id']; ?>"
                                                        data-name="<?= esc($eq['asset_code'] . ' - ' . $eq['equipment_name'], 'attr'); ?>"
                                                        data-office="<?= (int) ($eq['office_id'] ?? 0); ?>">Assign</button>
                                                    <?php if (!empty($eq['assigned_to_name']) || !empty($eq['assigned_to_user_id'])): ?>
                                                        <button type="button" class="btn btn-outline-warning ims-return-equipment-btn"
                                                            data-bs-toggle="modal" data-bs-target="#imsReturnEquipmentModal"
                                                            data-id="<?= (int) $eq['id']; ?>"
                                                            data-name="<?= esc($eq['asset_code'] . ' - ' . $eq['equipment_name'], 'attr'); ?>">Return</button>
                                                    <?php endif; ?>
                                                    <form method="post" action="<?= base_url('ims/equipment/' . (int) $eq['id'] . '/archive'); ?>" class="d-inline" data-confirm="Archive this IT equipment?">
                                                        <?= csrf_field(); ?>
                                                        <button type="submit" class="btn btn-outline-danger">Archive</button>
                                                    </form>
                                                </div>
                                            <?php else: ?>
                                                <span class="text-muted small">View only</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="app-card">
                    <div class="app-card__header">
                        <div>
                            <h2 class="app-card__title">Equipment Assignment &amp; Accountability History</h2>
                        </div>
                    </div>
                    <div class="app-card__body table-responsive">
                        <table class="table table-sm table-hover align-middle data-table w-100">
                            <thead><tr><th>Asset</th><th>Assigned To</th><th>Office</th><th>Assigned At</th><th>Returned At</th><th>Return Condition</th></tr></thead>
                            <tbody>
                                <?php foreach ($assignments as $a): ?>
                                    <tr>
                                        <td><?= esc($a['asset_code'] . ' · ' . $a['equipment_name']); ?></td>
                                        <td><?= esc($a['assigned_to_name']); ?></td>
                                        <td><?= esc($a['office_name'] ?? '—'); ?></td>
                                        <td><?= esc($a['assigned_at']); ?></td>
                                        <td><?= esc($a['returned_at'] ?? 'Active'); ?></td>
                                        <td><?= esc($a['return_condition'] ? ims_label($a['return_condition']) : '—'); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
            <?php endif; ?>

            <?php if (in_array('supplies.view', $perms, true)): ?>
            <div class="tab-pane fade" id="supplies">
                <section class="app-card mb-4">
                    <div class="app-card__header d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <h2 class="app-card__title">IT Supplies &amp; Spare Parts Inventory</h2>
                            <p class="app-card__subtitle">Manage consumables, reorder levels, restocking, and service request deductions.</p>
                        </div>
                        <?php if (in_array('supplies.manage', $perms, true)): ?>
                            <button type="button" class="btn btn-primary" id="imsNewSupplyBtn" data-bs-toggle="modal" data-bs-target="#imsSupplyModal">Add IT Supply</button>
                        <?php endif; ?>
                    </div>
                    <div class="app-card__body table-responsive">
                        <table class="table table-hover align-middle data-table w-100" id="ims-supplies-table">
                            <thead>
                                <tr>
                                    <th>Item Code</th>
                                    <th>Item Name</th>
                                    <th>Category</th>
                                    <th>Stock</th>
                                    <th>Reorder</th>
                                    <th>Unit Cost</th>
                                    <th>Location</th>
                                    <th class="actions-column">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($supplies as $s): ?>
                                    <?php $isLow = (int) $s['current_stock'] <= (int) $s['reorder_level']; ?>
                                    <tr>
                                        <td><strong><?= esc($s['item_code']); ?></strong></td>
                                        <td><?= esc($s['item_name']); ?></td>
                                        <td><?= esc($s['category']); ?></td>
                                        <td>
                                            <span class="badge bg-<?= $isLow ? 'danger' : 'success'; ?>">
                                                <?= (int) $s['current_stock']; ?> <?= esc($s['unit']); ?>
                                            </span>
                                        </td>
                                        <td><?= (int) $s['reorder_level']; ?> <?= esc($s['unit']); ?></td>
                                        <td><?= number_format((float) $s['unit_cost'], 2); ?></td>
                                        <td><?= esc($s['location'] ?? '—'); ?></td>
                                        <td>
                                            <?php if (in_array('supplies.manage', $perms, true)): ?>
                                                <div class="btn-group btn-group-sm">
                                                    <button type="button" class="btn btn-outline-primary ims-edit-supply-btn"
                                                        data-bs-toggle="modal" data-bs-target="#imsSupplyModal"
                                                        data-supply='<?= esc(json_encode($s, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT), 'attr'); ?>'>Edit</button>
                                                    <button type="button" class="btn btn-outline-success ims-stock-supply-btn"
                                                        data-bs-toggle="modal" data-bs-target="#imsStockModal"
                                                        data-id="<?= (int) $s['id']; ?>"
                                                        data-name="<?= esc($s['item_code'] . ' - ' . $s['item_name'], 'attr'); ?>"
                                                        data-stock="<?= (int) $s['current_stock']; ?>"
                                                        data-cost="<?= esc($s['unit_cost'], 'attr'); ?>">Stock In/Adjust</button>
                                                    <form method="post" action="<?= base_url('ims/supplies/' . (int) $s['id'] . '/archive'); ?>" class="d-inline" data-confirm="Archive this IT supply item?">
                                                        <?= csrf_field(); ?>
                                                        <button type="submit" class="btn btn-outline-danger">Archive</button>
                                                    </form>
                                                </div>
                                            <?php else: ?>
                                                <span class="text-muted small">View only</span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="app-card">
                    <div class="app-card__header">
                        <div><h2 class="app-card__title">Stock Movement Ledger</h2></div>
                    </div>
                    <div class="app-card__body table-responsive">
                        <table class="table table-sm table-hover align-middle data-table w-100">
                            <thead><tr><th>Date</th><th>Item</th><th>Type</th><th>Qty</th><th>Balance After</th><th>Service Request</th><th>Note</th><th>By</th></tr></thead>
                            <tbody>
                                <?php foreach ($movements as $m): ?>
                                    <tr>
                                        <td><?= esc($m['created_at']); ?></td>
                                        <td><?= esc($m['item_code'] . ' · ' . $m['item_name']); ?></td>
                                        <td><span class="badge bg-<?= ims_status_class($m['movement_type']); ?>"><?= esc(ims_label($m['movement_type'])); ?></span></td>
                                        <td><?= (int) $m['quantity']; ?> <?= esc($m['unit']); ?></td>
                                        <td><?= (int) $m['balance_after']; ?></td>
                                        <td><?= esc($m['request_number'] ?? '—'); ?></td>
                                        <td><?= esc($m['reference_note'] ?? '—'); ?></td>
                                        <td><?= esc($m['actor_name'] ?? 'System'); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
            <?php endif; ?>

            <?php if (in_array('maintenance.view', $perms, true)): ?>
            <div class="tab-pane fade" id="maintenance">
                <section class="app-card">
                    <div class="app-card__header d-flex flex-wrap justify-content-between align-items-center gap-2">
                        <div>
                            <h2 class="app-card__title">Preventive Maintenance Schedules</h2>
                            <p class="app-card__subtitle">Recurring IT equipment checkups, due alerts, and completion logs.</p>
                        </div>
                        <?php if (in_array('maintenance.manage', $perms, true)): ?>
                            <button type="button" class="btn btn-primary" id="imsNewMaintenanceBtn" data-bs-toggle="modal" data-bs-target="#imsMaintenanceModal">Schedule Maintenance</button>
                        <?php endif; ?>
                    </div>
                    <div class="app-card__body table-responsive">
                        <table class="table table-hover align-middle data-table w-100" id="ims-maintenance-table">
                            <thead>
                                <tr>
                                    <th>Code</th>
                                    <th>Equipment</th>
                                    <th>Title</th>
                                    <th>Type</th>
                                    <th>Scheduled Date</th>
                                    <th>Technician</th>
                                    <th>Status</th>
                                    <th class="actions-column">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($maintenance as $pm): ?>
                                    <tr>
                                        <td><strong><?= esc($pm['schedule_code']); ?></strong></td>
                                        <td><?= esc(($pm['asset_code'] ?? '') . ' · ' . ($pm['equipment_name'] ?? '')); ?></td>
                                        <td><?= esc($pm['title']); ?></td>
                                        <td><?= esc($pm['maintenance_type']); ?></td>
                                        <td><?= esc($pm['scheduled_date']); ?></td>
                                        <td><?= esc($pm['technician_name'] ?? 'Unassigned'); ?></td>
                                        <td><span class="badge bg-<?= ims_status_class($pm['status']); ?>"><?= esc(ims_label($pm['status'])); ?></span></td>
                                        <td>
                                            <?php if (in_array('maintenance.manage', $perms, true) && $pm['status'] === 'scheduled'): ?>
                                                <div class="btn-group btn-group-sm">
                                                    <button type="button" class="btn btn-outline-primary ims-edit-pm-btn"
                                                        data-bs-toggle="modal" data-bs-target="#imsMaintenanceModal"
                                                        data-pm='<?= esc(json_encode($pm, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT), 'attr'); ?>'>Edit</button>
                                                    <button type="button" class="btn btn-outline-success ims-complete-pm-btn"
                                                        data-bs-toggle="modal" data-bs-target="#imsCompletePmModal"
                                                        data-id="<?= (int) $pm['id']; ?>"
                                                        data-code="<?= esc($pm['schedule_code'], 'attr'); ?>">Complete</button>
                                                </div>
                                            <?php else: ?>
                                                <span class="text-muted small"><?= esc($pm['completed_date'] ?? '—'); ?></span>
                                            <?php endif; ?>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
            <?php endif; ?>

            <?php if (in_array('reports.view', $perms, true)): ?>
            <div class="tab-pane fade" id="reports">
                <div class="row g-3">
                    <div class="col-md-4">
                        <section class="app-card h-100">
                            <div class="app-card__body d-flex flex-column justify-content-between">
                                <div>
                                    <h2 class="h5">IT Service Requests Report</h2>
                                    <p class="text-muted small">Export all TDMS-routed IT repair and maintenance requests with technician, SLA due date, and resolution timestamps.</p>
                                </div>
                                <a class="btn btn-outline-primary" href="<?= base_url('ims/reports/requests.csv'); ?>">Download Requests CSV</a>
                            </div>
                        </section>
                    </div>
                    <div class="col-md-4">
                        <section class="app-card h-100">
                            <div class="app-card__body d-flex flex-column justify-content-between">
                                <div>
                                    <h2 class="h5">IT Equipment Registry</h2>
                                    <p class="text-muted small">Export all IT hardware assets, serial/property numbers, current custodians, condition, and next maintenance dates.</p>
                                </div>
                                <a class="btn btn-outline-primary" href="<?= base_url('ims/reports/equipment.csv'); ?>">Download Equipment CSV</a>
                            </div>
                        </section>
                    </div>
                    <div class="col-md-4">
                        <section class="app-card h-100">
                            <div class="app-card__body d-flex flex-column justify-content-between">
                                <div>
                                    <h2 class="h5">IT Supplies Inventory</h2>
                                    <p class="text-muted small">Export active IT supplies, current stock balances, reorder thresholds, unit costs, and storage locations.</p>
                                </div>
                                <a class="btn btn-outline-primary" href="<?= base_url('ims/reports/supplies.csv'); ?>">Download Supplies CSV</a>
                            </div>
                        </section>
                    </div>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?= view('ims/_modals', [
    'perms' => $perms,
    'equipment' => $equipment,
    'activeSupplies' => $activeSupplies,
    'offices' => $offices,
    'users' => $users,
]); ?>
<?= $this->endSection(); ?>
