<?php
$vehicle_statuses = array('active','under_repair','for_maintenance','unavailable','disposed','archived');
$trip_statuses = array('requested','approved','issued','dispatched','completed','cancelled');
$driver_statuses = array('active','inactive','suspended','archived');
function fleet_select_options($rows, $value_key, $label_key, $selected = '') {
    foreach ((array) $rows as $row) {
        $value = isset($row[$value_key]) ? $row[$value_key] : '';
        $label = isset($row[$label_key]) ? $row[$label_key] : $value;
        echo '<option value="'.esc($value).'">'.esc($label).'</option>';
    }
}
?>

<div class="modal fade app-form-modal" id="assignmentModal" tabindex="-1" aria-labelledby="assignmentModalTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down"><div class="modal-content"><form method="post" action="<?= base_url('fleet/save_assignment'); ?>"><?= csrf_field(); ?><div class="modal-header"><h2 class="modal-title fs-5" id="assignmentModalTitle">Vehicle assignment</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div><div class="modal-body"><label class="form-label">Vehicle</label><select class="form-select mb-3" name="vehicle_id" required><option value="">Select vehicle</option><?php foreach($vehicles as $row): ?><option value="<?= (int)$row['id']; ?>"><?= fleet_e($row['vehicle_code'].' '.$row['plate_number']); ?></option><?php endforeach; ?></select><label class="form-label">Driver</label><select class="form-select mb-3" name="driver_id"><option value="">Unassigned</option><?php foreach($active_drivers as $row): ?><option value="<?= (int)$row['id']; ?>"><?= fleet_e($row['full_name']); ?></option><?php endforeach; ?></select><label class="form-label">Office</label><select class="form-select mb-3" name="office_id"><option value="">Unassigned</option><?php foreach($offices as $row): ?><option value="<?= (int)$row['id']; ?>"><?= fleet_e($row['office_name']); ?></option><?php endforeach; ?></select><label class="form-label">Purpose</label><textarea class="form-control" name="assignment_purpose" rows="2"></textarea></div><div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save assignment</button></div></form></div></div></div>

<div class="modal fade app-form-modal" id="vehicleModal" tabindex="-1" aria-labelledby="vehicleModalTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg modal-fullscreen-sm-down"><div class="modal-content">
<form method="post" action="<?= base_url('fleet/save_vehicle'); ?>"><?= csrf_field(); ?><div class="modal-header"><h2 class="modal-title fs-5" id="vehicleModalTitle">Vehicle Master Record</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div><div class="modal-body"><div class="row g-3">
<input type="hidden" name="id">
<div class="col-sm-3"><label class="form-label">Vehicle Code</label><input class="form-control" name="vehicle_code" placeholder="Auto"></div>
<div class="col-sm-3"><label class="form-label">Plate Number</label><input class="form-control" name="plate_number"></div>
<div class="col-sm-3"><label class="form-label">Conduction Sticker</label><input class="form-control" name="conduction_sticker"></div>
<div class="col-sm-3"><label class="form-label">Property Number</label><input class="form-control" name="property_number"></div>
<div class="col-sm-3"><label class="form-label">Vehicle Type</label><select class="form-select" name="vehicle_type"><?php foreach($vehicle_types as $opt): ?><option value="<?= fleet_e($opt['setting_key']); ?>"><?= fleet_e($opt['setting_label']); ?></option><?php endforeach; ?></select></div>
<div class="col-sm-3"><label class="form-label">Make</label><input class="form-control" name="make"></div>
<div class="col-sm-3"><label class="form-label">Model</label><input class="form-control" name="model"></div>
<div class="col-sm-3"><label class="form-label">Year Model</label><input class="form-control" type="number" name="year_model"></div>
<div class="col-sm-4"><label class="form-label">Engine Number</label><input class="form-control" name="engine_number"></div>
<div class="col-sm-4"><label class="form-label">Chassis Number</label><input class="form-control" name="chassis_number"></div>
<div class="col-sm-4"><label class="form-label">Fuel Type</label><select class="form-select" name="fuel_type"><?php foreach($fuel_types as $opt): ?><option value="<?= fleet_e($opt['setting_key']); ?>"><?= fleet_e($opt['setting_label']); ?></option><?php endforeach; ?></select></div>
<div class="col-sm-3"><label class="form-label">Acquisition Date</label><input class="form-control" type="date" name="acquisition_date"></div>
<div class="col-sm-3"><label class="form-label">Acquisition Cost</label><input class="form-control" type="number" step="0.01" name="acquisition_cost" value="0"></div>
<div class="col-sm-3"><label class="form-label">Office</label><select class="form-select" name="assigned_office_id"><option value="">Unassigned</option><?php foreach($offices as $row): ?><option value="<?= (int) $row['id']; ?>"><?= fleet_e($row['office_name']); ?></option><?php endforeach; ?></select></div>
<div class="col-sm-3"><label class="form-label">Driver</label><select class="form-select" name="assigned_driver_id"><option value="">Unassigned</option><?php foreach($active_drivers as $row): ?><option value="<?= (int) $row['id']; ?>"><?= fleet_e($row['full_name']); ?></option><?php endforeach; ?></select></div>
<div class="col-sm-3"><label class="form-label">Odometer</label><input class="form-control" type="number" step="0.01" name="odometer_reading" value="0"></div>
<div class="col-sm-3"><label class="form-label">Status</label><select class="form-select" name="status"><?php foreach($vehicle_statuses as $status): ?><option value="<?= fleet_e($status); ?>"><?= fleet_label($status); ?></option><?php endforeach; ?></select></div>
<div class="col-sm-6"><label class="form-label">Remarks</label><input class="form-control" name="remarks"></div>
</div></div><div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save Vehicle</button></div></form>
</div></div></div>

