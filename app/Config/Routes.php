<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->get('/', 'Auth::index');
$routes->get('login', 'Auth::index');
$routes->post('login', 'Auth::index');
$routes->post('logout', 'Auth::logout');
$routes->get('blocked', 'Auth::forbiddenPage');
$routes->get('auth/sso/login', 'Auth::ssoLogin');
$routes->post('auth/sso/acs', 'Auth::ssoAcs');
$routes->get('auth/sso/metadata', 'Auth::ssoMetadata');
$routes->match(['get', 'post'], 'auth/sso/sls', 'Auth::ssoSls');

$routes->get('dashboard', 'Home::index');
$routes->get('dashboard/weather', 'Home::weather');
$routes->get('executive-dashboard', 'ExecutiveDashboardController::index');
$routes->get('executive-dashboard/data', 'ExecutiveDashboardController::data');
$routes->group('notifications', static function ($routes) {
    $routes->get('/', 'NotificationController::index');
    $routes->get('dropdown', 'NotificationController::dropdown');
    $routes->post('mark-all-read', 'NotificationController::markAllRead');
    $routes->post('send', 'NotificationController::send');
    $routes->post('templates/create', 'NotificationController::createTemplate');
    $routes->post('templates/(:num)', 'NotificationController::saveTemplate/$1');
    $routes->post('templates/(:num)/delete', 'NotificationController::deleteTemplate/$1');
    $routes->post('(:num)/read', 'NotificationController::markRead/$1');
    $routes->post('(:num)/archive', 'NotificationController::archive/$1');
    $routes->post('(:num)/delete', 'NotificationController::delete/$1');
});
$routes->group('announcements', static function ($routes) {
    $routes->get('/', 'AnnouncementController::index');
    $routes->get('(:num)/view', 'AnnouncementController::view/$1');
    $routes->post('save', 'AnnouncementController::save');
    $routes->post('(:num)/status/(:segment)', 'AnnouncementController::setStatus/$1/$2');
    $routes->post('(:num)/delete', 'AnnouncementController::delete/$1');
});
$routes->group('messages', static function ($routes) {
    $routes->get('/', 'MessageController::index');
    $routes->get('(:num)/thread', 'MessageController::thread/$1');
    $routes->post('create', 'MessageController::create');
    $routes->post('(:num)/reply', 'MessageController::reply/$1');
    $routes->post('(:num)/move/(:segment)', 'MessageController::move/$1/$2');
});

$routes->group('treasury', static function ($routes) {
    $routes->get('/', 'TreasuryController::dashboard', ['filter' => 'treasuryPermission:dashboard.view']);
    $routes->get('dashboard', 'TreasuryController::dashboard', ['filter' => 'treasuryPermission:dashboard.view']);
    $routes->get('properties', 'TreasuryController::properties', ['filter' => 'treasuryPermission:rptas.view']);
    $routes->post('properties', 'TreasuryController::saveProperty', ['filter' => 'treasuryPermission:rptas.manage']);
    $routes->post('properties/import', 'TreasuryController::importProperties', ['filter' => 'treasuryPermission:rptas.manage']);
    $routes->get('rptas', 'TreasuryController::rptas', ['filter' => 'treasuryPermission:rptas.view']);
    $routes->post('rptas/declarations', 'TreasuryController::saveDeclaration', ['filter' => 'treasuryPermission:rptas.manage']);
    $routes->post('rptas/assessments', 'TreasuryController::createAssessment', ['filter' => 'treasuryPermission:rptas.manage']);
    $routes->get('cashier', 'TreasuryController::cashier', ['filter' => 'treasuryPermission:collections.view']);
    $routes->post('cashier/shifts', 'TreasuryController::openShift', ['filter' => 'treasuryPermission:shifts.manage']);
    $routes->post('cashier/shifts/(:num)/close', 'TreasuryController::closeShift/$1', ['filter' => 'treasuryPermission:shifts.manage']);
    $routes->post('cashier/collections', 'TreasuryController::collect', ['filter' => 'treasuryPermission:collections.manage']);
    $routes->get('receipt/(:num)', 'TreasuryController::receipt/$1', ['filter' => 'treasuryPermission:collections.view']);
    $routes->get('finance', 'TreasuryController::finance', ['filter' => 'treasuryPermission:finance.view']);
    $routes->post('finance/payables', 'TreasuryController::savePayable', ['filter' => 'treasuryPermission:finance.manage']);
    $routes->post('finance/payables/(:num)/paid', 'TreasuryController::payPayable/$1', ['filter' => 'treasuryPermission:finance.manage']);
    $routes->post('finance/deposits', 'TreasuryController::saveDeposit', ['filter' => 'treasuryPermission:finance.manage']);
    $routes->post('finance/deposits/(:num)/reconcile', 'TreasuryController::reconcileDeposit/$1', ['filter' => 'treasuryPermission:finance.manage']);
    $routes->get('reports', 'TreasuryController::reports', ['filter' => 'treasuryPermission:reports.view']);
    $routes->get('permissions', 'TreasuryController::permissions', ['filter' => 'treasuryPermission:permissions.manage']);
    $routes->post('permissions', 'TreasuryController::savePermissions', ['filter' => 'treasuryPermission:permissions.manage']);
});

$routes->get('public-market', 'PublicMarketController::dashboard', ['filter' => 'publicMarketPermission:dashboard.view']);
$routes->group('public-market', static function ($routes) {
    $routes->get('dashboard', 'PublicMarketController::dashboard', ['filter' => 'publicMarketPermission:dashboard.view']);
    $routes->get('sections', 'PublicMarketController::sections', ['filter' => 'publicMarketPermission:stalls.view']);
    $routes->post('sections', 'PublicMarketController::saveSection', ['filter' => 'publicMarketPermission:stalls.manage']);
    $routes->post('sections/(:num)', 'PublicMarketController::saveSection/$1', ['filter' => 'publicMarketPermission:stalls.manage']);
    $routes->get('stalls', 'PublicMarketController::stalls', ['filter' => 'publicMarketPermission:stalls.view']);
    $routes->post('stalls', 'PublicMarketController::saveStall', ['filter' => 'publicMarketPermission:stalls.manage']);
    $routes->post('stalls/(:num)', 'PublicMarketController::saveStall/$1', ['filter' => 'publicMarketPermission:stalls.manage']);
    $routes->get('tenants', 'PublicMarketController::tenants', ['filter' => 'publicMarketPermission:tenants.view']);
    $routes->post('tenants', 'PublicMarketController::saveTenant', ['filter' => 'publicMarketPermission:tenants.manage']);
    $routes->post('tenants/(:num)', 'PublicMarketController::saveTenant/$1', ['filter' => 'publicMarketPermission:tenants.manage']);
    $routes->get('assignments', 'PublicMarketController::assignments', ['filter' => 'publicMarketPermission:assignments.view']);
    $routes->post('assignments', 'PublicMarketController::saveAssignment', ['filter' => 'publicMarketPermission:assignments.manage']);
    $routes->post('assignments/(:num)/end', 'PublicMarketController::endAssignment/$1', ['filter' => 'publicMarketPermission:assignments.manage']);
    $routes->get('assignments/(:num)/lease-agreement', 'PublicMarketController::leaseAgreement/$1', ['filter' => 'publicMarketPermission:documents.view|assignments.view']);
    $routes->post('assignments/(:num)/documents', 'PublicMarketController::uploadDocument/$1', ['filter' => 'publicMarketPermission:documents.manage']);
    $routes->get('documents/(:num)', 'PublicMarketController::downloadDocument/$1', ['filter' => 'publicMarketPermission:documents.view']);
    $routes->get('settings', 'PublicMarketController::settings', ['filter' => 'publicMarketPermission:stalls.view|settings.manage']);
    $routes->post('settings', 'PublicMarketController::saveSettings', ['filter' => 'publicMarketPermission:settings.manage']);
    $routes->get('permissions', 'PublicMarketController::permissions', ['filter' => 'publicMarketPermission:permissions.manage']);
    $routes->post('permissions', 'PublicMarketController::savePermissions', ['filter' => 'publicMarketPermission:permissions.manage']);
});

$routes->group('hr-system', static function ($routes) {
    $routes->get('/', 'HrSystemController::dashboard', ['filter' => 'hrSystemPermission:dashboard.view']);
    $routes->get('employees', 'HrSystemController::employees', ['filter' => 'hrSystemPermission:employees.view']);
    $routes->get('employees/(:segment)', 'HrSystemController::employee/$1', ['filter' => 'hrSystemPermission:employees.view']);
    $routes->get('api/employees/(:segment)', 'HrSystemController::employeeJson/$1', ['filter' => 'hrSystemPermission:employees.view']);
    $routes->get('requests', 'HrSystemController::requests', ['filter' => 'hrSystemPermission:requests.view']);
    $routes->get('requests/review', 'HrSystemController::workAuthorityReviewQueue', ['filter' => 'hrSystemPermission:requests.manage']);
    $routes->post('requests/work-authority', 'HrSystemController::submitWorkAuthority', ['filter' => 'hrSystemPermission:requests.manage']);
    $routes->post('requests/work-authority/(:num)/cancel', 'HrSystemController::cancelWorkAuthority/$1', ['filter' => 'hrSystemPermission:requests.manage']);
    $routes->post('requests/review/(:num)', 'HrSystemController::reviewWorkAuthority/$1', ['filter' => 'hrSystemPermission:requests.manage']);
    $routes->get('reference-data', 'HrReferenceDataController::index', ['filter' => 'hrSystemPermission:settings.manage']);
    $routes->get('reference-data/(:segment)', 'HrReferenceDataController::index/$1', ['filter' => 'hrSystemPermission:settings.manage']);
    $routes->get('reference-data/(:segment)/new', 'HrReferenceDataController::form/$1', ['filter' => 'hrSystemPermission:settings.manage']);
    $routes->get('reference-data/(:segment)/edit/(:segment)', 'HrReferenceDataController::form/$1/$2', ['filter' => 'hrSystemPermission:settings.manage']);
    $routes->post('reference-data/(:segment)/save', 'HrReferenceDataController::save/$1', ['filter' => 'hrSystemPermission:settings.manage']);
    $routes->post('reference-data/(:segment)/save/(:segment)', 'HrReferenceDataController::save/$1/$2', ['filter' => 'hrSystemPermission:settings.manage']);
    $routes->post('reference-data/(:segment)/delete/(:segment)', 'HrReferenceDataController::delete/$1/$2', ['filter' => 'hrSystemPermission:settings.manage']);
    $routes->get('permissions', 'HrSystemController::permissions', ['filter' => 'isAdmin']);
    $routes->post('permissions', 'HrSystemController::savePermissions', ['filter' => 'isAdmin']);
});

