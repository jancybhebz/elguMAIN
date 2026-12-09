<?php
$offices = $lookups['offices'] ?? [];
$categories = $lookups['categories'] ?? [];
$priorities = $lookups['priorities'] ?? [];
$equipment = $lookups['equipment'] ?? [];
?>
<div class="modal fade" id="misoCreateTicketModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <form id="misoCreateTicketForm" class="modal-content" enctype="multipart/form-data">
            <div class="modal-header">
                <h5 class="modal-title"><i data-feather="file-plus" class="me-2"></i>Digital Maintenance &amp; Repair Request Slip</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="row g-3">
                    <div class="col-12"><h6 class="text-primary border-bottom pb-1">Section A — Request Information</h6></div>
                    <div class="col-md-4">
                        <label class="form-label">Requesting Office / Department</label>
                        <select name="department_id" class="form-select">
                            <option value="">Auto-detect my office</option>
                            <?php foreach ($offices as $o): ?>
                                <option value="<?= (int) $o['id']; ?>"><?= esc($o['office_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Requested By</label>
                        <input type="text" name="requester_name" class="form-control" value="<?= esc(session('fullname') ?? ''); ?>" required>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Position / Designation</label>
                        <input type="text" name="requester_position" class="form-control" placeholder="e.g. Administrative Officer">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Contact Number / Local</label>
                        <input type="text" name="requester_contact" class="form-control" placeholder="Local 102 / Mobile">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Room / Building / Location</label>
                        <input type="text" name="location" class="form-control" placeholder="2F Municipal Hall">
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Service Type</label>
                        <select name="service_type" class="form-select">
                            <option value="Repair">Repair</option>
                            <option value="Maintenance">Maintenance</option>
                            <option value="Technical Support">Technical Support</option>
                            <option value="Inspection">Inspection</option>
                        </select>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label">Priority</label>
                        <select name="priority_id" class="form-select">
                            <?php foreach ($priorities as $p): ?>
                                <option value="<?= (int) $p['id']; ?>" <?= ($p['code'] ?? '') === 'normal' ? 'selected' : ''; ?>><?= esc($p['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="col-12 mt-3"><h6 class="text-primary border-bottom pb-1">Section B — Equipment / System Information</h6></div>
                    <div class="col-md-4">
                        <label class="form-label">ICT Category</label>
                        <select name="category_id" class="form-select">
                            <option value="">Select Category...</option>
                            <?php foreach ($categories as $c): ?>
                                <option value="<?= (int) $c['id']; ?>"><?= esc($c['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label">Registered IT Asset (IMS Registry)</label>
                        <select name="equipment_id" class="form-select">
                            <option value="">Unregistered Device / Network / Software</option>
                            <?php foreach ($equipment as $eq): ?>
                                <option value="<?= (int) $eq['id']; ?>"><?= esc($eq['asset_code'] . ' — ' . $eq['equipment_name'] . ($eq['serial_number'] ? ' (SN: ' . $eq['serial_number'] . ')' : '')); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Unregistered Device Name</label>
                        <input type="text" name="unregistered_equipment_name" class="form-control" placeholder="If not in IMS registry">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Property / Asset Tag</label>
                        <input type="text" name="unregistered_asset_tag" class="form-control">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Serial Number</label>
                        <input type="text" name="unregistered_serial_no" class="form-control">
                    </div>

                    <div class="col-12 mt-3"><h6 class="text-primary border-bottom pb-1">Section C — Issue Description</h6></div>
                    <div class="col-md-8">
                        <label class="form-label">Subject / Concern Summary <span class="text-danger">*</span></label>
                        <input type="text" name="subject" class="form-control" required placeholder="Brief summary of the issue">
                    </div>
                    <div class="col-md-4">
                        <label class="form-label">Occurrence</label>
                        <select name="occurrence_type" class="form-select">
                            <option value="Continuous">Continuous</option>
                            <option value="Intermittent">Intermittent</option>
                        </select>
                    </div>
                    <div class="col-12">
                        <label class="form-label">Detailed Description of Concern <span class="text-danger">*</span></label>
                        <textarea name="description" class="form-control" rows="3" required></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Troubleshooting Already Performed</label>
                        <textarea name="troubleshooting_done" class="form-control" rows="2"></textarea>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label">Supporting Photos / Evidence</label>
                        <input type="file" name="attachments[]" class="form-control" multiple accept=".jpg,.jpeg,.png,.gif,.webp,.pdf,.doc,.docx,.xlsx,.txt">
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary" id="misoCreateSubmitBtn">Submit Request</button>
            </div>
        </form>
    </div>
</div>
<script <?= csp_script_nonce() ?>>
document.addEventListener('DOMContentLoaded', function () {
    var form = document.getElementById('misoCreateTicketForm');
    if (!form) return;
    form.addEventListener('submit', function (e) {
        e.preventDefault();
        var btn = document.getElementById('misoCreateSubmitBtn');
        btn.disabled = true;
        MisoApp.postForm('<?= base_url('miso/api/tickets'); ?>', new FormData(form))
            .done(function (res) {
                window.location.href = '<?= base_url('miso/tickets'); ?>/' + res.data.id;
            })
            .fail(function (xhr) {
                alert((xhr.responseJSON && xhr.responseJSON.message) || 'Failed to submit ticket.');
                btn.disabled = false;
            });
    });
});
</script>