<div class="modal fade app-form-modal" id="driverModal" tabindex="-1" aria-labelledby="driverModalTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg modal-fullscreen-sm-down"><div class="modal-content">
<form method="post" action="<?= base_url('fleet/save_driver'); ?>"><?= csrf_field(); ?><div class="modal-header"><h2 class="modal-title fs-5" id="driverModalTitle">Driver Registry</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div><div class="modal-body"><div class="row g-3">
<input type="hidden" name="id">
<div class="col-sm-3"><label class="form-label">Driver Code</label><input class="form-control" name="driver_code" placeholder="Auto"></div>
<div class="col-sm-5"><label class="form-label">Citizen Link</label><select class="form-select" name="citizen_id"><option value="">None</option><?php foreach($citizens as $row): ?><option value="<?= (int) $row['id']; ?>"><?= fleet_e($row['full_name'].' '.$row['cid']); ?></option><?php endforeach; ?></select></div>
<div class="col-sm-4"><label class="form-label">Full Name</label><input class="form-control" name="full_name" required></div>
<div class="col-sm-3"><label class="form-label">License Number</label><input class="form-control" name="license_number" required></div>
<div class="col-sm-3"><label class="form-label">License Type</label><input class="form-control" name="license_type"></div>
<div class="col-sm-3"><label class="form-label">License Expiry</label><input class="form-control" type="date" name="license_expiry_date"></div>
<div class="col-sm-3"><label class="form-label">Contact Number</label><input class="form-control" name="contact_number"></div>
<div class="col-sm-4"><label class="form-label">Office</label><select class="form-select" name="assigned_office_id"><option value="">Unassigned</option><?php foreach($offices as $row): ?><option value="<?= (int) $row['id']; ?>"><?= fleet_e($row['office_name']); ?></option><?php endforeach; ?></select></div>
<div class="col-sm-4"><label class="form-label">Employment Status</label><input class="form-control" name="employment_status" placeholder="Permanent / Job Order / Contract"></div>
<div class="col-sm-4"><label class="form-label">Status</label><select class="form-select" name="status"><?php foreach($driver_statuses as $status): ?><option value="<?= fleet_e($status); ?>"><?= fleet_label($status); ?></option><?php endforeach; ?></select></div>
<div class="col-sm-12"><label class="form-label">Remarks</label><textarea class="form-control" name="remarks" rows="2"></textarea></div>
</div></div><div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save Driver</button></div></form>
</div></div></div>