$routes->group('business-permits', static function ($routes) {
    $routes->get('/', 'BusinessPermitController::dashboard', ['filter' => 'businessPermitPermission:dashboard.view']);
    $routes->get('dashboard', 'BusinessPermitController::dashboard', ['filter' => 'businessPermitPermission:dashboard.view']);
    $routes->get('establishments', 'BusinessPermitController::establishments', ['filter' => 'businessPermitPermission:establishments.view']);
    $routes->get('api/establishments', 'BusinessPermitController::establishmentsData', ['filter' => 'businessPermitPermission:establishments.view']);
    $routes->get('establishments/(:num)/record-status', 'BusinessPermitController::establishmentRecordStatus/$1', ['filter' => 'businessPermitPermission:establishments.view']);
    $routes->post('establishments', 'BusinessPermitController::saveEstablishment', ['filter' => 'businessPermitPermission:establishments.manage']);
    $routes->post('establishments/(:num)', 'BusinessPermitController::saveEstablishment/$1', ['filter' => 'businessPermitPermission:establishments.manage']);
    $routes->get('imports', 'BusinessPermitController::imports', ['filter' => 'businessPermitPermission:imports.manage']);
    $routes->post('imports', 'BusinessPermitController::stageImport', ['filter' => 'businessPermitPermission:imports.manage']);
    $routes->get('imports/(:num)', 'BusinessPermitController::importBatch/$1', ['filter' => 'businessPermitPermission:imports.manage']);
    $routes->post('imports/(:num)/post', 'BusinessPermitController::postImport/$1', ['filter' => 'businessPermitPermission:imports.manage']);
    $routes->post('imports/(:num)/cancel', 'BusinessPermitController::cancelImport/$1', ['filter' => 'businessPermitPermission:imports.manage']);
    foreach (['compliance' => 'compliance', 'cases' => 'case', 'notices' => 'notice', 'issuances' => 'issuance'] as $path => $type) {
        $permission = $path === 'cases' ? 'cases' : $path;
        $routes->get($path, 'BusinessPermitController::records/' . $type, ['filter' => 'businessPermitPermission:' . $permission . '.view']);
        $routes->post($path, 'BusinessPermitController::saveRecord/' . $type, ['filter' => 'businessPermitPermission:' . $permission . '.manage']);
        $routes->post($path . '/(:num)', 'BusinessPermitController::saveRecord/' . $type . '/$1', ['filter' => 'businessPermitPermission:' . $permission . '.manage']);
    }
    $routes->post('notices/send-email', 'BusinessPermitController::sendNoticeEmail', ['filter' => 'businessPermitPermission:notices.manage']);
    $routes->get('records/(:num)/print', 'BusinessPermitController::printRecord/$1', ['filter' => 'businessPermitPermission:dashboard.view']);
    $routes->get('attachments/(:num)/download', 'BusinessPermitController::downloadAttachment/$1', ['filter' => 'businessPermitPermission:cases.view']);
    $routes->get('templates', 'BusinessPermitController::templates', ['filter' => 'businessPermitPermission:templates.view']);
    $routes->post('templates', 'BusinessPermitController::saveTemplate', ['filter' => 'businessPermitPermission:templates.manage']);
    $routes->post('templates/(:num)', 'BusinessPermitController::saveTemplate/$1', ['filter' => 'businessPermitPermission:templates.manage']);
    $routes->post('templates/(:num)/delete', 'BusinessPermitController::deleteTemplate/$1', ['filter' => 'businessPermitPermission:templates.manage']);
    $routes->get('permissions', 'BusinessPermitController::permissions', ['filter' => 'isAdmin']);
    $routes->post('permissions', 'BusinessPermitController::savePermissions', ['filter' => 'isAdmin']);

    // Post-Issuance Inspection, Compliance Monitoring & Notices Workflow
    $routes->get('verify/(:segment)', 'BusinessComplianceController::verifyQr/$1');
    $routes->get('compliance-monitoring', 'BusinessComplianceController::dashboard', ['filter' => 'businessPermitPermission:compliance.view']);
    $routes->post('compliance-monitoring/queue/(:segment)', 'BusinessComplianceController::runQueue/$1', ['filter' => 'businessPermitPermission:inspections.manage']);
    $routes->post('compliance-monitoring/run-alerts', 'BusinessComplianceController::runAlerts', ['filter' => 'businessPermitPermission:notices.approve']);

    $routes->get('inspections', 'BusinessComplianceController::inspections', ['filter' => 'businessPermitPermission:inspections.view']);
    $routes->post('inspections', 'BusinessComplianceController::createOrder', ['filter' => 'businessPermitPermission:inspections.manage']);
    $routes->get('inspections/(:num)', 'BusinessComplianceController::inspectionDetail/$1', ['filter' => 'businessPermitPermission:inspections.view']);
    $routes->match(['GET', 'POST'], 'inspections/department/(:num)/execute', 'BusinessComplianceController::fieldExecute/$1', ['filter' => 'businessPermitPermission:inspections.manage']);
    $routes->post('inspections/department/(:num)/verify', 'BusinessComplianceController::verifyDepartment/$1', ['filter' => 'businessPermitPermission:inspections.verify']);

    $routes->get('compliance-notices', 'BusinessComplianceController::notices', ['filter' => 'businessPermitPermission:notices.view']);
    $routes->post('compliance-notices/issue', 'BusinessComplianceController::issueNotice', ['filter' => 'businessPermitPermission:notices.approve']);
    $routes->get('compliance-notices/(:num)/print', 'BusinessComplianceController::printNotice/$1', ['filter' => 'businessPermitPermission:notices.view']);
    $routes->get('compliance-notices/(:num)/pdf', 'BusinessComplianceController::downloadNoticePdf/$1', ['filter' => 'businessPermitPermission:notices.view']);
    $routes->post('compliance-notices/(:num)/email', 'BusinessComplianceController::emailNotice/$1', ['filter' => 'businessPermitPermission:notices.approve']);
    $routes->post('compliance-notices/(:num)/service', 'BusinessComplianceController::logService/$1', ['filter' => 'businessPermitPermission:enforcement.execute']);
    $routes->post('compliance-notices/(:num)/submit-proof', 'BusinessComplianceController::submitProof/$1', ['filter' => 'businessPermitPermission:compliance.manage']);
});

$routes->get('waterworks', 'WaterworksController::dashboard', ['filter' => 'waterworksPermission:dashboard.view']);
$routes->group('waterworks', static function ($routes) {
    $routes->get('dashboard', 'WaterworksController::dashboard', ['filter' => 'waterworksPermission:dashboard.view']);
    $routes->get('customers', 'WaterworksController::customers', ['filter' => 'waterworksPermission:customers.view']);
    $routes->get('customers/new', 'WaterworksController::newCustomer', ['filter' => 'waterworksPermission:customers.manage']);
    $routes->post('customers', 'WaterworksController::saveCustomer', ['filter' => 'waterworksPermission:customers.manage']);
    $routes->get('customers/(:segment)/edit', 'WaterworksController::editCustomer/$1', ['filter' => 'waterworksPermission:customers.manage']);
    $routes->get('customers/(:segment)', 'WaterworksController::customer/$1', ['filter' => 'waterworksPermission:customers.view']);
    $routes->post('customers/(:segment)', 'WaterworksController::updateCustomer/$1', ['filter' => 'waterworksPermission:customers.manage']);
    $routes->get('requests', 'WaterworksController::requests', ['filter' => 'waterworksPermission:requests.view']);
    $routes->post('requests', 'WaterworksController::submitRequest', ['filter' => 'waterworksPermission:requests.submit']);
    $routes->post('requests/(:num)/building/approve', 'WaterworksController::decideRequest/$1/building/approve', ['filter' => 'waterworksPermission:requests.review.building']);
    $routes->post('requests/(:num)/building/reject', 'WaterworksController::decideRequest/$1/building/reject', ['filter' => 'waterworksPermission:requests.review.building']);
    $routes->post('requests/(:num)/waterworks/approve', 'WaterworksController::decideRequest/$1/waterworks/approve', ['filter' => 'waterworksPermission:requests.review.waterworks']);
    $routes->post('requests/(:num)/waterworks/reject', 'WaterworksController::decideRequest/$1/waterworks/reject', ['filter' => 'waterworksPermission:requests.review.waterworks']);
    $routes->post('requests/(:num)/engineer/approve', 'WaterworksController::decideRequest/$1/engineer/approve', ['filter' => 'waterworksPermission:requests.review.engineer']);
    $routes->post('requests/(:num)/engineer/reject', 'WaterworksController::decideRequest/$1/engineer/reject', ['filter' => 'waterworksPermission:requests.review.engineer']);
    $routes->post('requests/(:num)/payment', 'WaterworksController::workOrderPayment/$1', ['filter' => 'waterworksPermission:payments.manage']);
    $routes->get('ledger', 'WaterworksController::ledger', ['filter' => 'waterworksPermission:billing.view']);
    $routes->get('bills/(:num)/print', 'WaterworksController::printBill/$1', ['filter' => 'waterworksPermission:billing.view']);
    $routes->post('billing-batches', 'WaterworksController::generateBillingBatch', ['filter' => 'waterworksPermission:billing.manage']);
    $routes->get('billing-batches/(:num)/print', 'WaterworksController::printBillingBatch/$1', ['filter' => 'waterworksPermission:billing.view']);
    $routes->get('billing-batches/(:num)/skipped', 'WaterworksController::skippedBillingBatchAccounts/$1', ['filter' => 'waterworksPermission:billing.view']);
    $routes->get('billing-batches/(:num)/accounts', 'WaterworksController::searchBillingBatchAccounts/$1', ['filter' => 'waterworksPermission:billing.manage']);
    $routes->post('billing-batches/(:num)/readings', 'WaterworksController::replaceBatchReading/$1', ['filter' => 'waterworksPermission:billing.manage']);
    $routes->post('ledger/readings/preview', 'WaterworksController::previewReading', ['filter' => 'waterworksPermission:billing.manage']);
    $routes->post('ledger/readings', 'WaterworksController::postReading', ['filter' => 'waterworksPermission:billing.manage']);
    $routes->post('payments/(:num)', 'WaterworksController::postPayment/$1', ['filter' => 'waterworksPermission:payments.manage']);
    $routes->get('rates', 'WaterworksController::rates', ['filter' => 'waterworksPermission:rates.manage']);
    $routes->post('rates', 'WaterworksController::saveRate', ['filter' => 'waterworksPermission:rates.manage']);
    $routes->post('rates/account-number-format', 'WaterworksController::saveAccountNumberFormat', ['filter' => 'waterworksPermission:rates.manage']);
    $routes->post('rates/(:num)', 'WaterworksController::updateRate/$1', ['filter' => 'waterworksPermission:rates.manage']);
    $routes->post('areas', 'WaterworksController::saveArea', ['filter' => 'waterworksPermission:rates.manage']);
    $routes->post('areas/(:num)', 'WaterworksController::updateArea/$1', ['filter' => 'waterworksPermission:rates.manage']);
    $routes->post('areas/(:num)/delete', 'WaterworksController::deleteArea/$1', ['filter' => 'waterworksPermission:rates.manage']);
    $routes->post('surcharge', 'WaterworksController::saveSurcharge', ['filter' => 'waterworksPermission:rates.manage']);
    $routes->post('officers', 'WaterworksController::saveOfficer', ['filter' => 'waterworksPermission:rates.manage']);
    $routes->get('work-orders', 'WaterworksController::workOrders', ['filter' => 'waterworksPermission:requests.complete']);
    $routes->get('work-orders/(:num)', 'WaterworksController::printWorkOrder/$1', ['filter' => 'waterworksPermission:requests.complete']);
    $routes->post('work-orders/(:num)', 'WaterworksController::completeRequest/$1', ['filter' => 'waterworksPermission:requests.complete']);
    $routes->get('imports', 'WaterworksController::imports', ['filter' => 'waterworksPermission:imports.manage']);
    $routes->get('links', 'WaterworksController::links', ['filter' => 'waterworksPermission:links.review']);
    $routes->post('links', 'WaterworksController::requestLink', ['filter' => 'waterworksPermission:customers.manage']);
    $routes->post('links/(:num)/approve', 'WaterworksController::reviewLink/$1/approve', ['filter' => 'waterworksPermission:links.review']);
    $routes->post('links/(:num)/reject', 'WaterworksController::reviewLink/$1/reject', ['filter' => 'waterworksPermission:links.review']);
    $routes->get('permissions', 'WaterworksController::permissions', ['filter' => 'waterworksPermission:permissions.manage']);
    $routes->post('permissions', 'WaterworksController::savePermissions', ['filter' => 'waterworksPermission:permissions.manage']);
});

$routes->group('api/waterworks/v1', static function ($routes) {
    $routes->post('auth/login', 'WaterworksApiController::login');
    $routes->post('auth/logout', 'WaterworksApiController::logout', ['filter' => 'waterworksApiAuth']);
    $routes->get('bootstrap', 'WaterworksApiController::bootstrap', ['filter' => 'waterworksApiAuth:billing.view']);
    $routes->get('accounts', 'WaterworksApiController::accounts', ['filter' => 'waterworksApiAuth:billing.view']);
    $routes->post('readings/sync', 'WaterworksApiController::syncReadings', ['filter' => 'waterworksApiAuth:billing.manage']);
});

$routes->get('fleet/verify_vehicle/(:segment)', 'FleetController::verifyVehicle/$1');
$routes->get('fleet/verify_trip/(:segment)', 'FleetController::verifyTrip/$1');
$routes->get('fleet/verify_fuel/(:segment)', 'FleetController::verifyFuel/$1');
$routes->get('fleet', 'FleetController::index', ['filter' => 'fleetPermission:dashboard.view']);
$routes->group('fleet', static function ($routes) {
    $routes->post('save_vehicle', 'FleetController::saveVehicle', ['filter' => 'fleetPermission:vehicles.manage']);
    $routes->post('archive_vehicle/(:num)', 'FleetController::archiveVehicle/$1', ['filter' => 'fleetPermission:vehicles.manage']);
    $routes->post('save_driver', 'FleetController::saveDriver', ['filter' => 'fleetPermission:drivers.manage']);
    $routes->post('save_assignment', 'FleetController::saveAssignment', ['filter' => 'fleetPermission:assignments.manage']);
    $routes->post('save_trip', 'FleetController::saveTrip', ['filter' => 'fleetPermission:trips.manage']);
    $routes->post('approve_trip/(:num)', 'FleetController::approveTrip/$1', ['filter' => 'fleetPermission:trips.approve']);
    $routes->post('dispatch_trip/(:num)', 'FleetController::dispatchTrip/$1', ['filter' => 'fleetPermission:trips.dispatch']);
    $routes->post('complete_trip', 'FleetController::completeTrip', ['filter' => 'fleetPermission:trips.complete']);
    $routes->post('cancel_trip/(:num)', 'FleetController::cancelTrip/$1', ['filter' => 'fleetPermission:trips.manage']);
    $routes->post('save_fuel_request', 'FleetController::saveFuelRequest', ['filter' => 'fleetPermission:fuel.manage']);
    $routes->post('issue_fuel', 'FleetController::issueFuel', ['filter' => 'fleetPermission:fuel.manage']);
    $routes->post('save_maintenance', 'FleetController::saveMaintenance', ['filter' => 'fleetPermission:maintenance.manage']);
    $routes->post('complete_maintenance/(:num)', 'FleetController::completeMaintenance/$1', ['filter' => 'fleetPermission:maintenance.manage']);
    $routes->post('save_document', 'FleetController::saveDocument', ['filter' => 'fleetPermission:documents.manage']);
    $routes->post('save_incident', 'FleetController::saveIncident', ['filter' => 'fleetPermission:incidents.manage']);
    $routes->post('save_setting', 'FleetController::saveSetting', ['filter' => 'fleetPermission:settings.manage']);
    $routes->get('print_trip/(:num)', 'FleetController::printTrip/$1', ['filter' => 'fleetPermission:trips.view']);
    $routes->get('print_fuel/(:num)', 'FleetController::printFuel/$1', ['filter' => 'fleetPermission:fuel.view']);
    $routes->get('permissions', 'FleetController::permissions', ['filter' => 'fleetPermission:permissions.manage']);
    $routes->post('permissions', 'FleetController::savePermissions', ['filter' => 'fleetPermission:permissions.manage']);
});

