<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// Public Ordinances & Resolutions Portal (No authentication required)
$routes->group('ordinances', static function (RouteCollection $routes) {
    $routes->get('/', 'Legislative\PublicPortalController::index');
    $routes->get('verify/(:segment)', 'Legislative\PublicPortalController::verify/$1');
    $routes->get('(:num)/pdf', 'Legislative\PublicPortalController::downloadPdf/$1');
    $routes->get('(:num)', 'Legislative\PublicPortalController::show/$1');
});

// Sangguniang Bayan Legislative Management System (Protected by LegislativeRoleFilter)
$routes->group('sb-legislative', ['filter' => 'legislativeRole'], static function (RouteCollection $routes) {
    $routes->get('/', 'Legislative\DashboardController::index');
    $routes->get('dashboard', 'Legislative\DashboardController::index');
    $routes->get('sb-dashboard', 'Legislative\DashboardController::index');
    $routes->get('sb-measures', 'Legislative\MeasureController::index');
    $routes->get('sb-committees', 'Legislative\CommitteeController::index');
    $routes->get('sb-sessions', 'Legislative\SessionController::index');
    $routes->get('sb-transmittals', 'Legislative\TransmittalController::index');

    // Internal Library Archives for legacy legislative documents
    $routes->get('library', 'Legislative\LibraryArchiveController::index', ['filter' => 'legisPermission:legis.library.view']);
    $routes->get('library/data', 'Legislative\LibraryArchiveController::dataTable', ['filter' => 'legisPermission:legis.library.view']);
    $routes->get('library/(:num)', 'Legislative\LibraryArchiveController::show/$1', ['filter' => 'legisPermission:legis.library.view']);
    $routes->get('library/(:num)/pdf', 'Legislative\LibraryArchiveController::pdf/$1', ['filter' => 'legisPermission:legis.library.view']);
    $routes->post('library/process-upload', 'Legislative\LibraryArchiveController::processUpload', ['filter' => 'legisPermission:legis.library.manage']);
    $routes->post('library/store', 'Legislative\LibraryArchiveController::store', ['filter' => 'legisPermission:legis.library.manage']);
    $routes->post('library/(:num)/update', 'Legislative\LibraryArchiveController::update/$1', ['filter' => 'legisPermission:legis.library.manage']);
    $routes->post('library/(:num)/delete', 'Legislative\LibraryArchiveController::delete/$1', ['filter' => 'legisPermission:legis.library.manage']);

    // Measures, Versioning & Diff
    $routes->get('measures', 'Legislative\MeasureController::index');
    $routes->get('measures/create', 'Legislative\MeasureController::create');
    $routes->post('measures/store', 'Legislative\MeasureController::store');
    $routes->get('measures/(:num)', 'Legislative\MeasureController::show/$1');
    $routes->get('measures/(:num)/edit', 'Legislative\MeasureController::edit/$1');
    $routes->post('measures/(:num)/update', 'Legislative\MeasureController::update/$1');
    $routes->post('measures/(:num)/docket', 'Legislative\MeasureController::docket/$1');
    $routes->post('measures/(:num)/urgency', 'Legislative\MeasureController::attachUrgency/$1');
    $routes->get('measures/(:num)/diff', 'Legislative\MeasureController::diff/$1');
    $routes->get('measures/(:num)/pdf', 'Legislative\MeasureController::exportPdf/$1');

    // Committees & Referrals
    $routes->get('committees', 'Legislative\CommitteeController::index');
    $routes->post('committees/store', 'Legislative\CommitteeController::store');
    $routes->post('committees/(:num)/update', 'Legislative\CommitteeController::update/$1');
    $routes->post('committees/refer', 'Legislative\CommitteeController::refer');
    $routes->post('committees/actions/(:num)/hearing', 'Legislative\CommitteeController::scheduleHearing/$1');
    $routes->post('committees/actions/(:num)/report', 'Legislative\CommitteeController::submitReport/$1');
    $routes->post('committees/actions/(:num)/calendar-2nd', 'Legislative\CommitteeController::calendarSecondReading/$1');

    // Sessions, OoB Builder & Plenary Console
    $routes->get('sessions', 'Legislative\SessionController::index');
    $routes->post('sessions/store', 'Legislative\SessionController::store');
    $routes->get('sessions/(:num)/builder', 'Legislative\SessionController::builder/$1');
    $routes->post('sessions/(:num)/builder/save', 'Legislative\SessionController::saveOrderOfBusiness/$1');
    $routes->get('sessions/(:num)/plenary', 'Legislative\SessionController::plenary/$1');
    $routes->post('sessions/(:num)/status', 'Legislative\SessionController::updateStatus/$1');
    $routes->post('sessions/(:num)/transition', 'Legislative\SessionController::floorTransition/$1');
    $routes->post('sessions/(:num)/amendment', 'Legislative\SessionController::saveFloorAmendment/$1');
    $routes->post('sessions/(:num)/vote', 'Legislative\SessionController::recordVote/$1');
    $routes->post('sessions/(:num)/lock-votes', 'Legislative\SessionController::lockVotes/$1');

    // Executive & SP Transmittals + Posting/Publication
    $routes->get('transmittals', 'Legislative\TransmittalController::index');
    $routes->post('transmittals/(:num)/mayor', 'Legislative\TransmittalController::transmitToMayor/$1');
    $routes->post('transmittals/(:num)/mayor-action', 'Legislative\TransmittalController::recordMayorAction/$1');
    $routes->post('transmittals/(:num)/sp', 'Legislative\TransmittalController::transmitToSp/$1');
    $routes->post('transmittals/(:num)/sp-action', 'Legislative\TransmittalController::recordSpAction/$1');
    $routes->post('transmittals/(:num)/posting', 'Legislative\TransmittalController::startPosting/$1');
    $routes->post('transmittals/(:num)/enact', 'Legislative\TransmittalController::enactMeasure/$1');
});
