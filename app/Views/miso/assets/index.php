<?php $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<?php
$perms = $misoPermissions ?? [];
$canAsset = in_array('miso.asset.manage', $perms, true);
$canParts = in_array('miso.parts.manage', $perms, true);
?>
<div class="app-page miso-shell">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">IMS Integrated Asset &amp; Spare Parts Management</div>
            <h1 class="app-header__title">IT Assets &amp; Inventory</h1>
        </div>
        <div class="app-header__actions d-flex flex-wrap gap-2">
            <?php if ($canAsset): ?>
                <button type="button" class="btn btn-primary" id="misoNewEquipmentBtn" data-bs-toggle="modal" data-bs-target="#misoEquipmentModal">
                    <i data-feather="plus-circle" class="me-1" aria-hidden="true"></i>Add IT Equipment
                </button>
            <?php endif; ?>
            <?php if ($canParts): ?>
                <button type="button" class="btn btn-outline-primary" id="misoNewSupplyBtn" data-bs-toggle="modal" data-bs-target="#misoSupplyModal">
                    <i data-feather="package" class="me-1" aria-hidden="true"></i>Add IT Supply / Part
                </button>
            <?php endif; ?>
        </div>
    </header>

    <?= $this->include('miso/partials/nav'); ?>

    <div class="management-tabs">
        <ul class="nav nav-tabs mb-3" role="tablist">
            <li class="nav-item"><button class="nav-link active" data-bs-toggle="tab" data-bs-target="#equipment" type="button" role="tab">IT Equipment Registry</button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#assignments" type="button" role="tab">Accountability History</button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#supplies" type="button" role="tab">IT Supplies &amp; Spare Parts</button></li>
            <li class="nav-item"><button class="nav-link" data-bs-toggle="tab" data-bs-target="#movements" type="button" role="tab">Stock Movement Ledger</button></li>
        </ul>

        <div class="tab-content">
            <div class="tab-pane fade show active" id="equipment">
                <section class="app-card">
                    <div class="app-card__header">
                        <div>
                            <h2 class="app-card__title">IT Equipment &amp; Asset Registry</h2>
                            <p class="app-card__subtitle">Authoritative municipal ICT hardware registry, assignments, warranty, and QR tracking.</p>
                        </div>
                    </div>
                    <div class="app-card__body table-responsive">
                        <table class="table table-hover align-middle data-table w-100">
                            <thead>
                                <tr>
                                    <th>Asset Code</th><th>Equipment</th><th>Category</th><th>Serial No.</th>
                                    <th>Office</th><th>Assigned To</th><th>Condition</th><th>Status</th>
                                    <th class="actions-column">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                            <?php foreach (($equipment ?? []) as $eq): ?>
                                <tr>
                                    <td><a class="fw-semibold" href="<?= base_url('miso/assets/' . (int) $eq['id']); ?>"><?= esc($eq['asset_code']); ?></a></td>
                                    <td><?= esc($eq['equipment_name']); ?><div class="small text-muted"><?= esc(trim(($eq['brand'] ?? '') . ' ' . ($eq['model'] ?? ''))); ?></div></td>
                                    <td><?= esc($eq['category']); ?></td>
                                    <td><?= esc($eq['serial_number'] ?? '—'); ?></td>
                                    <td><?= esc($eq['office_name'] ?? '—'); ?></td>
                                    <td><?= esc($eq['assigned_to_name'] ?: ($eq['custodian_name'] ?? 'Unassigned')); ?></td>
                                    <td><span class="badge bg-info text-dark"><?= esc(ucwords(str_replace('_', ' ', (string) $eq['condition_status']))); ?></span></td>
                                    <td><span class="badge bg-<?= $eq['status'] === 'operational' ? 'success' : ($eq['status'] === 'under_repair' ? 'warning text-dark' : 'secondary'); ?>"><?= esc(ucwords(str_replace('_', ' ', (string) $eq['status']))); ?></span></td>
                                    <td>
                                        <div class="btn-group btn-group-sm">
                                            <a class="btn btn-outline-dark" href="<?= base_url('miso/assets/' . (int) $eq['id']); ?>">Profile</a>
                                            <?php if ($canAsset): ?>
                                                <button type="button" class="btn btn-outline-primary miso-edit-equipment-btn" data-bs-toggle="modal" data-bs-target="#misoEquipmentModal" data-equipment='<?= esc(json_encode($eq, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT), 'attr'); ?>'>Edit</button>
                                                <button type="button" class="btn btn-outline-secondary miso-assign-equipment-btn" data-bs-toggle="modal" data-bs-target="#misoAssignEqModal" data-id="<?= (int) $eq['id']; ?>" data-name="<?= esc($eq['asset_code'] . ' - ' . $eq['equipment_name'], 'attr'); ?>" data-office="<?= (int) ($eq['office_id'] ?? 0); ?>">Assign</button>
                                                <?php if (! empty($eq['assigned_to_name']) || ! empty($eq['assigned_to_user_id'])): ?>
                                                    <button type="button" class="btn btn-outline-warning miso-return-equipment-btn" data-bs-toggle="modal" data-bs-target="#misoReturnEqModal" data-id="<?= (int) $eq['id']; ?>" data-name="<?= esc($eq['asset_code'] . ' - ' . $eq['equipment_name'], 'attr'); ?>">Return</button>
                                                <?php endif; ?>
                                                <button type="button" class="btn btn-outline-danger miso-archive-equipment-btn" data-id="<?= (int) $eq['id']; ?>">Archive</button>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

            <div class="tab-pane fade" id="assignments">
                <section class="app-card">
                    <div class="app-card__header"><div><h2 class="app-card__title">Equipment Assignment &amp; Accountability History</h2></div></div>
                    <div class="app-card__body table-responsive">
                        <table class="table table-sm table-hover align-middle data-table w-100">
                            <thead><tr><th>Asset</th><th>Assigned To</th><th>Office</th><th>Assigned At</th><th>Returned At</th><th>Return Condition</th></tr></thead>
                            <tbody>
                            <?php foreach (($assignments ?? []) as $a): ?>
                                <tr>
                                    <td><?= esc($a['asset_code'] . ' · ' . $a['equipment_name']); ?></td>
                                    <td><?= esc($a['assigned_to_name']); ?></td>
                                    <td><?= esc($a['office_name'] ?? '—'); ?></td>
                                    <td><?= esc($a['assigned_at']); ?></td>
                                    <td><?= esc($a['returned_at'] ?? 'Active'); ?></td>
                                    <td><?= esc($a['return_condition'] ?? '—'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

            <div class="tab-pane fade" id="supplies">
                <section class="app-card">
                    <div class="app-card__header">
                        <div>
                            <h2 class="app-card__title">IT Supplies &amp; Spare Parts Inventory</h2>
                            <p class="app-card__subtitle">Manage consumables, reorder thresholds, restocking, and ticket deductions.</p>
                        </div>
                    </div>
                    <div class="app-card__body table-responsive">
                        <table class="table table-hover align-middle data-table w-100">
                            <thead><tr><th>Item Code</th><th>Item Name</th><th>Category</th><th>Stock</th><th>Reorder</th><th>Unit Cost</th><th>Location</th><th class="actions-column">Actions</th></tr></thead>
                            <tbody>
                            <?php foreach (($supplies ?? []) as $s): $isLow = (int) $s['current_stock'] <= (int) $s['reorder_level']; ?>
                                <tr>
                                    <td><strong><?= esc($s['item_code']); ?></strong></td>
                                    <td><?= esc($s['item_name']); ?></td>
                                    <td><?= esc($s['category']); ?></td>
                                    <td><span class="badge bg-<?= $isLow ? 'danger' : 'success'; ?>"><?= (int) $s['current_stock']; ?> <?= esc($s['unit']); ?></span></td>
                                    <td><?= (int) $s['reorder_level']; ?> <?= esc($s['unit']); ?></td>
                                    <td>PHP <?= number_format((float) $s['unit_cost'], 2); ?></td>
                                    <td><?= esc($s['location'] ?? '—'); ?></td>
                                    <td>
                                        <?php if ($canParts): ?>
                                            <div class="btn-group btn-group-sm">
                                                <button type="button" class="btn btn-outline-primary miso-edit-supply-btn" data-bs-toggle="modal" data-bs-target="#misoSupplyModal" data-supply='<?= esc(json_encode($s, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT), 'attr'); ?>'>Edit</button>
                                                <button type="button" class="btn btn-outline-success miso-stock-supply-btn" data-bs-toggle="modal" data-bs-target="#misoStockModal" data-id="<?= (int) $s['id']; ?>" data-name="<?= esc($s['item_code'] . ' - ' . $s['item_name'], 'attr'); ?>" data-stock="<?= (int) $s['current_stock']; ?>" data-cost="<?= esc($s['unit_cost'], 'attr'); ?>">Stock In/Adjust</button>
                                                <button type="button" class="btn btn-outline-danger miso-archive-supply-btn" data-id="<?= (int) $s['id']; ?>">Archive</button>
                                            </div>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>

            <div class="tab-pane fade" id="movements">
                <section class="app-card">
                    <div class="app-card__header"><div><h2 class="app-card__title">Stock Movement Ledger</h2></div></div>
                    <div class="app-card__body table-responsive">
                        <table class="table table-sm table-hover align-middle data-table w-100">
                            <thead><tr><th>Date</th><th>Item</th><th>Type</th><th>Qty</th><th>Balance After</th><th>Note</th><th>By</th></tr></thead>
                            <tbody>
                            <?php foreach (($movements ?? []) as $m): ?>
                                <tr>
                                    <td><?= esc($m['created_at']); ?></td>
                                    <td><?= esc($m['item_code'] . ' · ' . $m['item_name']); ?></td>
                                    <td><span class="badge bg-<?= $m['movement_type'] === 'stock_out' ? 'danger' : ($m['movement_type'] === 'stock_in' ? 'success' : 'warning text-dark'); ?>"><?= esc(ucwords(str_replace('_', ' ', (string) $m['movement_type']))); ?></span></td>
                                    <td><?= (int) $m['quantity']; ?> <?= esc($m['unit']); ?></td>
                                    <td><?= (int) $m['balance_after']; ?></td>
                                    <td><?= esc($m['reference_note'] ?? '—'); ?></td>
                                    <td><?= esc($m['actor_name'] ?? 'System'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
        </div>
    </div>
</div>

<!-- Add/Edit IT Equipment Modal (Maximized) -->
<div class="modal fade" id="misoEquipmentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-fullscreen-lg-down modal-dialog-scrollable">
        <form id="misoEquipmentForm" class="modal-content">
            <input type="hidden" name="id" value="">
            <div class="modal-header">
                <h5 class="modal-title" id="misoEquipmentModalTitle">Add IT Equipment</h5>
                <div class="ms-auto d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary miso-modal-maximize" aria-pressed="false" title="Maximize modal"><i data-feather="maximize-2" aria-hidden="true"></i></button>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
            </div>
            <div class="modal-body">
                <div class="miso-section-heading">Asset Identification</div>
                <div class="row g-3 mb-4">
                    <div class="col-md-4"><label class="form-label">Equipment Name <span class="text-danger">*</span></label><input type="text" name="equipment_name" class="form-control" required></div>
                    <div class="col-md-4"><label class="form-label">Asset Code (auto if blank)</label><input type="text" name="asset_code" class="form-control" placeholder="ITE-2026-0001"></div>
                    <div class="col-md-4"><label class="form-label">Property Number</label><input type="text" name="property_number" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label">Category</label><select name="category" class="form-select"><option value="Desktop">Desktop</option><option value="Laptop">Laptop</option><option value="Printer">Printer</option><option value="Network">Router / Switch / AP</option><option value="Server">Server / NAS</option><option value="CCTV">CCTV / NVR</option><option value="Peripheral">UPS &amp; Peripheral</option></select></div>
                    <div class="col-md-4"><label class="form-label">Brand</label><input type="text" name="brand" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label">Model</label><input type="text" name="model" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label">Serial Number</label><input type="text" name="serial_number" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label">Status</label><select name="status" class="form-select"><option value="operational">Operational</option><option value="under_repair">Under Repair</option><option value="retired">Retired</option><option value="for_disposal">For Disposal</option></select></div>
                    <div class="col-md-4"><label class="form-label">Condition</label><select name="condition_status" class="form-select"><option value="good">Good</option><option value="fair">Fair</option><option value="poor">Poor</option><option value="defective">Defective</option></select></div>
                </div>
                <div class="miso-section-heading">Deployment, Warranty &amp; Specs</div>
                <div class="row g-3">
                    <div class="col-md-4"><label class="form-label">Office / Department</label><select name="office_id" class="form-select"><option value="">— Unassigned —</option><?php foreach (($offices ?? []) as $o): ?><option value="<?= (int) $o['id']; ?>"><?= esc($o['office_name']); ?></option><?php endforeach; ?></select></div>
                    <div class="col-md-4"><label class="form-label">Purchase Date</label><input type="date" name="purchase_date" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label">Warranty Expiry</label><input type="date" name="warranty_expiry" class="form-control"></div>
                    <div class="col-md-4"><label class="form-label">Purchase Cost (PHP)</label><input type="number" step="0.01" name="purchase_cost" class="form-control" value="0.00"></div>
                    <div class="col-md-4"><label class="form-label">PM Interval (Days)</label><input type="number" name="maintenance_interval_days" class="form-control" value="90"></div>
                    <div class="col-md-4"><label class="form-label">Next PM Date</label><input type="date" name="next_maintenance_at" class="form-control"></div>
                    <div class="col-md-6"><label class="form-label">Technical Specifications</label><textarea name="specifications" class="form-control" rows="2"></textarea></div>
                    <div class="col-md-6"><label class="form-label">Remarks</label><textarea name="remarks" class="form-control" rows="2"></textarea></div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Save Equipment</button></div>
        </form>
    </div>
</div>

<!-- Assign Equipment Modal -->
<div class="modal fade" id="misoAssignEqModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form id="misoAssignEqForm" class="modal-content">
            <input type="hidden" id="misoAssignEqId" value="">
            <div class="modal-header"><h5 class="modal-title">Assign IT Equipment — <span id="misoAssignEqName"></span></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-3">
                <div class="col-md-6"><label class="form-label">Office / Department</label><select name="office_id" class="form-select"><option value="">— Select Office —</option><?php foreach (($offices ?? []) as $o): ?><option value="<?= (int) $o['id']; ?>"><?= esc($o['office_name']); ?></option><?php endforeach; ?></select></div>
                <div class="col-md-6"><label class="form-label">System User Account</label><select name="assigned_to_user_id" class="form-select"><option value="">— External / Name Only —</option><?php foreach (($users ?? []) as $u): ?><option value="<?= (int) $u['id']; ?>"><?= esc($u['fullname']); ?></option><?php endforeach; ?></select></div>
                <div class="col-md-12"><label class="form-label">Custodian Full Name</label><input type="text" name="assigned_to_name" class="form-control" placeholder="Required if no user account selected"></div>
                <div class="col-12"><label class="form-label">Remarks</label><textarea name="remarks" class="form-control" rows="2"></textarea></div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-primary">Assign Equipment</button></div>
        </form>
    </div>
</div>

<!-- Return Equipment Modal -->
<div class="modal fade" id="misoReturnEqModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <form id="misoReturnEqForm" class="modal-content">
            <input type="hidden" id="misoReturnEqId" value="">
            <div class="modal-header"><h5 class="modal-title">Return IT Equipment — <span id="misoReturnEqName"></span></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body">
                <div class="mb-2"><label class="form-label">Return Condition</label><select name="return_condition" class="form-select"><option value="good">Good</option><option value="fair">Fair</option><option value="poor">Poor</option><option value="defective">Defective</option></select></div>
                <div><label class="form-label">Remarks</label><textarea name="remarks" class="form-control" rows="2"></textarea></div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-warning">Record Return</button></div>
        </form>
    </div>
</div>

<!-- Add/Edit IT Supply Modal (Maximized) -->
<div class="modal fade" id="misoSupplyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-fullscreen-lg-down modal-dialog-scrollable">
        <form id="misoSupplyForm" class="modal-content">
            <input type="hidden" name="id" value="">
            <div class="modal-header">
                <h5 class="modal-title" id="misoSupplyModalTitle">Add IT Supply / Spare Part</h5>
                <div class="ms-auto d-flex align-items-center gap-2">
                    <button type="button" class="btn btn-sm btn-outline-secondary miso-modal-maximize" aria-pressed="false" title="Maximize modal"><i data-feather="maximize-2" aria-hidden="true"></i></button>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-md-4"><label class="form-label">Item Name <span class="text-danger">*</span></label><input type="text" name="item_name" class="form-control" required></div>
                    <div class="col-md-4"><label class="form-label">Item Code (auto if blank)</label><input type="text" name="item_code" class="form-control" placeholder="ITS-0001"></div>
                    <div class="col-md-4"><label class="form-label">Category</label><select name="category" class="form-select"><option value="Spare Part">Spare Part</option><option value="Storage">Storage (SSD/HDD)</option><option value="Memory">Memory (RAM)</option><option value="Networking">Networking / Cables</option><option value="Consumable">Toner / Ink / Consumable</option><option value="Peripheral">Peripheral</option></select></div>
                    <div class="col-md-3"><label class="form-label">Unit</label><input type="text" name="unit" class="form-control" value="pcs"></div>
                    <div class="col-md-3"><label class="form-label">Initial / Current Stock</label><input type="number" name="current_stock" class="form-control" value="0" min="0"></div>
                    <div class="col-md-3"><label class="form-label">Reorder Level</label><input type="number" name="reorder_level" class="form-control" value="5" min="0"></div>
                    <div class="col-md-3"><label class="form-label">Unit Cost (PHP)</label><input type="number" step="0.01" name="unit_cost" class="form-control" value="0.00"></div>
                    <div class="col-md-6"><label class="form-label">Storage Location</label><input type="text" name="location" class="form-control" placeholder="MISO Stockroom Shelf A"></div>
                    <div class="col-md-6"><label class="form-label">Supplier Name</label><input type="text" name="supplier_name" class="form-control"></div>
                    <div class="col-12"><label class="form-label">Remarks</label><textarea name="remarks" class="form-control" rows="2"></textarea></div>
                </div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button><button type="submit" class="btn btn-primary">Save Supply</button></div>
        </form>
    </div>
</div>

<!-- Stock In / Adjust Modal -->
<div class="modal fade" id="misoStockModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <form id="misoStockForm" class="modal-content">
            <input type="hidden" id="misoStockSupId" value="">
            <div class="modal-header"><h5 class="modal-title">Stock In / Adjustment — <span id="misoStockSupName"></span></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body row g-3">
                <div class="col-12"><div class="alert alert-light border mb-0">Current Stock: <strong id="misoStockSupCurrent">0</strong></div></div>
                <div class="col-md-4"><label class="form-label">Movement Type</label><select name="movement_type" class="form-select"><option value="stock_in">Stock In (+)</option><option value="stock_out">Stock Out (-)</option><option value="adjustment">Set Exact Balance</option></select></div>
                <div class="col-md-4"><label class="form-label">Quantity / Target</label><input type="number" name="quantity" class="form-control" min="0" value="1" required></div>
                <div class="col-md-4"><label class="form-label">Unit Cost (PHP)</label><input type="number" step="0.01" name="unit_cost" class="form-control" value="0.00"></div>
                <div class="col-12"><label class="form-label">Reference / Note</label><input type="text" name="reference_note" class="form-control" placeholder="PO / DR number or audit reason"></div>
            </div>
            <div class="modal-footer"><button type="submit" class="btn btn-success">Apply Stock Update</button></div>
        </form>
    </div>
</div>
<?= $this->endSection(); ?>
<?= $this->section('scripts'); ?>
<script <?= csp_script_nonce(); ?>>window.MISO_BASE_URL = <?= json_encode(base_url()); ?>;</script>
<script src="<?= base_url('assets/miso/js/miso-helpdesk.js'); ?>"></script>
<?= $this->endSection(); ?>