$routes->get('ims', 'ImsController::index', ['filter' => 'imsPermission:dashboard.view']);
$routes->group('ims', static function ($routes) {
    $routes->post('requests/(:num)/assign', 'ImsController::assignRequest/$1', ['filter' => 'imsPermission:requests.manage']);
    $routes->post('requests/(:num)/status', 'ImsController::updateRequestStatus/$1', ['filter' => 'imsPermission:requests.manage']);
    $routes->post('requests/(:num)/supplies', 'ImsController::issueSupplyToRequest/$1', ['filter' => 'imsPermission:requests.manage']);
    $routes->get('requests/(:num)/print', 'ImsController::printJobOrder/$1', ['filter' => 'imsPermission:requests.view']);
    $routes->post('equipment/save', 'ImsController::saveEquipment', ['filter' => 'imsPermission:equipment.manage']);
    $routes->post('equipment/(:num)/assign', 'ImsController::assignEquipment/$1', ['filter' => 'imsPermission:equipment.manage']);
    $routes->post('equipment/(:num)/return', 'ImsController::returnEquipment/$1', ['filter' => 'imsPermission:equipment.manage']);
    $routes->post('equipment/(:num)/archive', 'ImsController::archiveEquipment/$1', ['filter' => 'imsPermission:equipment.manage']);
    $routes->post('supplies/save', 'ImsController::saveSupply', ['filter' => 'imsPermission:supplies.manage']);
    $routes->post('supplies/(:num)/stock', 'ImsController::adjustSupplyStock/$1', ['filter' => 'imsPermission:supplies.manage']);
    $routes->post('supplies/(:num)/archive', 'ImsController::archiveSupply/$1', ['filter' => 'imsPermission:supplies.manage']);
    $routes->post('maintenance/save', 'ImsController::saveMaintenance', ['filter' => 'imsPermission:maintenance.manage']);
    $routes->post('maintenance/(:num)/complete', 'ImsController::completeMaintenance/$1', ['filter' => 'imsPermission:maintenance.manage']);
    $routes->get('reports/requests.csv', 'ImsController::exportRequests', ['filter' => 'imsPermission:reports.view']);
    $routes->get('reports/equipment.csv', 'ImsController::exportEquipment', ['filter' => 'imsPermission:reports.view']);
    $routes->get('reports/supplies.csv', 'ImsController::exportSupplies', ['filter' => 'imsPermission:reports.view']);
    $routes->get('permissions', 'ImsController::permissions', ['filter' => 'imsPermission:permissions.manage']);
    $routes->post('permissions', 'ImsController::savePermissions', ['filter' => 'imsPermission:permissions.manage']);
});

$routes->group('cims', static function ($routes) {
    $routes->get('/', 'CimsAdminController::index', ['filter' => 'cimsEnabled']);
    $routes->get('dashboard', 'CimsAdminController::dashboard', ['filter' => 'cimsPermission:cims.dashboard.view']);
    $routes->get('citizens', 'CimsAdminController::citizens', ['filter' => 'cimsPermission:cims.citizens.view']);
    $routes->get('citizens/export', 'CimsRegistryToolsController::exportCitizens', ['filter' => 'cimsPermission:cims.exports.manage']);
    $routes->get('reports', 'CimsRegistryToolsController::reports', ['filter' => 'cimsPermission:cims.reports.view']);
    $routes->get('reports/export', 'CimsRegistryToolsController::exportReports', ['filter' => 'cimsPermission:cims.reports.view']);
    $routes->get('citizens/new', 'CimsAdminController::citizenForm', ['filter' => 'cimsPermission:cims.citizens.create']);
    $routes->post('citizens', 'CimsAdminController::createCitizen', ['filter' => 'cimsPermission:cims.citizens.create']);
    $routes->get('citizens/(:num)', 'CimsAdminController::citizen/$1', ['filter' => 'cimsPermission:cims.citizens.view']);
    $routes->get('citizens/(:num)/card', 'CimsRegistryToolsController::printCard/$1', ['filter' => 'cimsPermission:cims.citizens.view']);
    $routes->get('citizens/cards/print', 'CimsRegistryToolsController::printBatchCards', ['filter' => 'cimsPermission:cims.citizens.view']);
    $routes->post('citizens/cards/print', 'CimsRegistryToolsController::printBatchCards', ['filter' => 'cimsPermission:cims.citizens.view']);
    $routes->get('citizens/(:num)/edit', 'CimsAdminController::citizenForm/$1', ['filter' => 'cimsPermission:cims.citizens.update']);
    $routes->post('citizens/(:num)', 'CimsAdminController::updateCitizen/$1', ['filter' => 'cimsPermission:cims.citizens.update']);
    $routes->get('citizens/(:num)/contacts/(:num)/reveal', 'CimsAdminController::revealCitizenContact/$1/$2', ['filter' => 'cimsPermission:cims.citizens.view']);
    $routes->post('citizens/(:num)/contacts', 'CimsAdminController::updateCitizenContact/$1', ['filter' => 'cimsPermission:cims.citizens.update']);
    $routes->post('citizens/(:num)/address', 'CimsAdminController::updateCitizenAddress/$1', ['filter' => 'cimsPermission:cims.citizens.update']);
    $routes->post('citizens/(:num)/photo', 'CimsAdminController::updateCitizenPhoto/$1', ['filter' => 'cimsPermission:cims.citizens.update']);
    $routes->post('citizens/(:num)/archive', 'CimsAdminController::archiveCitizen/$1', ['filter' => 'cimsPermission:cims.citizens.archive']);
    $routes->get('households', 'CimsAdminController::households', ['filter' => 'cimsPermission:cims.households.view']);
    $routes->get('households/new', 'CimsAdminController::householdForm', ['filter' => 'cimsPermission:cims.households.manage']);
    $routes->post('households', 'CimsAdminController::createHousehold', ['filter' => 'cimsPermission:cims.households.manage']);
    $routes->get('households/(:num)', 'CimsAdminController::household/$1', ['filter' => 'cimsPermission:cims.households.view']);
    $routes->post('households/(:num)', 'CimsAdminController::updateHousehold/$1', ['filter' => 'cimsPermission:cims.households.manage']);
    $routes->post('households/(:num)/archive', 'CimsAdminController::archiveHousehold/$1', ['filter' => 'cimsPermission:cims.households.manage']);
    $routes->post('households/(:num)/members', 'CimsAdminController::addHouseholdMember/$1', ['filter' => 'cimsPermission:cims.households.manage']);
    $routes->post('households/(:num)/members/(:num)/remove', 'CimsAdminController::removeHouseholdMember/$1/$2', ['filter' => 'cimsPermission:cims.households.manage']);
    $routes->post('households/(:num)/transfer', 'CimsAdminController::transferHouseholdMember/$1', ['filter' => 'cimsPermission:cims.households.transfer']);
    $routes->post('households/(:num)/head', 'CimsAdminController::changeHouseholdHead/$1', ['filter' => 'cimsPermission:cims.households.transfer']);
    $routes->get('classifications', 'CimsAdminController::classifications', ['filter' => 'cimsPermission:cims.classifications.view']);
    $routes->post('classifications', 'CimsAdminController::createClassification', ['filter' => 'cimsPermission:cims.classifications.manage']);
    $routes->post('citizens/(:num)/classifications', 'CimsAdminController::assignClassification/$1', ['filter' => 'cimsPermission:cims.classifications.manage']);
    $routes->get('permissions', 'CimsAdminController::permissions', ['filter' => 'cimsPermission:cims.permissions.manage']);
    $routes->post('permissions', 'CimsAdminController::saveRolePermissions', ['filter' => 'cimsPermission:cims.permissions.manage']);
    $routes->get('audit', 'CimsAdminController::audit', ['filter' => 'cimsPermission:cims.audit.view']);
    $routes->get('preferences', 'CimsPreferencesController::index', ['filter' => 'cimsEnabled']);
    $routes->get('cims-preferences', 'CimsPreferencesController::index', ['filter' => 'cimsEnabled']);
    $routes->post('preferences/settings', 'CimsPreferencesController::saveSettings', ['filter' => 'cimsPermission:cims.permissions.manage']);
    $routes->post('preferences/classification-groups', 'CimsPreferencesController::saveClassificationGroup', ['filter' => 'cimsPermission:cims.classifications.manage']);
    $routes->post('preferences/classification-groups/(:num)/toggle', 'CimsPreferencesController::toggleClassificationGroup/$1', ['filter' => 'cimsPermission:cims.classifications.manage']);
    $routes->post('preferences/classifications', 'CimsPreferencesController::saveClassification', ['filter' => 'cimsPermission:cims.classifications.manage']);
    $routes->post('preferences/classifications/(:num)/toggle', 'CimsPreferencesController::toggleClassification/$1', ['filter' => 'cimsPermission:cims.classifications.manage']);
    $routes->post('preferences/certificate-types', 'CimsPreferencesController::saveCertificateType', ['filter' => 'cimsPermission:cims.certificates.manage']);
    $routes->post('preferences/certificate-types/(:num)/toggle', 'CimsPreferencesController::toggleCertificateType/$1', ['filter' => 'cimsPermission:cims.certificates.activate']);
    $routes->post('preferences/appointment-services', 'CimsPreferencesController::saveAppointmentService', ['filter' => 'cimsPermission:cims.appointments.configure']);
    $routes->post('preferences/appointment-services/(:num)/toggle', 'CimsPreferencesController::toggleAppointmentService/$1', ['filter' => 'cimsPermission:cims.appointments.configure']);
    $routes->post('preferences/permissions', 'CimsPreferencesController::saveRolePermissions', ['filter' => 'cimsPermission:cims.permissions.manage']);
    $routes->get('imports', 'CimsRegistryToolsController::imports', ['filter' => 'cimsPermission:cims.citizens.view']);
    $routes->post('imports', 'CimsRegistryToolsController::stageImport', ['filter' => 'cimsPermission:cims.imports.manage']);
    $routes->post('imports/sync-modules', 'CimsRegistryToolsController::syncModules', ['filter' => 'cimsPermission:cims.imports.manage']);
    $routes->post('imports/cbms-csv', 'CimsRegistryToolsController::importCbmsCsv', ['filter' => 'cimsPermission:cims.imports.manage']);
    $routes->post('imports/cbms-api-settings', 'CimsRegistryToolsController::saveCbmsApiSettings', ['filter' => 'cimsPermission:cims.imports.manage']);
    $routes->post('imports/cbms-api-test', 'CimsRegistryToolsController::testCbmsApi', ['filter' => 'cimsPermission:cims.imports.manage']);
    $routes->post('imports/cbms-sync', 'CimsRegistryToolsController::syncCbmsApi', ['filter' => 'cimsPermission:cims.imports.manage']);
    $routes->post('imports/purge', 'CimsRegistryToolsController::purgeRecords', ['filter' => ['cimsPermission:cims.citizens.view', 'isAdmin']]);
    $routes->get('imports/(:num)', 'CimsRegistryToolsController::importBatch/$1', ['filter' => 'cimsPermission:cims.citizens.view']);
    $routes->post('imports/(:num)/post', 'CimsRegistryToolsController::postImport/$1', ['filter' => 'cimsPermission:cims.imports.manage']);
    $routes->post('imports/(:num)/cancel', 'CimsRegistryToolsController::cancelImport/$1', ['filter' => 'cimsPermission:cims.imports.manage']);
    $routes->get('cbms', 'CimsRegistryToolsController::cbms', ['filter' => 'cimsPermission:cims.cbms.view']);
    $routes->post('cbms/rounds', 'CimsRegistryToolsController::createCbmsRound', ['filter' => 'cimsPermission:cims.cbms.manage']);
    $routes->post('cbms/(:num)/close', 'CimsRegistryToolsController::closeCbmsRound/$1', ['filter' => 'cimsPermission:cims.cbms.manage']);
    $routes->get('cbms/(:num)', 'CimsRegistryToolsController::cbmsRound/$1', ['filter' => 'cimsPermission:cims.cbms.view']);
    $routes->post('cbms/(:num)/observations', 'CimsRegistryToolsController::saveCbmsObservation/$1', ['filter' => 'cimsPermission:cims.cbms.manage']);
    $routes->post('cbms/observations/(:num)/(:segment)', 'CimsRegistryToolsController::reviewCbmsObservation/$1/$2', ['filter' => 'cimsPermission:cims.cbms.review']);
});