<div class="modal fade app-form-modal" id="tripModal" tabindex="-1" aria-labelledby="tripModalTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg modal-fullscreen-sm-down"><div class="modal-content">
<form method="post" action="<?= base_url('fleet/save_trip'); ?>"><?= csrf_field(); ?><div class="modal-header"><h2 class="modal-title fs-5" id="tripModalTitle">Trip Ticket</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div><div class="modal-body"><div class="row g-3">
<input type="hidden" name="id">
<div class="col-sm-3"><label class="form-label">Trip Ticket No.</label><input class="form-control" name="trip_ticket_number" placeholder="Auto"></div>
<div class="col-sm-3"><label class="form-label">Office</label><select class="form-select" name="office_id"><option value="">Unassigned</option><?php foreach($offices as $row): ?><option value="<?= (int) $row['id']; ?>"><?= fleet_e($row['office_name']); ?></option><?php endforeach; ?></select></div>
<div class="col-sm-3"><label class="form-label">Vehicle</label><select class="form-select" name="vehicle_id" required><option value="">Select</option><?php foreach($vehicles as $row): ?><option value="<?= (int) $row['id']; ?>"><?= fleet_e($row['vehicle_code'].' '.$row['plate_number']); ?></option><?php endforeach; ?></select></div>
<div class="col-sm-3"><label class="form-label">Driver</label><select class="form-select" name="driver_id" required><option value="">Select</option><?php foreach($active_drivers as $row): ?><option value="<?= (int) $row['id']; ?>"><?= fleet_e($row['full_name']); ?></option><?php endforeach; ?></select></div>
<div class="col-sm-6"><label class="form-label">Destination</label><input class="form-control" name="destination" required></div>
<div class="col-sm-6"><label class="form-label">Purpose</label><select class="form-select" name="purpose"><?php foreach($trip_purposes as $opt): ?><option value="<?= fleet_e($opt['setting_label']); ?>"><?= fleet_e($opt['setting_label']); ?></option><?php endforeach; ?></select></div>
<div class="col-sm-3"><label class="form-label">Passenger Count</label><input class="form-control" type="number" name="passenger_count" value="0"></div>
<div class="col-sm-3"><label class="form-label">Start Odometer</label><input class="form-control" type="number" step="0.01" name="start_odometer"></div>
<div class="col-sm-3"><label class="form-label">Departure</label><input class="form-control" type="datetime-local" name="departure_datetime"></div>
<div class="col-sm-3"><label class="form-label">Status</label><select class="form-select" name="status"><?php foreach($trip_statuses as $status): ?><option value="<?= fleet_e($status); ?>"><?= fleet_label($status); ?></option><?php endforeach; ?></select></div>
<div class="col-sm-6"><label class="form-label">Passengers</label><textarea class="form-control" name="passenger_names" rows="3" placeholder="One passenger per line"></textarea></div>
<div class="col-sm-6"><label class="form-label">Remarks</label><textarea class="form-control" name="remarks" rows="3"></textarea></div>
</div></div><div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save Trip Ticket</button></div></form>
</div></div></div>

<div class="modal fade app-form-modal" id="completeTripModal" tabindex="-1" aria-labelledby="completeTripModalTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down"><div class="modal-content">
<form method="post" action="<?= base_url('fleet/complete_trip'); ?>"><?= csrf_field(); ?><div class="modal-header"><h2 class="modal-title fs-5" id="completeTripModalTitle">Complete Trip</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div><div class="modal-body">
<input type="hidden" id="completeTripId" name="id"><p>Starting odometer: <strong id="completeTripStart"></strong></p>
<label class="form-label">Ending Odometer</label><input class="form-control" type="number" step="0.01" name="end_odometer" required>
<label class="form-label">Arrival Date/Time</label><input class="form-control" type="datetime-local" name="arrival_datetime">
</div><div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Complete Trip</button></div></form>
</div></div></div>

