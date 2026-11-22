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
});
$routes->get('(:segment)', 'MenuPage::index/$1');
$routes->get('(:segment)/(:segment)', 'MenuPage::index/$1/$2');