$routes->group('api/v1/cims', static function ($routes) {
    $routes->get('citizens', 'CimsApiController::citizens', ['filter' => 'cimsPermission:cims.citizens.view']);
    $routes->post('citizens', 'CimsApiController::createCitizen', ['filter' => 'cimsPermission:cims.citizens.create']);
    $routes->get('citizens/(:num)', 'CimsApiController::citizen/$1', ['filter' => 'cimsPermission:cims.citizens.view']);
    $routes->patch('citizens/(:num)', 'CimsApiController::updateCitizen/$1', ['filter' => 'cimsPermission:cims.citizens.update']);
    $routes->post('citizens/(:num)/archive', 'CimsApiController::archiveCitizen/$1', ['filter' => 'cimsPermission:cims.citizens.archive']);
    $routes->get('households', 'CimsApiController::households', ['filter' => 'cimsPermission:cims.households.view']);
    $routes->post('households', 'CimsApiController::createHousehold', ['filter' => 'cimsPermission:cims.households.manage']);
    $routes->get('households/(:num)', 'CimsApiController::household/$1', ['filter' => 'cimsPermission:cims.households.view']);
    $routes->patch('households/(:num)', 'CimsApiController::updateHousehold/$1', ['filter' => 'cimsPermission:cims.households.manage']);
    $routes->post('households/(:num)/archive', 'CimsApiController::archiveHousehold/$1', ['filter' => 'cimsPermission:cims.households.manage']);
    $routes->post('households/(:num)/members', 'CimsApiController::addHouseholdMember/$1', ['filter' => 'cimsPermission:cims.households.manage']);
    $routes->post('households/(:num)/transfer', 'CimsApiController::transferHouseholdMember/$1', ['filter' => 'cimsPermission:cims.households.transfer']);
    $routes->get('classifications', 'CimsApiController::classifications', ['filter' => 'cimsPermission:cims.classifications.view']);
    $routes->post('classifications', 'CimsApiController::createClassification', ['filter' => 'cimsPermission:cims.classifications.manage']);
    $routes->post('citizens/(:num)/classifications', 'CimsApiController::assignClassification/$1', ['filter' => 'cimsPermission:cims.classifications.manage']);
    $routes->get('lookups', 'CimsApiController::lookups', ['filter' => 'cimsPermission:cims.citizens.view']);
});

$routes->get('cims/verify/(:segment)', 'CimsPublicVerificationController::citizen/$1', ['filter' => 'cimsEnabled']);

$routes->get('citizen-portal/waterworks', 'WaterworksController::portalRequests');
$routes->post('citizen-portal/waterworks', 'WaterworksController::portalSubmit');

$routes->group('cims', ['filter' => 'cimsEnabled'], static function ($routes) {
    $routes->get('verification', 'CimsIdentityAdminController::verifications', ['filter' => 'cimsPermission:cims.verification.view']);
    $routes->post('citizens/(:num)/verification-request', 'CimsIdentityAdminController::requestVerification/$1', ['filter' => 'cimsPermission:cims.citizens.update']);
    $routes->post('verification/(:num)/approve', 'CimsIdentityAdminController::reviewVerification/$1/approve', ['filter' => 'cimsPermission:cims.verification.review']);
    $routes->post('verification/(:num)/reject', 'CimsIdentityAdminController::reviewVerification/$1/reject', ['filter' => 'cimsPermission:cims.verification.review']);
    $routes->get('documents', 'CimsIdentityAdminController::documents', ['filter' => 'cimsPermission:cims.documents.view']);
    $routes->post('citizens/(:num)/documents', 'CimsIdentityAdminController::uploadDocument/$1', ['filter' => 'cimsPermission:cims.documents.upload']);
    $routes->post('citizens/(:num)/identifications', 'CimsIdentityAdminController::addIdentification/$1', ['filter' => 'cimsPermission:cims.identification.manage']);
    $routes->post('citizens/(:num)/qr', 'CimsCitizenServicesAdminController::issueQr/$1', ['filter' => 'cimsPermission:cims.qr.manage']);
    $routes->post('qr/(:num)/revoke', 'CimsCitizenServicesAdminController::revokeQr/$1', ['filter' => 'cimsPermission:cims.qr.manage']);
    $routes->get('qr/(:num)/card', 'CimsCitizenServicesAdminController::downloadQrCard/$1', ['filter' => 'cimsPermission:cims.qr.manage']);
    $routes->get('documents/(:num)/download', 'CimsIdentityAdminController::downloadDocument/$1', ['filter' => 'cimsPermission:cims.documents.view']);
    $routes->post('documents/(:num)/scan', 'CimsIdentityAdminController::markDocumentScan/$1', ['filter' => 'cimsPermission:cims.documents.scan']);
    $routes->post('documents/(:num)/approve', 'CimsIdentityAdminController::reviewDocument/$1/approve', ['filter' => 'cimsPermission:cims.documents.review']);
    $routes->post('documents/(:num)/reject', 'CimsIdentityAdminController::reviewDocument/$1/reject', ['filter' => 'cimsPermission:cims.documents.review']);
    $routes->get('duplicates', 'CimsIdentityAdminController::duplicates', ['filter' => 'cimsPermission:cims.identity.duplicates.view']);
    $routes->post('duplicates/scan', 'CimsIdentityAdminController::scanSelectedDuplicates', ['filter' => 'cimsPermission:cims.identity.duplicates.scan']);
    $routes->post('citizens/(:num)/duplicates/scan', 'CimsIdentityAdminController::scanDuplicates/$1', ['filter' => 'cimsPermission:cims.identity.duplicates.scan']);
    $routes->post('duplicates/(:num)/review', 'CimsIdentityAdminController::reviewDuplicate/$1', ['filter' => 'cimsPermission:cims.identity.duplicates.review']);
    $routes->get('merges', 'CimsIdentityAdminController::mergeRequests', ['filter' => 'cimsPermission:cims.identity.merge.approve']);
    $routes->post('merges', 'CimsIdentityAdminController::requestMerge', ['filter' => 'cimsPermission:cims.identity.merge.request']);
    $routes->post('merges/(:num)/approve', 'CimsIdentityAdminController::approveMerge/$1', ['filter' => 'cimsPermission:cims.identity.merge.approve']);
    $routes->post('merges/(:num)/execute', 'CimsIdentityAdminController::executeMerge/$1', ['filter' => 'cimsPermission:cims.identity.merge.execute']);
    $routes->get('relationship-review', 'CimsIdentityAdminController::pendingRelationships', ['filter' => 'cimsPermission:cims.relationships.review']);
    $routes->get('citizens/(:num)/relationships', 'CimsIdentityAdminController::relationships/$1', ['filter' => 'cimsPermission:cims.relationships.view']);
    $routes->post('citizens/(:num)/relationships', 'CimsIdentityAdminController::addRelationship/$1', ['filter' => 'cimsPermission:cims.relationships.manage']);
    $routes->post('relationships/(:num)/approve', 'CimsIdentityAdminController::reviewRelationship/$1/approve', ['filter' => 'cimsPermission:cims.relationships.review']);
    $routes->post('relationships/(:num)/reject', 'CimsIdentityAdminController::reviewRelationship/$1/reject', ['filter' => 'cimsPermission:cims.relationships.review']);
});

// Setting Routes
$routes->group('users', ['filter' => 'isAdmin'], static function ($routes) {
    $routes->get('/', 'Settings::users');
    $routes->get('profile/(:num)', 'Settings::userProfile/$1');
    $routes->post('profile/(:num)', 'Settings::saveUserProfile/$1');
    $routes->get('profile-photo/(:num)', 'Settings::userProfilePhoto/$1');
    $routes->post('create-role', 'Settings::createRole');
    $routes->post('update-role', 'Settings::updateRole');
    $routes->delete('delete-role/(:num)', 'Settings::deleteRole/$1');

    $routes->get('role-access', 'Settings::roleAccess');
    $routes->post('role-module-permissions', 'Settings::saveRoleModulePermissions');
    $routes->post('create-user', 'Settings::createUser');
    $routes->post('update-user', 'Settings::updateUser');
    $routes->delete('delete-user/(:num)', 'Settings::deleteUser/$1');
});

