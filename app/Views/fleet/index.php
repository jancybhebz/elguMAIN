<?php $this->extend('layouts/main'); ?>

<?= $this->section('styles'); ?>
<style>
.fleet-shell .fleet-tab-list { flex-wrap: nowrap; overflow-x: auto; scrollbar-width: thin; }
.fleet-shell .fleet-tab-list .nav-link { display: inline-flex; align-items: center; gap: .4rem; white-space: nowrap; }
.fleet-shell .fleet-tab-list .nav-link .feather { width: 15px; height: 15px; flex: 0 0 auto; }
.fleet-shell .management-content { padding: 1.25rem 0 0; }
.fleet-shell .fleet-print-frame { display: block; width: 100%; min-height: 68vh; border: 0; background: #fff; }
@media (max-width: 575.98px) { .fleet-shell .fleet-print-frame { min-height: 62vh; } }
</style>
<?= $this->endSection(); ?>

<?= $this->section('content'); ?>
<?php
if (!function_exists('fleet_e')) {
    function fleet_e($value) { return esc((string) $value); }
    function fleet_money($value) { return number_format((float) $value, 2); }
    function fleet_label($value) { return ucwords(str_replace('_', ' ', strtolower((string) $value))); }
    function fleet_status_class($value) {
        $value = strtolower((string) $value);
        if (in_array($value, ['active', 'completed', 'issued', 'approved', 'liquidated', 'resolved'], true)) return 'success';
        if (in_array($value, ['under_repair', 'for_maintenance', 'requested', 'in_progress', 'dispatched', 'under_review', 'scheduled'], true)) return 'warning';
        if (in_array($value, ['cancelled', 'archived', 'disposed', 'suspended', 'expired', 'rejected'], true)) return 'danger';
        return 'secondary';
    }
}
$summary = is_array($summary) ? $summary : [];
$vehicles = is_array($vehicles) ? $vehicles : [];
$drivers = is_array($drivers) ? $drivers : [];
$active_drivers = is_array($active_drivers) ? $active_drivers : [];
$offices = is_array($offices) ? $offices : [];
$citizens = is_array($citizens) ? $citizens : [];
$trips = is_array($trips) ? $trips : [];
$fuel_requests = is_array($fuel_requests) ? $fuel_requests : [];
$fuel_issuances = is_array($fuel_issuances) ? $fuel_issuances : [];
$maintenance_records = is_array($maintenance_records) ? $maintenance_records : [];
$vehicle_documents = is_array($vehicle_documents) ? $vehicle_documents : [];
$incidents = is_array($incidents) ? $incidents : [];
$cost_ledger = is_array($cost_ledger) ? $cost_ledger : [];
$settings = is_array($settings) ? $settings : [];
?>

<div class="app-page fleet-shell">
    <header class="app-header">
        <div>
            <div class="app-eyebrow">Motor Pool &amp; Transport</div>
            <h1 class="app-header__title">Fleet Management</h1>
        </div>
        <div class="app-header__actions">
            <form class="d-flex flex-wrap align-items-center gap-2" method="get" action="<?= base_url('fleet'); ?>">
                <label class="form-label visually-hidden" for="fleet-search">Search vehicles</label>
                <input id="fleet-search" class="form-control" name="search" value="<?= fleet_e($search); ?>" placeholder="Search vehicle or plate">
                <button class="btn btn-outline-secondary" type="submit">
                    <i data-feather="search" aria-hidden="true"></i>
                    <span>Search</span>
                </button>
            </form>
            <?php if (in_array('permissions.manage', $fleetPermissions ?? [], true)): ?>
                <a class="btn btn-outline-secondary" href="<?= base_url('fleet/permissions'); ?>">
                    <i data-feather="shield" aria-hidden="true"></i>
                    <span>Permissions</span>
                </a>
            <?php endif; ?>
        </div>
    </header>

    <div class="management-tabs">
        <ul class="nav nav-tabs fleet-tab-list" role="tablist" aria-label="Fleet sections">
            <?php if (in_array('dashboard.view', $fleetPermissions ?? [], true)): ?><li class="nav-item"><button class="nav-link active" type="button" data-bs-toggle="tab" data-bs-target="#dashboard" role="tab"><i data-feather="grid" aria-hidden="true"></i><span>Dashboard</span></button></li><?php endif; ?>
            <?php if (in_array('vehicles.view', $fleetPermissions ?? [], true)): ?><li class="nav-item"><button class="nav-link" type="button" data-bs-toggle="tab" data-bs-target="#vehicles" role="tab"><i data-feather="truck" aria-hidden="true"></i><span>Vehicles</span></button></li><?php endif; ?>
            <?php if (in_array('drivers.view', $fleetPermissions ?? [], true)): ?><li class="nav-item"><button class="nav-link" type="button" data-bs-toggle="tab" data-bs-target="#drivers" role="tab"><i data-feather="users" aria-hidden="true"></i><span>Drivers</span></button></li><?php endif; ?>
            <?php if (in_array('trips.view', $fleetPermissions ?? [], true)): ?><li class="nav-item"><button class="nav-link" type="button" data-bs-toggle="tab" data-bs-target="#trips" role="tab"><i data-feather="navigation" aria-hidden="true"></i><span>Trip Tickets</span></button></li><?php endif; ?>
            <?php if (in_array('fuel.view', $fleetPermissions ?? [], true)): ?><li class="nav-item"><button class="nav-link" type="button" data-bs-toggle="tab" data-bs-target="#fuel" role="tab"><i data-feather="droplet" aria-hidden="true"></i><span>Fuel</span></button></li><?php endif; ?>
            <?php if (in_array('maintenance.view', $fleetPermissions ?? [], true)): ?><li class="nav-item"><button class="nav-link" type="button" data-bs-toggle="tab" data-bs-target="#maintenance" role="tab"><i data-feather="tool" aria-hidden="true"></i><span>Maintenance</span></button></li><?php endif; ?>
            <?php if (in_array('documents.manage', $fleetPermissions ?? [], true)): ?><li class="nav-item"><button class="nav-link" type="button" data-bs-toggle="tab" data-bs-target="#documents" role="tab"><i data-feather="file-text" aria-hidden="true"></i><span>Documents</span></button></li><?php endif; ?>
            <?php if (in_array('incidents.view', $fleetPermissions ?? [], true)): ?><li class="nav-item"><button class="nav-link" type="button" data-bs-toggle="tab" data-bs-target="#incidents" role="tab"><i data-feather="alert-triangle" aria-hidden="true"></i><span>Incidents</span></button></li><?php endif; ?>
            <?php if (in_array('costs.view', $fleetPermissions ?? [], true)): ?><li class="nav-item"><button class="nav-link" type="button" data-bs-toggle="tab" data-bs-target="#costs" role="tab"><i data-feather="dollar-sign" aria-hidden="true"></i><span>Costs</span></button></li><?php endif; ?>
            <?php if (in_array('reports.view', $fleetPermissions ?? [], true)): ?><li class="nav-item"><button class="nav-link" type="button" data-bs-toggle="tab" data-bs-target="#reports" role="tab"><i data-feather="bar-chart-2" aria-hidden="true"></i><span>Reports</span></button></li><?php endif; ?>
            <?php if (in_array('settings.manage', $fleetPermissions ?? [], true)): ?><li class="nav-item"><button class="nav-link" type="button" data-bs-toggle="tab" data-bs-target="#settings" role="tab"><i data-feather="settings" aria-hidden="true"></i><span>Settings</span></button></li><?php endif; ?>
        </ul>

        <div class="tab-content management-content">
            <?php if (in_array('dashboard.view', $fleetPermissions ?? [], true)): ?>
            <div class="tab-pane fade show active" id="dashboard">
                <?php
                $statCards = [
                    ['Total vehicles', $summary['total_vehicles'] ?? 0, 'truck', '', false],
                    ['Active vehicles', $summary['active_vehicles'] ?? 0, 'check-circle', 'app-stat-card__icon--success', false],
                    ['Under repair', $summary['under_repair'] ?? 0, 'tool', 'app-stat-card__icon--warning', false],
                    ['Due maintenance', $summary['due_for_maintenance'] ?? 0, 'clock', 'app-stat-card__icon--warning', false],
                    ['Expiring registration', $summary['expiring_registration'] ?? 0, 'file-text', 'app-stat-card__icon--danger', false],
                    ['Expiring insurance', $summary['expiring_insurance'] ?? 0, 'shield', 'app-stat-card__icon--danger', false],
                    ['Active trip tickets', $summary['active_trip_tickets'] ?? 0, 'navigation', 'app-stat-card__icon--info', false],
                    ['Open incidents', $summary['open_incidents'] ?? 0, 'alert-triangle', 'app-stat-card__icon--danger', false],
                    ['Fuel issued (month)', $summary['fuel_issued_month'] ?? 0, 'droplet', '', true],
                    ['Maintenance (month)', $summary['maintenance_cost_month'] ?? 0, 'dollar-sign', '', true],
                ];
                ?>
                <div class="row row-cols-2 row-cols-md-3 row-cols-xl-5 g-3 mb-4">
                    <?php foreach ($statCards as [$label, $value, $icon, $tone, $isMoney]): ?>
                        <div class="col">
                            <div class="app-stat-card">
                                <div class="app-stat-card__top">
                                    <span class="app-stat-card__label"><?= fleet_e($label); ?></span>
                                    <span class="app-stat-card__icon <?= fleet_e($tone); ?>"><i data-feather="<?= fleet_e($icon); ?>" aria-hidden="true"></i></span>
                                </div>
                                <div class="app-stat-card__value"><?= $isMoney ? '₱' . fleet_money($value) : number_format((float) $value); ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                <div class="row g-4">
                    <div class="col-lg-6">
                        <section class="app-card">
                            <div class="app-card__header"><h2 class="app-card__title">Vehicle status distribution</h2></div>
                            <div class="table-responsive">
                                <table class="table table-sm table-hover align-middle">
                                    <thead><tr><th>Status</th><th class="text-end">Total</th></tr></thead>
                                    <tbody>
                                        <?php foreach ((array) ($charts['vehicle_status'] ?? []) as $row): ?>
                                            <tr><td><?= fleet_label($row['label']); ?></td><td class="text-end fw-semibold"><?= number_format((int) $row['total_rows']); ?></td></tr>
                                        <?php endforeach; ?>
                                        <?php if (empty($charts['vehicle_status'])): ?><tr><td colspan="2" class="text-secondary">No vehicle records yet.</td></tr><?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    </div>
                    <div class="col-lg-6">
                        <section class="app-card">
                            <div class="app-card__header"><h2 class="app-card__title">Monthly operating cost</h2></div>
                            <div class="table-responsive">
                                <table class="table table-sm table-hover align-middle">
                                    <thead><tr><th>Month</th><th class="text-end">Amount</th></tr></thead>
                                    <tbody>
                                        <?php foreach ((array) ($charts['monthly_cost'] ?? []) as $row): ?>
                                            <tr><td><?= fleet_e($row['label']); ?></td><td class="text-end fw-semibold">₱<?= fleet_money($row['total_rows']); ?></td></tr>
                                        <?php endforeach; ?>
                                        <?php if (empty($charts['monthly_cost'])): ?><tr><td colspan="2" class="text-secondary">No costs recorded yet.</td></tr><?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <?php if (in_array('vehicles.view', $fleetPermissions ?? [], true)): ?>
            <div class="tab-pane fade" id="vehicles">
                <section class="app-card mb-4">
                    <div class="app-card__header">
                        <h2 class="app-card__title">Vehicle Master Registry</h2>
                        <div class="app-header__actions">
                            <?php if (in_array('assignments.manage', $fleetPermissions ?? [], true)): ?>
                                <button class="btn btn-outline-primary btn-sm" type="button" data-bs-toggle="modal" data-bs-target="#assignmentModal">
                                    <i data-feather="user-check" aria-hidden="true"></i><span>Assign vehicle</span>
                                </button>
                            <?php endif; ?>
                            <?php if (in_array('vehicles.manage', $fleetPermissions ?? [], true)): ?>
                                <button class="btn btn-primary btn-sm" type="button" data-bs-toggle="modal" data-bs-target="#vehicleModal">
                                    <i data-feather="plus" aria-hidden="true"></i><span>New vehicle</span>
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle data-table">
                            <thead><tr><th>Code</th><th>Plate</th><th>Type</th><th>Vehicle</th><th>Office</th><th>Driver</th><th>Odometer</th><th>Status</th><th class="text-end actions-column">Actions</th></tr></thead>
                            <tbody>
                            <?php foreach ($vehicles as $row): ?>
                                <tr>
                                    <td class="fw-semibold"><?= fleet_e($row['vehicle_code']); ?></td>
                                    <td><?= fleet_e($row['plate_number']); ?></td>
                                    <td><?= fleet_label($row['vehicle_type']); ?></td>
                                    <td><?= fleet_e(trim($row['make'] . ' ' . $row['model'] . ' ' . $row['year_model'])); ?></td>
                                    <td><?= fleet_e($row['office_name']); ?></td>
                                    <td><?= fleet_e($row['driver_name']); ?></td>
                                    <td><?= fleet_money($row['odometer_reading']); ?></td>
                                    <td><span class="badge text-bg-<?= fleet_status_class($row['status']); ?>"><?= fleet_label($row['status']); ?></span></td>
                                    <td class="text-end">
                                        <div class="app-table-actions">
                                            <?php if (in_array('vehicles.manage', $fleetPermissions ?? [], true)): ?>
                                                <button type="button" class="btn btn-outline-secondary btn-sm js-edit" data-modal="#vehicleModal" data-row='<?= esc(json_encode($row, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP), 'attr'); ?>'>
                                                    <i data-feather="edit-2" aria-hidden="true"></i><span>Edit</span>
                                                </button>
                                                <a class="btn btn-outline-secondary btn-sm" target="_blank" href="<?= base_url('fleet/verify_vehicle/' . $row['verification_code']); ?>">
                                                    <i data-feather="external-link" aria-hidden="true"></i><span>Verify</span>
                                                </a>
                                                <form method="post" action="<?= base_url('fleet/archive_vehicle/' . $row['id']); ?>" data-confirm="Archive this vehicle?">
                                                    <?= csrf_field(); ?>
                                                    <button class="btn btn-outline-danger btn-sm" aria-label="Archive vehicle" title="Archive vehicle">
                                                        <i data-feather="archive" aria-hidden="true"></i><span>Archive</span>
                                                    </button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </section>

                <section class="app-card">
                    <div class="app-card__header"><h2 class="app-card__title">Recent vehicle assignments</h2></div>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle">
                            <thead><tr><th>Date</th><th>Vehicle</th><th>Driver</th><th>Office</th><th>Purpose</th><th>Status</th></tr></thead>
                            <tbody>
                                <?php foreach (($assignments ?? []) as $assignment): ?>
                                    <tr>
                                        <td><?= fleet_e($assignment['assignment_date']); ?></td>
                                        <td><?= fleet_e($assignment['vehicle_code'] . ' ' . $assignment['plate_number']); ?></td>
                                        <td><?= fleet_e($assignment['driver_name']); ?></td>
                                        <td><?= fleet_e($assignment['office_name']); ?></td>
                                        <td><?= fleet_e($assignment['assignment_purpose']); ?></td>
                                        <td><span class="badge text-bg-<?= fleet_status_class($assignment['status']); ?>"><?= fleet_label($assignment['status']); ?></span></td>
                                    </tr>
                                <?php endforeach; ?>
                                <?php if (empty($assignments)): ?><tr><td colspan="6" class="text-secondary">No assignments recorded.</td></tr><?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
            <?php endif; ?>

            <?php if (in_array('drivers.view', $fleetPermissions ?? [], true)): ?>
            <div class="tab-pane fade" id="drivers">
                <section class="app-card">
                    <div class="app-card__header">
                        <h2 class="app-card__title">Driver Registry</h2>
                        <?php if (in_array('drivers.manage', $fleetPermissions ?? [], true)): ?>
                            <button class="btn btn-primary btn-sm" type="button" data-bs-toggle="modal" data-bs-target="#driverModal">
                                <i data-feather="plus" aria-hidden="true"></i><span>New driver</span>
                            </button>
                        <?php endif; ?>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle data-table">
                            <thead><tr><th>Code</th><th>Name</th><th>License</th><th>Expiry</th><th>Contact</th><th>Office</th><th>Status</th><th class="text-end actions-column">Actions</th></tr></thead>
                            <tbody>
                            <?php foreach ($drivers as $row): ?>
                                <tr>
                                    <td class="fw-semibold"><?= fleet_e($row['driver_code']); ?></td>
                                    <td><?= fleet_e($row['full_name']); ?></td>
                                    <td><?= fleet_e($row['license_number']); ?></td>
                                    <td><?= fleet_e($row['license_expiry_date']); ?></td>
                                    <td><?= fleet_e($row['contact_number']); ?></td>
                                    <td><?= fleet_e($row['office_name']); ?></td>
                                    <td><span class="badge text-bg-<?= fleet_status_class($row['status']); ?>"><?= fleet_label($row['status']); ?></span></td>
                                    <td class="text-end">
                                        <div class="app-table-actions">
                                            <?php if (in_array('drivers.manage', $fleetPermissions ?? [], true)): ?>
                                                <button type="button" class="btn btn-outline-secondary btn-sm js-edit" data-modal="#driverModal" data-row='<?= esc(json_encode($row, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP), 'attr'); ?>'>
                                                    <i data-feather="edit-2" aria-hidden="true"></i><span>Edit</span>
                                                </button>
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
            <?php endif; ?>

            <?php if (in_array('trips.view', $fleetPermissions ?? [], true)): ?>
            <div class="tab-pane fade" id="trips">
                <section class="app-card">
                    <div class="app-card__header">
                        <h2 class="app-card__title">Trip Ticket Management</h2>
                        <?php if (in_array('trips.manage', $fleetPermissions ?? [], true)): ?>
                            <button class="btn btn-primary btn-sm" type="button" data-bs-toggle="modal" data-bs-target="#tripModal">
                                <i data-feather="plus" aria-hidden="true"></i><span>New trip ticket</span>
                            </button>
                        <?php endif; ?>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle data-table">
                            <thead><tr><th>No.</th><th>Vehicle</th><th>Driver</th><th>Destination</th><th>Purpose</th><th>Departure</th><th>Distance</th><th>Status</th><th class="text-end actions-column">Actions</th></tr></thead>
                            <tbody>
                            <?php foreach ($trips as $row): ?>
                                <tr>
                                    <td class="fw-semibold"><?= fleet_e($row['trip_ticket_number']); ?></td>
                                    <td><?= fleet_e($row['vehicle_code'] . ' ' . $row['plate_number']); ?></td>
                                    <td><?= fleet_e($row['driver_name']); ?></td>
                                    <td><?= fleet_e($row['destination']); ?></td>
                                    <td><?= fleet_e($row['purpose']); ?></td>
                                    <td><?= fleet_e($row['departure_datetime']); ?></td>
                                    <td><?= fleet_money($row['distance_travelled']); ?></td>
                                    <td><span class="badge text-bg-<?= fleet_status_class($row['status']); ?>"><?= fleet_label($row['status']); ?></span></td>
                                    <td class="text-end">
                                        <div class="app-table-actions">
                                            <?php if (in_array('trips.manage', $fleetPermissions ?? [], true)): ?>
                                                <button type="button" class="btn btn-outline-secondary btn-sm js-edit" data-modal="#tripModal" data-row='<?= esc(json_encode($row, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP), 'attr'); ?>'>
                                                    <i data-feather="edit-2" aria-hidden="true"></i><span>Edit</span>
                                                </button>
                                            <?php endif; ?>
                                            <?php if (in_array('trips.approve', $fleetPermissions ?? [], true)): ?>
                                                <form method="post" action="<?= base_url('fleet/approve_trip/' . $row['id']); ?>">
                                                    <?= csrf_field(); ?>
                                                    <button class="btn btn-outline-success btn-sm"><i data-feather="check" aria-hidden="true"></i><span>Approve</span></button>
                                                </form>
                                            <?php endif; ?>
                                            <?php if (in_array('trips.dispatch', $fleetPermissions ?? [], true)): ?>
                                                <form method="post" action="<?= base_url('fleet/dispatch_trip/' . $row['id']); ?>">
                                                    <?= csrf_field(); ?>
                                                    <button class="btn btn-outline-warning btn-sm"><i data-feather="send" aria-hidden="true"></i><span>Dispatch</span></button>
                                                </form>
                                            <?php endif; ?>
                                            <?php if (in_array('trips.complete', $fleetPermissions ?? [], true)): ?>
                                                <button type="button" class="btn btn-outline-primary btn-sm js-complete-trip" data-id="<?= (int) $row['id']; ?>" data-start="<?= fleet_e($row['start_odometer']); ?>" data-bs-toggle="modal" data-bs-target="#completeTripModal">
                                                    <i data-feather="check-circle" aria-hidden="true"></i><span>Complete</span>
                                                </button>
                                            <?php endif; ?>
                                            <button type="button" class="btn btn-outline-secondary btn-sm js-print-preview" data-title="Trip Ticket <?= fleet_e($row['trip_ticket_number']); ?>" data-url="<?= base_url('fleet/print_trip/' . $row['id']); ?>">
                                                <i data-feather="printer" aria-hidden="true"></i><span>Print</span>
                                            </button>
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

            <?php if (in_array('fuel.view', $fleetPermissions ?? [], true)): ?>
            <div class="tab-pane fade" id="fuel">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                    <h2 class="h5 mb-0">Fuel Requests and Issuance</h2>
                    <div class="app-header__actions">
                        <?php if (in_array('fuel.manage', $fleetPermissions ?? [], true)): ?>
                            <button class="btn btn-outline-primary btn-sm" type="button" data-bs-toggle="modal" data-bs-target="#fuelRequestModal">
                                <i data-feather="file-plus" aria-hidden="true"></i><span>Fuel request</span>
                            </button>
                            <button class="btn btn-primary btn-sm" type="button" data-bs-toggle="modal" data-bs-target="#fuelIssueModal">
                                <i data-feather="droplet" aria-hidden="true"></i><span>Issue fuel</span>
                            </button>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="row g-4">
                    <div class="col-lg-5">
                        <section class="app-card">
                            <div class="app-card__header"><h3 class="app-card__title">Requests</h3></div>
                            <div class="table-responsive">
                                <table class="table table-sm table-hover align-middle">
                                    <thead><tr><th>No.</th><th>Vehicle</th><th>Liters</th><th>Status</th></tr></thead>
                                    <tbody>
                                        <?php foreach ($fuel_requests as $row): ?>
                                            <tr>
                                                <td class="fw-semibold"><?= fleet_e($row['fuel_request_number']); ?></td>
                                                <td><?= fleet_e($row['vehicle_code']); ?></td>
                                                <td><?= fleet_money($row['requested_liters']); ?></td>
                                                <td><span class="badge text-bg-<?= fleet_status_class($row['status']); ?>"><?= fleet_label($row['status']); ?></span></td>
                                            </tr>
                                        <?php endforeach; ?>
                                        <?php if (empty($fuel_requests)): ?><tr><td colspan="4" class="text-secondary">No fuel requests yet.</td></tr><?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    </div>
                    <div class="col-lg-7">
                        <section class="app-card">
                            <div class="app-card__header"><h3 class="app-card__title">Issuances</h3></div>
                            <div class="table-responsive">
                                <table class="table table-sm table-hover align-middle data-table">
                                    <thead><tr><th>Ref</th><th>Vehicle</th><th>Driver</th><th>Liters</th><th>Cost</th><th>Status</th><th class="text-end actions-column">Print</th></tr></thead>
                                    <tbody>
                                        <?php foreach ($fuel_issuances as $row): ?>
                                            <tr>
                                                <td class="fw-semibold"><?= fleet_e($row['fuel_reference_number']); ?></td>
                                                <td><?= fleet_e($row['vehicle_code']); ?></td>
                                                <td><?= fleet_e($row['driver_name']); ?></td>
                                                <td><?= fleet_money($row['liters_issued']); ?></td>
                                                <td>₱<?= fleet_money($row['total_cost']); ?></td>
                                                <td><span class="badge text-bg-<?= fleet_status_class($row['status']); ?>"><?= fleet_label($row['status']); ?></span></td>
                                                <td class="text-end">
                                                    <button type="button" class="btn btn-outline-secondary btn-sm js-print-preview" data-title="Fuel Slip <?= fleet_e($row['fuel_reference_number']); ?>" data-url="<?= base_url('fleet/print_fuel/' . $row['id']); ?>">
                                                        <i data-feather="printer" aria-hidden="true"></i><span>Print</span>
                                                    </button>
                                                </td>
                                            </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                        </section>
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <?php if (in_array('maintenance.view', $fleetPermissions ?? [], true)): ?>
            <div class="tab-pane fade" id="maintenance">
                <section class="app-card">
                    <div class="app-card__header">
                        <h2 class="app-card__title">Maintenance and Repair</h2>
                        <?php if (in_array('maintenance.manage', $fleetPermissions ?? [], true)): ?>
                            <button class="btn btn-primary btn-sm" type="button" data-bs-toggle="modal" data-bs-target="#maintenanceModal">
                                <i data-feather="plus" aria-hidden="true"></i><span>New maintenance</span>
                            </button>
                        <?php endif; ?>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle data-table">
                            <thead><tr><th>No.</th><th>Vehicle</th><th>Type</th><th>Service Date</th><th>Provider</th><th>Total Cost</th><th>Next Service</th><th>Status</th><th class="text-end actions-column">Actions</th></tr></thead>
                            <tbody>
                            <?php foreach ($maintenance_records as $row): ?>
                                <tr>
                                    <td class="fw-semibold"><?= fleet_e($row['maintenance_number']); ?></td>
                                    <td><?= fleet_e($row['vehicle_code'] . ' ' . $row['plate_number']); ?></td>
                                    <td><?= fleet_label($row['maintenance_type']); ?></td>
                                    <td><?= fleet_e($row['service_date']); ?></td>
                                    <td><?= fleet_e($row['service_provider']); ?></td>
                                    <td>₱<?= fleet_money($row['total_cost']); ?></td>
                                    <td><?= fleet_e($row['next_service_date']); ?></td>
                                    <td><span class="badge text-bg-<?= fleet_status_class($row['status']); ?>"><?= fleet_label($row['status']); ?></span></td>
                                    <td class="text-end">
                                        <div class="app-table-actions">
                                            <?php if (in_array('maintenance.manage', $fleetPermissions ?? [], true)): ?>
                                                <button type="button" class="btn btn-outline-secondary btn-sm js-edit" data-modal="#maintenanceModal" data-row='<?= esc(json_encode($row, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP), 'attr'); ?>'>
                                                    <i data-feather="edit-2" aria-hidden="true"></i><span>Edit</span>
                                                </button>
                                                <form method="post" action="<?= base_url('fleet/complete_maintenance/' . $row['id']); ?>">
                                                    <?= csrf_field(); ?>
                                                    <button class="btn btn-outline-success btn-sm"><i data-feather="check-circle" aria-hidden="true"></i><span>Complete</span></button>
                                                </form>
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
            <?php endif; ?>

            <?php if (in_array('documents.manage', $fleetPermissions ?? [], true)): ?>
            <div class="tab-pane fade" id="documents">
                <section class="app-card">
                    <div class="app-card__header">
                        <h2 class="app-card__title">Vehicle Documents</h2>
                        <button class="btn btn-primary btn-sm" type="button" data-bs-toggle="modal" data-bs-target="#documentModal">
                            <i data-feather="plus" aria-hidden="true"></i><span>Add document</span>
                        </button>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle data-table">
                            <thead><tr><th>Vehicle</th><th>Type</th><th>Number</th><th>Issue</th><th>Expiry</th><th>Status</th><th class="text-end actions-column">Actions</th></tr></thead>
                            <tbody>
                            <?php foreach ($vehicle_documents as $row): ?>
                                <tr>
                                    <td class="fw-semibold"><?= fleet_e($row['vehicle_code'] . ' ' . $row['plate_number']); ?></td>
                                    <td><?= fleet_label($row['document_type']); ?></td>
                                    <td><?= fleet_e($row['document_number']); ?></td>
                                    <td><?= fleet_e($row['issue_date']); ?></td>
                                    <td><?= fleet_e($row['expiry_date']); ?></td>
                                    <td><span class="badge text-bg-<?= fleet_status_class($row['status']); ?>"><?= fleet_label($row['status']); ?></span></td>
                                    <td class="text-end">
                                        <button type="button" class="btn btn-outline-secondary btn-sm js-edit" data-modal="#documentModal" data-row='<?= esc(json_encode($row, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP), 'attr'); ?>'>
                                            <i data-feather="edit-2" aria-hidden="true"></i><span>Edit</span>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
            <?php endif; ?>

            <?php if (in_array('incidents.view', $fleetPermissions ?? [], true)): ?>
            <div class="tab-pane fade" id="incidents">
                <section class="app-card">
                    <div class="app-card__header">
                        <h2 class="app-card__title">Incident and Accident Reports</h2>
                        <?php if (in_array('incidents.manage', $fleetPermissions ?? [], true)): ?>
                            <button class="btn btn-primary btn-sm" type="button" data-bs-toggle="modal" data-bs-target="#incidentModal">
                                <i data-feather="plus" aria-hidden="true"></i><span>New incident</span>
                            </button>
                        <?php endif; ?>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle data-table">
                            <thead><tr><th>No.</th><th>Vehicle</th><th>Driver</th><th>Date</th><th>Location</th><th>Estimated Cost</th><th>Status</th><th class="text-end actions-column">Actions</th></tr></thead>
                            <tbody>
                            <?php foreach ($incidents as $row): ?>
                                <tr>
                                    <td class="fw-semibold"><?= fleet_e($row['incident_number']); ?></td>
                                    <td><?= fleet_e($row['vehicle_code'] . ' ' . $row['plate_number']); ?></td>
                                    <td><?= fleet_e($row['driver_name']); ?></td>
                                    <td><?= fleet_e($row['incident_date']); ?></td>
                                    <td><?= fleet_e($row['location']); ?></td>
                                    <td>₱<?= fleet_money($row['estimated_cost']); ?></td>
                                    <td><span class="badge text-bg-<?= fleet_status_class($row['status']); ?>"><?= fleet_label($row['status']); ?></span></td>
                                    <td class="text-end">
                                        <?php if (in_array('incidents.manage', $fleetPermissions ?? [], true)): ?>
                                            <button type="button" class="btn btn-outline-secondary btn-sm js-edit" data-modal="#incidentModal" data-row='<?= esc(json_encode($row, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP), 'attr'); ?>'>
                                                <i data-feather="edit-2" aria-hidden="true"></i><span>Edit</span>
                                            </button>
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

            <?php if (in_array('costs.view', $fleetPermissions ?? [], true)): ?>
            <div class="tab-pane fade" id="costs">
                <section class="app-card">
                    <div class="app-card__header"><h2 class="app-card__title">Fleet Cost Ledger</h2></div>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle data-table">
                            <thead><tr><th>Date</th><th>Vehicle</th><th>Type</th><th>Source</th><th>Amount</th><th>Remarks</th></tr></thead>
                            <tbody>
                            <?php foreach ($cost_ledger as $row): ?>
                                <tr>
                                    <td><?= fleet_e($row['transaction_date']); ?></td>
                                    <td><?= fleet_e($row['vehicle_code'] . ' ' . $row['plate_number']); ?></td>
                                    <td><?= fleet_label($row['cost_type']); ?></td>
                                    <td><?= fleet_e($row['source_module'] . ' #' . $row['source_record_id']); ?></td>
                                    <td class="fw-semibold">₱<?= fleet_money($row['amount']); ?></td>
                                    <td><?= fleet_e($row['remarks']); ?></td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
            <?php endif; ?>

            <?php if (in_array('reports.view', $fleetPermissions ?? [], true)): ?>
            <div class="tab-pane fade" id="reports">
                <div class="row row-cols-1 row-cols-md-2 row-cols-xl-3 g-3">
                    <?php foreach ($reports as $report): ?>
                        <div class="col">
                            <div class="app-stat-card">
                                <div class="app-stat-card__top">
                                    <span class="app-stat-card__label">Available Report</span>
                                    <span class="app-stat-card__icon"><i data-feather="bar-chart-2" aria-hidden="true"></i></span>
                                </div>
                                <div class="fs-6 fw-semibold mt-2"><?= fleet_e($report); ?></div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
            <?php endif; ?>

            <?php if (in_array('settings.manage', $fleetPermissions ?? [], true)): ?>
            <div class="tab-pane fade" id="settings">
                <section class="app-card">
                    <div class="app-card__header">
                        <h2 class="app-card__title">Fleet Maintenance Settings</h2>
                        <button class="btn btn-primary btn-sm" type="button" data-bs-toggle="modal" data-bs-target="#settingModal">
                            <i data-feather="plus" aria-hidden="true"></i><span>New setting</span>
                        </button>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-sm table-hover align-middle data-table">
                            <thead><tr><th>Group</th><th>Key</th><th>Label</th><th>Sort</th><th>Status</th><th class="text-end actions-column">Actions</th></tr></thead>
                            <tbody>
                            <?php foreach ($settings as $row): ?>
                                <tr>
                                    <td><?= fleet_e($row['setting_group']); ?></td>
                                    <td><code><?= fleet_e($row['setting_key']); ?></code></td>
                                    <td><?= fleet_e($row['setting_label']); ?></td>
                                    <td><?= (int) $row['sort_order']; ?></td>
                                    <td><span class="badge text-bg-<?= fleet_status_class($row['status']); ?>"><?= fleet_label($row['status']); ?></span></td>
                                    <td class="text-end">
                                        <button type="button" class="btn btn-outline-secondary btn-sm js-edit" data-modal="#settingModal" data-row='<?= esc(json_encode($row, JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_TAG | JSON_HEX_AMP), 'attr'); ?>'>
                                            <i data-feather="edit-2" aria-hidden="true"></i><span>Edit</span>
                                        </button>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                </section>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?= $this->include('fleet/_modals'); ?>

<div class="modal fade app-form-modal fleet-print-modal" id="fleetPrintModal" tabindex="-1" aria-labelledby="fleetPrintTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-xl modal-fullscreen-sm-down">
        <div class="modal-content">
            <div class="modal-header">
                <div>
                    <div class="app-eyebrow">Fleet Printout</div>
                    <h2 class="modal-title fs-5" id="fleetPrintTitle">Print Preview</h2>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-0">
                <iframe class="fleet-print-frame" id="fleetPrintFrame" title="Fleet print preview"></iframe>
            </div>
            <div class="modal-footer">
                <a class="btn btn-outline-secondary" id="fleetPrintOpen" target="_blank" href="#">
                    <i data-feather="external-link" aria-hidden="true"></i><span>Open in new tab</span>
                </a>
                <button class="btn btn-primary" type="button" id="fleetPrintNow">
                    <i data-feather="printer" aria-hidden="true"></i><span>Print / PDF</span>
                </button>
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
        const edit = event.target.closest('.js-edit');
        if (edit) {
            const modal = document.querySelector(edit.dataset.modal);
            if (modal) {
                const form = modal.querySelector('form');
                if (form) form.reset();
                try {
                    const row = JSON.parse(edit.dataset.row || '{}');
                    Object.entries(row).forEach(([key, value]) => {
                        const field = form?.elements.namedItem(key);
                        if (field) field.value = value ?? '';
                    });
                } catch {}
                showModal(modal);
            }
        }
        const complete = event.target.closest('.js-complete-trip');
        if (complete) {
            document.getElementById('completeTripId').value = complete.dataset.id;
            document.getElementById('completeTripStart').textContent = complete.dataset.start;
        }
        const preview = event.target.closest('.js-print-preview');
        if (preview) {
            const url = preview.dataset.url;
            document.getElementById('fleetPrintTitle').textContent = preview.dataset.title || 'Print Preview';
            document.getElementById('fleetPrintOpen').href = url;
            document.getElementById('fleetPrintFrame').src = url;
            showModal(document.getElementById('fleetPrintModal'));
        }
    });
    document.getElementById('fleetPrintNow')?.addEventListener('click', () => document.getElementById('fleetPrintFrame').contentWindow.print());
})();
</script>
<?= $this->endSection(); ?>