<div class="modal fade app-form-modal" id="fuelRequestModal" tabindex="-1" aria-labelledby="fuelRequestModalTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down"><div class="modal-content">
<form method="post" action="<?= base_url('fleet/save_fuel_request'); ?>"><?= csrf_field(); ?><div class="modal-header"><h2 class="modal-title fs-5" id="fuelRequestModalTitle">Fuel Request</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div><div class="modal-body">
<label class="form-label">Vehicle</label><select class="form-select" name="vehicle_id" required><option value="">Select</option><?php foreach($vehicles as $row): ?><option value="<?= (int) $row['id']; ?>"><?= fleet_e($row['vehicle_code'].' '.$row['plate_number']); ?></option><?php endforeach; ?></select>
<label class="form-label">Driver</label><select class="form-select" name="driver_id" required><option value="">Select</option><?php foreach($active_drivers as $row): ?><option value="<?= (int) $row['id']; ?>"><?= fleet_e($row['full_name']); ?></option><?php endforeach; ?></select>
<label class="form-label">Trip Ticket</label><select class="form-select" name="trip_ticket_id"><option value="">None</option><?php foreach($trips as $row): ?><option value="<?= (int) $row['id']; ?>"><?= fleet_e($row['trip_ticket_number']); ?></option><?php endforeach; ?></select>
<label class="form-label">Fuel Type</label><select class="form-select" name="fuel_type"><?php foreach($fuel_types as $opt): ?><option value="<?= fleet_e($opt['setting_key']); ?>"><?= fleet_e($opt['setting_label']); ?></option><?php endforeach; ?></select>
<label class="form-label">Requested Liters</label><input class="form-control" type="number" step="0.001" name="requested_liters" required>
<label class="form-label">Purpose</label><input class="form-control" name="purpose">
<label class="form-label">Remarks</label><textarea class="form-control" name="remarks" rows="2"></textarea>
</div><div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save Request</button></div></form>
</div></div></div>

<div class="modal fade app-form-modal" id="fuelIssueModal" tabindex="-1" aria-labelledby="fuelIssueModalTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg modal-fullscreen-sm-down"><div class="modal-content">
<form method="post" action="<?= base_url('fleet/issue_fuel'); ?>"><?= csrf_field(); ?><div class="modal-header"><h2 class="modal-title fs-5" id="fuelIssueModalTitle">Fuel Issuance</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div><div class="modal-body"><div class="row g-3">
<div class="col-sm-3"><label class="form-label">Reference No.</label><input class="form-control" name="fuel_reference_number" placeholder="Auto"></div>
<div class="col-sm-3"><label class="form-label">Fuel Request</label><select class="form-select" name="fuel_request_id"><option value="">None</option><?php foreach($fuel_requests as $row): ?><option value="<?= (int) $row['id']; ?>"><?= fleet_e($row['fuel_request_number']); ?></option><?php endforeach; ?></select></div>
<div class="col-sm-3"><label class="form-label">Vehicle</label><select class="form-select" name="vehicle_id" required><option value="">Select</option><?php foreach($vehicles as $row): ?><option value="<?= (int) $row['id']; ?>"><?= fleet_e($row['vehicle_code'].' '.$row['plate_number']); ?></option><?php endforeach; ?></select></div>
<div class="col-sm-3"><label class="form-label">Driver</label><select class="form-select" name="driver_id" required><option value="">Select</option><?php foreach($active_drivers as $row): ?><option value="<?= (int) $row['id']; ?>"><?= fleet_e($row['full_name']); ?></option><?php endforeach; ?></select></div>
<div class="col-sm-3"><label class="form-label">Trip Ticket</label><select class="form-select" name="trip_ticket_id"><option value="">None</option><?php foreach($trips as $row): ?><option value="<?= (int) $row['id']; ?>"><?= fleet_e($row['trip_ticket_number']); ?></option><?php endforeach; ?></select></div>
<div class="col-sm-3"><label class="form-label">Fuel Type</label><select class="form-select" name="fuel_type"><?php foreach($fuel_types as $opt): ?><option value="<?= fleet_e($opt['setting_key']); ?>"><?= fleet_e($opt['setting_label']); ?></option><?php endforeach; ?></select></div>
<div class="col-sm-2"><label class="form-label">Liters</label><input class="form-control" type="number" step="0.001" name="liters_issued" required></div>
<div class="col-sm-2"><label class="form-label">Unit Cost</label><input class="form-control" type="number" step="0.01" name="unit_cost" required></div>
<div class="col-sm-2"><label class="form-label">Odometer</label><input class="form-control" type="number" step="0.01" name="odometer_reading"></div>
<div class="col-sm-3"><label class="form-label">Issued At</label><input class="form-control" type="datetime-local" name="issued_at"></div>
<div class="col-sm-3"><label class="form-label">Vendor</label><input class="form-control" name="vendor_name"></div>
<div class="col-sm-3"><label class="form-label">Receipt No.</label><input class="form-control" name="receipt_number"></div>
<div class="col-sm-6"><label class="form-label">Remarks</label><input class="form-control" name="remarks"></div>
</div></div><div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Issue Fuel</button></div></form>
</div></div></div>