$routes->group('menu-management', ['filter' => 'isAdmin'], static function ($routes) {
    $routes->get('/', 'Settings::menuManagement');
    $routes->post('create-menu-category', 'Settings::createMenuCategory');
    $routes->post('update-menu-category', 'Settings::updateMenuCategory');
    $routes->post('reorder-menu-categories', 'Settings::reorderMenuCategories');
    $routes->post('create-menu', 'Settings::createMenu');
    $routes->post('update-menu', 'Settings::updateMenu');
    $routes->post('create-submenu', 'Settings::createSubMenu');
    $routes->post('update-submenu', 'Settings::updateSubMenu');
});
$routes->group('system-preferences', ['filter' => 'isAdmin'], static function ($routes) {
    $routes->get('/', 'Settings::systemPreferences');
    $routes->post('save', 'Settings::saveSystemPreferences');
    $routes->post('ui-theme/save', 'Settings::saveUiTheme');
    $routes->post('ui-theme/reset', 'Settings::resetUiTheme');
    $routes->post('ui-theme/templates/save', 'Settings::saveUiThemeTemplate');
    $routes->post('ui-theme/templates/delete', 'Settings::deleteUiThemeTemplate');
    $routes->get('ui-theme/export', 'Settings::exportUiTheme');
    $routes->post('ui-theme/import', 'Settings::importUiTheme');
    $routes->post('email/save', 'Settings::saveEmailSettings');
    $routes->get('email/connect', 'Settings::connectEmailOAuth');
    $routes->get('email/oauth-callback', 'Settings::emailOAuthCallback');
    $routes->post('email/test', 'Settings::testEmail');
    $routes->post('sms/save', 'Settings::saveSmsSettings');
    $routes->post('sms/test-connection', 'Settings::testSmsConnection');
    $routes->post('sms/test-send', 'Settings::sendTestSms');
    $routes->post('sms/inbox', 'Settings::receiveSms');
    $routes->post('offices/create', 'Settings::createOffice');
    $routes->post('offices/update', 'Settings::updateOffice');
    $routes->delete('offices/delete/(:num)', 'Settings::deleteOffice/$1');
    $routes->get('offices/(:num)/details', 'Settings::officeDetails/$1');
    $routes->post('offices/services/save', 'Settings::saveOfficeService');
    $routes->post('offices/services/delete/(:num)', 'Settings::deleteOfficeService/$1');
    $routes->post('offices/assign-users', 'Settings::assignOfficeUsers');
    $routes->post('maintenance/save', 'Settings::saveMaintenanceSettings');
    $routes->post('maintenance/backup', 'Settings::createBackup');
    $routes->post('maintenance/restore', 'Settings::restoreBackup');
    $routes->post('maintenance/clear-cache', 'Settings::clearCache');
    $routes->post('maintenance/clear-sessions', 'Settings::clearSessions');
    $routes->post('barangays/create', 'Settings::createBarangay');
    $routes->post('barangays/update', 'Settings::updateBarangay');
    $routes->delete('barangays/delete/(:num)', 'Settings::deleteBarangay/$1');
    $routes->post('treasury/save', 'Settings::saveTreasurySettings');
    $routes->post('treasury/tax-classes', 'Settings::saveTreasuryTaxClass');
    $routes->post('tdms/save', 'Settings::saveTdmsSettings');
    $routes->post('tdms/request-types/save', 'Settings::saveTdmsType/request');
    $routes->post('tdms/request-types/(:num)/delete', 'Settings::deleteTdmsType/request/$1');
    $routes->post('tdms/document-types/save', 'Settings::saveTdmsType/document');
    $routes->post('tdms/document-types/(:num)/delete', 'Settings::deleteTdmsType/document/$1');
    $routes->post('sso/save', 'Settings::saveSsoSettings');
    $routes->post('sso/fetch-metadata', 'Settings::fetchSsoMetadata');
});
$routes->group('template-designer', ['filter' => 'isAdmin'], static function ($routes) {
    $routes->get('/', 'TemplateDesignerController::index');
    $routes->post('save', 'TemplateDesignerController::save');
    $routes->post('delete/(:num)', 'TemplateDesignerController::delete/$1');
});
$routes->get('transactions/verify/(:segment)', 'TransactionDocumentController::verifyTransaction/$1');
$routes->get('documents/verify/(:segment)', 'TransactionDocumentController::verifyDocument/$1');
$routes->group('transaction-documents', static function ($routes) {
    $routes->get('/', 'TransactionDocumentController::dashboard', ['filter'=>'tdmsPermission:dashboard.view']);
    $routes->get('transactions', 'TransactionDocumentController::transactions', ['filter'=>'tdmsPermission:transactions.view']);
    $routes->get('reports/transactions.csv', 'TransactionDocumentController::exportTransactions', ['filter'=>'tdmsPermission:reports.view']);
    $routes->get('reports/documents.csv', 'TransactionDocumentController::exportDocuments', ['filter'=>'tdmsPermission:reports.view']);
    $routes->post('transactions', 'TransactionDocumentController::createTransaction', ['filter'=>'tdmsPermission:transactions.manage']);
    $routes->post('transactions/bulk-status', 'TransactionDocumentController::bulkUpdateStatus', ['filter'=>'tdmsPermission:transactions.manage']);
    $routes->get('transactions/(:num)', 'TransactionDocumentController::transaction/$1', ['filter'=>'tdmsPermission:transactions.view']);
    $routes->get('transactions/(:num)/view', 'TransactionDocumentController::transactionView/$1', ['filter'=>'tdmsPermission:transactions.view']);
    $routes->post('transactions/(:num)/update', 'TransactionDocumentController::updateTransaction/$1', ['filter'=>'tdmsPermission:transactions.manage']);
    $routes->post('transactions/(:num)/transition', 'TransactionDocumentController::transitionTransaction/$1', ['filter'=>'tdmsPermission:transactions.manage']);
    $routes->post('transactions/(:num)/delete', 'TransactionDocumentController::softDeleteTransaction/$1', ['filter'=>'tdmsPermission:transactions.manage']);
    $routes->get('transactions/duplicates', 'TransactionDocumentController::checkDuplicates', ['filter'=>'tdmsPermission:transactions.view']);
    $routes->post('transactions/(:num)/checklist', 'TransactionDocumentController::addChecklist/$1', ['filter'=>'tdmsPermission:transactions.manage']);
    $routes->post('transactions/checklist/(:num)/toggle', 'TransactionDocumentController::toggleChecklist/$1', ['filter'=>'tdmsPermission:transactions.manage']);
    $routes->get('transactions/(:num)/print/(:segment)', 'TransactionDocumentController::printSlip/$1/$2', ['filter'=>'tdmsPermission:transactions.view']);
    $routes->get('reports/transactions.xlsx', 'TransactionDocumentController::exportTransactionsXlsx', ['filter'=>'tdmsPermission:reports.view']);
    $routes->get('reports/transactions.pdf', 'TransactionDocumentController::exportTransactionsPdf', ['filter'=>'tdmsPermission:reports.view']);
    $routes->post('transactions/(:num)/status', 'TransactionDocumentController::updateStatus/$1', ['filter'=>'tdmsPermission:transactions.manage']);
    $routes->post('transactions/(:num)/assignment', 'TransactionDocumentController::assignTransaction/$1', ['filter'=>'tdmsPermission:transactions.manage']);
    $routes->get('documents', 'TransactionDocumentController::documents', ['filter'=>'tdmsPermission:documents.view']);
    $routes->post('documents', 'TransactionDocumentController::uploadDocument', ['filter'=>'tdmsPermission:documents.manage']);
    $routes->get('documents/(:num)/view', 'TransactionDocumentController::documentView/$1', ['filter'=>'tdmsPermission:documents.view']);
    $routes->get('documents/(:num)/file', 'TransactionDocumentController::documentFile/$1', ['filter'=>'tdmsPermission:documents.view']);
    $routes->post('documents/(:num)/reindex', 'TransactionDocumentController::reindexDocument/$1', ['filter'=>'tdmsPermission:documents.manage']);
    $routes->post('documents/(:num)/route', 'TransactionDocumentController::routeDocument/$1', ['filter'=>'tdmsPermission:documents.manage']);
    $routes->post('documents/(:num)/versions', 'TransactionDocumentController::createDocumentVersion/$1', ['filter'=>'tdmsPermission:documents.manage']);
    $routes->post('documents/(:num)/routes', 'TransactionDocumentController::dispatchDocumentRoutes/$1', ['filter'=>'tdmsPermission:documents.manage']);
    $routes->post('documents/routes/(:num)/act', 'TransactionDocumentController::actOnDocumentRoute/$1', ['filter'=>'tdmsPermission:documents.manage']);
    $routes->post('documents/(:num)/delete', 'TransactionDocumentController::softDeleteDocument/$1', ['filter'=>'tdmsPermission:documents.manage']);
    $routes->get('workflow', 'TransactionDocumentController::workflow', ['filter'=>'tdmsPermission:workflow.manage']);
    $routes->get('audit', 'TransactionDocumentController::audit', ['filter'=>'tdmsPermission:audit.view']);
    $routes->post('workflow', 'TransactionDocumentController::saveWorkflow', ['filter'=>'tdmsPermission:workflow.manage']);
    $routes->get('permissions', 'TransactionDocumentController::permissions', ['filter'=>'tdmsPermission:permissions.manage']);
    $routes->post('permissions', 'TransactionDocumentController::savePermissions', ['filter'=>'tdmsPermission:permissions.manage']);
});
$routes->get('procurement', 'Procurement\ProcurementDashboardController::index', ['filter' => 'roleFilter:end_user,dept_head,budget_officer,treasurer,bac_secretariat,hope']);
$routes->group('procurement/ppmp', ['filter' => 'roleFilter:end_user,dept_head,budget_officer,bac_secretariat,hope'], static function ($routes) {
    $routes->get('/', 'Procurement\PpmpController::index');
    $routes->get('create', 'Procurement\PpmpController::create', ['filter' => 'roleFilter:end_user,dept_head']);
    $routes->post('store', 'Procurement\PpmpController::store', ['filter' => 'roleFilter:end_user,dept_head']);
    $routes->get('(:num)', 'Procurement\PpmpController::show/$1');
    $routes->get('(:num)/edit', 'Procurement\PpmpController::edit/$1', ['filter' => 'roleFilter:end_user,dept_head']);
    $routes->post('(:num)/update', 'Procurement\PpmpController::update/$1', ['filter' => 'roleFilter:end_user,dept_head']);
    $routes->post('(:num)/submit', 'Procurement\PpmpController::submit/$1', ['filter' => 'roleFilter:end_user,dept_head']);
    $routes->post('(:num)/verify-budget', 'Procurement\PpmpController::verifyBudget/$1', ['filter' => 'roleFilter:budget_officer']);
    $routes->post('(:num)/approve', 'Procurement\PpmpController::approve/$1', ['filter' => 'roleFilter:hope']);
    $routes->post('(:num)/return', 'Procurement\PpmpController::returnToDraft/$1', ['filter' => 'roleFilter:budget_officer,hope,bac_secretariat']);
    $routes->post('(:num)/clone-revision', 'Procurement\PpmpController::cloneRevision/$1', ['filter' => 'roleFilter:end_user,dept_head,bac_secretariat']);
    $routes->post('import-preview', 'Procurement\PpmpController::importPreview', ['filter' => 'roleFilter:end_user,dept_head']);
    $routes->post('market-scoping/create', 'Procurement\PpmpController::createMarketScoping', ['filter' => 'roleFilter:end_user,dept_head']);
    $routes->get('market-scoping/(:num)/file', 'Procurement\PpmpController::downloadItemScopingFile/$1');
    $routes->get('(:num)/scoping-file', 'Procurement\PpmpController::downloadScopingFile/$1');
    $routes->get('(:num)/export-excel', 'Procurement\PpmpExportController::exportExcel/$1');
    $routes->get('(:num)/export-pdf', 'Procurement\PpmpExportController::exportPdf/$1');
    $routes->post('batch-export-excel', 'Procurement\PpmpExportController::batchExportExcel');
});

$routes->group('procurement/app', ['filter' => 'roleFilter:bac_secretariat,budget_officer,hope'], static function ($routes) {
    $routes->get('/', 'Procurement\AppConsolidationController::index');
    $routes->post('consolidate', 'Procurement\AppConsolidationController::consolidate', ['filter' => 'roleFilter:bac_secretariat,hope']);
});

$routes->group('procurement/preferences', ['filter' => 'roleFilter:bac_secretariat,budget_officer,hope'], static function ($routes) {
    $routes->get('/', 'Procurement\PreferencesController::index');
    $routes->post('save', 'Procurement\PreferencesController::save');
    $routes->post('upload-template', 'Procurement\PreferencesController::uploadTemplate');
});

$routes->group('procurement/pr', ['filter' => 'roleFilter:end_user,dept_head,budget_officer,treasurer,bac_secretariat,hope'], static function ($routes) {
    $routes->get('/', 'Procurement\PurchaseRequestController::index');
    $routes->get('create', 'Procurement\PurchaseRequestController::create', ['filter' => 'roleFilter:end_user,dept_head']);
    $routes->get('ppmp-items/(:num)', 'Procurement\PurchaseRequestController::getApprovedPpmpItems/$1');
    $routes->post('store', 'Procurement\PurchaseRequestController::store', ['filter' => 'roleFilter:end_user,dept_head']);
    $routes->get('(:num)', 'Procurement\PurchaseRequestController::show/$1');
    $routes->get('(:num)/edit', 'Procurement\PurchaseRequestController::edit/$1', ['filter' => 'roleFilter:end_user,dept_head']);
    $routes->post('(:num)/update', 'Procurement\PurchaseRequestController::update/$1', ['filter' => 'roleFilter:end_user,dept_head']);
    $routes->post('(:num)/transition', 'Procurement\PurchaseRequestController::transitionStatus/$1');
    $routes->get('(:num)/export-pdf', 'Procurement\PurchaseRequestExportController::exportPdf/$1');
    $routes->get('(:num)/export-excel', 'Procurement\PurchaseRequestExportController::exportExcel/$1');
});

$routes->group('procurement/suppliers', ['filter' => 'roleFilter:end_user,dept_head,budget_officer,treasurer,bac_secretariat,hope,accountant,gso'], static function ($routes) {
    $routes->get('/', 'Procurement\SupplierController::index');
    $routes->post('store', 'Procurement\SupplierController::store', ['filter' => 'roleFilter:bac_secretariat,gso']);
    $routes->post('(:num)/update', 'Procurement\SupplierController::update/$1', ['filter' => 'roleFilter:bac_secretariat,gso']);
    $routes->post('(:num)/toggle-blacklist', 'Procurement\SupplierController::toggleBlacklist/$1', ['filter' => 'roleFilter:bac_secretariat,gso']);
});

$routes->group('procurement/awards', ['filter' => 'roleFilter:end_user,dept_head,budget_officer,treasurer,bac_secretariat,hope,accountant,gso'], static function ($routes) {
    $routes->get('/', 'Procurement\AwardController::index');
    $routes->get('create', 'Procurement\AwardController::create', ['filter' => 'roleFilter:bac_secretariat,hope']);
    $routes->post('store', 'Procurement\AwardController::store', ['filter' => 'roleFilter:bac_secretariat,hope']);
    $routes->get('(:num)/edit', 'Procurement\AwardController::edit/$1', ['filter' => 'roleFilter:bac_secretariat,hope']);
    $routes->post('(:num)/update', 'Procurement\AwardController::update/$1', ['filter' => 'roleFilter:bac_secretariat,hope']);
    $routes->post('(:num)/conform', 'Procurement\AwardController::conform/$1', ['filter' => 'roleFilter:bac_secretariat,hope']);
    $routes->post('(:num)/cancel', 'Procurement\AwardController::cancel/$1', ['filter' => 'roleFilter:bac_secretariat,hope']);
    $routes->get('(:num)/export-pdf', 'Procurement\ContractExportController::exportNoaPdf/$1');
});

$routes->group('procurement/po', ['filter' => 'roleFilter:end_user,dept_head,budget_officer,treasurer,bac_secretariat,hope,accountant,gso'], static function ($routes) {
    $routes->get('/', 'Procurement\PurchaseOrderController::index');
    $routes->get('create', 'Procurement\PurchaseOrderController::create', ['filter' => 'roleFilter:bac_secretariat,gso']);
    $routes->get('noa-details/(:num)', 'Procurement\PurchaseOrderController::getNoaDetails/$1');
    $routes->post('store', 'Procurement\PurchaseOrderController::store', ['filter' => 'roleFilter:bac_secretariat,gso']);
    $routes->get('(:num)', 'Procurement\PurchaseOrderController::view/$1');
    $routes->get('(:num)/edit', 'Procurement\PurchaseOrderController::edit/$1', ['filter' => 'roleFilter:bac_secretariat,gso']);
    $routes->post('(:num)/update', 'Procurement\PurchaseOrderController::update/$1', ['filter' => 'roleFilter:bac_secretariat,gso']);
    $routes->post('(:num)/certify-funds', 'Procurement\PurchaseOrderController::certifyFunds/$1', ['filter' => 'roleFilter:accountant']);
    $routes->post('(:num)/approve', 'Procurement\PurchaseOrderController::approve/$1', ['filter' => 'roleFilter:hope']);
    $routes->post('(:num)/conform', 'Procurement\PurchaseOrderController::conform/$1', ['filter' => 'roleFilter:bac_secretariat,gso']);
    $routes->post('(:num)/cancel', 'Procurement\PurchaseOrderController::cancel/$1', ['filter' => 'roleFilter:bac_secretariat,gso,hope']);
    $routes->get('(:num)/export-pdf', 'Procurement\ContractExportController::exportPoPdf/$1');
});

$routes->group('procurement/ntp', ['filter' => 'roleFilter:end_user,dept_head,budget_officer,treasurer,bac_secretariat,hope,accountant,gso'], static function ($routes) {
    $routes->get('/', 'Procurement\NoticeToProceedController::index');
    $routes->get('create', 'Procurement\NoticeToProceedController::create', ['filter' => 'roleFilter:bac_secretariat,hope,gso']);
    $routes->post('store', 'Procurement\NoticeToProceedController::store', ['filter' => 'roleFilter:bac_secretariat,hope,gso']);
    $routes->post('(:num)/receipt', 'Procurement\NoticeToProceedController::logReceipt/$1', ['filter' => 'roleFilter:bac_secretariat,hope,gso']);
    $routes->get('(:num)/export-pdf', 'Procurement\ContractExportController::exportNtpPdf/$1');
});

