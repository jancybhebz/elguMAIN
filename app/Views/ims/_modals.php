<!-- View Service Request Modal -->
<div class="modal fade" id="imsViewRequestModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="imsViewRequestTitle">Service Request Details</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <dl class="row mb-3">
                    <dt class="col-sm-4">IMS Request No.</dt><dd class="col-sm-8" id="vr-number"></dd>
                    <dt class="col-sm-4">TDMS Transaction No.</dt><dd class="col-sm-8" id="vr-tdms"></dd>
                    <dt class="col-sm-4">Requester</dt><dd class="col-sm-8" id="vr-requester"></dd>
                    <dt class="col-sm-4">Office</dt><dd class="col-sm-8" id="vr-office"></dd>
                    <dt class="col-sm-4">Equipment</dt><dd class="col-sm-8" id="vr-equipment"></dd>
                    <dt class="col-sm-4">Assigned Technician</dt><dd class="col-sm-8" id="vr-tech"></dd>
                    <dt class="col-sm-4">Status / Priority</dt><dd class="col-sm-8" id="vr-status"></dd>
                    <dt class="col-sm-4">Subject</dt><dd class="col-sm-8" id="vr-subject"></dd>
                    <dt class="col-sm-4">Description</dt><dd class="col-sm-8" id="vr-description"></dd>
                    <dt class="col-sm-4">Diagnosis</dt><dd class="col-sm-8" id="vr-diagnosis"></dd>
                    <dt class="col-sm-4">Resolution Notes</dt><dd class="col-sm-8" id="vr-resolution"></dd>
                </dl>
                <h3 class="h6">Issued IT Supplies</h3>
                <div class="table-responsive">
                    <table class="table table-sm table-bordered mb-0">
                        <thead><tr><th>Code</th><th>Item</th><th>Qty</th><th>Total Cost</th><th>Notes</th></tr></thead>
                        <tbody id="vr-supplies-body"><tr><td colspan="5" class="text-muted text-center">No supplies issued.</td></tr></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <a id="vr-print-link" class="btn btn-outline-dark" target="_blank" href="#">Print Job Order</a>
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Assign Technician & Equipment Modal -->
<div class="modal fade" id="imsAssignRequestModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post" id="imsAssignRequestForm" action="">
                <?= csrf_field(); ?>
                <div class="modal-header">
                    <h2 class="modal-title fs-5">Assign Service Request <span id="ar-number"></span></h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Assigned IT Technician</label>
                        <select class="form-select" name="assigned_technician_id" id="ar-tech">
                            <option value="">Unassigned</option>
                            <?php foreach ($users as $u): ?>
                                <option value="<?= (int) $u['id']; ?>"><?= esc($u['fullname'] ?: $u['username']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Linked IT Equipment (Optional)</label>
                        <select class="form-select" name="equipment_id" id="ar-equip">
                            <option value="">None / General IT Support</option>
                            <?php foreach ($equipment as $eq): ?>
                                <option value="<?= (int) $eq['id']; ?>"><?= esc($eq['asset_code'] . ' - ' . $eq['equipment_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Assignment</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Update Request Status & Diagnosis Modal -->
<div class="modal fade" id="imsStatusRequestModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="post" id="imsStatusRequestForm" action="">
                <?= csrf_field(); ?>
                <div class="modal-header">
                    <h2 class="modal-title fs-5">Update Status — <span id="sr-number"></span></h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Service Status (syncs to TDMS)</label>
                        <select class="form-select" name="status" id="sr-status" required>
                            <option value="pending">Pending</option>
                            <option value="assigned">Assigned</option>
                            <option value="in_progress">In Progress</option>
                            <option value="waiting_parts">Waiting Parts</option>
                            <option value="resolved">Resolved</option>
                            <option value="closed">Closed</option>
                            <option value="cancelled">Cancelled</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Technical Diagnosis / Findings</label>
                        <textarea class="form-control" name="diagnosis" id="sr-diagnosis" rows="3"></textarea>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Resolution / Action Taken</label>
                        <textarea class="form-control" name="resolution_notes" id="sr-resolution" rows="3"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Update Status</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Issue IT Supply to Service Request Modal -->
<div class="modal fade" id="imsIssueSupplyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post" id="imsIssueSupplyForm" action="">
                <?= csrf_field(); ?>
                <div class="modal-header">
                    <h2 class="modal-title fs-5">Issue IT Supply — <span id="is-number"></span></h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">IT Supply Item</label>
                        <select class="form-select" name="supply_id" required>
                            <option value="">Select item...</option>
                            <?php foreach ($activeSupplies as $sup): ?>
                                <option value="<?= (int) $sup['id']; ?>">
                                    <?= esc($sup['item_code'] . ' - ' . $sup['item_name'] . ' (Stock: ' . (int) $sup['current_stock'] . ' ' . $sup['unit'] . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Quantity</label>
                        <input type="number" class="form-control" name="quantity" min="1" value="1" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Notes</label>
                        <input type="text" class="form-control" name="notes" maxlength="240" placeholder="e.g. Replaced defective cable">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning">Issue &amp; Deduct Stock</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Add / Edit Equipment Modal -->
<div class="modal fade" id="imsEquipmentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-scrollable">
        <div class="modal-content">
            <form method="post" action="<?= base_url('ims/equipment/save'); ?>">
                <?= csrf_field(); ?>
                <input type="hidden" name="id" id="eq-id" value="0">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="imsEquipmentModalTitle">Add IT Equipment</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-4"><label class="form-label">Asset Code (auto if blank)</label><input class="form-control" name="asset_code" id="eq-code" maxlength="40"></div>
                        <div class="col-md-4"><label class="form-label">Property Number</label><input class="form-control" name="property_number" id="eq-prop" maxlength="80"></div>
                        <div class="col-md-4"><label class="form-label">Serial Number</label><input class="form-control" name="serial_number" id="eq-serial" maxlength="120"></div>
                        <div class="col-md-8"><label class="form-label">Equipment Name</label><input class="form-control" name="equipment_name" id="eq-name" maxlength="180" required></div>
                        <div class="col-md-4">
                            <label class="form-label">Category</label>
                            <select class="form-select" name="category" id="eq-category">
                                <option value="Desktop">Desktop</option>
                                <option value="Laptop">Laptop</option>
                                <option value="Printer">Printer</option>
                                <option value="Network">Network</option>
                                <option value="Server">Server</option>
                                <option value="UPS">UPS</option>
                                <option value="Peripheral">Peripheral</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="col-md-4"><label class="form-label">Brand</label><input class="form-control" name="brand" id="eq-brand" maxlength="80"></div>
                        <div class="col-md-4"><label class="form-label">Model</label><input class="form-control" name="model" id="eq-model" maxlength="100"></div>
                        <div class="col-md-4">
                            <label class="form-label">Office</label>
                            <select class="form-select" name="office_id" id="eq-office">
                                <option value="">Unassigned</option>
                                <?php foreach ($offices as $o): ?>
                                    <option value="<?= (int) $o['id']; ?>"><?= esc($o['office_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-4"><label class="form-label">Purchase Date</label><input type="date" class="form-control" name="purchase_date" id="eq-pdate"></div>
                        <div class="col-md-4"><label class="form-label">Purchase Cost</label><input type="number" step="0.01" min="0" class="form-control" name="purchase_cost" id="eq-pcost" value="0.00"></div>
                        <div class="col-md-4"><label class="form-label">Warranty Expiry</label><input type="date" class="form-control" name="warranty_expiry" id="eq-warranty"></div>
                        <div class="col-md-4">
                            <label class="form-label">Status</label>
                            <select class="form-select" name="status" id="eq-status">
                                <option value="operational">Operational</option>
                                <option value="under_repair">Under Repair</option>
                                <option value="for_disposal">For Disposal</option>
                                <option value="retired">Retired</option>
                            </select>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Condition</label>
                            <select class="form-select" name="condition_status" id="eq-condition">
                                <option value="good">Good</option>
                                <option value="fair">Fair</option>
                                <option value="poor">Poor</option>
                                <option value="defective">Defective</option>
                            </select>
                        </div>
                        <div class="col-md-4"><label class="form-label">PM Interval (days)</label><input type="number" min="7" class="form-control" name="maintenance_interval_days" id="eq-interval" value="90"></div>
                        <div class="col-12"><label class="form-label">Specifications</label><textarea class="form-control" name="specifications" id="eq-specs" rows="2"></textarea></div>
                        <div class="col-12"><label class="form-label">Remarks</label><textarea class="form-control" name="remarks" id="eq-remarks" rows="2"></textarea></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Equipment</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Assign Equipment Modal -->
<div class="modal fade" id="imsAssignEquipmentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post" id="imsAssignEquipmentForm" action="">
                <?= csrf_field(); ?>
                <div class="modal-header">
                    <h2 class="modal-title fs-5">Assign Equipment: <span id="aeq-name"></span></h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Office</label>
                        <select class="form-select" name="office_id" id="aeq-office">
                            <option value="">Select office...</option>
                            <?php foreach ($offices as $o): ?>
                                <option value="<?= (int) $o['id']; ?>"><?= esc($o['office_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Staff Account (Optional)</label>
                        <select class="form-select" name="assigned_to_user_id">
                            <option value="">None / External Custodian</option>
                            <?php foreach ($users as $u): ?>
                                <option value="<?= (int) $u['id']; ?>"><?= esc($u['fullname'] ?: $u['username']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Accountable Person Name (if not in list)</label>
                        <input type="text" class="form-control" name="assigned_to_name" maxlength="150">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Remarks</label>
                        <textarea class="form-control" name="remarks" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Assign Equipment</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Return Equipment Modal -->
<div class="modal fade" id="imsReturnEquipmentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post" id="imsReturnEquipmentForm" action="">
                <?= csrf_field(); ?>
                <div class="modal-header">
                    <h2 class="modal-title fs-5">Return Equipment: <span id="req-name"></span></h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Return Condition</label>
                        <select class="form-select" name="return_condition">
                            <option value="good">Good</option>
                            <option value="fair">Fair</option>
                            <option value="poor">Poor</option>
                            <option value="defective">Defective</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Remarks</label>
                        <textarea class="form-control" name="remarks" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-warning">Record Return</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Add / Edit Supply Modal -->
<div class="modal fade" id="imsSupplyModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <form method="post" action="<?= base_url('ims/supplies/save'); ?>">
                <?= csrf_field(); ?>
                <input type="hidden" name="id" id="sup-id" value="0">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="imsSupplyModalTitle">Add IT Supply</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-md-4"><label class="form-label">Item Code (auto if blank)</label><input class="form-control" name="item_code" id="sup-code" maxlength="40"></div>
                        <div class="col-md-8"><label class="form-label">Item Name</label><input class="form-control" name="item_name" id="sup-name" maxlength="180" required></div>
                        <div class="col-md-4">
                            <label class="form-label">Category</label>
                            <select class="form-select" name="category" id="sup-category">
                                <option value="Cables">Cables</option>
                                <option value="Storage">Storage</option>
                                <option value="Memory">Memory</option>
                                <option value="Ink/Toner">Ink/Toner</option>
                                <option value="Peripherals">Peripherals</option>
                                <option value="Network Parts">Network Parts</option>
                                <option value="Tools">Tools</option>
                                <option value="Other">Other</option>
                            </select>
                        </div>
                        <div class="col-md-4"><label class="form-label">Unit</label><input class="form-control" name="unit" id="sup-unit" value="pcs" maxlength="30"></div>
                        <div class="col-md-4" id="sup-initial-wrap"><label class="form-label">Initial Stock</label><input type="number" min="0" class="form-control" name="current_stock" id="sup-stock" value="0"></div>
                        <div class="col-md-4"><label class="form-label">Reorder Level</label><input type="number" min="0" class="form-control" name="reorder_level" id="sup-reorder" value="5"></div>
                        <div class="col-md-4"><label class="form-label">Unit Cost</label><input type="number" step="0.01" min="0" class="form-control" name="unit_cost" id="sup-cost" value="0.00"></div>
                        <div class="col-md-4"><label class="form-label">Storage Location</label><input class="form-control" name="location" id="sup-location" maxlength="120"></div>
                        <div class="col-md-6"><label class="form-label">Supplier</label><input class="form-control" name="supplier_name" id="sup-supplier" maxlength="150"></div>
                        <div class="col-md-6"><label class="form-label">Remarks</label><input class="form-control" name="remarks" id="sup-remarks"></div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Supply</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Stock In / Adjust Modal -->
<div class="modal fade" id="imsStockModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post" id="imsStockForm" action="">
                <?= csrf_field(); ?>
                <div class="modal-header">
                    <h2 class="modal-title fs-5">Stock Movement: <span id="st-name"></span></h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p class="small text-muted">Current Stock: <strong id="st-current"></strong></p>
                    <div class="mb-3">
                        <label class="form-label">Movement Type</label>
                        <select class="form-select" name="movement_type">
                            <option value="stock_in">Stock In (Restock)</option>
                            <option value="return">Return to Inventory</option>
                            <option value="stock_out">Stock Out (Manual)</option>
                            <option value="adjustment">Adjustment (Set Exact Balance)</option>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Quantity / New Balance</label>
                        <input type="number" min="1" class="form-control" name="quantity" value="1" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Unit Cost</label>
                        <input type="number" step="0.01" min="0" class="form-control" name="unit_cost" id="st-cost">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Reference / Note</label>
                        <input type="text" class="form-control" name="reference_note" maxlength="240" placeholder="PO / DR number or reason">
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Apply Movement</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Schedule / Edit Preventive Maintenance Modal -->
<div class="modal fade" id="imsMaintenanceModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post" action="<?= base_url('ims/maintenance/save'); ?>">
                <?= csrf_field(); ?>
                <input type="hidden" name="id" id="pm-id" value="0">
                <div class="modal-header">
                    <h2 class="modal-title fs-5" id="imsMaintenanceModalTitle">Schedule Preventive Maintenance</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">IT Equipment</label>
                        <select class="form-select" name="equipment_id" id="pm-equip" required>
                            <option value="">Select equipment...</option>
                            <?php foreach ($equipment as $eq): ?>
                                <option value="<?= (int) $eq['id']; ?>"><?= esc($eq['asset_code'] . ' - ' . $eq['equipment_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Title</label>
                        <input type="text" class="form-control" name="title" id="pm-title" maxlength="180" required placeholder="e.g. Quarterly Cleaning & Diagnostics">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Maintenance Type</label>
                        <input type="text" class="form-control" name="maintenance_type" id="pm-type" value="Routine Inspection" maxlength="60">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Scheduled Date</label>
                        <input type="date" class="form-control" name="scheduled_date" id="pm-date" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Assigned Technician</label>
                        <select class="form-select" name="technician_id" id="pm-tech">
                            <option value="">Unassigned</option>
                            <?php foreach ($users as $u): ?>
                                <option value="<?= (int) $u['id']; ?>"><?= esc($u['fullname'] ?: $u['username']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Checklist / Notes</label>
                        <textarea class="form-control" name="checklist_notes" id="pm-notes" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary">Save Schedule</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Complete Preventive Maintenance Modal -->
<div class="modal fade" id="imsCompletePmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form method="post" id="imsCompletePmForm" action="">
                <?= csrf_field(); ?>
                <div class="modal-header">
                    <h2 class="modal-title fs-5">Complete Maintenance <span id="cpm-code"></span></h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="mb-3">
                        <label class="form-label">Completed Date</label>
                        <input type="date" class="form-control" name="completed_date" value="<?= gmdate('Y-m-d'); ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Findings / Work Done</label>
                        <textarea class="form-control" name="findings" rows="3"></textarea>
                    </div>
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" name="schedule_next" value="1" id="cpm-next" checked>
                        <label class="form-check-label" for="cpm-next">Automatically schedule next preventive maintenance cycle</label>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-success">Mark Completed</button>
                </div>
            </form>
        </div>
    </div>
</div>

<script <?= csp_script_nonce() ?>>
(function () {
    const baseUrl = <?= json_encode(rtrim(base_url(), '/')); ?>;

    // Activate Bootstrap tab from URL hash (e.g. #requests, #equipment, #supplies, #maintenance)
    function activateHashTab() {
        const hash = window.location.hash;
        if (!hash) return;
        const trigger = document.querySelector('.ims-tab-list button[data-bs-target="' + hash + '"]');
        if (trigger && window.bootstrap) {
            bootstrap.Tab.getOrCreateInstance(trigger).show();
        }
    }
    activateHashTab();

    document.querySelectorAll('.ims-view-request-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const r = JSON.parse(btn.getAttribute('data-request') || '{}');
            document.getElementById('imsViewRequestTitle').textContent = 'Service Request ' + (r.request_number || '');
            document.getElementById('vr-number').textContent = r.request_number || '—';
            document.getElementById('vr-tdms').textContent = r.tdms_transaction_number || '—';
            document.getElementById('vr-requester').textContent = (r.requester_name || '') + (r.requester_email ? ' (' + r.requester_email + ')' : '');
            document.getElementById('vr-office').textContent = r.office_name || '—';
            document.getElementById('vr-equipment').textContent = r.asset_code ? (r.asset_code + ' · ' + r.equipment_name) : '—';
            document.getElementById('vr-tech').textContent = r.technician_name || 'Unassigned';
            document.getElementById('vr-status').textContent = (r.status || '').replace(/_/g, ' ') + ' / ' + (r.priority || '');
            document.getElementById('vr-subject').textContent = r.subject || '—';
            document.getElementById('vr-description').textContent = r.description || '—';
            document.getElementById('vr-diagnosis').textContent = r.diagnosis || '—';
            document.getElementById('vr-resolution').textContent = r.resolution_notes || '—';
            document.getElementById('vr-print-link').href = baseUrl + '/ims/requests/' + r.id + '/print';

            const tbody = document.getElementById('vr-supplies-body');
            tbody.innerHTML = '';
            const items = Array.isArray(r.issued_supplies) ? r.issued_supplies : [];
            if (items.length === 0) {
                tbody.innerHTML = '<tr><td colspan="5" class="text-muted text-center">No supplies issued.</td></tr>';
            } else {
                items.forEach(item => {
                    const tr = document.createElement('tr');
                    [item.item_code, item.item_name, item.quantity + ' ' + (item.unit || ''), item.total_cost, item.notes || '—'].forEach(val => {
                        const td = document.createElement('td');
                        td.textContent = val ?? '';
                        tr.appendChild(td);
                    });
                    tbody.appendChild(tr);
                });
            }
        });
    });

    document.querySelectorAll('.ims-assign-request-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            document.getElementById('imsAssignRequestForm').action = baseUrl + '/ims/requests/' + btn.dataset.id + '/assign';
            document.getElementById('ar-number').textContent = btn.dataset.number || '';
            document.getElementById('ar-tech').value = btn.dataset.tech && btn.dataset.tech !== '0' ? btn.dataset.tech : '';
            document.getElementById('ar-equip').value = btn.dataset.equip && btn.dataset.equip !== '0' ? btn.dataset.equip : '';
        });
    });

    document.querySelectorAll('.ims-status-request-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            document.getElementById('imsStatusRequestForm').action = baseUrl + '/ims/requests/' + btn.dataset.id + '/status';
            document.getElementById('sr-number').textContent = btn.dataset.number || '';
            document.getElementById('sr-status').value = btn.dataset.status || 'pending';
            document.getElementById('sr-diagnosis').value = btn.dataset.diagnosis || '';
            document.getElementById('sr-resolution').value = btn.dataset.resolution || '';
        });
    });

    document.querySelectorAll('.ims-issue-supply-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            document.getElementById('imsIssueSupplyForm').action = baseUrl + '/ims/requests/' + btn.dataset.id + '/supplies';
            document.getElementById('is-number').textContent = btn.dataset.number || '';
        });
    });

    const newEqBtn = document.getElementById('imsNewEquipmentBtn');
    if (newEqBtn) {
        newEqBtn.addEventListener('click', () => {
            document.getElementById('imsEquipmentModalTitle').textContent = 'Add IT Equipment';
            document.getElementById('eq-id').value = '0';
            ['eq-code', 'eq-prop', 'eq-serial', 'eq-name', 'eq-brand', 'eq-model', 'eq-pdate', 'eq-warranty', 'eq-specs', 'eq-remarks'].forEach(id => document.getElementById(id).value = '');
            document.getElementById('eq-pcost').value = '0.00';
            document.getElementById('eq-interval').value = '90';
            document.getElementById('eq-status').value = 'operational';
            document.getElementById('eq-condition').value = 'good';
        });
    }

    document.querySelectorAll('.ims-edit-equipment-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const e = JSON.parse(btn.getAttribute('data-equipment') || '{}');
            document.getElementById('imsEquipmentModalTitle').textContent = 'Edit IT Equipment (' + (e.asset_code || '') + ')';
            document.getElementById('eq-id').value = e.id || '0';
            document.getElementById('eq-code').value = e.asset_code || '';
            document.getElementById('eq-prop').value = e.property_number || '';
            document.getElementById('eq-serial').value = e.serial_number || '';
            document.getElementById('eq-name').value = e.equipment_name || '';
            document.getElementById('eq-category').value = e.category || 'Desktop';
            document.getElementById('eq-brand').value = e.brand || '';
            document.getElementById('eq-model').value = e.model || '';
            document.getElementById('eq-office').value = e.office_id || '';
            document.getElementById('eq-pdate').value = e.purchase_date || '';
            document.getElementById('eq-pcost').value = e.purchase_cost || '0.00';
            document.getElementById('eq-warranty').value = e.warranty_expiry || '';
            document.getElementById('eq-status').value = e.status || 'operational';
            document.getElementById('eq-condition').value = e.condition_status || 'good';
            document.getElementById('eq-interval').value = e.maintenance_interval_days || '90';
            document.getElementById('eq-specs').value = e.specifications || '';
            document.getElementById('eq-remarks').value = e.remarks || '';
        });
    });

    document.querySelectorAll('.ims-assign-equipment-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            document.getElementById('imsAssignEquipmentForm').action = baseUrl + '/ims/equipment/' + btn.dataset.id + '/assign';
            document.getElementById('aeq-name').textContent = btn.dataset.name || '';
            document.getElementById('aeq-office').value = btn.dataset.office && btn.dataset.office !== '0' ? btn.dataset.office : '';
        });
    });

    document.querySelectorAll('.ims-return-equipment-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            document.getElementById('imsReturnEquipmentForm').action = baseUrl + '/ims/equipment/' + btn.dataset.id + '/return';
            document.getElementById('req-name').textContent = btn.dataset.name || '';
        });
    });

    const newSupBtn = document.getElementById('imsNewSupplyBtn');
    if (newSupBtn) {
        newSupBtn.addEventListener('click', () => {
            document.getElementById('imsSupplyModalTitle').textContent = 'Add IT Supply';
            document.getElementById('sup-id').value = '0';
            ['sup-code', 'sup-name', 'sup-location', 'sup-supplier', 'sup-remarks'].forEach(id => document.getElementById(id).value = '');
            document.getElementById('sup-unit').value = 'pcs';
            document.getElementById('sup-stock').value = '0';
            document.getElementById('sup-reorder').value = '5';
            document.getElementById('sup-cost').value = '0.00';
            document.getElementById('sup-initial-wrap').hidden = false;
        });
    }

    document.querySelectorAll('.ims-edit-supply-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const s = JSON.parse(btn.getAttribute('data-supply') || '{}');
            document.getElementById('imsSupplyModalTitle').textContent = 'Edit IT Supply (' + (s.item_code || '') + ')';
            document.getElementById('sup-id').value = s.id || '0';
            document.getElementById('sup-code').value = s.item_code || '';
            document.getElementById('sup-name').value = s.item_name || '';
            document.getElementById('sup-category').value = s.category || 'Other';
            document.getElementById('sup-unit').value = s.unit || 'pcs';
            document.getElementById('sup-reorder').value = s.reorder_level || '5';
            document.getElementById('sup-cost').value = s.unit_cost || '0.00';
            document.getElementById('sup-location').value = s.location || '';
            document.getElementById('sup-supplier').value = s.supplier_name || '';
            document.getElementById('sup-remarks').value = s.remarks || '';
            document.getElementById('sup-initial-wrap').hidden = true;
        });
    });

    document.querySelectorAll('.ims-stock-supply-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            document.getElementById('imsStockForm').action = baseUrl + '/ims/supplies/' + btn.dataset.id + '/stock';
            document.getElementById('st-name').textContent = btn.dataset.name || '';
            document.getElementById('st-current').textContent = btn.dataset.stock || '0';
            document.getElementById('st-cost').value = btn.dataset.cost || '0.00';
        });
    });

    const newPmBtn = document.getElementById('imsNewMaintenanceBtn');
    if (newPmBtn) {
        newPmBtn.addEventListener('click', () => {
            document.getElementById('imsMaintenanceModalTitle').textContent = 'Schedule Preventive Maintenance';
            document.getElementById('pm-id').value = '0';
            document.getElementById('pm-equip').value = '';
            document.getElementById('pm-title').value = '';
            document.getElementById('pm-type').value = 'Routine Inspection';
            document.getElementById('pm-date').value = '';
            document.getElementById('pm-tech').value = '';
            document.getElementById('pm-notes').value = '';
        });
    }

    document.querySelectorAll('.ims-edit-pm-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            const p = JSON.parse(btn.getAttribute('data-pm') || '{}');
            document.getElementById('imsMaintenanceModalTitle').textContent = 'Edit Preventive Maintenance (' + (p.schedule_code || '') + ')';
            document.getElementById('pm-id').value = p.id || '0';
            document.getElementById('pm-equip').value = p.equipment_id || '';
            document.getElementById('pm-title').value = p.title || '';
            document.getElementById('pm-type').value = p.maintenance_type || 'Routine Inspection';
            document.getElementById('pm-date').value = p.scheduled_date || '';
            document.getElementById('pm-tech').value = p.technician_id || '';
            document.getElementById('pm-notes').value = p.checklist_notes || '';
        });
    });

    document.querySelectorAll('.ims-complete-pm-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            document.getElementById('imsCompletePmForm').action = baseUrl + '/ims/maintenance/' + btn.dataset.id + '/complete';
            document.getElementById('cpm-code').textContent = btn.dataset.code || '';
        });
    });
})();
</script>