<div class="modal fade app-form-modal" id="maintenanceModal" tabindex="-1" aria-labelledby="maintenanceModalTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg modal-fullscreen-sm-down"><div class="modal-content">
<form method="post" action="<?= base_url('fleet/save_maintenance'); ?>"><?= csrf_field(); ?><div class="modal-header"><h2 class="modal-title fs-5" id="maintenanceModalTitle">Maintenance / Repair</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div><div class="modal-body"><div class="row g-3">
<input type="hidden" name="id"><div class="col-sm-3"><label class="form-label">Maintenance No.</label><input class="form-control" name="maintenance_number" placeholder="Auto"></div>
<div class="col-sm-3"><label class="form-label">Vehicle</label><select class="form-select" name="vehicle_id"><option value="">Select</option><?php foreach($vehicles as $row): ?><option value="<?= (int) $row['id']; ?>"><?= fleet_e($row['vehicle_code'].' '.$row['plate_number']); ?></option><?php endforeach; ?></select></div>
<div class="col-sm-3"><label class="form-label">Type</label><select class="form-select" name="maintenance_type"><?php foreach($maintenance_types as $opt): ?><option value="<?= fleet_e($opt['setting_key']); ?>"><?= fleet_e($opt['setting_label']); ?></option><?php endforeach; ?></select></div>
<div class="col-sm-3"><label class="form-label">Service Date</label><input class="form-control" type="date" name="service_date"></div>
<div class="col-sm-3"><label class="form-label">Odometer</label><input class="form-control" type="number" step="0.01" name="odometer_reading"></div>
<div class="col-sm-3"><label class="form-label">Provider</label><input class="form-control" name="service_provider"></div>
<div class="col-sm-2"><label class="form-label">Labor Cost</label><input class="form-control" type="number" step="0.01" name="labor_cost" value="0"></div>
<div class="col-sm-2"><label class="form-label">Parts Cost</label><input class="form-control" type="number" step="0.01" name="parts_cost" value="0"></div>
<div class="col-sm-2"><label class="form-label">Status</label><select class="form-select" name="status"><option value="scheduled">Scheduled</option><option value="in_progress">In Progress</option><option value="completed">Completed</option><option value="cancelled">Cancelled</option></select></div>
<div class="col-sm-3"><label class="form-label">Next Service Date</label><input class="form-control" type="date" name="next_service_date"></div>
<div class="col-sm-3"><label class="form-label">Next Odometer</label><input class="form-control" type="number" step="0.01" name="next_service_odometer"></div>
<div class="col-sm-6"><label class="form-label">Parts Used</label><textarea class="form-control" name="parts_used" rows="3" placeholder="One part/material per line"></textarea></div>
<div class="col-sm-6"><label class="form-label">Remarks</label><textarea class="form-control" name="remarks" rows="3"></textarea></div>
</div></div><div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save Maintenance</button></div></form>
</div></div></div>

<div class="modal fade app-form-modal" id="documentModal" tabindex="-1" aria-labelledby="documentModalTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down"><div class="modal-content">
<form method="post" action="<?= base_url('fleet/save_document'); ?>"><?= csrf_field(); ?><div class="modal-header"><h2 class="modal-title fs-5" id="documentModalTitle">Vehicle Document</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div><div class="modal-body">
<input type="hidden" name="id"><label class="form-label">Vehicle</label><select class="form-select" name="vehicle_id"><option value="">Select</option><?php foreach($vehicles as $row): ?><option value="<?= (int) $row['id']; ?>"><?= fleet_e($row['vehicle_code'].' '.$row['plate_number']); ?></option><?php endforeach; ?></select>
<label class="form-label">Document Type</label><select class="form-select" name="document_type"><?php foreach($document_types as $opt): ?><option value="<?= fleet_e($opt['setting_key']); ?>"><?= fleet_e($opt['setting_label']); ?></option><?php endforeach; ?></select>
<label class="form-label">Document Number</label><input class="form-control" name="document_number">
<label class="form-label">Issue Date</label><input class="form-control" type="date" name="issue_date">
<label class="form-label">Expiry Date</label><input class="form-control" type="date" name="expiry_date">
<label class="form-label">File Attachment ID</label><input class="form-control" type="number" name="file_attachment_id">
<label class="form-label">Status</label><select class="form-select" name="status"><option value="active">Active</option><option value="expired">Expired</option><option value="missing">Missing</option><option value="cancelled">Cancelled</option><option value="archived">Archived</option></select>
<label class="form-label">Remarks</label><textarea class="form-control" name="remarks" rows="2"></textarea>
</div><div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save Document</button></div></form>
</div></div></div>