$routes->get('social-welfare', 'SocialWelfare\Dashboard::index', ['filter' => 'swPermission:sw.dashboard.view']);
$routes->group('social-welfare', static function ($routes) {
    $routes->get('dashboard', 'SocialWelfare\Dashboard::index', ['filter' => 'swPermission:sw.dashboard.view']);

    // Beneficiaries, Household Members & Document Vault
    $routes->get('beneficiaries', 'SocialWelfare\Beneficiaries::index', ['filter' => 'swPermission:sw.beneficiaries.view']);
    $routes->get('beneficiaries/(:num)', 'SocialWelfare\Beneficiaries::show/$1', ['filter' => 'swPermission:sw.beneficiaries.view']);
    $routes->post('beneficiaries/check-duplicate', 'SocialWelfare\Beneficiaries::checkDuplicate', ['filter' => 'swPermission:sw.beneficiaries.view']);
    $routes->post('beneficiaries/save', 'SocialWelfare\Beneficiaries::save', ['filter' => 'swPermission:sw.beneficiaries.manage']);
    $routes->post('beneficiaries/(:num)/household-members', 'SocialWelfare\Beneficiaries::saveHouseholdMember/$1', ['filter' => 'swPermission:sw.beneficiaries.manage']);
    $routes->post('household-members/(:num)/delete', 'SocialWelfare\Beneficiaries::deleteHouseholdMember/$1', ['filter' => 'swPermission:sw.beneficiaries.manage']);
    $routes->get('cims-search', 'SocialWelfare\Beneficiaries::searchCimsCitizens', ['filter' => 'swPermission:sw.beneficiaries.view']);
    $routes->get('cims-citizen/(:num)', 'SocialWelfare\Beneficiaries::cimsCitizenDetail/$1', ['filter' => 'swPermission:sw.beneficiaries.view']);

    $routes->post('documents/upload', 'SocialWelfare\Documents::upload', ['filter' => 'swPermission:sw.documents.manage']);
    $routes->get('documents/(:num)/download', 'SocialWelfare\Documents::download/$1', ['filter' => 'swPermission:sw.documents.view']);
    $routes->post('documents/(:num)/delete', 'SocialWelfare\Documents::delete/$1', ['filter' => 'swPermission:sw.documents.manage']);

    // Financial Assistance Workflows & Fund Allocations
    $routes->get('assistance', 'SocialWelfare\Assistance::index', ['filter' => 'swPermission:sw.assistance.view']);
    $routes->get('assistance/(:num)', 'SocialWelfare\Assistance::show/$1', ['filter' => 'swPermission:sw.assistance.view']);
    $routes->post('assistance/save', 'SocialWelfare\Assistance::save', ['filter' => 'swPermission:sw.assistance.intake']);
    $routes->post('assistance/(:num)/transition', 'SocialWelfare\Assistance::transition/$1', ['filter' => 'swPermission:sw.assistance.view']);
    $routes->post('fund-allocations/save', 'SocialWelfare\Assistance::saveFundAllocation', ['filter' => 'swPermission:sw.funds.manage']);

    // Confidential Case Management
    $routes->get('cases', 'SocialWelfare\Cases::index', ['filter' => 'swPermission:sw.cases.view']);
    $routes->get('cases/(:num)', 'SocialWelfare\Cases::show/$1', ['filter' => 'swPermission:sw.cases.view']);
    $routes->post('cases/save', 'SocialWelfare\Cases::save', ['filter' => 'swPermission:sw.cases.manage']);
    $routes->post('cases/(:num)/logs', 'SocialWelfare\Cases::addLog/$1', ['filter' => 'swPermission:sw.cases.manage']);
    $routes->post('cases/(:num)/referrals', 'SocialWelfare\Cases::saveReferral/$1', ['filter' => 'swPermission:sw.cases.manage']);
    $routes->get('referrals/(:num)/print', 'SocialWelfare\Reports::referralLetter/$1', ['filter' => 'swPermission:sw.cases.view']);

    // LGU / DSWD / COA Compliance Reports & Exports
    $routes->get('reports', 'SocialWelfare\Reports::index', ['filter' => 'swPermission:sw.reports.view']);
    $routes->get('reports/gis/(:num)', 'SocialWelfare\Reports::gis/$1', ['filter' => 'swPermission:sw.assistance.view']);
    $routes->get('reports/ce/(:num)', 'SocialWelfare\Reports::certificateOfEligibility/$1', ['filter' => 'swPermission:sw.assistance.view']);
    $routes->get('reports/scsr/(:num)', 'SocialWelfare\Reports::scsr/$1', ['filter' => 'swPermission:sw.assistance.view']);
    $routes->get('reports/payroll', 'SocialWelfare\Reports::payroll', ['filter' => 'swPermission:sw.reports.view']);
    $routes->get('reports/liquidation', 'SocialWelfare\Reports::liquidation', ['filter' => 'swPermission:sw.reports.view']);
    $routes->get('reports/demographics.xlsx', 'SocialWelfare\Reports::exportDemographics', ['filter' => 'swPermission:sw.reports.view']);

    // Signatories & Module Permissions
    $routes->get('signatories', 'SocialWelfare\Signatories::index', ['filter' => 'swPermission:sw.signatories.manage']);
    $routes->post('signatories/save', 'SocialWelfare\Signatories::save', ['filter' => 'swPermission:sw.signatories.manage']);
    $routes->get('permissions', 'SocialWelfare\Permissions::index', ['filter' => 'swPermission:sw.permissions.manage']);
    $routes->post('permissions', 'SocialWelfare\Permissions::save', ['filter' => 'swPermission:sw.permissions.manage']);

    // Public QR Verification (exempt from login/auth filters)
    $routes->get('verify/(:segment)/(:segment)', 'SocialWelfare\Verify::check/$1/$2');
});

// Legislative Information System (Sangguniang Bayan)
$routes->get('legislative', 'Legislative\DashboardController::index', ['filter' => 'legisPermission:legis.dashboard.view']);
$routes->group('legislative', static function ($routes) {
    $routes->get('dashboard', 'Legislative\DashboardController::index', ['filter' => 'legisPermission:legis.dashboard.view']);

    // Ordinances & Resolutions
    $routes->get('measures', 'Legislative\MeasureController::index', ['filter' => 'legisPermission:legis.measures.view']);
    $routes->get('measures/create', 'Legislative\MeasureController::create', ['filter' => 'legisPermission:legis.measures.manage']);
    $routes->post('measures/store', 'Legislative\MeasureController::store', ['filter' => 'legisPermission:legis.measures.manage']);
    $routes->get('measures/(:num)', 'Legislative\MeasureController::show/$1', ['filter' => 'legisPermission:legis.measures.view']);
    $routes->get('measures/(:num)/edit', 'Legislative\MeasureController::edit/$1', ['filter' => 'legisPermission:legis.measures.manage']);
    $routes->post('measures/(:num)/update', 'Legislative\MeasureController::update/$1', ['filter' => 'legisPermission:legis.measures.manage']);
    $routes->post('measures/(:num)/transition', 'Legislative\MeasureController::transition/$1', ['filter' => 'legisPermission:legis.measures.calendar']);
    $routes->post('measures/(:num)/executive-action', 'Legislative\MeasureController::executiveAction/$1', ['filter' => 'legisPermission:legis.executive.act']);
    $routes->post('measures/(:num)/sp-action', 'Legislative\MeasureController::spAction/$1', ['filter' => 'legisPermission:legis.executive.act']);
    $routes->get('measures/(:num)/attachment', 'Legislative\MeasureController::downloadAttachment/$1', ['filter' => 'legisPermission:legis.measures.view']);
    $routes->get('measures/(:num)/pdf', 'Legislative\MeasureController::downloadEnactedPdf/$1', ['filter' => 'legisPermission:legis.measures.view']);

    // Committees & Referrals
    $routes->get('committees', 'Legislative\CommitteeController::index', ['filter' => 'legisPermission:legis.committees.view']);
    $routes->post('committees/store', 'Legislative\CommitteeController::store', ['filter' => 'legisPermission:legis.committees.manage']);
    $routes->get('committees/referrals', 'Legislative\CommitteeController::referrals', ['filter' => 'legisPermission:legis.committees.view']);
    $routes->post('committees/refer', 'Legislative\CommitteeController::referMeasure', ['filter' => 'legisPermission:legis.committees.manage']);
    $routes->post('committees/referrals/(:num)/report', 'Legislative\CommitteeController::submitReport/$1', ['filter' => 'legisPermission:legis.committees.manage']);
    $routes->get('committees/referrals/(:num)/file/(:segment)', 'Legislative\CommitteeController::downloadFile/$1/$2', ['filter' => 'legisPermission:legis.committees.view']);

    // SB Sessions & Order of Business
    $routes->get('sessions', 'Legislative\SessionController::index', ['filter' => 'legisPermission:legis.sessions.view']);
    $routes->post('sessions/store', 'Legislative\SessionController::store', ['filter' => 'legisPermission:legis.sessions.manage']);
    $routes->get('sessions/(:num)', 'Legislative\SessionController::show/$1', ['filter' => 'legisPermission:legis.sessions.view']);
    $routes->post('sessions/(:num)/attendance', 'Legislative\SessionController::saveAttendance/$1', ['filter' => 'legisPermission:legis.sessions.manage']);
    $routes->post('sessions/(:num)/agenda', 'Legislative\SessionController::addAgendaItem/$1', ['filter' => 'legisPermission:legis.sessions.manage']);
    $routes->post('sessions/(:num)/agenda/(:num)/note', 'Legislative\SessionController::updateAgendaNote/$1/$2', ['filter' => 'legisPermission:legis.sessions.manage']);
    $routes->post('sessions/(:num)/agenda/(:num)/delete', 'Legislative\SessionController::removeAgendaItem/$1/$2', ['filter' => 'legisPermission:legis.sessions.manage']);
    $routes->post('sessions/(:num)/status', 'Legislative\SessionController::changeStatus/$1', ['filter' => 'legisPermission:legis.sessions.manage']);
    $routes->get('sessions/(:num)/minutes-pdf', 'Legislative\SessionController::minutesPdf/$1', ['filter' => 'legisPermission:legis.sessions.view']);

    // Live Roll-Call Voting & 3-Second Polling
    $routes->get('sessions/(:num)/roll-call', 'Legislative\VotingController::rollCall/$1', ['filter' => 'legisPermission:legis.sessions.view']);
    $routes->get('sessions/(:num)/live-state', 'Legislative\VotingController::liveState/$1', ['filter' => 'legisPermission:legis.sessions.view']);
    $routes->post('sessions/(:num)/set-active-vote', 'Legislative\VotingController::setActiveMeasure/$1', ['filter' => 'legisPermission:legis.voting.manage']);
    $routes->post('sessions/(:num)/cast-vote', 'Legislative\VotingController::castVote/$1', ['filter' => 'legisPermission:legis.voting.cast']);
    $routes->post('sessions/(:num)/lock-vote', 'Legislative\VotingController::lockVote/$1', ['filter' => 'legisPermission:legis.voting.manage']);

    // Preferences & Permissions
    $routes->get('preferences', 'Legislative\SettingsController::index', ['filter' => 'legisPermission:legis.settings.manage']);
    $routes->post('preferences/save', 'Legislative\SettingsController::savePreferences', ['filter' => 'legisPermission:legis.settings.manage']);
    $routes->get('permissions', 'Legislative\SettingsController::permissions', ['filter' => 'legisPermission:legis.permissions.manage']);
    $routes->post('permissions/save', 'Legislative\SettingsController::savePermissions', ['filter' => 'legisPermission:legis.permissions.manage']);

    // Public QR Document Verification (no login required)
    $routes->get('verify/(:alphanum)', 'Legislative\VerifyController::index/$1');
    $routes->get('verify/(:alphanum)/pdf', 'Legislative\VerifyController::pdf/$1');
});

// Microsoft Entra ID OIDC (PKCE)
$routes->get('auth/entra/login', 'Miso\PortalController::entraLogin');
$routes->get('auth/entra/callback', 'Miso\PortalController::entraCallback');

