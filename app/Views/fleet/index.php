<?php $this->extend('layouts/main'); ?>
<?= $this->section('content'); ?>
<div class="container-fluid px-3 px-md-4 py-3 fleet-shell">
<?php
if (!function_exists('fleet_e')) {
    function fleet_e($value) { return esc((string) $value); }
    function fleet_money($value) { return number_format((float) $value, 2); }
    function fleet_label($value) { return ucwords(str_replace('_', ' ', strtolower((string) $value))); }
    function fleet_status_class($value) { $value = strtolower((string)$value); if (in_array($value, ['active','completed','issued','approved','liquidated','resolved'], true)) return 'success'; if (in_array($value, ['under_repair','for_maintenance','requested','in_progress','dispatched','under_review','scheduled'], true)) return 'warning'; if (in_array($value, ['cancelled','archived','disposed','suspended','expired','rejected'], true)) return 'danger'; return 'secondary'; }
}
$summary = is_array($summary) ? $summary : array();
$vehicles = is_array($vehicles) ? $vehicles : array();
$drivers = is_array($drivers) ? $drivers : array();
$active_drivers = is_array($active_drivers) ? $active_drivers : array();
$offices = is_array($offices) ? $offices : array();
$citizens = is_array($citizens) ? $citizens : array();
$trips = is_array($trips) ? $trips : array();
$fuel_requests = is_array($fuel_requests) ? $fuel_requests : array();
$fuel_issuances = is_array($fuel_issuances) ? $fuel_issuances : array();
$maintenance_records = is_array($maintenance_records) ? $maintenance_records : array();
$vehicle_documents = is_array($vehicle_documents) ? $vehicle_documents : array();
$incidents = is_array($incidents) ? $incidents : array();
$cost_ledger = is_array($cost_ledger) ? $cost_ledger : array();
$settings = is_array($settings) ? $settings : array();
?>
<style>
.fleet-shell .fleet-tab-list { flex-wrap: nowrap; overflow-x: auto; scrollbar-width: thin; }
.fleet-shell .fleet-tab-list .nav-link { white-space: nowrap; }
.fleet-shell .management-content { padding-top: 1rem; }
.fleet-shell .fleet-actions { display: inline-flex; align-items: center; gap: .35rem; flex-wrap: wrap; }
.fleet-shell .fleet-status { white-space: nowrap; }
.fleet-shell .fleet-print-frame { display: block; width: 100%; min-height: 68vh; border: 0; background: #fff; }
.app-form-modal .modal-content { display: flex; flex-direction: column; }
.app-form-modal .modal-content > form { display: flex; flex: 1 1 auto; flex-direction: column; min-height: 0; }
.app-form-modal .modal-content > form > .modal-body { flex: 1 1 auto; }
@media (max-width: 575.98px) { .fleet-shell .fleet-print-frame { min-height: 62vh; } }
</style>

<header class="page-heading">
    <div><h1 class="h3 mb-0">Fleet Management</h1></div>
    <div class="d-flex flex-wrap align-items-end gap-2">
        <form class="d-flex align-items-end gap-2" method="get" action="<?= base_url('fleet'); ?>">
            <div><label class="form-label visually-hidden" for="fleet-search">Search vehicles</label><input id="fleet-search" class="form-control" name="search" value="<?= fleet_e($search); ?>" placeholder="Search vehicle or plate"></div>
            <button class="btn btn-outline-secondary" type="submit">Search</button>
        </form>
        <?php if (in_array('permissions.manage', $fleetPermissions ?? [], true)): ?><a class="btn btn-outline-secondary" href="<?= base_url('fleet/permissions'); ?>">Permissions</a><?php endif; ?>
    </div>
</header>

<div class="management-tabs">
        <ul class="nav nav-tabs fleet-tab-list" role="tablist" aria-label="Fleet sections">
            <?php if (in_array('dashboard.view', $fleetPermissions ?? [], true)): ?><li class="nav-item"><button class="nav-link active" type="button" data-bs-toggle="tab" data-bs-target="#dashboard" role="tab">Dashboard</button></li><?php endif; ?>
            <?php if (in_array('vehicles.view', $fleetPermissions ?? [], true)): ?><li class="nav-item"><button class="nav-link" type="button" data-bs-toggle="tab" data-bs-target="#vehicles" role="tab">Vehicles</button></li><?php endif; ?>
            <?php if (in_array('drivers.view', $fleetPermissions ?? [], true)): ?><li class="nav-item"><button class="nav-link" type="button" data-bs-toggle="tab" data-bs-target="#drivers" role="tab">Drivers</button></li><?php endif; ?>
            <?php if (in_array('trips.view', $fleetPermissions ?? [], true)): ?><li class="nav-item"><button class="nav-link" type="button" data-bs-toggle="tab" data-bs-target="#trips" role="tab">Trip Tickets</button></li><?php endif; ?>
            <?php if (in_array('fuel.view', $fleetPermissions ?? [], true)): ?><li class="nav-item"><button class="nav-link" type="button" data-bs-toggle="tab" data-bs-target="#fuel" role="tab">Fuel</button></li><?php endif; ?>
            <?php if (in_array('maintenance.view', $fleetPermissions ?? [], true)): ?><li class="nav-item"><button class="nav-link" type="button" data-bs-toggle="tab" data-bs-target="#maintenance" role="tab">Maintenance</button></li><?php endif; ?>
            <?php if (in_array('documents.manage', $fleetPermissions ?? [], true)): ?><li class="nav-item"><button class="nav-link" type="button" data-bs-toggle="tab" data-bs-target="#documents" role="tab">Documents</button></li><?php endif; ?>
            <?php if (in_array('incidents.view', $fleetPermissions ?? [], true)): ?><li class="nav-item"><button class="nav-link" type="button" data-bs-toggle="tab" data-bs-target="#incidents" role="tab">Incidents</button></li><?php endif; ?>
            <?php if (in_array('costs.view', $fleetPermissions ?? [], true)): ?><li class="nav-item"><button class="nav-link" type="button" data-bs-toggle="tab" data-bs-target="#costs" role="tab">Costs</button></li><?php endif; ?>
            <?php if (in_array('reports.view', $fleetPermissions ?? [], true)): ?><li class="nav-item"><button class="nav-link" type="button" data-bs-toggle="tab" data-bs-target="#reports" role="tab">Reports</button></li><?php endif; ?>
            <?php if (in_array('settings.manage', $fleetPermissions ?? [], true)): ?><li class="nav-item"><button class="nav-link" type="button" data-bs-toggle="tab" data-bs-target="#settings" role="tab">Settings</button></li><?php endif; ?>
        </ul>
        <div class="tab-content management-content">
            <?php if (in_array('dashboard.view', $fleetPermissions ?? [], true)): ?><div class="tab-pane fade show active" id="dashboard">
                <?php
                $card_groups = [
                    'Vehicles' => ['Total vehicles'=>'total_vehicles','Active vehicles'=>'active_vehicles','Under repair'=>'under_repair','Due maintenance'=>'due_for_maintenance'],
                    'Compliance' => ['Expiring registration'=>'expiring_registration','Expiring insurance'=>'expiring_insurance'],
                    'Operations' => ['Active trip tickets'=>'active_trip_tickets','Open incidents'=>'open_incidents'],
                    'Monthly costs' => ['Fuel issued this month'=>'fuel_issued_month','Maintenance this month'=>'maintenance_cost_month'],
                ];
                ?>
                <section class="data-section mt-0 pt-0 border-0"><div class="row row-cols-2 row-cols-md-3 row-cols-xl-5 g-3">
                    <?php foreach ($card_groups as $cards): foreach ($cards as $label=>$key): $value=$summary[$key]??0; $money=in_array($key,['fuel_issued_month','maintenance_cost_month'],true); ?>
                    <div class="col"><div class="border-start border-3 border-primary ps-3"><div class="small text-secondary"><?= fleet_e($label); ?></div><div class="fs-4 fw-semibold"><?= $money?'PHP '.fleet_money($value):number_format((float)$value); ?></div></div></div>
                    <?php endforeach; endforeach; ?>
                </div></section>
                <div class="row g-4">
                    <div class="col-lg-6"><section class="data-section"><div class="section-heading"><h2 class="h5 mb-0">Vehicle status distribution</h2></div><div class="table-responsive"><table class="table table-sm table-hover align-middle"><thead><tr><th>Status</th><th>Total</th></tr></thead><tbody><?php foreach ((array)($charts['vehicle_status'] ?? []) as $row): ?><tr><td><?= fleet_label($row['label']); ?></td><td><?= number_format((int)$row['total_rows']); ?></td></tr><?php endforeach; ?><?php if (empty($charts['vehicle_status'])): ?><tr><td colspan="2" class="text-secondary">No vehicle records yet.</td></tr><?php endif; ?></tbody></table></div></section></div>
                    <div class="col-lg-6"><section class="data-section"><div class="section-heading"><h2 class="h5 mb-0">Monthly operating cost</h2></div><div class="table-responsive"><table class="table table-sm table-hover align-middle"><thead><tr><th>Month</th><th>Amount</th></tr></thead><tbody><?php foreach ((array)($charts['monthly_cost'] ?? []) as $row): ?><tr><td><?= fleet_e($row['label']); ?></td><td>PHP <?= fleet_money($row['total_rows']); ?></td></tr><?php endforeach; ?><?php if (empty($charts['monthly_cost'])): ?><tr><td colspan="2" class="text-secondary">No costs recorded yet.</td></tr><?php endif; ?></tbody></table></div></section></div>
                </div>
            </div><?php endif; ?>

            <?php if (in_array('vehicles.view', $fleetPermissions ?? [], true)): ?><div class="tab-pane fade" id="vehicles">
                <div class="section-heading"><h2 class="h5 mb-0">Vehicle Master Registry</h2><div class="fleet-actions"><?php if(in_array('assignments.manage',$fleetPermissions??[],true)): ?><button class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#assignmentModal">Assign vehicle</button><?php endif; ?><?php if(in_array('vehicles.manage',$fleetPermissions??[],true)): ?><button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#vehicleModal">New Vehicle</button><?php endif; ?></div></div>
                <div class="table-responsive"><table class="table table-sm table-hover align-middle data-table"><thead><tr><th>Code</th><th>Plate</th><th>Type</th><th>Vehicle</th><th>Office</th><th>Driver</th><th>Odometer</th><th>Status</th><th>Actions</th></tr></thead><tbody>
                <?php foreach($vehicles as $row): ?>
                    <tr>
                        <td><?= fleet_e($row['vehicle_code']); ?></td><td><?= fleet_e($row['plate_number']); ?></td><td><?= fleet_label($row['vehicle_type']); ?></td><td><?= fleet_e(trim($row['make'].' '.$row['model'].' '.$row['year_model'])); ?></td><td><?= fleet_e($row['office_name']); ?></td><td><?= fleet_e($row['driver_name']); ?></td><td><?= fleet_money($row['odometer_reading']); ?></td><td><span class="badge text-bg-<?= fleet_status_class($row['status']); ?>"><?= fleet_label($row['status']); ?></span></td>
                        <td><div class="fleet-actions"><?php if(in_array('vehicles.manage',$fleetPermissions??[],true)): ?><button class="btn btn-outline-secondary btn-sm js-edit" data-modal="#vehicleModal" data-row='<?= esc(json_encode($row, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP), 'attr'); ?>'>Edit</button><a class="btn btn-outline-secondary btn-sm" target="_blank" href="<?= base_url('fleet/verify_vehicle/'.$row['verification_code']); ?>">Verify</a><form class="d-inline" method="post" action="<?= base_url('fleet/archive_vehicle/'.$row['id']); ?>" data-confirm="Archive this vehicle?"><?= csrf_field(); ?><button class="btn btn-danger btn-sm" aria-label="Archive vehicle">Archive</button></form><?php endif; ?></div></td>
                    </tr>
                <?php endforeach; ?>
                </tbody></table></div>
                <div class="section-heading mt-4"><h2 class="h5 mb-0">Recent vehicle assignments</h2></div>
                <div class="table-responsive"><table class="table table-sm table-hover align-middle"><thead><tr><th>Date</th><th>Vehicle</th><th>Driver</th><th>Office</th><th>Purpose</th><th>Status</th></tr></thead><tbody><?php foreach(($assignments ?? []) as $assignment): ?><tr><td><?= fleet_e($assignment['assignment_date']); ?></td><td><?= fleet_e($assignment['vehicle_code'].' '.$assignment['plate_number']); ?></td><td><?= fleet_e($assignment['driver_name']); ?></td><td><?= fleet_e($assignment['office_name']); ?></td><td><?= fleet_e($assignment['assignment_purpose']); ?></td><td><?= fleet_label($assignment['status']); ?></td></tr><?php endforeach; ?><?php if(empty($assignments)): ?><tr><td colspan="6" class="text-secondary">No assignments recorded.</td></tr><?php endif; ?></tbody></table></div>
            </div><?php endif; ?>

            <?php if (in_array('drivers.view', $fleetPermissions ?? [], true)): ?><div class="tab-pane fade" id="drivers">
                <div class="section-heading"><h2 class="h5 mb-0">Driver Registry</h2><?php if(in_array('drivers.manage',$fleetPermissions??[],true)): ?><button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#driverModal">New Driver</button><?php endif; ?></div>
                <div class="table-responsive"><table class="table table-sm table-hover align-middle data-table"><thead><tr><th>Code</th><th>Name</th><th>License</th><th>Expiry</th><th>Contact</th><th>Office</th><th>Status</th><th>Actions</th></tr></thead><tbody>
                <?php foreach($drivers as $row): ?><tr><td><?= fleet_e($row['driver_code']); ?></td><td><?= fleet_e($row['full_name']); ?></td><td><?= fleet_e($row['license_number']); ?></td><td><?= fleet_e($row['license_expiry_date']); ?></td><td><?= fleet_e($row['contact_number']); ?></td><td><?= fleet_e($row['office_name']); ?></td><td><span class="badge text-bg-<?= fleet_status_class($row['status']); ?>"><?= fleet_label($row['status']); ?></span></td><td><?php if(in_array('drivers.manage',$fleetPermissions??[],true)): ?><button class="btn btn-outline-secondary btn-sm js-edit" data-modal="#driverModal" data-row='<?= esc(json_encode($row, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP), 'attr'); ?>'>Edit</button><?php endif; ?></td></tr><?php endforeach; ?>
                </tbody></table></div>
            </div><?php endif; ?>

            <?php if (in_array('trips.view', $fleetPermissions ?? [], true)): ?><div class="tab-pane fade" id="trips">
                <div class="section-heading"><h2 class="h5 mb-0">Trip Ticket Management</h2><?php if(in_array('trips.manage',$fleetPermissions??[],true)): ?><button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#tripModal">New Trip Ticket</button><?php endif; ?></div>
                <div class="table-responsive"><table class="table table-sm table-hover align-middle data-table"><thead><tr><th>No.</th><th>Vehicle</th><th>Driver</th><th>Destination</th><th>Purpose</th><th>Departure</th><th>Distance</th><th>Status</th><th>Actions</th></tr></thead><tbody>
                <?php foreach($trips as $row): ?>
                    <tr><td><?= fleet_e($row['trip_ticket_number']); ?></td><td><?= fleet_e($row['vehicle_code'].' '.$row['plate_number']); ?></td><td><?= fleet_e($row['driver_name']); ?></td><td><?= fleet_e($row['destination']); ?></td><td><?= fleet_e($row['purpose']); ?></td><td><?= fleet_e($row['departure_datetime']); ?></td><td><?= fleet_money($row['distance_travelled']); ?></td><td><span class="badge text-bg-<?= fleet_status_class($row['status']); ?>"><?= fleet_label($row['status']); ?></span></td>
                    <td><div class="fleet-actions"><?php if(in_array('trips.manage',$fleetPermissions??[],true)): ?><button class="btn btn-outline-secondary btn-sm js-edit" data-modal="#tripModal" data-row='<?= esc(json_encode($row, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP), 'attr'); ?>'>Edit</button><?php endif; ?><?php if(in_array('trips.approve',$fleetPermissions??[],true)): ?><form class="d-inline" method="post" action="<?= base_url('fleet/approve_trip/'.$row['id']); ?>"><?= csrf_field(); ?><button class="btn btn-success btn-sm">Approve</button></form><?php endif; ?><?php if(in_array('trips.dispatch',$fleetPermissions??[],true)): ?><form class="d-inline" method="post" action="<?= base_url('fleet/dispatch_trip/'.$row['id']); ?>"><?= csrf_field(); ?><button class="btn btn-warning btn-sm">Dispatch</button></form><?php endif; ?><?php if(in_array('trips.complete',$fleetPermissions??[],true)): ?><button class="btn btn-primary btn-sm js-complete-trip" data-id="<?= (int)$row['id']; ?>" data-start="<?= fleet_e($row['start_odometer']); ?>" data-bs-toggle="modal" data-bs-target="#completeTripModal">Complete</button><?php endif; ?><button class="btn btn-outline-secondary btn-sm js-print-preview" data-title="Trip Ticket <?= fleet_e($row['trip_ticket_number']); ?>" data-url="<?= base_url('fleet/print_trip/'.$row['id']); ?>">Print</button></div></td></tr>
                <?php endforeach; ?>
                </tbody></table></div>
            </div><?php endif; ?>

            <?php if (in_array('fuel.view', $fleetPermissions ?? [], true)): ?><div class="tab-pane fade" id="fuel">
                <div class="section-heading"><h2 class="h5 mb-0">Fuel Requests and Issuance</h2><div class="fleet-actions"><?php if(in_array('fuel.manage',$fleetPermissions??[],true)): ?><button class="btn btn-outline-secondary btn-sm" data-bs-toggle="modal" data-bs-target="#fuelRequestModal">Fuel request</button><button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#fuelIssueModal">Issue fuel</button><?php endif; ?></div></div>
                <div class="row"><div class="col-md-5"><section class="data-section mt-0 pt-0 border-0"><h2 class="h6">Requests</h2><div class="table-responsive"><table class="table table-sm table-hover align-middle"><thead><tr><th>No.</th><th>Vehicle</th><th>Liters</th><th>Status</th></tr></thead><tbody><?php foreach($fuel_requests as $row): ?><tr><td><?= fleet_e($row['fuel_request_number']); ?></td><td><?= fleet_e($row['vehicle_code']); ?></td><td><?= fleet_money($row['requested_liters']); ?></td><td><span class="badge text-bg-<?= fleet_status_class($row['status']); ?>"><?= fleet_label($row['status']); ?></span></td></tr><?php endforeach; ?></tbody></table></div></section></div>
                <div class="col-md-7"><section class="data-section mt-0 pt-0 border-0"><h2 class="h6">Issuances</h2><div class="table-responsive"><table class="table table-sm table-hover align-middle data-table"><thead><tr><th>Ref</th><th>Vehicle</th><th>Driver</th><th>Liters</th><th>Cost</th><th>Status</th><th>Print</th></tr></thead><tbody><?php foreach($fuel_issuances as $row): ?><tr><td><?= fleet_e($row['fuel_reference_number']); ?></td><td><?= fleet_e($row['vehicle_code']); ?></td><td><?= fleet_e($row['driver_name']); ?></td><td><?= fleet_money($row['liters_issued']); ?></td><td>PHP <?= fleet_money($row['total_cost']); ?></td><td><span class="badge text-bg-<?= fleet_status_class($row['status']); ?>"><?= fleet_label($row['status']); ?></span></td><td><button class="btn btn-outline-secondary btn-sm js-print-preview" data-title="Fuel Slip <?= fleet_e($row['fuel_reference_number']); ?>" data-url="<?= base_url('fleet/print_fuel/'.$row['id']); ?>">Print</button></td></tr><?php endforeach; ?></tbody></table></div></section></div></div>
            </div><?php endif; ?>

            <?php if (in_array('maintenance.view', $fleetPermissions ?? [], true)): ?><div class="tab-pane fade" id="maintenance">
                <div class="section-heading"><h2 class="h5 mb-0">Maintenance and Repair</h2><?php if(in_array('maintenance.manage',$fleetPermissions??[],true)): ?><button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#maintenanceModal">New maintenance</button><?php endif; ?></div>
                <div class="table-responsive"><table class="table table-sm table-hover align-middle data-table"><thead><tr><th>No.</th><th>Vehicle</th><th>Type</th><th>Service Date</th><th>Provider</th><th>Total Cost</th><th>Next Service</th><th>Status</th><th>Actions</th></tr></thead><tbody>
                <?php foreach($maintenance_records as $row): ?><tr><td><?= fleet_e($row['maintenance_number']); ?></td><td><?= fleet_e($row['vehicle_code'].' '.$row['plate_number']); ?></td><td><?= fleet_label($row['maintenance_type']); ?></td><td><?= fleet_e($row['service_date']); ?></td><td><?= fleet_e($row['service_provider']); ?></td><td>PHP <?= fleet_money($row['total_cost']); ?></td><td><?= fleet_e($row['next_service_date']); ?></td><td><span class="badge text-bg-<?= fleet_status_class($row['status']); ?>"><?= fleet_label($row['status']); ?></span></td><td><div class="fleet-actions"><?php if(in_array('maintenance.manage',$fleetPermissions??[],true)): ?><button class="btn btn-outline-secondary btn-sm js-edit" data-modal="#maintenanceModal" data-row='<?= esc(json_encode($row, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP), 'attr'); ?>'>Edit</button><form class="d-inline" method="post" action="<?= base_url('fleet/complete_maintenance/'.$row['id']); ?>"><?= csrf_field(); ?><button class="btn btn-success btn-sm">Complete</button></form><?php endif; ?></div></td></tr><?php endforeach; ?>
                </tbody></table></div>
            </div><?php endif; ?>

            <?php if (in_array('documents.manage', $fleetPermissions ?? [], true)): ?><div class="tab-pane fade" id="documents">
                <div class="section-heading"><h2 class="h5 mb-0">Vehicle Documents</h2><button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#documentModal">Add document</button></div>
                <div class="table-responsive"><table class="table table-sm table-hover align-middle data-table"><thead><tr><th>Vehicle</th><th>Type</th><th>Number</th><th>Issue</th><th>Expiry</th><th>Status</th><th>Actions</th></tr></thead><tbody>
                <?php foreach($vehicle_documents as $row): ?><tr><td><?= fleet_e($row['vehicle_code'].' '.$row['plate_number']); ?></td><td><?= fleet_label($row['document_type']); ?></td><td><?= fleet_e($row['document_number']); ?></td><td><?= fleet_e($row['issue_date']); ?></td><td><?= fleet_e($row['expiry_date']); ?></td><td><span class="badge text-bg-<?= fleet_status_class($row['status']); ?>"><?= fleet_label($row['status']); ?></span></td><td><button class="btn btn-outline-secondary btn-sm js-edit" data-modal="#documentModal" data-row='<?= esc(json_encode($row, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP), 'attr'); ?>'>Edit</button></td></tr><?php endforeach; ?>
                </tbody></table></div>
            </div><?php endif; ?>

            <?php if (in_array('incidents.view', $fleetPermissions ?? [], true)): ?><div class="tab-pane fade" id="incidents">
                <div class="section-heading"><h2 class="h5 mb-0">Incident and Accident Reports</h2><?php if(in_array('incidents.manage',$fleetPermissions??[],true)): ?><button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#incidentModal">New incident</button><?php endif; ?></div>
                <div class="table-responsive"><table class="table table-sm table-hover align-middle data-table"><thead><tr><th>No.</th><th>Vehicle</th><th>Driver</th><th>Date</th><th>Location</th><th>Estimated Cost</th><th>Status</th><th>Actions</th></tr></thead><tbody>
                <?php foreach($incidents as $row): ?><tr><td><?= fleet_e($row['incident_number']); ?></td><td><?= fleet_e($row['vehicle_code'].' '.$row['plate_number']); ?></td><td><?= fleet_e($row['driver_name']); ?></td><td><?= fleet_e($row['incident_date']); ?></td><td><?= fleet_e($row['location']); ?></td><td>PHP <?= fleet_money($row['estimated_cost']); ?></td><td><span class="badge text-bg-<?= fleet_status_class($row['status']); ?>"><?= fleet_label($row['status']); ?></span></td><td><?php if(in_array('incidents.manage',$fleetPermissions??[],true)): ?><button class="btn btn-outline-secondary btn-sm js-edit" data-modal="#incidentModal" data-row='<?= esc(json_encode($row, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP), 'attr'); ?>'>Edit</button><?php endif; ?></td></tr><?php endforeach; ?>
                </tbody></table></div>
            </div><?php endif; ?>

            <?php if (in_array('costs.view', $fleetPermissions ?? [], true)): ?><div class="tab-pane fade" id="costs">
                <div class="section-heading"><h2 class="h5 mb-0">Fleet Cost Ledger</h2></div>
                <div class="table-responsive"><table class="table table-sm table-hover align-middle data-table"><thead><tr><th>Date</th><th>Vehicle</th><th>Type</th><th>Source</th><th>Amount</th><th>Remarks</th></tr></thead><tbody><?php foreach($cost_ledger as $row): ?><tr><td><?= fleet_e($row['transaction_date']); ?></td><td><?= fleet_e($row['vehicle_code'].' '.$row['plate_number']); ?></td><td><?= fleet_label($row['cost_type']); ?></td><td><?= fleet_e($row['source_module'].' #'.$row['source_record_id']); ?></td><td>PHP <?= fleet_money($row['amount']); ?></td><td><?= fleet_e($row['remarks']); ?></td></tr><?php endforeach; ?></tbody></table></div>
            </div><?php endif; ?>

            <?php if (in_array('reports.view', $fleetPermissions ?? [], true)): ?><div class="tab-pane fade" id="reports">
                <div class="section-heading"><h2 class="h5 mb-0">Fleet Reports</h2></div>
                <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3"><?php foreach($reports as $report): ?><div class="col"><div class="border-start border-3 border-primary ps-3"><div class="small text-secondary">Report</div><strong><?= fleet_e($report); ?></strong></div></div><?php endforeach; ?></div>
            </div><?php endif; ?>

            <?php if (in_array('settings.manage', $fleetPermissions ?? [], true)): ?><div class="tab-pane fade" id="settings">
                <div class="section-heading"><h2 class="h5 mb-0">Fleet Maintenance Settings</h2><button class="btn btn-primary btn-sm" data-bs-toggle="modal" data-bs-target="#settingModal">New setting</button></div>
                <div class="table-responsive"><table class="table table-sm table-hover align-middle data-table"><thead><tr><th>Group</th><th>Key</th><th>Label</th><th>Sort</th><th>Status</th><th>Actions</th></tr></thead><tbody><?php foreach($settings as $row): ?><tr><td><?= fleet_e($row['setting_group']); ?></td><td><?= fleet_e($row['setting_key']); ?></td><td><?= fleet_e($row['setting_label']); ?></td><td><?= (int) $row['sort_order']; ?></td><td><span class="badge text-bg-<?= fleet_status_class($row['status']); ?>"><?= fleet_label($row['status']); ?></span></td><td><button class="btn btn-outline-secondary btn-sm js-edit" data-modal="#settingModal" data-row='<?= esc(json_encode($row, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP), 'attr'); ?>'>Edit</button></td></tr><?php endforeach; ?></tbody></table></div>
            </div><?php endif; ?>
        </div>
    </div>
</div>

<?= $this->include('fleet/_modals'); ?>
<div class="modal fade app-form-modal fleet-print-modal" id="fleetPrintModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-xl modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <h2 class="modal-title fs-5" id="fleetPrintTitle">Print Preview</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <iframe class="fleet-print-frame" id="fleetPrintFrame" title="Fleet print preview"></iframe>
            </div>
            <div class="modal-footer">
                <a class="btn btn-outline-secondary" id="fleetPrintOpen" target="_blank" href="#">Open in new tab</a>
                <button class="btn btn-primary" type="button" id="fleetPrintNow">Print / PDF</button>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection(); ?>
<?= $this->section('javascript'); ?>
<script <?= csp_script_nonce() ?>>
(() => {
  const showModal = element => bootstrap.Modal.getOrCreateInstance(element).show();
  document.addEventListener('click', event => {
    const edit=event.target.closest('.js-edit');
    if(edit){const modal=document.querySelector(edit.dataset.modal);if(modal){const form=modal.querySelector('form');if(form)form.reset();try{const row=JSON.parse(edit.dataset.row||'{}');Object.entries(row).forEach(([key,value])=>{const field=form?.elements.namedItem(key);if(field)field.value=value??'';});}catch{}showModal(modal);}}
    const complete=event.target.closest('.js-complete-trip');if(complete){document.getElementById('completeTripId').value=complete.dataset.id;document.getElementById('completeTripStart').textContent=complete.dataset.start;}
    const preview=event.target.closest('.js-print-preview');if(preview){const url=preview.dataset.url;document.getElementById('fleetPrintTitle').textContent=preview.dataset.title||'Print Preview';document.getElementById('fleetPrintOpen').href=url;document.getElementById('fleetPrintFrame').src=url;showModal(document.getElementById('fleetPrintModal'));}
  });
  document.getElementById('fleetPrintNow')?.addEventListener('click',()=>document.getElementById('fleetPrintFrame').contentWindow.print());
})();
</script>
<?= $this->endSection(); ?>