<div class="modal fade app-form-modal" id="incidentModal" tabindex="-1" aria-labelledby="incidentModalTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg modal-fullscreen-sm-down"><div class="modal-content">
<form method="post" action="<?= base_url('fleet/save_incident'); ?>"><?= csrf_field(); ?><div class="modal-header"><h2 class="modal-title fs-5" id="incidentModalTitle">Incident Report</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div><div class="modal-body"><div class="row g-3">
<input type="hidden" name="id"><div class="col-sm-3"><label class="form-label">Incident No.</label><input class="form-control" name="incident_number" placeholder="Auto"></div>
<div class="col-sm-3"><label class="form-label">Vehicle</label><select class="form-select" name="vehicle_id"><option value="">Select</option><?php foreach($vehicles as $row): ?><option value="<?= (int) $row['id']; ?>"><?= fleet_e($row['vehicle_code'].' '.$row['plate_number']); ?></option><?php endforeach; ?></select></div>
<div class="col-sm-3"><label class="form-label">Driver</label><select class="form-select" name="driver_id"><option value="">Select</option><?php foreach($drivers as $row): ?><option value="<?= (int) $row['id']; ?>"><?= fleet_e($row['full_name']); ?></option><?php endforeach; ?></select></div>
<div class="col-sm-3"><label class="form-label">Trip Ticket</label><select class="form-select" name="trip_ticket_id"><option value="">None</option><?php foreach($trips as $row): ?><option value="<?= (int) $row['id']; ?>"><?= fleet_e($row['trip_ticket_number']); ?></option><?php endforeach; ?></select></div>
<div class="col-sm-3"><label class="form-label">Incident Date</label><input class="form-control" type="datetime-local" name="incident_date"></div>
<div class="col-sm-5"><label class="form-label">Location</label><input class="form-control" name="location"></div>
<div class="col-sm-2"><label class="form-label">Estimated Cost</label><input class="form-control" type="number" step="0.01" name="estimated_cost" value="0"></div>
<div class="col-sm-2"><label class="form-label">Status</label><select class="form-select" name="status"><option value="reported">Reported</option><option value="under_review">Under Review</option><option value="resolved">Resolved</option><option value="closed">Closed</option></select></div>
<div class="col-sm-6"><label class="form-label">Description</label><textarea class="form-control" name="description" rows="3"></textarea></div>
<div class="col-sm-6"><label class="form-label">Damage Description</label><textarea class="form-control" name="damage_description" rows="3"></textarea></div>
<div class="col-sm-12"><label class="form-label">Remarks</label><input class="form-control" name="remarks"></div>
</div></div><div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save Incident</button></div></form>
</div></div></div>

<div class="modal fade app-form-modal" id="settingModal" tabindex="-1" aria-labelledby="settingModalTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-fullscreen-sm-down"><div class="modal-content">
<form method="post" action="<?= base_url('fleet/save_setting'); ?>"><?= csrf_field(); ?><div class="modal-header"><h2 class="modal-title fs-5" id="settingModalTitle">Fleet Setting</h2><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div><div class="modal-body">
<label class="form-label">Group</label><select class="form-select" name="setting_group"><option value="vehicle_type">Vehicle Types</option><option value="fuel_type">Fuel Types</option><option value="maintenance_type">Maintenance Types</option><option value="fleet_status">Fleet Status Options</option><option value="fuel_vendor">Fuel Vendors</option><option value="trip_purpose">Trip Purposes</option><option value="document_type">Vehicle Document Types</option><option value="numbering">Fleet Numbering Series</option></select>
<label class="form-label">Key</label><input class="form-control" name="setting_key">
<label class="form-label">Label</label><input class="form-control" name="setting_label">
<label class="form-label">Sort Order</label><input class="form-control" type="number" name="sort_order" value="0">
<label class="form-label">Status</label><select class="form-select" name="status"><option value="active">Active</option><option value="inactive">Inactive</option></select>
</div><div class="modal-footer"><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button><button class="btn btn-primary">Save Setting</button></div></form>
</div></div></div>