// MISO Helpdesk & Technical Ticketing Module
$routes->group('miso', static function ($routes) {
    // Public QR limited-access tracking
    $routes->get('track/(:alphanum)', 'Miso\PortalController::trackPublic/$1');

    // Dashboards & Ticket Views
    $routes->get('dashboard', 'Miso\DashboardController::index', ['filter' => 'misoPermission:miso.dashboard.view']);
    $routes->get('my-dashboard', 'Miso\DashboardController::myDashboard', ['filter' => 'misoPermission:miso.portal.view,miso.ticket.view_own']);
    $routes->get('tickets', 'Miso\TicketController::index', ['filter' => 'misoPermission:miso.ticket.view_all,miso.ticket.view_office,miso.ticket.view_own']);
    $routes->get('tickets/(:num)', 'Miso\TicketController::show/$1', ['filter' => 'misoPermission:miso.ticket.view_all,miso.ticket.view_office,miso.ticket.view_own']);
    $routes->get('tickets/(:num)/print', 'Miso\TicketController::printSlip/$1', ['filter' => 'misoPermission:miso.ticket.view_all,miso.ticket.view_office,miso.ticket.view_own']);
    $routes->get('attachments/(:num)/download', 'Miso\TicketController::downloadAttachment/$1', ['filter' => 'misoPermission:miso.ticket.view_all,miso.ticket.view_office,miso.ticket.view_own']);

    // Operational Pages
    $routes->get('approvals', 'Miso\OperationsController::approvals', ['filter' => 'misoPermission:miso.approval.review']);
    $routes->get('assets', 'Miso\OperationsController::assets', ['filter' => 'misoPermission:miso.asset.manage,miso.parts.manage']);
    $routes->get('assets/(:num)', 'Miso\OperationsController::assetShow/$1', ['filter' => 'misoPermission:miso.asset.manage,miso.ticket.view_all']);
    $routes->get('assets/(:num)/qr', 'Miso\OperationsController::assetQr/$1', ['filter' => 'misoPermission:miso.asset.manage,miso.ticket.view_all']);
    $routes->post('api/assets/(:num)/components', 'Miso\OperationsController::apiAddComponent/$1', ['filter' => 'misoPermission:miso.asset.manage']);
    $routes->get('maintenance', 'Miso\OperationsController::maintenance', ['filter' => 'misoPermission:miso.maintenance.manage,miso.network.manage']);
    $routes->get('reports', 'Miso\OperationsController::reports', ['filter' => 'misoPermission:miso.reports.view_all']);
    $routes->get('reports/export', 'Miso\OperationsController::exportXlsx', ['filter' => 'misoPermission:miso.reports.view_all']);
    $routes->get('reports/pdf', 'Miso\OperationsController::exportPdfReport', ['filter' => 'misoPermission:miso.reports.view_all']);
    $routes->get('knowledge', 'Miso\PortalController::knowledge', ['filter' => 'misoPermission:miso.portal.view,miso.dashboard.view']);
    $routes->post('knowledge/save', 'Miso\PortalController::saveArticle', ['filter' => 'misoPermission:miso.knowledge.manage']);
    $routes->get('settings', 'Miso\OperationsController::settings', ['filter' => 'misoPermission:miso.settings.manage']);
    $routes->post('settings/save', 'Miso\OperationsController::saveSettings', ['filter' => 'misoPermission:miso.settings.manage']);

    // REST / AJAX APIs
    $routes->group('api', static function ($routes) {
        $routes->get('tickets', 'Miso\TicketController::apiList', ['filter' => 'misoPermission:miso.ticket.view_all,miso.ticket.view_office,miso.ticket.view_own']);
        $routes->post('tickets', 'Miso\TicketController::apiCreate', ['filter' => 'misoPermission:miso.ticket.create']);
        $routes->get('tickets/(:num)', 'Miso\TicketController::apiShow/$1', ['filter' => 'misoPermission:miso.ticket.view_all,miso.ticket.view_office,miso.ticket.view_own']);
        $routes->patch('tickets/(:num)', 'Miso\TicketController::apiUpdate/$1', ['filter' => 'misoPermission:miso.ticket.edit']);
        $routes->post('tickets/(:num)/update', 'Miso\TicketController::apiUpdate/$1', ['filter' => 'misoPermission:miso.ticket.edit']);
        $routes->post('tickets/(:num)/priority', 'Miso\TicketController::apiPriority/$1', ['filter' => 'misoPermission:miso.ticket.change_priority']);
        $routes->post('tickets/(:num)/escalate', 'Miso\TicketController::apiEscalate/$1', ['filter' => 'misoPermission:miso.ticket.escalate,miso.ticket.resolve']);
        $routes->post('tickets/(:num)/assign', 'Miso\TicketController::apiAssign/$1', ['filter' => 'misoPermission:miso.ticket.assign']);
        $routes->post('tickets/(:num)/status', 'Miso\TicketController::apiStatus/$1', ['filter' => 'misoPermission:miso.ticket.edit,miso.ticket.resolve,miso.ticket.close,miso.ticket.cancel']);
        $routes->post('tickets/(:num)/diagnosis', 'Miso\TicketController::apiDiagnosis/$1', ['filter' => 'misoPermission:miso.ticket.resolve']);
        $routes->post('tickets/(:num)/resolve', 'Miso\TicketController::apiResolve/$1', ['filter' => 'misoPermission:miso.ticket.resolve']);
        $routes->post('tickets/(:num)/acknowledge', 'Miso\TicketController::apiAcknowledge/$1', ['filter' => 'misoPermission:miso.ticket.acknowledge,miso.ticket.close']);
        $routes->post('tickets/(:num)/reopen', 'Miso\TicketController::apiReopen/$1', ['filter' => 'misoPermission:miso.ticket.reopen']);
        $routes->post('tickets/(:num)/comments', 'Miso\TicketController::apiComment/$1', ['filter' => 'misoPermission:miso.ticket.view_all,miso.ticket.view_office,miso.ticket.view_own']);
        $routes->post('tickets/(:num)/attachments', 'Miso\TicketController::apiAttachment/$1', ['filter' => 'misoPermission:miso.ticket.view_all,miso.ticket.view_office,miso.ticket.view_own']);
        $routes->post('tickets/(:num)/approvals', 'Miso\TicketController::apiRequestApproval/$1', ['filter' => 'misoPermission:miso.ticket.resolve,miso.ticket.edit']);
        $routes->post('tickets/(:num)/parts', 'Miso\OperationsController::apiIssuePart/$1', ['filter' => 'misoPermission:miso.parts.manage']);
        $routes->post('tickets/(:num)/costs', 'Miso\OperationsController::apiRecordCost/$1', ['filter' => 'misoPermission:miso.parts.manage,miso.ticket.resolve']);

        $routes->post('approvals/(:num)/decision', 'Miso\OperationsController::apiApprovalDecision/$1', ['filter' => 'misoPermission:miso.approval.review']);
        $routes->get('assets', 'Miso\OperationsController::apiAssets', ['filter' => 'misoPermission:miso.asset.manage,miso.ticket.view_all']);
        $routes->post('assets/save', 'Miso\OperationsController::apiSaveAsset', ['filter' => 'misoPermission:miso.asset.manage']);
        $routes->post('assets/(:num)/assign', 'Miso\OperationsController::apiAssignAsset/$1', ['filter' => 'misoPermission:miso.asset.manage']);
        $routes->post('assets/(:num)/return', 'Miso\OperationsController::apiReturnAsset/$1', ['filter' => 'misoPermission:miso.asset.manage']);
        $routes->post('assets/(:num)/archive', 'Miso\OperationsController::apiArchiveAsset/$1', ['filter' => 'misoPermission:miso.asset.manage']);
        $routes->post('supplies/save', 'Miso\OperationsController::apiSaveSupply', ['filter' => 'misoPermission:miso.parts.manage']);
        $routes->post('supplies/(:num)/stock', 'Miso\OperationsController::apiAdjustSupplyStock/$1', ['filter' => 'misoPermission:miso.parts.manage']);
        $routes->post('supplies/(:num)/archive', 'Miso\OperationsController::apiArchiveSupply/$1', ['filter' => 'misoPermission:miso.parts.manage']);
        $routes->post('maintenance-plans', 'Miso\OperationsController::apiCreateMaintenancePlan', ['filter' => 'misoPermission:miso.maintenance.manage']);
        $routes->post('work-orders/(:num)/complete', 'Miso\OperationsController::apiCompleteWorkOrder/$1', ['filter' => 'misoPermission:miso.maintenance.manage']);
        $routes->post('network-incidents', 'Miso\OperationsController::apiCreateNetworkIncident', ['filter' => 'misoPermission:miso.network.manage']);
        $routes->post('network-incidents/(:num)/resolve', 'Miso\OperationsController::apiResolveNetworkIncident/$1', ['filter' => 'misoPermission:miso.network.manage']);
        $routes->post('remote-sessions', 'Miso\OperationsController::apiCreateRemoteSession', ['filter' => 'misoPermission:miso.network.manage']);
        $routes->get('reports/performance', 'Miso\OperationsController::apiPerformance', ['filter' => 'misoPermission:miso.reports.view_all']);
    });
});

// Municipal Budget Management System
$routes->get('budget', 'Budget\BudgetDashboardController::index', ['filter' => 'budgetAuth:dashboard,R']);
$routes->group('budget', ['filter' => 'budgetAuth:dashboard,R'], static function ($routes) {
    $routes->get('overview', 'Budget\BudgetDashboardController::index');
    $routes->get('dashboard', 'Budget\BudgetDashboardController::index');
    $routes->get('info', 'Budget\BudgetInfoController::index');
    $routes->get('info/pdf', 'Budget\BudgetInfoController::exportPdf');

    // Phase 1: Preparation
    $routes->get('preparation', 'Budget\BudgetPreparationController::index', ['filter' => 'budgetAuth:lbp2,R']);
    $routes->post('preparation/proposals/store', 'Budget\BudgetPreparationController::storeProposal', ['filter' => 'budgetAuth:lbp2,C']);
    $routes->post('preparation/proposals/import-preview', 'Budget\BudgetPreparationController::previewProposalImport', ['filter' => 'budgetAuth:lbp2,C']);
    $routes->post('preparation/proposals/import-commit', 'Budget\BudgetPreparationController::commitProposalImport', ['filter' => 'budgetAuth:lbp2,C']);
    $routes->post('preparation/mfo/store', 'Budget\BudgetPreparationController::storeMfo', ['filter' => 'budgetAuth:lbp4,C']);
    $routes->post('preparation/mfo/(:num)/verify', 'Budget\BudgetPreparationController::verifyMfo/$1', ['filter' => 'budgetAuth:lbp4,A']);
    $routes->post('preparation/line-items/store', 'Budget\BudgetPreparationController::storeLineItem', ['filter' => 'budgetAuth:lbp2,C']);
    $routes->post('preparation/proposals/(:num)/submit', 'Budget\BudgetPreparationController::submitToLfc/$1', ['filter' => 'budgetAuth:lbp2,U']);
    $routes->post('preparation/proposals/(:num)/lfc-evaluate', 'Budget\BudgetPreparationController::lfcEvaluate/$1', ['filter' => 'budgetAuth:lbp2,A']);
    $routes->post('preparation/plantilla/store', 'Budget\BudgetPreparationController::storePlantilla', ['filter' => 'budgetAuth:lbp3,C']);
    $routes->post('preparation/indebtedness/store', 'Budget\BudgetPreparationController::storeIndebtedness', ['filter' => 'budgetAuth:lbp5,C']);

    // Phase 2: Authorization (SB)
    $routes->get('authorization', 'Budget\BudgetAuthorizationController::index', ['filter' => 'budgetAuth:sb_authorization,R']);
    $routes->post('authorization/transmit-sb', 'Budget\BudgetAuthorizationController::transmitToSb', ['filter' => 'budgetAuth:executive_transmit,A']);
    $routes->post('authorization/save-sb', 'Budget\BudgetAuthorizationController::saveSbApproved', ['filter' => 'budgetAuth:sb_authorization,U']);
    $routes->post('authorization/enact-ordinance', 'Budget\BudgetAuthorizationController::enactOrdinance', ['filter' => 'budgetAuth:sb_authorization,A']);
    $routes->post('authorization/transmit-sp', 'Budget\BudgetAuthorizationController::transmitToSp', ['filter' => 'budgetAuth:sb_authorization,A']);

    // Phase 3: SP Review
    $routes->get('review', 'Budget\BudgetReviewController::index', ['filter' => 'budgetAuth:sp_review,R']);
    $routes->post('review/record-action', 'Budget\BudgetReviewController::recordSpAction', ['filter' => 'budgetAuth:sp_review,A']);

    // Phase 4: Execution & ARO
    $routes->get('execution', 'Budget\BudgetExecutionController::index', ['filter' => 'budgetAuth:aro,R']);
    $routes->post('execution/release-aro', 'Budget\BudgetExecutionController::releaseAro', ['filter' => 'budgetAuth:aro,C']);
    $routes->post('execution/realign', 'Budget\BudgetExecutionController::storeRealignment', ['filter' => 'budgetAuth:realignment,C']);

    // CAFOA & Disbursements
    $routes->get('cafoa', 'Budget\CafoaController::index', ['filter' => 'budgetAuth:cafoa_box_a,R']);
    $routes->get('cafoa/(:num)', 'Budget\CafoaController::show/$1', ['filter' => 'budgetAuth:cafoa_box_a,R']);
    $routes->post('cafoa/store', 'Budget\CafoaController::store', ['filter' => 'budgetAuth:cafoa_box_a,C']);
    $routes->post('cafoa/(:num)/box-a', 'Budget\CafoaController::signBoxA/$1', ['filter' => 'budgetAuth:cafoa_box_a,A']);
    $routes->post('cafoa/(:num)/box-b', 'Budget\CafoaController::certifyBoxB/$1', ['filter' => 'budgetAuth:cafoa_box_b,A']);
    $routes->post('cafoa/(:num)/box-c', 'Budget\CafoaController::verifyBoxC/$1', ['filter' => 'budgetAuth:cafoa_box_c,A']);
    $routes->post('cafoa/(:num)/disburse', 'Budget\CafoaController::postDisbursement/$1', ['filter' => 'budgetAuth:disbursement,C']);
    $routes->get('cafoa/(:num)/pdf', 'Budget\CafoaController::exportPdf/$1', ['filter' => 'budgetAuth:cafoa_box_a,R']);

    // Phase 5: Accountability & SAAODB
    $routes->get('accountability', 'Budget\BudgetAccountabilityController::index', ['filter' => 'budgetAuth:saaodb,R']);
    $routes->post('accountability/close-fy', 'Budget\BudgetAccountabilityController::closeFiscalYear', ['filter' => 'budgetAuth:saaodb,A']);
    $routes->get('accountability/saaodb-pdf', 'Budget\BudgetAccountabilityController::exportSaaodbPdf', ['filter' => 'budgetAuth:saaodb,R']);
    $routes->get('accountability/saaodb-excel', 'Budget\BudgetAccountabilityController::exportSaaodbExcel', ['filter' => 'budgetAuth:saaodb,R']);

    // LBP Forms 1-7 & Exporters
    $routes->get('lbp-forms', 'Budget\LbpFormsController::index', ['filter' => 'budgetAuth:lbp1,R']);
    $routes->get('lbp-forms/(:alphanum)/pdf', 'Budget\LbpFormsController::exportPdf/$1', ['filter' => 'budgetAuth:lbp1,R']);
    $routes->get('lbp-forms/export-excel', 'Budget\LbpFormsController::exportExcel', ['filter' => 'budgetAuth:lbp1,R']);

    // Settings (Fiscal Year, AIP Registry, UACS, Caps)
    $routes->get('settings', 'Budget\BudgetSettingsController::index', ['filter' => 'budgetAuth:fiscal_year,R']);
    $routes->post('settings/fiscal-year/store', 'Budget\BudgetSettingsController::storeFiscalYear', ['filter' => 'budgetAuth:fiscal_year,C']);
    $routes->post('settings/aip/store', 'Budget\BudgetSettingsController::storeAip', ['filter' => 'budgetAuth:fiscal_year,C']);
    $routes->post('settings/aip/import-preview', 'Budget\BudgetSettingsController::previewAipImport', ['filter' => 'budgetAuth:fiscal_year,C']);
    $routes->post('settings/aip/import-commit', 'Budget\BudgetSettingsController::commitAipImport', ['filter' => 'budgetAuth:fiscal_year,C']);
    $routes->get('settings/aip/import-csrf-token', 'Budget\BudgetSettingsController::aipImportCsrfToken', ['filter' => 'budgetAuth:fiscal_year,R']);
    $routes->post('settings/aip/implementing-office', 'Budget\BudgetSettingsController::createAipImplementingOffice', ['filter' => 'budgetAuth:fiscal_year,C']);
    $routes->post('settings/uacs/store', 'Budget\BudgetSettingsController::storeUacs', ['filter' => 'budgetAuth:uacs,C']);
});

