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

$routes->get('dashboard', 'Home::index');

$routes->group('cims', static function ($routes) {
    $routes->get('surveys', 'CimsPhaseController::index/surveys', ['filter' => 'cimsPermission:cims.surveys.collect']);
    $routes->post('surveys', 'CimsPhaseController::create/surveys', ['filter' => 'cimsPermission:cims.surveys.manage']);
    $routes->post('surveys/responses', 'CimsPhaseController::collectSurvey', ['filter' => 'cimsPermission:cims.surveys.collect']);
    $routes->post('surveys/responses/(:num)/(:segment)', 'CimsPhaseController::transition/surveys/$1/$2', ['filter' => 'cimsPermission:cims.surveys.review']);
    $routes->get('assistance', 'CimsPhaseController::index/assistance', ['filter' => 'cimsPermission:cims.assistance.review']);
    $routes->get('assistance/mine', 'CimsPhaseController::myAssistance', ['filter' => 'cimsPermission:cims.assistance.apply']);
    $routes->post('assistance/programs', 'CimsPhaseController::create/assistance', ['filter' => 'cimsPermission:cims.assistance.manage']);
    $routes->post('assistance/applications', 'CimsPhaseController::create/assistance', ['filter' => 'cimsPermission:cims.assistance.apply']);
    $routes->post('assistance/(:num)/review', 'CimsPhaseController::transition/assistance/$1/review', ['filter' => 'cimsPermission:cims.assistance.review']);
    $routes->post('assistance/(:num)/approve', 'CimsPhaseController::transition/assistance/$1/approve', ['filter' => 'cimsPermission:cims.assistance.approve']);
    $routes->post('assistance/(:num)/release', 'CimsPhaseController::transition/assistance/$1/release', ['filter' => 'cimsPermission:cims.assistance.release']);
    $routes->get('mapping', 'CimsPhaseController::index/mapping', ['filter' => 'cimsPermission:cims.gis.view']);
    $routes->post('mapping', 'CimsPhaseController::create/mapping', ['filter' => 'cimsPermission:cims.gis.manage']);
    $routes->get('integrations', 'CimsPhaseController::index/integrations', ['filter' => 'cimsPermission:cims.integration.manage']);
    $routes->post('integrations', 'CimsPhaseController::create/integrations', ['filter' => 'cimsPermission:cims.integration.manage']);
    $routes->post('integrations/(:num)/retry', 'CimsPhaseController::transition/integrations/$1/retry', ['filter' => 'cimsPermission:cims.integration.manage']);
    $routes->get('dashboard', 'CimsAdminController::dashboard', ['filter' => 'cimsPermission:cims.dashboard.view']);
    $routes->get('citizens', 'CimsAdminController::citizens', ['filter' => 'cimsPermission:cims.citizens.view']);
    $routes->get('citizens/new', 'CimsAdminController::citizenForm', ['filter' => 'cimsPermission:cims.citizens.create']);
    $routes->post('citizens', 'CimsAdminController::createCitizen', ['filter' => 'cimsPermission:cims.citizens.create']);
    $routes->get('citizens/(:num)', 'CimsAdminController::citizen/$1', ['filter' => 'cimsPermission:cims.citizens.view']);
    $routes->get('citizens/(:num)/edit', 'CimsAdminController::citizenForm/$1', ['filter' => 'cimsPermission:cims.citizens.update']);
    $routes->post('citizens/(:num)', 'CimsAdminController::updateCitizen/$1', ['filter' => 'cimsPermission:cims.citizens.update']);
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
$routes->get('cims/certificates/verify/(:segment)', 'CimsPublicVerificationController::certificate/$1', ['filter' => 'cimsEnabled']);

$routes->group('cims', ['filter' => 'cimsEnabled'], static function ($routes) {
    $routes->get('verification', 'CimsIdentityAdminController::verifications', ['filter' => 'cimsPermission:cims.verification.view']);
    $routes->post('citizens/(:num)/verification-request', 'CimsIdentityAdminController::requestVerification/$1', ['filter' => 'cimsPermission:cims.citizens.update']);
    $routes->post('verification/(:num)/approve', 'CimsIdentityAdminController::reviewVerification/$1/approve', ['filter' => 'cimsPermission:cims.verification.review']);
    $routes->post('verification/(:num)/reject', 'CimsIdentityAdminController::reviewVerification/$1/reject', ['filter' => 'cimsPermission:cims.verification.review']);
    $routes->get('documents', 'CimsIdentityAdminController::documents', ['filter' => 'cimsPermission:cims.documents.view']);
    $routes->post('citizens/(:num)/documents', 'CimsIdentityAdminController::uploadDocument/$1', ['filter' => 'cimsPermission:cims.documents.upload']);
    $routes->post('citizens/(:num)/identifications', 'CimsIdentityAdminController::addIdentification/$1', ['filter' => 'cimsPermission:cims.identification.manage']);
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
    $routes->get('portal-links', 'CimsCitizenServicesAdminController::portalLinks', ['filter' => 'cimsPermission:cims.portal.links.review']);
    $routes->post('portal-links/(:num)/approve', 'CimsCitizenServicesAdminController::reviewPortalLink/$1/approve', ['filter' => 'cimsPermission:cims.portal.links.review']);
    $routes->post('portal-links/(:num)/reject', 'CimsCitizenServicesAdminController::reviewPortalLink/$1/reject', ['filter' => 'cimsPermission:cims.portal.links.review']);
    $routes->get('portal-requests', 'CimsCitizenServicesAdminController::portalRequests', ['filter' => 'cimsPermission:cims.portal.requests.review']);
    $routes->post('portal-requests/profile/(:num)/approve', 'CimsCitizenServicesAdminController::reviewProfileRequest/$1/approve', ['filter' => 'cimsPermission:cims.portal.requests.review']);
    $routes->post('portal-requests/profile/(:num)/reject', 'CimsCitizenServicesAdminController::reviewProfileRequest/$1/reject', ['filter' => 'cimsPermission:cims.portal.requests.review']);
    $routes->post('portal-requests/privacy/(:num)', 'CimsCitizenServicesAdminController::reviewDataRequest/$1', ['filter' => 'cimsPermission:cims.portal.requests.review']);
    $routes->post('citizens/(:num)/qr', 'CimsCitizenServicesAdminController::issueQr/$1', ['filter' => 'cimsPermission:cims.qr.manage']);
    $routes->post('qr/(:num)/revoke', 'CimsCitizenServicesAdminController::revokeQr/$1', ['filter' => 'cimsPermission:cims.qr.manage']);
    $routes->get('qr/(:num)/card', 'CimsCitizenServicesAdminController::downloadQrCard/$1', ['filter' => 'cimsPermission:cims.qr.manage']);
    $routes->get('certificates', 'CimsCitizenServicesAdminController::certificates', ['filter' => 'cimsPermission:cims.certificates.view']);
    $routes->post('certificate-types', 'CimsCitizenServicesAdminController::saveCertificateType', ['filter' => 'cimsPermission:cims.certificates.manage']);
    $routes->post('certificates/(:num)/approve', 'CimsCitizenServicesAdminController::reviewCertificate/$1/approve', ['filter' => 'cimsPermission:cims.certificates.approve']);
    $routes->post('certificates/(:num)/reject', 'CimsCitizenServicesAdminController::reviewCertificate/$1/reject', ['filter' => 'cimsPermission:cims.certificates.approve']);
    $routes->post('certificates/(:num)/issue', 'CimsCitizenServicesAdminController::issueCertificate/$1', ['filter' => 'cimsPermission:cims.certificates.issue']);
    $routes->get('certificates/(:num)/download', 'CimsCitizenServicesAdminController::downloadCertificate/$1', ['filter' => 'cimsPermission:cims.certificates.view']);
    $routes->post('certificates/(:num)/revoke', 'CimsCitizenServicesAdminController::revokeCertificate/$1', ['filter' => 'cimsPermission:cims.certificates.issue']);
    $routes->get('appointments', 'CimsCitizenServicesAdminController::appointments', ['filter' => 'cimsPermission:cims.appointments.view']);
    $routes->post('appointment-services', 'CimsCitizenServicesAdminController::createAppointmentService', ['filter' => 'cimsPermission:cims.appointments.configure']);
    $routes->post('appointment-slots', 'CimsCitizenServicesAdminController::createAppointmentSlot', ['filter' => 'cimsPermission:cims.appointments.configure']);
    $routes->post('appointments/check-in', 'CimsCitizenServicesAdminController::checkIn', ['filter' => 'cimsPermission:cims.appointments.manage']);
    $routes->post('appointments/(:num)/(:segment)', 'CimsCitizenServicesAdminController::appointmentStatus/$1/$2', ['filter' => 'cimsPermission:cims.appointments.manage']);
    $routes->get('notifications', 'CimsCitizenServicesAdminController::notifications', ['filter' => 'cimsPermission:cims.notifications.manage']);
});

$routes->group('citizen-portal', ['filter' => 'cimsEnabled'], static function ($routes) {
    $routes->get('register', 'CimsPortalController::register');
    $routes->post('register', 'CimsPortalController::createAccount');
    $routes->get('verify-email/(:segment)', 'CimsPortalController::verifyEmail/$1');
    $routes->get('/', 'CimsPortalController::index');
    $routes->get('profile', 'CimsPortalController::profile');
    $routes->post('profile/request', 'CimsPortalController::submitProfileRequest');
    $routes->post('profile/(:num)/documents', 'CimsPortalController::uploadDocument/$1');
    $routes->get('documents/(:num)/download', 'CimsPortalController::downloadDocument/$1');
    $routes->post('link-request', 'CimsPortalController::requestLink');
    $routes->get('appointments', 'CimsPortalController::appointments');
    $routes->post('appointments', 'CimsPortalController::bookAppointment');
    $routes->post('appointments/(:num)/cancel', 'CimsPortalController::cancelAppointment/$1');
    $routes->get('certificates', 'CimsPortalController::certificates');
    $routes->post('certificates', 'CimsPortalController::requestCertificate');
    $routes->get('certificates/(:num)/download', 'CimsPortalController::downloadCertificate/$1');
    $routes->get('notifications', 'CimsPortalController::notifications');
    $routes->post('notifications/preferences', 'CimsPortalController::saveNotificationPreferences');
    $routes->get('requests', 'CimsPortalController::requests');
    $routes->post('requests/privacy', 'CimsPortalController::submitDataRequest');
    $routes->get('card/(:num)', 'CimsPortalController::card/$1');
});

// Setting Routes
$routes->group('users', ['filter' => 'isAdmin'], static function ($routes) {
    $routes->get('/', 'Settings::users');
    $routes->post('create-role', 'Settings::createRole');
    $routes->post('update-role', 'Settings::updateRole');
    $routes->delete('delete-role/(:num)', 'Settings::deleteRole/$1');

    $routes->get('role-access', 'Settings::roleAccess');
    $routes->post('create-user', 'Settings::createUser');
    $routes->post('update-user', 'Settings::updateUser');
    $routes->delete('delete-user/(:num)', 'Settings::deleteUser/$1');

    $routes->post('change-menu-permission', 'Settings::changeMenuPermission');
    $routes->post('change-menu-category-permission', 'Settings::changeMenuCategoryPermission');
    $routes->post('change-submenu-permission', 'Settings::changeSubMenuPermission');
});

$routes->group('menu-management', ['filter' => 'isAdmin'], static function ($routes) {
    $routes->get('/', 'Settings::menuManagement');
    $routes->post('create-menu-category', 'Settings::createMenuCategory');
    $routes->post('update-menu-category', 'Settings::updateMenuCategory');
    $routes->post('create-menu', 'Settings::createMenu');
    $routes->post('update-menu', 'Settings::updateMenu');
    $routes->post('create-submenu', 'Settings::createSubMenu');
    $routes->post('update-submenu', 'Settings::updateSubMenu');
});
$routes->group('system-preferences', ['filter' => 'isAdmin'], static function ($routes) {
    $routes->get('/', 'Settings::systemPreferences');
    $routes->post('save', 'Settings::saveSystemPreferences');
    $routes->post('offices/create', 'Settings::createOffice');
    $routes->post('offices/update', 'Settings::updateOffice');
    $routes->delete('offices/delete/(:num)', 'Settings::deleteOffice/$1');
    $routes->post('barangays/create', 'Settings::createBarangay');
    $routes->post('barangays/update', 'Settings::updateBarangay');
    $routes->delete('barangays/delete/(:num)', 'Settings::deleteBarangay/$1');
});
$routes->get('(:segment)', 'MenuPage::index/$1');
$routes->get('(:segment)/(:segment)', 'MenuPage::index/$1/$2');