require APPPATH . 'Config/Routes/Legislative.php';

// FreePBX Webhook & Municipal Telephony / TTS / Broadcast Routes
$routes->post('api/pbx/webhook', 'PbxRealtimeController::webhook', ['filter' => 'pbxWebhookAuth']);

$routes->group('admin/pbx', static function ($routes) {
    $routes->get('/', static fn () => redirect()->to(base_url('system-preferences') . '#freepbx-integration'));
    $routes->get('settings/save', static fn () => redirect()->to(base_url('system-preferences') . '#freepbx-integration'));
    $routes->post('settings/save', 'PbxAdminController::saveSettings', ['filter' => 'pbxPermission:pbx.settings.manage']);
    $routes->post('settings/test-connection', 'PbxAdminController::testConnection', ['filter' => 'pbxPermission:pbx.settings.view,pbx.settings.manage']);
    $routes->post('settings/regenerate-webhook-secret', 'PbxAdminController::regenerateWebhookSecret', ['filter' => 'pbxPermission:pbx.settings.manage']);
    $routes->post('settings/sync-directory', 'PbxAdminController::syncDirectory', ['filter' => 'pbxPermission:pbx.routing.manage,pbx.settings.manage']);
    $routes->post('settings/sync-cdrs', 'PbxAdminController::triggerCdrSync', ['filter' => 'pbxPermission:pbx.settings.manage,pbx.calls.view_all']);

    $routes->post('mappings/save', 'PbxAdminController::saveDepartmentMapping', ['filter' => 'pbxPermission:pbx.routing.manage,pbx.settings.manage']);
    $routes->post('mappings/delete/(:num)', 'PbxAdminController::deleteDepartmentMapping/$1', ['filter' => 'pbxPermission:pbx.routing.manage,pbx.settings.manage']);

    $routes->post('extensions/save', 'PbxAdminController::saveUserExtension', ['filter' => 'pbxPermission:pbx.routing.manage,pbx.settings.manage']);
    $routes->post('extensions/delete/(:num)', 'PbxAdminController::deleteUserExtension/$1', ['filter' => 'pbxPermission:pbx.routing.manage,pbx.settings.manage']);

    $routes->post('tts/save', 'PbxAdminController::saveTtsPrompt', ['filter' => 'pbxPermission:pbx.tts.manage']);
    $routes->post('tts/preview-ssml', 'PbxAdminController::previewSsml', ['filter' => 'pbxPermission:pbx.tts.manage']);
    $routes->post('tts/(:num)/synthesize', 'PbxAdminController::synthesizeTtsPrompt/$1', ['filter' => 'pbxPermission:pbx.tts.manage']);
    $routes->post('tts/(:num)/deploy', 'PbxAdminController::deployTtsPrompt/$1', ['filter' => 'pbxPermission:pbx.tts.manage']);
    $routes->post('tts/(:num)/import-studio', 'PbxAdminController::importStudioTts/$1', ['filter' => 'pbxPermission:pbx.tts.manage']);
    $routes->post('tts/test-sftp', 'PbxAdminController::testSftp', ['filter' => 'pbxPermission:pbx.tts.manage,pbx.settings.manage']);
    $routes->get('tts/(:num)/audio', 'PbxAdminController::previewTtsAudio/$1', ['filter' => 'pbxPermission:pbx.tts.manage,pbx.broadcast.manage']);

    $routes->get('call-logs', 'PbxAdminController::callLogs', ['filter' => 'pbxPermission:pbx.calls.view_own,pbx.calls.view_office,pbx.calls.view_all']);
    $routes->get('call-logs/thread/(:segment)', 'PbxAdminController::callThread/$1', ['filter' => 'pbxPermission:pbx.calls.view_own,pbx.calls.view_office,pbx.calls.view_all']);
    $routes->post('call-logs/(:num)/reveal', 'PbxAdminController::revealCallLog/$1', ['filter' => 'pbxPermission:pbx.pii.unmask']);
    $routes->post('call-logs/(:num)/link', 'PbxAdminController::linkCallCase/$1', ['filter' => 'pbxPermission:pbx.calls.view_own,pbx.calls.view_office,pbx.calls.view_all']);
    $routes->get('call-logs/(:num)/recording', 'PbxAdminController::streamRecording/$1', ['filter' => 'pbxPermission:pbx.recordings.play']);

    $routes->get('broadcasts', 'PbxAdminController::broadcasts', ['filter' => 'pbxPermission:pbx.broadcast.manage']);
    $routes->post('broadcasts/create', 'PbxAdminController::createBroadcast', ['filter' => 'pbxPermission:pbx.broadcast.manage']);
    $routes->post('broadcasts/(:num)/(:alpha)', 'PbxAdminController::broadcastAction/$1/$2', ['filter' => 'pbxPermission:pbx.broadcast.manage']);
    $routes->get('broadcasts/(:num)/export-pdf', 'PbxAdminController::exportBroadcastPdf/$1', ['filter' => 'pbxPermission:pbx.broadcast.manage']);
    $routes->get('broadcasts/(:num)/export-excel', 'PbxAdminController::exportBroadcastExcel/$1', ['filter' => 'pbxPermission:pbx.broadcast.manage']);

    // Real-time screenpop & click-to-call
    $routes->get('screenpop-stream', 'PbxRealtimeController::screenpopStream');
    $routes->get('screenpop-poll', 'PbxRealtimeController::screenpopPoll');
    $routes->post('originate', 'PbxRealtimeController::originate', ['filter' => 'pbxPermission:pbx.calls.originate']);
});

// Municipal LGU WordPress Integration Routes
$routes->group('system-preferences/wordpress', ['filter' => 'isLoggedIn'], static function ($routes) {
    $routes->get('/', 'SystemPreferences\WordpressSettingsController::index', ['filter' => 'wpPermission:syspref.wordpress.view']);
    $routes->post('connection', 'SystemPreferences\WordpressSettingsController::saveConnection', ['filter' => 'wpPermission:syspref.wordpress.manage_connection']);
    $routes->post('rotate-secret', 'SystemPreferences\WordpressSettingsController::rotateSecret', ['filter' => 'wpPermission:syspref.wordpress.manage_connection']);
    $routes->post('toggle-global', 'SystemPreferences\WordpressSettingsController::toggleGlobalSync', ['filter' => 'wpPermission:syspref.wordpress.manage_connection']);
    $routes->post('reset-circuit-breaker', 'SystemPreferences\WordpressSettingsController::resetCircuitBreaker', ['filter' => 'wpPermission:syspref.wordpress.manage_connection']);
    $routes->post('test-connection', 'SystemPreferences\WordpressSettingsController::testConnection', ['filter' => 'wpPermission:syspref.wordpress.view,syspref.wordpress.manage_connection']);
    $routes->post('mappings/(:segment)', 'SystemPreferences\WordpressSettingsController::saveModuleMapping/$1', ['filter' => 'wpPermission:syspref.wordpress.manage_mappings']);
    $routes->post('mappings/(:segment)/reset', 'SystemPreferences\WordpressSettingsController::resetModuleMapping/$1', ['filter' => 'wpPermission:syspref.wordpress.manage_mappings']);
    $routes->post('queue-policy', 'SystemPreferences\WordpressSettingsController::saveQueuePolicy', ['filter' => 'wpPermission:syspref.wordpress.manage_connection']);
    $routes->get('logs', 'SystemPreferences\WordpressSettingsController::logsJson', ['filter' => 'wpPermission:syspref.wordpress.view']);
    $routes->post('resync', 'SystemPreferences\WordpressSettingsController::triggerResync', ['filter' => 'wpPermission:syspref.wordpress.trigger_sync']);
    $routes->post('resync-bulk', 'SystemPreferences\WordpressSettingsController::triggerBulkResync', ['filter' => 'wpPermission:syspref.wordpress.trigger_sync']);
});

$routes->group('api/webhooks/wordpress', ['filter' => ['wp_webhook_throttle', 'wp_webhook_auth']], static function ($routes) {
    $routes->post('/', 'Api\Webhooks\WordpressWebhookController::handle');
    $routes->post('post-status', 'Api\Webhooks\WordpressWebhookController::handle');
});

// Local CPU Generative Voice TTS Module Routes
$routes->group('tts', ['filter' => 'isLoggedIn'], static function ($routes) {
    // UI Views
    $routes->get('/', 'TtsStudioController::index', ['filter' => 'tts_perm:tts.studio.access']);
    $routes->get('studio', 'TtsStudioController::index', ['filter' => 'tts_perm:tts.studio.access']);
    $routes->get('voice-studio', 'TtsStudioController::index', ['filter' => 'tts_perm:tts.studio.access']);
    $routes->get('pronunciations', 'TtsStudioController::pronunciations', ['filter' => 'tts_perm:tts.lexicon.personal,tts.lexicon.global']);
    $routes->get('tts-lexicon', 'TtsStudioController::pronunciations', ['filter' => 'tts_perm:tts.lexicon.personal,tts.lexicon.global']);
    $routes->get('settings', 'TtsStudioController::settings', ['filter' => 'tts_perm:tts.settings.manage']);
    $routes->get('tts-settings', 'TtsStudioController::settings', ['filter' => 'tts_perm:tts.settings.manage']);

    // JSON APIs
    $routes->post('api/synthesize', 'TtsApiController::synthesize', ['filter' => 'tts_perm:tts.synthesize.sync,tts.synthesize.queue']);
    $routes->post('api/preview', 'TtsApiController::preview', ['filter' => 'tts_perm:tts.synthesize.sync']);
    $routes->get('api/status/(:segment)', 'TtsApiController::status/$1', ['filter' => 'tts_perm:tts.studio.access']);
    $routes->post('api/cancel/(:segment)', 'TtsApiController::cancel/$1', ['filter' => 'tts_perm:tts.synthesize.queue,tts.audio.delete']);
    $routes->post('api/retry/(:segment)', 'TtsApiController::retry/$1', ['filter' => 'tts_perm:tts.synthesize.sync,tts.synthesize.queue']);
    $routes->get('api/history', 'TtsApiController::history', ['filter' => 'tts_perm:tts.studio.access']);
    $routes->delete('api/history/(:segment)', 'TtsApiController::deleteHistory/$1', ['filter' => 'tts_perm:tts.audio.delete']);
    $routes->post('api/presets', 'TtsApiController::savePreset', ['filter' => 'tts_perm:tts.presets.personal,tts.presets.shared']);
    $routes->post('api/pronunciations', 'TtsApiController::savePronunciation', ['filter' => 'tts_perm:tts.lexicon.personal,tts.lexicon.global']);
    $routes->post('api/pronunciations/test', 'TtsApiController::testPronunciation', ['filter' => 'tts_perm:tts.lexicon.personal,tts.lexicon.global,tts.studio.access']);
    $routes->post('api/settings', 'TtsApiController::saveSettings', ['filter' => 'tts_perm:tts.settings.manage']);
    $routes->post('api/health-probe', 'TtsApiController::healthProbe', ['filter' => 'tts_perm:tts.studio.access,tts.settings.manage']);

    // Media Streaming & Downloads
    $routes->get('stream/(:segment)', 'TtsDownloadController::stream/$1', ['filter' => 'tts_perm:tts.studio.access,tts.audio.download']);
    $routes->get('download/(:segment)', 'TtsDownloadController::download/$1', ['filter' => 'tts_perm:tts.audio.download']);
});

$routes->get('(:segment)', 'MenuPage::index/$1');
$routes->get('(:segment)/(:segment)', 'MenuPage::index/$1/$2');
